(function (wp) {
	'use strict';
	if (!window.asabaEditor) return;
	const { createElement: el, useState, useEffect } = wp.element;
	const { createHigherOrderComponent } = wp.compose;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, Button, Notice } = wp.components;
	const { useSelect, dispatch, select } = wp.data;
	const config = window.asabaEditor;

	function pathFor(clientId, blocks, prefix) {
		for (let i = 0; i < blocks.length; i++) {
			const path = prefix ? `${prefix}/${i}` : String(i);
			if (blocks[i].clientId === clientId) return path;
			const nested = pathFor(clientId, blocks[i].innerBlocks || [], path);
			if (nested !== null) return nested;
		}
		return null;
	}

	function clientFor(path, blocks) {
		let block;
		for (const part of path.split('/')) {
			block = blocks[Number(part)];
			if (!block) return null;
			blocks = block.innerBlocks || [];
		}
		return block?.clientId || null;
	}

	const query = new URLSearchParams(window.location.search);
	const selectPath = query.get('asaba_path');
	const selectName = query.get('asaba_name');
	if (selectPath && /^\d+(\/\d+)*$/.test(selectPath)) {
		let tries = 0;
		const timer = window.setInterval(function () {
			if (++tries > 40) {
				window.clearInterval(timer);
				dispatch('core/notices').createNotice('warning', 'The reported block could not be located. Run Scan now again in AI Block Audit.', { isDismissible: true });
				return;
			}
			const id = clientFor(selectPath, select('core/block-editor').getBlocks());
			if (id) {
				window.clearInterval(timer);
				if (selectName && select('core/block-editor').getBlock(id)?.name !== selectName) {
					dispatch('core/notices').createNotice('warning', 'The page has changed since this scan. Run Scan now again in AI Block Audit to locate the correct block.', { isDismissible: true });
					return;
				}
				dispatch('core/block-editor').selectBlock(id);
				window.setTimeout(function () {
					document.querySelector(`[data-block="${id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}, 150);
			}
		}, 250);
	}

	const withInlineStylePanel = createHigherOrderComponent(function (BlockEdit) {
		return function (props) {
			const [busy, setBusy] = useState(false);
			const [error, setError] = useState('');
			const [notice, setNotice] = useState('');
			const path = useSelect(function (s) {
				return pathFor(props.clientId, s('core/block-editor').getBlocks(), '');
			}, [props.clientId]);
			const finding = path === null ? null : config.inlineMap[path];
			useEffect(function () { setError(''); setNotice(''); }, [path]);

			function validBlock(markup) {
				const parsed = wp.blocks.parse(markup);
				if (parsed.length !== 1 || parsed[0].isValid !== true) return null;
				if (typeof wp.blocks.validateBlock === 'function' && wp.blocks.validateBlock(parsed[0])[0] !== true) return null;
				return parsed[0];
			}

			function keepsInlineStyle(markup, declarations) {
				const html = markup.replace(/<!--[\s\S]*?-->/g, '');
				const saved = [...html.matchAll(/<[^>]+\sstyle\s*=\s*(["'])(.*?)\1/gi)]
					.flatMap((match) => match[2].split(';'))
					.map((value) => value.replace(/\s+/g, '').toLowerCase());
				return declarations.split(';').filter(Boolean).every((value) => saved.includes(value.replace(/\s+/g, '').toLowerCase()));
			}

			async function perform(mode) {
				if (select('core/editor').isEditedPostDirty()) {
					setError('Save or discard your current edits, then reload this page before changing inline style.');
					return;
				}
				if (mode === 'delete' && !window.confirm('Delete this block’s inline style? This may change its appearance.')) return;
				setBusy(true);
				setError('');
				setNotice('');
				try {
					if (mode === 'copy') {
						const selector = select('core/block-editor');
						const current = selector.getBlock(props.clientId);
						if (!current || selector.isBlockValid(props.clientId) !== true) throw new Error('This block is already invalid. Repair it before copying its CSS.');
						const existing = current.attributes.style?.css || '';
						if (existing.includes(finding.detail)) { setNotice('This CSS is already in Additional CSS.'); return; }
						const style = { ...(current.attributes.style || {}), css: [existing, finding.detail].filter(Boolean).join('\n') };
						const candidate = wp.blocks.serialize(wp.blocks.cloneBlock(current, { style }));
						if (!validBlock(candidate) || !keepsInlineStyle(candidate, finding.detail)) {
							throw new Error('Copy would change this block’s saved markup. No change was made. Edit its Additional CSS manually.');
						}
						dispatch('core/block-editor').updateBlockAttributes(props.clientId, { style });
						setNotice('Copied to Additional CSS. The inline style remains. Review and save the page.');
						return;
					}
					const body = new URLSearchParams({ action: 'asaba_inline_action', nonce: config.nonce, post_id: String(config.postId), path, mode, content_hash: config.contentHash });
					const response = await fetch(config.ajax, { method: 'POST', credentials: 'same-origin', body });
					const data = await response.json();
					if (!response.ok || !data.success) throw new Error(data.data?.message || 'Could not preview this block.');
					const replacement = validBlock(data.data.blockContent);
					if (!replacement) throw new Error('Deleting this style would invalidate the block. No change was made.');
					dispatch('core/block-editor').replaceBlock(props.clientId, replacement);
					setNotice('Inline style removed in the editor. Review and save the page.');
				} catch (cause) { setError(cause.message); }
				finally { setBusy(false); }
			}

			return el(wp.element.Fragment, null,
				el(BlockEdit, props),
				props.isSelected && finding && el(InspectorControls, null,
					el(PanelBody, { title: 'Inline Style', initialOpen: true },
						el('p', null, 'Inline CSS not matched to a block setting:'),
						el('code', { className: 'asaba-inspector-code' }, finding.detail),
						finding.canAct ? el(wp.element.Fragment, null,
							el('p', null, 'Copy adds the declarations to Additional CSS and keeps the inline style. Delete removes the inline style as a separate action after validation.'),
							el('div', { className: 'asaba-inspector-actions' },
								el(Button, { variant: 'secondary', disabled: busy, onClick: () => perform('copy') }, 'Copy Inline Style'),
								el(Button, { variant: 'tertiary', isDestructive: true, disabled: busy, onClick: () => perform('delete') }, 'Delete Inline Style')
							)
						) : el('p', null, 'This style shares an HTML attribute with a native setting or is on an inner element. Edit the unmatched CSS manually to preserve the block configuration.'),
						error && el(Notice, { status: 'error', isDismissible: false }, error),
						notice && el(Notice, { status: 'success', isDismissible: false }, notice)
					)
				)
			);
		};
	}, 'withASABAInlineStylePanel');
	wp.hooks.addFilter('editor.BlockEdit', 'asaba/inline-style-panel', withInlineStylePanel);
}(window.wp));
