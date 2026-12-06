# Changelog

All notable changes to this project are documented in this file.

## [2.5.2] - 2026-12-06

### Changed

- Prices in the product list of the e-mail and test messages follow the format of the language the e-mail is
  written in (for example `47,04 zł` in Polish and `zł47.04` in English), whatever the language of the cron
  request.
- The e-mail subject is set per language in the rule form and stored with the message in
  `m4p_lostcart_rules_html`. The subject in the default language is required; a language without its own subject
  uses it. The upgrade copies the current subject of each rule to all its languages.

## [2.5.1] - 2026-12-06

### Changed

- A rule with **Generate a discount code** set to No creates no discount code. Its e-mail leaves out each
  paragraph, heading or list item that holds `{discount}`, `{code}`, `{date}` or `{time}` (or the Polish tags),
  and these tags are empty in the subject. Test messages follow the same rule.
- A rule with a discount code needs a discount from 1 to 100 percent; the form says what to correct.
- Links from reminder e-mails of versions before 2.4.3 (`LostCartCron` with `action=login`) open the shop home
  page and sign no one in.
- Delays and code validity in the rule list and the cron report use the plural forms of the language
  (1 godzina, 2 godziny, 5 godzin); the delay units in the rule form read "godziny" and "minuty" in Polish.
- The plain-text e-mail separates the product name, quantity and price with spaces.
- The upgrade drops the unused columns `html` and `id_lang` of `m4p_lostcart_rules`, `html` of
  `m4p_lostcart_rules_history` and `date_add` / `date_upd` of `m4p_lostcart_rules_html`. A message stored only in
  the rules table is copied to `m4p_lostcart_rules_html` first.

## [2.5.0] - 2026-12-04

### Added

- Reminder e-mails with the customer's products, a signed link back to the cart and an optional one-time
  discount code, sent by rules per customer group, delay and language.
- Message tags in English: `{discount}` `{code}` `{url}` `{date}` `{time}` `{list}` `{shop_name}`. The Polish
  tags `{rabat}` `{kod}` `{godzina}` `{data}` `{lista}` keep working in saved messages.
- Default reminders after 24 h and 72 h for the guest and customer groups, written in the language of each
  shop language.
- A setting that limits reminders to customers with marketing consent (`M4P_LOSTCART_CONSENT`, on by default).
- Mail layouts and plain-text versions in `mails/en` and `mails/pl`; the plain-text version carries the
  message of the rule and the cart link.
- English source strings with en-US and pl-PL catalogues.
- A log entry when a customer's language has no layout in `mails/<iso>/`.

### Changed

- The cron token is generated at installation (`M4P_LOSTCART_TOKEN`) and checked by the cron, cleanup and test
  endpoints.
- Discount codes are recognised by the module's marker in the cart rule description; the daily cleanup removes
  marked codes older than 7 days.
- Rules store `YES` / `NO` in `discount_active` and the message of a rule in `m4p_lostcart_rules_html`.
  The upgrade from 2.4.x converts saved rules, moves the test addresses to `M4P_LOSTCART_TEST_EMAILS` and
  drops the unused `token` column of the history table.
- Rule form values are validated and escaped before they are stored.
- Back office page: own switches, report lists and a panel script without inline code.
