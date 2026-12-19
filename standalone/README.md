# X2Mail standalone webmail

X2Mail without Nextcloud: OIDC sign-in at your identity provider, one mail host for all users and optional CardDAV contacts. The mail server, or a proxy in front of it, selects the mailbox from the access token.

## Layout

- `public/index.php` — front controller (only PHP entry point)
- `bin/provision` — engine setup, run at container start and after every update
- `integration/` — built-in standalone features loaded directly by StandaloneBridge
- `src/` — config, rules, OIDC, session, engine glue

## Web server

For container deployments, see `OPERATIONS.md` — it covers the image's roles, the reverse proxy in front of it, config/secret/data mounts and the full configuration reference.

The web root is **not** the repository. Three locations are exposed, nothing else:

- `/x2mail/v/current/static/` is aliased read-only to `app/x2mail/v/current/static/` — static assets only, no PHP execution.
- `/x2mail/v/current/themes/` is aliased read-only to `app/x2mail/v/current/themes/` — theme files only, no PHP execution.
- Every other request is passed to `public/index.php` via FastCGI with `SCRIPT_NAME=/index.php`.

`app/index.php`, the engine tree, `app/data/`, `standalone/src`, config and secrets are not web-reachable at all; `App`/`Router` additionally block admin and setup paths for anything that does reach `public/index.php`.

### Without containers

Example nginx server block (adjust the root and socket paths). The security headers that the container image sends are in `container/nginx.conf`.

```nginx
server {
    listen 443 ssl;
    root /opt/x2mail;

    location = /healthz {
        try_files /nonexistent @php;
    }

    location ^~ /x2mail/v/current/static/ {
        alias /opt/x2mail/app/x2mail/v/current/static/;
        location ~ \.php$ { return 404; }
    }

    location ^~ /x2mail/v/current/themes/ {
        alias /opt/x2mail/app/x2mail/v/current/themes/;
        location ~ \.php$ { return 404; }
    }

    location / {
        try_files /nonexistent @php;
    }

    location @php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /opt/x2mail/standalone/public/index.php;
        fastcgi_param SCRIPT_NAME /index.php;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
}
```

If sign-in cannot reach the identity provider, the webmail shows a retry page; a session that is already signed in continues until its access token expires. After three sign-in redirects in a row it shows the same page instead of redirecting again.

## Development

Run the checks and the provisioning from `standalone/`. They do not start a web server.

    composer install
    vendor/bin/phpunit
    vendor/bin/phpstan analyse -c phpstan.neon
    X2W_CONFIG=/path/to/webmail.toml bin/provision

Configuration reference: `webmail.example.toml`.
