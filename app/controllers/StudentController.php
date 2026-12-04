<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Student Module Controller
 * Handles student dashboard, enrollment, learning materials, assignments,
 * submissions, grades, notifications, profile, and account settings.
 */
class StudentController extends Controller
{
    private Course $courseModel;
    private Enrollment $enrollmentModel;
    private Assignment $assignmentModel;
    private Announcement $announcementModel;
    private Notification $notificationModel;
    private User $userModel;

    public function __construct()
    {
        Auth::requireAuth();

        $this->courseModel = new Course();
        $this->enrollmentModel = new Enrollment();
        $this->assignmentModel = new Assignment();
        $this->announcementModel = new Announcement();
        $this->notificationModel = new Notification();
        $this->userModel = new User();
    }

    /**
     * Student Overview Dashboard (GET /student/dashboard)
     */
    public function dashboard(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();
        $authUser = Auth::user();
        $firstName = (string) ($authUser['first_name'] ?? 'Student');

        $stats = $this->enrollmentModel->getStudentOverviewStats($studentId);
        $allEnrolled = $this->enrollmentModel->getStudentCourses($studentId);
        $recentMaterials = array_slice($this->enrollmentModel->getStudentMaterials($studentId), 0, 5);
        $pendingAssignments = array_slice($this->assignmentModel->getStudentAssignments($studentId, 0, 'pending'), 0, 5);
        $recentNotifications = array_slice($this->notificationModel->getForUser($studentId, 5), 0, 4);
        $announcements = $this->announcementModel->getForStudent($studentId, 3);

        $this->renderStudentView('student/dashboard', [
            'pageTitle'           => 'Student Dashboard | ' . APP_NAME,
            'headerTitle'         => 'Hello, ' . $firstName . '!',
            'headerSubtitle'      => 'Here is your academic overview and learning progress',
            'stats'               => $stats,
            'chartCourses'        => array_slice($allEnrolled, 0, 6),
            'enrolledCourses'     => array_slice($allEnrolled, 0, 4),
            'recentMaterials'     => $recentMaterials,
            'pendingAssignments'  => $pendingAssignments,
            'recentNotifications' => $recentNotifications,
            'announcements'       => $announcements,
        ]);
    }

    /**
     * My Enrolled Courses (GET /student/courses)
     */
    public function courses(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $courses = $this->enrollmentModel->getStudentCourses($studentId);

        $this->renderStudentView('student/courses', [
            'pageTitle'      => 'My Enrollments | ' . APP_NAME,
            'headerTitle'    => 'My Enrollments',
            'headerSubtitle' => 'Manage your enrolled courses and track lesson completion',
            'courses'        => $courses,
        ]);
    }

    /**
     * Course Workspace: Lessons, Progress, Materials & Assignments (GET /student/courses/{id})
     */
    public function courseWorkspace(int $id): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $enrollment = $this->enrollmentModel->findEnrollment($id, $studentId);
        if ($enrollment === null || $enrollment['status'] === 'dropped') {
            Auth::setFlash('warning', 'You must be enrolled in this course to open its workspace.');
            $this->redirect('/student/browse');
        }

        $course = Database::getInstance()->fetch(
            'SELECT c.*, cat.name AS category_name,
                    up.first_name AS teacher_first_name, up.last_name AS teacher_last_name
             FROM courses c
             INNER JOIN course_categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = c.teacher_id
             LEFT JOIN user_profiles up ON up.user_id = u.id
             WHERE c.id = :id AND c.status = \'published\'
             LIMIT 1',
            ['id' => $id]
        );

        if ($course === null) {
            Auth::setFlash('danger', 'This course is no longer available.');
            $this->redirect('/student/courses');
        }

        $lessons = $this->enrollmentModel->getCourseLessonsWithProgress($id, $studentId);
        $materials = $this->courseModel->getCourseMaterials($id);
        $assignments = $this->assignmentModel->getCourseAssignmentsForStudent($id, $studentId);

