# New Student Admissions

A web application for new student registration, using SMK Raden Umar Said Kudus, a vocational high school, as the case study. It is built with PHP without a framework.

![Home page of the admission site](docs/beranda.png)

## Features

- Registration form with NISN, birth data, guardian, previous school, report score, and chosen major
- Registration number, printable proof, and document upload (diploma, family card, birth certificate, photo)
- Status check by registration number and birth date
- Admin dashboard, search and filters, document review, correction requests, CSV export
- Per-major teacher accounts that schedule entrance tests and propose accept or reject
- Superadmin approval within quotas, and one announcement lock that publishes all results at once
- Re-registration tracking
- Settings for the registration period, majors, quotas, and the public applicant list
- Superadmin: accounts and roles, statistics, activity log, database backup, and applicant deletion
- Registration switch: one button on the admin summary page closes or reopens registration; the applicant form stays visible but locked, with a notice

## Flow

1. The applicant registers and uploads documents.
2. The committee checks them: complete, or needs correction with a note.
3. The teacher of the chosen major calls the applicant for a test, then proposes accepted or not accepted.
4. The superadmin reviews the proposals and may return one to the teacher.
5. The superadmin sets the announcement date and time, which approves all proposals at once, or publishes immediately. Every applicant sees their result at the same moment, with no cron job needed. Both actions refuse while anyone with complete documents has not been assessed.
6. Accepted applicants come to re-register and the committee marks them.

Create one account per major on the accounts page, with the role "Guru jurusan".

## Security

- Prepared statements, output escaping, and CSRF tokens
- Login and status check are blocked for 15 minutes after five failures
- Uploads are limited to 2 MB JPG, PNG, or PDF, checked by content, stored under random names, and served only to the owner, the committee, or the teacher of that major
- The `.htaccess` files block `uploads/`, `includes/`, `tests/`, and SQL files. They require Apache; on another server, block these paths in its configuration.

## Tech Stack

- PHP 8.2+ with MySQLi and fileinfo
- MariaDB (as shipped with XAMPP)
- Bootstrap 5.3 and the Plus Jakarta Sans font, bundled in `assets/` (no internet needed)
- HTML, CSS, and a little JavaScript

## Project Structure

| Path | Contents |
|---|---|
| `index.php` | Home page |
| `form-daftar.php` | Registration form |
| `list-siswa.php` | Public applicant list |
| `admin/` | Login and data management |
| `includes/` | Shared layout, form, and helpers |
| `assets/` | Bootstrap, font, and their licenses |
| `uploads/` | Uploaded documents (not committed) |
| `config.php` | Database connection |
| `psb.sql` | Schema and sample data |
| `upgrade.sql` | Upgrade for an existing database |
| `tests/logika.php` | Rule tests (`php tests/logika.php`) |

## Getting Started

Prerequisites: PHP 8.2+ and MariaDB, for example through XAMPP.

1. Place the repository inside the `htdocs` folder.
2. Create a `psb` database, then import `psb.sql`.
3. Start Apache and MySQL.
4. Open `http://localhost/php-student-admission/` in a browser.
5. Open the login page and create the first account (superadmin) immediately.

If you already have a database from an earlier version, back it up and import `upgrade.sql`. Very old databases whose `users` table has no primary key also need `upgrade-users.sql` first.

The seeded majors and quotas are examples. Check them in the admin settings before opening registration.

The connection defaults to `root` without a password. Override it with the `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` environment variables.

## License

Copyright (c) 2021 Rifki Aditya Hariyanto. All rights reserved. See [LICENSE](LICENSE).
