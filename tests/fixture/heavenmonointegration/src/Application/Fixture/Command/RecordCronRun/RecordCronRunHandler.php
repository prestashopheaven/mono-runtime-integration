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
 * Counts a run (global counter) and returns the new count.
 */
final class RecordCronRunHandler
{
    /**
     * Adds one to the counter.
     */
    public function handle(RecordCronRunCommand $command): int
    {
        $runs = (int) \Configuration::getGlobalValue('HEAVENMONOINTEGRATION_RUNS') + 1;
        \Configuration::updateGlobalValue('HEAVENMONOINTEGRATION_RUNS', $runs);

        return $runs;
    }
}
