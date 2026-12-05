# SLPM Backup & Recovery Manual
## Backup
- `php scripts/backup.php` — dumps DB (mysqldump) + zips app files to /backups.
- Retention: 30 daily DB dumps, 14 file archives.
- Schedule: daily via Windows Task Scheduler or cron.
## Restore
1. Stop the app (maintenance page).
2. Import latest .sql: `mysql -u root slp_ministries < backups/slpm_db_YYYYMMDD_HHMMSS.sql`
3. Extract files zip over app root.
4. Verify /health.php returns ok; test login.
## Test quarterly
- Restore to a staging DB, verify member counts + login.
