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

class PrestaLostCartForms
{
    public const TABLE_RULES = 'm4p_lostcart_rules';

    /** @var M4p_Lostcart|null */
    protected static $module;

    public static function init(M4p_Lostcart $module): M4p_Lostcart
    {
        if (self::$module === null) {
            self::$module = $module;
        }

        return self::$module;
    }

    public static function getRuleForm(string $title): array
    {
        $groups = [];
        foreach (Group::getGroups((int) Context::getContext()->language->id) as $group) {
            $groups[] = ['id' => $group['id_group'], 'name' => $group['name']];
        }

        $input = [
            [
                'type' => 'select',
                'name' => 'discount_active',
                'required' => true,
                'label' => self::$module->trans('Generate a discount code', [], 'Modules.M4plostcart.Admin'),
                'options' => [
                    'query' => [['id' => 'YES', 'name' => self::$module->trans('Yes', [], 'Modules.M4plostcart.Admin')], ['id' => 'NO', 'name' => self::$module->trans('No', [], 'Modules.M4plostcart.Admin')]],
                    'id' => 'id',
                    'name' => 'name',
                ],
            ],
            [
                'type' => 'text',
                'class' => 'fixed-width-xl',
                'required' => true,
                'name' => 'discount',
                'label' => self::$module->trans('Discount in percent', [], 'Modules.M4plostcart.Admin'),
                'form_group_class' => 'm4p-lostcart-discount-field',
            ],
            [
                'type' => 'text',
                'class' => 'fixed-width-xl',
                'name' => 'delay',
                'required' => true,
                'label' => self::$module->trans('Send the e-mail after', [], 'Modules.M4plostcart.Admin'),
                'desc' => self::$module->trans('Time from the last change of the cart. Later reminders for the same cart are counted from the previous one.', [], 'Modules.M4plostcart.Admin'),
            ],
            [
                'type' => 'select',
                'name' => 'delay_type',
                'required' => true,
                'label' => self::$module->trans('Delay unit', [], 'Modules.M4plostcart.Admin'),
                'options' => [
                    'query' => [
                        ['id' => 'days', 'name' => self::$module->trans('days', [], 'Modules.M4plostcart.Admin')],
                        ['id' => 'hours', 'name' => self::$module->trans('hours', [], 'Modules.M4plostcart.Admin')],
                        ['id' => 'minutes', 'name' => self::$module->trans('minutes', [], 'Modules.M4plostcart.Admin')],
                    ],
                    'id' => 'id',
                    'name' => 'name',
                ],
            ],
            [
                'type' => 'text',
                'class' => 'fixed-width-xl',
                'name' => 'expiration',
                'required' => true,
                'label' => self::$module->trans('Code validity (hours)', [], 'Modules.M4plostcart.Admin'),
                'desc' => self::$module->trans('The code can be used for this many hours after the e-mail is sent.', [], 'Modules.M4plostcart.Admin'),
                'form_group_class' => 'm4p-lostcart-discount-field',
            ],
            [
                'type' => 'select',
                'name' => 'recipient',
                'required' => true,
                'label' => self::$module->trans('Send to customer group', [], 'Modules.M4plostcart.Admin'),
                'options' => ['query' => $groups, 'id' => 'id', 'name' => 'name'],
            ],
            [
                'type' => 'text',
                'name' => 'title',
                'required' => true,
                'lang' => true,
                'label' => self::$module->trans('E-mail subject', [], 'Modules.M4plostcart.Admin'),
            ],
            [
                'type' => 'textarea',
                'class' => 'autoload_rte fixed-width-xxl',
                'name' => 'html',
                'required' => true,
                'label' => self::$module->trans('E-mail message', [], 'Modules.M4plostcart.Admin'),
                'desc' => self::$module->trans('Available tags: %s', ['{discount} {code} {url} {date} {time} {list} {shop_name}'], 'Modules.M4plostcart.Admin'),
                'lang' => true,
            ],
            [
                'type' => 'select',
                'name' => 'is_active',
                'required' => true,
                'label' => self::$module->trans('Status', [], 'Modules.M4plostcart.Admin'),
                'options' => [
                    'query' => [['id' => '1', 'name' => self::$module->trans('Enabled', [], 'Modules.M4plostcart.Admin')], ['id' => '0', 'name' => self::$module->trans('Disabled', [], 'Modules.M4plostcart.Admin')]],
                    'id' => 'id',
                    'name' => 'name',
                ],
            ],
        ];

        return [[
            'form' => [
                'legend' => ['title' => $title, 'icon' => 'icon-edit'],
                'input' => $input,
                'buttons' => [
                    [
                        'title' => self::$module->trans('Save', [], 'Modules.M4plostcart.Admin'),
                        'type' => 'submit',
                        'class' => 'btn btn-default pull-right',
                        'name' => 'submitRule',
                    ],
                    [
                        'title' => self::$module->trans('Save and stay', [], 'Modules.M4plostcart.Admin'),
                        'type' => 'submit',
                        'class' => 'btn pull-right',
                        'name' => 'submit_and_stay',
                    ],
                ],
            ],
        ]];
    }

