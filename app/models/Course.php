<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Course Model
 * Handles public course catalog, search, details, lessons preview, and teacher/admin course queries.
 */
class Course extends Model
{
    protected string $table = 'courses';

    /**
     * Get all active course categories with published course counts.
     */
    public function getActiveCategories(): array
    {
        $sql = 'SELECT cat.*,
                       (SELECT COUNT(*)
                        FROM courses c
                        WHERE c.category_id = cat.id AND c.status = \'published\') AS courses_count
                FROM course_categories cat
                WHERE cat.is_active = 1
                ORDER BY cat.name ASC';

        return $this->db->fetchAll($sql);
    }

    /**
     * Get featured published courses for the public landing page.
     */
    public function getFeaturedPublished(int $limit = 6): array
    {
        $sql = 'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                       up.first_name AS teacher_first_name, up.last_name AS teacher_last_name,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lessons_count,
                       (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = c.id AND ce.status != \'dropped\') AS students_count
                FROM courses c
                INNER JOIN course_categories cat ON cat.id = c.category_id
                INNER JOIN users u ON u.id = c.teacher_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE c.status = \'published\' AND cat.is_active = 1
                ORDER BY c.is_featured DESC, c.created_at DESC
                LIMIT :limit';

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count published courses matching optional search keyword and category slug.
     */
    public function countPublicCourses(string $search = '', string $categorySlug = ''): int
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM courses c
                INNER JOIN course_categories cat ON cat.id = c.category_id
                WHERE c.status = \'published\' AND cat.is_active = 1';
        $params = [];

        if ($categorySlug !== '') {
            $sql .= ' AND cat.slug = :category_slug';
            $params['category_slug'] = $categorySlug;
        }

        if ($search !== '') {
            $sql .= ' AND (c.title LIKE :q1 OR c.course_code LIKE :q2 OR c.short_description LIKE :q3)';
            $term = '%' . $search . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $row = $this->db->fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Fetch paginated published courses with optional search and category filters.
     */
    public function getPublicCourses(
        string $search = '',
        string $categorySlug = '',
        int $limit = 12,
        int $offset = 0
    ): array {
        $sql = 'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                       up.first_name AS teacher_first_name, up.last_name AS teacher_last_name,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lessons_count,
                       (SELECT COUNT(*) FROM learning_materials lm WHERE lm.course_id = c.id) AS materials_count,
                       (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = c.id AND ce.status != \'dropped\') AS students_count
                FROM courses c
                INNER JOIN course_categories cat ON cat.id = c.category_id
                INNER JOIN users u ON u.id = c.teacher_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE c.status = \'published\' AND cat.is_active = 1';

        $params = [];

        if ($categorySlug !== '') {
            $sql .= ' AND cat.slug = :category_slug';
            $params['category_slug'] = $categorySlug;
        }

        if ($search !== '') {
            $sql .= ' AND (c.title LIKE :q1 OR c.course_code LIKE :q2 OR c.short_description LIKE :q3)';
            $term = '%' . $search . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $sql .= ' ORDER BY c.is_featured DESC, c.created_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Search published learning materials by title or description (for public catalog search).
     */
    public function searchPublicMaterials(string $search, int $limit = 8): array
    {
        if (trim($search) === '') {
            return [];
        }

        $sql = 'SELECT lm.id, lm.title, lm.description, lm.file_type, lm.file_size, lm.is_public_preview,
                       c.title AS course_title, c.slug AS course_slug, c.course_code
                FROM learning_materials lm
                INNER JOIN courses c ON c.id = lm.course_id
                WHERE c.status = \'published\'
                  AND (lm.title LIKE :q1 OR lm.description LIKE :q2 OR lm.file_name LIKE :q3)
                ORDER BY lm.created_at DESC
                LIMIT :limit';

        $term = '%' . trim($search) . '%';
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':q1', $term, PDO::PARAM_STR);
        $stmt->bindValue(':q2', $term, PDO::PARAM_STR);
        $stmt->bindValue(':q3', $term, PDO::PARAM_STR);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Find a single published course by its URL slug with full teacher and category metadata.
     */
    public function findPublishedBySlug(string $slug): ?array
    {
        $sql = 'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                       u.email AS teacher_email,
                       up.first_name AS teacher_first_name, up.last_name AS teacher_last_name,
                       up.department AS teacher_department, up.bio AS teacher_bio,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lessons_count,
                       (SELECT COUNT(*) FROM learning_materials lm WHERE lm.course_id = c.id) AS materials_count,
                       (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = c.id AND ce.status != \'dropped\') AS students_count
                FROM courses c
                INNER JOIN course_categories cat ON cat.id = c.category_id
                INNER JOIN users u ON u.id = c.teacher_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE c.slug = :slug AND c.status = \'published\'
                LIMIT 1';

        return $this->db->fetch($sql, ['slug' => $slug]);
    }

    /**
     * Get published lessons belonging to a course ordered by sort_order.
     */
    public function getPublishedLessons(int $courseId): array
    {
        $sql = 'SELECT id, course_id, title, slug, module_category, sort_order, is_preview, created_at
                FROM lessons
                WHERE course_id = :course_id AND is_published = 1
                ORDER BY sort_order ASC, id ASC';

        return $this->db->fetchAll($sql, ['course_id' => $courseId]);
    }

    /**
     * Get a single published lesson by course ID and lesson slug.
     */
    public function findPublishedLesson(int $courseId, string $lessonSlug): ?array
    {
        $sql = 'SELECT *
                FROM lessons
                WHERE course_id = :course_id AND slug = :slug AND is_published = 1
                LIMIT 1';

        return $this->db->fetch($sql, [
            'course_id' => $courseId,
            'slug'      => $lessonSlug,
        ]);
    }

    /**
     * Get learning materials listed under a course.
     */
    public function getCourseMaterials(int $courseId): array
    {
        $sql = 'SELECT id, course_id, lesson_id, title, description, material_category,
                       file_name, file_type, file_size, download_count, is_public_preview, created_at
                FROM learning_materials
                WHERE course_id = :course_id
                ORDER BY created_at DESC';

        return $this->db->fetchAll($sql, ['course_id' => $courseId]);
    }

    /**
     * Check if a student is actively enrolled in a given course.
     */
    public function isStudentEnrolled(int $courseId, int $studentId): bool
    {
        $row = $this->db->fetch(
            'SELECT id FROM course_enrollments
             WHERE course_id = :course_id AND student_id = :student_id AND status != \'dropped\'
             LIMIT 1',
            [
                'course_id'  => $courseId,
                'student_id' => $studentId,
            ]
        );

        return $row !== null;
    }

    /**
     * Get public platform statistics for the landing page.
     */
    public function getPublicPlatformStats(): array
    {
        $coursesRow = $this->db->fetch('SELECT COUNT(*) AS total FROM courses WHERE status = \'published\'');
        $teachersRow = $this->db->fetch('SELECT COUNT(*) AS total FROM users WHERE role = \'teacher\' AND status = \'active\'');
        $studentsRow = $this->db->fetch('SELECT COUNT(*) AS total FROM users WHERE role = \'student\' AND status = \'active\'');
        $materialsRow = $this->db->fetch('SELECT COUNT(*) AS total FROM learning_materials');

        return [
            'courses'   => (int) ($coursesRow['total'] ?? 0),
            'teachers'  => (int) ($teachersRow['total'] ?? 0),
            'students'  => (int) ($studentsRow['total'] ?? 0),
            'materials' => (int) ($materialsRow['total'] ?? 0),
        ];
    }

    /**
     * Generate a unique course slug.
     */
    public function generateUniqueSlug(string $title, ?int $excludeCourseId = null): string
    {
        $baseSlug = slugify($title);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $sql = 'SELECT id FROM courses WHERE slug = :slug';
            $params = ['slug' => $slug];

            if ($excludeCourseId !== null) {
                $sql .= ' AND id != :exclude_id';
                $params['exclude_id'] = $excludeCourseId;
            }

            if ($this->db->fetch($sql . ' LIMIT 1', $params) === null) {
                return $slug;
            }

            $counter++;
            $slug = $baseSlug . '-' . $counter;
        }
    }

    /**
     * Check whether a course code already exists.
     */
    public function courseCodeExists(string $code, ?int $excludeCourseId = null): bool
    {
        $sql = 'SELECT id FROM courses WHERE course_code = :code';
        $params = ['code' => strtoupper(trim($code))];

        if ($excludeCourseId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeCourseId;
        }

        return $this->db->fetch($sql . ' LIMIT 1', $params) !== null;
    }

    // -------------------------------------------------------------------------
    // Teacher & Admin Course Management Methods
    // -------------------------------------------------------------------------

    /**
     * Get all courses owned by a specific teacher with counts.
     */
    public function getByTeacher(int $teacherId): array
    {
        $sql = 'SELECT c.*, cat.name AS category_name,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lessons_count,
                       (SELECT COUNT(*) FROM learning_materials lm WHERE lm.course_id = c.id) AS materials_count,
                       (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignments_count,
                       (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = c.id AND ce.status != \'dropped\') AS students_count
                FROM courses c
                INNER JOIN course_categories cat ON cat.id = c.category_id
                WHERE c.teacher_id = :teacher_id
                ORDER BY c.created_at DESC';

        return $this->db->fetchAll($sql, ['teacher_id' => $teacherId]);
    }

    /**
     * Find a course verifying it is owned by the given teacher.
     */
    public function findOwnedByTeacher(int $courseId, int $teacherId): ?array
    {
        return $this->db->fetch(
            'SELECT c.*, cat.name AS category_name
             FROM courses c
             INNER JOIN course_categories cat ON cat.id = c.category_id
             WHERE c.id = :id AND c.teacher_id = :teacher_id LIMIT 1',
            ['id' => $courseId, 'teacher_id' => $teacherId]
        );
    }

    /**
     * Create a new course record.
     */
    public function createCourse(array $data): int
    {
        $title = trim((string) $data['title']);
        $slug = $this->generateUniqueSlug($title);

        $this->db->execute(
            'INSERT INTO courses
             (category_id, teacher_id, course_code, title, slug, short_description, description, status, is_featured, thumbnail_path)
             VALUES (:category_id, :teacher_id, :course_code, :title, :slug, :short_description, :description, :status, :is_featured, :thumbnail_path)',
            [
                'category_id'       => (int) $data['category_id'],
                'teacher_id'        => (int) $data['teacher_id'],
                'course_code'       => strtoupper(trim((string) $data['course_code'])),
                'title'             => $title,
                'slug'              => $slug,
                'short_description' => trim((string) $data['short_description']),
                'description'       => trim((string) $data['description']),
                'status'            => $data['status'] ?? 'draft',
                'is_featured'       => !empty($data['is_featured']) ? 1 : 0,
                'thumbnail_path'   => $data['thumbnail_path'] ?? null,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing course record.
     */
    public function updateCourse(int $courseId, array $data): bool
    {
        $title = trim((string) $data['title']);
        $slug = $this->generateUniqueSlug($title, $courseId);

        $sql = 'UPDATE courses
                SET category_id = :category_id,
                    course_code = :course_code,
                    title = :title,
                    slug = :slug,
                    short_description = :short_description,
                    description = :description,
                    status = :status,
                    is_featured = :is_featured';

        $params = [
            'category_id'       => (int) $data['category_id'],
            'course_code'       => strtoupper(trim((string) $data['course_code'])),
            'title'             => $title,
            'slug'              => $slug,
            'short_description' => trim((string) $data['short_description']),
            'description'       => trim((string) $data['description']),
            'status'            => $data['status'] ?? 'draft',
            'is_featured'       => !empty($data['is_featured']) ? 1 : 0,
            'id'                => $courseId,
        ];

        if (array_key_exists('thumbnail_path', $data)) {
            $sql .= ', thumbnail_path = :thumbnail_path';
            $params['thumbnail_path'] = $data['thumbnail_path'];
        }

        if (!empty($data['teacher_id'])) {
            $sql .= ', teacher_id = :teacher_id';
            $params['teacher_id'] = (int) $data['teacher_id'];
        }

        $sql .= ' WHERE id = :id';
        $this->db->execute($sql, $params);
        return true;
    }

    public function updateCourseCover(int $courseId, ?string $path): bool
    {
        $this->db->execute('UPDATE courses SET thumbnail_path = :path WHERE id = :id', [
            'path' => $path,
            'id' => $courseId,
        ]);
        return true;
    }

    /**
     * Get dashboard statistics for a teacher.
     */
    public function getTeacherOverviewStats(int $teacherId): array
    {
        $coursesRow = $this->db->fetch(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = \'published\' THEN 1 ELSE 0 END) AS published
             FROM courses
             WHERE teacher_id = :teacher_id',
            ['teacher_id' => $teacherId]
        );

        $studentsRow = $this->db->fetch(
            'SELECT COUNT(DISTINCT ce.student_id) AS total
             FROM course_enrollments ce
             INNER JOIN courses c ON c.id = ce.course_id
             WHERE c.teacher_id = :teacher_id AND ce.status != \'dropped\'',
            ['teacher_id' => $teacherId]
        );

        $materialsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM learning_materials lm
             INNER JOIN courses c ON c.id = lm.course_id
             WHERE c.teacher_id = :teacher_id',
            ['teacher_id' => $teacherId]
        );

        $pendingSubsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM assignment_submissions sub
             INNER JOIN assignments a ON a.id = sub.assignment_id
             INNER JOIN courses c ON c.id = a.course_id
             LEFT JOIN grades g ON g.submission_id = sub.id
             WHERE c.teacher_id = :teacher_id AND g.id IS NULL',
            ['teacher_id' => $teacherId]
        );

        $gradedSubsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM assignment_submissions sub
             INNER JOIN assignments a ON a.id = sub.assignment_id
             INNER JOIN courses c ON c.id = a.course_id
             INNER JOIN grades g ON g.submission_id = sub.id
             WHERE c.teacher_id = :teacher_id',
            ['teacher_id' => $teacherId]
        );

        $pendingCount = (int) ($pendingSubsRow['total'] ?? 0);
        $gradedCount = (int) ($gradedSubsRow['total'] ?? 0);

        return [
            'total_courses'       => (int) ($coursesRow['total'] ?? 0),
            'published_courses'   => (int) ($coursesRow['published'] ?? 0),
            'enrolled_students'   => (int) ($studentsRow['total'] ?? 0),
            'total_materials'     => (int) ($materialsRow['total'] ?? 0),
            'pending_submissions' => $pendingCount,
            'graded_submissions'  => $gradedCount,
            'total_submissions'   => $pendingCount + $gradedCount,
        ];
    }

    /**
     * Get per-course enrollment and average completion analytics for Teacher charts.
     */
    public function getTeacherCourseAnalytics(int $teacherId, int $limit = 6): array
    {
        $sql = 'SELECT c.id, c.course_code, c.title,
                       COUNT(DISTINCT CASE WHEN ce.status != \'dropped\' THEN ce.id END) AS students_count,
                       COALESCE(AVG(CASE WHEN ce.status != \'dropped\' THEN ce.progress_percent END), 0) AS avg_progress
                FROM courses c
                LEFT JOIN course_enrollments ce ON ce.course_id = c.id
                WHERE c.teacher_id = :teacher_id
                GROUP BY c.id, c.course_code, c.title
                ORDER BY students_count DESC, c.created_at DESC
                LIMIT :limit';

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get enrolled students and their progress/average grade across a teacher's courses.
     */
    public function getEnrolledStudentsForTeacher(int $teacherId, int $courseId = 0): array
    {
        $sql = 'SELECT ce.id AS enrollment_id, ce.status AS enrollment_status,
                       ce.progress_percent, ce.enrolled_at,
                       c.id AS course_id, c.course_code, c.title AS course_title,
                       u.id AS student_id, u.email AS student_email,
                       up.first_name, up.last_name, up.student_or_employee_id, up.department,
                       (SELECT COALESCE(AVG((g.score / NULLIF(a.max_score, 0)) * 100), 0)
                        FROM grades g
                        INNER JOIN assignment_submissions sub ON sub.id = g.submission_id
                        INNER JOIN assignments a ON a.id = sub.assignment_id
                        WHERE sub.student_id = u.id AND a.course_id = c.id) AS course_avg_grade
                FROM course_enrollments ce
                INNER JOIN courses c ON c.id = ce.course_id
                INNER JOIN users u ON u.id = ce.student_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE c.teacher_id = :teacher_id AND ce.status != \'dropped\'';

        $params = ['teacher_id' => $teacherId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        $sql .= ' ORDER BY c.course_code ASC, up.last_name ASC, up.first_name ASC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Count courses across platform (for Admin management).
     */
    public function countAllForAdmin(string $search = '', string $status = ''): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM courses c WHERE 1=1';
        $params = [];

        if ($status !== '') {
            $sql .= ' AND c.status = :status';
            $params['status'] = $status;
        }

        if (trim($search) !== '') {
            $sql .= ' AND (c.title LIKE :q1 OR c.course_code LIKE :q2)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
        }

        $row = $this->db->fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Get paginated courses across platform (for Admin management).
     */
    public function getAllForAdmin(
        string $search = '',
        string $status = '',
        int $limit = 15,
        int $offset = 0
    ): array {
        $sql = 'SELECT c.*, cat.name AS category_name,
                       up.first_name AS teacher_first_name, up.last_name AS teacher_last_name,
                       (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = c.id AND ce.status != \'dropped\') AS students_count,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lessons_count
                FROM courses c
                INNER JOIN course_categories cat ON cat.id = c.category_id
                INNER JOIN users u ON u.id = c.teacher_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';

        $params = [];

        if ($status !== '') {
            $sql .= ' AND c.status = :status';
            $params['status'] = $status;
        }

        if (trim($search) !== '') {
            $sql .= ' AND (c.title LIKE :q1 OR c.course_code LIKE :q2)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
        }

        $sql .= ' ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->getConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
