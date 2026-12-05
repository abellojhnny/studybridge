<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - CLI Database Seeder
 * Run from XAMPP Shell / Terminal: php database/seed.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be executed from the command line.');
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
require_once APP_PATH . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'App.php';

// Initialize autoloader & database connection
new App();

$db = Database::getInstance();
$userModel = new User();
$courseModel = new Course();
$lessonModel = new Lesson();
$materialModel = new Material();
$assignmentModel = new Assignment();
$enrollmentModel = new Enrollment();
$announcementModel = new Announcement();
$notificationModel = new Notification();
$categoryModel = new Category();

echo "Starting STUDYBRIDGE database seeding...\n";

// -----------------------------------------------------------------------------
// 1. Seed Users (Admin, Teachers, Students)
// -----------------------------------------------------------------------------
$seedUsers = [
    [
        'email'                  => 'admin@studybridge.edu',
        'password'               => 'Admin@1234',
        'role'                   => 'admin',
        'status'                 => 'active',
        'first_name'             => 'Elena',
        'last_name'              => 'Mendoza',
        'student_or_employee_id' => 'ADM-001',
        'department'             => 'Academic Administration',
        'bio'                    => 'Platform administrator overseeing academic resources and user governance.',
    ],
    [
        'email'                  => 'prof.santos@studybridge.edu',
        'password'               => 'Teacher@1234',
        'role'                   => 'teacher',
        'status'                 => 'active',
        'first_name'             => 'Marco',
        'last_name'              => 'Santos',
        'student_or_employee_id' => 'FAC-101',
        'department'             => 'Computer Science',
        'bio'                    => 'Senior instructor specializing in PHP web architecture, relational databases, and software engineering.',
    ],
    [
        'email'                  => 'prof.reyes@studybridge.edu',
        'password'               => 'Teacher@1234',
        'role'                   => 'teacher',
        'status'                 => 'active',
        'first_name'             => 'Clarissa',
        'last_name'              => 'Reyes',
        'student_or_employee_id' => 'FAC-102',
        'department'             => 'Information Technology',
        'bio'                    => 'IT systems educator focused on cybersecurity fundamentals, networking, and cloud infrastructure.',
    ],
    [
        'email'                  => 'juan.student@studybridge.edu',
        'password'               => 'Student@1234',
        'role'                   => 'student',
        'status'                 => 'active',
        'first_name'             => 'Juan',
        'last_name'              => 'Dela Cruz',
        'student_or_employee_id' => '2026-00101',
        'department'             => 'BS Computer Science',
        'bio'                    => 'Undergraduate student exploring full-stack web systems and database design.',
    ],
    [
        'email'                  => 'maria.student@studybridge.edu',
        'password'               => 'Student@1234',
        'role'                   => 'student',
        'status'                 => 'active',
        'first_name'             => 'Maria',
        'last_name'              => 'Bautista',
        'student_or_employee_id' => '2026-00102',
        'department'             => 'BS Information Technology',
        'bio'                    => 'IT student passionate about network administration and modern educational software.',
    ],
];

$userIds = [];
foreach ($seedUsers as $u) {
    $existing = $userModel->findByEmail($u['email']);
    if ($existing !== null) {
        $userIds[$u['email']] = (int) $existing['id'];
        echo " - User exists: {$u['email']}\n";
    } else {
        $id = $userModel->createWithProfile($u);
        $userIds[$u['email']] = $id;
        echo " + Created {$u['role']}: {$u['email']}\n";
    }
}

$adminId = $userIds['admin@studybridge.edu'];
$teacher1Id = $userIds['prof.santos@studybridge.edu'];
$teacher2Id = $userIds['prof.reyes@studybridge.edu'];
$student1Id = $userIds['juan.student@studybridge.edu'];
$student2Id = $userIds['maria.student@studybridge.edu'];

// -----------------------------------------------------------------------------
// 2. Lookup Starter Categories
// -----------------------------------------------------------------------------
$csCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = \'computer-science\' LIMIT 1');
$itCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = \'information-technology\' LIMIT 1');
$mathCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = \'mathematics\' LIMIT 1');
$businessCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = \'business-management\' LIMIT 1');

$categorySeeds = [
    'education' => [
        'name' => 'Education',
        'description' => 'Teacher education and academic instruction programs.',
    ],
    'criminology' => [
        'name' => 'Criminology',
        'description' => 'Criminal justice, forensic science, and law enforcement programs.',
    ],
];

