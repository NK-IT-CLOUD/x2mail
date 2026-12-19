# X2Mail

X2Mail is webmail with single sign-on: open your mailbox with the OpenID Connect login you already use, without a mail password. Use it inside Nextcloud or run it as [standalone webmail](#standalone-webmail).

Both modes require an existing mailbox, an OpenID Connect (OIDC) identity provider and a mail server that accepts OAuth 2.0 access tokens. The identity provider signs you in. X2Mail uses an access token to read mail over IMAP and send it through SMTP submission. Your mail server stores and delivers your messages.

![Inbox with folders, conversation list and an open message](img/screenshot-inbox.png)

## Writing and organizing mail

- Read a whole conversation in the reading pane. Undo moving messages to Trash from the notice that follows.
- Move, resize or minimize the composer while you refer to another message. Drafts save automatically.
- Sign and encrypt messages with OpenPGP or S/MIME.
- Find a contact, edit their details or add a sender to your address book.
- Open mail from the Dashboard or Unified Search and continue browsing the mailbox.
- Save attachments to Files and copy an event from an invitation to Nextcloud Calendar. Saving a copy sends no RSVP.
- Organize incoming mail with server-side rules when your server supports ManageSieve.

![Writing a reply with the compact formatting toolbar](img/screenshot-compose.png)

<details>
<summary>Contacts, calendar, filters and mobile reading</summary>

![Contact details in dark mode](img/screenshot-contacts.png)

![Calendar attachment with the event time in the reader's time zone](img/screenshot-calendar.png)

![Mail filters in execution order](img/screenshot-filters.png)

<img src="img/screenshot-mobile.png" width="360" alt="Reading a message on a phone">

</details>

## Requirements

### For both deployment modes

- **Identity provider** — Configure an OIDC provider such as [Keycloak](docs/configs/keycloak.md). The email address in the identity must match the mailbox.
- **Mail server** — Configure both IMAP and SMTP submission to accept OAuth 2.0 access tokens via OAUTHBEARER or XOAUTH2. The server must trust the token issuer and accept the token's audience. X2Mail has no password fallback.

See the setup examples for [Dovecot and Postfix](docs/configs/dovecot-postfix-oauthbearer.md) and [Stalwart](docs/configs/stalwart-oauthbearer.md).

### For the Nextcloud app

Use Nextcloud 33 to 35 with 64-bit PHP 8.3 or later and the [OpenID Connect user backend](https://apps.nextcloud.com/apps/user_oidc). If your mail server requires a different token audience, configure token exchange with your identity provider and set the target audience in X2Mail.

## Setup

1. Install [X2Mail from the Nextcloud App Store](https://apps.nextcloud.com/apps/x2mail) and enable it.
2. Open **Administration settings → X2Mail**. Enter the mail domain, hosts, ports and security modes. Enable Sieve only if your server provides it.
3. Choose **Check connectivity** to inspect server capabilities. **Test SSO mail login** uses the signed-in administrator's mailbox and requires TLS.
4. Save the configuration. X2Mail uses a single domain profile. Saving a different domain replaces the previous profile.
5. Sign in again through OIDC and open Email. Verify that you can read and send a message.

![Setup wizard with separate IMAP, SMTP and Sieve settings](img/screenshot-wizard.png)

### Command line

For a server using implicit TLS on IMAP and STARTTLS on SMTP, run the following as the Nextcloud web server user from the Nextcloud directory. Replace the example host and domain first.

```sh
php occ x2mail:setup --domain example.com \
  --imap-host mail.example.com --imap-port 993 --imap-ssl ssl \
  --smtp-host mail.example.com --smtp-port 587 --smtp-ssl starttls
php occ x2mail:status
```

Setup enables login token storage in `user_oidc`. The status command reports configuration. Use the wizard to test authentication with a live session. See [administration and troubleshooting](docs/configs/administration.md) for all options and optional Assistant indexing.

## Standalone webmail

X2Mail also runs independently of Nextcloud with OIDC authorization code flow and PKCE. It supports optional CardDAV contacts. Nextcloud Dashboard, Files and Calendar integration require the Nextcloud app.

Read the [operations guide](standalone/OPERATIONS.md) and [example configuration](standalone/webmail.example.toml).

## Development

```bash
git clone https://github.com/NK-IT-CLOUD/x2mail.git
cd x2mail
make build
```

See [CHANGELOG.md](CHANGELOG.md), [RELEASE.md](RELEASE.md) and [SECURITY.md](SECURITY.md).

## Security

Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md).

## Origin

X2Mail is a permanent fork of [SnappyMail v2.38.2](https://github.com/the-djmaze/snappymail/releases/tag/v2.38.2),
rebuilt for Nextcloud 33+ with native OIDC/SSO.

## License

AGPL-3.0, see [LICENSE](LICENSE).
