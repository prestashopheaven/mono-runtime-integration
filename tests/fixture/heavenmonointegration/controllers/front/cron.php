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

use PrestaShopHeaven\MonoIntegration\Fixture\Application\Fixture\Command\RecordCronRun\RecordCronRunCommand;
use PrestaShopHeaven\MonoIntegration\Fixture\Application\Fixture\Query\GetCronToken\GetCronTokenQuery;
use PrestaShopHeaven\Runtime\Cqrs\ModuleCommandBus;
use PrestaShopHeaven\Runtime\Cron\CronFrontController;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The fixture's cron URL on runtime-cron: only the token and the job are the module's.
 */
class HeavenmonointegrationCronModuleFrontController extends CronFrontController
{
    /**
     * The generated token, from the bus.
     */
    protected function expectedToken(ModuleCommandBus $bus): string
    {
        return (string) $bus->handle(new GetCronTokenQuery());
    }

    /**
     * Counts the run; ?fail=1 makes it fail, for the error test.
     *
     * @return array<string, mixed>
     */
    protected function runCron(ModuleCommandBus $bus, int $shopId): array
    {
        if (Tools::getValue('fail') === '1') {
            throw new RuntimeException('Failed on purpose (secret details).');
        }

        return ['shop' => $shopId, 'runs' => $bus->handle(new RecordCronRunCommand($shopId))];
    }
}
