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
