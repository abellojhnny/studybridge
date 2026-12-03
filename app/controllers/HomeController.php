<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Public Website Controller
 * Handles the landing page, about page, course catalog, course details,
 * public lesson previews, teacher profiles, and public announcements.
 */
class HomeController extends Controller
{
    private Course $courseModel;
    private Announcement $announcementModel;
    private User $userModel;

    public function __construct()
    {
        $this->courseModel = new Course();
        $this->announcementModel = new Announcement();
        $this->userModel = new User();
    }

    /**
     * Landing Page (GET /)
     */
    public function index(): void
    {
        $featuredCourses = $this->courseModel->getFeaturedPublished(6);
        $categories = $this->courseModel->getActiveCategories();
        $announcements = $this->announcementModel->getPublicAnnouncements(3, 0);
        $stats = $this->courseModel->getPublicPlatformStats();

        $this->view('public/home', [
            'pageTitle'       => APP_NAME . ' - ' . APP_TAGLINE,
            'featuredCourses' => $featuredCourses,
            'categories'      => $categories,
            'announcements'   => $announcements,
            'stats'           => $stats,
        ], 'public');
    }

    /**
     * About Us Page (GET /about)
     */
    public function about(): void
    {
        $stats = $this->courseModel->getPublicPlatformStats();

        $this->view('public/about', [
            'pageTitle' => 'About Us | ' . APP_NAME,
            'stats'     => $stats,
        ], 'public');
    }

    /**
     * Course Catalog & Public Material Search (GET /courses)
     */
    public function courses(): void
    {
        $search = (string) $this->query('q', '');
        $categorySlug = (string) $this->query('category', '');
        $page = max(1, (int) $this->query('page', 1));

        $totalCourses = $this->courseModel->countPublicCourses($search, $categorySlug);
        $pagination = paginate_meta($totalCourses, $page, ITEMS_PER_PAGE);

        $courses = $this->courseModel->getPublicCourses(
            $search,
            $categorySlug,
            $pagination['per_page'],
            $pagination['offset']
        );

        $categories = $this->courseModel->getActiveCategories();
        $matchingMaterials = $search !== ''
            ? $this->courseModel->searchPublicMaterials($search, 8)
            : [];

        $this->view('public/courses', [
            'pageTitle'         => 'Course Catalog | ' . APP_NAME,
            'courses'           => $courses,
            'categories'        => $categories,
            'matchingMaterials' => $matchingMaterials,
            'search'            => $search,
            'categorySlug'      => $categorySlug,
            'pagination'        => $pagination,
        ], 'public');
    }

    /**
     * Course Details Page (GET /courses/{slug})
     */
    public function courseDetail(string $slug): void
    {
        $course = $this->courseModel->findPublishedBySlug($slug);
        if ($course === null) {
            (new Router())->renderErrorPage(404, 'Course Not Found', 'The requested course does not exist or is no longer available.');
            return;
        }

        $courseId = (int) $course['id'];
        $lessons = $this->courseModel->getPublishedLessons($courseId);
        $materials = $this->courseModel->getCourseMaterials($courseId);

        $isEnrolled = false;
        $isOwnerOrAdmin = false;

        if (Auth::check()) {
            $userId = (int) Auth::id();
            $role = (string) Auth::role();

            if ($role === 'student') {
                $isEnrolled = $this->courseModel->isStudentEnrolled($courseId, $userId);
            } elseif ($role === 'admin' || ($role === 'teacher' && (int) $course['teacher_id'] === $userId)) {
                $isOwnerOrAdmin = true;
            }
        }

        $this->view('public/course-detail', [
            'pageTitle'      => $course['title'] . ' | ' . APP_NAME,
            'course'         => $course,
            'lessons'        => $lessons,
            'materials'      => $materials,
            'isEnrolled'     => $isEnrolled,
            'isOwnerOrAdmin' => $isOwnerOrAdmin,
        ], 'public');
    }

    /**
     * Public Lesson Preview Page (GET /courses/{slug}/lesson/{lessonSlug})
     */
    public function lessonPreview(string $courseSlug, string $lessonSlug): void
    {
        $course = $this->courseModel->findPublishedBySlug($courseSlug);
        if ($course === null) {
            (new Router())->renderErrorPage(404, 'Course Not Found', 'The requested course could not be found.');
            return;
        }

        $courseId = (int) $course['id'];
        $lesson = $this->courseModel->findPublishedLesson($courseId, $lessonSlug);
        if ($lesson === null) {
            (new Router())->renderErrorPage(404, 'Lesson Not Found', 'The requested lesson could not be found.');
            return;
        }

        $canAccess = (int) $lesson['is_preview'] === 1;
        $isEnrolled = false;

        if (Auth::check()) {
            $userId = (int) Auth::id();
            $role = (string) Auth::role();

            if ($role === 'admin' || ($role === 'teacher' && (int) $course['teacher_id'] === $userId)) {
                $canAccess = true;
            } elseif ($role === 'student') {
                $isEnrolled = $this->courseModel->isStudentEnrolled($courseId, $userId);
                if ($isEnrolled) {
                    $canAccess = true;
                }
            }
        }

        if (!$canAccess) {
            Auth::setFlash('warning', 'This lesson is available only to enrolled students. Please log in and enroll to view it.');
            $this->redirect('/courses/' . $course['slug']);
        }

        $allLessons = $this->courseModel->getPublishedLessons($courseId);

        $this->view('public/lesson-preview', [
            'pageTitle'  => $lesson['title'] . ' - ' . $course['title'] . ' | ' . APP_NAME,
            'course'     => $course,
            'lesson'     => $lesson,
            'allLessons' => $allLessons,
            'isEnrolled' => $isEnrolled,
        ], 'public');
    }

    /**
     * Public Teacher Profiles Page (GET /teachers)
     */
    public function teachers(): void
    {
        $teachers = $this->userModel->getPublicTeachers(50);

        $this->view('public/teachers', [
            'pageTitle' => 'Teachers & Faculty | ' . APP_NAME,
            'teachers'  => $teachers,
        ], 'public');
    }

    /**
     * Public Announcements Page (GET /announcements)
     */
    public function announcements(): void
    {
        $page = max(1, (int) $this->query('page', 1));
        $total = $this->announcementModel->countPublic();
        $pagination = paginate_meta($total, $page, 10);
        $announcements = $this->announcementModel->getPublicAnnouncements(
            $pagination['per_page'],
            $pagination['offset']
        );

        $this->view('public/announcements', [
            'pageTitle'     => 'Announcements | ' . APP_NAME,
            'announcements' => $announcements,
            'pagination'    => $pagination,
        ], 'public');
    }
}