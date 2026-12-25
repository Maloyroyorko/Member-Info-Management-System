# Changelog

## v1.0.0 — Initial functional baseline
- Admin-only authentication with password hashing and session ID rotation.
- First-run installer and private installation lock.
- Registration closed by default; server-side open/closed enforcement.
- Configurable organization name, registration slug and privacy notice.
- Dynamic form fields: add, enable/disable, relabel, required and sensitive flags.
- AES-256-GCM encryption for fields marked sensitive.
- Registration review and status workflow.
- TXT export excludes fields marked sensitive.
- CSRF tokens, session cookie hardening, login/submission throttling and audit events.
- Responsive monochrome UI and deployment/security documentation.

### Known limitations
- No PDF generator yet; use browser print only for manual copies.
- No identity-document upload/download support in this baseline.
- No granular roles, MFA, admin account management or formal key-rotation UI.
- CAPTCHA is a simple session-bound numeric challenge and is not a complete bot defense.
- Member listing is capped at 500; TXT export at 5,000.
- Independent PHP linting, automated integration tests and penetration testing remain required before production use.
