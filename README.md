# Schedule Timetable Management System (SchedMS)

Full-stack MVC web application built with **PHP**, **XAMPP MySQL (PDO)**, and **HTML/CSS/JS views**.

## Project Structure

```
├── config/
│   ├── constants.php         # Roles, programs, designations, days, URL/HTML helpers
│   ├── db.php                # XAMPP MySQL PDO connection & auto-schema setup
│   └── schedms.sql           # MySQL schema (importable in phpMyAdmin)
├── controllers/
│   ├── AuthController.php    # Login, register, logout, profile & password updates
│   ├── CrudController.php    # Shared CRUD for subjects, faculty, courses, rooms, buildings, times
│   ├── PageController.php    # Server-rendered PHP views controller
│   └── ScheduleController.php # Schedule CRUD, stats, and time-overlap conflict detection
├── middleware/
│   └── AuthMiddleware.php    # PHP session auth, role guards, JSON helpers
├── models/
│   ├── BaseModel.php         # Shared PDO CRUD base class
│   ├── Building.php
│   ├── Course.php
│   ├── Faculty.php
│   ├── Room.php
│   ├── Schedule.php
│   ├── Subject.php
│   ├── TimeSlot.php
│   └── User.php
├── public/
│   ├── css/style.css         # Dark glassmorphic UI theme
│   └── js/                   # Frontend API & page interaction scripts
├── routes/
│   └── web.php               # Router for /api/* and page routes
├── views/
│   ├── partials/             # Shared head, sidebar, manage-layout, scripts
│   └── *.php                 # All application pages
├── .htaccess                 # Apache front-controller rewrite to index.php
├── .env
├── .env.example
├── index.php                 # Application entrypoint / front controller
└── seed.php                  # Default data & Admin account seeder
```

## Setup & Run in XAMPP

1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Check `.env` (defaults match XAMPP MySQL: `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USER=root`, `DB_PASSWORD=`, `DB_NAME=schedms`).
3. Optional: import `config/schedms.sql` in **phpMyAdmin** (`http://localhost/phpmyadmin`), or simply open the app — `index.php` automatically creates the `schedms` database, tables, and default seed data on first request.
4. Open in your browser:
   `http://localhost/Schedule%20Timetable%20Management%20System/`
5. Default seeded Admin login:
   - Username or Email: `admin` or `admin@schedms.edu`
   - Password: `admin123`

## Demo Seed Data (`seed.php`)

Run `php seed.php` (safe to run multiple times — idempotent) to populate realistic sample data for **Fall 2026**: 8 faculties (including Computer Science, Engineering, Dentistry, Medicine), 6+ courses per faculty, 2+ instructors per faculty, buildings & rooms, and 2 conflict-free published plans per faculty (`Plan A - Morning` and `Plan B - Afternoon`, Sunday–Thursday only).

> **Important:** Delete or disable all demo accounts before deploying SchedMS for real university use.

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
