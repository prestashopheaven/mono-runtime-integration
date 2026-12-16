<?php
/**
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MIT License
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/MIT
 *
 * @author    prestahaven.com
 * @copyright Since 2026 George van Engers
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

namespace PrestaShopHeaven\Runtime\Cron;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Runs work after the response has been sent, so a visitor or merchant never waits for it (an API call for the event
 * of this request, a short send). The first defer() registers one shutdown function; at shutdown it ends the request
 * for the client once (fastcgi_finish_request() on PHP-FPM, litespeed_finish_request() on LiteSpeed; nothing on
 * mod_php or the CLI, where the work then simply runs at the end of the request), then runs every task in the order it
 * was deferred. A task that throws is logged and the next one still runs. A task deferred again under the same key
 * replaces the earlier one (one call per address, not two). Replaces the copies in heavenbingindexnow
 * (ShutdownSendBuffer), heavenipriskdetector, heavenpricedropalert and heavencartjourney.
 */
final class AfterResponse
{
    /** The functions that end a request for the client: PHP-FPM, then LiteSpeed. */
    public const FINISHERS = ['fastcgi_finish_request', 'litespeed_finish_request'];

    /** @var array<string, callable(): void> the tasks to run, by key, in the order they were first deferred */
    private array $tasks = [];

    private bool $registered = false;

    private bool $finished = false;

    /** @var \Closure(callable): void registers the shutdown function */
    private readonly \Closure $registerShutdown;

    /** @var \Closure(): void ends the request for the client */
    private readonly \Closure $finishRequest;

    /** @var \Closure(string): void logs a failed task */
    private readonly \Closure $logError;

    /**
     * $owner (the technical module name) prefixes the log lines. A test can pass its own shutdown registration,
     * request finisher and logger; by default they are PHP's register_shutdown_function(), the finisher of the SAPI
     * and PrestaShopLogger (severity 3).
     *
     * @param (\Closure(callable): void)|null $registerShutdown
     * @param (\Closure(): void)|null $finishRequest
     * @param (\Closure(string): void)|null $logError
     *
     * @throws \InvalidArgumentException when $owner is not a technical module name
     */
    public function __construct(
        private readonly string $owner,
        ?\Closure $registerShutdown = null,
        ?\Closure $finishRequest = null,
        ?\Closure $logError = null,
    ) {
        if (!preg_match('/^[a-z][a-z0-9_]*$/D', $owner)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a technical module name.', $owner));
        }
        $this->registerShutdown = $registerShutdown ?? static function (callable $callback): void {
            register_shutdown_function($callback);
        };
        $this->finishRequest = $finishRequest ?? static function (): void {
            AfterResponse::finishCurrentRequest();
        };
        $this->logError = $logError ?? static function (string $message): void {
            \PrestaShopLogger::addLog($message, 3);
        };
    }

    /**
     * Defers a task. The same $key again replaces the earlier task of that key (it keeps its place in the order).
     */
    public function defer(string $key, callable $task): void
    {
        $this->tasks[$key] = $task;
        if (!$this->registered) {
            $this->registered = true;
            ($this->registerShutdown)([$this, 'run']);
        }
    }

    /**
     * The keys of the tasks that have not run yet.
     *
     * @return list<string>
     */
    public function pending(): array
    {
        return array_map('strval', array_keys($this->tasks));
    }

    /**
     * Runs the deferred tasks (the shutdown function; public so a test or a long CLI run can call it). Ends the
     * request for the client first, once. A task deferred while running runs in the same pass. Never throws.
     */
    public function run(): void
    {
        if ($this->tasks === []) {
            return;
        }
        if (!$this->finished) {
            $this->finished = true;
            try {
                ($this->finishRequest)();
            } catch (\Throwable $e) {
                ($this->logError)(sprintf('[%s] Ending the request before the deferred work failed: %s', $this->owner, $e->getMessage()));
            }
        }
        while ($this->tasks !== []) {
            $key = (string) array_key_first($this->tasks);
            $task = $this->tasks[$key];
            unset($this->tasks[$key]);
            try {
                $task();
            } catch (\Throwable $e) {
                ($this->logError)(sprintf('[%s] Deferred task "%s" failed: %s', $this->owner, $key, $e->getMessage()));
            }
        }
        $this->registered = false;
    }

    /**
     * Ends the request for the client with the first finisher function that exists (by default the ones of PHP-FPM and
     * LiteSpeed; mod_php and the CLI have none).
     *
     * @param list<string> $finishers function names, tried in order
     *
     * @return bool true when a finisher ran
     */
    public static function finishCurrentRequest(array $finishers = self::FINISHERS): bool
    {
        foreach ($finishers as $finisher) {
            if (function_exists($finisher)) {
                $finisher();

                return true;
            }
        }

        return false;
    }
}
