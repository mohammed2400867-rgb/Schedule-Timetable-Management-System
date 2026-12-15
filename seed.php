<?php
/**
 * Seeds default academic data, Admin account, and linked Instructor login accounts if missing.
 */

function seedIfEmpty(): void
{
    if (Faculty::count() === 0) {
        $codes = [
            'Computer Science'  => 'COMP',
            'Dentistry'         => 'DENT',
            'Engineering'       => 'ENGI',
            'Medicine'          => 'MEDI',
            'Business'          => 'BUSI',
            'Arts & Humanities' => 'ARTS',
            'Law'               => 'LAWS',
            'Architecture'      => 'ARCH',
        ];
        $rows = [];
        foreach ($codes as $name => $code) {
            $rows[] = ['code' => $code, 'name' => $name];
        }
        Faculty::insertMany($rows);
    }

    if (Course::count() === 0) {
        $facMap = [];
        foreach (Faculty::findAll() as $f) {
            $facMap[$f['name']] = $f['id'];
        }
        $defaultFacId = reset($facMap) ?: 1;
        $courses = [
            ['faculty_id' => $facMap['Computer Science']  ?? $defaultFacId, 'code' => 'CS 101',   'name' => 'Introduction to Programming'],
            ['faculty_id' => $facMap['Computer Science']  ?? $defaultFacId, 'code' => 'CS 201',   'name' => 'Data Structures'],
            ['faculty_id' => $facMap['Computer Science']  ?? $defaultFacId, 'code' => 'CS 202',   'name' => 'Database Systems'],
            ['faculty_id' => $facMap['Computer Science']  ?? $defaultFacId, 'code' => 'CS 301',   'name' => 'Algorithms'],
            ['faculty_id' => $facMap['Dentistry']         ?? $defaultFacId, 'code' => 'DENT 101', 'name' => 'Dental Anatomy'],
            ['faculty_id' => $facMap['Dentistry']         ?? $defaultFacId, 'code' => 'DENT 201', 'name' => 'Oral Biology'],
            ['faculty_id' => $facMap['Engineering']       ?? $defaultFacId, 'code' => 'Math 101', 'name' => 'Mathematics Fundamentals'],
            ['faculty_id' => $facMap['Engineering']       ?? $defaultFacId, 'code' => 'PHYS 101', 'name' => 'Physics I'],
            ['faculty_id' => $facMap['Medicine']          ?? $defaultFacId, 'code' => 'BIO 101',  'name' => 'Biology Fundamentals'],
            ['faculty_id' => $facMap['Medicine']          ?? $defaultFacId, 'code' => 'CHEM 101', 'name' => 'General Chemistry'],
            ['faculty_id' => $facMap['Business']          ?? $defaultFacId, 'code' => 'BUS 101',  'name' => 'Microeconomics'],
            ['faculty_id' => $facMap['Arts & Humanities'] ?? $defaultFacId, 'code' => 'ENG 101',  'name' => 'English Communication'],
            ['faculty_id' => $facMap['Arts & Humanities'] ?? $defaultFacId, 'code' => 'HIST 101', 'name' => 'World History'],
            ['faculty_id' => $facMap['Law']               ?? $defaultFacId, 'code' => 'LAW 101',  'name' => 'Constitutional Law'],
            ['faculty_id' => $facMap['Architecture']      ?? $defaultFacId, 'code' => 'ARCH 101', 'name' => 'Architectural Design'],
        ];
        Course::insertMany($courses);
    }

    if (Instructor::count() === 0) {
        Instructor::insertMany([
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

    if (Building::count() === 0) {
        $buildings = ['Main Building', 'Science Hall', 'Engineering Block', 'Health Sciences', 'Library'];
        Building::insertMany(array_map(fn($n) => ['name' => $n], $buildings));
    }

    if (Room::count() === 0) {
        $bMap = [];
        foreach (Building::findAll() as $b) {
            $bMap[$b['name']] = $b['id'];
        }
        $defaultBldId = reset($bMap) ?: 1;
        Room::insertMany([
            ['building_id' => $bMap['Main Building']     ?? $defaultBldId, 'number' => 'Room 101'],
            ['building_id' => $bMap['Main Building']     ?? $defaultBldId, 'number' => 'Room 102'],
            ['building_id' => $bMap['Main Building']     ?? $defaultBldId, 'number' => 'Room 201'],
            ['building_id' => $bMap['Main Building']     ?? $defaultBldId, 'number' => 'Room 202'],
            ['building_id' => $bMap['Science Hall']      ?? $defaultBldId, 'number' => 'Lab A'],
            ['building_id' => $bMap['Science Hall']      ?? $defaultBldId, 'number' => 'Lab B'],
            ['building_id' => $bMap['Engineering Block'] ?? $defaultBldId, 'number' => 'Lecture Hall 1'],
            ['building_id' => $bMap['Health Sciences']   ?? $defaultBldId, 'number' => 'Clinic Room 1'],
            ['building_id' => $bMap['Library']           ?? $defaultBldId, 'number' => 'Seminar Room'],
        ]);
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

    // Ensure every seeded instructor with an @schedms.edu email has a linked login account
    // so Admin messages & Instructor "My Schedule" work out of the box.
    foreach (Instructor::findAll() as $inst) {
        $email = strtolower(trim((string) ($inst['email'] ?? '')));
        if ($email === '' || User::findByFacultyProfileId($inst['id']) || User::findByEmail($email)) {
            continue;
        }
        $localPart = preg_replace('/[^a-z0-9_]/', '_', explode('@', $email)[0]);
        $username = strlen($localPart) >= 3 ? $localPart : 'inst_' . $inst['id'];
        if (User::findByUsername($username)) {
            $username .= '_' . $inst['id'];
        }
        User::create([
            'name'             => $inst['name'],
            'email'            => $email,
            'username'         => $username,
            'password'         => 'instructor123',
            'role'             => ROLES['INSTRUCTOR'],
            'designation'      => $inst['designation'] ?? '',
            'department'       => $inst['department'] ?? '',
            'facultyProfileId' => $inst['id'],
        ]);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/config/db.php';
    require_once __DIR__ . '/config/constants.php';
    require_once __DIR__ . '/models/BaseModel.php';
    require_once __DIR__ . '/models/User.php';
    require_once __DIR__ . '/models/Faculty.php';
    require_once __DIR__ . '/models/Course.php';
    require_once __DIR__ . '/models/Instructor.php';
    require_once __DIR__ . '/models/Building.php';
    require_once __DIR__ . '/models/Room.php';

    db();
    seedIfEmpty();
    echo "XAMPP MySQL seed completed successfully.\n";
}
