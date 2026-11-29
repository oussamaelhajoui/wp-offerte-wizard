=== Offerte Wizard ===
Contributors: oussamaelhajoui
Tags: quote, estimate, wizard, divi, tag manager
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.10.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Step-by-step quote request wizard with price estimates and floor plan reading. Works in a Divi column or on a full page.

== Description ==

Offerte Wizard turns a long quote form into a short, friendly step-by-step flow that works well on a phone. Visitors answer a few questions, you receive a complete request by email, and you decide what the customer gets to see and receive.

It was built for plastering and finishing companies, but the flow, texts and prices are all configurable.

**The flow**

* New build or renovation
* What needs plastering: walls, ceilings or both
* Square meters, or upload a floor plan and let the plugin read them
* Roof type, painting, preferred period (a date range or "soon", "within 3 months", "3-6 months")
* Contact details and notes
* A summary with the price estimate, or a message that you will get in touch

**Highlights**

* **Price estimate.** A configurable price range per square meter for plastering walls, plastering ceilings and painting. Show it to the customer or keep it to yourself.
* **Floor plan reading.** Customers can upload a PDF or photo. Choose between reading it with an AI service (Claude or OpenAI, with the visitor's consent), reading the text layer of a PDF locally, or receiving the plan as an attachment only. If reading fails, the request still goes through.
* **You decide what the customer gets.** Show the price range, or a friendly "we will contact you" message. Send no email, a confirmation, or the quote with price. Send a quote with one click from the email you receive, or enter your own price in wp-admin.
* **Requests inbox.** Every request is stored as a private item with a status (new, sent, handled).
* **Isolated styling.** The wizard renders in a Shadow DOM, so your theme (including Divi) cannot break it and it cannot break your theme. It loads only on pages that use it.
* **Mobile first.** Large touch targets, the right keyboards, sticky navigation, and photos from the camera are resized before upload.
* **Tracking.** Send one event per successful request to the Google Tag Manager data layer or through gtag (for example with Site Kit). Choose Gravity Forms compatible parameters, a GA4 lead, or your own parameters. You decide whether personal data is included.
* **Updates.** Updates appear in the WordPress plugin list, delivered from GitHub releases and verified with a SHA-256 checksum.

**Works with**

* Divi 5 (shortcode in a Text module, or a snippet in a Code module) and any other theme or page builder
* Google Site Kit and Google Tag Manager, including GTM4WP
* Cookie banners such as Cookiebot: the plugin sends nothing to Google itself, consent is handled by your tag setup

**Privacy**

Requests are stored on your own site. Uploaded floor plans are kept in a protected folder and deleted after a configurable number of days. A floor plan is only sent to an AI service when you have configured an API key and the visitor has ticked the consent box. Tracking is off by default.

The plugin interface is in Dutch.

== Installation ==

1. Download `offerte-wizard.zip` from the [latest release](https://github.com/oussamaelhajoui/wp-offerte-wizard/releases/latest).
2. In WordPress, go to Plugins > Add New Plugin > Upload Plugin, choose the zip and activate it.
3. Go to Settings > Offerte Wizard and set the email address for new requests and your prices.
4. Place the wizard with `[offerte_wizard]` in a Text module (inside a column), or `[offerte_wizard fullpage="1"]` on a page of its own. A Code module can use `<offerte-wizard data-offerte-wizard style="display:block"></offerte-wizard>`.

To update, use the update notice in the plugin list, or upload the new zip and choose "Replace current with uploaded".

== Frequently Asked Questions ==

= Does it work with Divi? =

Yes. Use the shortcode in a Text module, or the snippet in a Code module. Because the wizard renders in a Shadow DOM, Divi styles do not affect it.

= How do I show the wizard on a page of its own? =

Use `[offerte_wizard fullpage="1"]`. It fills the screen above your theme's header and footer. Settings > Offerte Wizard can also create a draft page for you.

= Can I hide the price from the customer? =

Yes. On the "Aanvragen en mails" tab choose to show no price but a message instead. You always receive the calculated price in your own email, and can send the customer a quote with one click or with a price of your own.

= How does floor plan reading work? =

The visitor uploads a PDF or photo. In AI mode the plan is sent to Claude or OpenAI (your own API key, and only with the visitor's consent). In text mode the plugin reads sizes such as "Living room 24,5 m2" from a PDF's text layer. In manual mode you simply receive the file. Rooms that are found are shown to the customer, who can correct them.

= Can I track completed requests in Google Analytics? =

Yes. On the "Meten" tab choose Tag Manager (data layer) or Site Kit / gtag. Site Kit does not need a container ID, but Site Kit (or gtag.js) must already put the tag on the page. You can send Gravity Forms compatible parameters (`customer_name`, `customer_mail`, `customer_tel`, `customer_id`, `customer_value`, `customer_valuta`), a standard GA4 lead, or your own parameters.

= Does the tracking send personal data? =

Only if you switch that on. The GA4 lead preset never includes personal data. Make sure your consent setup allows it.

= Where are the requests stored? =

Under Offerte-aanvragen in wp-admin, as private items. Uploaded floor plans are in `wp-content/uploads/offerte-wizard/`, protected from direct access.

= How do updates work? =

The plugin checks the GitHub releases of this plugin (configurable) and shows the update in the plugin list. Downloads are verified with a SHA-256 checksum before they are installed.

= Where can I report a problem? =

On the [GitHub issue tracker](https://github.com/oussamaelhajoui/wp-offerte-wizard/issues).

== Screenshots ==

1. The welcome step.
2. Choosing what needs plastering.
3. The period step, before the calendar.
4. Entering contact details.
5. The summary with a price range.
6. The summary without a price, with a contact message.
7. The settings page, on the "Aanvragen en mails" tab.
8. The tracking settings ("Meten" tab).

== Changelog ==

= 1.10.1 =
* Neutral defaults: business name "Jouw bedrijf" and no logo. Existing installs keep their saved values.

= 1.10.0 =
* New settings page: tabs, cards, switches, and fields that only appear when relevant.
* Tracking: choose what to send (Gravity Forms compatible, GA4 lead, or your own parameters).
* Plugin details in WordPress now show the description, installation, FAQ, screenshots and changelog, with an icon and banner.
* Author, website and plugin links filled in; the settings page links to the source and issue tracker.

= 1.9.0 =
* Tracking with the same event and parameter names as a Gravity Forms feed (`gforms_submission`, `customer_*`).
* Choose Tag Manager or Site Kit / gtag, an extra GA4 event, a switch for personal data, and an optional container ID that the plugin can load itself.
* The event is sent exactly once per successful request.

= 1.8.0 =
* First version of tracking: a lead event for the data layer or gtag, without personal data.

= 1.7.0 =
* Configurable end screen: the price range (with your own explanation and extra text) or a "we will contact you" message.
* Customer email can be switched on or off, independent of whether the price is in it.

= 1.6.2 =
* Wording: "we will contact you" instead of a phone call.

= 1.6.1 =
* The message shown when the price is hidden is now a highlighted card with a title and text.

= 1.6.0 =
* Configurable message for when the price is not shown.

= 1.5.1 =
* A floor plan without readable sizes no longer produces a partial price.

= 1.5.0 =
* New step: plaster walls only, ceilings only, or both. Unneeded questions are skipped.

= 1.4.1 =
* New versions appear within an hour in the plugin list.

= 1.4.0 =
* New step before the calendar: "Do you know the period?" with quick choices.
* Clearer welcome text.

= 1.3.0 =
* First public release.

== Upgrade Notice ==

= 1.10.1 =
Neutral default name and logo. Nothing changes for existing installs.

= 1.10.0 =
New settings page and more control over what the tracking event contains. No settings are lost.
