# X2Mail administration

## Setup options

`occ x2mail:setup` accepts the following options. The setup wizard under
**Administration settings → X2Mail** offers the same settings, except `--skip-checks`.

| Option | Default | Description |
|---|---|---|
| `--imap-host` | (required) | IMAP hostname |
| `--imap-port` | `143` | IMAP port |
| `--imap-ssl` | `none` | `none`, `ssl`, `tls`/`starttls` |
| `--smtp-host` | same as IMAP | SMTP hostname |
| `--smtp-port` | `587` | SMTP port |
| `--smtp-ssl` | `none` | `none`, `ssl`, `tls`/`starttls` |
| `--domain` | (required) | Mail domain, for example `example.com` for `user@example.com` |
| `--oidc-provider` | `user_oidc` | OIDC app that provides the token; only `user_oidc` is supported |
| `--oidc-audience` | (empty) | Token exchange audience/client (optional) |
| `--oidc-scopes` | (empty) | Extra scopes requested during token exchange (optional) |
| `--sieve` | off | Enable ManageSieve |
| `--sieve-host` | same as IMAP | ManageSieve hostname |
| `--sieve-port` | `4190` | ManageSieve port |
| `--sieve-ssl` | `none` | `none`, `ssl`, `tls`/`starttls` |
| `--authserv-id` | (empty) | ID of your mail server in `Authentication-Results` headers, several separated by commas (optional, see [SPF, DKIM and DMARC results](#spf-dkim-and-dmarc-results)) |
| `--skip-checks` | off | Skip connectivity preflight |

IMAP, SMTP and ManageSieve always use OAUTHBEARER or XOAUTH2. The engine ignores legacy
SASL lists and SMTP authentication switches in existing domain files.

Set `ssl` or `starttls` for every mail server that is not on the same host. X2Mail refuses to
send the access token to another host over a connection that is not encrypted.

### SPF, DKIM and DMARC results

X2Mail shows the results that your mail server wrote into the `Authentication-Results` header
of a message. The header starts with the ID of the server that wrote it (authserv-id), for
example `Authentication-Results: mx.example.com; dkim=pass ...`.

Set this ID as **Mail server ID for SPF, DKIM and DMARC** in the setup wizard or with
`--authserv-id mx.example.com`. X2Mail then reads only headers with this ID. A header that
a sender added under another ID never counts, and a message without a header of your server
shows no result. If several servers accept mail for you, list all their IDs.

Without the setting X2Mail trusts the ID of the topmost header. This is safe only when your
mail server adds its header to every message.

In both cases every mail server that accepts mail for you must remove incoming
`Authentication-Results` headers that claim one of these IDs (RFC 8601, section 5).

`occ x2mail:setup` without `--authserv-id` keeps the ID of the existing domain profile.
`--authserv-id ""` removes it.

### Check status

```bash
occ x2mail:status
```

This prints the domain profile, the TLS mode of each protocol, the mail server ID, the OIDC
provider and the state of the token store.

## SSO token flow

```text
1. User logs into Nextcloud via OIDC
2. user_oidc stores access token (+ refresh token)
3. User opens X2Mail
4. X2Mail performs IMAP AUTHENTICATE OAUTHBEARER <token>
5. Mail server validates token with IdP and opens mailbox
6. Outbound mail uses SMTP AUTH with the same token
7. Optional Sieve uses the same token model
8. X2Mail refreshes the token via user_oidc
```

## Assistant search (Context Chat)

With the [Context Chat](https://apps.nextcloud.com/apps/context_chat) app installed, the Nextcloud
Assistant can find and use a user's mails. It is off by default:

1. The administrator allows it in **Administration settings → X2Mail → Assistant search
   (Context Chat)** and may limit how old the included mails can be.
2. Each user switches it on in **Personal settings → X2Mail** and picks the age limit: 3 months,
   1 year, 2 years or all mails.

The index includes the following content.

- Subject, sender (From), recipients (To), date and up to 500,000 characters of the text of
  each mail. Every mail is visible only to its owner.
- Attachments in text formats (`txt`, `md`, `markdown`, `csv`, `tsv`, `log`, `html`, `htm`) and
  office formats (`docx`, `xlsx`, `pptx`, `odt`, `ods`, `odp`) up to 10 MB each, at most 20 per
  mail. PDF, images and the old binary office formats (`doc`, `xls`, `ppt`) are not read.
- Not indexed: encrypted mails and the folders for spam, trash and drafts.

X2Mail stores no mailbox credentials, so it indexes only while the user has X2Mail open in a
visible browser tab: new mails are added and deleted or moved ones are removed within about a
quarter of an hour. Mails that arrive while nobody is signed in are picked up at the next visit, and the
first run of a large mailbox takes several minutes of open X2Mail. When a user switches the
feature off, their mails are removed from Context Chat.

The standalone webmail has no Context Chat.

## Troubleshooting

### Sign-in-again page appears instead of mailbox

- Run `occ x2mail:status` and check OIDC and domain.
- `occ config:app:get user_oidc store_login_token` must return `1`.
- The user must have logged in via SSO, not with a local Nextcloud password.
- A domain profile must exist. Mailboxes of another domain use it too, so its mail server must
  serve them.
- If the Nextcloud log shows `No validated OIDC email claim`, the user signs out and signs in
  again via SSO. The ID token must carry the email claim.
- The mailbox address is the email claim from single sign-on. If a user's mailbox has a
  different address, an administrator sets it with `occ user:setting <uid> x2mail email <address>`.

### IMAP authentication failed

- Check the wizard's TOKEN line: is `email` present?
- `aud` must include your mail server's OIDC client.
- The mail server must be able to reach the IdP's introspection or JWKS endpoint.
- Run the setup again with the correct host, port and TLS mode.

### SMTP rejected / temporary auth failure

- The submission endpoint must advertise `OAUTHBEARER`/`XOAUTH2`.
- Check the audience and the token validation path, as for IMAP.

### Sieve test fails while IMAP/SMTP work

- `--sieve-port` and `--sieve-ssl` must match the server's listener.
- STARTTLS and implicit TLS on port `4190` are not interchangeable. Use the mode the server uses.
- Save the wizard again or rerun `occ x2mail:setup` with the corrected Sieve options.

### TLS verify failed in wizard

- Add the issuing CA to the CA store that PHP uses on the Nextcloud server (the system store or
  `openssl.cafile`), or use a publicly trusted certificate.
- The hostname in the certificate must match the configured IMAP, SMTP or Sieve host.

### Capability checks

```bash
openssl s_client -connect mail.example.com:143 -starttls imap -quiet
# CAPABILITY should include AUTH=OAUTHBEARER and/or AUTH=XOAUTH2

openssl s_client -connect mail.example.com:587 -starttls smtp -quiet
# EHLO should include AUTH ... OAUTHBEARER ... XOAUTH2
```

For problems specific to one stack, see:

- [docs/configs/dovecot-postfix-oauthbearer.md](dovecot-postfix-oauthbearer.md)
- [docs/configs/stalwart-oauthbearer.md](stalwart-oauthbearer.md)
- [docs/configs/keycloak.md](keycloak.md)
