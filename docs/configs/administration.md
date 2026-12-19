# X2Mail administration

## Setup options

| Option | Default | Description |
|---|---|---|
| `--imap-host` | (required) | IMAP hostname |
| `--imap-port` | `143` | IMAP port |
| `--imap-ssl` | `none` | `none`, `ssl`, `tls`/`starttls` |
| `--smtp-host` | same as IMAP | SMTP hostname |
| `--smtp-port` | `587` | SMTP port |
| `--smtp-ssl` | `none` | `none`, `ssl`, `tls`/`starttls` |
| `--domain` | (required) | Mail domain (`user@domain`) |
| `--oidc-provider` | `user_oidc` | `user_oidc` |
| `--oidc-audience` | (empty) | Token exchange audience/client (optional) |
| `--oidc-scopes` | (empty) | Extra scopes requested during token exchange (optional) |
| `--sieve` | off | Enable ManageSieve |
| `--sieve-host` | same as IMAP | ManageSieve hostname |
| `--sieve-port` | `4190` | ManageSieve port |
| `--sieve-ssl` | `none` | `none`, `ssl`, `tls`/`starttls` |
| `--skip-checks` | off | Skip connectivity preflight |

IMAP, SMTP and ManageSieve always use OAUTHBEARER or XOAUTH2. The engine ignores legacy
SASL lists and SMTP authentication switches in existing domain files.

### Check status

```bash
occ x2mail:status
```

This prints the domain profile, the TLS mode of each protocol, the OIDC provider and the state
of the token store.

## SSO token flow

```text
1. User logs into Nextcloud via OIDC
2. user_oidc stores access token (+ refresh token)
3. User opens X2Mail
4. X2Mail performs IMAP AUTHENTICATE OAUTHBEARER <token>
5. Mail server validates token with IdP and opens mailbox
6. Outbound mail uses SMTP AUTH with the same token
7. Optional Sieve uses the same token model
8. TokenRefreshMiddleware refreshes token via user_oidc
```

## Assistant search (Context Chat)

With the [Context Chat](https://apps.nextcloud.com/apps/context_chat) app installed, the Nextcloud
Assistant can find and use a user's mails. It is off by default:

1. The admin allows it in **Nextcloud Settings > X2Mail > Assistant search** and may limit how
   old the included mails can be.
2. Each user switches it on in **Personal settings > X2Mail** and picks the age limit: 3 months,
   1 year, 2 years or all mails.

The index includes the following content.

- Subject, sender, recipients, date and the text of each mail. Every mail is visible only to its owner.
- Attachments in text formats (`txt`, `md`, `csv`, `tsv`, `log`, `html`) and office formats
  (`docx`, `xlsx`, `pptx`, `odt`, `ods`, `odp`) up to 10 MB each. PDF, images and the old
  binary office formats (`doc`, `xls`, `ppt`) are not read.
- Not indexed: encrypted mails and the folders for spam, trash and drafts.

X2Mail stores no mailbox credentials, so it indexes only while the user has X2Mail open in
Nextcloud: new mails are added and deleted or moved ones are removed within about a
quarter of an hour. Mails that arrive while nobody is signed in are picked up at the next visit, and the
first run of a large mailbox takes several minutes of open X2Mail. When a user switches the
feature off, their mails are removed from Context Chat.

The standalone webmail has no Context Chat.

## Troubleshooting

### Sign-in-again page appears instead of mailbox

- Run `occ x2mail:status` and check OIDC and domain.
- `occ config:app:get user_oidc store_login_token` must return `1`.
- The user must have logged in via SSO, not with a local Nextcloud password.
- The configured domain must match the mailbox domain (`user@example.com` needs `example.com`).
- After updating X2Mail, users sign in via SSO once so the validated email is recorded.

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

- Add the issuing CA to the Nextcloud trust store, or use a publicly trusted certificate.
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
