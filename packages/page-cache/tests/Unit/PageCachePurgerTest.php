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

namespace PrestaShopHeaven\Runtime\PageCache\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PrestaShopHeaven\Runtime\PageCache\PageCachePurger;

/**
 * The purge requests sent to JPresta Page Cache and LiteSpeed Cache.
 */
final class PageCachePurgerTest extends TestCase
{
    /** @var list<array{0: string, 1: array<string, mixed>}> */
    private array $calls = [];

    private function purger(): PageCachePurger
    {
        return new PageCachePurger('heavenexample', function (string $hook, array $params): mixed {
            $this->calls[] = [$hook, $params];

            return null;
        });
    }

    public function testProductsPurgesEachProductPageOnce(): void
    {
        $this->purger()->products([12, '7', 12, 0, -3, 'x', '-4', '']);

        self::assertSame([
            ['actionJPrestaClearCache', ['controller' => 'product', 'id' => 12, 'delete_linking_pages' => false, 'action_origin' => 'heavenexample']],
            ['litespeedCachePurge', ['from' => 'heavenexample', 'public' => ['P12']]],
            ['actionJPrestaClearCache', ['controller' => 'product', 'id' => 7, 'delete_linking_pages' => false, 'action_origin' => 'heavenexample']],
            ['litespeedCachePurge', ['from' => 'heavenexample', 'public' => ['P7']]],
        ], $this->calls);
    }

    public function testProductsCanIncludeTheLinkingPages(): void
    {
        $this->purger()->products([3], true);

        self::assertTrue($this->calls[0][1]['delete_linking_pages']);
    }

    public function testCategoriesPurgesEachCategoryPage(): void
    {
        $this->purger()->categories([4, 4, 9]);

        self::assertSame([
            ['actionJPrestaClearCache', ['controller' => 'category', 'id' => 4, 'delete_linking_pages' => false, 'action_origin' => 'heavenexample']],
            ['litespeedCachePurge', ['from' => 'heavenexample', 'public' => ['C4']]],
            ['actionJPrestaClearCache', ['controller' => 'category', 'id' => 9, 'delete_linking_pages' => false, 'action_origin' => 'heavenexample']],
            ['litespeedCachePurge', ['from' => 'heavenexample', 'public' => ['C9']]],
        ], $this->calls);
    }

    public function testNoIdsSendsNothing(): void
    {
        $this->purger()->products([]);
        $this->purger()->categories([0]);

        self::assertSame([], $this->calls);
    }

    public function testCmsPagesPurgesAllCmsPagesAndTheWholeLiteSpeedCache(): void
    {
        $this->purger()->cmsPages();

        self::assertSame([
            ['actionJPrestaClearCache', ['controller' => 'cms', 'id' => null, 'delete_linking_pages' => false, 'action_origin' => 'heavenexample']],
            ['litespeedCachePurge', ['from' => 'heavenexample', 'public' => ['*']]],
        ], $this->calls);
    }

    public function testEverythingPurgesEveryPage(): void
    {
        $this->purger()->everything();

        self::assertSame([
            ['actionJPrestaClearCache', ['controller' => null, 'id' => null, 'delete_linking_pages' => false, 'action_origin' => 'heavenexample']],
            ['litespeedCachePurge', ['from' => 'heavenexample', 'public' => ['*']]],
        ], $this->calls);
    }

    public function testWithoutARunnerItUsesPrestaShopsHooks(): void
    {
        // The default runner calls Hook::exec(); here only its construction is checked (PrestaShop is not loaded).
        self::assertInstanceOf(PageCachePurger::class, new PageCachePurger('heavenexample'));
    }

    /**
     * Names that are not a technical module name.
     *
     * @return iterable<string, array{string}>
     */
    public static function wrongNames(): iterable
    {
        yield 'empty' => [''];
        yield 'capitals' => ['HeavenExample'];
        yield 'starts with a digit' => ['1heaven'];
        yield 'dash' => ['heaven-example'];
    }

    #[DataProvider('wrongNames')]
    public function testAWrongModuleNameIsRefused(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PageCachePurger($name, static fn (): mixed => null);
    }
}