    public static function getRulesList(): array
    {
        $column = static function (string $title): array {
            return ['title' => $title, 'type' => 'text', 'orderby' => false, 'search' => false];
        };

        return [
            'created_date' => $column(self::$module->trans('Created', [], 'Modules.M4plostcart.Admin')),
            'discount_active' => $column(self::$module->trans('Discount code', [], 'Modules.M4plostcart.Admin')),
            'discount' => $column(self::$module->trans('Discount', [], 'Modules.M4plostcart.Admin')),
            'delay' => $column(self::$module->trans('Delay', [], 'Modules.M4plostcart.Admin')),
            'expiration' => $column(self::$module->trans('Code validity', [], 'Modules.M4plostcart.Admin')),
            'recipient' => $column(self::$module->trans('Customer group', [], 'Modules.M4plostcart.Admin')),
            'is_active' => ['title' => self::$module->trans('Enabled', [], 'Modules.M4plostcart.Admin'), 'active' => '1', 'type' => 'bool', 'align' => 'center', 'orderby' => false, 'search' => false],
        ];
    }

    public static function getRulesHistoryList(): array
    {
        return [
            'rule_history_id' => ['title' => '#', 'type' => 'text', 'orderby' => false, 'search' => false],
            'sent_date' => ['title' => self::$module->trans('Sent', [], 'Modules.M4plostcart.Admin'), 'type' => 'text', 'orderby' => false, 'search' => false],
            'email' => ['title' => self::$module->trans('E-mail', [], 'Modules.M4plostcart.Admin'), 'type' => 'text', 'orderby' => false, 'search' => false],
        ];
    }

    public static function getRulesHistoryCronList(): array
    {
        return [
            'id' => ['title' => '#', 'type' => 'text', 'orderby' => false, 'search' => false],
            'date' => ['title' => self::$module->trans('Run at', [], 'Modules.M4plostcart.Admin'), 'type' => 'text', 'orderby' => false, 'search' => false],
            'sent' => ['title' => self::$module->trans('Sent', [], 'Modules.M4plostcart.Admin'), 'type' => 'text', 'orderby' => false, 'search' => false],
            'title' => ['title' => self::$module->trans('Description', [], 'Modules.M4plostcart.Admin'), 'type' => 'text', 'orderby' => false, 'search' => false],
        ];
    }

    public static function getRule(int $ruleId): array
    {
        $query = new DbQuery();
        $query->select('*')->from(self::TABLE_RULES)->where('rule_id = ' . $ruleId . ' AND is_deleted = 0');

        return Db::getInstance()->getRow($query->build()) ?: [];
    }

    /**
     * Message and subject of a rule in one language; the subject falls back to the rule's default one.
     *
     * @return array{html: string, title: string}|null null when the rule has no message in this language
     */
    public static function getMessage(array $rule, int $idLang): ?array
    {
        $row = Db::getInstance()->getRow('SELECT `html`, `title` FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_html` WHERE `id_rule` = ' . (int) $rule['rule_id'] . ' AND `id_lang` = ' . $idLang);
        if (!$row || (string) $row['html'] === '') {
            return null;
        }

        return [
            'html' => (string) $row['html'],
            'title' => (string) $row['title'] !== '' ? (string) $row['title'] : (string) $rule['title'],
        ];
    }

    public static function getRulesListValues(): array
    {
        $query = new DbQuery();
        $query->select('*')->from(self::TABLE_RULES)->where('is_deleted = 0');

        return Db::getInstance()->executeS($query->build()) ?: [];
    }

    public static function getRulesHistoryListValues(): array
    {
        $query = new DbQuery();
        $query->select('*')->from('m4p_lostcart_rules_history')->orderBy('rule_history_id DESC');

        return Db::getInstance()->executeS($query->build()) ?: [];
    }

    public static function getRulesHistoryCronListValues(): array
    {
        $query = new DbQuery();
        $query->select('*')->from('m4p_lostcart_rules_history_cron')->orderBy('id DESC');

        return Db::getInstance()->executeS($query->build()) ?: [];
    }

