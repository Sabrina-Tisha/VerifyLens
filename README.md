# VerifyLens

An evidence-based, human-moderated fact-checking web platform built with a LAMP-style stack (PHP 8.2, MySQL, Bootstrap 5). Users can submit viral claims and track review statuses, while reviewers/admins can attach supporting, opposing, or contextual evidence, assign verdicts, and publish fact-checks to a searchable, category-filtered public feed.

## Current Progress
- Operational local XAMPP environment with `verifylens_db` (`users`, `categories`, `claims`, `evidence`, `verifications`, `activity_logs`).
- Role-based authentication (`user`, `reviewer`, `admin`) with registration, login, logout, and session-aware navigation.
- Claim submission (`submit_claim.php`) and personal status tracking (`my_claims.php`).
- Reviewer/Admin moderation panel (`admin/auth.php`, `admin/index.php`, `admin/review.php`) for adding evidence and publishing verdicts (`Verified`, `False`, `Misleading`, `Unverified`).
- Public landing feed (`index.php`) with category filtering and search, plus detailed verification view (`claim.php`).

## Tech Stack
- Backend: PHP 8.2 (PDO), MySQL
- Frontend: HTML5, CSS3, JavaScript, Bootstrap 5
- Local Server: XAMPP (Apache & MySQL)

## Project Structure
```text
verifylens/
├── admin/
│   ├── auth.php
│   ├── index.php
│   └── review.php
├── assets/
│   └── css/
│       └── style.css
├── config/
│   └── db.php
├── includes/
│   ├── header.php
│   └── footer.php
├── claim.php
├── index.php
├── login.php
├── logout.php
├── my_claims.php
├── register.php
├── submit_claim.php
└── README.md
```

## Local Setup (XAMPP)
1. Clone or copy the project into `C:\xampp\htdocs\verifylens`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`, create database `verifylens_db`, and import the schema/SQL dump.
4. Verify database credentials in `config/db.php`.
5. Open `http://localhost/verifylens/index.php`.

## Testing Workflow
1. Register a user account via `register.php` and log in.
2. Submit a claim on `submit_claim.php` and verify its `pending` status on `my_claims.php`.
3. To test moderation, update the user's `role` to `admin` in `verifylens_db.users` via phpMyAdmin, log out and log back in, then open `http://localhost/verifylens/admin/`.
4. Attach evidence and publish a verdict in `admin/review.php`, then confirm the card appears on `index.php` and `claim.php`.

## Pending / Next Improvements
- Add CSRF protection to forms and enforce strict `http://`/`https://` URL validation.
- Surface recent `activity_logs` inside the admin panel.
- Export and commit a clean SQL schema/seed file (excluding local secrets).
