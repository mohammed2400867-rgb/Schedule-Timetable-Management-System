# Schedule Timetable Management System (SchedMS)

Full-stack MVC web application built with **PHP**, **XAMPP MySQL / MariaDB (PDO)**, and **HTML/CSS/JS views** featuring a dark glassmorphic UI.

## Key Features

- **Role-Based Access Control (Server-Enforced):** Separate portals and strict API/page guards for **Admin**, **Instructor**, and **Student** roles.
- **Faculty Isolation:** Students and Instructors are permanently locked to their assigned faculty on both the UI and server (any forged `facultyId` query parameter is ignored). Only Admins can filter across faculties.
- **Responsive Admin Layout:** Viewport-fitted flex/grid layout (`min-width: 0`, wrapping headers & filters, scrollable tables with a sticky `Actions` column and compact icon buttons).
- **Academic Semesters:** Admin manages semesters (`Fall 2026`, `Spring 2027`, etc.) with transactional single-active-semester enforcement.
- **Atomic Student ID Generation (`YYYY/NNNNN`):** Transactionally generated with row locking (`SELECT ... FOR UPDATE` on `student_id_counters`), unique index on `users.student_id`, resets to `00001` each year, displayed after sign-up and on profile, and accepted for login.
- **Schedule Plans & Locked Student Selection:** Admins create, edit, duplicate, publish, and delete conflict-checked weekly plans per faculty and semester. Students choose one published plan for their faculty (locked for the semester) and view it as both a weekly grid and a list with **Print** and **Download PDF** support.
- **Instructor Schedule Requests:** Instructors submit create/edit/delete requests for their own courses with live conflict previews. Admins compare current vs. proposed side by side; approval re-checks conflicts atomically, applies changes, notifies the instructor, and alerts affected students in plans.
- **Student Change Requests:** Students request a plan switch or single-course swap with a reason. Admins approve (with student overlap validation and per-student overrides) or decline (note required), automatically messaging the student.
- **Role-Scoped Threaded Messaging:** One unified `messages` table supporting conversation threads (`parent_id`), unread sidebar badges, subject/body length limits, spam rate limiting, and strict server-side recipient permissions:
  - **Admin** → any active Instructor or Student.
  - **Instructor** → Administrators and Students of their own faculty only.
  - **Student** → Instructors of their own faculty only (cannot message other students or message Admin directly; Admin is reached via Change Requests).
- **Database Password Triggers:** Direct SQL / phpMyAdmin inserts or updates to `users.password` are automatically encrypted via MySQL triggers and transparently upgraded to bcrypt on first login.

## Project Structure

```
├── config/
│   ├── constants.php                  # Roles, working days (Sun–Thu), hours, URL helpers
│   ├── db.php                         # XAMPP MySQL PDO connection & auto-migrations (v2–v10)
│   ├── schedms.sql                    # Complete fresh-install schema (v10)
│   └── migration_v*.sql               # Incremental SQL migrations (v2 through v10)
├── controllers/                       # Auth, Crud, Schedule, Semester, Plan, Requests, Message, User, Page
├── middleware/AuthMiddleware.php      # Session auth, role guards, JSON helpers
├── models/                            # PDO models (prepared statements + transactions)
├── public/
│   ├── css/style.css                  # Dark glassmorphic design system + sticky tables + print styles
│   └── js/                            # Frontend API & interactive page scripts
├── routes/web.php                     # API (/api/*) & server-rendered page router
├── views/                             # PHP views & shared partials
├── seed.php                           # Idempotent realistic demo data seeder
├── index.php                          # Front controller
└── .env.example                       # Environment template (copy to .env)
```

## Setup & Run in XAMPP

1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Copy `.env.example` to `.env` if needed (defaults match XAMPP MySQL: `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USER=root`, `DB_PASSWORD=`, `DB_NAME=schedms`). Never commit `.env` (it is listed in `.gitignore`).
3. **Database Setup & Migrations (Automatic or Manual):**
   - **Automatic (recommended):** Simply open the app in your browser or run `php seed.php`. `config/db.php` automatically creates `schedms` (on fresh installs) or applies any missing migrations in order (`v2` → `v10`).
   - **Manual via phpMyAdmin (`http://localhost/phpmyadmin`):**
     - *Fresh database:* Import `config/schedms.sql`.
     - *Upgrading an existing database:* Import the migration files in numeric order:
       1. `config/migration_v2.sql` (v1 → v2 schema)
       2. `config/migration_v3.sql` (approvals, `instructor_courses`, `audit_log`)
       3. `config/migration_v4.sql` (DB password auto-hashing triggers)
       4. `config/migration_v5_semesters.sql` (`semesters` table + `schedules.semester_id`)
       5. `config/migration_v6_student_ids.sql` (`student_id_counters` + `users.student_id`)
       6. `config/migration_v7_plans.sql` (`schedule_plans`, `schedule_plan_items`, `student_plan_choice`)
       7. `config/migration_v8_schedule_requests.sql` (`schedule_requests`)
       8. `config/migration_v9_student_requests.sql` (`student_requests`, `student_plan_overrides`)
       9. `config/migration_v10_messages_threads.sql` (`messages.parent_id` + rate-limit index)
4. **Load Demo Data (Optional):**
   ```powershell
   c:\xampp\php\php.exe seed.php
   ```
   `seed.php` is idempotent (safe to run more than once) and populates 8 faculties, 6+ courses per faculty, 2+ instructors per faculty, rooms/buildings, 2 conflict-free published plans per faculty (`Plan A - Morning` & `Plan B - Afternoon`), and demo accounts.
