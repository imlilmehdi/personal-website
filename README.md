# Personal Website — Mehdi Torkaman Pari

Sanitized source of the personal website and portfolio at [mahditorkamanpari.ir](https://mahditorkamanpari.ir).

Mehdi is a network engineer and infrastructure specialist in Tehran, working with MikroTik, Linux, VoIP/Asterisk, server administration and practical cybersecurity tooling.

## Overview

The site is a Persian RTL portfolio with editable content, a contact workflow, an admin panel and Telegram integration. This public copy contains placeholders instead of production credentials and does not include member, message or other private records.

## Features

- HTML, CSS and vanilla JavaScript front end with Persian RTL layout
- PHP back end with MySQL through PDO prepared statements
- Session-authenticated admin panel with CSRF protection and rate limiting
- Contact form with honeypot anti-spam, database storage and Telegram forwarding
- Telegram webhook/admin actions protected by a webhook secret and numeric admin ID
- “Astro” assistant endpoint with an upstream AI option and a local fallback response engine
- PWA manifest, sitemap, RSS feed and Open Graph metadata

## Architecture

```text
Browser
  |- index.html + css/ + js/
  |- api/content.php      editable site content
  |- api/contact.php      contact submission
  |- api/astro.php        assistant endpoint and fallback
  `- api/bat.php          Telegram webhook/admin actions

Admin browser -> admin/ -> PHP sessions + MySQL
PHP -> config/secrets.php (server only, never committed)
```

## Project structure

```text
admin/          Login, dashboard, content editing and contact management
api/            Contact, content, Telegram and assistant endpoints
config/         Database/security helpers and the secrets template
css/ js/        Front-end assets
images/         Icons and profile images
index.html      Landing page
content.json    Editable public site content
database.sql    Contacts-table schema only; no records
```

## Installation

Prerequisites: a PHP/MySQL web host with PDO MySQL enabled and HTTPS configured.

1. Upload the files to the web root or a subdirectory configured for the site.
2. Create a MySQL database and import `database.sql`.
3. Copy `config/secrets.example.php` to `config/secrets.php` on the server.
4. Fill in your own database credentials, admin password hash, Telegram bot token, numeric admin chat ID, webhook secret and optional AI settings.
5. Ensure `config/secrets.php` is not web-readable and is never committed.
6. Configure the Telegram webhook to use the same secret token expected by `api/bat.php`.
7. Test the contact form, admin login and Telegram forwarding in a staging copy before production use.

## Configuration

All production values belong in `config/secrets.php`. The committed [`config/secrets.example.php`](config/secrets.example.php) contains placeholders only. Generate the admin password hash with PHP `password_hash()`; do not store a plaintext admin password.

## Security considerations

- PDO prepared statements are used for database access.
- Admin actions require an authenticated session and CSRF token.
- Login and assistant endpoints have rate limiting.
- Contact submissions use a honeypot and server-side validation.
- Telegram admin actions check both the webhook secret and numeric admin ID.
- Keep PHP, MySQL and the web server patched; review file permissions, especially for `config/` and writable content/storage paths.
- Rotate any credential that was ever shared outside the server, even if it was not committed.

## Limitations

This is a personal shared-hosting-oriented site, not a general CMS. Deployment details such as virtual-host rules, PHP version, mail delivery and backup policy depend on the host and are not fully automated by this repository.

## License

Copyright © 2026 Mehdi Torkaman Pari. All rights reserved. See [`LICENSE`](LICENSE).
