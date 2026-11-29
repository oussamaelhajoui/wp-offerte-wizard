# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/).

## [1.10.1] - 2026-11-29

### Changed
- The defaults are neutral: business name "Jouw bedrijf" and no logo. Existing installs keep the values they saved.
- The README shows one animated tour instead of screenshots.

## [1.10.0] - 2026-11-29

### Added
- New settings page with tabs, cards and switches; fields only appear when they are relevant.
- Tracking: choose what to send. Gravity Forms compatible parameters, a standard GA4 lead, or your own parameters (`name = source` or `name = "fixed text"`).
- Plugin details in WordPress now show the description, installation, FAQ, screenshots and changelog, with an icon and banner (read from `readme.txt`).
- Plugin icon, banner and screenshots; LICENSE; this changelog; an English `readme.txt` and README.
- "Settings" link on the plugins page, and an `Update URI` so WordPress never offers a different plugin with the same slug from WordPress.org.

### Changed
- Author, author URI and plugin URI are filled in.
- The settings page links to the source and issue tracker.

## [1.9.0] - 2026-11-29

### Added
- Tracking with the same event and parameter names as a Gravity Forms feed: `gforms_submission` with `customer_name`, `customer_mail`, `customer_tel`, `customer_id`, `customer_value` and `customer_valuta`.
- Modes: off, Tag Manager (data layer), Site Kit / gtag. An optional extra GA4 event, a switch for personal data, a currency setting, and an optional container ID that the plugin can load itself (only if the page does not contain it yet).
- Double-click protection and a once-per-request guard for the event.

### Changed
- Tracking is off by default. Settings saved by 1.8.0 keep sending no personal data.

## [1.8.0] - 2026-11-29

### Added
- First version of tracking: a lead event for the data layer or gtag, without personal data.

## [1.7.0] - 2026-11-26

### Added
- Configurable end screen: the price range (with your own explanation and extra text), or a "we will contact you" message.
- The customer email can be switched on or off, independent of whether the price is in it.

## [1.6.2] - 2026-11-26

### Changed
- Wording: "we will contact you" instead of a phone call.

## [1.6.1] - 2026-11-26

### Changed
- The message shown when the price is hidden is a highlighted card with a title and text.

## [1.6.0] - 2026-11-26

### Added
- Configurable message for when the price is not shown.

## [1.5.1] - 2026-11-26

### Fixed
- A floor plan without readable sizes no longer produces a partial price.

## [1.5.0] - 2026-11-26

### Added
- New step: plaster walls only, ceilings only, or both. Unneeded questions are skipped, and price, summary and emails follow the choice.

## [1.4.1] - 2026-11-26

### Changed
- New versions appear within an hour in the plugin list.

## [1.4.0] - 2026-11-26

### Added
- New step before the calendar: "Do you know the period?" with quick choices.

### Changed
- Clearer welcome text.

## [1.3.0] - 2026-11-26

First public release.

### Added
- Step-by-step quote wizard with price estimate, floor plan upload and reading (AI, text or manual), email to the owner with attachment, a private requests inbox, and approval flow (send a quote with one click or with your own price).
- Shortcode and full-page placement, isolated Shadow DOM styling, mobile first.
- Automatic updates from GitHub releases with SHA-256 verification.

[1.10.1]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.10.1
[1.10.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.10.0
[1.9.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.9.0
[1.8.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.8.0
[1.7.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.7.0
[1.6.2]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.6.2
[1.6.1]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.6.1
[1.6.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.6.0
[1.5.1]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.5.1
[1.5.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.5.0
[1.4.1]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.4.1
[1.4.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.4.0
[1.3.0]: https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/tag/v1.3.0
