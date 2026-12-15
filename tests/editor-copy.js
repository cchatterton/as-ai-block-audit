const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

let wrapper;
let updated;
let replaced;
let markup = '<!-- wp:group {} --><div style="color:red">Example</div><!-- /wp:group -->';
const block = { clientId: 'block-1', name: 'core/group', attributes: {}, innerBlocks: [] };
const editorStore = {
	getBlocks: () => [block],
	getBlock: () => block,
	isBlockValid: () => true,
};
const wp = {
	element: {
		Fragment: 'fragment',
		createElement: (type, props, ...children) => ({ type, props: props || {}, children }),
		useState: (initial) => [initial, () => {}],
		useEffect: () => {},
	},
	compose: { createHigherOrderComponent: (fn) => fn },
	blockEditor: { InspectorControls: 'inspector' },
	components: { PanelBody: 'panel', Button: 'button', Notice: 'notice' },
	data: {
		useSelect: (callback) => callback(() => editorStore),
		select: (name) => name === 'core/editor' ? { isEditedPostDirty: () => false } : editorStore,
		dispatch: () => ({ updateBlockAttributes: (id, attrs) => { updated = { id, attrs }; }, replaceBlock: (id, replacement) => { replaced = { id, replacement }; } }),
		subscribe: () => () => {},
	},
	blocks: {
		cloneBlock: (original, attrs) => ({ ...original, attributes: { ...original.attributes, ...attrs } }),
		serialize: () => markup,
		parse: () => [{ name: 'core/group', isValid: true }],
		validateBlock: () => [true, []],
	},
	hooks: { addFilter: (name, namespace, callback) => { if (namespace === 'asaba/inline-style-panel') wrapper = callback; } },
};
const context = {
	window: { wp, location: { search: '' }, asabaEditor: { inlineMap: { 0: { detail: 'color:red', canAct: true } }, postId: 1, nonce: 'test', contentHash: 'test' } },
	fetch: () => { throw new Error('Copy must not call the server'); },
	URLSearchParams,
	console,
};
vm.runInNewContext(fs.readFileSync('assets/editor.js', 'utf8'), context);
const tree = wrapper(() => null)({ clientId: 'block-1', isSelected: true });
function findButton(node, label) {
	if (!node || typeof node !== 'object') return null;
	if (node.type === 'button' && node.children[0] === label) return node;
	for (const child of node.children || []) {
		const found = findButton(child, label);
		if (found) return found;
	}
	return null;
}

(async () => {
	const copy = findButton(tree, 'Copy Inline Style');
	assert(copy, 'Copy button is present');
	await copy.props.onClick();
	assert.strictEqual(updated.id, 'block-1');
	assert.strictEqual(updated.attrs.style.css, 'color:red');
	updated = undefined;
	markup = '<!-- wp:group {} --><div>Example</div><!-- /wp:group -->';
	await copy.props.onClick();
	assert.strictEqual(updated, undefined, 'Copy must stop if the preview loses inline HTML style');
	context.window.confirm = () => true;
	context.fetch = async () => ({ ok: true, json: async () => ({ success: true, data: { blockContent: '<!-- wp:spacer --><div></div><!-- /wp:spacer -->' } }) });
	wp.blocks.parse = () => [{ name: 'core/spacer', isValid: false }];
	await findButton(tree, 'Delete Inline Style').props.onClick();
	assert.strictEqual(replaced, undefined, 'Delete must stop when WordPress rejects the preview');
	console.log('Editor copy preserves inline CSS; invalid copy and delete previews make no changes.');
})().catch((error) => { console.error(error); process.exitCode = 1; });
