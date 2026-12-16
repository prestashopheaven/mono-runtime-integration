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

/*
 * Unit tests of runtime-cron run without PrestaShop: only the _PS_VERSION_ guard. CronFrontController needs a real
 * shop and is tested by the fixture module of this monorepo.
 */

if (!defined('_PS_VERSION_')) {
    define('_PS_VERSION_', '0.0.0-unit');
}

// CronLock hashes the database name and table prefix when no key is passed.
if (!defined('_DB_NAME_')) {
    define('_DB_NAME_', 'unit_db');
}
if (!defined('_DB_PREFIX_')) {
    define('_DB_PREFIX_', 'ps_');
}

// AfterResponse logs a failed deferred task through PrestaShopLogger by default: a stand-in.
if (!class_exists('PrestaShopLogger', false)) {
    // phpcs:ignore PSR1.Classes.ClassDeclaration.MissingNamespace, Squiz.Classes.ClassFileName.NoMatch
    final class PrestaShopLogger
    {
        /**
         * Accepts the message instead of writing a log row.
         */
        public static function addLog(string $message, int $severity = 1): bool
        {
            return $message !== '' && $severity > 0;
        }
    }
}
