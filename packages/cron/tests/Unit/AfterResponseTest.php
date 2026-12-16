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

namespace PrestaShopHeaven\Runtime\Cron\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PrestaShopHeaven\Runtime\Cron\AfterResponse;

/**
 * A finisher function for finishCurrentRequest(): counts its calls.
 */
function recordingFinisher(): void
{
    ++AfterResponseTest::$finisherCalls;
}

/**
 * Work after the response: one shutdown registration, the request ended once, tasks in order, a failing task logged
 * without stopping the others, a key deferred twice runs once.
 */
final class AfterResponseTest extends TestCase
{
    /** Calls of recordingFinisher(). */
    public static int $finisherCalls = 0;

    /** @var list<callable> the registered shutdown callbacks */
    private array $shutdowns = [];

    private int $finished = 0;

    /** @var list<string> the logged messages */
    private array $logged = [];

    /** @var list<string> what the tasks did, in order */
    private array $ran = [];

    protected function setUp(): void
    {
        self::$finisherCalls = 0;
    }

    /**
     * An AfterResponse that records the shutdown registration, the finisher and the log.
     */
    private function afterResponse(?\Closure $finish = null): AfterResponse
    {
        return new AfterResponse(
            'heavenexample',
            function (callable $callback): void {
                $this->shutdowns[] = $callback;
            },
            $finish ?? function (): void {
                ++$this->finished;
            },
            function (string $message): void {
                $this->logged[] = $message;
            },
        );
    }

    public function testAnOwnerThatIsNoModuleNameIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AfterResponse('Heaven-Example');
    }

    public function testTheFirstDeferRegistersOneShutdownFunction(): void
    {
        $after = $this->afterResponse();
        $after->defer('a', function (): void {});
        $after->defer('b', function (): void {});

        self::assertCount(1, $this->shutdowns);
        self::assertSame([$after, 'run'], $this->shutdowns[0]);
        self::assertSame(['a', 'b'], $after->pending());
    }

    public function testRunEndsTheRequestOnceAndRunsTheTasksInOrder(): void
    {
        $after = $this->afterResponse();
        $after->defer('a', function (): void {
            $this->ran[] = 'a';
        });
        $after->defer('b', function (): void {
            $this->ran[] = 'b';
        });

        $after->run();
        $after->defer('c', function (): void {
            $this->ran[] = 'c';
        });
        $after->run();

        self::assertSame(['a', 'b', 'c'], $this->ran);
        self::assertSame(1, $this->finished);
        self::assertSame([], $after->pending());
        self::assertCount(2, $this->shutdowns, 'after a run, the next defer registers a new shutdown function');
    }

    public function testRunWithoutTasksDoesNotEndTheRequest(): void
    {
        $this->afterResponse()->run();

        self::assertSame(0, $this->finished);
    }

    public function testTheSameKeyAgainReplacesTheTaskAndKeepsItsPlace(): void
    {
        $after = $this->afterResponse();
        $after->defer('a', function (): void {
            $this->ran[] = 'a1';
        });
        $after->defer('b', function (): void {
            $this->ran[] = 'b';
        });
        $after->defer('a', function (): void {
            $this->ran[] = 'a2';
        });

        $after->run();

        self::assertSame(['a2', 'b'], $this->ran);
    }

    public function testAFailingTaskIsLoggedAndTheNextStillRuns(): void
    {
        $after = $this->afterResponse();
        $after->defer('bad', function (): void {
            throw new \RuntimeException('API down');
        });
        $after->defer('good', function (): void {
            $this->ran[] = 'good';
        });

        $after->run();

        self::assertSame(['good'], $this->ran);
        self::assertSame(['[heavenexample] Deferred task "bad" failed: API down'], $this->logged);
    }

    public function testATaskDeferredWhileRunningRunsInTheSamePass(): void
    {
        $after = $this->afterResponse();
        $after->defer('first', function () use ($after): void {
            $this->ran[] = 'first';
            $after->defer('second', function (): void {
                $this->ran[] = 'second';
            });
        });

        $after->run();

        self::assertSame(['first', 'second'], $this->ran);
        self::assertCount(1, $this->shutdowns);
    }

    public function testAFailingFinisherIsLoggedAndTheTasksStillRun(): void
    {
        $after = $this->afterResponse(function (): void {
            throw new \RuntimeException('headers sent');
        });
        $after->defer('a', function (): void {
            $this->ran[] = 'a';
        });

        $after->run();

        self::assertSame(['a'], $this->ran);
        self::assertSame(['[heavenexample] Ending the request before the deferred work failed: headers sent'], $this->logged);
    }

    public function testFinishCurrentRequestCallsTheFirstFinisherThatExists(): void
    {
        self::assertTrue(AfterResponse::finishCurrentRequest(['no_such_function_x', __NAMESPACE__ . '\recordingFinisher']));
        self::assertSame(1, self::$finisherCalls);
    }

    public function testFinishCurrentRequestWithoutAFinisherDoesNothing(): void
    {
        self::assertFalse(AfterResponse::finishCurrentRequest(['no_such_function_x']));
    }

    public function testTheDefaultsUsePhpsShutdownTheSapiFinisherAndPrestaShopLogger(): void
    {
        $after = new AfterResponse('heavenexample');
        $after->defer('bad', function (): void {
            throw new \RuntimeException('boom');
        });

        // The CLI has no finisher, so the default one does nothing; the default logger is PrestaShopLogger (a
        // recording stand-in in the unit tests, see bootstrap.php): the failure is logged, not thrown.
        $after->run();

        self::assertSame([], $after->pending());
    }
}
