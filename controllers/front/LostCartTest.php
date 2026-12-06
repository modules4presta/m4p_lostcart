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

class m4p_lostcartLostCartTestModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        header('Content-Type: text/plain; charset=utf-8');

        // The test sends to any address typed in the back office, so it needs the module's token.
        if (!hash_equals((string) Configuration::get('M4P_LOSTCART_TOKEN'), (string) Tools::getValue('token'))) {
            exit('Invalid token.');
        }

        $emails = array_filter(array_map('trim', explode("\n", (string) Tools::getValue('test_emails'))), [Validate::class, 'isEmail']);
        if (!$emails) {
            exit('No valid e-mail address given.');
        }
        Configuration::updateValue('M4P_LOSTCART_TEST_EMAILS', implode("\n", $emails));

        $rules = Db::getInstance()->executeS('SELECT * FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules` WHERE `is_active` = 1 AND `is_deleted` = 0 ORDER BY `discount` DESC') ?: [];
        if (!$rules) {
            exit('No enabled rules.');
        }

        $idLang = (int) $this->context->language->id;
        $locale = $this->context->language->locale;
        $currency = $this->context->currency;
        $expiresAt = new DateTime('+1 day');
        $lines = $this->getSampleLines($idLang);
        $list = LostCartMailer::renderList($lines, (float) array_sum(array_column($lines, 'total')), $currency->iso_code, $locale);
        $sent = 0;

        foreach ($rules as $rule) {
            $message = Db::getInstance()->getValue('SELECT `html` FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_html` WHERE `id_rule` = ' . (int) $rule['rule_id'] . ' AND `id_lang` = ' . $idLang);
            if (!$message) {
                continue;
            }
            $codeTags = array_fill_keys(LostCartMailer::CODE_TAGS, '');
            if (M4p_Lostcart::ruleHasCode($rule)) {
                $codeTags['{discount}'] = (string) (int) $rule['discount'];
                $codeTags['{code}'] = 'TEST1234';
                $codeTags['{date}'] = $expiresAt->format('d.m.Y');
                $codeTags['{time}'] = $expiresAt->format('H:i');
            } else {
                $message = LostCartMailer::removeCodeWording($message);
            }
            $tags = $codeTags + [
                '{url}' => $this->context->link->getPageLink('index', true, $idLang),
                '{list}' => $list,
                '{shop_name}' => Configuration::get('PS_SHOP_NAME'),
            ];
            foreach ($emails as $email) {
                $customer = new Customer();
                $customer->firstname = 'Test';
                $customer->lastname = '';
                if (LostCartMailer::send($idLang, trim(LostCartMailer::replaceTags($rule['title'], $tags)), LostCartMailer::replaceTags($message, $tags), $tags['{url}'], $customer, $email)) {
                    ++$sent;
                }
            }
        }

        exit($sent > 0 ? 'ok' : 'No messages were sent.');
    }

    /**
     * Three catalogue products standing in for a cart.
     *
     * @return array<int, array{name: string, attributes: string, image: string, quantity: int, total: float}>
     */
    private function getSampleLines(int $idLang): array
    {
        $lines = [];
        foreach (Product::getProducts($idLang, 0, 3, 'id_product', 'ASC', false, true) as $product) {
            $cover = Product::getCover((int) $product['id_product']);
            $lines[] = [
                'name' => $product['name'],
                'attributes' => '',
                'image' => $cover ? $this->context->link->getImageLink($product['link_rewrite'], $cover['id_image'], 'small_default') : '',
                'quantity' => 1,
                'total' => (float) Product::getPriceStatic((int) $product['id_product']),
            ];
        }

        return $lines;
    }
}