foreach ($categorySeeds as $slug => $categorySeed) {
    $existingCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
    if ($existingCategory === null) {
        $categoryModel->createCategory([
            'name' => $categorySeed['name'],
            'description' => $categorySeed['description'],
            'is_active' => true,
        ]);
        $existingCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        echo " + Created category: {$categorySeed['name']}\n";
    }
}

$educationCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = \'education\' LIMIT 1');
$criminologyCategory = $db->fetch('SELECT id FROM course_categories WHERE slug = \'criminology\' LIMIT 1');

$csCatId = (int) ($csCategory['id'] ?? 1);
$itCatId = (int) ($itCategory['id'] ?? 1);
$mathCatId = (int) ($mathCategory['id'] ?? 1);
$businessCatId = (int) ($businessCategory['id'] ?? 1);
$educationCatId = (int) ($educationCategory['id'] ?? 1);
$criminologyCatId = (int) ($criminologyCategory['id'] ?? 1);

// -----------------------------------------------------------------------------
// 3. Seed Sample Courses
// -----------------------------------------------------------------------------
$seedCourses = [
    [
        'category_id'       => $csCatId,
        'teacher_id'        => $teacher1Id,
        'course_code'       => 'CS301',
        'title'             => 'Web Systems & Custom PHP MVC Architecture',
        'short_description' => 'Design secure, database-driven web applications using PHP 8.2+, PDO prepared statements, and clean MVC separation.',
        'description'       => "This course guides learners through building modern web platforms from scratch without external frameworks.\n\nTopics covered:\n1. Object-Oriented PHP & MVC Routing\n2. Normalized MySQL Schema Design & PDO Security\n3. Session Authentication, CSRF Tokens & File Upload Handling\n4. Responsive Bootstrap 5 Dashboard Interfaces",
        'status'            => 'published',
        'is_featured'       => true,
    ],
    [
        'category_id'       => $itCatId,
        'teacher_id'        => $teacher2Id,
        'course_code'       => 'IT204',
        'title'             => 'Information Assurance & Cybersecurity Essentials',
        'short_description' => 'Learn core security principles, access control models, input validation, and threat mitigation strategies.',
        'description'       => "Explore practical cybersecurity practices for web applications and enterprise networks.\n\nTopics covered:\n1. CIA Triad & Risk Management\n2. Authentication, Password Hashing & Session Security\n3. Preventing SQL Injection, XSS, and CSRF\n4. Audit Logging & Incident Monitoring",
        'status'            => 'published',
        'is_featured'       => true,
    ],
    [
        'category_id'       => $mathCatId,
        'teacher_id'        => $teacher1Id,
        'course_code'       => 'MATH210',
        'title'             => 'Discrete Mathematics for Computing',
        'short_description' => 'Master logic, set theory, relations, graph structures, and algorithmic proof techniques.',
        'description'       => "A foundational mathematics course supporting relational databases, algorithm analysis, and software verification.\n\nTopics covered:\n1. Propositional & Predicate Logic\n2. Sets, Functions & Equivalence Relations\n3. Trees, Graphs & Traversals",
        'status'            => 'published',
        'is_featured'       => true,
    ],
    [
        'category_id'       => $businessCatId,
        'teacher_id'        => $teacher1Id,
        'course_code'       => 'BSBA',
        'title'             => 'Bachelor of Science in Business Administration',
        'short_description' => 'Build competencies in financial analysis, marketing strategy, organizational management, and entrepreneurship.',
        'description'       => "A management-focused program from Kabankalan Catholic College. Students develop practical skills in financial management and marketing management for careers in business and public organizations.",
        'status'            => 'published',
        'is_featured'       => true,
    ],
    [
        'category_id'       => $itCatId,
        'teacher_id'        => $teacher2Id,
        'course_code'       => 'BSIT',
        'title'             => 'Bachelor of Science in Information Technology',
        'short_description' => 'Develop software, networking, database, web, and emerging technology skills through hands-on projects.',
        'description'       => "A future-ready IT program covering software development, networking, database management, web development, and real-world application systems.",
        'status'            => 'published',
        'is_featured'       => true,
    ],
    [
        'category_id'       => $businessCatId,
        'teacher_id'        => $teacher1Id,
        'course_code'       => 'BSA',
        'title'             => 'Bachelor of Science in Accountancy',
        'short_description' => 'Prepare for accounting practice and the CPA licensure examination through financial accounting, auditing, and taxation.',
        'description'       => "A professional accounting program that develops competence and ethical judgment in financial accounting, auditing, taxation, and management advisory services.",
        'status'            => 'published',
        'is_featured'       => true,
    ],
    [
        'category_id'       => $educationCatId,
        'teacher_id'        => $teacher1Id,
        'course_code'       => 'BECEd',
        'title'             => 'Bachelor of Early Childhood Education',
        'short_description' => 'Prepare educators to nurture young learners through child development, play-based learning, and inclusive practice.',
        'description'       => "An education program focused on early childhood development. Students learn to create meaningful learning experiences that nurture curiosity, confidence, and a love for learning.",
        'status'            => 'published',
        'is_featured'       => true,
    ],
    [
        'category_id'       => $criminologyCatId,
        'teacher_id'        => $teacher2Id,
        'course_code'       => 'BSCRIM',
        'title'             => 'Bachelor of Science in Criminology',
        'short_description' => 'Study criminal justice, forensic science, investigation, corrections, and law enforcement administration.',
        'description'       => "A criminology program that prepares future law enforcement and public safety professionals with foundations in criminal justice, forensic science, investigation, and corrections.",
        'status'            => 'published',
        'is_featured'       => true,
    ],
];

