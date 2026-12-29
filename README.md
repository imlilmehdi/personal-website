# Personal Website — Mehdi Torkaman Pari

Source code of my personal website and portfolio: [mahditorkamanpari.ir](https://mahditorkamanpari.ir)

Network & systems engineer based in Tehran, Iran — MikroTik, Linux, VoIP/Asterisk, IT infrastructure and cybersecurity.

## Stack

- HTML / CSS / vanilla JavaScript front-end (RTL, Persian)
- PHP back-end with MySQL (PDO, prepared statements)
- Admin panel with session auth, CSRF protection and rate limiting
- Contact form with honeypot anti-spam, stored in MySQL and forwarded to Telegram
- AI assistant endpoint ("Astro") with a local fallback engine
- PWA manifest, sitemap, RSS feed and Open Graph metadata

## Structure

```
admin/     Admin panel (login, dashboard, content editing)
api/       Contact, content, Telegram and AI endpoints
config/    Database, security helpers and secrets template
css/ js/   Front-end assets
images/    Icons and profile images
index.html Landing page
database.sql  Schema for the contacts table
```

## Setup

1. Upload the files to a PHP/MySQL host.
2. Create a MySQL database and import `database.sql`.
3. Copy `config/secrets.example.php` to `config/secrets.php` and fill in your own database credentials, admin password hash, Telegram bot token and AI API key.
4. `config/secrets.php` is git-ignored and must never be committed.

## Security notes

- All secrets live only in `config/secrets.php` on the server; this repository contains placeholders only.
- PDO prepared statements, CSRF tokens, secure session cookies and per-IP rate limiting are built in.
