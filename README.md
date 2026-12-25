# Member Info Management System (MIMS)

**Version 1.0.0 development build** — Developed by [Maloy Roy Orko](https://www.linkedin.com/in/maloyroyorko/).

Self-hosted member and event registration portal with an editable EWU Innovators monochrome theme, admin-only accounts and encrypted personal records.

## Features
- Registration is closed on installation; owner controls URL, schedule, maintenance and field definitions.
- Versioned form builder, mandatory unique email, English/Bangla names, university details, social links, photos and optional government-event NID fields (disabled by default).
- All member values and image bytes encrypted with AES-256-GCM, bound to record/field context. Separate keyed HMAC for email uniqueness and lookup.
- Owner and reviewer roles, password changes, account creation/deletion, local GD CAPTCHA, database-backed attempt limits and temporary IP/account cooldowns, CSRF and session expiry.
- Member cards, status review, search and profile editing, authenticated owner-only image retrieval, deletion and audit trail.
- Selected-field TXT and white PDF reports; restricted text requires password confirmation; no image exports.
- Editable organization, logo, content, theme and credit. CLI retention cleanup with explicit apply.

## Fresh installation (Apache/cPanel)

1. PHP 8.2+ with PDO MySQL, OpenSSL, GD, Fileinfo, mbstring and Argon2id; MySQL 8/MariaDB, HTTPS. Set PHP upload_max_filesize >= 3M, post_max_size >= 16M and memory_limit >= 128M. Use a private account, not shared credentials.
2. Create database and user in cPanel and import database/schema.sql via phpMyAdmin. Database server max_allowed_packet should be >= 16MB. Restrict the app user to SELECT/INSERT/UPDATE/DELETE on this database after schema import.
3. Extract this source to your domain's document root. Keep .htaccess. Verify Apache rewrite and deny rules are enabled. Do not use PHP built-in server for production.
4. Copy config/config.example.php to **outside the web root**: e.g. /home/ACCOUNT/mims-private/config.php. Set an absolute MIMS_CONFIG environment variable to this path if the default (parent of document root/mims-private/config.php) does not match. Restrict directory to 0700 and file to 0600. Set DB credentials, HTTPS base URL, two independent 32-byte base64 keys and a random setup token of at least 32 characters. Generate with a trusted offline PHP CLI or password manager. Never use example values.
5. Install PDF dependencies using Composer: composer install --no-dev --prefer-dist. For shared hosting without SSH, install on a trusted matching PHP machine, then upload vendor/ with the application. This source ZIP does not bundle vendor/. For Bengali reports, install NotoSansBengali-Regular.ttf (OFL licensed) in a private font directory and set pdf_font_dir. Verify actual Bengali shaping on your host.
6. Visit /install.php via HTTPS with the setup token. Set username (default suggestion ewuinn) and a **new** password (14+ characters). The installer locks itself via the database. Remove install.php after setup.
7. Login at /ewuinn-administrator/. Review privacy notice, retention, field choices and branding before opening registration.
8. Verify all URLs, access controls, encrypted backup/restoration and print/export output with synthetic data. See docs/SECURITY.md.

## Upgrading from the earlier incomplete baseline
The new schema is intentionally incompatible with the earlier prototype. Do not import over an existing database. Back up the old instance; install into a NEW database, and manually migrate only reviewed records through a controlled process. No automated migration is provided. Never copy the old ciphertext into this schema.

## Operations
- Retention dry run: MIMS_CONFIG=/absolute/private/config.php php bin/retention.php
- Approved deletion: same command with --apply. Schedule using cPanel cron after reviewing retention policy.
- Encrypted backups must include database and independently protected configuration keys; losing key material makes records unrecoverable.
- Local tests: php tests/security.php. DB test needs a fresh synthetic mims database with schema imported and CI-only credentials specified in tests/database.php.

## Release status
This is a source development build, not a verified production deployment. See CHANGELOG.md and docs/SECURITY.md for limitations and test status. No claim of vulnerability-free operation. Do not collect live NID information until independent security, privacy and deployment reviews and recovery tests pass.

MIT license.
