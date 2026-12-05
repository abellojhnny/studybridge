<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Teacher Module Controller
 * Handles teacher dashboard, courses, lessons, materials, assignments,
 * student submissions, grading, student tracking, announcements, and profile.
 */
class TeacherController extends Controller
{
    private Course $courseModel;
    private Lesson $lessonModel;
    private Material $materialModel;
    private Assignment $assignmentModel;
    private Announcement $announcementModel;
    private Notification $notificationModel;
    private User $userModel;

    public function __construct()
    {
        Auth::requireRole('teacher');

        $this->courseModel = new Course();
        $this->lessonModel = new Lesson();
        $this->materialModel = new Material();
        $this->assignmentModel = new Assignment();
        $this->announcementModel = new Announcement();
        $this->notificationModel = new Notification();
        $this->userModel = new User();
    }

    /**
     * Teacher Overview Dashboard (GET /teacher/dashboard)
     */
    public function dashboard(): void
    {
        $teacherId = (int) Auth::id();
        $authUser = Auth::user();
        $firstName = (string) ($authUser['first_name'] ?? 'Instructor');

        $stats = $this->courseModel->getTeacherOverviewStats($teacherId);
        $courseAnalytics = $this->courseModel->getTeacherCourseAnalytics($teacherId, 6);
        $courses = array_slice($this->courseModel->getByTeacher($teacherId), 0, 4);
        $recentMaterials = array_slice($this->materialModel->getByTeacher($teacherId), 0, 5);
        $pendingSubmissions = array_slice(
            $this->assignmentModel->getSubmissionsForTeacher($teacherId, 0, 'pending'),
            0,
            5
        );
        $recentAnnouncements = array_slice($this->announcementModel->getByAuthor($teacherId), 0, 3);

        $this->view('teacher/dashboard', [
            'pageTitle'           => 'Teacher Dashboard | ' . APP_NAME,
            'headerTitle'         => 'Hello, ' . $firstName . '!',
            'headerSubtitle'      => 'Manage your courses, study materials, and student evaluations',
            'stats'               => $stats,
            'courseAnalytics'     => $courseAnalytics,
            'courses'             => $courses,
            'recentMaterials'     => $recentMaterials,
            'pendingSubmissions'  => $pendingSubmissions,
            'recentAnnouncements' => $recentAnnouncements,
        ], 'dashboard');
    }

    /**
     * My Courses List (GET /teacher/courses)
     */
    public function courses(): void
    {
        $teacherId = (int) Auth::id();
        $courses = $this->courseModel->getByTeacher($teacherId);

        $this->view('teacher/courses', [
            'pageTitle'      => 'My Courses | ' . APP_NAME,
            'headerTitle'    => 'Courses',
            'headerSubtitle' => 'Create, edit, and publish your academic courses',
            'courses'        => $courses,
        ], 'dashboard');
    }

    /**
     * Show Create Course Form (GET /teacher/courses/create)
     */
    public function showCreateCourse(): void
    {
        $categories = $this->courseModel->getActiveCategories();

        $this->view('teacher/course-form', [
            'pageTitle'      => 'Create Course | ' . APP_NAME,
            'headerTitle'    => 'Create New Course',
            'headerSubtitle' => 'Set up a new course syllabus and publish to catalog',
            'categories'     => $categories,
            'course'         => null,
        ], 'dashboard');
    }

    /**
     * Store New Course (POST /teacher/courses/create)
     */
    public function createCourse(): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();

        $courseCode = strtoupper((string) $this->post('course_code', ''));
        $title = (string) $this->post('title', '');
        $categoryId = (int) $this->post('category_id', 0);
        $shortDesc = (string) $this->post('short_description', '');
        $description = (string) $this->post('description', '');
        $status = (string) $this->post('status', 'draft');
        $isFeatured = $this->post('is_featured') === '1';

        $this->setOldInput($_POST);

        $errors = $this->validateCourseInput($courseCode, $title, $categoryId, $shortDesc, $description, $status);
        if (!empty($errors)) {
            Auth::setFlash('danger', implode(' ', $errors));
            $this->redirect('/teacher/courses/create');
        }

        $coverPath = $this->selectedDefaultCover();
        if (!empty($_FILES['cover_image']) && (int) ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $coverUpload = FileUpload::uploadCourseCover($_FILES['cover_image']);
            if (!$coverUpload['success']) {
                Auth::setFlash('danger', $coverUpload['error']);
                $this->redirect('/teacher/courses/create');
            }
            $coverPath = $coverUpload['file_path'];
        }

