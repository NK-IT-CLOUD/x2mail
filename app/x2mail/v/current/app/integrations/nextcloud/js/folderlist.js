(rl => {

	// The integration can run before Nextcloud's deferred bootstrap scripts.
	// Keep registering the other integrations while the calendar link waits.
	const addCalendar = () => {
		const url = rl.nextcloud.appUrl('calendar');
		if (!url) return;
		const mounted = document.querySelector('#V-MailFolderList .buttonContacts');
		const folderList = document.getElementById('MailFolderList')?.content;
		const contacts = mounted || folderList?.querySelector('.buttonContacts');
		if (!contacts || contacts.parentElement.querySelector('.buttonCalendar')) return;
		const link = Element.fromHTML(`<a class="btn buttonCalendar" data-ui-icon="calendar" href="${encodeURI(url)}"
			data-i18n="[title]NEXTCLOUD/CALENDAR"><span data-i18n="NEXTCLOUD/CALENDAR"></span></a>`);
		if (mounted) link.querySelector('span').textContent = link.title = rl.i18n('NEXTCLOUD/CALENDAR');
		contacts.after(link);
	};
	addCalendar();
	if (!window.OC?.appswebroots && document.readyState !== 'complete') {
		window.addEventListener('load', addCalendar, { once: true });
	}

})(window.rl);
