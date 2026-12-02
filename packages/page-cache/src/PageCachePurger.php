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

namespace PrestaShopHeaven\Runtime\PageCache;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Asks the page-cache modules JPresta Page Cache (hook actionJPrestaClearCache) and LiteSpeed Cache (hook
 * litespeedCachePurge) to forget the front-office pages a module changed (CMP-20). Without those modules the hooks
 * do nothing, so a module calls it after every change without checking what is installed.
 *
 * LiteSpeed tags a product page "P<id>" and a category page "C<id>"; it has no tag for all CMS pages, so CMS pages
 * and everything purge its whole public cache ("*").
 */
final class PageCachePurger
{
    /** @var \Closure(string, array<string, mixed>): mixed runs a hook (Hook::exec) */
    private readonly \Closure $runHook;

    /**
     * Takes the technical name of the module (the origin of the purge requests) and how hooks are run: Hook::exec()
     * unless a test passes its own.
     *
     * @param (\Closure(string, array<string, mixed>): mixed)|null $runHook
     */
    public function __construct(private readonly string $moduleName, ?\Closure $runHook = null)
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $moduleName)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a technical module name.', $moduleName));
        }
        $this->runHook = $runHook ?? static fn (string $hookName, array $params): mixed => \Hook::exec($hookName, $params);
    }

    /**
     * Forgets the pages of these products (ids below 1 and repeats are skipped). With $linkingPages, JPresta also
     * forgets the pages that link to them (categories, home), for a change to what a product shows in lists.
     *
     * @param array<int|string> $productIds
     */
    public function products(array $productIds, bool $linkingPages = false): void
    {
        foreach (self::ids($productIds) as $id) {
            $this->jpresta('product', $id, $linkingPages);
            $this->liteSpeed(['P' . $id]);
        }
    }

    /**
     * Forgets the pages of these categories (ids below 1 and repeats are skipped).
     *
     * @param array<int|string> $categoryIds
     */
    public function categories(array $categoryIds): void
    {
        foreach (self::ids($categoryIds) as $id) {
            $this->jpresta('category', $id, false);
            $this->liteSpeed(['C' . $id]);
        }
    }

    /**
     * Forgets every CMS page.
     */
    public function cmsPages(): void
    {
        $this->jpresta('cms', null, false);
        $this->liteSpeed(['*']);
    }

    /**
     * Forgets every page, for a change that shows everywhere (a footer, a block on every product, a module page).
     */
    public function everything(): void
    {
        $this->jpresta(null, null, false);
        $this->liteSpeed(['*']);
    }

    /**
     * Asks JPresta Page Cache to forget the pages of a controller (all of them without an id; every page without a
     * controller).
     */
    private function jpresta(?string $controller, ?int $id, bool $linkingPages): void
    {
        ($this->runHook)('actionJPrestaClearCache', [
            'controller' => $controller,
            'id' => $id,
            'delete_linking_pages' => $linkingPages,
            'action_origin' => $this->moduleName,
        ]);
    }

    /**
     * Asks LiteSpeed Cache to forget the public pages with these tags.
     *
     * @param list<string> $tags
     */
    private function liteSpeed(array $tags): void
    {
        ($this->runHook)('litespeedCachePurge', ['from' => $this->moduleName, 'public' => $tags]);
    }

    /**
     * The positive whole ids, once each, in their first order.
     *
     * @param array<int|string> $ids
     *
     * @return list<int>
     */
    private static function ids(array $ids): array
    {
        $unique = [];
        foreach ($ids as $id) {
            if (is_int($id) || ctype_digit($id)) {
                $id = (int) $id;
                if ($id > 0) {
                    $unique[$id] = $id;
                }
            }
        }

        return array_values($unique);
    }
}
