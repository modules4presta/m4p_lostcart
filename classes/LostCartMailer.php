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

class LostCartMailer
{
    private const LEGACY_TAGS = [
        '{rabat}' => '{discount}',
        '{kod}' => '{code}',
        '{godzina}' => '{time}',
        '{data}' => '{date}',
        '{lista}' => '{list}',
    ];

    public const CODE_TAGS = ['{discount}', '{code}', '{date}', '{time}', '{rabat}', '{kod}', '{data}', '{godzina}'];

    private const TEXT_BLOCK = 'p|h[1-6]|li|div|blockquote|small';

    /**
     * Message of a rule without a discount code: removes each innermost paragraph, heading, list item or
     * block that holds a code tag, then any code tag left elsewhere.
     */
    public static function removeCodeWording(string $html): string
    {
        $tags = implode('|', array_map(static function (string $tag): string {
            return preg_quote($tag, '#');
        }, self::CODE_TAGS));
        $leafContent = '(?:(?!</?(?:' . self::TEXT_BLOCK . ')\b).)*?';
        $html = (string) preg_replace(
            '#<(' . self::TEXT_BLOCK . ')\b[^>]*>' . $leafContent . '(?:' . $tags . ')' . $leafContent . '</\1\s*>#is',
            '',
            $html
        );

        return str_replace(self::CODE_TAGS, '', $html);
    }

    /**
     * @param array<string, string> $values tag => value, e.g. ['{code}' => 'ABC123']
     */
    public static function replaceTags(string $text, array $values): string
    {
        foreach (self::LEGACY_TAGS as $legacy => $current) {
            $values[$legacy] = $values[$current] ?? '';
        }

        return strtr($text, $values);
    }

    /**
     * @param array<int, array{name: string, attributes: string, image: string, quantity: int, total: float}> $lines
     */
    public static function renderList(array $lines, float $total, string $currencyIso, string $locale): string
    {
        $module = Module::getInstanceByName('m4p_lostcart');
        $priceLocale = self::getPriceLocale($locale);
        $cell = 'font-family:Open sans, arial, sans-serif;font-size:14px;line-height:20px;color:#363A41;padding:10px 6px;border-bottom:1px solid #DFDFDF;';

        $html = '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">';
        foreach ($lines as $line) {
            $name = htmlspecialchars($line['name'], ENT_QUOTES, 'UTF-8');
            if ($line['attributes'] !== '') {
                $name .= '<br><span style="color:#656565;font-size:12px;">' . htmlspecialchars($line['attributes'], ENT_QUOTES, 'UTF-8') . '</span>';
            }
            $image = $line['image'] !== '' ? '<img src="' . htmlspecialchars($line['image'], ENT_QUOTES, 'UTF-8') . '" width="60" alt="" style="display:block;border:0;">' : '';
            $html .= '<tr>'
                . '<td width="70" style="' . $cell . '">' . $image . '</td>'
                . '<td style="' . $cell . '">' . $name . '</td>'
                . '<td align="center" style="' . $cell . 'white-space:nowrap;">' . $module->trans('%d pcs', [$line['quantity']], 'Modules.M4plostcart.Shop', $locale) . '</td>'
                . '<td align="right" style="' . $cell . 'white-space:nowrap;font-weight:600;">' . $priceLocale->formatPrice($line['total'], $currencyIso) . '</td>'
                . '</tr>';
        }
        $html .= '<tr><td colspan="3" align="right" style="' . $cell . 'border-bottom:0;">' . $module->trans('Total', [], 'Modules.M4plostcart.Shop', $locale) . '</td>'
            . '<td align="right" style="' . $cell . 'border-bottom:0;white-space:nowrap;font-weight:700;">' . $priceLocale->formatPrice($total, $currencyIso) . '</td></tr>';

        return $html . '</table>';
    }

    /**
     * Price format of the given language (e.g. "pl-PL", "en-US"), whatever the language of the request.
     *
     * @return \PrestaShop\PrestaShop\Core\Localization\Locale
     */
    private static function getPriceLocale(string $locale)
    {
        $context = Context::getContext()->cloneContext();
        $context->language = new Language();
        $context->language->locale = $locale;
        $context->currentLocale = null;

        return Tools::getContextLocale($context);
    }

    /**
     * @param string $body rule message with all tags already replaced
     *
     * @return bool false when the e-mail could not be sent
     */
    public static function send(int $idLang, string $subject, string $body, string $url, Customer $customer, string $email): bool
    {
        $mailDir = _PS_MODULE_DIR_ . 'm4p_lostcart/mails/';
        $iso = Language::getIsoById($idLang);
        if (!is_file($mailDir . $iso . '/default.html')) {
            PrestaShopLogger::addLog('m4p_lostcart: no mail template for language "' . $iso . '" in mails/' . $iso . '/', 2);

            return false;
        }

        $plain = trim(html_entity_decode(strip_tags(preg_replace(['#<(br|/p|/tr|/h[1-6])\b[^>]*>#i', '#</t[dh]>#i'], ["\n", ' '], $body)), ENT_QUOTES, 'UTF-8'));
        $vars = [
            '{firstname}' => $customer->firstname,
            '{lastname}' => $customer->lastname,
            '{html}' => $body,
            '{html_text}' => preg_replace("/[ \t]*\n[ \t\n]*/", "\n\n", $plain),
            '{url}' => $url,
        ];

        return (bool) Mail::Send(
            $idLang,
            'default',
            $subject,
            $vars,
            $email,
            trim($customer->firstname . ' ' . $customer->lastname),
            null,
            null,
            null,
            null,
            $mailDir
        );
    }
}
