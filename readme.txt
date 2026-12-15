=== AS AI Block Audit ===
Contributors: alphasys
Tags: blocks, audit, css, editor
Requires at least: 6.8
Requires PHP: 7.4
Stable tag: 0.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find inline styles, hard-coded colours and pixel values in WordPress page blocks.

== Description ==

AI Block Audit has three reports: Inline CSS, Colours, and Pixels. Each report scans pages in the background and records the page, nested block path, and detected value. Results link to the block in the editor.

The Inline Style inspector panel can move a block's outer HTML style attribute to its Advanced > Additional CSS field or delete the attribute. The action saves a WordPress revision and reloads the editor. It leaves blocks with native WordPress style settings alone. A style on a child HTML element must be edited manually because moving it to block-level CSS could change its scope.

Colours and Pixels identify literal values in per-block Additional CSS. Fixes are manual. The two reports exclude a block while it still has an inline style, so it enters them after its inline style is moved.

Each scan persists in WordPress options and Cron, so it can continue after leaving the page. A scan in progress shows a real progress bar when the report is open. The previous complete results remain available until the new scan finishes.

== Installation ==

Install and activate the plugin ZIP in WordPress. The AlphaSys Update Controller is optional for operation and provides updates from the AlphaSys collection.

== Changelog ==

= 0.1.3 =
* Exclude the Column block's native Width setting saved as flex-basis from Inline CSS findings and editor actions.

= 0.1.2 =
* Exclude native dimension controls such as Cover Minimum Height from the Inline CSS report and editor actions.
* Flag reports scanned under older rules for a fresh scan.

= 0.1.1 =
* Detect child inline CSS even when the parent block uses native style controls.
* Smooth the scan progress indicator while respecting reduced motion settings.

= 0.1.0 =
* Initial three reports, background scans, block links, and Inline Style actions.
