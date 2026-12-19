(rl => {

	// The calendar is a Nextcloud app of its own, the button next to the contacts opens it
	const calendarUrl = rl.nextcloud.appUrl('calendar');
	calendarUrl && document.getElementById('MailFolderList')
		.content.querySelector('.buttonContacts')
		?.after(Element.fromHTML(`<a class="btn buttonCalendar fontastic" href="${encodeURI(calendarUrl)}"
			data-i18n="[title]NEXTCLOUD/CALENDAR">📅</a>`));

})(window.rl);
