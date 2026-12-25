# Member Info Management System

**v1.0.0** · Developed by **Maloy Roy Orko — Web Security Insights**

Self-hosted PHP 8.1+ / MySQL member registration and administration portal, initially branded for EWU Innovators and rebrandable for other organizations.

## Features
- Admin-only sign-in; no member accounts.
- Registration disabled by default and checked server-side.
- Configurable organization identity, registration slug and open/close switch.
- Dynamic fields, sensitive-value encryption, private document storage.
- Member review, status management, TXT export, audit trail.
- CSRF protection, secure sessions, password hashing, login/submission throttling.
- Monochrome responsive interface.

## Install
1. Create a MySQL database/user.
2. Copy `config/config.example.php` to `config/config.php`.
3. Generate a 32-byte key: `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`
4. Configure credentials, key and an absolute private-storage directory outside the web root.
5. Run `install.php` once, create the first admin, then ensure the installer is inaccessible.
6. Sign in at `/admin/login.php`; registration remains closed until deliberately enabled.

Requires PHP 8.1+, PDO MySQL, OpenSSL, Fileinfo, HTTPS and MySQL/MariaDB. See `docs/SECURITY.md`.

**Important:** Back up the encryption key separately. Loss of the key makes encrypted data unrecoverable. Collect identity documents only with a documented purpose, privacy notice and retention policy. This is a v1 baseline, not a security certification.

MIT License. Copyright (c) 2026 Maloy Roy Orko.
