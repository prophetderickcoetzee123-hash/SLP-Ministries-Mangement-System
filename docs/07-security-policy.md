# SLPM Security Policy
- All permissions enforced server-side (Auth::can + role whitelists + row-level Scope).
- CSRF tokens on every POST; sessions HttpOnly + SameSite=Lax.
- Parameterized PDO queries everywhere — no string-built SQL with user input.
- Output escaped via e() — no raw user content in HTML.
- Confidential modules (pastoral, finance, Sunday School) role-whitelisted.
- All sensitive actions audit-logged to audit_log.
- File uploads MIME-validated + size-limited.
- Passwords: policy-enforced hashing; MFA available per user.
- Backups: daily DB dump + file archive, 30-day retention.
