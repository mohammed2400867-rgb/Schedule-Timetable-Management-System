/**
 * config.js — Shared frontend constants & domain definitions.
 */
const ROLES = {
  ADMIN: 'Admin',
  INSTRUCTOR: 'Instructor',
  STUDENT: 'Student',
};

const PROGRAMS = {
  'Computer Science': {
    icon: '💻',
    colorClass: 'teal',
    courses: [
      'Introduction to Programming', 'Data Structures', 'Algorithms', 'Database Systems',
      'Computer Networks', 'Artificial Intelligence', 'Web Development', 'Operating Systems',
      'Software Engineering', 'Machine Learning', 'Cybersecurity', 'Mobile Development',
    ],
  },
  'Dentistry': {
    icon: '🦷',
    colorClass: 'blue',
    courses: [
      'Dental Anatomy', 'Oral Biology', 'Prosthodontics', 'Orthodontics', 'Oral Surgery',
      'Periodontics', 'Dental Radiology', 'Clinical Dentistry', 'Endodontics', 'Dental Materials',
    ],
  },
  'Engineering': {
    icon: '⚙️',
    colorClass: 'amber',
    courses: [
      'Engineering Mathematics', 'Physics', 'Statics & Dynamics', 'Thermodynamics',
      'Electrical Circuits', 'Materials Science', 'Fluid Mechanics', 'Structural Analysis',
      'Control Systems', 'Signal Processing',
    ],
  },
  'Medicine': {
    icon: '🏥',
    colorClass: 'red',
    courses: [
      'Anatomy', 'Physiology', 'Biochemistry', 'Pathology', 'Pharmacology',
      'Microbiology', 'Internal Medicine', 'Surgery', 'Pediatrics', 'Gynecology',
    ],
  },
  'Business': {
    icon: '💼',
    colorClass: 'green',
    courses: [
      'Microeconomics', 'Financial Accounting', 'Marketing Management', 'Organizational Behavior',
      'Corporate Finance', 'Business Law', 'Strategic Management', 'Operations Management',
      'Human Resources', 'Business Analytics',
    ],
  },
  'Arts & Humanities': {
    icon: '🎨',
    colorClass: 'purple',
    courses: [
      'Art History', 'Design Theory', 'Photography', 'World Literature',
      'Philosophy', 'Music Theory', 'Cultural Studies', 'Creative Writing',
      'Film Studies', 'Theater Arts',
    ],
  },
  'Law': {
    icon: '⚖️',
    colorClass: 'amber',
    courses: [
      'Constitutional Law', 'Civil Law', 'Criminal Law', 'International Law',
      'Commercial Law', 'Legal Writing', 'Administrative Law', 'Human Rights Law',
      'Family Law', 'Corporate Law',
    ],
  },
  'Architecture': {
    icon: '🏛️',
    colorClass: 'purple',
    courses: [
      'Architectural Design', 'Structural Analysis', 'Urban Planning',
      'Building Technology', 'History of Architecture', 'Environmental Design',
      'Interior Design', 'Landscape Architecture',
    ],
  },
};

const DESIGNATIONS = [
  'Professor', 'Associate Professor', 'Assistant Professor',
  'Senior Lecturer', 'Lecturer', 'Teaching Assistant', 'Clinical Instructor', 'Lab Supervisor',
];

const DEPARTMENTS = Object.keys(PROGRAMS);
const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
