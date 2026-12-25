# Changelog

## v1.0.0 development build
- Extended original prototype with a private configuration boundary, encrypted member and image storage, versioned forms, setup token and database installation lock.
- Added administrator dashboard, owner/reviewer roles, account management and local GD CAPTCHA, atomic database throttling, session expiry and CSRF.
- Added configurable public registration and monochrome branding, member card/profile screens, status edits, protected image retrieval, record deletion, audit and retention.
- Added TXT export and mPDF-backed PDF export with password confirmation for restricted fields.
- Added synthetic security/database tests and CI configuration.

## Known gaps
PHP lint, integration tests, dependency installation, PDF rendering, actual shared-hosting deployment, backup restoration and independent security review need verified runtime evidence. No automatic legacy DB migration, MFA, key rotation UI, automated backup system, custom conditional field expressions, or full-table fuzzy search. Generic file fields accept JPG/PNG only, and radio fields render as a select. The IP cooldown uses fixed windows rather than adaptive progressive backoff; no IP allowlist. Reviewers may see routine member details but only owners may export, edit personal data or access documents. Existing prototype data is not migrated.
