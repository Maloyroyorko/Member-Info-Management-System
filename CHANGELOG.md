# Changelog

## v1.1.0 — 2026-12-26

### Added
- Comprehensive user and administrator guide with cPanel/no-SSH setup, backup, privacy, reporting and troubleshooting procedures.
- Synthetic image-normalization regression tests.

### Changed
- Maximum source JPG/PNG upload: 3 MiB → **10 MiB**.
- Maximum dimensions: 3,500 px/6.5 MP → **6,000 px per side / 16 MP total**.
- Combined processed image allowance: 12 MiB → **25 MiB** for new files in a submission.
- Preserved server-side JPEG re-encoding and a **5 MiB maximum per processed image**.
- Updated public form upload messages, error feedback and the application footer version.
- Improved project README with architecture, deployment, security considerations and operations documentation.

### Compatibility and deployment
- No database schema migration from the completed v1.0.0 schema.
- Requires compatible PHP upload/POST/memory limits and database packet size; upload limits in the interface do not bypass server restrictions.
- PDF export still requires Composer mPDF under `vendor/`; not bundled with the source.

### Verification
- Automated CI runs PHP lint, core security tests, image-policy tests and database integration checks. Real hosting, mPDF rendering and independent security review require separate validation.

## v1.0.0 — 2026-12-25

- Completed a private-configuration, encrypted registration and document storage design with versioned forms.
- Added owner/reviewer accounts, CAPTCHA, CSRF, session control, throttling and an administrator dashboard.
- Added editable branding and registration schedule, member review, audit logging and retention support.
- Added selected-field TXT export and optional mPDF PDF export, including password confirmation for restricted data.

## Known limitations

- No automated migration from the early pre-v1.0.0 prototype, online encryption-key rotation, MFA or full-table fuzzy text search.
- PDF requires an external dependency installation; Bengali text needs host-specific font/rendering validation.
- Generic `file` fields currently accept images only; radio choices render as a select.
- Shared-IP throttling can affect multiple legitimate users.
- Encryption at rest does not replace production security review, disaster recovery testing, backups, data minimization or proper NID consent and retention.