        $this->renderStudentView('student/course-view', [
            'pageTitle'   => $course['title'] . ' | ' . APP_NAME,
            'headerTitle' => $course['course_code'] . ' — ' . $course['title'],
            'course'      => $course,
            'enrollment'  => $enrollment,
            'lessons'     => $lessons,
            'materials'   => $materials,
            'assignments' => $assignments,
        ]);
    }

    /**
     * Toggle Lesson Completion for Progress Tracking (POST /student/courses/{id}/lessons/{lessonId}/toggle)
     */
    public function toggleLesson(int $id, int $lessonId): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $studentId = (int) Auth::id();

        $enrollment = $this->enrollmentModel->findEnrollment($id, $studentId);
        if ($enrollment === null || $enrollment['status'] === 'dropped') {
            Auth::setFlash('danger', 'Enrollment record not found.');
            $this->redirect('/student/courses');
        }

        $lesson = Database::getInstance()->fetch(
            'SELECT id, title FROM lessons WHERE id = :lesson_id AND course_id = :course_id AND is_published = 1 LIMIT 1',
            ['lesson_id' => $lessonId, 'course_id' => $id]
        );

        if ($lesson === null) {
            Auth::setFlash('danger', 'Lesson not found in this course.');
            $this->redirect('/student/courses/' . $id);
        }

        $newProgress = $this->enrollmentModel->toggleLessonCompletion($id, $lessonId, $studentId);
        $this->logActivity('lesson_progress_updated', 'lessons', $lessonId, 'Updated progress to ' . $newProgress . '%');

        Auth::setFlash('success', 'Course progress updated (' . $newProgress . '%).');
        $this->redirect('/student/courses/' . $id);
    }

    /**
     * Browse Available Courses Inside Student Dashboard (GET /student/browse)
     */
    public function browse(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $search = (string) $this->query('q', '');
        $categorySlug = (string) $this->query('category', '');
        $page = max(1, (int) $this->query('page', 1));

        $total = $this->courseModel->countPublicCourses($search, $categorySlug);
        $pagination = paginate_meta($total, $page, ITEMS_PER_PAGE);

        $courses = $this->enrollmentModel->getBrowseCoursesForStudent(
            $studentId,
            $search,
            $categorySlug,
            $pagination['per_page'],
            $pagination['offset']
        );

        $categories = $this->courseModel->getActiveCategories();

        $this->renderStudentView('student/browse', [
            'pageTitle'      => 'Courses | ' . APP_NAME,
            'headerTitle'    => 'Courses Catalog',
            'headerSubtitle' => 'Discover available courses and enroll',
            'courses'        => $courses,
            'categories'     => $categories,
            'search'         => $search,
            'categorySlug'   => $categorySlug,
            'pagination'     => $pagination,
        ]);
    }

    /**
     * Enroll in a Course (POST /student/enroll)
     */
    public function enroll(): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $studentId = (int) Auth::id();
        $courseId = (int) $this->post('course_id', 0);

        $course = Database::getInstance()->fetch(
            'SELECT id, title, course_code FROM courses WHERE id = :id AND status = \'published\' LIMIT 1',
            ['id' => $courseId]
        );

        if ($course === null) {
            Auth::setFlash('danger', 'The selected course is unavailable for enrollment.');
            $this->redirect('/student/browse');
        }

        $enrolled = $this->enrollmentModel->enrollStudent($courseId, $studentId);
        if ($enrolled) {
            $this->notificationModel->createNotification(
                $studentId,
                'Course Enrollment Confirmed',
                'You are now enrolled in ' . $course['course_code'] . ' - ' . $course['title'] . '.',
                'success',
                '/student/courses/' . $courseId
            );
            $this->logActivity('course_enrolled', 'courses', $courseId, 'Student enrolled in ' . $course['course_code']);
            Auth::setFlash('success', 'Successfully enrolled in ' . $course['title'] . '!');
        } else {
            Auth::setFlash('info', 'You are already enrolled in this course.');
        }

        $this->redirect('/student/courses/' . $courseId);
    }

    /**
     * Drop an Enrolled Course (POST /student/courses/{id}/drop)
     */
    public function dropCourse(int $id): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $studentId = (int) Auth::id();

        if ($this->enrollmentModel->dropCourse($id, $studentId)) {
            $this->logActivity('course_dropped', 'courses', $id, 'Student dropped course ID ' . $id);
            Auth::setFlash('info', 'You have dropped the course.');
        } else {
            Auth::setFlash('warning', 'Active enrollment not found.');
        }

        $this->redirect('/student/courses');
    }

    /**
     * Learning Materials Library for Enrolled Courses (GET /student/materials)
     */
    public function materials(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $courseId = (int) $this->query('course_id', 0);
        $search = (string) $this->query('q', '');

        $enrolledCourses = $this->enrollmentModel->getStudentCourses($studentId);
        $materials = $this->enrollmentModel->getStudentMaterials($studentId, $courseId, $search);

        $this->renderStudentView('student/materials', [
            'pageTitle'       => 'Learning Materials | ' . APP_NAME,
            'headerTitle'     => 'Learning Materials',
            'headerSubtitle'  => 'Access and download authorized course study resources',
            'materials'       => $materials,
            'enrolledCourses' => $enrolledCourses,
            'selectedCourse'  => $courseId,
            'search'          => $search,
        ]);
    }

    /**
     * Student Assignments List (GET /student/assignments)
     */
    public function assignments(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $courseId = (int) $this->query('course_id', 0);
        $filter = (string) $this->query('status', 'all');
        if (!in_array($filter, ['all', 'pending', 'submitted', 'graded'], true)) {
            $filter = 'all';
        }

        $enrolledCourses = $this->enrollmentModel->getStudentCourses($studentId);
        $assignments = $this->assignmentModel->getStudentAssignments($studentId, $courseId, $filter);

        $this->renderStudentView('student/assignments', [
            'pageTitle'       => 'Assignments | ' . APP_NAME,
            'headerTitle'     => 'Assignments',
            'headerSubtitle'  => 'View deadlines and submit your coursework',
            'assignments'     => $assignments,
            'enrolledCourses' => $enrolledCourses,
            'selectedCourse'  => $courseId,
            'selectedFilter'  => $filter,
        ]);
    }

    /**
     * Show Assignment Submission Page (GET /student/assignments/{id}/submit)
     */
    public function showSubmitAssignment(int $id): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $assignment = $this->assignmentModel->findForStudent($id, $studentId);
        if ($assignment === null) {
            Auth::setFlash('danger', 'Assignment not found or you are not enrolled in its course.');
            $this->redirect('/student/assignments');
        }

        $isPastDue = strtotime((string) $assignment['due_date']) < time();
        $isClosed = ($assignment['status'] === 'closed') || ($isPastDue && (int) $assignment['allow_late'] === 0);
        $isGraded = (($assignment['submission_status'] ?? '') === 'graded');

        $this->renderStudentView('student/assignment-submit', [
            'pageTitle'   => 'Submit Assignment | ' . APP_NAME,
            'headerTitle' => 'Assignment Submission',
            'assignment'  => $assignment,
            'isPastDue'   => $isPastDue,
            'canSubmit'   => !$isClosed && !$isGraded,
            'isGraded'    => $isGraded,
        ]);
    }

    /**
     * Process Assignment Submission Upload (POST /student/assignments/{id}/submit)
     */
    public function submitAssignment(int $id): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $studentId = (int) Auth::id();

        $assignment = $this->assignmentModel->findForStudent($id, $studentId);
        if ($assignment === null) {
            Auth::setFlash('danger', 'Assignment not found or access denied.');
            $this->redirect('/student/assignments');
        }

        $isPastDue = strtotime((string) $assignment['due_date']) < time();
        $isClosed = ($assignment['status'] === 'closed') || ($isPastDue && (int) $assignment['allow_late'] === 0);
        $isGraded = (($assignment['submission_status'] ?? '') === 'graded');

        if ($isGraded) {
            Auth::setFlash('warning', 'This assignment has already been graded and can no longer be modified.');
            $this->redirect('/student/assignments/' . $id . '/submit');
        }

        if ($isClosed) {
            Auth::setFlash('danger', 'The deadline for this assignment has passed and late submissions are not permitted.');
            $this->redirect('/student/assignments/' . $id . '/submit');
        }

        $submissionText = (string) $this->post('submission_text', '');
        $hasFile = isset($_FILES['submission_file']) && (int) ($_FILES['submission_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if (trim($submissionText) === '' && !$hasFile && empty($assignment['submission_file_path'])) {
            Auth::setFlash('danger', 'Please provide written notes or attach a submission file.');
            $this->redirect('/student/assignments/' . $id . '/submit');
        }

        $uploadedFile = null;
        if ($hasFile) {
            $uploadResult = FileUpload::upload(
                $_FILES['submission_file'],
                SUBMISSION_UPLOAD_PATH,
                ALLOWED_SUBMISSION_EXTENSIONS,
                MAX_SUBMISSION_SIZE
            );

            if (!$uploadResult['success']) {
                Auth::setFlash('danger', $uploadResult['error']);
                $this->redirect('/student/assignments/' . $id . '/submit');
            }

            $uploadedFile = $uploadResult;

            if (!empty($assignment['submission_file_path'])) {
                FileUpload::delete((string) $assignment['submission_file_path']);
            }
        }

        $submissionId = $this->assignmentModel->saveStudentSubmission(
            $id,
            $studentId,
            $submissionText,
            $uploadedFile,
            $isPastDue
        );

        $authUser = Auth::user();
        $studentName = trim(($authUser['first_name'] ?? 'Student') . ' ' . ($authUser['last_name'] ?? ''));
        $this->notificationModel->createNotification(
            (int) $assignment['teacher_id'],
            'New Assignment Submission',
            $studentName . ' submitted work for "' . $assignment['title'] . '".',
            'assignment',
            '/teacher/submissions'
        );

        $this->logActivity('assignment_submitted', 'assignment_submissions', $submissionId, 'Submitted assignment ID ' . $id);
        Auth::setFlash('success', 'Your assignment submission has been recorded.');
        $this->redirect('/student/submissions');
    }

    /**
     * Assignment Submissions History (GET /student/submissions)
     */
    public function submissions(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $submissions = $this->assignmentModel->getStudentSubmissions($studentId);

        $this->renderStudentView('student/submissions', [
            'pageTitle'      => 'Submissions | ' . APP_NAME,
            'headerTitle'    => 'Submissions',
            'headerSubtitle' => 'Review your uploaded assignment files and status',
            'submissions'    => $submissions,
        ]);
    }

    /**
     * Grades and Teacher Feedback (GET /student/grades)
     */
    public function grades(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $grades = $this->assignmentModel->getStudentGrades($studentId);
        $stats = $this->enrollmentModel->getStudentOverviewStats($studentId);

        $this->renderStudentView('student/grades', [
            'pageTitle'      => 'Grades | ' . APP_NAME,
            'headerTitle'    => 'Grades & Feedback',
            'headerSubtitle' => 'Monitor your academic scores and instructor remarks',
            'grades'         => $grades,
            'stats'          => $stats,
        ]);
    }

    /**
     * Student Notifications (GET /student/notifications)
     */
    public function notifications(): void
    {
        Auth::requireRole('student');
        $studentId = (int) Auth::id();

        $notifications = $this->notificationModel->getForUser($studentId, 50);

        $this->renderStudentView('student/notifications', [
            'pageTitle'      => 'Notifications | ' . APP_NAME,
            'headerTitle'    => 'Notifications',
            'headerSubtitle' => 'Recent academic updates and grading alerts',
            'notifications'  => $notifications,
        ]);
    }

    /**
     * Mark Single Notification as Read (POST /student/notifications/{id}/read)
     */
    public function markNotificationRead(int $id): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $this->notificationModel->markAsRead($id, (int) Auth::id());
        $this->redirect('/student/notifications');
    }

    /**
     * Mark All Notifications as Read (POST /student/notifications/read-all)
     */
    public function markAllNotificationsRead(): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $this->notificationModel->markAllAsRead((int) Auth::id());
        Auth::setFlash('success', 'All notifications marked as read.');
        $this->redirect('/student/notifications');
    }

    /**
     * My Profile Page (GET /student/profile)
     */
    public function profile(): void
    {
        Auth::requireRole('student');
        $profile = $this->userModel->findWithProfile((int) Auth::id());

        $this->renderStudentView('student/profile', [
            'pageTitle'      => 'Profile | ' . APP_NAME,
            'headerTitle'    => 'Profile',
            'headerSubtitle' => 'Manage your personal details and profile picture',
            'profile'        => $profile,
        ]);
    }

    /**
     * Update Profile & Profile Picture (POST /student/profile)
     */
    public function updateProfile(): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $userId = (int) Auth::id();

        $firstName = (string) $this->post('first_name', '');
        $lastName = (string) $this->post('last_name', '');
        $studentIdNumber = (string) $this->post('student_or_employee_id', '');
        $department = (string) $this->post('department', '');
        $phone = (string) $this->post('phone', '');
        $bio = (string) $this->post('bio', '');

        if (mb_strlen($firstName) < 2 || mb_strlen($lastName) < 2) {
            Auth::setFlash('danger', 'First name and last name must each be at least 2 characters.');
            $this->redirect('/student/profile');
        }

        if ($studentIdNumber !== '' && $this->userModel->idNumberExists($studentIdNumber, $userId)) {
            Auth::setFlash('danger', 'That Student ID number is already used by another account.');
            $this->redirect('/student/profile');
        }

        $currentUser = $this->userModel->findWithProfile($userId);

        if (isset($_FILES['avatar']) && (int) ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = FileUpload::uploadProfileImage($_FILES['avatar']);

            if (!$upload['success']) {
                Auth::setFlash('danger', $upload['error']);
                $this->redirect('/student/profile');
            }

            if (!empty($currentUser['avatar_path'])) {
                FileUpload::deleteProfileImage((string) $currentUser['avatar_path']);
            }

            $this->userModel->updateAvatar($userId, $upload['file_path']);
        }

        $this->userModel->updateProfile($userId, [
            'first_name'             => $firstName,
            'last_name'              => $lastName,
            'student_or_employee_id' => $studentIdNumber,
            'department'             => $department,
            'phone'                  => $phone,
            'bio'                    => $bio,
        ]);

        $updatedUser = $this->userModel->findWithProfile($userId);
        if ($updatedUser !== null) {
            Auth::refreshUser($updatedUser);
        }

        $this->logActivity('profile_updated', 'user_profiles', $userId, 'Student updated personal profile.');
        Auth::setFlash('success', 'Your profile has been updated.');
        $this->redirect('/student/profile');
    }

    /**
     * Account Settings Page (GET /student/settings)
     */
    public function settings(): void
    {
        Auth::requireRole('student');
        $profile = $this->userModel->findWithProfile((int) Auth::id());

        $this->renderStudentView('student/settings', [
            'pageTitle'      => 'Settings | ' . APP_NAME,
            'headerTitle'    => 'Account Settings',
            'headerSubtitle' => 'Update your password and account security',
            'profile'        => $profile,
        ]);
    }

    /**
     * Update Account Password (POST /student/settings/password)
     */
    public function updatePassword(): void
    {
        Auth::requireRole('student');
        $this->requireCsrf();
        $userId = (int) Auth::id();

        $currentPassword = $this->rawPost('current_password');
        $newPassword = $this->rawPost('new_password');
        $confirmPassword = $this->rawPost('confirm_password');

        $userRow = $this->userModel->find($userId);
        if ($userRow === null || !password_verify($currentPassword, (string) $userRow['password_hash'])) {
            Auth::setFlash('danger', 'Current password is incorrect.');
            $this->redirect('/student/settings');
        }

        if (strlen($newPassword) < 8) {
            Auth::setFlash('danger', 'New password must be at least 8 characters long.');
            $this->redirect('/student/settings');
        }

        if ($newPassword !== $confirmPassword) {
            Auth::setFlash('danger', 'New password and confirmation do not match.');
            $this->redirect('/student/settings');
        }

        $this->userModel->updatePassword($userId, $newPassword);
        $this->logActivity('password_changed', 'users', $userId, 'Student changed account password.');
        Auth::setFlash('success', 'Your password has been updated successfully.');
        $this->redirect('/student/settings');
    }

    /**
     * Protected Learning Material Download (GET /materials/{id}/download)
     */
    public function downloadMaterial(int $id): void
    {
        $material = $this->enrollmentModel->findMaterialForDownload($id);
        if ($material === null) {
            (new Router())->renderErrorPage(404, 'Material Not Found', 'The requested learning material does not exist.');
            return;
        }

        $userId = (int) Auth::id();
        $role = (string) Auth::role();
        $courseId = (int) $material['course_id'];

        $authorized = false;
        if ($role === 'admin') {
            $authorized = true;
        } elseif ($role === 'teacher' && (int) $material['teacher_id'] === $userId) {
            $authorized = true;
        } elseif ($role === 'student' && $material['course_status'] === 'published') {
            $authorized = $this->courseModel->isStudentEnrolled($courseId, $userId);
        }

        if (!$authorized) {
            Auth::setFlash('danger', 'You must be enrolled in this course to download this learning material.');
            $this->redirect(Auth::dashboardPathForRole($role));
        }

        $this->enrollmentModel->incrementDownloadCount($id);
        $this->logActivity('material_downloaded', 'learning_materials', $id, 'Downloaded material: ' . $material['file_name']);

        FileUpload::streamDownload(
            (string) $material['file_path'],
            (string) $material['file_name'],
            (string) ($material['mime_type'] ?? 'application/octet-stream')
        );
    }

    /**
     * Protected Assignment Submission File Download (GET /submissions/{id}/download)
     */
    public function downloadSubmission(int $id): void
    {
        $submission = $this->assignmentModel->findSubmissionForDownload($id);
        if ($submission === null || empty($submission['file_path'])) {
            (new Router())->renderErrorPage(404, 'Submission File Not Found', 'No downloadable file is attached to this submission.');
            return;
        }

        $userId = (int) Auth::id();
        $role = (string) Auth::role();

        $authorized = ($role === 'admin')
            || ($role === 'student' && (int) $submission['student_id'] === $userId)
            || ($role === 'teacher' && (int) $submission['teacher_id'] === $userId);

        if (!$authorized) {
            Auth::setFlash('danger', 'You are not authorized to download this submission.');
            $this->redirect(Auth::dashboardPathForRole($role));
        }

        FileUpload::streamDownload(
            (string) $submission['file_path'],
            (string) ($submission['file_name'] ?? 'submission')
        );
    }

    /**
     * Serve Authenticated User Avatar Image Safely (GET /media/avatar/{userId})
     */
    public function serveAvatar(int $userId): void
    {
        $user = $this->userModel->findWithProfile($userId);
        if ($user === null || empty($user['avatar_path'])) {
            http_response_code(404);
            exit;
        }

        $avatarPath = (string) $user['avatar_path'];
        if (str_starts_with(ltrim($avatarPath, '/'), 'uploads/')) {
            header('Location: ' . url($avatarPath));
            exit;
        }

        FileUpload::streamInlineImage($avatarPath);
    }

    /**
     * Helper to render student views with live unread notification count.
     */
    private function renderStudentView(string $view, array $data = []): void
    {
        $data['unreadNotificationsCount'] = $this->notificationModel->countUnread((int) Auth::id());
        $this->view($view, $data, 'dashboard');
    }
}