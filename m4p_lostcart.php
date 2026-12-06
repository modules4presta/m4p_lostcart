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

use Symfony\Component\Translation\IdentityTranslator;

require_once __DIR__ . '/classes/PrestaLostCartForms.php';
require_once __DIR__ . '/classes/LostCartMailer.php';

class M4p_Lostcart extends Module
{
    public const CART_RULE_MARKER = 'm4p_lostcart';

    private const CONFIG_DEFAULTS = [
        'M4P_LOSTCART_CONSENT' => 1,
        'M4P_LOSTCART_CONNECT_SALES' => 0,
        'PHLOSTCART_CATEGORY_ACTIVE' => 0,
        'PHLOSTCART_CATEGORY_CAT' => 0,
    ];

    private $formErrors = [];
    private $formSuccesses = [];

    public function __construct()
    {
        $this->name = 'm4p_lostcart';
        $this->tab = 'emailing';
        $this->version = '2.5.2';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('M4P Abandoned Cart Reminders', [], 'Modules.M4plostcart.Admin');
        $this->description = $this->trans('Sends reminder e-mails with an optional one-time discount code to customers who left products in the cart.', [], 'Modules.M4plostcart.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    /**
     * Public because the form, mailer and front controllers translate through the module instance.
     */
    public function trans($id, array $parameters = [], $domain = null, $locale = null)
    {
        return parent::trans($id, $parameters, $domain, $locale);
    }

    public function install()
    {
        if (!parent::install() || !$this->createTables()) {
            return false;
        }
        if (!Configuration::hasKey('M4P_LOSTCART_TOKEN')) {
            Configuration::updateValue('M4P_LOSTCART_TOKEN', bin2hex(random_bytes(16)));
        }
        foreach (self::CONFIG_DEFAULTS as $key => $value) {
            Configuration::updateValue($key, $value);
        }
        Configuration::updateValue('M4P_LOSTCART_INSTALL_TIME', date('Y-m-d'));

        $this->insertDefaultRules();

        return true;
    }

    public function uninstall()
    {
        foreach (['rules', 'rules_history', 'rules_history_cron', 'rules_html'] as $table) {
            Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'm4p_lostcart_' . $table . '`');
        }
        $keys = array_merge(array_keys(self::CONFIG_DEFAULTS), [
            'M4P_LOSTCART_TOKEN',
            'M4P_LOSTCART_LAST_TIME',
            'M4P_LOSTCART_INSTALL_TIME',
            'M4P_LOSTCART_TEST_EMAILS',
        ]);
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    public function createTables(): bool
    {
        $prefix = _DB_PREFIX_ . 'm4p_lostcart_';
        $engine = _MYSQL_ENGINE_;
        $sqls = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}rules` (
                `rule_id` int(11) NOT NULL AUTO_INCREMENT,
                `created_date` datetime NOT NULL,
                `discount_active` varchar(3) NOT NULL DEFAULT 'YES',
                `discount` int(3) NOT NULL DEFAULT 0,
                `delay` int(3) NOT NULL DEFAULT 0,
                `delay_type` varchar(12) NOT NULL DEFAULT 'hours',
                `recipient` varchar(12) NOT NULL DEFAULT '0',
                `is_active` tinyint(1) NOT NULL DEFAULT 0,
                `expiration` int(11) NOT NULL DEFAULT 24,
                `title` varchar(255) DEFAULT NULL,
                `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`rule_id`),
                KEY `is_deleted` (`is_deleted`),
                KEY `is_active` (`is_active`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$prefix}rules_history` (
                `rule_history_id` int(11) NOT NULL AUTO_INCREMENT,
                `rule_id` int(11) NOT NULL,
                `sent_date` datetime NOT NULL,
                `email` varchar(255) NOT NULL,
                `title` varchar(255) DEFAULT NULL,
                `cart_id` int(11) NOT NULL,
                `customer_id` int(11) NOT NULL,
                PRIMARY KEY (`rule_history_id`),
                KEY `rule_id` (`rule_id`),
                KEY `email` (`email`),
                KEY `cart_id` (`cart_id`),
                KEY `customer_id` (`customer_id`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$prefix}rules_history_cron` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `date` datetime NOT NULL,
                `sent` int(11) NOT NULL,
                `title` varchar(255) NOT NULL,
                `rule_id` int(11) NOT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$prefix}rules_html` (
                `id_html` int(11) NOT NULL AUTO_INCREMENT,
                `id_rule` int(11) NOT NULL,
                `html` text NOT NULL,
                `title` varchar(255) DEFAULT NULL,
                `id_lang` int(11) NOT NULL,
                PRIMARY KEY (`id_html`),
                KEY `id_rule` (`id_rule`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
        ];
        foreach ($sqls as $sql) {
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Two reminders without a coupon for guests and customers: after 24 h and, if the cart is still not
     * ordered, 72 h after the first one.
     */
    private function insertDefaultRules(): void
    {
        $defaultLocale = (new Language((int) Configuration::get('PS_LANG_DEFAULT')))->locale;
        $rules = [24, 72];
        $groups = array_unique(array_filter([
            (int) Configuration::get('PS_GUEST_GROUP'),
            (int) Configuration::get('PS_CUSTOMER_GROUP'),
        ]));
        foreach ($groups as $idGroup) {
            foreach ($rules as $delay) {
                Db::getInstance()->insert('m4p_lostcart_rules', [
                    'created_date' => date('Y-m-d H:i:s'),
                    'discount_active' => 'NO',
                    'discount' => 0,
                    'delay' => $delay,
                    'delay_type' => 'hours',
                    'recipient' => (string) $idGroup,
                    'is_active' => 1,
                    'expiration' => 72,
                    'title' => pSQL($this->getDefaultTitle($delay, $defaultLocale)),
                ]);
                $idRule = (int) Db::getInstance()->Insert_ID();
                foreach (Language::getLanguages(false) as $lang) {
                    Db::getInstance()->insert('m4p_lostcart_rules_html', [
                        'id_rule' => $idRule,
                        'html' => pSQL($this->getDefaultHtml($lang['locale'], false), true),
                        'title' => pSQL($this->getDefaultTitle($delay, $lang['locale'])),
                        'id_lang' => (int) $lang['id_lang'],
                    ]);
                }
            }
        }
    }

    private function getDefaultTitle(int $delay, string $locale): string
    {
        return $delay > 24
            ? $this->trans('Reminder: the products in your cart', [], 'Modules.M4plostcart.Admin', $locale)
            : $this->trans('Your products are waiting in the cart', [], 'Modules.M4plostcart.Admin', $locale);
    }

    /**
     * Message body of a rule (the e-mail layout from mails/<iso>/default.html wraps it).
     */
    public function getDefaultHtml(string $locale, bool $withDiscount): string
    {
        $button = 'display:inline-block;padding:13px 28px;border-radius:6px;background-color:#222222;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;';
        $html = '<div style="font-family:Open sans, arial, sans-serif;font-size:14px;line-height:22px;color:#363A41;">';
        $html .= '<p style="margin:0 0 16px;">' . $this->trans('The products you selected are still waiting in your cart at {shop_name}. We saved them for you, so you can come back to your order whenever you like.', [], 'Modules.M4plostcart.Shop', $locale) . '</p>';
        $html .= '{list}';
        if ($withDiscount) {
            $html .= '<p style="margin:16px 0 0;">' . $this->trans('Use the code {code} for your {discount} percent discount. It is valid until {date}, {time}.', [], 'Modules.M4plostcart.Shop', $locale) . '</p>';
        }
        $html .= '<p style="margin:24px 0;text-align:center;"><a href="{url}" style="' . $button . '">' . $this->trans('Return to cart', [], 'Modules.M4plostcart.Shop', $locale) . '</a></p>';
        $html .= '<p style="margin:0;color:#656565;">' . $this->trans('Questions about a product or delivery? Reply to this message and we will gladly help.', [], 'Modules.M4plostcart.Shop', $locale) . '</p>';
        $html .= '</div>';

        return $html;
    }

    /**
     * A rule creates a discount code only when it is switched on and the discount is above zero.
     */
    public static function ruleHasCode(array $rule): bool
    {
        return ($rule['discount_active'] ?? '') === 'YES' && (int) ($rule['discount'] ?? 0) > 0;
    }

    /**
     * Amount with the unit in the plural form of the language, e.g. "1 godzina", "3 godziny", "5 godzin".
     *
     * @param string $unit days, hours or minutes
     */
    public function formatDuration(int $amount, string $unit, ?string $locale = null): string
    {
        $locale = $locale ?: (string) $this->context->language->locale;
        switch ($unit) {
            case 'days':
                $forms = $this->trans('%count% day|%count% days', [], 'Modules.M4plostcart.Admin', $locale);
                break;
            case 'minutes':
                $forms = $this->trans('%count% minute|%count% minutes', [], 'Modules.M4plostcart.Admin', $locale);
                break;
            default:
                $forms = $this->trans('%count% hour|%count% hours', [], 'Modules.M4plostcart.Admin', $locale);
        }

        // The shop translator passes the catalogue locale as "pl-PL", for which Symfony always picks the first
        // plural form; the plural rules need "pl_PL".
        return (new IdentityTranslator())->trans($forms, ['%count%' => $amount], null, str_replace('-', '_', $locale));
    }

    public function getContent()
    {
        PrestaLostCartForms::init($this);

        $this->context->controller->addJS($this->_path . 'assets/js/main.js');

        $backUrl = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules');
        $ruleId = (int) Tools::getValue('rule_id');
        $formUrl = $backUrl . ($ruleId ? '&updatem4p_lostcart=1&rule_id=' . $ruleId : '');

        if (Tools::getValue('msg_success')) {
            $this->formSuccesses[] = Tools::getValue('msg_success');
        }

        if (Tools::isSubmit('submitSaveSettings')) {
            $this->saveSettings();
            Tools::redirectAdmin($backUrl . '&msg_success=' . urlencode($this->trans('Settings saved.', [], 'Modules.M4plostcart.Admin')));
        }

        if (Tools::getIsset('deletem4p_lostcart') && $ruleId) {
            PrestaLostCartForms::deleteRule($ruleId);
            Tools::redirectAdmin($backUrl . '&msg_success=' . urlencode($this->trans('The rule was deleted.', [], 'Modules.M4plostcart.Admin')));
        }

        if (Tools::getIsset('1m4p_lostcart') && $ruleId) {
            PrestaLostCartForms::changeStatusRule($ruleId);
            Tools::redirectAdmin($backUrl . '&msg_success=' . urlencode($this->trans('The status was changed.', [], 'Modules.M4plostcart.Admin')));
        }

        $isRuleSubmit = Tools::isSubmit('submitRule') || Tools::isSubmit('submit_and_stay');
        if ($isRuleSubmit) {
            $this->formErrors = PrestaLostCartForms::validateRule();
        }
        if ($isRuleSubmit && !$this->formErrors) {
            try {
                $ruleId = PrestaLostCartForms::saveRule($ruleId);
                $saved = urlencode($this->trans('The rule was saved.', [], 'Modules.M4plostcart.Admin'));
                if (Tools::isSubmit('submit_and_stay')) {
                    Tools::redirectAdmin($backUrl . '&updatem4p_lostcart=1&rule_id=' . $ruleId . '&msg_success=' . $saved);
                }
                Tools::redirectAdmin($backUrl . '&msg_success=' . $saved);
            } catch (Exception $exception) {
                $this->formErrors[] = $this->trans('The rule was not saved.', [], 'Modules.M4plostcart.Admin');
            }
        }

        if (Tools::getIsset('report')) {
            return $this->renderMessages() . $this->renderReport(
                $this->trans('Sent e-mails', [], 'Modules.M4plostcart.Admin'),
                'rule_history_id',
                PrestaLostCartForms::getRulesHistoryListValues(),
                PrestaLostCartForms::getRulesHistoryList(),
                '&report=1'
            );
        }
        if (Tools::getIsset('report_cron')) {
            return $this->renderMessages() . $this->renderReport(
                $this->trans('Cron runs', [], 'Modules.M4plostcart.Admin'),
                'id',
                PrestaLostCartForms::getRulesHistoryCronListValues(),
                PrestaLostCartForms::getRulesHistoryCronList(),
                '&report_cron=1'
            );
        }

        if (Tools::isSubmit('newrulelostcart') || $ruleId) {
            $title = $ruleId ? $this->trans('Edit rule', [], 'Modules.M4plostcart.Admin') : $this->trans('New rule', [], 'Modules.M4plostcart.Admin');

            return $this->renderMessages()
                . $this->renderForm(PrestaLostCartForms::getRuleForm($title), PrestaLostCartForms::getRuleFormValues($isRuleSubmit, $ruleId), $backUrl, $formUrl);
        }

        return $this->renderMessages() . $this->renderRulesList() . $this->renderPanel($backUrl);
    }

    private function saveSettings(): void
    {
        $category = Tools::getValue('categoryBox');
        $category = is_array($category) ? (int) reset($category) : (int) $category;

        Configuration::updateValue('PHLOSTCART_CATEGORY_ACTIVE', (int) Tools::getValue('PHLOSTCART_CATEGORY_ACTIVE'));
        Configuration::updateValue('PHLOSTCART_CATEGORY_CAT', $category);
        Configuration::updateValue('M4P_LOSTCART_INSTALL_TIME', Validate::isDate(Tools::getValue('M4P_LOSTCART_INSTALL_TIME')) ? Tools::getValue('M4P_LOSTCART_INSTALL_TIME') : date('Y-m-d'));
        Configuration::updateValue('M4P_LOSTCART_CONNECT_SALES', (int) Tools::getValue('M4P_LOSTCART_CONNECT_SALES'));
        Configuration::updateValue('M4P_LOSTCART_CONSENT', (int) Tools::getValue('M4P_LOSTCART_CONSENT'));
    }

    private function renderMessages(): string
    {
        $this->context->smarty->assign([
            'form_errors' => $this->formErrors,
            'form_successes' => $this->formSuccesses,
        ]);

        return $this->context->smarty->fetch($this->local_path . 'views/templates/admin/messages.tpl');
    }

    private function renderPanel(string $backUrl): string
    {
        $token = Configuration::get('M4P_LOSTCART_TOKEN');
        $link = $this->context->link;
        $categories = new HelperTreeCategories('associated-categories-tree');
        $categories->setUseCheckBox(false)->setUseSearch(true)->setSelectedCategories([(int) Configuration::get('PHLOSTCART_CATEGORY_CAT')]);

        $this->context->smarty->assign([
            'cron_link' => $link->getModuleLink($this->name, 'LostCartCron', ['token' => $token, 'ajax' => 1]),
            'cron_link_delete' => $link->getModuleLink($this->name, 'LostCartDelete', ['token' => $token]),
            'test_link' => $link->getModuleLink($this->name, 'LostCartTest'),
            'token' => $token,
            'test_email' => Configuration::get('M4P_LOSTCART_TEST_EMAILS') ?: Configuration::get('PS_SHOP_EMAIL'),
            'url_report' => $backUrl . '&report=1',
            'url_report_cron' => $backUrl . '&report_cron=1',
            'install_time' => Configuration::get('M4P_LOSTCART_INSTALL_TIME'),
            'connect_sales' => (int) Configuration::get('M4P_LOSTCART_CONNECT_SALES'),
            'consent' => (int) Configuration::get('M4P_LOSTCART_CONSENT'),
            'category_active' => (int) Configuration::get('PHLOSTCART_CATEGORY_ACTIVE'),
            'helper_category' => $categories->render(),
            'customers' => $this->getRemindedCustomers(),
            'products' => $this->getRemindedProducts(),
        ]);

        return $this->context->smarty->fetch($this->local_path . 'views/templates/admin/panel.tpl');
    }

    private function getRemindedCustomers(): array
    {
        $sql = 'SELECT DISTINCT c.id_customer, c.firstname, c.lastname, c.email
            FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_history` prh
            INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = prh.customer_id
            WHERE c.email <> \'\'';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    private function getRemindedProducts(): array
    {
        $sql = 'SELECT DISTINCT prh.cart_id, c.date_upd
            FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_history` prh
            INNER JOIN `' . _DB_PREFIX_ . 'cart` c ON c.id_cart = prh.cart_id
            ORDER BY prh.cart_id ASC';

        $data = [];
        foreach (Db::getInstance()->executeS($sql) ?: [] as $cart) {
            foreach ((new Cart((int) $cart['cart_id']))->getProducts() as $product) {
                $key = $product['id_product'] . '_' . $product['id_product_attribute'];
                $count = isset($data[$key]) ? $data[$key]['count'] + 1 : 1;
                $quantity = (isset($data[$key]) ? $data[$key]['qty'] : 0) + (int) $product['quantity'];
                $data[$key] = [
                    'name' => Product::getProductName($product['id_product'], $product['id_product_attribute']),
                    'count' => $count,
                    'qty' => $quantity,
                    'avg_count' => (int) floor($quantity / $count),
                    'last_drop' => $cart['date_upd'],
                ];
            }
        }

        return $data;
    }

    private function renderRulesList(): string
    {
        $helper = new HelperList();
        $helper->title = $this->trans('Abandoned cart rules', [], 'Modules.M4plostcart.Admin');
        $helper->table = $this->name;
        $helper->no_link = true;
        $helper->shopLinkType = '';
        $helper->identifier = 'rule_id';
        $helper->actions = ['edit', 'delete'];

        $idLang = (int) $this->context->language->id;
        $values = PrestaLostCartForms::getRulesListValues();
        foreach ($values as &$value) {
            $withDiscount = self::ruleHasCode($value);
            $value['discount_active'] = $withDiscount ? $this->trans('Yes', [], 'Modules.M4plostcart.Admin') : $this->trans('No', [], 'Modules.M4plostcart.Admin');
            $value['discount'] = $withDiscount ? $value['discount'] . '%' : '--';
            $value['delay'] = $this->formatDuration((int) $value['delay'], $value['delay_type']);
            $value['expiration'] = $withDiscount ? $this->formatDuration((int) $value['expiration'], 'hours') : '--';
            $value['recipient'] = Db::getInstance()->getValue('SELECT `name` FROM `' . _DB_PREFIX_ . 'group_lang` WHERE `id_group` = ' . (int) $value['recipient'] . ' AND `id_lang` = ' . $idLang);
        }
        unset($value);

        $helper->listTotal = count($values);
        $helper->tpl_vars = ['show_filters' => false];
        $helper->toolbar_btn['new'] = [
            'href' => $this->context->link->getAdminLink('AdminModules', false)
                . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name
                . '&newrulelostcart=1&token=' . Tools::getAdminTokenLite('AdminModules'),
            'desc' => $this->trans('New rule', [], 'Modules.M4plostcart.Admin'),
        ];
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;

        return $helper->generateList($values, PrestaLostCartForms::getRulesList());
    }

    private function renderReport(string $title, string $identifier, array $values, array $fields, string $reportQuery): string
    {
        $helper = new HelperList();
        $helper->title = $title;
        $helper->table = $this->name;
        $helper->no_link = true;
        $helper->shopLinkType = '';
        $helper->identifier = $identifier;
        $helper->listTotal = count($values);
        $helper->tpl_vars = ['show_filters' => false];
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name
            . $reportQuery;

        return $helper->generateList($values, $fields);
    }

    private function renderForm(array $form, array $values, string $backUrl, string $formUrl): string
    {
        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->module = $this;
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitRule';
        $helper->currentIndex = $formUrl;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->tpl_vars = [
            'fields_value' => $values,
            'id_language' => $this->context->language->id,
            'languages' => $this->context->controller->getLanguages(),
            'back_url' => $backUrl,
            'show_cancel_button' => true,
        ];

        return $helper->generateForm($form);
    }
}
