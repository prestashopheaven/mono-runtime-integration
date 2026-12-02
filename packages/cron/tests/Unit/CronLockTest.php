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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrestaShopHeaven\Runtime\Cron\CronLock;

/**
 * The named database lock of a job: its name, and what acquire() and release() ask the database.
 */
final class CronLockTest extends TestCase
{
    /** @var list<string> the SQL the lock ran */
    private array $queries = [];

    /**
     * A lock whose queries are recorded and answered with $answer.
     */
    private function lock(mixed $answer, string $module = 'heavenexample', string $purpose = 'run'): CronLock
    {
        return new CronLock($module, $purpose, 'db|ps_', function (string $sql) use ($answer): mixed {
            $this->queries[] = $sql;
            if ($answer instanceof \Throwable) {
                throw $answer;
            }

            return $answer;
        });
    }

    public function testTheNameHoldsModulePurposeAndADatabaseHash(): void
    {
        self::assertSame('heavenexample_process_' . substr(sha1('db|ps_'), 0, 16), $this->lock('1', 'heavenexample', 'process')->name());
    }

    public function testTheDefaultDatabaseKeyIsTheDatabaseNameAndPrefix(): void
    {
        self::assertSame('heavenexample_run_' . substr(sha1(_DB_NAME_ . '|' . _DB_PREFIX_), 0, 16), (new CronLock('heavenexample'))->name());
    }

    public function testALongModuleNameStillGivesANameOfAtMost64Characters(): void
    {
        $name = $this->lock('1', str_repeat('a', 60), 'process')->name();

        self::assertSame(CronLock::MAX_NAME_LENGTH, strlen($name));
        self::assertStringEndsWith('_' . substr(sha1('db|ps_'), 0, 16), $name);
    }

    /**
     * Names that are not module names or purposes.
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function invalid(): iterable
    {
        yield 'module with a capital' => ['HeavenExample', 'run'];
        yield 'module starting with a digit' => ['1heaven', 'run'];
        yield 'module with a quote' => ["heaven'x", 'run'];
        yield 'empty purpose' => ['heavenexample', ''];
        yield 'purpose with a space' => ['heavenexample', 'send all'];
        yield 'purpose longer than 20' => ['heavenexample', str_repeat('p', 21)];
        yield 'module with a newline at the end' => ["heavenexample\n", 'run'];
    }

    #[DataProvider('invalid')]
    public function testInvalidNamesAreRefused(string $module, string $purpose): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CronLock($module, $purpose, 'db|ps_', static fn (string $sql): mixed => '1');
    }

    public function testAcquireTakesTheLockWithoutWaiting(): void
    {
        $lock = $this->lock('1');

        self::assertTrue($lock->acquire());
        self::assertSame(["SELECT GET_LOCK('" . $lock->name() . "', 0)"], $this->queries);
    }

    public function testAcquireIsFalseWhenAnotherConnectionHoldsIt(): void
    {
        self::assertFalse($this->lock('0')->acquire());
    }

    /**
     * Answers that mean the database did not answer.
     *
     * @return iterable<string, array{0: mixed}>
     */
    public static function noAnswer(): iterable
    {
        yield 'false' => [false];
        yield 'null' => [null];
    }

    #[DataProvider('noAnswer')]
    public function testAcquireFailsWithoutAnAnswer(mixed $answer): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('the database gave no answer');

        $this->lock($answer)->acquire();
    }

    public function testAcquireWrapsADatabaseError(): void
    {
        $error = new \Exception('SQL error');

        try {
            $this->lock($error)->acquire();
            self::fail('The lock should fail.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('SQL error', $e->getMessage());
            self::assertSame($error, $e->getPrevious());
        }
    }

    public function testReleaseGivesTheLockBack(): void
    {
        $lock = $this->lock('1');
        $lock->release();

        self::assertSame(["SELECT RELEASE_LOCK('" . $lock->name() . "')"], $this->queries);
    }
}
