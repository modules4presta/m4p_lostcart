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
 * Adds the e-mail subject per language to m4p_lostcart_rules_html, filled with the subject the rule has now.
 */
function upgrade_module_2_5_2(M4p_Lostcart $module): bool
{
    $db = Db::getInstance();
    $messages = _DB_PREFIX_ . 'm4p_lostcart_rules_html';
    $rules = _DB_PREFIX_ . 'm4p_lostcart_rules';

    if (!$db->executeS("SHOW COLUMNS FROM `{$messages}` LIKE 'title'")
        && !$db->execute("ALTER TABLE `{$messages}` ADD COLUMN `title` varchar(255) DEFAULT NULL AFTER `html`")) {
        return false;
    }

    return $db->execute(
        "UPDATE `{$messages}` h INNER JOIN `{$rules}` r ON r.`rule_id` = h.`id_rule`
        SET h.`title` = r.`title`
        WHERE h.`title` IS NULL OR h.`title` = ''"
    );
}
