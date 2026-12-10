=== Kerbly Accessibility Checker ===
Contributors: kerbly
Tags: accessibility, wcag, a11y, ada, scanner
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Scan your pages for common accessibility problems from your WordPress dashboard. See your score and the most important issues in seconds.

== Description ==

Kerbly Accessibility Checker adds a page under **Tools > Accessibility Check**. Choose a page of your site, press **Run scan**, and within about 30 seconds you see:

* an accessibility score out of 100
* the number of issues found, grouped as critical, serious, moderate and minor
* the most important issues, each explained in plain English with the number of affected elements
* a link to the full report on Kerbly, with step-by-step fixes

The scan looks for common problems such as:

* images with no text description
* text with too little colour contrast
* form fields with no label
* links and buttons with no readable name
* missing page language or page title

The plugin shows the result of your last scan on the same page. Only pages on your own site can be scanned, and only administrators can start a scan.

The plugin does not change your pages, adds nothing to your public site and does not collect visitor data.

**Please note:** automated tools find many accessibility problems, but not all of them. A clean score is not a guarantee that a site meets WCAG or any law, and nothing here is legal advice.

= External service =

The scan is carried out by the Kerbly service (https://kerbly.analytihq.com), run by IntelliHQ (https://analytihq.com). The plugin needs this service to work, because the page is loaded and checked there.

* **What is sent, and when:** only when an administrator presses **Run scan** (and then while the result is being collected), your site sends the address of the page to be scanned to https://kerbly.analytihq.com/api/scan, together with a tag saying the request came from this plugin, and the plugin version and your site address in the request's user agent. It then asks https://kerbly.analytihq.com/api/scan/{scan id} for the result. No visitor or user data is sent, and the plugin makes no requests in the background.
* **What the service does:** it loads the public page, runs automated accessibility checks and returns the score and issues.
* **Terms of use:** https://kerbly.analytihq.com/terms
* **Privacy policy:** https://kerbly.analytihq.com/privacy

The free scan is limited per hour. If the limit is reached, the plugin tells you and you can try again later. Kerbly may offer paid plans for regular monitoring on its website. This plugin works the same either way and has no locked features.

== Installation ==

1. Upload the `kerbly-accessibility-checker` folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin.
3. Go to **Tools > Accessibility Check**, choose a page and press **Run scan**.

== Frequently Asked Questions ==

= Does this plugin slow down my site? =

No. It only adds one admin page, and the script and styles load only on that page. Nothing runs on the front end of your site.

= Does it send my data anywhere? =

Only when you press Run scan. It then sends the address of the page you chose, the address of your site and the plugin version (in the request's user agent), and a tag saying the request came from this plugin. Nothing is sent in the background, and no visitor or user data is sent. See "External service" above. The plugin also adds a suggested paragraph to the WordPress privacy policy guide.

= Can I scan other websites with it? =

No. For safety it only scans pages on the website where it is installed.

= Will this make my site legally compliant? =

No tool can promise that. A scan finds many common problems and tells you how to fix them. A manual review by an accessibility specialist is still worth doing for important sites.

= Does it fix the problems for me? =

No. The report explains each problem and how to fix it in WordPress. The plugin does not change your site.

= The scan says the limit was reached. =

The free service limits how many scans can be started per hour from one server. Try again later.

== Changelog ==

= 1.1.0 =
* Readme and plugin page now link the Kerbly terms of use as well as the privacy policy.
* Scans now run inside the dashboard: score, issue counts and top issues are shown on the Tools page.
* Shows the result of the last scan.
* Only pages of the current site can be scanned.
* Adds suggested text to the privacy policy guide.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Scan inside your dashboard and see your score and top issues.
