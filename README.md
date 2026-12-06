# Abandoned Cart Reminders for PrestaShop 8 & 9

**Win back orders that stalled at the cart – a timed e-mail with the customer's products, a one-click return to the cart and, if you choose, a discount code that expires.**

> **Meta description (155 chars):** PrestaShop abandoned cart reminders: timed e-mails with the cart contents, a link back to the cart and an optional one-time discount code. Free, MIT.

---

## Why abandoned carts matter for your store

A customer who put products in the cart has already chosen what to buy. Most of them leave anyway – an interruption, a missing delivery date, a price check elsewhere. A reminder sent while the cart is still fresh brings part of them back, at no advertising cost.

- **The right moment** – each rule waits a set time after the last change of the cart, and later reminders follow the previous one
- **No lost cart** – the link restores the cart and the customer's session and opens the order page
- **A discount only when it pays** – the code is optional, unique per e-mail, valid for a set number of hours and removed later by cron
- **Consent respected** – by default only customers subscribed to the newsletter or opted in to partner offers are reminded

## What the module does

The module finds the latest unordered cart of every customer, checks it against the rules you define in the back office and sends the matching e-mail. Each rule has its own delay, customer group, subject, message per language and, optionally, a percentage discount code. It adds four tables to the database and does not change core classes.

### Key features

- **Rules per customer group** – for example a reminder after 24 hours for customers and a second one after 72 hours, or a discount only for a chosen customer group
- **Optional discount code** – percentage, validity in hours, can be limited to one category and set to combine or not with other discounts
- **Cart contents in the e-mail** – photo, name, combination, quantity and line total, formatted in the cart's currency
- **E-mail text per language** – edited with the editor in the rule form; tags: `{discount}` `{code}` `{url}` `{date}` `{time}` `{list}` `{shop_name}`
- **Reports** – sent e-mails and cron runs in the back office
- **Test messages** – send every enabled rule to your own address before going live

### Uninstalling

Uninstalling drops the module's tables and settings. Discount codes already issued stay in **Catalog → Discounts** until they expire.

## Compatibility

| | |
|---|---|
| PrestaShop | 8.0 – 9.x |
| PHP | 7.2.5+ |
| Requirements | A working shop mail configuration and a cron job (or a manual run) |
| Multistore | Not tested |
| Themes | Works with any theme – the module has its own e-mail layout and admin templates |

The module has no overrides. It creates the tables `m4p_lostcart_rules`, `m4p_lostcart_rules_html`, `m4p_lostcart_rules_history` and `m4p_lostcart_rules_history_cron`.

## Installation

1. Upload and install the module from **Modules → Module Manager**.
2. Open **Configure**. Two reminders per customer group (24 h and 72 h, no discount) are created for you; edit or add rules.
3. Set two cron jobs with the addresses shown in the **Sending** panel: reminders every 10 minutes and removal of old discount codes once a day. Without cron, press **Send reminders now** at least once a day.
4. Send a test message and check it in your mailbox.

E-mail layouts live in `mails/<iso>/default.html` and `default.txt`; English and Polish are included. For another language, copy the `en` folder to `mails/<iso>/` – a language without a layout gets no reminders.

## Configuration options

| Setting | Description |
|---|---|
| **Remind carts created since** | Carts created before this date are ignored. Set to the day you go live. |
| **Only customers with marketing consent** | On by default. Reminders go to customers subscribed to the newsletter or opted in to partner offers. |
| **Allow combining with other discounts** | Off: the code cannot be used together with other cart rules. |
| **Limit the discount to one category** | Pick the category the code applies to. |
| **Send the e-mail after** | Delay counted from the last change of the cart; later rules are counted from the previous reminder. |
| **Code validity (hours)** | How long the discount code works after sending. |
| **Send to customer group** | The customer group the rule applies to. A customer gets at most one e-mail per cron run. |

## Frequently asked questions

**Does the module send e-mails without the customer's consent?**
No, not with the default settings: only customers subscribed to the newsletter or opted in to partner offers are reminded. Turning the consent setting off is your decision and your responsibility under local law.

**Are guests reminded?**
Only guests who gave their e-mail address at checkout and have a customer record. The default rules cover the guest and customer groups.

**Can the reminder work without a discount?**
Yes. Set **Generate a discount code** to No; the e-mail then only brings the customer back to the cart. No code is created, and each paragraph, heading or list item of the message that holds `{discount}`, `{code}`, `{date}` or `{time}` is left out. The two default rules work this way.

**What happens when the customer orders?**
Carts that became an order are skipped, so no reminder is sent after a purchase.

**How do I change the e-mail text?**
Edit the rule: the message is a rich text per language. The e-mail layout around it (logo, greeting, footer) comes from `mails/<iso>/default.html`.

---

**Keywords:** PrestaShop abandoned cart, cart reminder e-mail, abandoned cart discount, cart recovery, PrestaShop e-mail marketing, win back customers

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright notice.

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

Built by [Nice Code](https://nice-code.com/pl/produkty/sklep-b2b-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
