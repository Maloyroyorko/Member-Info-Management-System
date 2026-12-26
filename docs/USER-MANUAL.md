# MIMS v1.1.0 — User and Administrator Manual

[Visual walkthrough](SCREENSHOTS.md) · 20 annotated deployment screenshots (private information masked).

**Project:** Member Info Management System (MIMS)  
**Maintainer:** Maloy Roy Orko — EWU Innovators  
**Reference portal:** https://members.ewuinnovators.com/  
**Version:** 1.1.0

This guide describes the public registration flow, administrative screens, safe handling of private documents and cPanel maintenance. Exact field requirements are set by the organization and may change as new form versions are published.

## 1. Public member registration

Open the organization's portal and select **Open registration**. The default path is `/join`, but administrators can change the slug. The form may be closed or unavailable during maintenance or outside its schedule.

Fill in the required fields in the **Personal**, **University**, **Event**, **Social profiles**, or other sections shown. A red/visible asterisk marks required fields. Help text under an input describes what is expected; it is **not a prefilled response**. Validate email, phone and URL formats before submitting. The administrator may add, reorder, remove or disable fields.

For image fields, choose a **JPG/JPEG/PNG** file. Application-side limits in v1.1.0:

| Setting | Limit |
| --- | --- |
| Each uploaded source image | 10 MiB |
| Maximum image width | 6,000 pixels |
| Maximum image height | 6,000 pixels |
| Maximum pixel count | 16,000,000 |
| Clean JPEG stored after processing | 5 MiB per image |
| Total new processed image bytes in a submission | 25 MiB |

Both dimension requirements apply together. Non-image files, HEIC, WebP and PDF uploads are not supported by the current `image`/`file` processing pipeline. Images are decoded, re-encoded as JPEG and stored encrypted; metadata or original image encoding should not be relied on. Excessively large images may also hit hosting memory or MySQL packet limits.

Read the organization's privacy notice, provide acknowledgement, solve the CAPTCHA displayed on the page and select **Submit registration** once. **Registration submitted successfully** means the application acknowledged that request. It does not automatically mean staff approved the record or that a membership was activated. Repeated submissions using an existing email may be rejected.

**NID fields:** The organization should keep these disabled for ordinary membership applications. If shown for a documented official event, ask about necessity, access, retention and deletion procedures before sharing government documents. Never upload actual identity documents when conducting test submissions.

## 2. Administrator sign-in

Open `/ewuinn-administrator/`. Enter the assigned username and password, solve the local security verification image and select **Sign in**. Incorrect attempts are rate-limited. If the account is locked by cooldown, allow the configured cooldown to end or contact the organization owner; do not keep retrying.

Sign out when finished. Avoid saving administrator passwords on shared browsers. Administrators do not need access to cPanel for daily membership administration.

## 3. Dashboard (Overview)

**Total members** counts stored registrations; **Pending review** shows records awaiting action; **Registration** shows whether the public form is currently open. The page also links to account credentials. The data-protection text describes product controls but does not substitute for an independent security audit.

## 4. Members

The **Member directory** displays member cards with a name, organization/university, limited summary, status and a link to **Open profile**. Use the email/ID search and status filter to narrow records. The existing name/text search may apply only to the current 100-record page; do not mistake the visible page for a full database-wide search.

Open a profile to view the stored information allowed by your role, adjust the review status where permitted, edit details when authorized, or inspect uploaded images. Uploaded image URLs require authenticated authorization; never share them publicly. Verify changes by reopening the record. Treat deletion as permanent and check backups/retention implications before deleting.

## 5. Form builder

Open **Form builder**. Each field contains:

| Setting | Meaning |
| --- | --- |
| Internal key | Stable machine-readable ID, such as `full_name`, `student_id` or `nid_front` |
| Label | User-visible question |
| Section | Group heading such as Personal, University or Event |
| Help text | Short supporting instruction under the input |
| Order | Display position |
| Type | Text, textarea, email, telephone, date, number, URL, selection, checkbox, image or file |
| Options | One value per line for a select/radio choice |
| Enabled | Include field in the published form |
| Required | Require a value when visible |
| Exclude from routine export | Treat field as restricted for routine report selection |
| Remove in next version | Drop field from the next published definition |

Use **Add field** to define extra questions and **Publish form** to save a new version. Existing records preserve their historical field definitions. Retain the enabled, required `email` field, which is used for uniqueness. Choose stable keys; avoid reusing an old key for a different meaning. Current generic file fields use the same image-only processing as image fields.

Recommended help text is contextual rather than repeating the standard file upload policy: e.g., “Upload a clear and readable university ID card photograph” or “Upload a recent photograph with your face visible.”

## 6. Branding & registration settings

Under **Settings**, configure organization name, site title, tagline, registration-closed message, privacy notice, retention days, developer credit, registration URL slug, opening/closing schedule, logo, colors and font. Choose **Enable public registration** only when the notice, fields and administrator permissions are ready. **Maintenance** closes submissions.

**Allow NID fields only for a documented government-event purpose** is a separate activation control. In addition, fields need to be enabled in the Form builder. A selected required NID field may become compulsory when activation is on; carefully review the public form after each settings change.

The configured retention period is a policy input; actual deletion requires running/validating the retention job and handling backups separately.

## 7. Report exports

