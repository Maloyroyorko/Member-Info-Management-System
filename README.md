# Member Info Management System (MIMS)

**v1.1.0** · Self-hosted member information and event registration · PHP 8.2+ / MySQL

Developed by **[Maloy Roy Orko](https://www.linkedin.com/in/maloyroyorko/)** for **EWU Innovators**.

[Live portal](https://members.ewuinnovators.com/) · [Usage manual](docs/USER-MANUAL.md) · [Screenshot gallery](docs/SCREENSHOTS.md) · [Security](docs/SECURITY.md) · [Changelog](CHANGELOG.md)

MIMS is a self-hosted platform for collecting, reviewing and managing organization membership and event-registration information. It uses server-rendered PHP, MySQL, a versioned form builder, private encrypted document storage and an administrator dashboard. It is designed for organizations that want control of their registration workflow without making member profiles public.

## Features

| Area | Functionality |
| --- | --- |
| Public portal | Branded landing page, configurable registration URL, CAPTCHA, consent notice, submission acknowledgement |
| Form builder | Sections, order, help text, validation types, required/optional fields, choices, enable/remove controls, historical form versions |
| Member directory | Search, status filtering, private profiles, protected image viewing, member updates and deletion |
| Administrator accounts | Owner and reviewer roles, credential changes, administrator creation and access control |
| Branding | Organization name, title, tagline, logo, footer credit, theme colors and font |
| Security | HTTPS, secure sessions, CSRF, Argon2id passwords, throttling, AES-256-GCM encryption and audit events |
| Reporting | Selectable text columns, TXT exports, optional mPDF-backed PDF reports, password confirmation for restricted text |
| Operations | Registration schedules, maintenance mode, retention policy and CLI/cron retention cleanup |

Images remain **private** in encrypted database storage, and report exports do not include image bytes. Sensitive fields are excluded from routine exports unless the owner explicitly opts in and confirms their password.

## What's new in v1.1.0

- Increased the per-image upload limit from 3 MiB to **10 MiB** (JPG/JPEG/PNG).
- Updated the dimension limits to **6,000 pixels per side and 16 megapixels in total**.
- Retained a **5 MiB maximum after server-side JPEG re-encoding**, with a **25 MiB combined newly processed image limit per submission**.
- Improved image errors and field-specific upload messages.
- Corrected the public upload help text and separator rendering; updated the displayed version.
- Expanded the cPanel deployment, administrator and member-registration documentation.
- Added synthetic tests for image normalization and upload-policy boundaries.

These are **application limits**, not permission to upload every 6,000 × 6,000 image: the 16 MP cap also applies. A 10 MiB input may still fail if the normalized image exceeds 5 MiB, PHP memory limits or the database packet limit.

## Screenshots

Real deployment screenshots supplied by the developer. Personal information, administrator identifiers, password indicators, CAPTCHA values and private audit identifiers have been masked; browser chrome has been removed where present. Some screens retain the original v1.0.0 footer because they document the upgrade's live deployment rather than a newly captured v1.1.0 session.

| Public portal | Administration |
| :---: | :---: |
| <a href="docs/screenshots/landing.webp"><img src="docs/screenshots/landing.webp" alt="Branded landing page" width="100%"></a> | <a href="docs/screenshots/admin-overview.webp"><img src="docs/screenshots/admin-overview.webp" alt="Dashboard overview" width="100%"></a> |
| Landing page | Dashboard overview |
| <a href="docs/screenshots/registration-personal.webp"><img src="docs/screenshots/registration-personal.webp" alt="Personal information" width="100%"></a> | <a href="docs/screenshots/member-directory.webp"><img src="docs/screenshots/member-directory.webp" alt="Private member directory" width="100%"></a> |
| Registration | Member directory |
| <a href="docs/screenshots/registration-university-event.webp"><img src="docs/screenshots/registration-university-event.webp" alt="University and event details" width="100%"></a> | <a href="docs/screenshots/form-builder.webp"><img src="docs/screenshots/form-builder.webp" alt="Form builder" width="100%"></a> |
| University and event fields | Versioned form builder |

[View the complete 20-image walkthrough](docs/SCREENSHOTS.md) for registration, account management, branding, export, security and audit screens.

## Architecture

```text
Browser (HTTPS)
  ├── Public landing page / registration form
  └── Administrator panel
          │
          ▼
PHP 8.2+ / Apache
  ├── App bootstrap and private configuration outside web root
  ├── Session, CSRF, CAPTCHA, roles and throttling
  ├── Versioned fields and validated submissions
  ├── Image decoding → clean JPEG → AES-256-GCM
  └── TXT and optional mPDF reports
          │
          ▼
MySQL / MariaDB
  ├── Registrations and encrypted payloads
  ├── Encrypted private files
  ├── Form versions and settings
  ├── Administrator accounts and rate limits
  └── Audit history
```

## Requirements

- PHP **8.2+**, MySQL 8 / compatible MariaDB, Apache with mod_rewrite, HTTPS.
- PHP extensions: PDO MySQL, OpenSSL, GD, Fileinfo, mbstring; password hashing with Argon2id.
- For the new image sizes, configure `upload_max_filesize >= 10M`, `post_max_size` with adequate headroom, and `memory_limit >= 256M` as a starting point; some image combinations need more. Hosting database `max_allowed_packet` may also need adjustment.
- PDF is optional and requires `mpdf/mpdf` from Composer. Source-only downloads do **not** contain `vendor/`.

## Installation (cPanel, no SSH)

1. Create a dedicated MySQL database and user, grant the user permission on that database and import [database/schema.sql](database/schema.sql) with phpMyAdmin.
2. Extract the source into the subdomain's document root. Keep `.htaccess`. Avoid exposing `app/`, `config/`, `database/`, `vendor/` or diagnostic files.
3. Copy [config/config.example.php](config/config.example.php) into an **account-private folder outside the web root** as `config.php`; never upload real keys or passwords to GitHub. Set the HTTPS base URL, DB credentials, independent 32-byte base64 encryption/index keys and a separate random setup token.
4. Point `MIMS_CONFIG` at that absolute private config file. The included `.htaccess` can use `SetEnv MIMS_CONFIG /home/ACCOUNT/mims-private/config.php` if supported by your host.
5. Check PHP settings: `upload_max_filesize`, `post_max_size`, `memory_limit`, GD/Fileinfo/PDO/mbstring/OpenSSL, and the effective PHP version.
6. Visit `/install.php` using HTTPS and the setup token, create a strong owner account and **remove the installer** after setup.
7. Log in under `/ewuinn-administrator/`. Configure the privacy notice, form fields, restricted data and retention **before enabling public registration**.
8. Test with synthetic records, image viewing, throttling, exports and restoration. Disable public registration while validating upgrades.

**Existing deployments:** Back up the source, database and independently secured private config first. v1.1.0 changes do not require schema migrations when upgrading from the completed v1.0.0 schema; do not re-import the schema over an existing deployment. Replace only changed source files and review locally customized files.

See the detailed [usage and operations manual](docs/USER-MANUAL.md) for the complete no-CLI workflow.

## Typical usage

1. Owner logs in and edits the **Form builder**; publishing produces a new version while older registrations retain their original field definitions.
2. In **Settings**, owner chooses registration schedule, branding, privacy notice and whether NID fields may be shown. NID fields should remain disabled unless there is a documented necessity and applicable permission.
3. A member opens the `/join` page (or configured slug), fills the fields, uploads images and completes CAPTCHA/consent.
4. Authorized staff review **Members**; owners access protected images and exports.
5. An owner exports selected fields via **Exports**, excluding restricted fields unless explicitly approved, and reviews the **Audit** log and **Security** controls.

## Repository layout

```text
app/                    Application bootstrap, security, forms, rendering and exports
assets/                 Stylesheet
config/                 Safe configuration template
database/               Fresh-install schema
docs/                   User manual and security documentation
ewuinn-administrator/   Admin entrypoint
tests/                  Synthetic test scripts
bin/                    Retention operation
register.php            Public form handler
index.php               Public landing page
VERSION                 Source version
```

## Testing

```sh
find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
php tests/security.php
php tests/upload_policy.php
# tests/database.php requires an isolated test DB with schema and test credentials
```

GitHub Actions runs PHP syntax, security and database checks. Production acceptance, PDF rendering, restoration and an independent assessment remain separate responsibilities.

## Privacy and limitations

A registration-success screen is not proof that all infrastructure controls or retention procedures are production-ready. Encrypting data at rest does not replace HTTPS, backups, access controls or organizational privacy obligations. Collect the **minimum** student ID or government identity data needed, document purpose/access/retention, and handle exports as sensitive decrypted copies. Never commit screenshots containing real member details, private configuration files, DB dumps or secrets.

Read [docs/SECURITY.md](docs/SECURITY.md) for controls and open verification items.

**License:** [MIT](LICENSE). **Credit:** Maloy Roy Orko — EWU Innovators.
