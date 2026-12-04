# Changelog

All notable changes to this project are documented in this file.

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
