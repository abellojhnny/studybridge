# STUDYBRIDGE
**Smart Academic Learning and Resource Management System**  
*Connect. Learn. Grow.*

STUDYBRIDGE is a centralized, database-driven Learning Management System (LMS) built with **PHP 8.2+ (Custom MVC)**, **MySQL / MariaDB (PDO)**, **Bootstrap 5**, **Bootstrap Icons**, **HTML5**, **CSS3**, and **Vanilla JavaScript** for local XAMPP deployment.

---

## Key Features by User Role

### 1. Visitor (Public Website)
- Landing page with live platform statistics, featured courses, and academic categories
- Course catalog with keyword search (courses and materials), category filters, and pagination
- Course details view and public lesson previews
- Faculty / Teacher directory and public announcements
- Login prompt modal when attempting to download protected learning materials

### 2. Student Portal
- Overview dashboard with course progress, pending assignments, and average grade metrics
- Browse and self-enroll in published courses (or drop courses)
- Interactive course workspace with lesson completion tracking (`progress_percent`)
- Authorized learning material downloads (`PDF`, `DOCX`, `PPTX`, `XLSX`, `TXT`, `ZIP`)
- Online assignment submissions (text response and/or file upload) with deadline validation
- Grades, instructor feedback, notifications, profile picture upload, and password management

### 3. Teacher Portal
- Course creation, editing, publishing, archiving, and deletion
- Lesson management with module categorization, sort ordering, and public preview toggles
- Secure learning material uploads stored outside the public web root
- Assignment creation with deadlines, max scores, and late-submission policies
- Student submission queue, file downloads, grading, and automatic student notifications
- Enrolled student progress monitoring, course announcements, and faculty profile settings

### 4. Administrator Portal
- Platform-wide analytics dashboard and CSV report export
- User management (create students/teachers/admins, edit accounts, activate/deactivate/suspend)
- Dedicated Student and Teacher management views
- Course moderation, category CRUD, uploaded file monitoring, assignment oversight, and enrollment management
- Platform announcements with optional in-app notification broadcasting
- System audit trail (`activity_logs`) and dynamic `system_settings` configuration

---

## Technology Stack & Architecture

- **Backend:** PHP 8.2+ (Custom MVC — no external PHP frameworks)
- **Database:** MySQL / MariaDB via PDO prepared statements
- **Frontend:** HTML5, CSS3 (`public/assets/css/style.css`), Vanilla JS (`public/assets/js/app.js`), Bootstrap 5.3, Bootstrap Icons
- **Security:** `password_hash()` / `password_verify()`, session regeneration, inactivity timeout, role-based access control, CSRF token verification, XSS output escaping (`e()`), `finfo` MIME validation, and protected file streaming outside `public/`
- **Future AI Readiness:** Placeholder configuration constants (`AI_ENABLED`, `AI_PROVIDER`, `AI_API_KEY`) in `config/config.php` kept decoupled so core functionality works 100% independently

---

## Installation Guide (XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Place the project folder inside `htdocs/studybridge/`.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), create a database named `studybridge_db` (`utf8mb4_unicode_ci`), and import `database/studybridge.sql`.
4. Verify database settings inside `config/config.php`:
   - `DB_HOST`: `127.0.0.1`
   - `DB_NAME`: `studybridge_db`
   - `DB_USER`: `root`
   - `DB_PASS`: `""`
5. *(Optional for Demo Data)* Open XAMPP Shell / Terminal and run:
   ```bash
   php C:\xampp\htdocs\studybridge\database\seed.php