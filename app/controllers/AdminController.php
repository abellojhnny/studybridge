<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Administrator Module Controller
 * Provides full platform governance: analytics, users, students, teachers,
 * courses, categories, materials, assignments, enrollments, announcements,
 * reports, audit activity logs, system settings, and admin profile.
 */
class AdminController extends Controller
{
    private AdminModel $adminModel;
    private User $userModel;
    private Course $courseModel;
    private Category $categoryModel;
    private Material $materialModel;
    private Assignment $assignmentModel;
    private Announcement $announcementModel;
    private Notification $notificationModel;

    public function __construct()
    {
        Auth::requireRole('admin');

        $this->adminModel = new AdminModel();
        $this->userModel = new User();
        $this->courseModel = new Course();
        $this->categoryModel = new Category();
        $this->materialModel = new Material();
        $this->assignmentModel = new Assignment();
        $this->announcementModel = new Announcement();
        $this->notificationModel = new Notification();
    }

    /**
     * Admin Dashboard Overview (GET /admin/dashboard)
     */
    public function dashboard(): void
    {
        $authUser = Auth::user();
        $firstName = (string) ($authUser['first_name'] ?? 'Admin');

        $analytics = $this->adminModel->getDashboardAnalytics();
        $recentLogs = $this->adminModel->getActivityLogs('', '', 6, 0);
        $reportData = $this->adminModel->getReportsAnalytics();
        $recentMaterials = $this->materialModel->getAllFiltered('', 5, 0);

        $this->view('admin/dashboard', [
            'pageTitle'       => 'Admin Dashboard | ' . APP_NAME,
            'headerTitle'     => 'Hello, ' . $firstName . '!',
            'headerSubtitle'  => 'Platform governance, academic analytics, and recent system activity',
            'analytics'       => $analytics,
            'recentLogs'      => $recentLogs,
            'categoryStats'   => array_slice($reportData['category_stats'], 0, 6),
            'topCourses'      => array_slice($reportData['top_courses'], 0, 5),
            'recentMaterials' => $recentMaterials,
        ], 'dashboard');
    }