    public static function getRuleFormValues(bool $isSubmit, int $ruleId): array
    {
        $languages = Context::getContext()->controller->getLanguages();
        $isNew = !$ruleId;

        $data = [
            'discount_active' => 'YES',
            'discount' => '',
            'delay' => '',
            'delay_type' => 'days',
            'recipient' => (string) Configuration::get('PS_CUSTOMER_GROUP'),
            'is_active' => '1',
            'expiration' => '24',
        ];
        if (!$isNew) {
            $data = self::getRule($ruleId) ?: $data;
        }

        $html = [];
        $titles = [];
        foreach ($languages as $language) {
            $idLang = (int) $language['id_lang'];
            $html[$idLang] = $isNew ? self::$module->getDefaultHtml($language['locale'], true) : '';
            $titles[$idLang] = $isNew ? self::$module->trans('Claim your discount and complete your order!', [], 'Modules.M4plostcart.Admin', $language['locale']) : (string) ($data['title'] ?? '');
        }
        if (!$isNew) {
            $rows = Db::getInstance()->executeS('SELECT `id_lang`, `html`, `title` FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_html` WHERE `id_rule` = ' . $ruleId);
            foreach ($rows ?: [] as $row) {
                $html[(int) $row['id_lang']] = $row['html'];
                if ((string) $row['title'] !== '') {
                    $titles[(int) $row['id_lang']] = $row['title'];
                }
            }
        }

        $values = ['html' => $html, 'title' => $titles];
        foreach (['discount_active', 'discount', 'delay', 'delay_type', 'recipient', 'is_active', 'expiration'] as $field) {
            $values[$field] = $isSubmit ? Tools::getValue($field) : $data[$field];
        }
        if ($isSubmit) {
            foreach ($languages as $language) {
                $idLang = (int) $language['id_lang'];
                $values['html'][$idLang] = Tools::getValue('html_' . $idLang);
                $values['title'][$idLang] = Tools::getValue('title_' . $idLang);
            }
        }

        return $values;
    }

    public static function changeStatusRule(int $ruleId): bool
    {
        $rule = self::getRule($ruleId);
        if (!$rule) {
            return false;
        }

        return Db::getInstance()->update(self::TABLE_RULES, ['is_active' => $rule['is_active'] === '1' ? 0 : 1], 'rule_id = ' . $ruleId);
    }

    public static function deleteRule(int $ruleId): bool
    {
        return Db::getInstance()->update(self::TABLE_RULES, ['is_deleted' => 1], 'rule_id = ' . $ruleId);
    }

    /**
     * @return string[] messages for the fields to correct, empty when the submitted rule can be saved
     */
    public static function validateRule(): array
    {
        $errors = [];
        if (trim((string) Tools::getValue('title_' . (int) Configuration::get('PS_LANG_DEFAULT'))) === '') {
            $errors[] = self::$module->trans('Enter the e-mail subject in the default language.', [], 'Modules.M4plostcart.Admin');
        }
        $discount = (int) Tools::getValue('discount');
        if (Tools::getValue('discount_active') !== 'NO' && ($discount < 1 || $discount > 100)) {
            $errors[] = self::$module->trans('Enter a discount from 1 to 100 percent or set Generate a discount code to No.', [], 'Modules.M4plostcart.Admin');
        }

        return $errors;
    }

    /**
     * @return int id of the saved rule
     *
     * @throws PrestaShopException when the rule cannot be stored
     */
    public static function saveRule(int $ruleId): int
    {
        $delayType = Tools::getValue('delay_type');
        $withCode = Tools::getValue('discount_active') !== 'NO';
        $fields = [
            'discount_active' => $withCode ? 'YES' : 'NO',
            'discount' => $withCode ? max(0, min(100, (int) Tools::getValue('discount'))) : 0,
            'delay' => max(0, (int) Tools::getValue('delay')),
            'delay_type' => in_array($delayType, ['days', 'hours', 'minutes'], true) ? $delayType : 'days',
            'recipient' => (string) (int) Tools::getValue('recipient'),
            'is_active' => (int) (bool) Tools::getValue('is_active'),
            'expiration' => max(1, (int) Tools::getValue('expiration')),
            'title' => pSQL(trim((string) Tools::getValue('title_' . (int) Configuration::get('PS_LANG_DEFAULT')))),
        ];

        $db = Db::getInstance();
        if ($ruleId) {
            $saved = $db->update(self::TABLE_RULES, $fields, 'rule_id = ' . $ruleId);
        } else {
            $saved = $db->insert(self::TABLE_RULES, $fields + ['created_date' => date('Y-m-d H:i:s')]);
            $ruleId = (int) $db->Insert_ID();
        }
        if (!$saved) {
            throw new PrestaShopException('The rule could not be stored.');
        }

        foreach (Context::getContext()->controller->getLanguages() as $language) {
            $idLang = (int) $language['id_lang'];
            $row = [
                'html' => pSQL(Tools::getValue('html_' . $idLang), true),
                'title' => pSQL(trim((string) Tools::getValue('title_' . $idLang))),
            ];
            $idHtml = (int) $db->getValue('SELECT `id_html` FROM `' . _DB_PREFIX_ . 'm4p_lostcart_rules_html` WHERE `id_lang` = ' . $idLang . ' AND `id_rule` = ' . $ruleId);
            if ($idHtml) {
                $db->update('m4p_lostcart_rules_html', $row, 'id_html = ' . $idHtml);
            } else {
                $db->insert('m4p_lostcart_rules_html', $row + ['id_rule' => $ruleId, 'id_lang' => $idLang]);
            }
        }

        return $ruleId;
    }
}
