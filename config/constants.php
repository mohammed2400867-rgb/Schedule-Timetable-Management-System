<?php
/**
 * Global application constants and URL/HTML helpers.
 */

define('ROLES', [
    'ADMIN'      => 'Admin',
    'INSTRUCTOR' => 'Instructor',
    'STUDENT'    => 'Student',
]);

define('ROLE_META', [
    'Admin' => [
        'label'   => 'Administrator',
        'emoji'   => '🛡️',
        'navKeys' => [
            'home', 'semesters', 'plans', 'requests', 'admin-student-requests', 'users', 'faculties', 'courses', 'instructors',
            'rooms', 'buildings', 'schedule-list', 'timetable', 'messages', 'audit-log',
        ],
    ],
    'Instructor' => [
        'label'   => 'Instructor',
        'emoji'   => '🧑‍🏫',
        'navKeys' => ['my-schedule', 'timetable', 'instructor-requests', 'messages'],
    ],
    'Student' => [
        'label'   => 'Student',
        'emoji'   => '🎓',
        'navKeys' => ['student-home', 'schedule-list', 'timetable', 'student-requests', 'messages'],
    ],
]);

define('PROGRAMS', [
    'Computer Science' => [
        'icon'       => '💻',
        'colorClass' => 'teal',
        'courses'    => [
            'Introduction to Programming', 'Data Structures', 'Algorithms', 'Database Systems',
            'Computer Networks', 'Artificial Intelligence', 'Web Development', 'Operating Systems',
            'Software Engineering', 'Machine Learning', 'Cybersecurity', 'Mobile Development',
        ],
    ],
    'Dentistry' => [
        'icon'       => '🦷',
        'colorClass' => 'blue',
        'courses'    => [
            'Dental Anatomy', 'Oral Biology', 'Prosthodontics', 'Orthodontics', 'Oral Surgery',
            'Periodontics', 'Dental Radiology', 'Clinical Dentistry', 'Endodontics', 'Dental Materials',
        ],
    ],
    'Engineering' => [
        'icon'       => '⚙️',
        'colorClass' => 'amber',
        'courses'    => [
            'Engineering Mathematics', 'Physics', 'Statics & Dynamics', 'Thermodynamics',
            'Electrical Circuits', 'Materials Science', 'Fluid Mechanics', 'Structural Analysis',
            'Control Systems', 'Signal Processing',
        ],
    ],
    'Medicine' => [
        'icon'       => '🏥',
        'colorClass' => 'red',
        'courses'    => [
            'Anatomy', 'Physiology', 'Biochemistry', 'Pathology', 'Pharmacology',
            'Microbiology', 'Internal Medicine', 'Surgery', 'Pediatrics', 'Gynecology',
        ],
    ],
    'Business' => [
        'icon'       => '💼',
        'colorClass' => 'green',
        'courses'    => [
            'Microeconomics', 'Financial Accounting', 'Marketing Management', 'Organizational Behavior',
            'Corporate Finance', 'Business Law', 'Strategic Management', 'Operations Management',
            'Human Resources', 'Business Analytics',
        ],
    ],
    'Arts & Humanities' => [
        'icon'       => '🎨',
        'colorClass' => 'purple',
        'courses'    => [
            'Art History', 'Design Theory', 'Photography', 'World Literature',
            'Philosophy', 'Music Theory', 'Cultural Studies', 'Creative Writing',
            'Film Studies', 'Theater Arts',
        ],
    ],
    'Law' => [
        'icon'       => '⚖️',
        'colorClass' => 'amber',
        'courses'    => [
            'Constitutional Law', 'Civil Law', 'Criminal Law', 'International Law',
            'Commercial Law', 'Legal Writing', 'Administrative Law', 'Human Rights Law',
            'Family Law', 'Corporate Law',
        ],
    ],
    'Architecture' => [
        'icon'       => '🏛️',
        'colorClass' => 'purple',
        'courses'    => [
            'Architectural Design', 'Structural Analysis', 'Urban Planning',
            'Building Technology', 'History of Architecture', 'Environmental Design',
            'Interior Design', 'Landscape Architecture',
        ],
    ],
]);

define('DESIGNATIONS', [
    'Professor',
    'Associate Professor',
    'Assistant Professor',
    'Senior Lecturer',
    'Lecturer',
    'Teaching Assistant',
    'Clinical Instructor',
    'Lab Supervisor',
]);

define('DEPARTMENTS', array_keys(PROGRAMS));

define('INSTRUCTOR_DEPARTMENTS', array_merge(DEPARTMENTS, [
    'Mathematics',
    'Physics',
    'Chemistry',
    'Biology',
]));

// Working days: Sunday through Thursday (Friday & Saturday are holidays)
define('DAYS', ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']);

// Configurable university operating hours (7:00 AM to 6:00 PM)
define('UNI_START_TIME', function_exists('envVal') ? envVal('UNI_START_TIME', '07:00') : '07:00');
define('UNI_END_TIME',   function_exists('envVal') ? envVal('UNI_END_TIME', '18:00')   : '18:00');

function baseUrl(): string
{
    static $base = null;
    if ($base === null) {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
    }
    return $base;
}

function url(string $path = '/'): string
{
    $clean = '/' . ltrim($path, '/');
    return baseUrl() . ($clean === '/' ? '/' : $clean);
}

function assetUrl(string $path): string
{
    $clean = '/' . ltrim($path, '/');
    $fullPath = dirname(__DIR__) . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    $ver = is_file($fullPath) ? (string) filemtime($fullPath) : '1';
    return url($clean) . '?v=' . $ver;
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
