# New Student Admissions

A web application for new student registration, using SMK Raden Umar Said Kudus, a vocational high school, as the case study. It is built with PHP without a framework.

## Features

- Registration form for prospective students
- List of registered students
- Admin registration, login, and password change
- Editing and deleting applicant data through the admin pages

## Tech Stack

- PHP with MySQLi
- MySQL
- HTML and CSS

## Project Structure

| Path | Contents |
|---|---|
| `index.php` | Home page |
| `form-daftar.php` | Registration form |
| `list-siswa.php` | Applicant list |
| `admin/` | Login and data management |
| `config.php` | Database connection |
| `psb.sql` | Schema and sample data |

## Getting Started

Prerequisites: PHP and MySQL, for example through XAMPP.

1. Place the repository inside the `htdocs` folder.
2. Create a `psb` database, then import `psb.sql`.
3. Start Apache and MySQL.
4. Open `http://localhost/PPDB_PAS/` in a browser.
5. If admin registration fails, set the `id` column of the `users` table as an AUTO_INCREMENT primary key.

## Notes

- The edit and delete handlers in the `admin/` folder do not check login status yet.
- Some queries are built by string concatenation. Use prepared statements if this application is developed further.
