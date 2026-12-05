# Springs of Life Prophetic Ministries — Church Management Portal

PHP 8 + MySQL/MariaDB (XAMPP). Plain PHP, no Composer dependencies.
Cloud-ready, NAD currency, Otjiwarongo Namibia. Authority: Apostolic Overseer — Prophet Derick Coetzee.

## Structure

- `index.php` — front controller; module routes auto-generated from `config/navigation.php`
- `config/config.php` — app/DB settings (name, tagline, currency=NAD, location)
- `config/navigation.php` — THE 23-module nav map: `[label, icon, path, permission]` (single source of truth for sidebar + routes)
- `config/permissions.php` — role → permission map (server-side enforcement)
- `config/roles.php` — role → display label
- `app/Core/` — Router, Database (PDO), View, Auth (session + `Auth::can/require`)
- `app/Services/Audit.php` — `Audit::log($action, $module, $description)` → `audit_log` table; already wired into login/logout
- `app/Controllers/` — Auth, Dashboard, Module (scaffold placeholder)
- `app/Views/` — layouts, partials (sidebar/topbar/icons), page views
- `app/Helpers/helpers.php` — `url()`, `e()`, `icon()`, `flash()`
- `assets/css/design-system.css` + `app.css` — navy/blue/gold design system, 3D cards
- `assets/js/app.js` + `dashboard.js` — UI behaviour + Chart.js
- `database/schema.sql` + `seed.sql`

## Run

- XAMPP: folder in `htdocs`, import `database/schema.sql` then `seed.sql`
- Dev server: `C:\xampp\php\php.exe -S 127.0.0.1:8090 -t "<project>"`

## Credentials (seed — all passwords `password123`)

- `overseer@slpmsystem.na` — Apostolic Overseer (full access)
- `leadership@slpmsystem.na` — Main Leadership (Academy management)
- `training@slpmsystem.na` — Discipleship Training Lane (training visibility)
- `finance@slpmsystem.na` — Finance Team
- `pastoral@slpmsystem.na` — Pastoral Care Team
- Members use `@slpmacademy.na` emails

## Conventions

- Views: `(new View())->render('dir/file', $data, 'layout')`; escape with `e()`
- Icons: add SVG to `app/Views/partials/icons.php`, use `icon('name')`
- New module: add row to `config/navigation.php` (auto-creates route + sidebar item + permission), permission in `config/permissions.php`, views in `app/Views/<module>/`
- Sensitive actions: call `Audit::log()` — never rely on hidden UI for security
- Charts: Chart.js 4 CDN; data via `window.__CHARTS__` from controller; real DB data only
- Palette: navy `#10245C`, royal `#173B89`, blue `#2866C9`, gold `#D5B33F`, bg `#F3F5FA`
- Central Member ID = `members.member_no`; learner profiles in `learner_profiles` link to it
