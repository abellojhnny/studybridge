<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Application Bootstrapper
 * Initializes autoloading, error handling, session security, helpers, and routing.
 */
class App
{
    private Router $router;

    public function __construct()
    {
        $this->registerAutoloader();
        $this->registerExceptionHandler();
        $this->loadHelpers();

        Auth::initSession();

        $this->router = new Router();
        $this->registerRoutes();
    }

    /**
     * Expose the Router instance so route definitions can be attached.
     */
    public function getRouter(): Router
    {
        return $this->router;
    }

    /**
     * Run the application by dispatching the current HTTP request.
     */
    public function run(): void
    {
        $this->router->dispatch();
    }

    /**
     * Automatically load classes from app/core, app/models, app/controllers, and app/helpers.
     */
    private function registerAutoloader(): void
    {
        spl_autoload_register(static function (string $className): void {
            $safeClass = str_replace(['..', '/', '\\'], '', $className);
            $directories = [
                APP_PATH . DIRECTORY_SEPARATOR . 'core',
                APP_PATH . DIRECTORY_SEPARATOR . 'models',
                APP_PATH . DIRECTORY_SEPARATOR . 'controllers',
                APP_PATH . DIRECTORY_SEPARATOR . 'helpers',
            ];

            foreach ($directories as $dir) {
                $file = $dir . DIRECTORY_SEPARATOR . $safeClass . '.php';
                if (is_file($file)) {
                    require_once $file;
                    return;
                }
            }
        });
    }

    /**
     * Load global procedural helper functions if available.
     */
    private function loadHelpers(): void
    {
        $helpersFile = APP_PATH . DIRECTORY_SEPARATOR . 'helpers' . DIRECTORY_SEPARATOR . 'functions.php';
        if (is_file($helpersFile)) {
            require_once $helpersFile;
        }
    }

    /**
     * Register global uncaught exception handling.
     */
    private function registerExceptionHandler(): void
    {
        set_exception_handler(function (Throwable $e): void {
            if (defined('LOG_PATH')) {
                if (!is_dir(LOG_PATH)) {
                    @mkdir(LOG_PATH, 0755, true);
                }

                $entry = sprintf(
                    "[%s] Uncaught %s: %s in %s:%d%s",
                    date('Y-m-d H:i:s'),
                    get_class($e),
                    $e->getMessage(),
                    $e->getFile(),
                    $e->getLine(),
                    PHP_EOL
                );
                @file_put_contents(LOG_PATH . DIRECTORY_SEPARATOR . 'error.log', $entry, FILE_APPEND | LOCK_EX);
            }

            if (defined('APP_ENV') && APP_ENV === 'development') {
                http_response_code(500);
                echo '<h1>Application Error (Development Mode)</h1>';
                echo '<p><strong>' . htmlspecialchars(get_class($e), ENT_QUOTES, 'UTF-8') . ':</strong> '
                    . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
                echo '<pre>' . htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8') . '</pre>';
                return;
            }

            $this->router->renderErrorPage(
                500,
                'Internal Server Error',
                'An unexpected error occurred. Please try again later.'
            );
        });
    }

