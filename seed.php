<?php
/**
 * Seeds default academic data and default Admin account into XAMPP MySQL if tables are empty.
 */

function seedIfEmpty(): void
{
    if (Subject::count() === 0) {
        Subject::insertMany([
            ['code' => 'Math 101', 'description' => 'Mathematics Fundamentals'],
            ['code' => 'CS 201',   'description' => 'Data Structures'],
            ['code' => 'ENG 101',  'description' => 'English Communication'],
            ['code' => 'PHYS 101', 'description' => 'Physics I'],
            ['code' => 'CS 301',   'description' => 'Algorithms'],
            ['code' => 'BIO 101',  'description' => 'Biology Fundamentals'],
            ['code' => 'CHEM 101', 'description' => 'General Chemistry'],
            ['code' => 'HIST 101', 'description' => 'World History'],
        ]);
    }

    if (Faculty::count() === 0) {
        Faculty::insertMany([
            ['name' => 'Dr. Sarah Mitchell',  'designation' => 'Professor',           'department' => 'Business',         'email' => 'sarah.mitchell@schedms.edu', 'icon' => '💼'],
            ['name' => 'Prof. James Chen',    'designation' => 'Associate Professor', 'department' => 'Engineering',      'email' => 'james.chen@schedms.edu',     'icon' => '🔬'],
            ['name' => 'Dr. Maria Garcia',    'designation' => 'Lecturer',            'department' => 'Computer Science', 'email' => 'maria.garcia@schedms.edu',   'icon' => '📐'],
            ['name' => 'Dr. Omar Hassan',     'designation' => 'Senior Lecturer',     'department' => 'Medicine',         'email' => 'omar.hassan@schedms.edu',    'icon' => '⚕️'],
            ['name' => 'Prof. Emily Roberts', 'designation' => 'Assistant Professor', 'department' => 'Computer Science', 'email' => 'emily.roberts@schedms.edu',  'icon' => '💻'],
            ['name' => 'Dr. Ali Khalid',      'designation' => 'Clinical Instructor', 'department' => 'Dentistry',        'email' => 'ali.khalid@schedms.edu',     'icon' => '🦷'],
            ['name' => 'Prof. Layla Nasser',  'designation' => 'Lecturer',            'department' => 'Law',              'email' => 'layla.nasser@schedms.edu',   'icon' => '⚖️'],
            ['name' => 'Dr. Thomas Müller',   'designation' => 'Professor',           'department' => 'Architecture',     'email' => 'thomas.muller@schedms.edu',  'icon' => '🏛️'],
        ]);
    }

    if (Course::count() === 0) {
        $defaultCourses = [];
        foreach (array_slice(array_keys(PROGRAMS), 0, 4) as $name) {
            $defaultCourses[] = [
                'code' => strtoupper(substr($name, 0, 4)),
                'name' => $name,
            ];
        }
        Course::insertMany($defaultCourses);
    }

    if (Room::count() === 0) {
        $rooms = ['Room 101', 'Room 102', 'Room 201', 'Room 202', 'Lab A', 'Lab B', 'Lecture Hall 1', 'Seminar Room'];
        Room::insertMany(array_map(fn($n) => ['number' => $n], $rooms));
    }

    if (Building::count() === 0) {
        $buildings = ['Main Building', 'Science Hall', 'Engineering Block', 'Health Sciences', 'Library'];
        Building::insertMany(array_map(fn($n) => ['name' => $n], $buildings));
    }

    if (TimeSlot::count() === 0) {
        $slots = [
            ['07:30', '08:30'], ['08:30', '09:30'], ['09:30', '10:30'],
            ['10:30', '11:30'], ['11:30', '12:30'], ['13:00', '14:00'],
            ['14:00', '15:00'], ['15:00', '16:00'], ['16:00', '17:00'],
        ];
        TimeSlot::insertMany(array_map(fn($t) => ['startTime' => $t[0], 'endTime' => $t[1]], $slots));
    }

    if (User::count() === 0) {
        User::create([
            'name'     => 'System Administrator',
            'email'    => 'admin@schedms.edu',
            'username' => 'admin',
            'password' => 'admin123',
            'role'     => ROLES['ADMIN'],
        ]);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/config/constants.php';
    require_once __DIR__ . '/config/db.php';
    require_once __DIR__ . '/models/BaseModel.php';
    require_once __DIR__ . '/models/User.php';
    require_once __DIR__ . '/models/Subject.php';
    require_once __DIR__ . '/models/Faculty.php';
    require_once __DIR__ . '/models/Course.php';
    require_once __DIR__ . '/models/Room.php';
    require_once __DIR__ . '/models/Building.php';
    require_once __DIR__ . '/models/TimeSlot.php';

    db();
    seedIfEmpty();
    echo "XAMPP MySQL seed completed successfully.\n";
}

