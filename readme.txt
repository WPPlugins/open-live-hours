=== OPEN - Live Opening Hours ===
Contributors: openow
Tags: opening hours, business hours, open now, store hours, live hours
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show on your site whether your business is open right now, and until when. Live from OPEN, in your site's own font.

== Description ==

OPEN answers one question for your customers: are you open right now, and until when?

You keep your hours in OPEN once. OPEN's Google connection puts them on your Google Business Profile and Google Maps, people ask OPEN's app in ChatGPT what is open now, and this plugin shows the same live hours on your own site.

Add the OPEN hours block, or the `[openlh_hours]` shortcode, where the hours should go. The page then shows:

* whether you are open now, closing soon or closed, and until when
* this week's hours
* the update or offer you posted on OPEN

Change your hours in OPEN, from the app or the website, and your site follows within about a minute. You do not touch the site again.

The hours are written into the page itself, in your theme's own font and colours. The one mark of OPEN is a small coloured dot that shows the status.

OPEN never guesses. When it does not know whether a business is open, it says so with a grey dot. It never shows "closed" for hours it does not know.

A small "live via OPEN" link under the hours, to your business page on OPEN, is your choice. It is off until you tick it in Settings > OPEN.

== Installation ==

1. In WordPress, go to Plugins > Add New, search for "OPEN Live Opening Hours", then install and activate it.
2. If you have no OPEN account yet, sign up first at https://openow.app and add your business and its hours. Signing up is free.
3. Go to Settings > OPEN and press "Connect with OPEN". Sign in on openow.app, pick your business, and press the button that brings you back.
4. Add the "OPEN hours" block to a page, or paste the shortcode shown in Settings > OPEN.

With more than one business connected, pick the business in the block's settings, or use `[openlh_hours business="your-business"]`. The hours follow your site's language; to choose one, use the block's language setting or `[openlh_hours lang="he"]` (Hebrew) or `[openlh_hours lang="en"]` (English). The week shows open; to fold it under "All hours", use the block's week setting or `[openlh_hours week="fold"]`.

== Frequently Asked Questions ==

= Does it need an OPEN account? =

Yes. The hours belong to a business, and its owner keeps them up to date in OPEN. Signing up is free, at https://openow.app.

= Will my site show "closed" when OPEN does not know? =

Never. When OPEN does not know whether the business is open, the line says so with a grey dot. If the hours cannot be read at all, nothing is drawn. "Closed" shows only when the hours say closed.

= Does it slow my site? =

It adds one small script (about 8 KB) that ships inside the plugin, and only on pages that show the hours. It loads no code from other sites. In the visitor's browser it asks openow.app for the business's hours (data only, see External services), then again once a minute while the page stays open.

== Screenshots ==

1. The live hours on a page, in English.
2. The live hours on a Hebrew page.
3. Settings > OPEN with a connected business.
4. The OPEN hours block in the editor.

== External services ==

This plugin uses OPEN (https://openow.app), the service that keeps your business's live opening hours. Nothing is sent to OPEN until you press "Connect with OPEN".

When you press "Connect with OPEN", your browser goes to openow.app, carrying your site's address, the address of the plugin's settings page, a random id the plugin made for your site, a random one-time connection code, and the hash (SHA-256) of a connection key. The key itself stays in your WordPress. When you come back, the return link carries the business's name and its slug (the short name in its address on OPEN) to your settings page.

When you press "Disconnect", when you connect the same business again, and when you delete the plugin, the plugin sends that business's connection key to https://openow.app/api/wordpress/disconnect, so OPEN ends that connection.

On pages that show the hours, each visitor's browser asks https://openow.app/api/v1/hours/{slug} for the business's live hours, once on arrival and then once a minute. Like any web request, this reveals the visitor's IP address and the address of the page. The browser also sends one view count to https://openow.app/api/embed-view, carrying the business's slug only. OPEN counts that view and notes which site asked for the hours (the site's address). The plugin sets no cookies and stores nothing about visitors.

OPEN's terms of use: https://openow.app/en/terms
OPEN's privacy policy: https://openow.app/en/privacy

== Changelog ==

= 1.0.0 =
* First release: Connect with OPEN, the OPEN hours block, the `[openlh_hours]` shortcode, Hebrew and English.
