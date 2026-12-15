(function (wp) {
	'use strict';
	if (!window.asabaEditor) return;
	const { createElement: el, useState, useEffect } = wp.element;
	const { createHigherOrderComponent } = wp.compose;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, Button, Notice } = wp.components;
	const { useSelect, dispatch, select, subscribe } = wp.data;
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

	const selectPath = new URLSearchParams(window.location.search).get('asaba_path');
	if (selectPath && /^\d+(\/\d+)*$/.test(selectPath)) {
		let tries = 0;
		const unsubscribe = subscribe(function () {
			if (++tries > 100) { unsubscribe(); return; }
			const id = clientFor(selectPath, select('core/block-editor').getBlocks());
			if (id) {
				unsubscribe();
				dispatch('core/block-editor').selectBlock(id);
				window.setTimeout(function () {
					document.querySelector(`[data-block="${id}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}, 150);
			}
		});
	}

	const withInlineStylePanel = createHigherOrderComponent(function (BlockEdit) {
		return function (props) {
			const [busy, setBusy] = useState(false);
			const [error, setError] = useState('');
			const path = useSelect(function (s) {
				return pathFor(props.clientId, s('core/block-editor').getBlocks(), '');
			}, [props.clientId]);
			const finding = path === null ? null : config.inlineMap[path];
			useEffect(function () { setError(''); }, [path]);

			async function perform(mode) {
				if (select('core/editor').isEditedPostDirty()) {
					setError('Save or discard your current edits, then reload this page before changing inline style.');
					return;
				}
				if (mode === 'delete' && !window.confirm('Delete this block’s inline style? This may change its appearance.')) return;
				setBusy(true);
				setError('');
				try {
					const body = new URLSearchParams({ action: 'asaba_inline_action', nonce: config.nonce, post_id: String(config.postId), path, mode, content_hash: config.contentHash });
					const response = await fetch(config.ajax, { method: 'POST', credentials: 'same-origin', body });
					const data = await response.json();
					if (!response.ok || !data.success) throw new Error(data.data?.message || 'Could not update this block.');
					window.location.reload();
				} catch (cause) { setError(cause.message); setBusy(false); }
			}

			return el(wp.element.Fragment, null,
				el(BlockEdit, props),
				props.isSelected && finding && el(InspectorControls, null,
					el(PanelBody, { title: 'Inline Style', initialOpen: true },
						el('p', null, 'Inline CSS not matched to a block setting:'),
						el('code', { className: 'asaba-inspector-code' }, finding.detail),
						finding.canAct ? el(wp.element.Fragment, null,
							el('p', null, 'Copy moves the outer element’s inline declarations to this block’s Additional CSS. Delete removes them.'),
							el('div', { className: 'asaba-inspector-actions' },
								el(Button, { variant: 'secondary', disabled: busy, onClick: () => perform('copy') }, 'Copy Inline Style'),
								el(Button, { variant: 'tertiary', isDestructive: true, disabled: busy, onClick: () => perform('delete') }, 'Delete Inline Style')
							)
						) : el('p', null, 'This style shares an HTML attribute with a native setting or is on an inner element. Edit the unmatched CSS manually to preserve the block configuration.'),
						error && el(Notice, { status: 'error', isDismissible: false }, error)
					)
				)
			);
		};
	}, 'withASABAInlineStylePanel');
	wp.hooks.addFilter('editor.BlockEdit', 'asaba/inline-style-panel', withInlineStylePanel);
}(window.wp));
