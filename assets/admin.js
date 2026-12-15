(function () {
	'use strict';
	const root = document.querySelector('.asaba-wrap');
	if (!root) return;
	const report = root.dataset.report;
	const button = document.getElementById('asaba-scan');
	const panel = document.getElementById('asaba-progress');
	const label = document.getElementById('asaba-progress-label');
	const count = document.getElementById('asaba-progress-count');
	const bar = document.getElementById('asaba-progress-bar');
	const message = document.getElementById('asaba-message');
	let timer;
	let lastStatus = '';

	async function request(action) {
		const body = new URLSearchParams({ action, nonce: window.asabaAdmin.nonce, report });
		const response = await fetch(window.asabaAdmin.ajax, { method: 'POST', credentials: 'same-origin', body });
		const data = await response.json();
		if (!response.ok || !data.success) throw new Error(data.data?.message || 'The scan request failed.');
		return data.data;
	}

	function show(job) {
		const running = job.status === 'running';
		panel.hidden = !running;
		button.disabled = running;
		button.textContent = running ? 'Scanning…' : 'Scan now';
		if (running) {
			const percent = job.total ? Math.min(100, Math.round(job.checked / job.total * 100)) : 100;
			bar.value = percent;
			label.textContent = 'Scanning pages…';
			count.textContent = `${job.checked} of ${job.total} pages · ${job.blocks} blocks checked · ${job.found} found`;
			bar.setAttribute('aria-label', `${percent}% complete`);
		} else if (lastStatus === 'running' && job.status === 'complete') {
			message.textContent = `Scan complete: ${job.found} affected blocks found. Refreshing results…`;
			window.location.reload();
		} else if (job.status === 'error') {
			message.textContent = job.error || 'The background scan stopped. Run it again.';
		}
		lastStatus = job.status;
	}

	async function poll() {
		try {
			const job = await request('asaba_status');
			show(job);
			if (job.status === 'running') timer = window.setTimeout(poll, 2000);
		} catch (error) {
			message.textContent = error.message;
			button.disabled = false;
			button.textContent = 'Scan now';
		}
	}

	button.addEventListener('click', async function () {
		window.clearTimeout(timer);
		message.textContent = '';
		button.disabled = true;
		button.textContent = 'Starting scan…';
		try { show(await request('asaba_start')); poll(); }
		catch (error) { message.textContent = error.message; button.disabled = false; button.textContent = 'Scan now'; }
	});
	poll();
}());
