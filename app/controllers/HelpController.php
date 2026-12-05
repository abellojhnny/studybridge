<?php

declare(strict_types=1);

/** Rule-based site guide endpoint for the floating help widget. */
class HelpController extends Controller
{
    public function answer(): void
    {
        $tokenName = defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : '_csrf_token';
        $token = $_POST[$tokenName] ?? null;
        if (!Auth::verifyCsrf(is_string($token) ? $token : null)) {
            $this->json(['error' => 'Your session security token expired. Refresh the page and try again.'], 403);
        }

        $rawQuestion = $this->post('message', '');
        if (!is_string($rawQuestion)) {
            $this->json(['error' => 'Please enter a question as text.'], 422);
        }
        $question = trim($rawQuestion);
        if ($question === '' || mb_strlen($question) > 500) {
            $this->json(['error' => 'Please enter a question under 500 characters.'], 422);
        }

        $normalized = mb_strtolower($question);
        $role = Auth::role() ?? 'guest';
        $faqs = [
            [
                'intent' => 'enroll',
                'keywords' => ['enroll', 'enrol', 'join course', 'register course'],
            ],
            [
                'intent' => 'cover',
                'keywords' => ['cover', 'background image', 'course image', 'upload image'],
            ],
            [
                'intent' => 'materials',
                'keywords' => ['upload material', 'learning material', 'upload file', 'resource'],
            ],
            [
                'intent' => 'create_course',
                'keywords' => ['create course', 'new course', 'add course', 'publish course'],
            ],
            [
                'intent' => 'lessons',
                'keywords' => ['view lesson', 'open lesson', 'course lesson', 'manage lesson', 'manage lessons', 'add lesson'],
            ],
            [
                'intent' => 'progress',
                'keywords' => ['progress', 'course completion', 'track learning'],
            ],
            [
                'intent' => 'submit_work',
                'keywords' => ['assignment', 'submit work', 'submission', 'homework'],
            ],
            [
                'intent' => 'grades',
                'keywords' => ['grade', 'feedback', 'score'],
            ],
            [
                'intent' => 'password',
                'keywords' => ['password', 'forgot password', 'reset password', 'cannot log in', 'login'],
            ],
            [
                'intent' => 'search',
                'keywords' => ['search', 'find course', 'find material', 'where is'],
            ],
            [
                'intent' => 'account',
                'keywords' => ['account', 'profile', 'edit name', 'avatar'],
            ],
            [
                'intent' => 'navigation',
                'keywords' => ['student', 'teacher', 'admin', 'dashboard', 'where do i', 'system settings', 'reports', 'manage users'],
            ],
        ];

        $bestIntent = null;
        $bestScore = 0;
        foreach ($faqs as $faq) {
            $score = 0;
            foreach ($faq['keywords'] as $keyword) {
                if (str_contains($normalized, $keyword)) $score += mb_strlen($keyword) > 8 ? 2 : 1;
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIntent = $faq['intent'];
            }
        }

        $bestReply = match ($bestIntent) {
            'enroll' => $role === 'student'
                ? 'Open Browse Courses, choose a published course, then select Enroll. You can find it later under My Enrollments.'
                : 'Course enrollment is for student accounts. Create a student account or sign in, browse Courses, open a published course, and select Enroll.',
            'cover' => $role === 'teacher'
                ? 'Open Courses and create or edit a course. Pick one of the five course-specific covers, or upload a JPG, PNG, or WebP image up to 5 MB. Choose Reset to defaults to restore the gallery.'
                : 'Course covers are managed by teachers from the create or edit course form. Teachers can choose a subject-themed default or upload a JPG, PNG, or WebP image up to 5 MB.',
            'materials' => $role === 'teacher'
                ? 'Open Learning Materials, choose a course and optionally a lesson, enter a title, and upload the file. The page lists accepted file types and limits.'
                : 'Teachers add course resources from Learning Materials. Students can find available resources inside a course after enrolling, or use the public course previews.',
            'create_course' => $role === 'teacher'
                ? 'Open Courses and choose Create Course. Add the code, title, category, summary, and syllabus, select a cover, then save as a draft or publish.'
                : 'Course creation is a teacher feature. Sign in with a teacher account to create and publish courses.',
            'lessons' => $role === 'teacher'
                ? 'Open Lessons to add, edit, reorder, or publish lessons for one of your courses. Choose a course first, then manage its lesson list.'
                : 'Open a course from Browse Courses or My Enrollments, then choose a lesson from its curriculum. Some lessons require enrollment.',
            'progress' => $role === 'teacher'
                ? 'Open My Enrollments or the course progress view to review learner activity and completion for your courses.'
                : 'Open your dashboard or My Enrollments to check course completion and lesson progress.',
            'submit_work' => $role === 'student'
                ? 'Open Assignments, choose an assignment, and submit the requested text or file before its due date. Check Submissions for status and Grades for feedback.'
                : 'Students submit work from Assignments. Teachers can review it from Submissions and record marks from Grades.',
            'grades' => $role === 'teacher'
                ? 'Open Grades to review course marks and feedback, or Submissions to assess work that has not been graded yet.'
                : 'Open Grades from your dashboard to view scores and teacher feedback. Submission status is listed on the Submissions page.',
            'password' => 'Use Forgot Password on the Log In page to request a reset link. If you are signed in, open your profile or account settings to change your password.',
            'search' => 'Use the header search to search the platform. Guests can browse the public catalog; signed-in users can also search their role-specific records.',
            'account' => $role === 'guest'
                ? 'Choose Get Started or Register to create a student account, or use Log In if you already have an account.'
                : 'Open your profile from the account menu to update your personal details and profile photo.',
            'navigation' => match ($role) {
                'student' => 'Use the sidebar for Browse Courses, My Enrollments, Assignments, Submissions, Grades, and your profile.',
                'teacher' => 'Use the sidebar for Courses, Lessons, Learning Materials, Assignments, Submissions, Students, and Grades.',
                'admin' => 'Use the sidebar to manage users, students, teachers, courses, categories, learning materials, reports, and settings.',
                default => 'Browse public courses from the top menu. Use Get Started to create a student account or Log In if you already have one.',
            },
            default => null,
        };

        if ($bestReply === null) {
            $roleHint = match ($role) {
                'student' => ' I can help with course enrollment, lessons, progress, and assignments.',
                'teacher' => ' I can help with courses, covers, lessons, learning materials, and student progress.',
                'admin' => ' I can help with platform navigation, users, courses, reports, and settings.',
                default => ' I can help with browsing courses, registration, and signing in.',
            };
            $bestReply = 'I am not sure about that yet. Try rephrasing or ask about the main features available to you.' . $roleHint;
        }

        $this->json(['reply' => $bestReply]);
    }
}
