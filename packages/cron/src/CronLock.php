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
 * Keeps two runs of the same job apart (a cron URL called twice, a cron URL and the console at once): a named
 * MySQL/MariaDB lock (GET_LOCK with timeout 0, RELEASE_LOCK) on PrestaShop's master connection. It works across the
 * PHP processes of the web server and the console, needs no table, and the database frees it when the connection of
 * a crashed process ends, so a lock never stays stale. Lock names are shared by every database on the server, so the
 * name holds the module, the purpose and a hash of the database name and table prefix (at most 64 characters).
 */
final class CronLock
{
    /** The longest lock name MySQL accepts. */
    public const MAX_NAME_LENGTH = 64;

    /** The lock name. */
    private readonly string $name;

    /** @var \Closure(string): mixed runs one SELECT and returns its single value (Db::getValue) */
    private readonly \Closure $query;

    /**
     * The lock of one job of a module ($purpose: a-z, 0-9 and _, for example "send" or "process"). The database key
     * defaults to the shop's database name and table prefix; a test can pass its own key and query runner.
     *
     * @param (\Closure(string): mixed)|null $query
     *
     * @throws \InvalidArgumentException when the module name or the purpose has other characters
     */
    public function __construct(string $moduleName, string $purpose = 'run', ?string $databaseKey = null, ?\Closure $query = null)
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/D', $moduleName)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a technical module name.', $moduleName));
        }
        if (!preg_match('/^[a-z0-9_]{1,20}$/D', $purpose)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a lock purpose (a-z, 0-9, _; at most 20).', $purpose));
        }
        $hash = substr(sha1($databaseKey ?? (_DB_NAME_ . '|' . _DB_PREFIX_)), 0, 16);
        $this->name = substr($moduleName . '_' . $purpose, 0, self::MAX_NAME_LENGTH - 17) . '_' . $hash;
        $this->query = $query ?? static fn (string $sql): mixed => \Db::getInstance()->getValue($sql, false);
    }

    /**
     * The lock name (only a-z, 0-9 and _, so it needs no escaping).
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Takes the lock without waiting.
     *
     * @return bool false when another connection holds it
     *
     * @throws \RuntimeException when the database refuses the lock (an error, or no answer)
     */
    public function acquire(): bool
    {
        try {
            $answer = ($this->query)("SELECT GET_LOCK('" . $this->name . "', 0)");
        } catch (\Throwable $e) {
            // Dev mode: PrestaShop throws on an SQL error; production answers false (below).
            throw new \RuntimeException(sprintf('Taking the lock %s failed: %s', $this->name, $e->getMessage()), 0, $e);
        }
        if ($answer === false || $answer === null) {
            throw new \RuntimeException(sprintf('Taking the lock %s failed: the database gave no answer.', $this->name));
        }

        return (int) $answer === 1;
    }

    /**
     * Gives the lock back (nothing happens when this connection does not hold it).
     */
    public function release(): void
    {
        ($this->query)("SELECT RELEASE_LOCK('" . $this->name . "')");
    }
}
