(rl => {

	// Profile pictures of Nextcloud users: addresses are collected for a moment and asked in one request
	let pending = new Map, timer = 0;

	addEventListener('x2m-avatar', e => {
		pending.has(e.detail.email) ? pending.get(e.detail.email).push(e.detail.image) : pending.set(e.detail.email, [e.detail.image]);
		timer = timer || setTimeout(() => {
			const asked = pending;
			pending = new Map;
			timer = 0;
			rl.pluginRemoteRequest(
				(iError, data) => iError || Object.entries(data.Result).forEach(
					([email, url]) => asked.get(email)?.forEach(image => image(`url("${encodeURI(url)}")`))
				),
				'NextcloudAvatars',
				{ emails: [...asked.keys()] }
			);
		}, 50);
	});

})(window.rl);