    /**
     * All Users Management (GET /admin/users)
     */
    public function users(): void
    {
        $role = (string) $this->query('role', '');
        $status = (string) $this->query('status', '');
        $search = (string) $this->query('q', '');
        $page = max(1, (int) $this->query('page', 1));

        if (!in_array($role, ['', 'student', 'teacher', 'admin'], true)) {
            $role = '';
        }
        if (!in_array($status, ['', 'active', 'inactive', 'suspended'], true)) {
            $status = '';
        }

        $total = $this->adminModel->countUsers($role, $status, $search);
        $pagination = paginate_meta($total, $page, ADMIN_ITEMS_PER_PAGE);
        $users = $this->adminModel->getUsers($role, $status, $search, $pagination['per_page'], $pagination['offset']);

        $this->view('admin/users', [
            'pageTitle'      => 'User Management | ' . APP_NAME,
            'headerTitle'    => 'User Management',
            'headerSubtitle' => 'Create, edit, activate, or deactivate platform accounts',
            'users'          => $users,
            'role'           => $role,
            'status'         => $status,
            'search'         => $search,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * Create New User Account (POST /admin/users/create)
     */
    public function createUser(): void
    {
        $this->requireCsrf();

        $firstName = (string) $this->post('first_name', '');
        $lastName = (string) $this->post('last_name', '');
        $email = strtolower((string) $this->post('email', ''));
        $role = (string) $this->post('role', 'student');
        $status = (string) $this->post('status', 'active');
        $idNumber = (string) $this->post('student_or_employee_id', '');
        $department = (string) $this->post('department', '');
        $password = $this->rawPost('password');

        if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
            $role = 'student';
        }
        if (!in_array($status, ['active', 'inactive', 'suspended'], true)) {
            $status = 'active';
        }

        $errors = [];
        if (mb_strlen($firstName) < 2 || mb_strlen($lastName) < 2) {
            $errors[] = 'First and last name must each be at least 2 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid email address.';
        } elseif ($this->userModel->emailExists($email)) {
            $errors[] = 'Email address is already registered.';
        }
        if ($idNumber !== '' && $this->userModel->idNumberExists($idNumber)) {
            $errors[] = 'ID number is already assigned to another account.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }

        if (!empty($errors)) {
            Auth::setFlash('danger', implode(' ', $errors));
            $this->redirect('/admin/users');
        }

        $newId = $this->userModel->createWithProfile([
            'first_name'             => $firstName,
            'last_name'              => $lastName,
            'email'                  => $email,
            'student_or_employee_id' => $idNumber,
            'department'             => $department,
            'password'               => $password,
            'role'                   => $role,
            'status'                 => $status,
        ]);

        $this->logActivity('admin_user_created', 'users', $newId, "Created {$role} account: {$email}");
        Auth::setFlash('success', ucfirst($role) . ' account created for ' . $email . '.');
        $this->redirect('/admin/users');
    }

    /**
     * Show Edit User Form (GET /admin/users/{id}/edit)
     */
    public function showEditUser(int $id): void
    {
        $user = $this->userModel->findWithProfile($id);
        if ($user === null) {
            Auth::setFlash('danger', 'User account not found.');
            $this->redirect('/admin/users');
        }

        $this->view('admin/user-edit', [
            'pageTitle'      => 'Edit User | ' . APP_NAME,
            'headerTitle'    => 'Edit User Account',
            'headerSubtitle' => 'Modify account permissions, profile info, or password',
            'editUser'       => $user,
        ], 'dashboard');
    }

    /**
     * Update User Account & Optional Password (POST /admin/users/{id}/edit)
     */
    public function updateUser(int $id): void
    {
        $this->requireCsrf();
        $user = $this->userModel->findWithProfile($id);

        if ($user === null) {
            Auth::setFlash('danger', 'User account not found.');
            $this->redirect('/admin/users');
        }

        $firstName = (string) $this->post('first_name', '');
        $lastName = (string) $this->post('last_name', '');
        $email = strtolower((string) $this->post('email', ''));
        $role = (string) $this->post('role', $user['role']);
        $status = (string) $this->post('status', $user['status']);
        $idNumber = (string) $this->post('student_or_employee_id', '');
        $department = (string) $this->post('department', '');
        $phone = (string) $this->post('phone', '');
        $newPassword = $this->rawPost('new_password');

        if (!in_array($role, ['student', 'teacher', 'admin'], true) || !in_array($status, ['active', 'inactive', 'suspended'], true)) {
            Auth::setFlash('danger', 'Invalid role or status value.');
            $this->redirect('/admin/users/' . $id . '/edit');
        }

        if ($id === (int) Auth::id() && ($role !== 'admin' || $status !== 'active')) {
            Auth::setFlash('danger', 'You cannot remove your own admin role or deactivate your own account.');
            $this->redirect('/admin/users/' . $id . '/edit');
        }

        if ($this->userModel->emailExists($email, $id)) {
            Auth::setFlash('danger', 'Another account already uses that email address.');
            $this->redirect('/admin/users/' . $id . '/edit');
        }

        if ($idNumber !== '' && $this->userModel->idNumberExists($idNumber, $id)) {
            Auth::setFlash('danger', 'That ID number is already assigned to another account.');
            $this->redirect('/admin/users/' . $id . '/edit');
        }

        $this->adminModel->updateUserAccount($id, [
            'first_name'             => $firstName,
            'last_name'              => $lastName,
            'email'                  => $email,
            'role'                   => $role,
            'status'                 => $status,
            'student_or_employee_id' => $idNumber,
            'department'             => $department,
            'phone'                  => $phone,
        ]);

        if ($newPassword !== '') {
            if (strlen($newPassword) < 8) {
                Auth::setFlash('warning', 'Profile saved, but password was skipped because it must be at least 8 characters.');
                $this->redirect('/admin/users/' . $id . '/edit');
            }
            $this->userModel->updatePassword($id, $newPassword);
        }

        $this->logActivity('admin_user_updated', 'users', $id, 'Updated user account: ' . $email);
        Auth::setFlash('success', 'User account updated successfully.');
        $this->redirect('/admin/users');
    }

    /**
     * Quick Activate / Deactivate / Suspend User (POST /admin/users/{id}/status)
     */
    public function toggleUserStatus(int $id): void
    {
        $this->requireCsrf();

        if ($id === (int) Auth::id()) {
            Auth::setFlash('danger', 'You cannot deactivate your own active administrator account.');
            $this->back('/admin/users');
        }

        $newStatus = (string) $this->post('status', 'inactive');
        if ($this->adminModel->updateUserStatus($id, $newStatus)) {
            $this->logActivity('admin_user_status_changed', 'users', $id, 'Changed user status to ' . $newStatus);
            Auth::setFlash('success', 'Account status updated to ' . $newStatus . '.');
        } else {
            Auth::setFlash('danger', 'Invalid account status.');
        }

        $this->back('/admin/users');
    }

    /**
     * Delete User Account (POST /admin/users/{id}/delete)
     */
    public function deleteUser(int $id): void
    {
        $this->requireCsrf();

        if ($id === (int) Auth::id()) {
            Auth::setFlash('danger', 'You cannot delete your own administrator account.');
            $this->back('/admin/users');
        }

        $user = $this->userModel->findWithProfile($id);
        if ($user === null) {
            Auth::setFlash('danger', 'User not found.');
            $this->back('/admin/users');
        }

        try {
            if (!empty($user['avatar_path'])) {
                FileUpload::deleteProfileImage((string) $user['avatar_path']);
            }
            $this->userModel->deleteById($id);
            $this->logActivity('admin_user_deleted', 'users', $id, 'Deleted user: ' . $user['email']);
            Auth::setFlash('info', 'User account deleted.');
        } catch (PDOException) {
            Auth::setFlash('danger', 'Cannot delete this account because they own active courses or graded records. Deactivate the account instead.');
        }

        $this->back('/admin/users');
    }

    /**
     * Student Management Page (GET /admin/students)
     */
    public function students(): void
    {
        $search = (string) $this->query('q', '');
        $status = (string) $this->query('status', '');
        $page = max(1, (int) $this->query('page', 1));

        $total = $this->adminModel->countUsers('student', $status, $search);
        $pagination = paginate_meta($total, $page, ADMIN_ITEMS_PER_PAGE);
        $students = $this->adminModel->getUsers('student', $status, $search, $pagination['per_page'], $pagination['offset']);

        $this->view('admin/students', [
            'pageTitle'      => 'Student Management | ' . APP_NAME,
            'headerTitle'    => 'Student Management',
            'headerSubtitle' => 'Review student accounts, course enrollments, and submissions',
            'students'       => $students,
            'status'         => $status,
            'search'         => $search,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * Teacher Management Page (GET /admin/teachers)
     */
    public function teachers(): void
    {
        $search = (string) $this->query('q', '');
        $status = (string) $this->query('status', '');
        $page = max(1, (int) $this->query('page', 1));

        $total = $this->adminModel->countUsers('teacher', $status, $search);
        $pagination = paginate_meta($total, $page, ADMIN_ITEMS_PER_PAGE);
        $teachers = $this->adminModel->getUsers('teacher', $status, $search, $pagination['per_page'], $pagination['offset']);

        $this->view('admin/teachers', [
            'pageTitle'      => 'Teacher Management | ' . APP_NAME,
            'headerTitle'    => 'Teacher Management',
            'headerSubtitle' => 'Manage faculty accounts and published course counts',
            'teachers'       => $teachers,
            'status'         => $status,
            'search'         => $search,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * Course Management (GET /admin/courses)
     */
    public function courses(): void
    {
        $search = (string) $this->query('q', '');
        $status = (string) $this->query('status', '');
        $page = max(1, (int) $this->query('page', 1));

        if (!in_array($status, ['', 'draft', 'published', 'archived'], true)) {
            $status = '';
        }

        $total = $this->courseModel->countAllForAdmin($search, $status);
        $pagination = paginate_meta($total, $page, ADMIN_ITEMS_PER_PAGE);
        $courses = $this->courseModel->getAllForAdmin($search, $status, $pagination['per_page'], $pagination['offset']);

        $this->view('admin/courses', [
            'pageTitle'      => 'Course Management | ' . APP_NAME,
            'headerTitle'    => 'Course Management',
            'headerSubtitle' => 'Moderate published courses, featured status, and enrollments',
            'courses'        => $courses,
            'search'         => $search,
            'status'         => $status,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * Update Course Status / Featured Flag (POST /admin/courses/{id}/status)
     */
    public function updateCourseStatus(int $id): void
    {
        $this->requireCsrf();
        $course = $this->courseModel->find($id);
        if ($course === null) {
            Auth::setFlash('danger', 'Course not found.');
            $this->redirect('/admin/courses');
        }

        $status = (string) $this->post('status', $course['status']);
        $isFeatured = $this->post('is_featured') === '1' ? 1 : 0;

        if (!in_array($status, ['draft', 'published', 'archived'], true)) {
            Auth::setFlash('danger', 'Invalid course status.');
            $this->redirect('/admin/courses');
        }

        Database::getInstance()->execute(
            'UPDATE courses SET status = :status, is_featured = :featured WHERE id = :id',
            ['status' => $status, 'featured' => $isFeatured, 'id' => $id]
        );

        $this->logActivity('admin_course_updated', 'courses', $id, "Set course {$course['course_code']} status={$status}");
        Auth::setFlash('success', 'Course status updated.');
        $this->redirect('/admin/courses');
    }

    /**
     * Delete Any Course (POST /admin/courses/{id}/delete)
     */
    public function deleteCourse(int $id): void
    {
        $this->requireCsrf();
        $course = $this->courseModel->find($id);
        if ($course === null) {
            Auth::setFlash('danger', 'Course not found.');
            $this->redirect('/admin/courses');
        }

        $materials = $this->courseModel->getCourseMaterials($id);
        foreach ($materials as $mat) {
            $fullMat = $this->materialModel->find((int) $mat['id']);
            if ($fullMat !== null) {
                FileUpload::delete((string) $fullMat['file_path']);
            }
        }

        $this->courseModel->deleteById($id);
        $this->logActivity('admin_course_deleted', 'courses', $id, 'Deleted course: ' . $course['course_code']);
        Auth::setFlash('info', 'Course deleted.');
        $this->redirect('/admin/courses');
    }

    /**
     * Category Management (GET /admin/categories)
     */
    public function categories(): void
    {
        $editId = (int) $this->query('edit', 0);
        $categories = $this->categoryModel->getAllWithCounts();
        $editingCategory = $editId > 0 ? $this->categoryModel->find($editId) : null;

        $this->view('admin/categories', [
            'pageTitle'       => 'Category Management | ' . APP_NAME,
            'headerTitle'     => 'Category Management',
            'headerSubtitle'  => 'Organize academic disciplines for course discovery',
            'categories'      => $categories,
            'editingCategory' => $editingCategory,
        ], 'dashboard');
    }

    /**
     * Create or Update Category (POST /admin/categories)
     */
    public function saveCategory(): void
    {
        $this->requireCsrf();

        $catId = (int) $this->post('category_id', 0);
        $name = (string) $this->post('name', '');
        $description = (string) $this->post('description', '');
        $isActive = $this->post('is_active') === '1';

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            Auth::setFlash('danger', 'Category name must be between 2 and 100 characters.');
            $this->redirect('/admin/categories');
        }

        if ($this->categoryModel->nameExists($name, $catId > 0 ? $catId : null)) {
            Auth::setFlash('danger', 'A category with that name already exists.');
            $this->redirect('/admin/categories');
        }

        $payload = [
            'name'        => $name,
            'description' => $description,
            'is_active'   => $isActive,
        ];

        if ($catId > 0) {
            $this->categoryModel->updateCategory($catId, $payload);
            $this->logActivity('admin_category_updated', 'course_categories', $catId, 'Updated category: ' . $name);
            Auth::setFlash('success', 'Category updated.');
        } else {
            $newId = $this->categoryModel->createCategory($payload);
            $this->logActivity('admin_category_created', 'course_categories', $newId, 'Created category: ' . $name);
            Auth::setFlash('success', 'Category created.');
        }

        $this->redirect('/admin/categories');
    }

    /**
     * Delete Category (POST /admin/categories/{id}/delete)
     */
    public function deleteCategory(int $id): void
    {
        $this->requireCsrf();
        $cat = $this->categoryModel->find($id);

        if ($cat === null) {
            Auth::setFlash('danger', 'Category not found.');
            $this->redirect('/admin/categories');
        }

        if ($this->categoryModel->hasCourses($id)) {
            Auth::setFlash('danger', 'Cannot delete this category because courses are currently assigned to it.');
            $this->redirect('/admin/categories');
        }

        $this->categoryModel->deleteById($id);
        $this->logActivity('admin_category_deleted', 'course_categories', $id, 'Deleted category: ' . $cat['name']);
        Auth::setFlash('info', 'Category deleted.');
        $this->redirect('/admin/categories');
    }

    /**
     * Monitor Uploaded Learning Materials (GET /admin/materials)
     */
    public function materials(): void
    {
        $search = (string) $this->query('q', '');
        $page = max(1, (int) $this->query('page', 1));

        $total = $this->materialModel->countAllFiltered($search);
        $pagination = paginate_meta($total, $page, ADMIN_ITEMS_PER_PAGE);
        $materials = $this->materialModel->getAllFiltered($search, $pagination['per_page'], $pagination['offset']);

        $this->view('admin/materials', [
            'pageTitle'      => 'Learning Materials | ' . APP_NAME,
            'headerTitle'    => 'Learning Materials',
            'headerSubtitle' => 'Monitor uploaded files, formats, and downloads',
            'materials'      => $materials,
            'search'         => $search,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * Delete Any Learning Material (POST /admin/materials/{id}/delete)
     */
    public function deleteMaterial(int $id): void
    {
        $this->requireCsrf();
        $mat = $this->materialModel->find($id);
        if ($mat === null) {
            Auth::setFlash('danger', 'Material not found.');
            $this->redirect('/admin/materials');
        }

        FileUpload::delete((string) $mat['file_path']);
        $this->materialModel->deleteById($id);

        $this->logActivity('admin_material_deleted', 'learning_materials', $id, 'Removed uploaded file: ' . $mat['file_name']);
        Auth::setFlash('info', 'Learning material removed.');
        $this->redirect('/admin/materials');
    }

    /**
     * Assignment Management Across All Courses (GET /admin/assignments)
     */
    public function assignments(): void
    {
        $search = (string) $this->query('q', '');
        $page = max(1, (int) $this->query('page', 1));

        $total = $this->adminModel->countAllAssignments($search);
        $pagination = paginate_meta($total, $page, ADMIN_ITEMS_PER_PAGE);
        $assignments = $this->adminModel->getAllAssignments($search, $pagination['per_page'], $pagination['offset']);

        $this->view('admin/assignments', [
            'pageTitle'      => 'Assignment Management | ' . APP_NAME,
            'headerTitle'    => 'Assignments',
            'headerSubtitle' => 'Oversee deadlines and coursework across all courses',
            'assignments'    => $assignments,
            'search'         => $search,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * Delete Any Assignment (POST /admin/assignments/{id}/delete)
     */
    public function deleteAssignment(int $id): void
    {
        $this->requireCsrf();
        $assignment = $this->assignmentModel->find($id);
        if ($assignment === null) {
            Auth::setFlash('danger', 'Assignment not found.');
            $this->redirect('/admin/assignments');
        }

        $this->assignmentModel->deleteById($id);
        $this->logActivity('admin_assignment_deleted', 'assignments', $id, 'Deleted assignment: ' . $assignment['title']);
        Auth::setFlash('info', 'Assignment deleted.');
        $this->redirect('/admin/assignments');
    }

    /**
     * Enrollment Management (GET /admin/enrollments)
     */
    public function enrollments(): void
    {
        $status = (string) $this->query('status', '');
        $search = (string) $this->query('q', '');
        $page = max(1, (int) $this->query('page', 1));

        if (!in_array($status, ['', 'enrolled', 'completed', 'dropped'], true)) {
            $status = '';
        }

        $total = $this->adminModel->countAllEnrollments($status, $search);
        $pagination = paginate_meta($total, $page, ADMIN_ITEMS_PER_PAGE);
        $enrollments = $this->adminModel->getAllEnrollments($status, $search, $pagination['per_page'], $pagination['offset']);

        $this->view('admin/enrollments', [
            'pageTitle'      => 'Enrollment Management | ' . APP_NAME,
            'headerTitle'    => 'Enrollments',
            'headerSubtitle' => 'Manage student course registrations and completion states',
            'enrollments'    => $enrollments,
            'status'         => $status,
            'search'         => $search,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * Update Enrollment Status (POST /admin/enrollments/{id}/status)
     */
    public function updateEnrollmentStatus(int $id): void
    {
        $this->requireCsrf();
        $status = (string) $this->post('status', 'enrolled');

        if ($this->adminModel->updateEnrollmentStatus($id, $status)) {
            $this->logActivity('admin_enrollment_updated', 'course_enrollments', $id, 'Set enrollment status to ' . $status);
            Auth::setFlash('success', 'Enrollment status updated.');
        } else {
            Auth::setFlash('danger', 'Invalid enrollment status.');
        }

        $this->redirect('/admin/enrollments');
    }

    /**
     * Delete Enrollment Record (POST /admin/enrollments/{id}/delete)
     */
    public function deleteEnrollment(int $id): void
    {
        $this->requireCsrf();
        Database::getInstance()->execute('DELETE FROM course_enrollments WHERE id = :id', ['id' => $id]);
        $this->logActivity('admin_enrollment_deleted', 'course_enrollments', $id, 'Removed enrollment ID ' . $id);
        Auth::setFlash('info', 'Enrollment record deleted.');
        $this->redirect('/admin/enrollments');
    }

    /**
     * Announcement & Notification Management (GET /admin/announcements)
     */
    public function announcements(): void
    {
        $announcements = $this->announcementModel->getAllWithDetails(30, 0);

        $this->view('admin/announcements', [
            'pageTitle'      => 'Announcement Management | ' . APP_NAME,
            'headerTitle'    => 'Notifications & Announcements',
            'headerSubtitle' => 'Publish platform notices and broadcast alerts to users',
            'announcements'  => $announcements,
        ], 'dashboard');
    }

    /**
     * Publish Platform Announcement & Optional User Notification Broadcast (POST /admin/announcements)
     */
    public function createAnnouncement(): void
    {
        $this->requireCsrf();

        $title = (string) $this->post('title', '');
        $content = (string) $this->post('content', '');
        $audience = (string) $this->post('audience', 'public');
        $isPinned = $this->post('is_pinned') === '1';
        $broadcastNotif = $this->post('broadcast_notification') === '1';

        if (!in_array($audience, ['public', 'all_users', 'students', 'teachers'], true)) {
            $audience = 'public';
        }

        if (mb_strlen($title) < 3 || mb_strlen($content) < 5) {
            Auth::setFlash('danger', 'Please provide both a title and announcement message.');
            $this->redirect('/admin/announcements');
        }

        $annId = $this->announcementModel->createAnnouncement([
            'author_id' => (int) Auth::id(),
            'course_id' => null,
            'title'     => $title,
            'content'   => $content,
            'audience'  => $audience,
            'is_pinned' => $isPinned,
        ]);

        if ($broadcastNotif) {
            $roleSql = match ($audience) {
                'students' => 'SELECT id FROM users WHERE role = \'student\' AND status = \'active\'',
                'teachers' => 'SELECT id FROM users WHERE role = \'teacher\' AND status = \'active\'',
                default    => 'SELECT id FROM users WHERE status = \'active\'',
            };
            $recipients = Database::getInstance()->fetchAll($roleSql);
            foreach ($recipients as $userRow) {
                $this->notificationModel->createNotification(
                    (int) $userRow['id'],
                    'Announcement: ' . $title,
                    mb_strimwidth($content, 0, 140, '...'),
                    'announcement',
                    '/announcements'
                );
            }
        }

        $this->logActivity('admin_announcement_created', 'announcements', $annId, 'Published announcement: ' . $title);
        Auth::setFlash('success', 'Announcement published successfully.');
        $this->redirect('/admin/announcements');
    }

    /**
     * Delete Announcement (POST /admin/announcements/{id}/delete)
     */
    public function deleteAnnouncement(int $id): void
    {
        $this->requireCsrf();
        $this->announcementModel->deleteById($id);
        $this->logActivity('admin_announcement_deleted', 'announcements', $id, 'Deleted announcement ID ' . $id);
        Auth::setFlash('info', 'Announcement deleted.');
        $this->redirect('/admin/announcements');
    }

    /**
     * Reports & Analytics (GET /admin/reports)
     */
    public function reports(): void
    {
        $analytics = $this->adminModel->getDashboardAnalytics();
        $reportData = $this->adminModel->getReportsAnalytics();

        $this->view('admin/reports', [
            'pageTitle'      => 'Reports & Analytics | ' . APP_NAME,
            'headerTitle'    => 'Analytics & Reports',
            'headerSubtitle' => 'Real-time enrollment, coursework, and resource engagement data',
            'analytics'      => $analytics,
            'reportData'     => $reportData,
        ], 'dashboard');
    }

    /**
     * Export Course Analytics Report as CSV (GET /admin/reports/export)
     */
    public function exportReportCsv(): void
    {
        $reportData = $this->adminModel->getReportsAnalytics();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $filename = 'studybridge-course-report-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, ['Course Code', 'Course Title', 'Instructor', 'Status', 'Enrolled Students', 'Average Progress (%)', 'Materials Count']);
            foreach ($reportData['top_courses'] as $row) {
                fputcsv($out, [
                    $row['course_code'],
                    $row['title'],
                    trim(($row['teacher_first_name'] ?? '') . ' ' . ($row['teacher_last_name'] ?? '')),
                    $row['status'],
                    $row['enrolled_count'],
                    round((float) $row['avg_progress'], 1),
                    $row['materials_count'],
                ]);
            }
            fclose($out);
        }

        $this->logActivity('admin_report_exported', 'reports', null, 'Exported course analytics CSV report.');
        exit;
    }

    /**
     * Audit Activity Logs (GET /admin/logs)
     */
    public function logs(): void
    {
        $action = (string) $this->query('action', '');
        $search = (string) $this->query('q', '');
        $page = max(1, (int) $this->query('page', 1));

        $total = $this->adminModel->countActivityLogs($action, $search);
        $pagination = paginate_meta($total, $page, 20);
        $logs = $this->adminModel->getActivityLogs($action, $search, $pagination['per_page'], $pagination['offset']);
        $actions = $this->adminModel->getDistinctLogActions();

        $this->view('admin/logs', [
            'pageTitle'      => 'Activity Logs | ' . APP_NAME,
            'headerTitle'    => 'Activity Logs',
            'headerSubtitle' => 'Security and system audit trail',
            'logs'           => $logs,
            'actions'        => $actions,
            'action'         => $action,
            'search'         => $search,
            'pagination'     => $pagination,
        ], 'dashboard');
    }

    /**
     * System Settings Page (GET /admin/settings)
     */
    public function settings(): void
    {
        $settings = $this->adminModel->getAllSettings();

        $this->view('admin/settings', [
            'pageTitle'      => 'System Settings | ' . APP_NAME,
            'headerTitle'    => 'System Settings',
            'headerSubtitle' => 'Configure platform options and registration controls',
            'settings'       => $settings,
        ], 'dashboard');
    }

    /**
     * Save System Settings (POST /admin/settings)
     */
    public function updateSettings(): void
    {
        $this->requireCsrf();

        $postedSettings = $_POST['settings'] ?? [];
        if (!is_array($postedSettings)) {
            Auth::setFlash('danger', 'Invalid settings payload.');
            $this->redirect('/admin/settings');
        }

        $clean = [];
        foreach ($postedSettings as $key => $value) {
            if (is_string($key) && preg_match('/^[a-z0-9_]+$/', $key)) {
                $clean[$key] = trim((string) $value);
            }
        }

        $this->adminModel->updateSettings($clean);
        $this->logActivity('admin_settings_updated', 'system_settings', null, 'Updated platform system settings.');
        Auth::setFlash('success', 'System settings saved successfully.');
        $this->redirect('/admin/settings');
    }

    /**
     * Administrator Profile Settings Page (GET /admin/profile)
     */
    public function profile(): void
    {
        $profile = $this->userModel->findWithProfile((int) Auth::id());

        $this->view('admin/profile', [
            'pageTitle'      => 'Profile | ' . APP_NAME,
            'headerTitle'    => 'Profile',
            'headerSubtitle' => 'Manage your administrator profile and picture',
            'profile'        => $profile,
        ], 'dashboard');
    }

    /**
     * Update Administrator Profile & Profile Picture (POST /admin/profile)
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
            Auth::setFlash('danger', 'First name and last name must each be at least 2 characters.');
            $this->redirect('/admin/profile');
        }

        if ($employeeId !== '' && $this->userModel->idNumberExists($employeeId, $userId)) {
            Auth::setFlash('danger', 'That Employee ID number is already assigned to another user.');
            $this->redirect('/admin/profile');
        }

        $currentUser = $this->userModel->findWithProfile($userId);

        if (isset($_FILES['avatar']) && (int) ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = FileUpload::uploadProfileImage($_FILES['avatar']);

            if (!$upload['success']) {
                Auth::setFlash('danger', $upload['error']);
                $this->redirect('/admin/profile');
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

        $this->logActivity('profile_updated', 'user_profiles', $userId, 'Administrator updated profile.');
        Auth::setFlash('success', 'Administrator profile updated successfully.');
        $this->redirect('/admin/profile');
    }

    /**
     * Update Administrator Account Password (POST /admin/profile/password)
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
            $this->redirect('/admin/profile');
        }

        if (strlen($newPassword) < 8 || $newPassword !== $confirmPassword) {
            Auth::setFlash('danger', 'New password must be at least 8 characters and match confirmation.');
            $this->redirect('/admin/profile');
        }

        $this->userModel->updatePassword($userId, $newPassword);
        $this->logActivity('password_changed', 'users', $userId, 'Administrator changed account password.');
        Auth::setFlash('success', 'Your password has been updated.');
        $this->redirect('/admin/profile');
    }
}