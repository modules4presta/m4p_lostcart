<?php

declare(strict_types=1);

/**
 * m4p_lostcart
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_2_5_0(M4p_Lostcart $module): bool
{
    $db = Db::getInstance();
    $prefix = _DB_PREFIX_ . 'm4p_lostcart_';

    if (!$module->createTables()) {
        return false;
    }

    if (!Configuration::hasKey('M4P_LOSTCART_TOKEN')) {
        Configuration::updateValue('M4P_LOSTCART_TOKEN', bin2hex(random_bytes(16)));
    }
    foreach (['M4P_LOSTCART_CONSENT' => 1, 'M4P_LOSTCART_CONNECT_SALES' => 0, 'PHLOSTCART_CATEGORY_ACTIVE' => 0, 'PHLOSTCART_CATEGORY_CAT' => 0] as $key => $value) {
        if (!Configuration::hasKey($key)) {
            Configuration::updateValue($key, $value);
        }
    }
    if (!Configuration::hasKey('M4P_LOSTCART_TEST_EMAILS') && Configuration::hasKey('modules4prestatestmails')) {
        Configuration::updateValue('M4P_LOSTCART_TEST_EMAILS', Configuration::get('modules4prestatestmails'));
    }
    Configuration::deleteByName('modules4prestatestmails');

    $db->execute("UPDATE `{$prefix}rules` SET `discount_active` = 'YES' WHERE `discount_active` IN ('TAK', '1')");
    $db->execute("UPDATE `{$prefix}rules` SET `discount_active` = 'NO' WHERE `discount_active` NOT IN ('YES', 'NO')");
    $db->execute("ALTER TABLE `{$prefix}rules` ALTER COLUMN `discount_active` SET DEFAULT 'YES'");

    if ($db->executeS("SHOW COLUMNS FROM `{$prefix}rules_history` LIKE 'token'")) {
        $db->execute("ALTER TABLE `{$prefix}rules_history` DROP COLUMN `token`");
    }

    $db->execute(
        'UPDATE `' . _DB_PREFIX_ . "cart_rule` SET `description` = '" . pSQL(M4p_Lostcart::CART_RULE_MARKER) . "'
        WHERE `description` = 'Wygenerowano przez moduł \"Porzucone koszyki\".'"
    );

    return true;
}
