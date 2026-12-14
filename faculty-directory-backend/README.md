# Online Faculty Staff Directory

This folder contains the Faculty Directory application files that are layered onto a fresh Laravel installation. It is **not** a standalone Laravel project: the setup script creates the Laravel framework project, then copies these application files into it.

## Windows setup (XAMPP)

Requirements:
- PHP available from `C:\xampp\php\php.exe` and `C:\xampp\php` added to PATH.
- Composer installed and available in a new terminal.
- XAMPP MySQL running.
- PHP extensions required by Laravel, including `openssl`, `pdo_mysql`, `mbstring`, `fileinfo`, and `zip` (or a working Composer archive extractor).

Steps:
1. Create a MySQL database named `faculty_directory` in phpMyAdmin.
2. Open PowerShell in this folder.
3. Run `powershell -ExecutionPolicy Bypass -File .\setup.ps1`.
4. When setup finishes, enter the created project folder: `cd .\faculty-directory`.
5. Run `php artisan serve` and open `http://127.0.0.1:8000`.

If the MySQL root account has a password, edit `DB_PASSWORD` in the generated project's `.env` before running migrations.

Demo admin: `admin` / `admin123`. Change these credentials before using the application beyond a local demo.

## Linux / macOS setup

Run `./setup.sh` (requires Bash, Composer, rsync, PHP, and MySQL). Create the `faculty_directory` database before continuing.

## Architecture

| Layer | Class | File |
|---|---|---|
| View | Home, Search Results, Faculty Profile, Universities, Login, Admin Dashboard | `public/*.html` |
| Controller | SearchController | `app/Http/Controllers/SearchController.php` |
| Controller | FacultyController | `app/Http/Controllers/FacultyController.php` |
| Controller | ReferenceDataController | `app/Http/Controllers/ReferenceDataController.php` |
| Controller | AuthController | `app/Http/Controllers/AuthController.php` |
| Model | University, Department, Faculty, Course, Admin | `app/Models/` |

## Requirements implemented

- Public faculty search, filtering, pagination, profile view, and university/department/course browsing.
- Admin login/logout and session-protected CRUD.
- Unique faculty email and per-university course code.
- BR5 application validation plus MySQL database triggers preventing cross-university faculty/course assignments and invalid moves.
- BR6 deletion restrictions for universities/departments with dependent records.
- Password hashing and 30-minute session lifetime.
- JPG/PNG faculty photos up to 1 MB.

## Verification status

All PHP files in this bundle passed `php -l` syntax checks during review. The feature tests are included, but this bundle has not yet been installed into Laravel or run against the user's local MySQL server. Run `php artisan test` after setup to execute them.

The automated feature tests use Laravel's test database configuration. For SQLite testing, the BR5 MySQL triggers are skipped; the application-level BR5 validation remains active.
