# SLPM System Administrator Manual
## Deployment
1. Upload files to hosting (exclude `backups/`, `tests/`).
2. Set env vars per `.env.production.example`; point APP_URL to https://domain.
3. Ensure `assets/uploads/` is writable (0755) and outside web root if possible.
4. Configure HTTPS (AutoSSL/cPanel or Let's Encrypt).
5. Point DB to production credentials — never reuse local root.
## Daily ops
- Health check: GET /health.php (uptime monitors).
- Backups: run `php scripts/backup.php` daily via Task Scheduler/cron.
- Automation: run `php scripts/cron.php` daily.
## Maintenance
- Updates: pull code, run `php -l` on changed files, test on staging first.
- DB maintenance: weekly `OPTIMIZE TABLE` on large tables (attendance_records, comm_messages).
- Account recovery: use /forgot-password; admin can reset via DB.
