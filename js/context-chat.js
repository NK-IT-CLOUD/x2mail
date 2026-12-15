/**
 * Keeps the Context Chat index of the signed-in user up to date while X2Mail
 * is open: asks the server for one indexing step, again right away while work
 * is left, otherwise after a pause.
 */
(function () {
	const url = OC.generateUrl('/apps/x2mail/context-chat/step');
	const BUSY_MS = 2000;
	const IDLE_MS = 5 * 60 * 1000;
	const ERROR_MS = 10 * 60 * 1000;

	async function step() {
		if (document.hidden) {
			return schedule(IDLE_MS);
		}
		let delay = ERROR_MS;
		try {
			const resp = await fetch(url, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { requesttoken: OC.requestToken },
			});
			if (resp.ok) {
				const data = await resp.json();
				if ('off' === data.state) {
					return;
				}
				delay = data.more ? BUSY_MS : IDLE_MS;
			}
		} catch (e) {
			console.warn('X2Mail Context Chat step failed', e);
		}
		schedule(delay);
	}

	function schedule(ms) {
		setTimeout(step, ms);
	}

	// Let the mailbox load first.
	schedule(15000);
})();
