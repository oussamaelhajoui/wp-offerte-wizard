<p align="center">
  <img src="offerte-wizard/assets/banner-1544x500.png" alt="Offerte Wizard" width="100%">
</p>

# Offerte Wizard

**A step-by-step quote request wizard for WordPress, with price estimates and floor plan reading.**
Place it in a Divi column or on a full page. It looks great on a phone, and its styling is fully isolated from your theme.

[![Release](https://img.shields.io/github/v/release/oussamaelhajoui/wp-offerte-wizard?sort=semver)](https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/latest)
[![Tests](https://github.com/oussamaelhajoui/wp-offerte-wizard/actions/workflows/tests.yml/badge.svg)](https://github.com/oussamaelhajoui/wp-offerte-wizard/actions/workflows/tests.yml)
[![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)
[![WordPress 6.0+](https://img.shields.io/badge/WordPress-6.0%2B-21759b?logo=wordpress&logoColor=white)](https://wordpress.org)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white)](https://www.php.net)
[![Downloads](https://img.shields.io/github/downloads/oussamaelhajoui/wp-offerte-wizard/total)](https://github.com/oussamaelhajoui/wp-offerte-wizard/releases)

Made by [Oussama Elhajoui](https://oussamaelhajoui.nl).

## Why

A long quote form scares visitors away. Offerte Wizard asks a few friendly questions, one at a time, calculates a price range, and sends you a complete request. You decide what the customer sees and receives: the price, a "we will contact you" message, a confirmation email, or a full quote.

It was built for plastering and finishing companies, but the flow, prices and texts are configurable.

## Features

- **Short, mobile-first flow.** New build or renovation, what to plaster (walls, ceilings or both), square meters, roof type, painting, preferred period, contact details.
- **Price estimate.** A configurable price range per square meter, shown to the customer or kept to yourself.
- **Floor plan reading.** Upload a PDF or photo and let the plugin read the square meters, with an AI service (Claude or OpenAI, only with the visitor's consent), from the text layer of a PDF, or as an attachment only. The customer can correct the result. If reading fails, the request still goes through.
- **You stay in control.** Show a price range or a message. Send no email, a confirmation, or the quote. Send a quote with one click from the email you receive, or enter your own price in wp-admin.
- **Requests inbox.** Every request is a private item with a status: new, sent, handled.
- **Isolated styling.** The wizard renders in a Shadow DOM: your theme cannot break it and it cannot break your theme. It loads only on pages that use it.
- **Tracking.** One event per successful request to the Tag Manager data layer or through gtag. Gravity Forms compatible parameters, a GA4 lead, or your own. Personal data is opt-in.
- **Self-updating.** Updates show up in the plugin list, delivered from GitHub releases and verified with a SHA-256 checksum.

> The plugin interface and the wizard texts are in Dutch.

## Screenshots

| Welcome | What to plaster | Period | Contact details |
|---|---|---|---|
| <img src="assets/screenshots/screenshot-1.jpg" width="170"> | <img src="assets/screenshots/screenshot-2.jpg" width="170"> | <img src="assets/screenshots/screenshot-3.jpg" width="170"> | <img src="assets/screenshots/screenshot-4.jpg" width="170"> |

| Summary with price | Summary without price |
|---|---|
| <img src="assets/screenshots/screenshot-5.jpg" width="220"> | <img src="assets/screenshots/screenshot-6.jpg" width="220"> |

| Settings: requests and mails | Settings: tracking |
|---|---|
| <img src="assets/screenshots/screenshot-7.jpg" width="380"> | <img src="assets/screenshots/screenshot-8.jpg" width="380"> |

## Installation

1. Download `offerte-wizard.zip` from the [latest release](https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/latest).
2. In WordPress go to **Plugins > Add New Plugin > Upload Plugin**, choose the zip and activate it.
3. Go to **Settings > Offerte Wizard**. Set the email address for new requests and your prices.
4. Place the wizard (see below).

Requires WordPress 6.0+ and PHP 7.4+. Tested with WordPress 7.1 and PHP 8.3.

## Usage

| Snippet | Where |
|---|---|
| `[offerte_wizard]` | In a column or section (Text module) |
| `[offerte_wizard fullpage="1"]` | Full screen, on top of the page |
| `[offerte_wizard mode="handmatig" bouwplan="uit"]` | Per placement: `mode` is `auto`, `ai`, `tekst` or `handmatig`; `bouwplan="uit"` hides the floor plan option |
| `<offerte-wizard data-offerte-wizard style="display:block"></offerte-wizard>` | Without a shortcode, for a Code module |

Settings > Offerte Wizard can also create a draft page with the wizard for you.

### Settings

| Tab | What you set |
|---|---|
| Start | Copy-paste snippets, create a page |
| Aanvragen en mails | Where requests go, the end screen (price range or message), the customer email, the buttons in your own email |
| Meten | Tracking: mode, event name, parameters, personal data, container |
| Bouwplan | How floor plans are read, AI provider and key, limits |
| Prijzen | Price range per square meter |
| Uiterlijk | Logo and colors |
| Over en updates | Version, update URL, links |

### What the customer gets

Three independent choices:

1. **End screen:** the price range (with your own explanation and extra text), or a message that you will get in touch.
2. **Email to the customer:** none, or a confirmation. Independently, with or without the price in it. With the price, the customer gets the quote right away.
3. **Buttons in your own email:** send the quote with one click, and open the request in wp-admin to enter your own price or mark it handled.

You always receive the calculated price in your own email.

## Tracking

Off by default. Under **Meten** choose **Tag Manager (dataLayer)** or **Site Kit / gtag**. The event is sent exactly once per successful request, never for intermediate steps or failed requests, and is protected against double clicks and reloads.

- **Site Kit / gtag** needs no container ID, but Site Kit (or gtag.js) must already put the tag on the page. Without a `gtag` it falls back to the data layer.
- **Container:** optionally enter a `GTM-XXXXXXX` ID and let the plugin load it, only if the page does not contain it yet and never twice. Leave it off when GTM4WP or Site Kit already loads the container.
- Consent (Cookiebot, consent mode) is handled by your tag setup; the plugin sends nothing to Google itself.

Choose what is sent:

**Gravity Forms compatible** (the default), matching a Gravity Forms Google Analytics feed:

```json
{"event":"gforms_submission","customer_name":"Jan Jansen","customer_mail":"jan.jansen@example.com","customer_tel":"0612345678","customer_id":"8","customer_value":2580,"customer_valuta":"EUR"}
```

**GA4 lead** (never contains personal data):

```json
{"event":"generate_lead","form_id":"offerte-wizard","form_name":"Offerte aanvraag","request_id":"8","value":2580,"currency":"EUR"}
```

**Custom:** one line per parameter, `name = source` or `name = "fixed text"`:

```
form_name = "Offerte aanvraag"
request_id = id
bedrag = value
stad = city
```

Available sources: `name`, `first_name`, `last_name`, `email`, `phone`, `city`, `postcode` (personal data, only sent when that switch is on), and `id`, `value`, `currency`, `type_woning`, `onderdelen`, `m2_keuze`, `m2_wand`, `m2_plafond`, `m2_totaal`, `daktype`, `schilderen`, `periode`. A parameter without a value is left out. A DOM event `offerte-wizard:submitted` is also fired for your own integrations.

## Floor plan reading

| Mode | How it works |
|---|---|
| `auto` (default) | AI if an API key is set, otherwise text, otherwise manual |
| `ai` | The PDF or photo goes to Claude or OpenAI (your own key). The visitor must tick a consent box |
| `tekst` | Reads sizes such as "Living room 24,5 m2" from a vector PDF's text layer, without any external service |
| `handmatig` | You only receive the file as an attachment |

A price is only shown when all sizes to be plastered are known, so a partly read plan never gives a price that is too low.

## Updating

The plugin checks the GitHub releases of this repository and shows updates in the plugin list. The download is verified with the SHA-256 in the release before it is installed. Manual update: upload the new zip and choose **Replace current with uploaded**. Settings and requests are kept.

## Development

No local PHP needed; everything runs in Docker (PowerShell):

```powershell
.\scripts\test.ps1            # PHPUnit
.\scripts\lint.ps1            # php -l on every plugin file
.\scripts\build.ps1           # lint + tests + build/offerte-wizard.zip and offerte-wizard.json
.\scripts\release.ps1         # build, push, tag and create a GitHub release
.\scripts\wp-test-up.ps1      # throwaway WordPress on http://localhost:8099 (admin/admin), mails written to .wp-test/mail/
.\scripts\wp-update-test.ps1  # tests the update flow, including a wrong checksum
```

The logic (flow, validation, pricing, floor plan reading, tracking payloads, mails) is plain PHP in `offerte-wizard/src` and is covered by unit tests. The WordPress layer is thin: REST routes, storage, settings page, shortcode, updater.

Releasing a new version: raise the version in `offerte-wizard/offerte-wizard.php` (two places) and `offerte-wizard/readme.txt`, add an entry to `CHANGELOG.md` and the changelog in `readme.txt`, then run `.\scripts\release.ps1`.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Author

[Oussama Elhajoui](https://oussamaelhajoui.nl), software engineer for websites, web shops and web apps.