    /**
     * Register all application routes.
     */
    private function registerRoutes(): void
    {
        $this->router->post('/help/chat', [HelpController::class, 'answer']);

        // System Health Check
        $this->router->get('/system-status', static function (): void {
            $dbOk = false;
            try {
                Database::getInstance()->fetch('SELECT 1 AS ok');
                $dbOk = true;
            } catch (Throwable) {
                $dbOk = false;
            }

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'app'      => app_setting('site_name', APP_NAME),
                'tagline'  => app_setting('site_tagline', APP_TAGLINE),
                'php'      => PHP_VERSION,
                'database' => $dbOk ? 'connected' : 'error',
            ]);
        });

        // Public Website Routes
        $this->router->get('/', [HomeController::class, 'index']);
        $this->router->get('/about', [HomeController::class, 'about']);
        $this->router->get('/courses', [HomeController::class, 'courses']);
        $this->router->get('/courses/{slug}', [HomeController::class, 'courseDetail']);
        $this->router->get('/courses/{courseSlug}/lesson/{lessonSlug}', [HomeController::class, 'lessonPreview']);
        $this->router->get('/teachers', [HomeController::class, 'teachers']);
        $this->router->get('/announcements', [HomeController::class, 'announcements']);

        // Authentication Routes
        $this->router->get('/login', [AuthController::class, 'showLogin']);
        $this->router->post('/login', [AuthController::class, 'login']);
        $this->router->get('/register', [AuthController::class, 'showRegister']);
        $this->router->post('/register', [AuthController::class, 'register']);
        $this->router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
        $this->router->post('/forgot-password', [AuthController::class, 'sendResetLink']);
        $this->router->get('/reset-password/{token}', [AuthController::class, 'showResetPassword']);
        $this->router->post('/reset-password', [AuthController::class, 'resetPassword']);
        $this->router->post('/logout', [AuthController::class, 'logout']);

        // Protected File Downloads & Authenticated Media
        $this->router->get('/materials/{id}/download', [StudentController::class, 'downloadMaterial']);
        $this->router->get('/submissions/{id}/download', [StudentController::class, 'downloadSubmission']);
        $this->router->get('/media/avatar/{userId}', [StudentController::class, 'serveAvatar']);

        // Student Module Routes
        $this->router->get('/student/dashboard', [StudentController::class, 'dashboard']);
        $this->router->get('/student/courses', [StudentController::class, 'courses']);
        $this->router->get('/student/courses/{id}', [StudentController::class, 'courseWorkspace']);
        $this->router->post('/student/courses/{id}/lessons/{lessonId}/toggle', [StudentController::class, 'toggleLesson']);
        $this->router->get('/student/browse', [StudentController::class, 'browse']);
        $this->router->post('/student/enroll', [StudentController::class, 'enroll']);
        $this->router->post('/student/courses/{id}/drop', [StudentController::class, 'dropCourse']);
        $this->router->get('/student/materials', [StudentController::class, 'materials']);
        $this->router->get('/student/assignments', [StudentController::class, 'assignments']);
        $this->router->get('/student/assignments/{id}/submit', [StudentController::class, 'showSubmitAssignment']);
        $this->router->post('/student/assignments/{id}/submit', [StudentController::class, 'submitAssignment']);
        $this->router->get('/student/submissions', [StudentController::class, 'submissions']);
        $this->router->get('/student/grades', [StudentController::class, 'grades']);
        $this->router->get('/student/notifications', [StudentController::class, 'notifications']);
        $this->router->post('/student/notifications/{id}/read', [StudentController::class, 'markNotificationRead']);
        $this->router->post('/student/notifications/read-all', [StudentController::class, 'markAllNotificationsRead']);
        $this->router->get('/student/profile', [StudentController::class, 'profile']);
        $this->router->post('/student/profile', [StudentController::class, 'updateProfile']);
        $this->router->get('/student/settings', [StudentController::class, 'settings']);
        $this->router->post('/student/settings/password', [StudentController::class, 'updatePassword']);

        // Teacher Module Routes
        $this->router->get('/teacher/dashboard', [TeacherController::class, 'dashboard']);
        $this->router->get('/teacher/courses', [TeacherController::class, 'courses']);
        $this->router->get('/teacher/courses/create', [TeacherController::class, 'showCreateCourse']);
        $this->router->post('/teacher/courses/create', [TeacherController::class, 'createCourse']);
        $this->router->get('/teacher/courses/{id}/edit', [TeacherController::class, 'showEditCourse']);
        $this->router->post('/teacher/courses/{id}/edit', [TeacherController::class, 'updateCourse']);
        $this->router->post('/teacher/courses/{id}/cover/reset', [TeacherController::class, 'resetCourseCover']);
        $this->router->post('/teacher/courses/{id}/delete', [TeacherController::class, 'deleteCourse']);
        $this->router->get('/teacher/lessons', [TeacherController::class, 'lessons']);
        $this->router->post('/teacher/lessons', [TeacherController::class, 'saveLesson']);
        $this->router->post('/teacher/lessons/{id}/delete', [TeacherController::class, 'deleteLesson']);
        $this->router->get('/teacher/materials', [TeacherController::class, 'materials']);
        $this->router->post('/teacher/materials', [TeacherController::class, 'uploadMaterial']);
        $this->router->post('/teacher/materials/{id}/delete', [TeacherController::class, 'deleteMaterial']);
        $this->router->get('/teacher/assignments', [TeacherController::class, 'assignments']);
        $this->router->post('/teacher/assignments', [TeacherController::class, 'saveAssignment']);
        $this->router->post('/teacher/assignments/{id}/delete', [TeacherController::class, 'deleteAssignment']);
        $this->router->get('/teacher/submissions', [TeacherController::class, 'submissions']);
        $this->router->get('/teacher/submissions/{id}/grade', [TeacherController::class, 'showGradeSubmission']);
        $this->router->post('/teacher/submissions/{id}/grade', [TeacherController::class, 'gradeSubmission']);
        $this->router->get('/teacher/students', [TeacherController::class, 'students']);
        $this->router->get('/teacher/grades', [TeacherController::class, 'grades']);
        $this->router->get('/teacher/announcements', [TeacherController::class, 'announcements']);
        $this->router->post('/teacher/announcements', [TeacherController::class, 'createAnnouncement']);
        $this->router->post('/teacher/announcements/{id}/delete', [TeacherController::class, 'deleteAnnouncement']);
        $this->router->get('/teacher/profile', [TeacherController::class, 'profile']);
        $this->router->post('/teacher/profile', [TeacherController::class, 'updateProfile']);
        $this->router->post('/teacher/profile/password', [TeacherController::class, 'updatePassword']);

        // Administrator Module Routes
        $this->router->get('/admin/dashboard', [AdminController::class, 'dashboard']);
        $this->router->get('/admin/users', [AdminController::class, 'users']);
        $this->router->post('/admin/users/create', [AdminController::class, 'createUser']);
        $this->router->get('/admin/users/{id}/edit', [AdminController::class, 'showEditUser']);
        $this->router->post('/admin/users/{id}/edit', [AdminController::class, 'updateUser']);
        $this->router->post('/admin/users/{id}/status', [AdminController::class, 'toggleUserStatus']);
        $this->router->post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);
        $this->router->get('/admin/students', [AdminController::class, 'students']);
        $this->router->get('/admin/teachers', [AdminController::class, 'teachers']);
        $this->router->get('/admin/courses', [AdminController::class, 'courses']);
        $this->router->post('/admin/courses/{id}/status', [AdminController::class, 'updateCourseStatus']);
        $this->router->post('/admin/courses/{id}/delete', [AdminController::class, 'deleteCourse']);
        $this->router->get('/admin/categories', [AdminController::class, 'categories']);
        $this->router->post('/admin/categories', [AdminController::class, 'saveCategory']);
        $this->router->post('/admin/categories/{id}/delete', [AdminController::class, 'deleteCategory']);
        $this->router->get('/admin/materials', [AdminController::class, 'materials']);
        $this->router->post('/admin/materials/{id}/delete', [AdminController::class, 'deleteMaterial']);
        $this->router->get('/admin/assignments', [AdminController::class, 'assignments']);
        $this->router->post('/admin/assignments/{id}/delete', [AdminController::class, 'deleteAssignment']);
        $this->router->get('/admin/enrollments', [AdminController::class, 'enrollments']);
        $this->router->post('/admin/enrollments/{id}/status', [AdminController::class, 'updateEnrollmentStatus']);
        $this->router->post('/admin/enrollments/{id}/delete', [AdminController::class, 'deleteEnrollment']);
        $this->router->get('/admin/announcements', [AdminController::class, 'announcements']);
        $this->router->post('/admin/announcements', [AdminController::class, 'createAnnouncement']);
        $this->router->post('/admin/announcements/{id}/delete', [AdminController::class, 'deleteAnnouncement']);
        $this->router->get('/admin/reports', [AdminController::class, 'reports']);
        $this->router->get('/admin/reports/export', [AdminController::class, 'exportReportCsv']);
        $this->router->get('/admin/logs', [AdminController::class, 'logs']);
        $this->router->get('/admin/settings', [AdminController::class, 'settings']);
        $this->router->post('/admin/settings', [AdminController::class, 'updateSettings']);
        $this->router->get('/admin/profile', [AdminController::class, 'profile']);
        $this->router->post('/admin/profile', [AdminController::class, 'updateProfile']);
        $this->router->post('/admin/profile/password', [AdminController::class, 'updatePassword']);
    }
}
