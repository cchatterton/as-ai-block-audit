# AS AI Block Audit

An AlphaSys WordPress plugin for finding and correcting hidden block styling on pages.

## Reports

- **Inline CSS** inspects HTML `style` attributes in saved block markup and reports declarations whose values are not present in that block's saved attributes. The editor's **Inline Style** panel offers **Copy Inline Style** and **Delete Inline Style** when the entire outer style attribute is unmatched. Copy adds the declarations to Additional CSS and keeps the inline style. Delete previews and validates the result before replacing the block in the editor. The user then reviews and saves the page. Mixed native and unmatched styles require manual editing to preserve the native setting.
- **Colours** finds literal hex, RGB(A), and HSL(A) values in per-block Additional CSS (`style.css`).
- **Pixels** finds `px` values in per-block Additional CSS.

The latter two reports are manual review queues and exclude blocks that still have HTML inline styles. A block can appear in both once the inline style is moved.

The scanner processes pages in WordPress Cron batches and stores the last complete report while a new scan runs. The report links to a nested block path and selects that block in the editor. Paths count the blocks visible in List View, omitting whitespace-only fragments produced by the PHP parser. After an update that changes path rules, run a fresh scan before opening results. Attribute comparisons include registered block defaults and WordPress preset references, such as Spacer heights stored as `var:preset|spacing|50`. It also recognises the Image block's native `height:auto` when Width is set and Height is empty, Font Awesome's generated SVG `font-size:1em`, and Cover background positioning that matches its Focal Point. For safety, a block with multiple styled elements or an inline style on a child element requires manual editing.

## Release

`./scripts/package.sh` creates `as-ai-block-audit.zip` with one plugin directory. Tag and publish the same version on GitHub, then publish the AS Update Controller catalogue and register it in AlphaSys 27.
