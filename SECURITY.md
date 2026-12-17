# SuluSU Voice — Security Review

## Session Security

- [x] Session cookies are `HttpOnly` and `SameSite=Lax`.
- [x] `Secure` flag enabled automatically when HTTPS is detected.
- [x] `session.use_strict_mode = 1` (prevents session fixation with unknown IDs).
- [x] `session_regenerate_id(true)` on every successful login.
- [x] Idle timeout of 2 hours; expired sessions show a friendly notice.
- [x] Session fingerprint (UA + Accept-Language) detects obvious hijack attempts.

## Authentication

- [x] Passwords hashed with `password_hash()` (bcrypt).
- [x] All password comparisons use `password_verify()`.
- [x] Login rate limiting: 5 failures / email / 15 min; 15 failures / IP / 15 min.
- [x] Admin and user accounts are stored in separate tables (`admins`, `users`).
- [x] Deactivated accounts are blocked at login.
- [x] Login responds with a generic “Invalid email or password” to avoid user enumeration.

## Authorization

- [x] Every protected page calls `require_user_login()` or `require_admin_login()`.
- [x] Admin-only routes further gate on `$role === 'super_admin'` where required.
- [x] Ownership checks on user complaint/feedback/inquiry views (`WHERE user_id = ?`).
- [x] Attachment download endpoints enforce ownership (user side).

## SQL

- [x] All queries use PDO prepared statements with bound parameters.
- [x] `PDO::ATTR_EMULATE_PREPARES = false`.
- [x] Sort/filter columns are whitelisted (never trusted from request).

## XSS

- [x] Every echoed value is passed through `e()` (`htmlspecialchars`).
- [x] User content in messages uses `white-space: pre-wrap` with escaped output.
- [x] CSRF token present on every state-changing form.
- [x] `Content-Security-Policy` restricts script/style sources.

## CSRF

- [x] `csrf_token()` / `csrf_field()` / `verify_csrf()` used on every POST.
- [x] `SameSite=Lax` on session cookie as a secondary defense.

## File Uploads

- [x] Extensions whitelisted (jpg, jpeg, png, pdf for complaints; jpg, jpeg, png for avatars).
- [x] MIME type verified server-side with `finfo`.
- [x] File size limits enforced (5 MB complaints, 2 MB avatars).
- [x] Uploaded files renamed with timestamp + random hash.
- [x] `uploads/.htaccess` disables PHP execution and denies script extensions.
- [x] Uploads live OUTSIDE `/config` and `/includes`.

## Headers

- [x] `X-Frame-Options: SAMEORIGIN`
- [x] `X-Content-Type-Options: nosniff`
- [x] `Referrer-Policy: strict-origin-when-cross-origin`
- [x] `Permissions-Policy: geolocation=(), microphone=(), camera=()`
- [x] `Content-Security-Policy` with restrictive defaults

## Access to Sensitive Paths

- [x] `/config/.htaccess` denies all.
- [x] `/includes/.htaccess` denies all.
- [x] Root `.htaccess` blocks `.sql`, `.md`, `.log`, `.bak`, `.ini`, dotfiles.
- [x] `Options -Indexes` everywhere.

## Logging

- [x] `activity_logs` records: login/logout, submissions, status changes, admin actions, settings updates.
- [x] `login_attempts` records every login attempt (email + IP).

## Recommendations (future)

- [ ] Move `APP_URL` and DB credentials into a `.env` outside the repo.
- [ ] Enable HTTPS in production (XAMPP dev uses HTTP).
- [ ] Add reCAPTCHA or hCaptcha to the registration form.
- [ ] Add a 2FA option for admin accounts.
- [ ] Schedule nightly database backups.
- [ ] Replace `'unsafe-inline'` in CSP with nonces if feasible.