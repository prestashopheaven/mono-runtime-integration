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

namespace PrestaShopHeaven\MonoIntegration\Fixture\Install;

use PrestaShopHeaven\Runtime\Kit\Definition\AbstractModuleDefinition;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The fixture's cron token (a generated secret) and a run counter.
 */
final class ModuleDefinition extends AbstractModuleDefinition
{
    public const CONFIGURATION = ['HEAVENMONOINTEGRATION_RUNS' => 0];

    public const GENERATED_CONFIGURATION = ['HEAVENMONOINTEGRATION_CRON_TOKEN'];
}
