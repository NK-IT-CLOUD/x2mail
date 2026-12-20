# Security Policy

## Supported versions

Security fixes are released for the latest version only. Older versions do not receive
fixes: upgrade to the [latest release](https://github.com/NK-IT-CLOUD/x2mail/releases/latest).

Published advisories are listed under
[Security advisories](https://github.com/NK-IT-CLOUD/x2mail/security/advisories).

## Reporting a vulnerability

Please report security vulnerabilities privately by email:

**security@nk-it.cloud**

Do not open a public issue for security vulnerabilities.

We aim to respond within 48 hours. For critical issues we aim to release a fix within 7 days.

## Security measures

### Nextcloud app and standalone webmail

- X2Mail signs in to IMAP, SMTP and ManageSieve only with OAuth 2.0 access tokens
  (OAUTHBEARER or XOAUTH2). It stores no mail passwords and has no password fallback
- An access token is sent to a mail server only over implicit TLS or STARTTLS. Only a mail
  server on the same host (loopback) is exempt
- Every webmail action except signing out requires the request token, whatever the HTTP
  method. A link or an image URL cannot trigger an action that changes data
- Message HTML is sanitized before display. Remote images load only after the user allows
  them, for one message or in the settings. Links work only for http, https, mailto and tel
  addresses
- The external image proxy serves only signed-in users and only raster images. It refuses
  private, loopback, link-local and reserved IPv4 addresses, also when they are embedded in
  IPv6, and IPv6 loopback, local and multicast addresses
- Attachments open in the browser only as images, PDF, audio, video or plain text;
  everything else is downloaded
- S/MIME certificates are trusted only after the user imports or trusts them explicitly
- DKIM, SPF and DMARC results are read only from `Authentication-Results` headers of the
  receiving mail server: those with the configured mail server ID, or without this setting
  those with the ID of the topmost header. Results that a sender added under another ID are
  ignored, and `X-DKIM-Authentication-Results` is never used. Every receiving mail server
  must remove incoming headers that claim one of these IDs (RFC 8601, section 5). Without
  the setting it must also add its own header to every message
- The mail engine encrypts its session cookie and stored PGP private keys with
  XChaCha20-Poly1305 only
- The mail domain and the mail hosts accept host name characters only

### Nextcloud app

- The setup wizard and the administration settings require a Nextcloud administrator. The
  connectivity check and the login test are limited to 10 requests per user per minute
- The mail account is the email claim validated at single sign-on, or an address that an
  administrator sets for the user. The editable Nextcloud profile email never selects it
- X2Mail gets the access token from `user_oidc` for the signed-in session. With a token
  exchange audience configured, a failed exchange stops the mail login instead of falling
  back to the sign-in token

### Standalone webmail

- Sign-in uses the OpenID Connect authorization code flow with PKCE (S256), state and
  nonce. The signature, issuer, audience and expiry of the ID token are checked, and the
  access token must belong to the signed-in user
- The access, refresh and ID tokens are kept in the server-side session. The session
  cookie carries the `__Host-` prefix with `Secure`, `HttpOnly` and `SameSite=Lax`, and
  the session ID changes at sign-in
- The client secret is read from a separate file, never from `webmail.toml`
- IMAP uses implicit TLS, SMTP and ManageSieve use STARTTLS, always with certificate and
  host name verification
- Only the front controller and static assets are reachable. The administration panel and
  the setup paths of the mail engine are blocked
- Signing out ends the single sign-on session only when the request comes from the
  webmail's own pages or the address bar; a link from another site or from a mail cannot
  end it
- The container image runs as an unprivileged user and sends HSTS,
  `X-Content-Type-Options`, `X-Frame-Options: DENY` and `Referrer-Policy: no-referrer` on
  every response. The example deployment drops all capabilities and uses a read-only root
  filesystem
- Configuration and identity provider errors are answered with a fixed message; the
  details go to the container log
