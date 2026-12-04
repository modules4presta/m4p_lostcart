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

class m4p_lostcartLostCartDeleteModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        header('Content-Type: text/plain; charset=utf-8');

        if (!hash_equals((string) Configuration::get('M4P_LOSTCART_TOKEN'), (string) Tools::getValue('token'))) {
            exit('Invalid token.');
        }

        $ids = Db::getInstance()->executeS(
            'SELECT `id_cart_rule` FROM `' . _DB_PREFIX_ . 'cart_rule`
            WHERE `description` = \'' . pSQL(M4p_Lostcart::CART_RULE_MARKER) . '\'
            AND `date_add` <= \'' . pSQL(date('Y-m-d H:i:s', strtotime('-7 days'))) . '\''
        ) ?: [];
        foreach ($ids as $row) {
            (new CartRule((int) $row['id_cart_rule']))->delete();
        }

        exit('ok: ' . count($ids));
    }
}
