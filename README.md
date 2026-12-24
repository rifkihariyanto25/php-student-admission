# New Student Admissions

A web application for new student registration, using SMK Raden Umar Said Kudus, a vocational high school, as the case study. It is built with PHP without a framework.

## Features

- Public registration form for prospective students, with server-side validation
- Public applicant list (name and previous school only)
- Admin login, password change, and creation of additional admins
- Search, add, edit, and delete applicant data through the admin pages

## Security

- Prepared statements for all queries that take user input
- Output escaping and CSRF tokens on every form
- Admin pages require login. Open registration is available only until the first admin exists.

## Tech Stack

- PHP 8.2+ with MySQLi
- MySQL or MariaDB
- HTML and CSS

## Project Structure

| Path | Contents |
|---|---|
| `index.php` | Home page |
| `form-daftar.php` | Registration form |
| `list-siswa.php` | Public applicant list |
| `admin/` | Login and data management |
| `includes/` | Shared layout, form, and helpers |
| `config.php` | Database connection |
| `psb.sql` | Schema and sample data |

## Getting Started

Prerequisites: PHP 8.2+ and MySQL, for example through XAMPP.

1. Place the repository inside the `htdocs` folder.
2. Create a `psb` database, then import `psb.sql`.
3. Start Apache and MySQL.
4. Open `http://localhost/php-student-admission/` in a browser.
5. Open the login page and create the first admin immediately.

If you already have a database from an earlier version, import `upgrade-users.sql` once.

The connection defaults to `root` without a password. Override it with the `DB_HOST`, `DB_USER`, `DB_PASS`, and `DB_NAME` environment variables.
