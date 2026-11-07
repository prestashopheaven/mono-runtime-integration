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

namespace PrestaShopHeaven\MonoIntegration\Fixture\Application\Fixture\Command\RecordCronRun;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The job of the fixture's cron URL: count one run for a shop.
 */
final class RecordCronRunCommand
{
    /**
     * Holds the shop of the cron URL.
     */
    public function __construct(public readonly int $shopId)
    {
    }
}
