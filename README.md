# QuizLah — BCI2323 Web Application Project

QuizLah is a role-based PHP and MySQL web learning platform aligned with **SDG 4 (Quality Education)**, designed to support structured self-assessment, quiz management, study materials, and learning target tracking.

## Tech Stack
- **Frontend:** HTML5, CSS3 (`assets/css/style.css`), Bootstrap 5, JavaScript (`assets/js/validation.js`)
- **Backend:** PHP (Session-based Authentication & RBAC)
- **Database:** MySQL / MariaDB
- **External API:** Open Trivia DB (Category Integration)

## Core Modules
- **Authentication & RBAC:** Student registration (`student` role by default), login, logout, and server-side role guards (`student` vs. `admin`).

- **Quiz Management (CRUD) & Filtering:** Create, read, update, and delete quizzes with subject/difficulty filtering and optional Open Trivia DB category mapping.

- **Study Materials, Questions & Learning Targets:** Integrated learning modules sharing a unified relational schema and interface theme.

## Local Setup (XAMPP)
1. Clone this repository into `C:\xampp\htdocs\QuizLah`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `quizlah` (or your configured DB name), and import `database/quizlah.sql` (or run `create_table.php`).
4. Open `http://localhost/QuizLah/login.php` in your browser.

> **Deployment Note:** Final live hosting deployment will be completed after all team modules are merged into `main`.