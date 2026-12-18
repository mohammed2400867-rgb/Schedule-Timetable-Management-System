<?php
/**
 * Idempotent seed script for SchedMS.
 * - Safe to run repeatedly (via `php seed.php` or automatically on first request).
 * - Creates faculties, >=6 courses per faculty, >=2 instructors per faculty,
 *   buildings & rooms, 2 conflict-free published plans per faculty (Morning & Afternoon),
 *   and demo student/instructor accounts per faculty.
 */

function seedIfEmpty(): void
{
    // Light bootstrap on normal HTTP requests: only seed core data when DB has no users or no plans yet.
    if (User::count() === 0 || Faculty::count() === 0) {
        seedDemoData();
    }
}

function seedDemoData(): array
{
    $pdo = db();
    $summary = [
        'faculties'   => 0,
        'courses'     => 0,
        'instructors' => 0,
        'rooms'       => 0,
        'plans'       => 0,
        'lectures'    => 0,
        'demoUsers'   => 0,
    ];

    // 1. Active Semester
    $activeSem = Semester::findActive();
    if (!$activeSem) {
        $activeSem = Semester::create([
            'name'      => 'Fall 2026',
            'startDate' => '2026-09-15',
            'endDate'   => '2027-01-20',
            'isActive'  => true,
        ]);
    }
    $semesterId = (int) $activeSem['id'];

    // 2. Default Admin
    if (!User::findByUsername('admin') && !User::findByEmail('admin@schedms.edu')) {
        User::create([
            'name'     => 'System Administrator',
            'email'    => 'admin@schedms.edu',
            'username' => 'admin',
            'password' => 'admin123',
            'role'     => ROLES['ADMIN'],
            'status'   => 'active',
        ]);
        $summary['demoUsers']++;
    }

    // 3. Faculties (4 required core faculties + existing faculties)
    $facultySpecs = [
        'Computer Science' => [
            'code' => 'CS', 'slug' => 'cs', 'icon' => '💻',
            'building' => 'CS Innovation Tower',
            'rooms' => ['CS Lab 101', 'CS Hall 102', 'CS Lab 201'],
            'courses' => [
                ['CS 101', 'Introduction to Programming'],
                ['CS 201', 'Data Structures'],
                ['CS 202', 'Database Systems'],
                ['CS 301', 'Design & Analysis of Algorithms'],
                ['CS 305', 'Operating Systems'],
                ['CS 310', 'Computer Networks'],
            ],
            'instructors' => [
                ['name' => 'Dr. Maria Garcia',    'designation' => 'Professor',           'email' => 'maria.garcia@schedms.edu',   'username' => 'inst_cs'],
                ['name' => 'Prof. Emily Roberts', 'designation' => 'Assistant Professor', 'email' => 'emily.roberts@schedms.edu',  'username' => 'inst_cs2'],
            ],
            'student' => ['name' => 'Youssef Kareem', 'email' => 'stu_cs@schedms.edu', 'username' => 'stu_cs'],
        ],
        'Engineering' => [
            'code' => 'ENG', 'slug' => 'eng', 'icon' => '⚙️',
            'building' => 'Engineering Block',
            'rooms' => ['Eng Hall 1', 'Eng Lab 2', 'CAD Studio 3'],
            'courses' => [
                ['ENG 101', 'Engineering Mathematics I'],
                ['ENG 102', 'Engineering Physics'],
                ['ENG 201', 'Statics & Dynamics'],
                ['ENG 204', 'Thermodynamics'],
                ['ENG 301', 'Electrical Circuits'],
                ['ENG 308', 'Materials Science'],
            ],
            'instructors' => [
                ['name' => 'Prof. James Chen',    'designation' => 'Associate Professor', 'email' => 'james.chen@schedms.edu',     'username' => 'inst_eng'],
                ['name' => 'Dr. Tarek Mansour',   'designation' => 'Senior Lecturer',     'email' => 'tarek.mansour@schedms.edu',  'username' => 'inst_eng2'],
            ],
            'student' => ['name' => 'Nourhan Adel', 'email' => 'stu_eng@schedms.edu', 'username' => 'stu_eng'],
        ],
        'Dentistry' => [
            'code' => 'DENT', 'slug' => 'dent', 'icon' => '🦷',
            'building' => 'Dental Sciences Center',
            'rooms' => ['Dental Clinic 1', 'Dental Hall 2', 'Prostho Lab 3'],
            'courses' => [
                ['DENT 101', 'Dental Anatomy'],
                ['DENT 201', 'Oral Biology'],
                ['DENT 205', 'Dental Materials'],
                ['DENT 301', 'Prosthodontics I'],
                ['DENT 304', 'Orthodontics'],
                ['DENT 310', 'Oral Radiology'],
            ],
            'instructors' => [
                ['name' => 'Dr. Ali Khalid',      'designation' => 'Clinical Instructor', 'email' => 'ali.khalid@schedms.edu',     'username' => 'inst_dent'],
                ['name' => 'Dr. Salma El-Sayed',  'designation' => 'Associate Professor', 'email' => 'salma.elsayed@schedms.edu',  'username' => 'inst_dent2'],
            ],
            'student' => ['name' => 'Hana Mostafa', 'email' => 'stu_dent@schedms.edu', 'username' => 'stu_dent'],
        ],
        'Medicine' => [
            'code' => 'MED', 'slug' => 'med', 'icon' => '🏥',
            'building' => 'Health Sciences',
            'rooms' => ['Med Amphitheater A', 'Anatomy Lab B', 'Clinical Room C'],
            'courses' => [
                ['MED 101', 'Human Anatomy'],
                ['MED 104', 'Medical Physiology'],
                ['MED 201', 'Clinical Biochemistry'],
                ['MED 205', 'General Pathology'],
                ['MED 301', 'Pharmacology I'],
                ['MED 306', 'Medical Microbiology'],
            ],
            'instructors' => [
                ['name' => 'Dr. Omar Hassan',     'designation' => 'Senior Lecturer',     'email' => 'omar.hassan@schedms.edu',    'username' => 'inst_med'],
                ['name' => 'Dr. Nadia Farouk',    'designation' => 'Professor',           'email' => 'nadia.farouk@schedms.edu',   'username' => 'inst_med2'],
            ],
            'student' => ['name' => 'Karim Sherif', 'email' => 'stu_med@schedms.edu', 'username' => 'stu_med'],
        ],
        'Business' => [
            'code' => 'BUS', 'slug' => 'bus', 'icon' => '💼',
            'building' => 'Business Complex',
            'rooms' => ['Bus Hall 101', 'Bus Seminar 102'],
            'courses' => [
                ['BUS 101', 'Microeconomics'],
                ['BUS 102', 'Financial Accounting'],
                ['BUS 201', 'Marketing Management'],
                ['BUS 205', 'Organizational Behavior'],
                ['BUS 301', 'Corporate Finance'],
                ['BUS 304', 'Business Analytics'],
            ],
            'instructors' => [
                ['name' => 'Dr. Sarah Mitchell',  'designation' => 'Professor',           'email' => 'sarah.mitchell@schedms.edu', 'username' => 'inst_bus'],
                ['name' => 'Dr. Hany Soliman',    'designation' => 'Lecturer',            'email' => 'hany.soliman@schedms.edu',   'username' => 'inst_bus2'],
            ],
            'student' => ['name' => 'Mariam Tamer', 'email' => 'stu_bus@schedms.edu', 'username' => 'stu_bus'],
        ],
        'Arts & Humanities' => [
            'code' => 'ARTS', 'slug' => 'arts', 'icon' => '🎨',
            'building' => 'Humanities Pavilion',
            'rooms' => ['Arts Studio 1', 'Arts Hall 2'],
            'courses' => [
                ['ART 101', 'English Communication'],
                ['ART 104', 'World History'],
                ['ART 201', 'Art History'],
                ['ART 205', 'Design Theory'],
                ['ART 301', 'World Literature'],
                ['ART 304', 'Cultural Studies'],
            ],
            'instructors' => [
                ['name' => 'Dr. Laila Zaki',      'designation' => 'Associate Professor', 'email' => 'laila.zaki@schedms.edu',     'username' => 'inst_arts'],
                ['name' => 'Prof. David Miller',  'designation' => 'Lecturer',            'email' => 'david.miller@schedms.edu',   'username' => 'inst_arts2'],
            ],
            'student' => ['name' => 'Farida Hisham', 'email' => 'stu_arts@schedms.edu', 'username' => 'stu_arts'],
        ],
        'Law' => [
            'code' => 'LAW', 'slug' => 'law', 'icon' => '⚖️',
            'building' => 'Law & Governance Hall',
            'rooms' => ['Moot Court 1', 'Law Hall 2'],
            'courses' => [
                ['LAW 101', 'Constitutional Law'],
                ['LAW 105', 'Civil Law Foundations'],
                ['LAW 201', 'Criminal Law'],
                ['LAW 206', 'International Law'],
                ['LAW 301', 'Commercial Law'],
                ['LAW 305', 'Legal Writing & Research'],
            ],
            'instructors' => [
                ['name' => 'Prof. Layla Nasser',  'designation' => 'Lecturer',            'email' => 'layla.nasser@schedms.edu',   'username' => 'inst_law'],
                ['name' => 'Dr. Adel Ibrahim',    'designation' => 'Professor',           'email' => 'adel.ibrahim@schedms.edu',   'username' => 'inst_law2'],
            ],
            'student' => ['name' => 'Seif El-Din', 'email' => 'stu_law@schedms.edu', 'username' => 'stu_law'],
        ],
        'Architecture' => [
            'code' => 'ARCH', 'slug' => 'arch', 'icon' => '🏛️',
            'building' => 'Architecture Studios',
            'rooms' => ['Design Studio A', 'Urban Lab B'],
            'courses' => [
                ['ARCH 101', 'Architectural Design I'],
                ['ARCH 104', 'History of Architecture'],
                ['ARCH 201', 'Building Technology'],
                ['ARCH 205', 'Urban Planning'],
                ['ARCH 301', 'Environmental Design'],
                ['ARCH 306', 'Interior Architecture'],
            ],
            'instructors' => [
                ['name' => 'Dr. Thomas Müller',   'designation' => 'Professor',           'email' => 'thomas.muller@schedms.edu',  'username' => 'inst_arch'],
                ['name' => 'Eng. Dina Fouad',     'designation' => 'Assistant Professor', 'email' => 'dina.fouad@schedms.edu',     'username' => 'inst_arch2'],
            ],
            'student' => ['name' => 'Rana Ashraf', 'email' => 'stu_arch@schedms.edu', 'username' => 'stu_arch'],
        ],
    ];

    // Morning slots (6 non-overlapping slots across Sun–Thu, 08:00–13:00)
    $morningSlots = [
        ['Sunday',    '08:30', '10:00'],
        ['Sunday',    '10:30', '12:00'],
        ['Monday',    '08:30', '10:00'],
        ['Tuesday',   '09:00', '10:30'],
        ['Wednesday', '08:30', '10:00'],
        ['Thursday',  '10:00', '11:30'],
    ];

    // Afternoon slots (6 non-overlapping slots across Sun–Thu, 13:00–17:30)
    $afternoonSlots = [
        ['Sunday',    '13:00', '14:30'],
        ['Monday',    '13:00', '14:30'],
        ['Monday',    '15:00', '16:30'],
        ['Tuesday',   '13:30', '15:00'],
        ['Wednesday', '13:00', '14:30'],
        ['Thursday',  '14:00', '15:30'],
    ];

    $toMin = function (string $t): int {
        [$h, $m] = array_map('intval', explode(':', $t));
        return $h * 60 + $m;
    };
    $fmt12 = function (string $t): string {
        [$h, $m] = explode(':', $t);
        $hr = (int) $h;
        return ($hr % 12 ?: 12) . ":{$m} " . ($hr >= 12 ? 'PM' : 'AM');
    };

    foreach ($facultySpecs as $facName => $spec) {
        // 3a. Ensure faculty
        $stmt = $pdo->prepare('SELECT * FROM `faculties` WHERE LOWER(name) = LOWER(?) LIMIT 1');
        $stmt->execute([$facName]);
        $facRow = $stmt->fetch();
        if (!$facRow) {
            $createdFac = Faculty::create(['code' => $spec['code'], 'name' => $facName]);
            $facId = (int) $createdFac['id'];
            $facCode = $createdFac['code'];
            $summary['faculties']++;
        } else {
            $facId = (int) $facRow['id'];
            $facCode = $facRow['code'];
        }

        // 3b. Ensure building & rooms
        $bStmt = $pdo->prepare('SELECT * FROM `buildings` WHERE LOWER(name) = LOWER(?) LIMIT 1');
        $bStmt->execute([$spec['building']]);
        $bldRow = $bStmt->fetch();
        if (!$bldRow) {
            $createdBld = Building::create(['name' => $spec['building']]);
            $bldId = (int) $createdBld['id'];
            $bldName = $createdBld['name'];
        } else {
            $bldId = (int) $bldRow['id'];
            $bldName = $bldRow['name'];
        }

        $roomDocs = [];
        foreach ($spec['rooms'] as $rNum) {
            $rStmt = $pdo->prepare('SELECT * FROM `rooms` WHERE building_id = ? AND number = ? LIMIT 1');
            $rStmt->execute([$bldId, $rNum]);
            $rRow = $rStmt->fetch();
            if (!$rRow) {
                $createdRoom = Room::create(['buildingId' => $bldId, 'number' => $rNum]);
                $roomDocs[] = ['id' => (int) $createdRoom['id'], 'number' => $rNum, 'buildingId' => $bldId, 'buildingName' => $bldName];
                $summary['rooms']++;
            } else {
                $roomDocs[] = ['id' => (int) $rRow['id'], 'number' => $rRow['number'], 'buildingId' => $bldId, 'buildingName' => $bldName];
            }
        }

        // 3c. Ensure >= 6 courses for this faculty
        $courseDocs = [];
        foreach ($spec['courses'] as [$cCode, $cName]) {
            $cStmt = $pdo->prepare('SELECT * FROM `courses` WHERE LOWER(code) = LOWER(?) LIMIT 1');
            $cStmt->execute([$cCode]);
            $cRow = $cStmt->fetch();
            if (!$cRow) {
                $createdCrs = Course::create(['facultyId' => $facId, 'code' => $cCode, 'name' => $cName]);
                $courseDocs[] = $createdCrs;
                $summary['courses']++;
            } else {
                $courseDocs[] = Course::findById($cRow['id']);
            }
        }
        $allCourseIds = array_map(fn($c) => (int) $c['id'], $courseDocs);

        // 3d. Ensure >= 2 instructors for this faculty + course assignments + user accounts
        $instDocs = [];
        foreach ($spec['instructors'] as $idx => $iSpec) {
            $iStmt = $pdo->prepare('SELECT * FROM `instructors` WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $iStmt->execute([$iSpec['email']]);
            $iRow = $iStmt->fetch();
            if (!$iRow) {
                $createdInst = Instructor::create([
                    'facultyId'   => $facId,
                    'name'        => $iSpec['name'],
                    'designation' => $iSpec['designation'],
                    'department'  => $facName,
                    'email'       => $iSpec['email'],
                    'icon'        => $spec['icon'],
                ]);
                $instId = (int) $createdInst['id'];
                $instDocs[] = $createdInst;
                $summary['instructors']++;
            } else {
                $instId = (int) $iRow['id'];
                if (empty($iRow['faculty_id'])) {
                    Instructor::updateFaculty($instId, $facId, $facName);
                }
                $instDocs[] = Instructor::findById($instId);
            }

            // Assign half of the courses (or all 6) to each instructor so every course has an instructor
            $assignedIds = $idx === 0
                ? array_slice($allCourseIds, 0, 3)
                : array_slice($allCourseIds, 3);
            $existingAssigned = array_map(fn($c) => (int) $c['id'], Instructor::getCourses($instId));
            $merged = array_values(array_unique(array_merge($existingAssigned, $assignedIds)));
            Instructor::setCourses($instId, $merged);

            // Ensure linked active user account with known demo username if available
            $linkedUser = User::findByFacultyProfileId($instId) ?: User::findByEmail($iSpec['email']);
            if (!$linkedUser) {
                $uname = $iSpec['username'];
                if (User::findByUsername($uname)) {
                    $uname .= '_' . $instId;
                }
                User::create([
                    'name'             => $iSpec['name'],
                    'email'            => $iSpec['email'],
                    'username'         => $uname,
                    'password'         => 'instructor123',
                    'role'             => ROLES['INSTRUCTOR'],
                    'status'           => 'active',
                    'designation'      => $iSpec['designation'],
                    'department'       => $facName,
                    'facultyId'        => $facId,
                    'faculty'          => $facName,
                    'facultyProfileId' => $instId,
                ]);
                $summary['demoUsers']++;
            } else {
                // Ensure facultyId & active status are properly set
                if (empty($linkedUser['facultyId'])) {
                    User::updateById($linkedUser['id'], ['facultyId' => $facId, 'faculty' => $facName, 'department' => $facName]);
                }
            }
        }

        // Also ensure canonical demo instructor alias (`inst_cs`, `inst_eng`, etc.) exists if original instructor had an older username
        $primaryDemoInst = $spec['instructors'][0];
        if (!User::findByUsername($primaryDemoInst['username'])) {
            $demoEmail = $primaryDemoInst['username'] . '@schedms.edu';
            if (!User::findByEmail($demoEmail)) {
                $demoInstProfile = Instructor::create([
                    'facultyId'   => $facId,
                    'name'        => 'Demo Instructor (' . $spec['code'] . ')',
                    'designation' => 'Lecturer',
                    'department'  => $facName,
                    'email'       => $demoEmail,
                    'icon'        => $spec['icon'],
                ]);
                Instructor::setCourses($demoInstProfile['id'], $allCourseIds);
                User::create([
                    'name'             => 'Demo Instructor (' . $spec['code'] . ')',
                    'email'            => $demoEmail,
                    'username'         => $primaryDemoInst['username'],
                    'password'         => 'instructor123',
                    'role'             => ROLES['INSTRUCTOR'],
                    'status'           => 'active',
                    'designation'      => 'Lecturer',
                    'department'       => $facName,
                    'facultyId'        => $facId,
                    'faculty'          => $facName,
                    'facultyProfileId' => $demoInstProfile['id'],
                ]);
                $summary['demoUsers']++;
            }
        }

        // 3e. Ensure one demo student per faculty
        $stuSpec = $spec['student'];
        if (!User::findByUsername($stuSpec['username']) && !User::findByEmail($stuSpec['email'])) {
            User::create([
                'name'      => $stuSpec['name'],
                'email'     => $stuSpec['email'],
                'username'  => $stuSpec['username'],
                'password'  => 'student123',
                'role'      => ROLES['STUDENT'],
                'status'    => 'active',
                'facultyId' => $facId,
                'faculty'   => $facName,
            ]);
            $summary['demoUsers']++;
        }

        // 3f. Ensure 2 full published Schedule Plans per faculty (Plan A Morning & Plan B Afternoon)
        $planConfigs = [
            [
                'name'        => "{$spec['code']} - Plan A (Morning)",
                'description' => "Full {$facName} morning track (Sunday – Thursday, 8:30 AM – 12:00 PM).",
                'slots'       => $morningSlots,
                'roomIdx'     => 0,
            ],
            [
                'name'        => "{$spec['code']} - Plan B (Afternoon)",
                'description' => "Full {$facName} afternoon track (Sunday – Thursday, 1:00 PM – 4:30 PM).",
                'slots'       => $afternoonSlots,
                'roomIdx'     => min(1, count($roomDocs) - 1),
            ],
        ];

        foreach ($planConfigs as $pCfg) {
            $pStmt = $pdo->prepare(
                'SELECT id FROM `schedule_plans` WHERE faculty_id = ? AND semester_id = ? AND name = ? LIMIT 1'
            );
            $pStmt->execute([$facId, $semesterId, $pCfg['name']]);
            $existingPlanId = $pStmt->fetchColumn();
            if ($existingPlanId) {
                continue; // Already seeded
            }

            $plan = SchedulePlan::create([
                'facultyId'   => $facId,
                'semesterId'  => $semesterId,
                'name'        => $pCfg['name'],
                'description' => $pCfg['description'],
                'isPublished' => true,
            ]);
            $summary['plans']++;

            foreach ($courseDocs as $cIdx => $cDoc) {
                if ($cIdx >= count($pCfg['slots'])) {
                    break;
                }
                [$day, $startStr, $endStr] = $pCfg['slots'][$cIdx];
                $startMin = $toMin($startStr);
                $endMin   = $toMin($endStr);
                $instDoc  = $instDocs[$cIdx < 3 ? 0 : min(1, count($instDocs) - 1)];
                $roomDoc  = $roomDocs[($pCfg['roomIdx'] + ($cIdx % count($roomDocs))) % count($roomDocs)];

                // Verify zero conflicts before inserting (find an open room if needed)
                $chosenRoom = null;
                foreach ($roomDocs as $candidateRoom) {
                    $rConf = Schedule::findRoomConflict([
                        'semesterId'   => $semesterId,
                        'roomId'       => $candidateRoom['id'],
                        'buildingId'   => $candidateRoom['buildingId'],
                        'day'          => $day,
                        'startMinutes' => $startMin,
                        'endMinutes'   => $endMin,
                    ]);
                    if (!$rConf) {
                        $chosenRoom = $candidateRoom;
                        break;
                    }
                }
                if (!$chosenRoom) {
                    continue;
                }

                $iConf = Schedule::findInstructorConflict([
                    'semesterId'   => $semesterId,
                    'instructorId' => (int) $instDoc['id'],
                    'day'          => $day,
                    'startMinutes' => $startMin,
                    'endMinutes'   => $endMin,
                ]);
                if ($iConf) {
                    continue;
                }

                $pOverlap = SchedulePlan::findOverlapInPlan($plan['id'], $day, $startMin, $endMin);
                if ($pOverlap) {
                    continue;
                }

                $sched = Schedule::create([
                    'semesterId'   => $semesterId,
                    'instructorId' => (int) $instDoc['id'],
                    'facultyId'    => $facId,
                    'courseId'     => (int) $cDoc['id'],
                    'roomId'       => $chosenRoom['id'],
                    'buildingId'   => $chosenRoom['buildingId'],
                    'day'          => $day,
                    'instructor'   => $instDoc['name'],
                    'faculty'      => $facName,
                    'course'       => "{$cDoc['code']} — {$cDoc['name']}",
                    'room'         => $chosenRoom['number'],
                    'building'     => $chosenRoom['buildingName'],
                    'startTime'    => $fmt12($startStr),
                    'endTime'      => $fmt12($endStr),
                    'startMinutes' => $startMin,
                    'endMinutes'   => $endMin,
                    'createdBy'    => 1,
                ]);
                SchedulePlan::addItem($plan['id'], $sched['id']);
                $summary['lectures']++;
            }
        }
    }

    return $summary;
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
    require_once __DIR__ . '/models/Schedule.php';
    require_once __DIR__ . '/models/Semester.php';
    require_once __DIR__ . '/models/SchedulePlan.php';

    db();
    $res = seedDemoData();
    echo "SchedMS demo seed completed:\n";
    foreach ($res as $k => $v) {
        echo "  - {$k}: +{$v}\n";
    }
}
