# Security and privacy review

Use a separate private installation with synthetic data. This source is not independently audited or certified.

## Controls
- HTTPS required; secure HttpOnly SameSite cookies, strict sessions, session revocation on password change, bounded lifetime and password confirmation for sensitive exports/account actions.
- Native PDO prepared statements; fixed allowlists for statuses and configuration. Escaped HTML and restrictive CSP. CSRF tokens and single-use 3-minute local GD challenges.
- Atomic database-backed temporary throttles per IP and username. Do not trust client-supplied proxy headers. Shared IPs may share cooldowns.
- AES-256-GCM random nonces and record-context authentication; separate HMAC key for lookups. Uploaded images decoded, dimension/byte-limited, re-encoded and encrypted inside the database (not public files). No arbitrary PDFs or executable uploads.
- Owner/reviewer role enforcement; no ordinary member login. All private images and exports require owner authorization. Routine exports omit restricted fields and all uploaded documents.
- Audit records actions and identifiers, not raw personal data or credentials. Application data is encrypted at rest; necessary operational settings, timestamps and status remain plaintext.
- Retention deletion removes active DB records and associated document blobs. Backups and storage engine remnants require separate policy and lifecycle procedures.

## Acceptance checklist
- [ ] Verify PHP lint and CI test results.
- [ ] Fresh install with synthetic data and private configuration; check installer lock and registration disabled.
- [ ] Verify HTTPS, static paths denied, no public config/private data, least-privilege database permissions.
- [ ] Verify configured registration path and direct POST rejection when disabled; validate schedules and required fields.
- [ ] Verify unique email, one-time CAPTCHA, login IP/account cooldown expiry, session invalidation, owner/reviewer distinctions.
- [ ] Verify encrypted field and file round trips and fail-closed decryption; validate invalid and oversized images using synthetic fixtures.
- [ ] Verify member editing, deletion, audit and filtered TXT/PDF reports, restricted-field confirmation and Bangla rendering.
- [ ] Verify retention dry run, deletion and encrypted backup restoration in an isolated environment.
- [ ] Review privacy notice, NID lawful purpose, consent, data minimization and retention with organization.
- [ ] Review dependencies and perform independent authorized security assessment before collecting sensitive data.

## Key handling
Keep both independent keys outside webroot and database. Securely back up keys separately. The current build has one ciphertext format, not online multi-key rotation. Plan downtime and tested re-encryption/reindex migration for key rotation. Never replace a key while live records still depend on it.
