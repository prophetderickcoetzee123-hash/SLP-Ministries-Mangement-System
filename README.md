[README.md](https://github.com/user-attachments/files/35914874/README.md)
# Springs of Life Prophetic Ministries — Management Portal

Church management system for **Springs of Life Prophetic Ministries**, Otjiwarongo, Namibia.
*Where Life Gets Better.* Authority: Apostolic Overseer — Prophet Derick Coetzee.

**Live system overview (GitHub Pages):** https://YOUR-USERNAME.github.io/YOUR-REPO/docs/

## Tech stack

- PHP 8 (plain PHP, no Composer), MySQL/MariaDB
- Server-rendered views, Chart.js for dashboards
- XAMPP-compatible — also deployable to any PHP/MySQL hosting

## Feature highlights

- **Member & visitor CRM** — central member register, visitor follow-up, pastoral care
- **GEN12 Academy** — full student pipeline: public enrolment → Overseer/Admin approval → student login → sequential locked training (video + PDF + 20-question quiz) → progression tracking
- **Student tracking board** — login activity, verified video watch-time, quiz papers, 3-day inactivity alerts to leaders
- **Ministry lanes** — Leadership, Discipleship, Hospitality, Care, Administration, Outreach, Sunday School, Youth
- **Church operations** — attendance, calendar, communications, documents, finance giving, reports, automation rules
- **Security** — role-based permissions (Overseer / First Lady / Admin / GEN12 leaders / members), CSRF protection, audit log, forced password change for new students

## Documentation

Full user & admin manuals are in [`docs/`](docs/):

- `01-admin-manual.md` — system administration
- `02-user-manual.md` — general users
- `03-leadership-manual.md` — leadership functions
- `04-academy-admin.md` — academy curriculum & quizzes
- `05-group-leader.md` — GEN12 group leader guide
- `06-department-leader.md` — ministry lane leaders
- `07-security-policy.md` — security rules
- `08-backup-recovery.md` — backups & recovery
- `index.html` — visual system overview (GitHub Pages)

## Setup

1. Requires PHP 8.1+ and MySQL/MariaDB
2. Import `database/schema.sql` then `database/seed.sql`
3. Configure DB credentials in `config/config.php`
4. Point web root at the project folder (includes `.htaccess` front-controller routing)

> ⚠️ This repository contains church management code — keep it **private**.