Under **Exports**, select TXT (UTF-8) or PDF, member status, optional date range, event and member ID filters, and the columns to include. Reports include decrypted selected **text fields**, not images. Restricted field exports require explicitly selecting the restricted values and confirming the current administrator password. Export permissions are owner-only in the current design.

The export is limited to 500 selected records; narrow filters for larger datasets. Treat downloaded TXT/PDF files as sensitive, retain them only as needed and delete temporary copies.

**PDF prerequisite:** `vendor/autoload.php` and the Composer `mpdf/mpdf` package must exist on the server. If PDF says “PDF dependency not installed,” use the cPanel instructions in section 10. Optional Bengali font support needs a private Noto Sans Bengali font installation and rendering verification.

## 8. Security controls

Under **Security**, owners can set the number of login attempts per IP, cooldown duration, registration submissions per 15 minutes, and idle session expiry. The page shows active hashed rate-limit buckets and offers clearing specific buckets. Clear only when you can justify an operational need; it reduces active throttling. A shared network may place multiple users behind one public IP.

Use **Accounts** to change your username/password and, as an owner, create or manage additional administrators. Select the least privileged role needed (reviewer versus owner). Do not share one administrator account among multiple people.

**Audit** shows dated actor IDs, actions, targets and results. Example events include record viewing, file viewing and deletion; use them for accountability, not as a complete external access log.

## 9. Recommended organizational workflow

1. Publish a minimal form containing only necessary member data.
2. Review privacy notice, restricted-field selections and retention policy.
3. Test with fictional details and non-sensitive generated images.
4. Enable public registration.
5. Review newly submitted members, confirm information through authorized processes and update status.
6. Export only approved fields, then clean up exported files.
7. Review audit activity and retention regularly.

## 10. cPanel installation without SSH

1. Point the intended subdomain to your hosting account and confirm the domain's document root. If using Cloudflare, edit DNS where the authoritative zone is hosted.
2. Under cPanel MySQL Databases, create an independent database and user, **assign that user to the database**, and import `database/schema.sql` through phpMyAdmin.
3. Upload/extract the source ZIP with cPanel File Manager. Preserve `.htaccess`; don't put the secret config inside the public document root.
4. Create an account-private config file, e.g. `/home/ACCOUNT/mims-private/config.php`, from `config/config.example.php`. Set unique secrets, database connection, HTTPS base URL and timezone. Restrict file access appropriately (commonly directory 0700 and file 0600).
5. Ensure `MIMS_CONFIG` resolves to the real private file through supported host configuration. Set PHP 8.2+, GD, Fileinfo, PDO MySQL, OpenSSL and mbstring.
6. In cPanel MultiPHP INI Editor, configure source upload size **at least 10M**, POST size with headroom for multiple uploads (e.g. 80M) and memory appropriately for GD decoding (256M is a starting point, not a guarantee). Check host's MySQL packet limits if large encrypted uploads fail.
7. Visit `/install.php`, supply the private setup token and create the first owner. Remove `install.php` after completion.
8. Sign in, set branding and privacy notice, configure and publish the form, and perform synthetic end-to-end tests.
9. Disable production registration during upgrades, back up first and never replace the encryption keys without a tested migration.

### Composer / PDF on shared hosting

The repository does **not** commit `vendor/`. If hosting has no Composer or terminal, use a trusted computer with compatible PHP and Composer to install the dependencies from `composer.json`, then upload only the resulting `vendor/` directory via cPanel File Manager or a verified ZIP and extract it beside `composer.json`. Confirm `vendor/autoload.php` and `vendor/mpdf/mpdf/` exist. Keep `vendor/` blocked from direct HTTP access. Do not download unverified “vendor ZIP” bundles from strangers.

## 11. Troubleshooting

| Symptom | Check |
| --- | --- |
| HTTP 500 after replacing a PHP file | View cPanel PHP error log; ensure `<?php` is the first bytes in UTF-8 **without BOM**, followed by `declare(strict_types=1);` before other statements; run PHP lint where possible |
| Database access denied, SQLSTATE 1044 | Match database name/user and confirm that cPanel grants that user privileges to the correct database |
| Form still says 3 MB | Deploy the updated `app/ui.php`; reload or clear cache. Backend upload limits are separately enforced in `app/forms.php` |
| Upload invalid / too large | Confirm JPG/PNG, 10 MiB source, 6,000 px per side, 16 MP total, 5 MiB processed cap, 25 MiB combined cap and PHP hosting limits |
| PDF dependency not installed | Install `mpdf/mpdf` and its dependencies in `vendor/`; verify private PDF cache directory is writable |
| CAPTCHA fails | Refresh the page to get a new challenge; ensure session cookies work over HTTPS |
| Registration closed | Check enabled toggle, maintenance, opens/closes schedule and timezone |
| Admin cooldown | Review Security buckets and configured cooldown; avoid unneeded retries |
| Data unreadable after changing keys | Restore the original private keys from a secure backup; do not rotate encryption keys in place without migrating data |

## 12. Backups and security

Make separate, access-controlled backups of the database and private encryption/index keys; test a restoration in an isolated environment. Never place secrets or real member screenshots into a public repository. Session/API passwords, image exports and local backups must be handled as confidential. Before collecting government ID data, complete a documented privacy and security assessment, define allowed administrator access and establish retention/deletion procedures.

**Further reading:** [README](../README.md) · [Security review](SECURITY.md) · [Changelog](../CHANGELOG.md).
