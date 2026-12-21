=== EMD Password & Web Deflection Calculators ===
Contributors: jasoncox
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.3.0
License: GPLv2 or later

Displays EMD passwords and web deflection and shim calculations for FDL, EVO, and Tier 4 locomotive engines.

== Description ==
The combined plugin keeps both existing shortcodes:

- `[emd_password_calc]` renders the EMD password calculator for today, yesterday, or a selected date (UTC).
- `[web_deflection_calculator]` renders the Web Deflection & Shim Calculator. Its existing `type` and `title` attributes still work.

The EMD calculator computes:
- Digit sum of MM/DD/YY
- Last digit of the sum
- Last digit of the year
- Day reversed

Password format: `<last digit of digit sum> <last digit of year> <day reversed>`.

Under Settings > Locomotive Calculators, each calculator has its own tab with its shortcode, calculator version, details, and preview. The combined plugin version is shown above the tabs.

To retire the standalone Web Deflection plugin, update this plugin to 2.3.0 or later first. While both are active, the standalone plugin continues serving `[web_deflection_calculator]`. After updating, deactivate the standalone plugin and verify the calculator and its reference images on the existing page. Keep the old plugin installed until that check passes.

== Changelog ==
= 2.3.0 =
* Added Web Deflection & Shim Calculator 0.2.5, including its reference images, while preserving `[web_deflection_calculator]` and `[emd_password_calc]`.
* Added separate settings tabs with versions, shortcodes, details, and previews.
* Kept the standalone Web Deflection plugin in control of its shortcode until it is deactivated.

= 2.2.10 =
* Made the date picker easier to see on mobile and preselected today's UTC date.

= 2.2.9 =
* Updated WordPress compatibility metadata to 7.1.

= 2.2.8 =
* Added a date picker below the existing calculations to show the password and calculation for any selected UTC date.

= 2.2.7 =
* Updated the bundled Plugin Update Checker library from 5.6 to 5.7.

= 2.2.6 =
* Updated WordPress compatibility to 7.0.
* Hardened admin asset loading and shortcode output escaping.

= 2.2.5 =
* Test release for GitHub update checks.

= 2.2.4 =
* Added GitHub automatic updates using Plugin Update Checker.
* Updated WordPress compatibility to 6.9.4.

= 2.2.3 =
* Use server UTC time for date/password calculation.

= 2.2.2 =
* Refactor to proper WP structure (enqueued CSS/JS).
* Accessibility: buttons with aria-expanded + hidden panels.
* Internationalization support.
* Restored classic light color palette (no dark background).
* Center-aligned layout, removed tip, shortcode shown on Plugins page.
* Added Settings page with shortcode + live preview and Copy button.
* Removed 'using the lodge convention' from plugin description.
* New calculation display modeled after example; password shows without spaces.
* Calc line now highlights 3rd, 4th, and 6th digits in red; sum shows ones digit in red.
* Replaced the word 'Example' with 'Calculation' in output.

= 1.0.0 =
* Initial single-file release.