        $courseId = $this->courseModel->createCourse([
            'category_id'       => $categoryId,
            'teacher_id'        => $teacherId,
            'course_code'       => $courseCode,
            'title'             => $title,
            'short_description' => $shortDesc,
            'description'       => $description,
            'status'            => $status,
            'is_featured'       => $isFeatured,
            'thumbnail_path'    => $coverPath,
        ]);

        $this->clearOldInput();
        $this->logActivity('course_created', 'courses', $courseId, 'Created course: ' . $courseCode);
        Auth::setFlash('success', 'Course "' . $title . '" has been created.');
        $this->redirect('/teacher/courses');
    }

    /**
     * Show Edit Course Form (GET /teacher/courses/{id}/edit)
     */
    public function showEditCourse(int $id): void
    {
        $teacherId = (int) Auth::id();
        $course = $this->courseModel->findOwnedByTeacher($id, $teacherId);

        if ($course === null) {
            Auth::setFlash('danger', 'Course not found or access denied.');
            $this->redirect('/teacher/courses');
        }

        $categories = $this->courseModel->getActiveCategories();

        $this->view('teacher/course-form', [
            'pageTitle'      => 'Edit Course | ' . APP_NAME,
            'headerTitle'    => 'Edit Course: ' . $course['course_code'],
            'headerSubtitle' => 'Update course syllabus and visibility',
            'categories'     => $categories,
            'course'         => $course,
        ], 'dashboard');
    }

    /**
     * Update Existing Course (POST /teacher/courses/{id}/edit)
     */
    public function updateCourse(int $id): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();
        $course = $this->courseModel->findOwnedByTeacher($id, $teacherId);

        if ($course === null) {
            Auth::setFlash('danger', 'Course not found or access denied.');
            $this->redirect('/teacher/courses');
        }

        $courseCode = strtoupper((string) $this->post('course_code', ''));
        $title = (string) $this->post('title', '');
        $categoryId = (int) $this->post('category_id', 0);
        $shortDesc = (string) $this->post('short_description', '');
        $description = (string) $this->post('description', '');
        $status = (string) $this->post('status', 'draft');
        $isFeatured = $this->post('is_featured') === '1';

        $errors = $this->validateCourseInput($courseCode, $title, $categoryId, $shortDesc, $description, $status, $id);
        if (!empty($errors)) {
            Auth::setFlash('danger', implode(' ', $errors));
            $this->redirect('/teacher/courses/' . $id . '/edit');
        }

        $oldCoverPath = (string) ($course['thumbnail_path'] ?? '');
        $coverPath = array_key_exists('default_cover', $_POST) ? $this->selectedDefaultCover() : $oldCoverPath;
        if (!empty($_FILES['cover_image']) && (int) ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $coverUpload = FileUpload::uploadCourseCover($_FILES['cover_image']);
            if (!$coverUpload['success']) {
                Auth::setFlash('danger', $coverUpload['error']);
                $this->redirect('/teacher/courses/' . $id . '/edit');
            }
            $coverPath = $coverUpload['file_path'];
        }

        $this->courseModel->updateCourse($id, [
            'category_id'       => $categoryId,
            'course_code'       => $courseCode,
            'title'             => $title,
            'short_description' => $shortDesc,
            'description'       => $description,
            'status'            => $status,
            'is_featured'       => $isFeatured,
            'thumbnail_path'    => $coverPath,
        ]);

        if ($oldCoverPath !== $coverPath) FileUpload::deleteCourseCover($oldCoverPath);

        $this->logActivity('course_updated', 'courses', $id, 'Updated course: ' . $courseCode);
        Auth::setFlash('success', 'Course updated successfully.');
        $this->redirect('/teacher/courses');
    }

    /** Reset an owned course cover to its generated default gallery. */
    public function resetCourseCover(int $id): void
    {
        $this->requireCsrf();
        $course = $this->courseModel->findOwnedByTeacher($id, (int) Auth::id());
        if ($course === null) {
            Auth::setFlash('danger', 'Course not found or access denied.');
            $this->redirect('/teacher/courses');
        }

        $oldPath = (string) ($course['thumbnail_path'] ?? '');
        $this->courseModel->updateCourseCover($id, 'default:0');
        FileUpload::deleteCourseCover($oldPath);
        Auth::setFlash('success', 'Course cover reset to the default gallery.');
        $this->redirect('/teacher/courses/' . $id . '/edit');
    }

    private function selectedDefaultCover(): string
    {
        $selected = (string) $this->post('default_cover', '0');
        return preg_match('/^[0-4]$/', $selected) ? 'default:' . $selected : 'default:0';
    }

    /**
     * Delete Course (POST /teacher/courses/{id}/delete)
     */
    public function deleteCourse(int $id): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();
        $course = $this->courseModel->findOwnedByTeacher($id, $teacherId);

        if ($course === null) {
            Auth::setFlash('danger', 'Course not found or access denied.');
            $this->redirect('/teacher/courses');
        }

        $materials = $this->materialModel->getByTeacher($teacherId, $id);
        foreach ($materials as $mat) {
            FileUpload::delete((string) $mat['file_path']);
        }

        FileUpload::deleteCourseCover((string) ($course['thumbnail_path'] ?? ''));
        $this->courseModel->deleteById($id);
        $this->logActivity('course_deleted', 'courses', $id, 'Deleted course: ' . $course['course_code']);
        Auth::setFlash('info', 'Course "' . $course['title'] . '" has been deleted.');
        $this->redirect('/teacher/courses');
    }

    /**
     * Manage Lessons (GET /teacher/lessons)
     */
    public function lessons(): void
    {
        $teacherId = (int) Auth::id();
        $selectedCourse = (int) $this->query('course_id', 0);
        $editId = (int) $this->query('edit', 0);

        $courses = $this->courseModel->getByTeacher($teacherId);
        $lessons = $this->lessonModel->getByTeacher($teacherId, $selectedCourse);
        $editingLesson = $editId > 0 ? $this->lessonModel->findOwnedByTeacher($editId, $teacherId) : null;

        $this->view('teacher/lessons', [
            'pageTitle'      => 'Manage Lessons | ' . APP_NAME,
            'headerTitle'    => 'Lessons',
            'headerSubtitle' => 'Organize course lessons by module and preview access',
            'courses'        => $courses,
            'lessons'        => $lessons,
            'selectedCourse' => $selectedCourse,
            'editingLesson'  => $editingLesson,
        ], 'dashboard');
    }

    /**
     * Create or Update a Lesson (POST /teacher/lessons)
     */
    public function saveLesson(): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();

        $lessonId = (int) $this->post('lesson_id', 0);
        $courseId = (int) $this->post('course_id', 0);
        $title = (string) $this->post('title', '');
        $moduleCategory = (string) $this->post('module_category', '');
        $content = (string) $this->post('content', '');
        $sortOrder = max(1, (int) $this->post('sort_order', 1));
        $isPreview = $this->post('is_preview') === '1';
        $isPublished = $this->post('is_published') === '1';

        if ($this->courseModel->findOwnedByTeacher($courseId, $teacherId) === null) {
            Auth::setFlash('danger', 'Please select one of your valid courses.');
            $this->redirect('/teacher/lessons');
        }

        if (mb_strlen($title) < 2) {
            Auth::setFlash('danger', 'Lesson title must be at least 2 characters.');
            $this->redirect('/teacher/lessons?course_id=' . $courseId);
        }

        $payload = [
            'course_id'       => $courseId,
            'title'           => $title,
            'module_category' => $moduleCategory,
            'content'         => $content,
            'sort_order'      => $sortOrder,
            'is_preview'      => $isPreview,
            'is_published'    => $isPublished,
        ];

        if ($lessonId > 0) {
            if ($this->lessonModel->findOwnedByTeacher($lessonId, $teacherId) === null) {
                Auth::setFlash('danger', 'Lesson not found or access denied.');
                $this->redirect('/teacher/lessons');
            }
            $this->lessonModel->updateLesson($lessonId, $payload);
            $this->logActivity('lesson_updated', 'lessons', $lessonId, 'Updated lesson: ' . $title);
            Auth::setFlash('success', 'Lesson updated successfully.');
        } else {
            $newId = $this->lessonModel->createLesson($payload);
            $this->logActivity('lesson_created', 'lessons', $newId, 'Created lesson: ' . $title);
            Auth::setFlash('success', 'Lesson "' . $title . '" added.');
        }

        $this->redirect('/teacher/lessons?course_id=' . $courseId);
    }

    /**
     * Delete Lesson (POST /teacher/lessons/{id}/delete)
     */
    public function deleteLesson(int $id): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();
        $lesson = $this->lessonModel->findOwnedByTeacher($id, $teacherId);

        if ($lesson === null) {
            Auth::setFlash('danger', 'Lesson not found or access denied.');
            $this->redirect('/teacher/lessons');
        }

        $this->lessonModel->deleteById($id);
        $this->logActivity('lesson_deleted', 'lessons', $id, 'Deleted lesson: ' . $lesson['title']);
        Auth::setFlash('info', 'Lesson deleted.');
        $this->redirect('/teacher/lessons?course_id=' . (int) $lesson['course_id']);
    }

    /**
     * Upload & Manage Learning Materials (GET /teacher/materials)
     */
    public function materials(): void
    {
        $teacherId = (int) Auth::id();
        $selectedCourse = (int) $this->query('course_id', 0);

        $courses = $this->courseModel->getByTeacher($teacherId);
        $lessons = $this->lessonModel->getByTeacher($teacherId, $selectedCourse);
        $materials = $this->materialModel->getByTeacher($teacherId, $selectedCourse);

        $this->view('teacher/materials', [
            'pageTitle'      => 'Learning Materials | ' . APP_NAME,
            'headerTitle'    => 'Learning Materials',
            'headerSubtitle' => 'Upload PDF, DOCX, PPTX, XLSX, and study resources',
            'courses'        => $courses,
            'lessons'        => $lessons,
            'materials'      => $materials,
            'selectedCourse' => $selectedCourse,
        ], 'dashboard');
    }

    /**
     * Upload Learning Material File (POST /teacher/materials)
     */
    public function uploadMaterial(): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();

        $courseId = (int) $this->post('course_id', 0);
        $lessonId = (int) $this->post('lesson_id', 0);
        $title = (string) $this->post('title', '');
        $description = (string) $this->post('description', '');
        $materialCategory = (string) $this->post('material_category', '');

        $course = $this->courseModel->findOwnedByTeacher($courseId, $teacherId);
        if ($course === null) {
            Auth::setFlash('danger', 'Please select a valid course you own.');
            $this->redirect('/teacher/materials');
        }

        if (mb_strlen($title) < 2) {
            Auth::setFlash('danger', 'Material title must be at least 2 characters.');
            $this->redirect('/teacher/materials?course_id=' . $courseId);
        }

        if ($lessonId > 0) {
            $lesson = $this->lessonModel->findOwnedByTeacher($lessonId, $teacherId);
            if ($lesson === null || (int) $lesson['course_id'] !== $courseId) {
                $lessonId = 0;
            }
        }

        $upload = FileUpload::upload(
            $_FILES['material_file'] ?? [],
            MATERIAL_UPLOAD_PATH,
            ALLOWED_MATERIAL_EXTENSIONS,
            MAX_MATERIAL_SIZE
        );

        if (!$upload['success']) {
            Auth::setFlash('danger', $upload['error']);
            $this->redirect('/teacher/materials?course_id=' . $courseId);
        }

        $materialId = $this->materialModel->createMaterial([
            'course_id'         => $courseId,
            'lesson_id'         => $lessonId > 0 ? $lessonId : null,
            'uploaded_by'       => $teacherId,
            'title'             => $title,
            'description'       => $description,
            'material_category' => $materialCategory,
            'file_name'         => $upload['original_name'],
            'stored_name'       => $upload['stored_name'],
            'file_path'         => $upload['file_path'],
            'file_type'         => $upload['extension'],
            'mime_type'         => $upload['mime_type'],
            'file_size'         => $upload['file_size'],
            'is_public_preview' => 0,
        ]);

        if ($course['status'] === 'published') {
            $this->notificationModel->notifyCourseStudents(
                $courseId,
                'New Study Resource Uploaded',
                'New material "' . $title . '" is now available in ' . $course['course_code'] . '.',
                'info',
                '/student/courses/' . $courseId
            );
        }

        $this->logActivity('material_uploaded', 'learning_materials', $materialId, 'Uploaded material: ' . $upload['original_name']);
        Auth::setFlash('success', 'Learning material uploaded successfully.');
        $this->redirect('/teacher/materials?course_id=' . $courseId);
    }

    /**
     * Delete Learning Material (POST /teacher/materials/{id}/delete)
     */
    public function deleteMaterial(int $id): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();
        $material = $this->materialModel->findOwnedByTeacher($id, $teacherId);

        if ($material === null) {
            Auth::setFlash('danger', 'Learning material not found or access denied.');
            $this->redirect('/teacher/materials');
        }

        FileUpload::delete((string) $material['file_path']);
        $this->materialModel->deleteById($id);

        $this->logActivity('material_deleted', 'learning_materials', $id, 'Deleted material: ' . $material['title']);
        Auth::setFlash('info', 'Learning material removed.');
        $this->redirect('/teacher/materials?course_id=' . (int) $material['course_id']);
    }

    /**
     * Assignment Management (GET /teacher/assignments)
     */
    public function assignments(): void
    {
        $teacherId = (int) Auth::id();
        $selectedCourse = (int) $this->query('course_id', 0);
        $editId = (int) $this->query('edit', 0);

        $courses = $this->courseModel->getByTeacher($teacherId);
        $lessons = $this->lessonModel->getByTeacher($teacherId, $selectedCourse);
        $assignments = $this->assignmentModel->getByTeacher($teacherId, $selectedCourse);
        $editingAssignment = $editId > 0 ? $this->assignmentModel->findOwnedByTeacher($editId, $teacherId) : null;

        $this->view('teacher/assignments', [
            'pageTitle'         => 'Assignments | ' . APP_NAME,
            'headerTitle'       => 'Assignments',
            'headerSubtitle'    => 'Create coursework tasks and configure deadlines',
            'courses'           => $courses,
            'lessons'           => $lessons,
            'assignments'       => $assignments,
            'selectedCourse'    => $selectedCourse,
            'editingAssignment' => $editingAssignment,
        ], 'dashboard');
    }

    /**
     * Create or Update Assignment (POST /teacher/assignments)
     */
    public function saveAssignment(): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();

        $assignmentId = (int) $this->post('assignment_id', 0);
        $courseId = (int) $this->post('course_id', 0);
        $lessonId = (int) $this->post('lesson_id', 0);
        $title = (string) $this->post('title', '');
        $instructions = (string) $this->post('instructions', '');
        $maxScore = (float) $this->post('max_score', 100);
        $dueDateRaw = (string) $this->post('due_date', '');
        $allowLate = $this->post('allow_late') === '1';
        $status = (string) $this->post('status', 'published');

        $course = $this->courseModel->findOwnedByTeacher($courseId, $teacherId);
        if ($course === null) {
            Auth::setFlash('danger', 'Please select a valid course you own.');
            $this->redirect('/teacher/assignments');
        }

        $dueTimestamp = strtotime($dueDateRaw);
        if (mb_strlen($title) < 2 || mb_strlen($instructions) < 5 || $maxScore <= 0 || $dueTimestamp === false) {
            Auth::setFlash('danger', 'Please provide a valid title, instructions, positive max score, and due date.');
            $this->redirect('/teacher/assignments?course_id=' . $courseId);
        }

        if (!in_array($status, ['draft', 'published', 'closed'], true)) {
            $status = 'published';
        }

        if ($lessonId > 0) {
            $lesson = $this->lessonModel->findOwnedByTeacher($lessonId, $teacherId);
            if ($lesson === null || (int) $lesson['course_id'] !== $courseId) {
                $lessonId = 0;
            }
        }

        $payload = [
            'course_id'    => $courseId,
            'lesson_id'    => $lessonId > 0 ? $lessonId : null,
            'created_by'   => $teacherId,
            'title'        => $title,
            'instructions' => $instructions,
            'max_score'    => $maxScore,
            'due_date'     => date('Y-m-d H:i:s', $dueTimestamp),
            'allow_late'   => $allowLate,
            'status'       => $status,
        ];

        if ($assignmentId > 0) {
            if ($this->assignmentModel->findOwnedByTeacher($assignmentId, $teacherId) === null) {
                Auth::setFlash('danger', 'Assignment not found or access denied.');
                $this->redirect('/teacher/assignments');
            }
            $this->assignmentModel->updateAssignment($assignmentId, $payload);
            $this->logActivity('assignment_updated', 'assignments', $assignmentId, 'Updated assignment: ' . $title);
            Auth::setFlash('success', 'Assignment updated.');
        } else {
            $newId = $this->assignmentModel->createAssignment($payload);
            if ($status === 'published' && $course['status'] === 'published') {
                $this->notificationModel->notifyCourseStudents(
                    $courseId,
                    'New Assignment Posted',
                    'Assignment "' . $title . '" is due on ' . date('M d, Y g:i A', $dueTimestamp) . '.',
                    'assignment',
                    '/student/assignments/' . $newId . '/submit'
                );
            }
            $this->logActivity('assignment_created', 'assignments', $newId, 'Created assignment: ' . $title);
            Auth::setFlash('success', 'Assignment "' . $title . '" published.');
        }

        $this->redirect('/teacher/assignments?course_id=' . $courseId);
    }

    /**
     * Delete Assignment (POST /teacher/assignments/{id}/delete)
     */
    public function deleteAssignment(int $id): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();
        $assignment = $this->assignmentModel->findOwnedByTeacher($id, $teacherId);

        if ($assignment === null) {
            Auth::setFlash('danger', 'Assignment not found or access denied.');
            $this->redirect('/teacher/assignments');
        }

        $this->assignmentModel->deleteById($id);
        $this->logActivity('assignment_deleted', 'assignments', $id, 'Deleted assignment: ' . $assignment['title']);
        Auth::setFlash('info', 'Assignment deleted.');
        $this->redirect('/teacher/assignments');
    }

    /**
     * Student Submissions Review (GET /teacher/submissions)
     */
    public function submissions(): void
    {
        $teacherId = (int) Auth::id();
        $selectedCourse = (int) $this->query('course_id', 0);
        $statusFilter = (string) $this->query('status', 'all');
        if (!in_array($statusFilter, ['all', 'pending', 'graded'], true)) {
            $statusFilter = 'all';
        }

        $courses = $this->courseModel->getByTeacher($teacherId);
        $submissions = $this->assignmentModel->getSubmissionsForTeacher($teacherId, $selectedCourse, $statusFilter);

        $this->view('teacher/submissions', [
            'pageTitle'      => 'Submissions | ' . APP_NAME,
            'headerTitle'    => 'Student Submissions',
            'headerSubtitle' => 'Download and evaluate uploaded coursework',
            'courses'        => $courses,
            'submissions'    => $submissions,
            'selectedCourse' => $selectedCourse,
            'statusFilter'   => $statusFilter,
        ], 'dashboard');
    }

    /**
     * Show Grade & Feedback Form for a Submission (GET /teacher/submissions/{id}/grade)
     */
    public function showGradeSubmission(int $id): void
    {
        $teacherId = (int) Auth::id();
        $submission = $this->assignmentModel->findSubmissionForTeacher($id, $teacherId);

        if ($submission === null) {
            Auth::setFlash('danger', 'Submission not found or access denied.');
            $this->redirect('/teacher/submissions');
        }

        $this->view('teacher/grade-submission', [
            'pageTitle'   => 'Evaluate Submission | ' . APP_NAME,
            'headerTitle' => 'Evaluate & Grade Submission',
            'submission'  => $submission,
        ], 'dashboard');
    }

    /**
     * Save Grade & Feedback for a Submission (POST /teacher/submissions/{id}/grade)
     */
    public function gradeSubmission(int $id): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();
        $submission = $this->assignmentModel->findSubmissionForTeacher($id, $teacherId);

        if ($submission === null) {
            Auth::setFlash('danger', 'Submission not found or access denied.');
            $this->redirect('/teacher/submissions');
        }

        $scoreRaw = (string) $this->post('score', '');
        $feedback = (string) $this->post('feedback', '');
        $maxScore = (float) $submission['max_score'];

        if (!is_numeric($scoreRaw)) {
            Auth::setFlash('danger', 'Please enter a valid numeric score.');
            $this->redirect('/teacher/submissions/' . $id . '/grade');
        }

        $score = (float) $scoreRaw;
        if ($score < 0 || $score > $maxScore) {
            Auth::setFlash('danger', 'Score must be between 0 and ' . $maxScore . '.');
            $this->redirect('/teacher/submissions/' . $id . '/grade');
        }

        $this->assignmentModel->saveGrade($id, $teacherId, $score, $feedback);

        $this->notificationModel->createNotification(
            (int) $submission['student_id'],
            'Assignment Graded',
            'Your submission for "' . $submission['assignment_title'] . '" received ' . $score . ' / ' . $maxScore . '.',
            'grade',
            '/student/grades'
        );

        $this->logActivity('submission_graded', 'assignment_submissions', $id, 'Graded submission ID ' . $id . ' with score ' . $score);
        Auth::setFlash('success', 'Grade and feedback saved.');
        $this->redirect('/teacher/submissions');
    }

    /**
     * Enrolled Students & Performance Tracking (GET /teacher/students)
     */
    public function students(): void
    {
        $teacherId = (int) Auth::id();
        $selectedCourse = (int) $this->query('course_id', 0);

        $courses = $this->courseModel->getByTeacher($teacherId);
        $students = $this->courseModel->getEnrolledStudentsForTeacher($teacherId, $selectedCourse);

        $this->view('teacher/students', [
            'pageTitle'      => 'Enrolled Students | ' . APP_NAME,
            'headerTitle'    => 'Enrolled Students',
            'headerSubtitle' => 'Monitor student lesson progress and average grades',
            'courses'        => $courses,
            'students'       => $students,
            'selectedCourse' => $selectedCourse,
        ], 'dashboard');
    }

    /**
     * Grades & Feedback Ledger (GET /teacher/grades)
     */
    public function grades(): void
    {
        $teacherId = (int) Auth::id();
        $selectedCourse = (int) $this->query('course_id', 0);

        $courses = $this->courseModel->getByTeacher($teacherId);
        $grades = $this->assignmentModel->getGradesForTeacher($teacherId, $selectedCourse);

        $this->view('teacher/grades', [
            'pageTitle'      => 'Grades & Feedback | ' . APP_NAME,
            'headerTitle'    => 'Grades & Feedback',
            'headerSubtitle' => 'Review evaluated scores and written remarks',
            'courses'        => $courses,
            'grades'         => $grades,
            'selectedCourse' => $selectedCourse,
        ], 'dashboard');
    }

    /**
     * Teacher Announcements (GET /teacher/announcements)
     */
    public function announcements(): void
    {
        $teacherId = (int) Auth::id();
        $courses = $this->courseModel->getByTeacher($teacherId);
        $announcements = $this->announcementModel->getByAuthor($teacherId);

        $this->view('teacher/announcements', [
            'pageTitle'      => 'Announcements | ' . APP_NAME,
            'headerTitle'    => 'Reports & Announcements',
            'headerSubtitle' => 'Publish course notices and student updates',
            'courses'        => $courses,
            'announcements'  => $announcements,
        ], 'dashboard');
    }

    /**
     * Publish Teacher Announcement (POST /teacher/announcements)
     */
    public function createAnnouncement(): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();

        $title = (string) $this->post('title', '');
        $content = (string) $this->post('content', '');
        $audience = (string) $this->post('audience', 'course');
        $courseId = (int) $this->post('course_id', 0);
        $isPinned = $this->post('is_pinned') === '1';

        if (!in_array($audience, ['course', 'public', 'students'], true)) {
            $audience = 'course';
        }

        if (mb_strlen($title) < 3 || mb_strlen($content) < 5) {
            Auth::setFlash('danger', 'Please provide both a title and announcement message.');
            $this->redirect('/teacher/announcements');
        }

        if ($audience === 'course') {
            if ($this->courseModel->findOwnedByTeacher($courseId, $teacherId) === null) {
                Auth::setFlash('danger', 'Please select one of your courses for a course-specific announcement.');
                $this->redirect('/teacher/announcements');
            }
        } else {
            $courseId = 0;
        }

        $annId = $this->announcementModel->createAnnouncement([
            'author_id' => $teacherId,
            'course_id' => $courseId > 0 ? $courseId : null,
            'title'     => $title,
            'content'   => $content,
            'audience'  => $audience,
            'is_pinned' => $isPinned,
        ]);

        if ($courseId > 0) {
            $this->notificationModel->notifyCourseStudents(
                $courseId,
                'Course Announcement: ' . $title,
                mb_strimwidth($content, 0, 140, '...'),
                'announcement',
                '/student/courses/' . $courseId
            );
        }

        $this->logActivity('announcement_created', 'announcements', $annId, 'Teacher posted announcement: ' . $title);
        Auth::setFlash('success', 'Announcement published.');
        $this->redirect('/teacher/announcements');
    }

    /**
     * Delete Teacher Announcement (POST /teacher/announcements/{id}/delete)
     */
    public function deleteAnnouncement(int $id): void
    {
        $this->requireCsrf();
        $teacherId = (int) Auth::id();
        $ann = $this->announcementModel->find($id);

        if ($ann === null || (int) $ann['author_id'] !== $teacherId) {
            Auth::setFlash('danger', 'Announcement not found or access denied.');
            $this->redirect('/teacher/announcements');
        }

        $this->announcementModel->deleteById($id);
        $this->logActivity('announcement_deleted', 'announcements', $id, 'Deleted announcement: ' . $ann['title']);
        Auth::setFlash('info', 'Announcement deleted.');
        $this->redirect('/teacher/announcements');
    }

    /**
     * Teacher Profile & Security Settings (GET /teacher/profile)
     */
    public function profile(): void
    {
        $profile = $this->userModel->findWithProfile((int) Auth::id());

        $this->view('teacher/profile', [
            'pageTitle'      => 'Profile | ' . APP_NAME,
            'headerTitle'    => 'Profile',
            'headerSubtitle' => 'Manage your faculty profile, photo, and password',
            'profile'        => $profile,
        ], 'dashboard');
    }

    /**
     * Update Teacher Profile & Avatar (POST /teacher/profile)
     */
    public function updateProfile(): void
    {
        $this->requireCsrf();
        $userId = (int) Auth::id();

        $firstName = (string) $this->post('first_name', '');
        $lastName = (string) $this->post('last_name', '');
        $employeeId = (string) $this->post('student_or_employee_id', '');
        $department = (string) $this->post('department', '');
        $phone = (string) $this->post('phone', '');
        $bio = (string) $this->post('bio', '');

        if (mb_strlen($firstName) < 2 || mb_strlen($lastName) < 2) {
            Auth::setFlash('danger', 'First and last name must each be at least 2 characters.');
            $this->redirect('/teacher/profile');
        }

        if ($employeeId !== '' && $this->userModel->idNumberExists($employeeId, $userId)) {
            Auth::setFlash('danger', 'That Employee ID number is already registered to another user.');
            $this->redirect('/teacher/profile');
        }

        $currentUser = $this->userModel->findWithProfile($userId);

        if (isset($_FILES['avatar']) && (int) ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = FileUpload::uploadProfileImage($_FILES['avatar']);

            if (!$upload['success']) {
                Auth::setFlash('danger', $upload['error']);
                $this->redirect('/teacher/profile');
            }

            if (!empty($currentUser['avatar_path'])) {
                FileUpload::deleteProfileImage((string) $currentUser['avatar_path']);
            }

            $this->userModel->updateAvatar($userId, $upload['file_path']);
        }

        $this->userModel->updateProfile($userId, [
            'first_name'             => $firstName,
            'last_name'              => $lastName,
            'student_or_employee_id' => $employeeId,
            'department'             => $department,
            'phone'                  => $phone,
            'bio'                    => $bio,
        ]);

        $updated = $this->userModel->findWithProfile($userId);
        if ($updated !== null) {
            Auth::refreshUser($updated);
        }

        $this->logActivity('profile_updated', 'user_profiles', $userId, 'Teacher updated profile.');
        Auth::setFlash('success', 'Teacher profile updated successfully.');
        $this->redirect('/teacher/profile');
    }

    /**
     * Update Teacher Account Password (POST /teacher/profile/password)
     */
    public function updatePassword(): void
    {
        $this->requireCsrf();
        $userId = (int) Auth::id();

        $currentPassword = $this->rawPost('current_password');
        $newPassword = $this->rawPost('new_password');
        $confirmPassword = $this->rawPost('confirm_password');

        $userRow = $this->userModel->find($userId);
        if ($userRow === null || !password_verify($currentPassword, (string) $userRow['password_hash'])) {
            Auth::setFlash('danger', 'Current password is incorrect.');
            $this->redirect('/teacher/profile');
        }

        if (strlen($newPassword) < 8 || $newPassword !== $confirmPassword) {
            Auth::setFlash('danger', 'New password must be at least 8 characters and match confirmation.');
            $this->redirect('/teacher/profile');
        }

        $this->userModel->updatePassword($userId, $newPassword);
        $this->logActivity('password_changed', 'users', $userId, 'Teacher changed account password.');
        Auth::setFlash('success', 'Your password has been updated.');
        $this->redirect('/teacher/profile');
    }

    /**
     * Validate course create/edit form inputs.
     */
    private function validateCourseInput(
        string $courseCode,
        string $title,
        int $categoryId,
        string $shortDesc,
        string $description,
        string $status,
        ?int $excludeCourseId = null
    ): array {
        $errors = [];

        if (mb_strlen($courseCode) < 2 || mb_strlen($courseCode) > 30) {
            $errors[] = 'Course code must be between 2 and 30 characters.';
        } elseif ($this->courseModel->courseCodeExists($courseCode, $excludeCourseId)) {
            $errors[] = 'That course code is already in use.';
        }

        if (mb_strlen($title) < 3 || mb_strlen($title) > 180) {
            $errors[] = 'Course title must be between 3 and 180 characters.';
        }

        if ($categoryId <= 0) {
            $errors[] = 'Please select a valid category.';
        }

        if (mb_strlen($shortDesc) < 10 || mb_strlen($shortDesc) > 300) {
            $errors[] = 'Short summary must be between 10 and 300 characters.';
        }

        if (mb_strlen($description) < 15) {
            $errors[] = 'Full description must be at least 15 characters.';
        }

        if (!in_array($status, ['draft', 'published', 'archived'], true)) {
            $errors[] = 'Invalid course status.';
        }

        return $errors;
    }
}
