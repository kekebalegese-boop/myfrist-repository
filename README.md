# WKU Lost & Found Management System

A PHP and MySQL web application for reporting lost and found items, searching approved listings, submitting ownership claims with evidence, and managing reviews through an admin dashboard.

## Features
- User registration (`register.php`), login (`login.php`), and logout (`logout.php`)
- User dashboard (`dashboard.php`) and admin dashboard (`admin_dashboard.php`)
- Search approved items (`search.php`)
- Submit ownership claims and optional evidence (`claim.php`)
- Database connection check (`db_test.php`)

## Local Setup (XAMPP)
1. Copy the project into `htdocs` (for example, `C:\xampp\htdocs\wku_lost_and_found`).
2. Start **Apache** and **MySQL** in XAMPP.
3. Open `http://localhost/phpmyadmin` and create a database named `wku_lost_and_found` (`utf8mb4_general_ci`).
4. Import your SQL schema and create the required tables (`users`, `items`, `claims`, `claim_evidence`).
5. Copy `config/db.example.php` to `config/db.php` and update the database credentials.
6. Open `http://localhost:8080/wku_lost_and_found/index.php` (or your Apache port).

## Security Note
Do not commit real database passwords or secret keys in `config/db.php`.
