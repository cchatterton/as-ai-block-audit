=== AS AI Block Audit ===
Contributors: alphasys
Tags: blocks, audit, css, editor
Requires at least: 6.8
Requires PHP: 7.4
Stable tag: 0.1.12
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find inline styles, hard-coded colours and pixel values in WordPress page blocks.

== Description ==

AI Block Audit has five reports: Inline CSS, Manual CSS, Classes, Colours, and Pixels. Each report scans pages in the background and records the page, nested block path, and detected value. Results link to the block in the editor.

The Inline CSS report contains only unmatched outer HTML style attributes that the editor can offer to copy or delete. The Inline Style inspector panel copies them to Advanced > Additional CSS while keeping the original inline style. Delete is a separate action. A style that mixes matching and unmatched declarations, or is on a child HTML element, appears in Manual CSS without automated actions.

Classes finds custom classes on a block's outer HTML element that are absent from its saved Advanced class setting. Copy adds the reported classes to Advanced while retaining the HTML classes. Delete previews removal of just the reported outer classes. WordPress-generated classes and classes on inner elements, such as a Highlight mark, are excluded. Both actions require a valid WordPress block preview and a user review and save; PHP does not write post content directly.

Colours and Pixels identify literal values in per-block Additional CSS. Fixes are manual. The two reports exclude a block while it still has an inline style, so it enters them after its inline style is moved.

Each scan persists in WordPress options and Cron, so it can continue after leaving the page. A scan in progress shows a real progress bar when the report is open. The previous complete results remain available until the new scan finishes.

== Installation ==

Install and activate the plugin ZIP in WordPress. The AlphaSys Update Controller is optional for operation and provides updates from the AlphaSys collection.

== Changelog ==

= 0.1.12 =
* Split actionable Inline CSS from Manual CSS findings on inner elements or mixed with native settings.
* Add a Classes report for custom outer classes absent from the block's Advanced class setting.
* Add separate Copy Classes and Delete Classes editor actions with block validation before changes.

= 0.1.11 =
* Compare Cover background object-position and background-position with its saved Focal Point before reporting inline CSS.

= 0.1.10 =
* Exclude Font Awesome's generated font-size:1em on its inline SVG icons from Inline CSS findings.
* Continue reporting other CSS on those icons and unrelated SVG styles.

= 0.1.9 =
* Exclude Image block height:auto written by WordPress when Width is set and Height is empty.
* Continue reporting unrelated inline styles on the same image or its outer Figure.

= 0.1.8 =
* Treat WordPress preset references and their equivalent CSS variables as the same native value, including Spacer height.

= 0.1.7 =
* Align report paths with the editor by ignoring whitespace-only parser fragments at every block level.
* Require a fresh scan for old paths and warn when a reported block cannot be located or has changed type.

= 0.1.6 =
* Copy adds CSS in the editor without deleting the inline style.
* Delete previews and validates the resulting block before changing editor state.
* Remove direct post-content writes from Inline Style actions.

= 0.1.5 =
* Include registered block defaults when comparing HTML inline CSS to block settings, including the Spacer default height.
* Match CSS url() values to saved block URLs and exclude Cover's default centered position when its background image matches.

= 0.1.4 =
* Show block paths as positions starting at 1 while retaining internal paths for editor links.
* Report only HTML inline CSS declarations whose values do not match the block's saved attributes.
* Protect mixed native and authored inline styles from automatic copy or delete actions.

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