$courseIds = [];
foreach ($seedCourses as $c) {
    $existingCourse = $db->fetch('SELECT id FROM courses WHERE course_code = :code LIMIT 1', ['code' => $c['course_code']]);
    if ($existingCourse !== null) {
        $courseIds[$c['course_code']] = (int) $existingCourse['id'];
        echo " - Course exists: {$c['course_code']}\n";
    } else {
        $cid = $courseModel->createCourse($c);
        $courseIds[$c['course_code']] = $cid;
        echo " + Created course: {$c['course_code']} - {$c['title']}\n";
    }
}

$csCourseId = $courseIds['CS301'];
$itCourseId = $courseIds['IT204'];

// -----------------------------------------------------------------------------
// 4. Seed Lessons for CS301 & IT204
// -----------------------------------------------------------------------------
$csLessons = $lessonModel->getByCourse($csCourseId);
$firstLessonId = null;

if (empty($csLessons)) {
    $firstLessonId = $lessonModel->createLesson([
        'course_id'       => $csCourseId,
        'title'           => 'Introduction to Custom PHP MVC Architecture',
        'module_category' => 'Module 1: Foundations',
        'content'         => "Welcome to Web Systems & Custom PHP MVC Architecture!\n\nIn this opening lesson, you will learn how the Model-View-Controller pattern separates database queries (Models), request handling (Controllers), and presentation templates (Views).\n\nKey Takeaways:\n- Every HTTP request enters through public/index.php.\n- The Router maps clean URLs to specific controller methods.\n- Models encapsulate PDO prepared statements.",
        'sort_order'      => 1,
        'is_preview'      => true,
        'is_published'    => true,
    ]);

    $lessonModel->createLesson([
        'course_id'       => $csCourseId,
        'title'           => 'Database Normalization & PDO Prepared Statements',
        'module_category' => 'Module 2: Data Layer',
        'content'         => "Always bind user inputs using PDO prepared statements to eliminate SQL injection risks.\n\nReview the 1NF, 2NF, and 3NF normalization rules and verify foreign key constraints in phpMyAdmin.",
        'sort_order'      => 2,
        'is_preview'      => false,
        'is_published'    => true,
    ]);

    $lessonModel->createLesson([
        'course_id'       => $csCourseId,
        'title'           => 'Session Security, CSRF Tokens & File Uploads',
        'module_category' => 'Module 3: Security',
        'content'         => "In this module, we implement session regeneration on login, CSRF tokens on every POST form, and MIME-type inspection for uploaded study materials.",
        'sort_order'      => 3,
        'is_preview'      => false,
        'is_published'    => true,
    ]);

    echo " + Created 3 lessons for CS301\n";
} else {
    $firstLessonId = (int) $csLessons[0]['id'];
}

if (empty($lessonModel->getByCourse($itCourseId))) {
    $lessonModel->createLesson([
        'course_id'       => $itCourseId,
        'title'           => 'Core Security Principles & Threat Modeling',
        'module_category' => 'Unit 1: Security Basics',
        'content'         => "Understand Confidentiality, Integrity, and Availability (CIA) and how role-based access control protects academic systems.",
        'sort_order'      => 1,
        'is_preview'      => true,
        'is_published'    => true,
    ]);
    echo " + Created 1 preview lesson for IT204\n";
}

