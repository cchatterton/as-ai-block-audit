const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

let wrapper;
let updated;
let replaced;
const block = { clientId: 'block-1', name: 'core/group', attributes: {}, innerBlocks: [] };
const editorStore = {
	getBlocks: () => [block],
	getBlock: () => block,
	isBlockValid: () => true,
};
const wp = {
	element: { Fragment: 'fragment', createElement: (type, props, ...children) => ({ type, props: props || {}, children }), useState: (value) => [value, () => {}], useEffect: () => {} },
	compose: { createHigherOrderComponent: (fn) => fn },
	blockEditor: { InspectorControls: 'inspector' },
	components: { PanelBody: 'panel', Button: 'button', Notice: 'notice' },
	data: {
		useSelect: (callback) => callback(() => editorStore),
		select: (name) => name === 'core/editor' ? { isEditedPostDirty: () => false } : editorStore,
		dispatch: () => ({ updateBlockAttributes: (id, attrs) => { updated = { id, attrs }; }, replaceBlock: (id, replacement) => { replaced = { id, replacement }; } }),
	},
	blocks: {
		cloneBlock: (original, attrs) => ({ ...original, attributes: { ...original.attributes, ...attrs } }),
		serialize: () => '<!-- wp:group {"className":"handmade-card"} --><div class="wp-block-group handmade-card">Card</div><!-- /wp:group -->',
		parse: () => [{ name: 'core/group', isValid: true }],
		validateBlock: () => [true, []],
	},
	hooks: { addFilter: (name, namespace, callback) => { if (namespace === 'asaba/class-panel') wrapper = callback; } },
};
const context = {
	window: { wp, location: { search: '' }, asabaEditor: { inlineMap: {}, classMap: { 0: 'handmade-card' }, postId: 1, nonce: 'test', contentHash: 'test' }, confirm: () => true },
	fetch: async () => ({ ok: true, json: async () => ({ success: true, data: { blockContent: '<!-- wp:group --><div>Card</div><!-- /wp:group -->' } }) }),
	URLSearchParams,
};
vm.runInNewContext(fs.readFileSync('assets/editor.js', 'utf8'), context);
const tree = wrapper(() => null)({ clientId: 'block-1', isSelected: true });
function button(node, label) {
	if (!node || typeof node !== 'object') return null;
	if (node.type === 'button' && node.children[0] === label) return node;
	for (const child of node.children || []) {
		const found = button(child, label);
		if (found) return found;
	}
	return null;
}

(async () => {
	await button(tree, 'Copy Classes').props.onClick();
	assert.strictEqual(updated.id, 'block-1');
	assert.strictEqual(updated.attrs.className, 'handmade-card');
	wp.blocks.parse = () => [{ name: 'core/group', isValid: false }];
	await button(tree, 'Delete Classes').props.onClick();
	assert.strictEqual(replaced, undefined, 'Delete must not replace a block when WordPress rejects the preview');
	console.log('Class copy updates Advanced; invalid delete previews make no change.');
})().catch((error) => { console.error(error); process.exitCode = 1; });
