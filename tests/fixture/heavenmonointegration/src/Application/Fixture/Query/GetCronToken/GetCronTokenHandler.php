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

namespace PrestaShopHeaven\MonoIntegration\Fixture\Application\Fixture\Query\GetCronToken;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Reads the generated token (the fixture keeps it simple: straight from Configuration).
 */
final class GetCronTokenHandler
{
    /**
     * The stored token, '' when there is none.
     */
    public function handle(GetCronTokenQuery $query): string
    {
        return (string) \Configuration::getGlobalValue('HEAVENMONOINTEGRATION_CRON_TOKEN');
    }
}
