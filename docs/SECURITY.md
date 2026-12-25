# Security review checklist

Before production deployment:
- [ ] HTTPS enabled; secure/HttpOnly/SameSite session cookies verified.
- [ ] config.php and private storage are outside the document root.
- [ ] Installer lock exists and install.php is removed or denied.
- [ ] APP_KEY is random 32-byte material; encrypted backup is stored separately.
- [ ] Registration is closed until form, privacy notice and retention rules are approved.
- [ ] Test CSRF rejection, login throttling, session rotation and logout.
- [ ] Test direct POST while registration is disabled.
- [ ] Test SQL injection, stored/reflected XSS and IDOR.
- [ ] Test encryption tampering rejection and key-loss recovery.
- [ ] Ensure sensitive values never appear in logs or standard exports.
- [ ] Restore database backup in a clean environment.

## v1.0.0 limitations
Single administrator role; no MFA; no granular RBAC; no encrypted document upload/download workflow; no PDF export; no form-builder UI yet; CAPTCHA is a numeric session challenge; current member list is capped at 500 and exports at 5,000 records. This release is a functional starting baseline, not a security certification. Conduct independent review and authorized penetration testing before handling real identity documents.
