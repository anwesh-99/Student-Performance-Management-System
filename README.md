# Student Performance Management System (Standalone PHP + MySQL)

A self-contained academic administration project. It does **not** require WordPress.

## Requirements
- Windows 10/11
- XAMPP (Apache + MySQL/MariaDB)
- PHP 7.4+ (PHP 8.x recommended)
- A modern browser

## Installation (XAMPP)
1. Install XAMPP and open the XAMPP Control Panel.
2. Start **Apache** and **MySQL**.
3. Extract this project folder into `C:\xampp\htdocs\`.
4. The final path should be `C:\xampp\htdocs\Student-Performance-Standalone\`.
5. Open `config/config.php`. Default XAMPP settings are already entered:
   - DB host: `localhost`
   - DB name: `student_performance_db`
   - DB user: `root`
   - DB password: blank (local XAMPP default only)
6. In your browser open `http://localhost/Student-Performance-Standalone/install.php`.
7. After setup completes, open `http://localhost/Student-Performance-Standalone/login.php`.
8. Sign in with:
   - Username: `admin`
   - Password: `admin123`
9. **Immediately change the default admin password** before using it beyond a local demo. This starter build does not yet include a password-change screen; for a demo keep it local and do not expose it to the internet. You can update it in phpMyAdmin using a PHP `password_hash()` generated hash or ask to add password management.
10. Delete or rename `install.php` after successful setup.

## Features
- Admin login with hashed password verification and session ID regeneration
- Dashboard overview
- Add and list students; delete student records
- Add and list subjects with maximum marks
- Record assessment marks with server-side maximum-mark validation
- Record daily attendance (Present / Absent / Late); re-saving the same student/date updates the status
- Performance report with percentages and grade bands
- Print-friendly report view
- MySQL relational tables and foreign-key relationships

## Database tables
- `users`
- `students`
- `subjects`
- `marks`
- `attendance`

The installer creates the database and tables automatically. Student/subject deletion cascades to related records through foreign keys.

## Grade bands
A+ >= 90, A >= 80, B >= 70, C >= 60, D >= 50, otherwise Needs improvement.

## Demo workflow
1. Add a student: `STU-001`, `Asha Roy`, `asha@example.test`, `Class 10`.
2. Add subjects: `MATH` / Mathematics / 100; `ENG` / English / 100.
3. Record exam marks for Asha.
4. Add attendance for Asha.
5. Open Reports and print the performance summary.

Use fictional data only.

## Important scope and security notes
This is an educational portfolio project, not a production-ready school information system. It has basic session login, password hashing, prepared SQL statements, output escaping, CSRF tokens and server-side validation. Before production use, add password change/reset, role-based access, rate limiting, audit logs, backups, privacy controls, stronger deployment configuration, pagination, editing workflows, and a formal security review. Do not use real student/minor data in a public demo repository.