5. Open in your browser:
   `http://localhost/Schedule%20Timetable%20Management%20System/`

## Demo Accounts

> **Important Security Reminder:** Delete or deactivate all demo accounts below before using SchedMS in a real university / production environment.

| Role | Faculty | Username | Email | Password |
| :--- | :--- | :--- | :--- | :--- |
| Admin | All | `admin` | `admin@schedms.edu` | `admin123` |
| Instructor | Computer Science | `inst_cs` | `inst_cs@schedms.edu` (or `maria.garcia@schedms.edu`) | `instructor123` |
| Instructor | Engineering | `inst_eng` | `inst_eng@schedms.edu` (or `james.chen@schedms.edu`) | `instructor123` |
| Instructor | Dentistry | `inst_dent` | `inst_dent@schedms.edu` (or `ali.khalid@schedms.edu`) | `instructor123` |
| Instructor | Medicine | `inst_med` | `inst_med@schedms.edu` (or `omar.hassan@schedms.edu`) | `instructor123` |
| Instructor | Business | `inst_bus` | `inst_bus@schedms.edu` (or `sarah.mitchell@schedms.edu`) | `instructor123` |
| Instructor | Arts & Humanities | `inst_arts` | `laila.zaki@schedms.edu` | `instructor123` |
| Instructor | Law | `inst_law` | `inst_law@schedms.edu` (or `layla.nasser@schedms.edu`) | `instructor123` |
| Instructor | Architecture | `inst_arch` | `inst_arch@schedms.edu` (or `thomas.muller@schedms.edu`) | `instructor123` |
| Student | Computer Science | `stu_cs` | `stu_cs@schedms.edu` | `student123` |
| Student | Engineering | `stu_eng` | `stu_eng@schedms.edu` | `student123` |
| Student | Dentistry | `stu_dent` | `stu_dent@schedms.edu` | `student123` |
| Student | Medicine | `stu_med` | `stu_med@schedms.edu` | `student123` |
| Student | Business | `stu_bus` | `stu_bus@schedms.edu` | `student123` |
| Student | Arts & Humanities | `stu_arts` | `stu_arts@schedms.edu` | `student123` |
| Student | Law | `stu_law` | `stu_law@schedms.edu` | `student123` |
| Student | Architecture | `stu_arch` | `stu_arch@schedms.edu` | `student123` |

## End-to-End Verification Checklist

1. **Admin Layout & Overflow:** Open `/schedule-list`, `/users`, `/plans`, `/courses` at `1366×768`, `1920×1080`, and `768×1024` — verify zero horizontal page scroll, `Timetable View` / `Message Instructor` / `Add Schedule` buttons visible, filter row wraps cleanly, and the sticky `Actions` column stays visible.
2. **Faculty Lock (Students & Instructors):** Sign in as `stu_cs` and `inst_cs` — verify no "Filter by Faculty" / "All Faculties" dropdown appears on `/timetable`, `/schedule-list`, or `/messages`; test `/api/schedules?facultyId=2`, `/api/courses?facultyId=2`, and `/api/instructors?facultyId=2` and confirm only Computer Science records are returned.
3. **Semesters:** Sign in as `admin`, open `/semesters`, create `"Spring 2027"`, edit it, activate it (confirming `"Fall 2026"` becomes inactive automatically), then reactivate `"Fall 2026"`.
4. **Student ID Generation:** Register two new students (including concurrent sign-ups) — verify sequential unique IDs in `YYYY/NNNNN` format (e.g. `2026/00001`), shown on the sign-up confirmation and student profile, and verify login using the Student ID directly.
5. **Schedule Plans & Student Plan Lock:** Sign in as `stu_cs` — verify redirect to `/choose-plan` listing only published Computer Science plans with weekly grid previews. Confirm one plan, verify it locks (a second `POST /api/plans/choose` returns `409`), and verify `/student-home` shows both the weekly grid and list view.
6. **Print & PDF Export:** On `/student-home`, click **Print** (verify clean print layout without sidebar/buttons) and **Download PDF** (`/api/plans/my/pdf` downloads a valid `.pdf` with Student ID and lectures).
7. **Seed Data Integrity:** Confirm `seed.php` runs idempotently with zero instructor conflicts, zero room conflicts, zero plan time overlaps, and no Friday/Saturday lectures.
8. **Instructor Schedule Requests:** Sign in as `inst_cs`, open `/instructor-requests`, submit a request (verify course list is limited to taught courses and live conflict warnings appear). Sign in as `admin`, open `/requests`, compare Current vs. Proposed side by side; verify approving a conflicting slot returns `409` and blocks approval, approving a valid slot updates the schedule and notifies the instructor (and affected students), and rejecting requires a note.
9. **Student Change Requests:** Sign in as `stu_cs`, open `/student-requests`, submit a `change_plan` or `change_course` request with a reason. As `admin`, open `/admin-student-requests`; verify approving a conflicting course swap is blocked (`409`), approving a valid request updates the student's schedule/override and messages the student, and declining requires a note.
10. **Messaging Rules & Threads:**
    - As `stu_cs`, open `/messages`: recipient dropdown shows ONLY CS instructors. Attempt `POST /api/messages` directly to `stu_eng` or `admin` → server returns `403`. Send a message to `inst_cs`, then reply as `inst_cs` and verify threaded view + unread sidebar badge.
    - As `inst_cs`, verify recipient dropdown shows Admin + CS students only; attempt `POST /api/messages` to `stu_eng` → server returns `403`.
    - Verify subject/body length limits (`150` / `2000` chars) and spam rate limit (`429`).
