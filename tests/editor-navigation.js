const fs = require('fs');
const vm = require('vm');
const assert = require('assert');

function openReportedBlock(expectedName) {
	let tick;
	let selected;
	let notice;
	const image = { clientId: 'image-1', name: 'core/image', innerBlocks: [] };
	const group = { clientId: 'group-1', name: 'core/group', innerBlocks: [image] };
	const editor = { getBlocks: () => [group], getBlock: (id) => id === 'image-1' ? image : group };
	const wp = {
		element: { createElement: () => null },
		compose: { createHigherOrderComponent: (fn) => fn },
		blockEditor: { InspectorControls: null },
		components: {},
		data: {
			useSelect: () => null,
			select: () => editor,
			dispatch: (store) => store === 'core/notices'
				? { createNotice: (type, message) => { notice = message; } }
				: { selectBlock: (id) => { selected = id; } },
		},
		hooks: { addFilter: () => {} },
	};
	const context = {
		window: {
			wp,
			location: { search: `?asaba_path=0%2F0&asaba_name=${encodeURIComponent(expectedName)}` },
			asabaEditor: { inlineMap: {} },
			setInterval: (fn) => { tick = fn; return 1; },
			clearInterval: () => {},
			setTimeout: () => {},
		},
		URLSearchParams,
	};
	vm.runInNewContext(fs.readFileSync('assets/editor.js', 'utf8'), context);
	tick();
	return { selected, notice };
}

assert.strictEqual(openReportedBlock('core/image').selected, 'image-1');
assert.strictEqual(openReportedBlock('core/paragraph').selected, undefined);
assert.match(openReportedBlock('core/paragraph').notice, /changed since this scan/);
console.log('Editor navigation selects the reported block and rejects a changed block type.');
