(rl => {
//	if (rl.settings.get('Nextcloud'))
	const templateId = 'MailMessageView';

	// Resolve wall time using the offset at the event, not today's offset.
	const formatICSDate = (raw, exclusiveEnd = false) => {
		if (!raw) return '';
		const parts = raw.match(/^(.*:)?(\d{4})(\d\d)(\d\d)(?:T(\d\d)(\d\d)(\d\d)(Z)?)?$/);
		if (!parts) return raw;
		const [, params, y, m, d, h, min, sec, utc] = parts;
		if (!h) return new Date(Date.UTC(+y, m-1, d-exclusiveEnd))
			.toLocaleDateString(undefined, {dateStyle:'medium', timeZone:'UTC'});
		const zone = params?.match(/(?:^|;)TZID="?([^";:]+)/i)?.[1];
		const target = Date.UTC(+y, m-1, +d, +h, +min, +sec);
		let instant = target;
		if (zone && !utc) {
			try {
				const fmt = new Intl.DateTimeFormat('en-GB', {
					timeZone:zone, year:'numeric', month:'numeric', day:'numeric',
					hour:'numeric', minute:'numeric', second:'numeric', hourCycle:'h23'
				});
				for (let i = 0; i < 4; i++) {
					const p = Object.fromEntries(fmt.formatToParts(instant).map(v => [v.type, v.value]));
					const delta = target - Date.UTC(p.year, p.month-1, p.day, p.hour, p.minute, p.second);
					if (!delta) break;
					if (i === 3) return raw;
					instant += delta;
				}
			} catch { return raw; }
		} else if (!utc) {
			instant = new Date(+y, m-1, +d, +h, +min, +sec).getTime();
		}
		return new Date(instant).toLocaleString(undefined, {
			year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit', timeZoneName:'short'
		});
	};

	const parseEvent = text => {
		const lines = text.replace(/\r?\n[ \t]/g, '').split(/\r?\n/);
		const event = {ATTENDEE:[], rawText:text};
		const stack = [];
		let count = 0;
		for (const line of lines) {
			const [, key, params, value] = /^([\w-]+)((?:;(?:"[^"]*"|[^":])*)?):(.*)$/.exec(line) || [];
			if (!key) continue;
			const name = key.toUpperCase();
			if (name === 'BEGIN') {
				stack.push(value.toUpperCase());
				if (stack.at(-1) === 'VEVENT') count++;
			} else if (name === 'END') {
				if (stack.pop() !== value.toUpperCase()) return null;
			} else if (stack.join('/') === 'VCALENDAR' && name === 'METHOD') {
				event.METHOD = value.toUpperCase();
			} else if (stack.join('/') === 'VCALENDAR/VEVENT') {
				const field = params ? params.slice(1) + ':' + value : value;
				if (name === 'ATTENDEE') event.ATTENDEE.push(field);
				else if (['DTSTART','DTEND','ORGANIZER'].includes(name)) event[name] = field;
				else if (['SUMMARY','LOCATION'].includes(name)) event[name] = value.replace(/\\([,;\\])/g, '$1');
				else if (['UID','STATUS','SEQUENCE','RECURRENCE-ID'].includes(name)) event[name] = value;
			}
		}
		if (!count || stack.length || !event.UID) return null;
		event.isCancelled = () => event.METHOD === 'CANCEL' || event.STATUS?.toUpperCase() === 'CANCELLED';
		event.canImport = count === 1 && !!event.DTSTART && !event['RECURRENCE-ID'] && !event.isCancelled()
			&& ['PUBLISH','REQUEST',undefined].includes(event.METHOD);
		return event;
	};

	// Extract clean email/name from ORGANIZER/ATTENDEE value
	const formatCalAddress = (raw) => {
		if (!raw) return '';
		const cn = raw.match(/CN=([^;:]+)/i);
		const mailto = raw.match(/mailto:([^\s;]+)/i);
		return cn ? cn[1] + (mailto ? ' <' + mailto[1] + '>' : '') : (mailto ? mailto[1] : raw);
	};

	addEventListener('x2m-view-model.create', e => {
		if (templateId === e.detail.viewModelTemplateID) {

			const
				template = document.getElementById(templateId),
				cfg = rl.settings.get('Nextcloud'),
				attachmentsControls = template.content.querySelector('.attachmentsControls'),
				msgMenu = template.content.querySelector('#more-view-dropdown-id + menu');

			if (attachmentsControls) {
				attachmentsControls.append(Element.fromHTML(`<span>
					<i class="fontastic iconcolor-red" data-bind="visible: saveNextcloudError">✖</i>
					<i class="fontastic" data-bind="visible: !saveNextcloudError(),
						css: {'icon-spinner': saveNextcloudLoading()}">💾</i>
					<span class="g-ui-link" data-bind="click: saveNextcloud" data-i18n="NEXTCLOUD/SAVE_ATTACHMENTS"></span>
				</span>`));

			}

			// ICS Event Card — shown prominently above attachments
			if (cfg.CalDAV) {
				const attachmentsPlace = template.content.querySelector('.attachmentsPlace');
				if (attachmentsPlace) {
					const i = k => rl.i18n(k);
					attachmentsPlace.before(Element.fromHTML(`
					<div class="x2m-nc-event-card" data-bind="if: nextcloudICS, visible: nextcloudICS,
						css: {'x2m-nc-event-card--cancelled': nextcloudICS() && nextcloudICS().isCancelled()}">
						<div class="x2m-nc-event-card__header">
							<span class="x2m-nc-event-card__title">📅 <span data-bind="text: nextcloudICS()?.SUMMARY || ''"></span></span>
							<!-- ko if: nextcloudICS() && nextcloudICS().isCancelled() -->
							<span class="x2m-nc-event-card__badge">${i('NEXTCLOUD/EVENT_CARD_CANCELLED')}</span>
							<!-- /ko -->
						</div>
						<div class="x2m-nc-event-card__rows">
							<!-- ko if: nextcloudICS()?.DTSTART -->
							<span class="x2m-nc-event-card__label">${i('NEXTCLOUD/EVENT_CARD_WHEN')}:</span>
							<span class="x2m-nc-event-card__value" data-bind="text: nextcloudICSWhen"></span>
							<!-- /ko -->
							<!-- ko if: nextcloudICS()?.ORGANIZER -->
							<span class="x2m-nc-event-card__label">${i('NEXTCLOUD/EVENT_CARD_ORGANIZER')}:</span>
							<span class="x2m-nc-event-card__value" data-bind="text: nextcloudICSOrganizer"></span>
							<!-- /ko -->
							<!-- ko if: nextcloudICS()?.LOCATION -->
							<span class="x2m-nc-event-card__label">${i('NEXTCLOUD/EVENT_CARD_WHERE')}:</span>
							<span class="x2m-nc-event-card__value" data-bind="text: nextcloudICS().LOCATION"></span>
							<!-- /ko -->
							<!-- ko if: nextcloudICS()?.ATTENDEE?.length -->
							<span class="x2m-nc-event-card__label">${i('NEXTCLOUD/EVENT_CARD_ATTENDEES')}:</span>
							<span class="x2m-nc-event-card__value" data-bind="text: nextcloudICSAttendees"></span>
							<!-- /ko -->
						</div>
						<p data-bind="visible: nextcloudICS()?.METHOD === 'REQUEST' && nextcloudICS()?.canImport" data-i18n="NEXTCLOUD/EVENT_COPY"></p>
						<p data-bind="visible: !nextcloudICS()?.canImport && !nextcloudICS()?.isCancelled()" data-i18n="NEXTCLOUD/EVENT_UNSUPPORTED"></p>
						<div class="x2m-nc-event-card__actions" data-bind="visible: nextcloudICS()?.canImport">
							<button class="x2m-nc-event-card__save"
								data-bind="click: nextcloudSaveICS,
									disable: nextcloudICSSaving() || nextcloudICSSaved() || (nextcloudICS() && nextcloudICS().isCancelled()),
									css: {
										'x2m-nc-event-card__save--saved': nextcloudICSSaved(),
										'x2m-nc-event-card__save--updated': nextcloudICSUpdated(),
										'x2m-nc-event-card__save--error': nextcloudICSError(),
										'x2m-nc-event-card__save--exists': nextcloudICSExists()
									}">
								<span data-bind="text: nextcloudICSSaving() ? '⏳ ...'
									: nextcloudICSScheduled() ? '✓ ${i('NEXTCLOUD/EVENT_CARD_PRESENT')}'
									: nextcloudICSUpdated() ? '✓ ${i('NEXTCLOUD/EVENT_CARD_UPDATED')}'
									: nextcloudICSSaved() ? '✓ ${i('NEXTCLOUD/EVENT_CARD_SAVED')}'
									: nextcloudICSExists() ? '🔄 ${i('NEXTCLOUD/EVENT_CARD_UPDATE_CONFIRM')}'
									: nextcloudICSError() ? '✗ ${i('NEXTCLOUD/EVENT_CARD_ERROR')}'
									: '📅 ${i('NEXTCLOUD/EVENT_CARD_SAVE')}'"></span>
							</button>
							<!-- ko if: nextcloudICSExists -->
							<button class="x2m-nc-event-card__cancel"
								data-bind="click: function() { nextcloudICSExists(false); nextcloudICSCalHref(''); }">✕</button>
							<!-- /ko -->
						</div>
					</div>`));
				}
			}

			if (msgMenu) {
				msgMenu.append(Element.fromHTML(`<li role="presentation">
					<a href="#" tabindex="-1" data-ui-icon="download" data-bind="click: nextcloudSaveMsg" data-i18n="NEXTCLOUD/SAVE_EML"></a>
				</li>`));
			}

			let view = e.detail;
			view.saveNextcloudError = ko.observable(false).extend({ falseTimeout: 7000 });
			view.saveNextcloudLoading = ko.observable(false);
			view.saveNextcloud = () => {
				const
					hashes = (view.message()?.attachments || [])
					.map(item => item?.checked() /*&& !item?.isLinked()*/ ? item.download : '')
					.filter(v => v);
				if (hashes.length) {
					view.saveNextcloudLoading(true);
					rl.nextcloud.selectFolder().then(folder => {
						if (folder) {
							rl.fetchJSON('./?/Json/&q[]=/0/', {}, {
								Action: 'AttachmentsActions',
								target: 'nextcloud',
								hashes: hashes,
								NcFolder: folder
							})
							.then(result => {
								view.saveNextcloudLoading(false);
								if (result?.Result) {
									// success
								} else {
									view.saveNextcloudError(true);
								}
							})
							.catch(() => {
								view.saveNextcloudLoading(false);
								view.saveNextcloudError(true);
							});
						} else {
							view.saveNextcloudLoading(false);
						}
					});
				}
			};

			view.nextcloudSaveMsg = () => {
				rl.nextcloud.selectFolder().then(folder => {
					let msg = view.message();
					folder && rl.hostRequest(
						(iError, data) => {},
						'NextcloudSaveMsg',
						{
							'msgHash': msg.requestHash,
							'folder': folder,
							'filename': msg.subject()
						}
					);
				});
			};

			view.nextcloudICS = ko.observable(null);
			view.nextcloudICSScheduled = ko.observable(false);
			view.nextcloudICSSaved = ko.observable(false);
			view.nextcloudICSUpdated = ko.observable(false);
			view.nextcloudICSError = ko.observable(false);    // save failed
			view.nextcloudICSSaving = ko.observable(false);   // PUT in progress
			view.nextcloudICSExists = ko.observable(false);   // event exists, waiting for confirm
			view.nextcloudICSCalHref = ko.observable('');      // selected calendar href for confirm flow

			// Computed display values for event card
			view.nextcloudICSWhen = ko.computed(() => {
				const ev = view.nextcloudICS();
				if (!ev) return '';
				const start = formatICSDate(ev.DTSTART);
				const end = formatICSDate(ev.DTEND, true);
				return end && end !== start ? start + ' — ' + end : start;
			});
			view.nextcloudICSOrganizer = ko.computed(() => {
				const ev = view.nextcloudICS();
				return ev ? formatCalAddress(ev.ORGANIZER) : '';
			});
			view.nextcloudICSAttendees = ko.computed(() => {
				const ev = view.nextcloudICS();
				if (!ev?.ATTENDEE) return '';
				const list = Array.isArray(ev.ATTENDEE) ? ev.ATTENDEE : [ev.ATTENDEE];
				return list.map(a => formatCalAddress(a)).join(', ');
			});

			let generation = 0;
			view.nextcloudSaveICS = async () => {
				const event = view.nextcloudICS();
				if (!event?.canImport || view.nextcloudICSSaving() || view.nextcloudICSSaved()) return;
				view.nextcloudICSSaving(true);
				view.nextcloudICSError(false);
				try {
					let target = view.nextcloudICSCalHref();
					if (!view.nextcloudICSExists()) {
						const path = await rl.nextcloud.selectCalendar();
						if (!path || event !== view.nextcloudICS()) return;
						target = await rl.nextcloud.calendarTarget(path, event);
						if (event !== view.nextcloudICS()) return;
						if (target.etag) {
							view.nextcloudICSCalHref(target);
							view.nextcloudICSExists(true);
							return;
						}
					}
					view.nextcloudICSExists(false);
					const result = target.scheduled ? target : await rl.nextcloud.calendarPut(target, event);
					if (event !== view.nextcloudICS()) return;
					view.nextcloudICSScheduled(!!result?.scheduled);
					view.nextcloudICSUpdated(!!target.etag);
					view.nextcloudICSSaved(true);
				} catch {
					if (event === view.nextcloudICS()) view.nextcloudICSError(true);
				} finally {
					if (event === view.nextcloudICS()) view.nextcloudICSSaving(false);
				}
			};

			view.message.subscribe(msg => {
				const request = ++generation;
				view.nextcloudICS(null);
				view.nextcloudICSScheduled(false);
				view.nextcloudICSSaved(false);
				view.nextcloudICSUpdated(false);
				view.nextcloudICSError(false);
				view.nextcloudICSSaving(false);
				view.nextcloudICSExists(false);
				view.nextcloudICSCalHref('');
				if (msg && cfg.CalDAV) {
					const ics = msg.attachments.find(a => /^(text\/calendar|application\/ics)\b/i.test(a.mimeType)
						|| /\.ics$/i.test(a.fileName));
					if (ics?.download) {
						rl.fetch(ics.linkDownload()).then(r => r.ok ? r.text() : null).then(text => {
							if (text && request === generation) view.nextcloudICS(parseEvent(text));
						}).catch(() => { /* Keep the original attachment available. */ });
					}
				}
			});
		}
	});

})(window.rl);
