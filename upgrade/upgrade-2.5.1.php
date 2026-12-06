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

/**
 * Drops columns the module does not use; the messages of rules live in m4p_lostcart_rules_html. A message kept
 * only in the rules table is copied there first.
 */
function upgrade_module_2_5_1(M4p_Lostcart $module): bool
{
    $db = Db::getInstance();
    $rules = _DB_PREFIX_ . 'm4p_lostcart_rules';

    if (!m4p_lostcart_drop_columns('m4p_lostcart_rules_html', ['date_add', 'date_upd'])) {
        return false;
    }

    if (m4p_lostcart_has_column('m4p_lostcart_rules', 'html') && m4p_lostcart_has_column('m4p_lostcart_rules', 'id_lang')) {
        $copied = $db->execute(
            'INSERT INTO `' . _DB_PREFIX_ . "m4p_lostcart_rules_html` (`id_rule`, `html`, `id_lang`)
            SELECT r.`rule_id`, r.`html`, IF(r.`id_lang` > 0, r.`id_lang`, " . (int) Configuration::get('PS_LANG_DEFAULT') . ")
            FROM `{$rules}` r
            WHERE r.`html` IS NOT NULL AND r.`html` <> ''
            AND NOT EXISTS (SELECT 1 FROM `" . _DB_PREFIX_ . 'm4p_lostcart_rules_html` h WHERE h.`id_rule` = r.`rule_id`)'
        );
        if (!$copied) {
            return false;
        }
    }

    return m4p_lostcart_drop_columns('m4p_lostcart_rules', ['html', 'id_lang'])
        && m4p_lostcart_drop_columns('m4p_lostcart_rules_history', ['html']);
}

function m4p_lostcart_has_column(string $table, string $column): bool
{
    return (bool) Db::getInstance()->executeS('SHOW COLUMNS FROM `' . bqSQL(_DB_PREFIX_ . $table) . "` LIKE '" . pSQL($column) . "'");
}

/**
 * @param string[] $columns dropped when present, so the upgrade can run again
 */
function m4p_lostcart_drop_columns(string $table, array $columns): bool
{
    foreach ($columns as $column) {
        if (!m4p_lostcart_has_column($table, $column)) {
            continue;
        }
        if (!Db::getInstance()->execute('ALTER TABLE `' . bqSQL(_DB_PREFIX_ . $table) . '` DROP COLUMN `' . bqSQL($column) . '`')) {
            return false;
        }
    }

    return true;
}
