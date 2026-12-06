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

class m4p_lostcartLostCartCronModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();
        if (Tools::getValue('action') === 'login') {
            Tools::redirect($this->context->link->getPageLink('index'));
        }
        header('Content-Type: text/plain; charset=utf-8');

        if (!hash_equals((string) Configuration::get('M4P_LOSTCART_TOKEN'), (string) Tools::getValue('token'))) {
            exit('Invalid token.');
        }

        $now = date('Y-m-d H:i:s');
        try {
            $rules = $this->getRules();
            $carts = $rules ? $this->getLostCarts($now) : [];
            $sentCount = 0;
            $sentTo = [];

            foreach ($rules as $rule) {
                foreach ($carts as $cart) {
                    if ($this->processCart($rule, $cart, $now, $sentTo)) {
                        $sentTo[$cart['email']] = true;
                        ++$sentCount;
                    }
                }
            }
            Configuration::updateValue('M4P_LOSTCART_LAST_TIME', $now);
        } catch (Exception $e) {
            exit('Error: ' . $e->getMessage());
        }

        exit($carts ? 'ok: ' . $sentCount : 'ok: no carts to remind');
    }

    /**
     * @param array<string, bool> $sentTo addresses already reminded in this run (one e-mail per address)
     */
    private function processCart(array $rule, array $cart, string $now, array $sentTo): bool
    {
        if (!Validate::isEmail($cart['email']) || isset($sentTo[$cart['email']])) {
            return false;
        }
        if (!in_array((int) $rule['recipient'], array_map('intval', Customer::getGroupsStatic((int) $cart['id_customer'])), true)) {
            return false;
        }

        $delay = (int) $rule['delay'] . ' ' . $rule['delay_type'];
        $dueAt = date('Y-m-d H:i:s', strtotime('+' . $delay, strtotime($cart['date_upd'])));
        if ($dueAt > $now || !$this->isDelayAfterLastReminder((int) $cart['id_cart'], $delay)) {
            return false;
        }
        if ($this->wasSent((int) $rule['rule_id'], $cart['email'], (int) $cart['id_cart'])) {
            return false;
        }

        $idLang = (int) $cart['id_lang'];
        $message = Db::getInstance()->getValue('SELECT `html` FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_html` WHERE `id_rule` = ' . (int) $rule['rule_id'] . ' AND `id_lang` = ' . $idLang);
        if (!$message) {
            return false;
        }

        $codeTags = array_fill_keys(LostCartMailer::CODE_TAGS, '');
        if (M4p_Lostcart::ruleHasCode($rule)) {
            $expiresAt = (new DateTime())->modify('+' . (int) $rule['expiration'] . ' hours');
            $codeTags['{discount}'] = (string) (int) $rule['discount'];
            $codeTags['{code}'] = $this->generateCode(8);
            $codeTags['{date}'] = $expiresAt->format('d.m.Y');
            $codeTags['{time}'] = $expiresAt->format('H:i');
            if (!$this->addCartRule($rule, $cart, $expiresAt->format('Y-m-d H:i:s'), $codeTags['{code}'])) {
                return false;
            }
        } else {
            $message = LostCartMailer::removeCodeWording($message);
        }

        $cartObject = new Cart((int) $cart['id_cart']);
        $currencyIso = Currency::getIsoCodeById((int) $cartObject->id_currency) ?: Context::getContext()->currency->iso_code;
        $locale = (new Language($idLang))->locale;
        $lines = [];
        foreach ($cartObject->getProducts() as $product) {
            $lines[] = [
                'name' => $product['name'],
                'attributes' => (string) ($product['attributes_small'] ?? ''),
                'image' => empty($product['id_image']) ? '' : $this->context->link->getImageLink($product['link_rewrite'], $product['id_image'], 'small_default'),
                'quantity' => (int) $product['cart_quantity'],
                'total' => (float) $product['total_wt'],
            ];
        }

        $tags = $codeTags + [
            '{url}' => $this->getRecoverUrl((int) $cart['id_cart'], $idLang),
            '{list}' => LostCartMailer::renderList($lines, (float) $cartObject->getOrderTotal(true, Cart::ONLY_PRODUCTS), $currencyIso, $locale),
            '{shop_name}' => Configuration::get('PS_SHOP_NAME'),
        ];
        $subject = trim(LostCartMailer::replaceTags($rule['title'], $tags));
        $customer = new Customer((int) $cart['id_customer']);

        if (!LostCartMailer::send($idLang, $subject, LostCartMailer::replaceTags($message, $tags), $tags['{url}'], $customer, $cart['email'])) {
            return false;
        }

        $this->logRun($rule, $cart['email']);
        Db::getInstance()->insert('m4p_lostcart_rules_history', [
            'rule_id' => (int) $rule['rule_id'],
            'sent_date' => date('Y-m-d H:i:s'),
            'email' => pSQL($cart['email']),
            'title' => pSQL($subject),
            'cart_id' => (int) $cart['id_cart'],
            'customer_id' => (int) $cart['id_customer'],
        ]);

        return true;
    }

    /**
     * Core's signed cart recovery link (FrontController::recoverCart): restores the cart and the customer's
     * session, as the back office "send cart to customer" e-mail does.
     */
    private function getRecoverUrl(int $idCart, int $idLang): string
    {
        return $this->context->link->getPageLink(
            'order',
            true,
            $idLang,
            'recover_cart=' . $idCart . '&token_cart=' . md5(_COOKIE_KEY_ . 'recover_cart_' . $idCart)
        );
    }

    private function isDelayAfterLastReminder(int $idCart, string $delay): bool
    {
        $sentDate = Db::getInstance()->getValue('SELECT `sent_date` FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_history` WHERE `cart_id` = ' . $idCart . ' ORDER BY `rule_history_id` DESC');
        if (!$sentDate) {
            return true;
        }

        return date('Y-m-d H:i:s', strtotime('+' . $delay, strtotime($sentDate))) < date('Y-m-d H:i:s');
    }

    private function wasSent(int $idRule, string $email, int $idCart): bool
    {
        return (bool) Db::getInstance()->getValue('SELECT 1 FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_history` WHERE `rule_id` = ' . $idRule . ' AND `email` = \'' . pSQL($email) . '\' AND `cart_id` = ' . $idCart);
    }

    private function addCartRule(array $rule, array $cart, string $expiresAt, string $code): bool
    {
        $db = Db::getInstance();
        $categoryRestriction = (int) Configuration::get('PHLOSTCART_CATEGORY_ACTIVE') === 1;
        $now = date('Y-m-d H:i:s');

        $inserted = $db->insert('cart_rule', [
            'id_customer' => (int) $cart['id_customer'],
            'date_from' => $now,
            'date_to' => pSQL($expiresAt),
            'description' => pSQL(M4p_Lostcart::CART_RULE_MARKER),
            'quantity_per_user' => 1,
            'quantity' => 1,
            'priority' => 1,
            'partial_use' => 0,
            'code' => pSQL($code),
            'minimum_amount' => 0,
            'minimum_amount_tax' => 0,
            'minimum_amount_currency' => 0,
            'minimum_amount_shipping' => 0,
            'country_restriction' => 0,
            'carrier_restriction' => 0,
            'group_restriction' => 0,
            'cart_rule_restriction' => Configuration::get('M4P_LOSTCART_CONNECT_SALES') ? 0 : 1,
            'product_restriction' => (int) $categoryRestriction,
            'shop_restriction' => 0,
            'free_shipping' => 0,
            'reduction_percent' => (float) $rule['discount'],
            'reduction_amount' => 0,
            'reduction_tax' => 0,
            'reduction_currency' => (int) Configuration::get('PS_CURRENCY_DEFAULT'),
            'reduction_product' => 0,
            'gift_product' => 0,
            'gift_product_attribute' => 0,
            'highlight' => 0,
            'active' => 1,
            'date_add' => $now,
            'date_upd' => $now,
        ]);
        if (!$inserted) {
            return false;
        }
        $idCartRule = (int) $db->Insert_ID();

        if ($categoryRestriction) {
            $db->insert('cart_rule_product_rule_group', ['id_cart_rule' => $idCartRule, 'quantity' => 1]);
            $db->insert('cart_rule_product_rule', ['id_product_rule_group' => (int) $db->Insert_ID(), 'type' => 'categories']);
            $db->insert('cart_rule_product_rule_value', [
                'id_product_rule' => (int) $db->Insert_ID(),
                'id_item' => (int) Configuration::get('PHLOSTCART_CATEGORY_CAT'),
            ]);
        }

        $module = Module::getInstanceByName('m4p_lostcart');
        foreach (Language::getLanguages(false) as $language) {
            $db->insert('cart_rule_lang', [
                'id_cart_rule' => $idCartRule,
                'id_lang' => (int) $language['id_lang'],
                'name' => pSQL($module->trans('Abandoned cart', [], 'Modules.M4plostcart.Shop', $language['locale'])),
            ]);
        }

        return true;
    }

    private function generateCode(int $length): string
    {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        do {
            $code = '';
            for ($i = 0; $i < $length; ++$i) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
        } while (CartRule::cartRuleExists($code));

        return $code;
    }

    /**
     * Latest cart of every customer since the install date that is not ordered and holds products. With
     * M4P_LOSTCART_CONSENT only customers who agreed to commercial e-mails (newsletter or partner offers).
     */
    private function getLostCarts(string $now): array
    {
        $consent = Configuration::get('M4P_LOSTCART_CONSENT') ? ' AND (pc.newsletter = 1 OR pc.optin = 1)' : '';
        $sql = 'SELECT pca.*, pc.email, pc.id_customer
                FROM `' . _DB_PREFIX_ . 'cart` AS pca
                INNER JOIN `' . _DB_PREFIX_ . 'customer` AS pc ON pc.id_customer = pca.id_customer AND pc.deleted = 0' . $consent . '
                INNER JOIN (
                    SELECT id_customer, MAX(id_cart) AS latest_id_cart
                    FROM `' . _DB_PREFIX_ . "cart`
                    WHERE date_add >= '" . pSQL(Configuration::get('M4P_LOSTCART_INSTALL_TIME')) . "' AND date_add <= '" . pSQL($now) . "'
                    GROUP BY id_customer
                ) AS latest_cart ON pca.id_cart = latest_cart.latest_id_cart
                WHERE EXISTS (SELECT 1 FROM `" . _DB_PREFIX_ . 'cart_product` cp WHERE cp.id_cart = pca.id_cart)
                AND NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'orders` o WHERE o.id_cart = pca.id_cart)
                ORDER BY pca.id_cart DESC';

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql) ?: [];
    }

    private function getRules(): array
    {
        $query = new DbQuery();
        $query->select('*')->from('m4p_lostcart_rules')->where('is_active = 1 AND is_deleted = 0')->orderBy('delay_type DESC, delay ASC');

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($query->build()) ?: [];
    }

    private function logRun(array $rule, string $email): void
    {
        if (!M4p_Lostcart::ruleHasCode($rule)) {
            return;
        }
        $delay = $this->module->formatDuration((int) $rule['delay'], $rule['delay_type'], 'en-US');
        Db::getInstance()->insert('m4p_lostcart_rules_history_cron', [
            'date' => date('Y-m-d H:i:s'),
            'sent' => 1,
            'title' => pSQL('Discount ' . (int) $rule['discount'] . '% sent after ' . $delay . ' to ' . $email),
            'rule_id' => (int) $rule['rule_id'],
        ]);
    }
}
