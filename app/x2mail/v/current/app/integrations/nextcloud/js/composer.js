(rl => {
//	if (rl.settings.get('Nextcloud'))

	addEventListener('x2m-view-model.create', e => {
		if ('PopupsCompose' === e.detail.viewModelTemplateID) {
			let view = e.detail;
			view.nextcloudAttach = () => {
				rl.nextcloud.selectFiles().then(files => {
					let urls = [];
					files && files.forEach(file => {
						if (file.name) {
							let attachment = view.addAttachmentHelper(
									Jua?.randomId(),
									file.name.replace(/^.*\/([^/]+)$/, '$1'),
									file.size
								);

							rl.hostRequest(
								(iError, data) => {
									attachment.uploading(false).complete(true);
									if (iError) {
										attachment.error(data?.Result?.error || 'failed');
									} else {
										attachment.tempName(data.Result.tempName);
									}
								},
								'NextcloudAttachFile',
								{
									'file': file.name
								}
							);
						} else if (file.url) {
							urls.push(file.url);
						}
					});
					if (urls.length) {
						// TODO: other editors and text/plain
						view.oEditor.editor.squire.insertHTML(urls.join("<br>"));
					}
				});
			};
		}
	});

	let template = document.getElementById('PopupsCompose');
	const uploadBtn = template.content.querySelector('#composeUploadButton');
	if (uploadBtn) {
		const picker = Element.fromHTML(`<div class="dropdown" data-bind="visible: addAttachmentEnabled, registerBootstrapDropdown: true">
			<button class="btn dropdown-toggle" type="button" aria-haspopup="menu" data-icon-only data-i18n="[title]COMPOSE/ATTACH_FILES"></button>
			<menu class="dropdown-menu right-edge" role="menu">
				<li><button type="button" role="menuitem" data-bind="click: nextcloudAttach" data-i18n="NEXTCLOUD/ATTACH_FILES"></button></li>
			</menu>
		</div>`);
		uploadBtn.replaceWith(picker);
		picker.querySelector('button').append(uploadBtn.querySelector('svg'));
		uploadBtn.removeAttribute('data-icon-only');
		uploadBtn.setAttribute('role', 'menuitem');
		uploadBtn.setAttribute('data-i18n', 'COMPOSE/ATTACH_FILES');
		const local = document.createElement('li');
		local.append(uploadBtn);
		picker.querySelector('menu').prepend(local);
	}

/**
	https://docs.nextcloud.com/server/latest/developer_manual/client_apis/OCS/ocs-share-api.html
	POST /ocs/v2.php/apps/files_sharing/api/v1/shares
	JSON {
		"path":"/Nextcloud intro.mp4",
		"shareType":3, // public link
		"shareWith":"user@example.com",
//		"publicUpload":false,
//		"password":null,
//		"permissions":1, // default
//		"expireDate":"YYYY-MM-DD",
//		"note":"Especially for you"
	}
*/

})(window.rl);