// -----------------------------------------------------------------------------
// 5. Seed Sample Downloadable Learning Material (Real File in storage/uploads)
// -----------------------------------------------------------------------------
$existingMaterials = $courseModel->getCourseMaterials($csCourseId);
if (empty($existingMaterials)) {
    if (!is_dir(MATERIAL_UPLOAD_PATH)) {
        mkdir(MATERIAL_UPLOAD_PATH, 0755, true);
    }

    $sampleFilename = 'cs301-mvc-study-guide.txt';
    $storedName = 'seed_' . bin2hex(random_bytes(8)) . '.txt';
    $fullPath = MATERIAL_UPLOAD_PATH . DIRECTORY_SEPARATOR . $storedName;
    $guideContent = "STUDYBRIDGE - CS301 STUDY GUIDE\r\n"
        . "==============================\r\n\r\n"
        . "Topic: Custom PHP 8.2+ MVC Architecture\r\n"
        . "1. Front Controller: public/index.php\r\n"
        . "2. Router: app/core/Router.php\r\n"
        . "3. PDO Database Wrapper: app/core/Database.php\r\n"
        . "4. Output Escaping: Use e() in all views to prevent XSS.\r\n";

    file_put_contents($fullPath, $guideContent);

    $materialModel->createMaterial([
        'course_id'         => $csCourseId,
        'lesson_id'         => $firstLessonId,
        'uploaded_by'       => $teacher1Id,
        'title'             => 'CS301 Week 1 MVC Study Guide',
        'description'       => 'Quick reference handout covering the MVC folder structure and security checklist.',
        'material_category' => 'Study Guide',
        'file_name'         => $sampleFilename,
        'stored_name'       => $storedName,
        'file_path'         => 'materials/' . $storedName,
        'file_type'         => 'txt',
        'mime_type'         => 'text/plain',
        'file_size'         => strlen($guideContent),
        'is_public_preview' => 0,
    ]);

    echo " + Created sample downloadable learning material for CS301\n";
}

// -----------------------------------------------------------------------------
// 6. Seed Sample Assignment
// -----------------------------------------------------------------------------
$existingAssignments = $assignmentModel->getByTeacher($teacher1Id, $csCourseId);
if (empty($existingAssignments)) {
    $assignmentModel->createAssignment([
        'course_id'    => $csCourseId,
        'lesson_id'    => $firstLessonId,
        'created_by'   => $teacher1Id,
        'title'        => 'Lab 1: Entity Relationship Diagram & MVC Plan',
        'instructions' => "Prepare a short write-up or PDF/DOCX document explaining how your Controllers, Models, and Views interact with the MySQL database.",
        'max_score'    => 100,
        'due_date'     => date('Y-m-d H:i:s', strtotime('+10 days 23:59:00')),
        'allow_late'   => true,
        'status'       => 'published',
    ]);
    echo " + Created sample assignment for CS301\n";
}

// -----------------------------------------------------------------------------
// 7. Seed Sample Enrollments & Progress
// -----------------------------------------------------------------------------
if ($enrollmentModel->findEnrollment($csCourseId, $student1Id) === null) {
    $enrollmentModel->enrollStudent($csCourseId, $student1Id);
    if ($firstLessonId !== null) {
        $enrollmentModel->toggleLessonCompletion($csCourseId, $firstLessonId, $student1Id);
    }
    $notificationModel->createNotification(
        $student1Id,
        'Welcome to STUDYBRIDGE!',
        'You have been enrolled in CS301 - Web Systems & Custom PHP MVC Architecture.',
        'success',
        '/student/courses/' . $csCourseId
    );
    echo " + Enrolled student Juan Dela Cruz in CS301 with initial lesson progress\n";
}

if ($enrollmentModel->findEnrollment($itCourseId, $student2Id) === null) {
    $enrollmentModel->enrollStudent($itCourseId, $student2Id);
    echo " + Enrolled student Maria Bautista in IT204\n";
}

// -----------------------------------------------------------------------------
// 8. Seed Sample Public Announcement
// -----------------------------------------------------------------------------
if ($announcementModel->countPublic() === 0) {
    $announcementModel->createAnnouncement([
        'author_id' => $adminId,
        'course_id' => null,
        'title'     => 'Welcome to STUDYBRIDGE Academic Portal',
        'content'   => "All students and faculty may now access course materials, submit assignments online, and monitor academic progress.\n\nPlease verify your profile information and keep your password secure.",
        'audience'  => 'public',
        'is_pinned' => true,
    ]);
    echo " + Created initial pinned public announcement\n";
}

echo "\nSeeding complete!\n";
echo "Demo Credentials:\n";
echo " - Admin:   admin@studybridge.edu / Admin@1234\n";
echo " - Teacher: prof.santos@studybridge.edu / Teacher@1234\n";
echo " - Student: juan.student@studybridge.edu / Student@1234\n";