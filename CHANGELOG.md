# Changelog

All notable changes to X2Mail will be documented in this file.

Format: [Semantic Versioning](https://semver.org/) — MAJOR.MINOR.PATCH

## [0.11.4] — 2026-12-22

### Fixed
- Mail list: the selected message no longer covers the open “More” and “Sort” menus or the folder panel.
- Mail list: pictures inside the text, such as the logo of a calendar invitation, are no longer listed as files. They disappeared when the mail was opened, and the row changed its height.
- Address book and recipient suggestions show international domains in readable form (`müller.example` instead of `xn--mller-kva.example`). Contacts still store the technical form, and searching for the readable address finds them.
- Addresses at domains with “ß” are no longer changed to a different domain. `straße.example` became `strasse.example` on servers with ICU older than version 76 or without the PHP `intl` extension.
- Standalone webmail: opening a contact that was created in X2Mail shows all its details and marks it in the list. The view stopped halfway before.
- Standalone webmail: changes to an existing contact are saved again. Every edit was rejected as outdated.
- Standalone webmail: the contact export contains all fields. It contained only the names.

## [0.11.3] — 2026-12-20

### Added
- Mail server ID for SPF, DKIM and DMARC: set the ID that your mail server writes into its `Authentication-Results` header (setup wizard, `occ x2mail:setup --authserv-id`, `authserv_ids` in the standalone configuration). X2Mail then shows only results under this ID. Without the setting the topmost header decides as before.

### Fixed
- New message: the cursor is in the To field when the composer opens, so you can type the address at once. It stayed on the Send button when a minimized composer was opened again, and on slower computers it jumped into the text the first time the composer opened after the page had loaded.

### Security
- The DKIM result of a message is no longer taken from an `X-DKIM-Authentication-Results` header, which a sender can add itself. Only `Authentication-Results` headers are read.

## [0.11.2] — 2026-12-19

### Changed
- Nextcloud App Store and README: the description covers the conversation view, undo for Trash, contact groups, OpenPGP and S/MIME, and Assistant search.

### Fixed
- Nextcloud App Store: the listing shows the current screenshots of the inbox, the calendar import and the setup wizard instead of outdated ones.

## [0.11.1] — 2026-12-19

### Changed
- The security policy applies to the latest release and lists the security measures of the Nextcloud app and of the standalone webmail separately.
- Standalone example configuration: the client secret file is in the mounted configuration directory, and the example roles have descriptive names.

### Fixed
- Administration guide: a mail server on another host needs the TLS mode `ssl` or `starttls`, the CA for mail connections belongs in the CA store that PHP uses, and Assistant indexing runs only in a visible browser tab.
- Standalone guides: the nginx example serves the theme files, and the upload limits, the session path and the order of CardDAV sections are described as they work.
- Keycloak guide: the setup wizard buttons have their current names. Stalwart guide: the setting names are marked as those of Stalwart 0.16.
- Administration settings: the hint for the SSO login test no longer uses an old button name, and the Info section names the licence instead of “All rights reserved”.

## [0.11.0] — 2026-12-19

### Added
- Moving messages to Trash shows a notice with an Undo button.
- Read a whole conversation inline in the reading pane.

### Changed
- Browse contacts by group, search as you type and add a sender directly from a message. Contacts show their photos and Nextcloud profile pictures.
- Move, resize or minimize the composer. Drafts save automatically and the toolbar keeps common formatting actions close at hand.
- Manage sender profiles, folders, filters and security settings in redesigned views.
- Review IMAP, SMTP and Sieve settings side by side and confirm domain changes before saving in the setup wizard.
- Deleting messages permanently, discarding changes and emptying a folder ask for confirmation in one consistent dialog that focuses Cancel.
- Refreshed advanced search, unified navigation, action and status icons, and consistent button shapes.
- Contacts and Calendar share one labelled row in the sidebar.
- Drafts can be edited from every message view, including on phones.
- Invitations that are already in your calendar are recognized without overwriting the replies of other attendees.

### Fixed
- Prevented the editor from flickering while typing and restored missing window and encryption icons.
- Undo and redo in the editor keep every change.
- Calendar previews now respect the event time zone and the last day of all-day events.
- Calendar imports check for existing events even when the file name differs. Cancelled events cannot be imported as new appointments.
- Invalid mail settings no longer change the navigation title or silently replace invalid ports with defaults.
- The setup wizard checks the settings before saving them and keeps the previous configuration if saving fails.
- Filters cannot be deleted while they are being saved.
- The mail menu closes with Escape as soon as it opens, and the admin settings page loads completely on the first visit.
- A folder under dragged messages is highlighted in the theme colours in light mode.
- Improved contrast of mail actions and the size of menus.

## [0.10.0] — 2026-12-17

### Changed
- Mobile settings now open a single overview with direct access to every settings page and a consistent way back.
- Improved the inbox, message list and composer layout on smaller screens.
- The reading pane adapts the subject, sender and date to the available space.
- Simplified general settings and improved the readability of forms and labels.
- The composer keeps formatting tools accessible on small screens and groups secondary actions in a menu.
- Improved keyboard navigation and screen reader support for sidebar controls and audio playback.
- Simplified the account interface for single sign-on users.

### Fixed
- Opening a message from the Nextcloud Dashboard or search results now selects it in the correct mailbox and displays the sender and message header correctly.
- Previous and next message navigation works when opening messages from external links.
- Closing a directly opened message returns to the corresponding message list and preserves the search or mailbox page.
- Restored message navigation controls on smaller desktop screens.
- Fixed overlapping settings menus and inaccessible controls in Nextcloud and standalone webmail.
- The sender identity selector is accessible again when composing a message.
- Sender identities remain visible until their deletion succeeds.
- Existing mail filter scripts are preserved when the visual editor cannot interpret them. Changes made in the script editor are reflected immediately.
- Fixed missing spaces in subjects and sender names containing special characters.
- Long attachment names are displayed in full and plus signs are preserved.
- Fixed character encoding issues in received and outgoing messages.
- Fixed HTML messages appearing empty when they contain unsupported elements.
- Replies correctly quote messages containing embedded HTML documents.
- Forwarding or editing a message as new no longer includes the original digital signature file.
- Plain-text messages no longer repeat links when the displayed text already matches the address.
- Improved PDF preview availability in modern browsers.
- Fixed folder sharing for folders with special characters in their names.
- Improved the display of SPF and DMARC verification results.
- Sending errors provide more accurate information about the underlying problem.
- Fixed dialogs displaying outdated content when reopened quickly.
- Editing a contact now preserves group memberships, photos, additional addresses, notes and custom vCard fields.

### Security
- Improved protection against malicious links and misleading content in plain-text and HTML messages.
- Prevented messages from interfering with the surrounding webmail interface.
- Improved mailbox isolation to prevent search results and conversations from appearing in another account.
- Standalone webmail now protects previously opened mailbox views when navigating back after signing out or switching accounts.

## [0.9.0] — 2026-12-15

### Added
- Assistant search (Context Chat): with the Nextcloud app Context Chat, the Assistant can find and use a user's mails and attachments. Off by default; the admin allows it, each user switches it on and picks how far back mails are included. Every mail is visible only to its owner. Encrypted mails and the folders for spam, trash and drafts are left out
- OpenPGP in the browser: attachments are signed and encrypted together with the text (25 MB per mail at most). Before, only the text was protected and attachments were sent as they were

### Changed
- Signed mails: the signature file is no longer listed as an attachment, an attached public key is marked, and the hint about a missing public key is translated and says how to import the key
- The keywords `$HasAttachment` and `$HasNoAttachment`, which Dovecot sets on delivery, are no longer shown as tags
- Folder panel: collapsed it is an icon rail with the system folders, the unread filter and a flyout for the folder tree; its footer holds new folder, settings and help, which replaces the account menu in the top right
- Unread filter of the folder panel also narrows the message list to unread mail
- Calendar button next to the contacts button opens the Nextcloud calendar; both stay available in the collapsed folder panel
- Open mail redesigned: subject with reply, reply all, forward and the menu next to it; sender with avatar, verified mark and date; recipients as names with the full details behind the info button; attachments as chips with size; notices as slim bars
- Message list shows an avatar per sender; Nextcloud users with a profile picture appear with it, in the list and in the open mail
- Senders with a verified brand logo (BIMI) appear with it: only for mail that passed the sender check (DMARC), and only logos from a mark certificate (VMC/CMC) of an issuer listed by the BIMI Group. The server looks the logo up once a day per sender domain
- Message list names the attached files of a mail below its subject (side-by-side and mobile layout)
- Attachment chips show the file icon in the colour of its type (PDF, text, spreadsheet, presentation, picture, archive, audio and video, calendar)
- Cleaner look of the message list footer (quota and pages) and the composer
- Editor toolbar: the font and size selects show their name instead of "Default"
- The setting "Default action" is gone: reply and reply all are both always shown in the open mail

### Fixed
- Links to a mail in a folder whose name contains a space open the mail
- Decrypted mails show attachment names with non-ASCII characters readable
- German texts for the Assistant search settings
- Folder settings no longer list names the mail server reports as nonexistent next to shared mailboxes
- After an update the browser loads the new scripts and styles by itself, a forced reload is no longer needed
- Editor: more line spacing, the text cursor fits its line
- Composer: Tab leads from the subject straight into the text
- File icons of documents no longer show dark bars: a Nextcloud icon of the same name was drawn behind them
- Word, spreadsheet and presentation files (Office and OpenDocument) get their own icon instead of the generic one

## [0.8.9] — 2026-12-15

### Security
- Input that reaches the mail server is validated and refused when invalid, instead of being cleaned: folder names, search and sort values, message ranges, Sieve script names, sender and recipient addresses
- GnuPG: key ids are accepted as hex only, and the name of a new key can no longer be read as a command option
- Folder names, message tags, sender names without an address and attachment names in the print window are shown as text, never as HTML
- External image proxy: IPv4 addresses embedded in IPv6 (NAT64, 6to4) are checked like IPv4, and failures answer without details
- The request token is compared in constant time and never written to the log
- An expired or missing sign-in token leads to the sign-in-again page; no outdated token is sent to the mail server
- Standalone webmail: the access token must belong to the signed-in user, and the HTTP library is updated (guzzle 8.7.0)

### Added
- A user who never saved an identity gets the name from single sign-on as sender name, and the identity dialog no longer opens at every start

### Changed
- A mail server or connection failure is no longer reported as a failed login
- Standalone webmail: the identity provider must offer a logout endpoint (`end_session_endpoint`)

### Fixed
- Folders that were never subscribed can be deleted
- New-mail sound in Nextcloud
- Links in plain-text mails no longer include a closing bracket
- Thread view in large folders; search hits with encoded characters open the result list
- Editor: first Enter in a reply, list shortcut, faster link detection
- Recipient lists with more than 100 addresses, contacts with multi-value fields, storing a generated OpenPGP private key, mail parts without a content type
- The setup wizard keeps admin overrides and reports when the configuration could not be written
- Settings are not overwritten with defaults after a failed read

### Removed
- Password login: the login form, additional accounts, account switching and the password prompts for stored keys. X2Mail signs in through single sign-on only
- The options `autologin`, `autologin-oidc`, `autologin-with-email`, `allow_additional_accounts` and `login_fault_delay`, and the log option to show secrets

## [0.8.8] — 2026-11-09

### Security
- Attachments open in the browser only as images, PDF, audio, video or plain text. Other text types are shown as plain text, everything else (for example HTML, SVG or XML) is downloaded. Attachment views also block forms, redirects and remote content
- Replies and forwards no longer carry header lines hidden in an encoded Message-ID or subject of the original message
- Session and settings data is encrypted with XChaCha20-Poly1305 (libsodium) only; the PHP extension sodium is now required, and data encrypted any other way is refused
- The external image proxy serves only signed-in users, only raster images (no SVG), and also refuses IPv6 multicast and site-local addresses
- DKIM, SPF and DMARC results are shown only from the server that received the message, not from headers the sender added
- S/MIME and PGP actions accept only valid message part numbers
- The GnuPG home link is created only in a private temporary directory
- Links in messages work only for http, https, mailto and tel addresses, also after removing tracking redirects
- Standalone webmail: a link from another site or from a mail no longer ends the single sign-on session; the security headers (including HSTS) are sent on every response; the container image includes the current PHP security fixes

### Changed
- The idle logout is off by default; an existing 15 or 30 minute default is turned off, custom values stay. The single sign-on session decides when a login ends
- Standalone webmail: same look and defaults as the Nextcloud app (no attachment thumbnails, signatures checked automatically, no contacts autosave)

### Fixed
- Standalone webmail: no logout when the folder list fails to load at start; the error is shown instead
- Standalone webmail: a signed-in user without a mail account gets an error page instead of a password form
- Standalone webmail: attachment limit 25 MB, as in the Nextcloud app

### Removed
- The `?/Test` diagnostics page
- The option to take the client IP from the Client-IP or X-Forwarded-For header
- Conversion of additional accounts stored by RainLoop

## [0.8.7] — 2026-09-29

### Fixed
- Single sign-on with `user_oidc` configured without auto-provisioning (users from another backend such as LDAP): the mail identity is now taken from the email claim of the ID token that `user_oidc` verified at login. Since 0.8.6 these users could not open their mailbox

## [0.8.6] — 2026-09-29

### Security
- Opening a message can no longer trigger actions in the webmail: every action requires the request token, and actions that change data can no longer be triggered by a link or image URL
- Images in messages are no longer loaded through srcset or CSS properties such as border-image or mask-image before you allow external images
- The mail account identity now comes from the email address verified at single sign-on instead of the editable Nextcloud profile email, and webmail logins are only accepted for the signed-in account. Sender identities and aliases are unchanged. After updating, users sign in via SSO once
- S/MIME certificates from received signatures are no longer trusted or used for encryption automatically. Import a sender's certificate explicitly, or trust it from a validly signed message whose address matches the sender. Existing certificates count as not trusted until imported again
- S/MIME key and certificate fields accept PEM data only
- Attachment thumbnails check image size and dimensions before decoding; oversized images get no thumbnail. Thumbnails are made for GIF, JPEG, PNG and WebP only
- The setup wizard's SSO login test never sends the sign-in token without TLS
- With a token-exchange audience configured, a failed exchange stops the mail login instead of falling back to the Nextcloud login token
- Deleting or exporting a GnuPG key requires a key id

### Changed
- S/MIME: a valid signature is shown as verified only when the signer's certificate is trusted and matches the sender; otherwise it reads "valid signature, unknown sender", with a button to trust the certificate. Certificates with the address only in the subjectAltName are recognized

### Fixed
- Sieve filters: when the mail server rejects an expired sign-in, the error now shows right away instead of after a long wait
- Mail login and sending with an XOAUTH2 sign-in end cleanly when the mail server rejects the token

## [0.8.5] — 2026-09-28

### Added
- Standalone webmail: X2Mail now also runs without Nextcloud (`standalone/`). Users sign in at your OIDC provider (authorization code with PKCE), and IMAP, SMTP and Sieve use their access token, just like in the Nextcloud app
- Access rules on token claims (roles, client roles, groups; `any_of` / `all_of`) decide who may use the standalone webmail
- Optional CardDAV address book for the standalone webmail: contacts, address suggestions while writing, adding and deleting contacts. The server URL can contain the tenant from the organization claim, and the user's token is sent as bearer. It is only offered to users whose access rules allow it
- Container image for the standalone webmail with separate `php` and `web` roles and a read-only root filesystem. Deployment and configuration are described in `standalone/OPERATIONS.md`, all settings in `standalone/webmail.example.toml`
- Light and dark theme in the standalone webmail following the browser setting, with a configurable primary colour

The Nextcloud app has no functional changes in this release.

## [0.8.4] — 2026-09-19

### Security
- Signature check with OpenPGP.js no longer shows a signature as valid when the message was changed after signing or was signed with a different key. This also applies to signed messages shown after decryption
- A valid GnuPG signature only counts when the signing key belongs to the sender. A signature by any other key in the keyring is reported as such instead of being shown as valid

### Fixed
- When a sender has several public keys, in the browser or on the server, the signature is checked against all of them, not only the first one found
- PGP/MIME signed emails can now be checked with public keys stored in the browser, not only with keys on the server
- A failed signature check now says why: the signature is bad, the public key is missing (with the ID of the key that signed the message), or the key has expired or been revoked. Before, the check could end without any message
- Checking a signature again, for example after importing the sender's key, works without reopening the message
- Key import reports errors instead of failing silently, and importing several keys at once imports each key once

### Changed
- OpenPGP.js 6.3.1

## [0.8.3] — 2026-09-19

### Fixed
- Saving an email to Nextcloud Files works again. The save failed with an error before the file was written
- Updates now refresh X2Mail's built-in Nextcloud integration. Before, this only happened on the first installation, so fixes to the integration did not take effect after an update

### Changed
- Nextcloud 35 compatibility: X2Mail no longer uses Nextcloud interfaces that are deprecated or removed in Nextcloud 35

## [0.8.2] — 2026-09-04

### Fixed
- Users whose email address is on a domain without its own domain configuration can now open their mailbox. The mail server settings of the instance domain are used for them, while the login identity stays the full email address from the token — same server, own identity. Previously such a login failed with a generic error. The setup wizard keeps a single domain configuration, so no extra configuration per domain is needed
- PHP 8.5 compatibility — removed use of the deprecated backtick operator, `imagedestroy()`, `curl_close()` and `ReflectionMethod::setAccessible()`. These emitted deprecation notices on PHP 8.5 and are slated for removal in PHP 9.0; the binary lookup in the GPG engine now also escapes its argument and uses the POSIX `command -v` builtin instead of the external `which`.

## [0.8.1] — 2026-06-25

### Added
- Filters can be created and edited directly on the Filters settings page — the filter list with add, edit and delete is shown inline, with no separate window to open first

### Changed
- Simple-mode filters are now written into the active Sieve script on the server instead of a separate script, preserving any existing rules in that script
- The visual filter builder now reads plain Sieve directly: existing scripts (including a server-side default) show up as editable filters, and saved scripts contain clean, human-readable Sieve with no base64 blocks or metadata comments. Filter rules the builder does not recognise are preserved unchanged

## [0.8.0] — 2026-06-10

### Removed
- Support for the unmaintained `oidc_login` app — `user_oidc` is the only supported SSO provider now (`oidc_login` does not support Nextcloud 34+). Existing `oidc_login` setups must migrate to `user_oidc`.

### Added
- Optional extra scopes for OIDC token exchange — configurable in the setup wizard next to the token audience, via `occ x2mail:setup --oidc-scopes "scope1 scope2"`, or directly: `occ config:app:set x2mail oidc-exchange-scopes --value "scope1 scope2"`. The wizard's Test Login uses the typed scopes.
- Test Login diagnostics show which token was actually used: exchanged token (with audience, scopes and remaining lifetime), a warning when the token exchange fell back to the login token, or the plain login token

### Security
- Bearer tokens are never sent over unencrypted connections to remote mail servers (loopback connections are exempt)

### Fixed
- An expired or rejected token during SMTP authentication now terminates the SASL exchange cleanly (RFC 7628) and the mail server's error details are logged, instead of failing with a generic error
- Token exchange/refresh failures now log the identity provider's error response and the remaining token lifetime, making SSO issues diagnosable from the log
- The engine log no longer fills with `CRITICAL: Caught SIGCHLD` entries — these fired on every normal helper-process exit and were not errors
- The webmail UI keeps loading even if a future Nextcloud release removes the internal CSP nonce API (the self-generated fallback nonce is now correctly referenced by the app's content security policy)

## [0.7.3] — 2026-06-10

### Fixed
- Nextcloud 34 compatibility: the content security policy no longer depends on the `allowEvalScript()` API removed in NC 34. A leftover `$evalScriptAllowed` subclass property additionally crashed NC 34's reflection-based policy merge with an HTTP 500 on every page load; the property is gone and `'unsafe-eval'` — required by the Knockout-based UI — is now added to `script-src` via the version-appropriate path (direct keyword on NC 34, `allowEvalScript()` on NC 33).

### Changed
- CSP nonce lookup now degrades to a self-generated nonce if the internal `ContentSecurityPolicyNonceManager` is removed in a future release, turning a potential fatal error into a soft failure (no public nonce API exists yet — see #181).

## [0.7.2] — 2026-06-05

### Changed
- Authentication state now lives entirely in the Nextcloud session — X2Mail no longer stores its own authentication cookies

## [0.7.1] — 2026-05-31

### Security
- S/MIME certificates are now generated as per-user self-signed end-entity certificates, signed with their own key (no shared signing key)
- S/MIME signatures now report the signer identity and a trust state (trusted only for known signers) instead of marking every valid signature as verified
- External image proxy rejects URLs resolving to private, loopback, link-local or reserved addresses (SSRF hardening) and caps proxied response size
- Mail authentication offers only OAuth SASL mechanisms (OAUTHBEARER/XOAUTH2); password-based SASL fallbacks were removed so a malicious server cannot downgrade the connection

### Fixed
- S/MIME certificate creation now works for identities without a display name

## [0.7.0] — 2026-05-28

### Removed
- Password/plain login — X2Mail is SSO/OIDC-only (`--auth plain`, `occ x2mail:settings`, and the manual password login form are no longer available)
- Legacy engine admin panel (`/?admin`) — all administration moves to Nextcloud Settings → X2Mail
- SnappyMail legacy domain blocklist seed (`app/domains/disabled`) — fresh installs no longer copy a public-provider deny list into engine data

### Added
- Setup wizard **Test Login** — verifies live `OAUTHBEARER` login to IMAP, SMTP submission, and ManageSieve with the current SSO token
- Configurable ManageSieve in setup: `--sieve-host`, `--sieve-port`, `--sieve-ssl` (CLI) and matching fields in the setup wizard
- **Allgemein** + **Info** sections in Nextcloud Settings → X2Mail (attachment limits, OpenPGP/GnuPG, version info)
- Real OAUTHBEARER auth-test in the setup wizard (replaces the old engine connectivity test)

### Changed
- Mail authentication is OAuth SASL only (`OAUTHBEARER` / `XOAUTH2`) for IMAP, SMTP, and Sieve
- Setup wizard is SSO-only (no password auth mode); SMTP authentication is enabled automatically in generated domain config
- Setup wizard mail server section: **IMAP → SMTP → Sieve**
- Updated bundled OpenPGP.js to **6.3.0** — modern WebCrypto/WebAssembly, smaller bundle (drops the legacy asm.js fallback)
- IMAP client supports **IMAP4rev2** (RFC 9051) when the mail server advertises it — unread counts use ESEARCH instead of deprecated SELECT UNSEEN
- Updated bundled Sabre VObject (**4.5.8**) and Sabre Xml (**4.0.6**) for vCard/iCal parsing

### Fixed
- ManageSieve setup and **Test Login** now use the configured Sieve host, port, and TLS mode (supports both STARTTLS and implicit TLS listeners)
- Sieve filtering works with the same OAuth SSO flow as IMAP and SMTP

### Verified
- End-to-end **Stalwart 0.16.6** with Keycloak + LDAP directory (IMAP/SMTP/Sieve OAUTHBEARER via setup wizard). See [docs/configs/stalwart-oauthbearer.md](docs/configs/stalwart-oauthbearer.md).

## [0.6.4] — 2026-05-27

### Added
- Optional OAuth token exchange: `occ x2mail:setup --imap-audience <client>` (and a matching setup-wizard field) lets the mail server use a different OIDC client than the Nextcloud login client, for IdPs that support token exchange

### Changed
- SSO token refresh now uses the official Nextcloud `user_oidc` token API for better forward compatibility
- `occ x2mail:setup` default `--smtp-port` is now 587 (standard submission port) instead of 25

### Fixed
- SSO mailbox reconnect after token expiry is now reliable in persistent-login sessions

## [0.6.3] — 2026-04-13

### Changed
- JS/CSS minification in build pipeline (terser + clean-css)
- Setup wizard and `occ x2mail:setup` now enforce one active domain profile and consolidate stale extra configs
- OAuth domain configs now advertise only `OAUTHBEARER` and `XOAUTH2` SASL mechanisms by default

### Fixed
- SMTP OAUTHBEARER authentication now works in SSO mode — `useAuth` is enforced when `authType=oauth` so `SmtpClient::Login()` is no longer skipped
- Preflight checks now perform real IMAP/SMTP `STARTTLS` negotiation instead of plain TCP reachability checks
- Preflight TLS checks now inherit current X2Mail SSL defaults and fall back to relaxed diagnostics with a visible warning instead of hard-failing selfhosted certificate setups
- SMTP OAuth capability is now validated when authenticated sending is enabled in SSO mode
- Setup wizard now writes the new active domain before cleaning up stale profiles and reports cleanup warnings instead of risking config loss
- Release defaults for `autologout`, `contacts_autosave`, `show_login_alert`, and identity handling are restored through targeted migration/default application
- `occ x2mail:status` now reports the actual IMAP/SMTP security mode and the stored OIDC provider selection
- `occ x2mail:settings` and password-login persistence now store secrets with sensitive/internal flags
- Repair step no longer wipes legacy passphrases on every update and no longer resets broad engine config on every post-update

## [0.6.2] — 2026-03-30

### Fixed
- SSO login works reliably after App Store upgrades
- Plugin updates no longer leave stale files that break the frontend

## [0.6.1] — 2026-03-30

### Added
- Dashboard widget: unread mails stay visible after OIDC token expiry (auto-refresh)
- Nextcloud search: mail search works reliably with OIDC token refresh
- Calendar save: duplicate detection — warns when event already exists, option to update or cancel
- Calendar save: visual feedback — shows Created/Updated/Error states on save button
- Contacts: address book name shown in contact detail view
- Setup Wizard: unified Mail-Server layout, domain tabs, OIDC provider visible by default
- Password auth: credentials persist across sessions (automatic on Nextcloud login)

### Changed
- Auth type switch (SSO/Password) applies cleanly without re-login required
- Password encryption uses Nextcloud-native cryptography
- All 26 engine enumerations migrated to native PHP 8.1 enum types
- Engine static analysis raised from PHPStan Level 1 to Level 2
- Contacts detail font size reduced for cleaner layout

### Fixed
- File attachments from Nextcloud Files work again (NC33 API migration)
- Save email/attachments to Nextcloud Files works again (NC33 API migration)
- Email address shown correctly in login field (was showing username only)
- Switching between SSO and password auth no longer causes authentication errors
- Calendar save to Nextcloud works reliably
- Setup wizard token diagnostics display correctly for all OIDC providers

### Removed
- Manual email/password settings page (SSO handles authentication automatically)
- Admin panel: password/TOTP authentication removed (SSO-only)
- Engine dead code: ~14,000 lines removed (unused libraries, standalone contacts system, admin auth)

## [0.6.0] — 2026-03-29

### Breaking
- Complete rebrand: SnappyMail/RainLoop → X2Mail across all namespaces, directories, DB tables, config keys, and UI
- Existing installations are migrated automatically

### Added
- Admin panel authenticates via Nextcloud SSO
- Setup wizard with OIDC verification and JWT token diagnostics
- Info page when no mail server is configured (with link to setup wizard for admins)
- About page shows latest GitHub release version

### Changed
- SSO-first defaults: OAuth as default auth type
- Single-domain setup: wizard manages one mail server configuration
- Domain field auto-suggested from admin email address
- `occ x2mail:status` shows compact SSO diagnostics
- Translations updated for all 97 locales

### Removed
- Separate admin password/cookie authentication
- Admin panel menus: Security, Plugins, Branding, Packages, Login Screen
- Multi-domain management and domain alias in admin panel
- External plugin manager
- iframe embedding mode

## [0.5.9] — 2026-03-26

### Added
- Personal settings page with Identity & Signatures management link
- Own settings section with app icon in Nextcloud sidebar
- Dynamic page title from admin-configured branding

### Fixed
- PSR-12 code style compliance
- CSS isolation for Nextcloud header and user menu
- Admin panel branding
- German translations

## [0.5.8] — 2026-03-26

### Added
- ICS Event Card: calendar invitations displayed prominently above message body
- Event details: date/time, organizer, location, attendees with formatted display
- One-click "Save to Calendar" button with CalDAV integration
- Calendar picker filters read-only calendars (Deck-generated etc.)
- Toast notification on successful calendar save
- German and English translations for event card UI
- App Store screenshot for calendar integration

## [0.5.7] — 2026-03-26

### Fixed
- SideMenu app compatibility: SnappyMail's global CSS (ul/li margin resets) no longer leaks into Nextcloud UI
- CSS selector scoping: all embed.css rules prefixed with `#rl-app` to prevent style leakage
- Boot CSS: strip body/html rules from SnappyMail's inline boot stylesheet

## [0.5.6] — 2026-03-26

### Changed
- SSO defaults: disable contacts autosave
- Hide theme selector on fresh install (x2mail theme is default)

## [0.5.5] — 2026-03-26

### Fixed
- Default theme set to x2mail on fresh install (was falling back to "Default")

## [0.5.4] — 2026-03-26

### Added
- First release on Nextcloud App Store
- Signed with official Nextcloud Code Signing certificate

### Changed
- Updated screenshots for App Store listing

## [0.5.3] — 2026-03-25

### Added
- PHPUnit test infrastructure with 18 unit tests (DomainConfigService, TokenRefreshMiddleware)
- CI: automated test execution in pipeline

### Changed
- Event listeners moved from `boot()` closures to dedicated `IEventListener` classes (PasswordLogin, Logout, Impersonate)

### Fixed
- Domain validation: reject `.` and `..` as domain names (found by unit tests)

## [0.5.2] — 2026-03-25

### Added
- Dashboard widget for unread mail (`IAPIWidgetV2`, auto-reload every 120s)
- Complete German translations for all UI strings

### Changed
- Migrate 47 deprecated `IConfig` calls to `IAppConfig`/`IUserConfig` (NC33 public API)
- Replace private `OC\Core\Command\Base` with `Symfony\Component\Console\Command\Command`
- Template escaping: `p()` for values, `print_unescaped()` for engine content
- Replace "SnappyMail" with "X2Mail" in admin panel UI

### Fixed
- Null-guard for `$this->userId` in FetchController personal settings
- Add `declare(strict_types=1)` to Settings command
- Dashboard widget icon uses NC URL generator instead of internal SM path

## [0.5.1] — 2026-03-25

### Fixed
- SSO setup incorrectly disabled identity management (allow_additional_identities, popup_identity)

## [0.5.0] — 2026-03-25

### Added
- New `x2mail` theme for Nextcloud 33+ design system
  - 3-tier color mapping: pastel backgrounds, element colors for icons, text colors for readability
  - Alerts follow NC33 NoteCard pattern (pastel bg + colored left border)
  - Buttons follow NC33 NcButton pattern (focus-visible box-shadow, transitions)
  - Inputs with NC33 focus-visible inset box-shadow
  - NC33 info status color support
  - Light + dark mode with NC33 theme values
  - Updated border-radius, font stack, disabled states to NC33 defaults

### Fixed
- Identity popup close button navigated away instead of showing confirm dialog (href="#" in embedded mode)
- Error tooltips used aggressive red background instead of NC33 NoteCard pattern
- Priority-high indicators, attachment errors, virus warnings now use NC33 color system
- btn-danger/btn-warning hover states were overridden by generic hover rule

### Changed
- Default theme switched from `NextcloudV25+` to `x2mail` (InstallStep, AdminSettings, RainLoop)
- Remove 20 unused bundled SnappyMail themes (A, BlackWood, Blurred, etc.)
- Hide auto-logout setting in SSO/embedded mode (NC manages the session)

## [0.4.10] — 2026-03-25

### Fixed
- SSO: auto-disable "Add account" and "Manage identities" when OIDC is configured (Setup Wizard, CLI, and upgrade)
- SSO: SM plugin read autologin config from wrong app namespace (`snappymail` → `x2mail`), breaking fresh installs

## [0.4.8] — 2026-03-23

### Fixed
- Fix unreadable error messages in Compose view (dark red text on dark background in NC dark theme)
- Position compose error tooltip inline in toolbar row instead of overlapping fields

## [0.4.7] — 2026-03-23

### Fixed
- Fix double-slash in `app_path` when `overwritewebroot=/` (normalize `getAppWebPath()` output in InstallStep, Setup, AdminSettings, FetchController)

## [0.4.6] — 2026-03-22

### Security
- Fix ContactsSync password leaked to browser in AppData JSON response
- Fix path traversal via unvalidated domain in DomainConfigService
- Fix SM plugin file/folder paths without directory traversal check
- Fix Setup Wizard missing hostname validation and error message redaction
- Fix `app_path` missing `..` traversal check in admin settings
- Fix IMAP connection failure permanently wiping stored credentials
- Add email format validation to personal settings
- Restrict log file permissions to 0600 on creation

## [0.4.5] — 2026-03-22

### Added
- **PHPStan Level 7 static analysis** — catches type errors, undefined methods, wrong argument types at build time
- CI pipeline with automated lint, build, validate, and deploy

### Fixed
- Removed 3 unused injected properties (`FetchController::$appManager`, `Provider::$l10n`, `AdminSection::$l`)
- Removed redundant runtime checks (`is_callable`, `method_exists`) that always evaluate to true
- Fixed SnappyMail API calls: `bUseSortIfSupported` → `bUseSort`, `MailClient::IsLoggined()` → `ImapClient()->IsLoggined()`
- Added type guards for `file_get_contents()` return values
- Fixed private method access pattern in `SnappyMailHelper`
- Added missing return type declarations and PHPDoc type annotations across 20 files

## [0.4.4] — 2026-03-19

### Fixed
- Skip SM bootstrap for app-password/token logins (bots, DAV clients, API)
- Graceful degradation when app/index.php is temporarily unreadable
- Guard against APP_DATA_FOLDER_PATH redefinition on retry after partial bootstrap

## [0.4.3] — 2026-03-19

### Fixed
- Setup and InstallStep now set title and loading_description to "X2Mail"
- Restored original minified app.min.js — no more broken JS from unminified overwrites
- Regenerated compressed .gz/.br static files to match modified JS/CSS
- Reverted PageController mailto handling to upstream SM ServiceMailto flow

## [0.4.2] — 2026-03-19

### Fixed
- Contact detail view now shows name and email for read-only (system) contacts
- Contact CRUD uses CardDAV backend directly — proper vCard N property support
- Numeric contact IDs for SnappyMail JS compatibility
- Contact tab restructured to match business tab layout (label + span + input)
- German labels corrected: "Vorname:" / "Nachname:" (singular + colon)
- Read-only contact spans visible via CSS specificity fix
- Empty name fields (middle name, prefix, suffix) hidden for read-only contacts

## [0.4.1] — 2026-03-19

### Fixed
- Bundled nextcloud plugin now syncs to SM data directory on every app enable/upgrade
- Contacts from all address books (including system/users) are now visible, system contacts marked read-only
- Contacts without email address are hidden from the contacts list
- `IManager::delete()` type handling fixed for NC CardDAV backend compatibility
- Search queries capped at 10,000 results for safety in large address books
- Double-slash in `app_path` when `overwritewebroot = /` prevented

## [0.4.0] — 2026-03-19

### Added
- **Nextcloud-native Contacts integration**: read, create, edit, and delete contacts directly in Nextcloud Contacts — no CardDAV sync, no separate database
- Autocomplete suggestions in To/Cc/Bcc fields now pull from Nextcloud Contacts
- `occ x2mail:setup` now enables contacts automatically

### Changed
- Contacts provider replaced: PdoAddressBook/SQLite → NextcloudAddressBook via NC IManager API
- Separate suggestions driver removed (unified into AddressBook provider)

### Fixed
- Dovecot OAuth2 docs link updated to 2.4+ documentation
- Added Dovecot 2.4+ version requirement to README

## [0.3.1] — 2026-03-18

### Fixed
- MailSo: SMTP CRLF injection prevention in MailFrom/Rcpt
- MailSo: IMAP EscapeString strips CR/LF/NUL from quoted strings
- MailSo: MIME parser recursion depth limit (max 50 levels)
- MailSo: SSLContext property whitelist in fromArray()
- MailSo: Sieve script name CRLF stripping
- MailSo: fix undefined variable in IdnToUtf8/IdnToAscii
- MailSo: Xxtea return type and parameter type for PHP 8.4
- NC Plugin: replace all `\OC::$server` with `\OCP\Server::get()`

### Changed
- Static version path — no renames on version bumps
- Version read from info.xml at runtime (single source of truth)
- Update check against own GitHub releases
- Auto-update disabled (managed releases only)
- About page: X2Mail branding with GitHub link

## [0.3.0] — 2026-03-18

### Security
- Fix S/MIME signature verification bypass (PKCS7_NOSIGS removed)
- Fix unsafe `unserialize()` in upgrade.php — restrict to scalars (prevent RCE)
- Fix TAR path traversal in plugin/update extraction
- Fix XSS via crafted RTF content (htmlspecialchars on output)
- Fix JWT broken encoding (wrong variable name)
- Add image decompression bomb protection (25MP limit)
- Fix SSO hash Time=0 bypass — require valid timestamp
- S/MIME cert path: basename() to prevent directory traversal
- Temp file: basename() to prevent path traversal
- TAR/ZIP: restrict Content-Type header chars to printable ASCII
- RTF: add recursion depth limit (max 100 levels)
- HTTP socket: instance-level Authorization storage (prevent cross-request leak)
- EXIF: validate MIME type before data:// URI construction
- Strict === comparison for session UID check

### Fixed
- PHP 8.4: OAuth2 MAC nonce — `uniqid()` replaced with `random_bytes()`
- PHP 8.4: JWT `openssl_pkey_free()` removed (deprecated since PHP 8.0)
- PHP 8.4: JWT `is_resource()` check updated for OpenSSLAsymmetricKey objects
- PHP 8.4: Imagick `setImageMatte()` replaced with `setImageAlphaChannel()`
- PHP 8.4: RTF `mb_convert_encoding` HTML-ENTITIES replaced with `html_entity_decode`
- PHP 8.4: OAuth2 SSL verification enabled by default (was disabled — MITM risk)
- PHP 8.4: HTTP socket `\split()` replaced with `\explode()` (removed since PHP 7)
- PHP 8.4: HTTP socket `\random_int()` fixed with required arguments
- PHP 8.4: CRAM SASL property declaration added
- PHP 8.4: `auto_detect_line_endings` removed (deprecated since PHP 8.1)
- PHP 8.4: lessphp class property declarations (15 dynamic properties)
- IMAP: OAUTHBEARER removed from wrong PLAIN/SCRAM branch (dead code fix)
- HTTP: `verify_peer` default changed to `true`, `CURLOPT_SSL_VERIFYHOST` enabled
- AdditionalAccount: fix `$aData` → `$aAccountHash` variable name bug
- Folders: fix undefined `$iErrorCode` variable
- TNEFDecoder: missing break in switch, null coalescing for buffer reads, typed property defaults
- TAR stream: fix undefined variable in addFromString
- S/MIME encrypt(): fix dead code return, remove duplicate fopen in sign()
- TNEFAttachment: buffer length sanity check

### Changed
- **Fork migration: SM Core v2.38.2 now tracked in git** (was gitignored + sed patches)
- Full SM Core audit completed: 6 CRITICAL, 15 HIGH, 16 MEDIUM findings fixed
- Automated release flow (build, sign, GitHub, NC App Store)

## [0.2.0] — 2026-03-18

### Added
- Setup Wizard web UI in admin settings with preflight checks
- Build and signing targets for NC App Store
- App Store metadata: author, repository, bugs, screenshots in info.xml

### Security
- Fix XSS via unescaped iframe src in templates/index.php
- Fix arbitrary file require via custom_config_file in InstallStep (realpath validation)
- Replace all `$_POST`/`$_GET`/`$_SERVER` direct access with `$this->request->getParam()`
- Add `hash_equals()` for admin panel key comparison (timing-safe)
- Add port range validation to `saveSetup()`
- Validate `app_path` to prevent protocol injection

### Fixed
- PHP 8.4: Remove deprecated `E_STRICT` constant from SM Logger
- PHP 8.4: Fix undefined array key "secure" in SM ConnectSettings
- PHP 8.4: Fix 32 implicit nullable parameters in SM PGP/GPG and Sabre VObject
- Chrome 117+: Fix invalid RegExp v-flag in folder create pattern
- NC 33: Replace 28 deprecated `\OC::$server` calls with `\OCP\Server::get()` or constructor DI
- NC 33: Replace 2 deprecated `\OC_User::isAdminUser()` with `IGroupManager::isAdmin()`
- NC 33: Replace 3 deprecated `getSystemConfig()` with `IConfig::getSystemValue()`
- NC 33: PHP 8 attributes replace deprecated PHPDoc annotations
- NC 33: DI autowiring replaces manual `$c->query()` controller registration
- Setup Wizard: API error feedback shown in UI instead of silent console.error
- Preflight check box and Delete Domain button contrast for light and dark themes

### Changed
- SM Core pinned at v2.38.2 with PHP 8.4 + browser compat patch set
- Auth type selection unified: OAUTHBEARER and XOAUTH2 merged into single SSO option
- SSO mode: hide Logout, Add Account, and redundant folder settings icon
- SSO mode: hide toggleLeftPanel button in settings view
- InstallStep removes SM default domains (gmail.com, hotmail.com, etc.) on install
- Licence updated to AGPL-3.0-or-later (SPDX format)
- GitHub URLs corrected to NK-IT-CLOUD/x2mail

## [0.1.0] — 2026-03-18

### Added
- First working version
- SnappyMail v2.38.2 core engine
- OAUTHBEARER/XOAUTH2 IMAP authentication
- Automatic OIDC token refresh
- `occ x2mail:setup` command
- `occ x2mail:status` command
- Nextcloud 28-35 support
- PHP 8.1+ required
