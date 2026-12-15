# AS AI Block Audit

An AlphaSys WordPress plugin for finding and correcting hidden block styling on pages.

## Reports

- **Inline CSS** lists only unmatched outer HTML `style` attributes eligible for copy or delete. Copy adds the declarations to Additional CSS and keeps the inline style. Delete previews and validates the result before replacing the block in the editor.
- **Manual CSS** lists unmatched inline styles mixed with native declarations or located on inner HTML elements. No automated edit is offered.
- **Classes** lists custom classes on an outer HTML element absent from the block's saved `className` setting. Copy adds them to Advanced while keeping the HTML classes. Delete previews removal of those classes from the outer HTML and validates the block. WordPress-generated classes and classes on inner elements are excluded.
- **Colours** finds literal hex, RGB(A), and HSL(A) values in per-block Additional CSS (`style.css`).
- **Pixels** finds `px` values in per-block Additional CSS.

Colours and Pixels are manual review queues and exclude blocks that still have unmatched HTML inline styles. A block can appear in both once the inline style is moved. All editor actions require the user to review and save the page; PHP does not write post content directly.

The scanner processes pages in WordPress Cron batches and stores the last complete report while a new scan runs. The report links to a nested block path and selects that block in the editor. Paths count the blocks visible in List View, omitting whitespace-only fragments produced by the PHP parser. After an update that changes path rules, run a fresh scan before opening results. Attribute comparisons include registered block defaults and WordPress preset references, such as Spacer heights stored as `var:preset|spacing|50`. It also recognises the Image block's native `height:auto` when Width is set and Height is empty, Font Awesome's generated SVG `font-size:1em`, and Cover background positioning that matches its Focal Point. For safety, a block with multiple styled elements or an inline style on a child element requires manual editing.

## Release

`./scripts/package.sh` creates `as-ai-block-audit.zip` with one plugin directory. Tag and publish the same version on GitHub, then publish the AS Update Controller catalogue and register it in AlphaSys 27.
