/** Saves the Context Chat switches of the personal and the admin settings page. */
document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('[data-x2m-context-chat]').forEach(function (form) {
		const scope = form.dataset.x2mContextChat; // "user" or "admin"
		const status = form.querySelector('.x2m-cc-status');
		const enabled = form.querySelector('.x2m-cc-enabled');
		const age = form.querySelector('.x2m-cc-age');
		form.querySelector('.x2m-cc-save').addEventListener('click', async function () {
			status.textContent = '…';
			const body = new URLSearchParams({ enabled: enabled.checked ? '1' : '0' });
			body.set('admin' === scope ? 'max_age_days' : 'age_days', age.value);
			try {
				const resp = await fetch(OC.generateUrl('/apps/x2mail/context-chat/') + ('admin' === scope ? 'admin' : 'settings'), {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded',
						requesttoken: OC.requestToken,
					},
					body: body.toString(),
				});
				const data = await resp.json();
				status.textContent = resp.ok ? form.dataset.saved : (data.error || 'Error');
			} catch (e) {
				status.textContent = 'Error: ' + e.message;
			}
		});
	});
});
