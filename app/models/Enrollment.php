<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Enrollment & Student Learning Progress Model
 */
class Enrollment extends Model
{
    protected string $table = 'course_enrollments';

    /**
     * Get active/completed enrollment record for a student in a specific course.
     */
    public function findEnrollment(int $courseId, int $studentId): ?array
    {
        return $this->db->fetch(
            'SELECT * FROM course_enrollments WHERE course_id = :course_id AND student_id = :student_id LIMIT 1',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );
    }

    /**
     * Enroll a student in a published course (or re-activate a dropped enrollment).
     */
    public function enrollStudent(int $courseId, int $studentId): bool
    {
        $existing = $this->findEnrollment($courseId, $studentId);

        if ($existing !== null) {
            if ($existing['status'] !== 'dropped') {
                return false;
            }

            $this->db->execute(
                'UPDATE course_enrollments
                 SET status = \'enrolled\', enrolled_at = NOW(), completed_at = NULL
                 WHERE id = :id',
                ['id' => (int) $existing['id']]
            );
            $this->recalculateProgress($courseId, $studentId);
            return true;
        }

        $this->db->execute(
            'INSERT INTO course_enrollments (course_id, student_id, status, progress_percent)
             VALUES (:course_id, :student_id, \'enrolled\', 0.00)',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );

        return true;
    }

    /**
     * Drop an enrolled course for a student.
     */
    public function dropCourse(int $courseId, int $studentId): bool
    {
        $affected = $this->db->execute(
            'UPDATE course_enrollments
             SET status = \'dropped\'
             WHERE course_id = :course_id AND student_id = :student_id AND status != \'dropped\'',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );

        return $affected > 0;
    }

    /**
     * Fetch all active/completed enrolled courses for a student with progress and counts.
     */
    public function getStudentCourses(int $studentId): array
    {
        $sql = 'SELECT ce.id AS enrollment_id, ce.status AS enrollment_status,
                       ce.progress_percent, ce.enrolled_at, ce.completed_at,
                       c.*, cat.name AS category_name,
                       up.first_name AS teacher_first_name, up.last_name AS teacher_last_name,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS total_lessons,
                       (SELECT COUNT(*)
                        FROM lesson_completions lc
                        INNER JOIN lessons l2 ON l2.id = lc.lesson_id
                        WHERE lc.student_id = ce.student_id AND l2.course_id = c.id AND l2.is_published = 1) AS completed_lessons,
                       (SELECT COUNT(*) FROM learning_materials lm WHERE lm.course_id = c.id) AS materials_count,
                       (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id AND a.status = \'published\') AS assignments_count
                FROM course_enrollments ce
                INNER JOIN courses c ON c.id = ce.course_id
                INNER JOIN course_categories cat ON cat.id = c.category_id
                INNER JOIN users u ON u.id = c.teacher_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE ce.student_id = :student_id
                  AND ce.status != \'dropped\'
                  AND c.status = \'published\'
                ORDER BY ce.enrolled_at DESC';

        return $this->db->fetchAll($sql, ['student_id' => $studentId]);
    }

    /**
     * Get published courses for student browsing along with current enrollment status.
     */
    public function getBrowseCoursesForStudent(
        int $studentId,
        string $search = '',
        string $categorySlug = '',
        int $limit = 12,
        int $offset = 0
    ): array {
        $sql = 'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                       up.first_name AS teacher_first_name, up.last_name AS teacher_last_name,
                       (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.is_published = 1) AS lessons_count,
                       (SELECT COUNT(*) FROM learning_materials lm WHERE lm.course_id = c.id) AS materials_count,
                       ce.status AS enrollment_status
                FROM courses c
                INNER JOIN course_categories cat ON cat.id = c.category_id
                INNER JOIN users u ON u.id = c.teacher_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                LEFT JOIN course_enrollments ce
                  ON ce.course_id = c.id AND ce.student_id = :student_id AND ce.status != \'dropped\'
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
        $stmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get published lessons for a course with the student's completion flag.
     */
    public function getCourseLessonsWithProgress(int $courseId, int $studentId): array
    {
        $sql = 'SELECT l.*,
                       CASE WHEN lc.id IS NOT NULL THEN 1 ELSE 0 END AS is_completed,
                       lc.completed_at
                FROM lessons l
                LEFT JOIN lesson_completions lc
                  ON lc.lesson_id = l.id AND lc.student_id = :student_id
                WHERE l.course_id = :course_id AND l.is_published = 1
                ORDER BY l.sort_order ASC, l.id ASC';

        return $this->db->fetchAll($sql, [
            'course_id'  => $courseId,
            'student_id' => $studentId,
        ]);
    }

    /**
     * Toggle a lesson's completion status and recalculate course progress percentage.
     */
    public function toggleLessonCompletion(int $courseId, int $lessonId, int $studentId): float
    {
        $existing = $this->db->fetch(
            'SELECT id FROM lesson_completions WHERE student_id = :student_id AND lesson_id = :lesson_id LIMIT 1',
            ['student_id' => $studentId, 'lesson_id' => $lessonId]
        );

        if ($existing !== null) {
            $this->db->execute(
                'DELETE FROM lesson_completions WHERE id = :id',
                ['id' => (int) $existing['id']]
            );
        } else {
            $this->db->execute(
                'INSERT INTO lesson_completions (student_id, lesson_id) VALUES (:student_id, :lesson_id)',
                ['student_id' => $studentId, 'lesson_id' => $lessonId]
            );
        }

        return $this->recalculateProgress($courseId, $studentId);
    }

    /**
     * Recalculate and persist progress_percent for a student's course enrollment.
     */
    public function recalculateProgress(int $courseId, int $studentId): float
    {
        $totalRow = $this->db->fetch(
            'SELECT COUNT(*) AS total FROM lessons WHERE course_id = :course_id AND is_published = 1',
            ['course_id' => $courseId]
        );
        $totalLessons = (int) ($totalRow['total'] ?? 0);

        $completedRow = $this->db->fetch(
            'SELECT COUNT(*) AS completed
             FROM lesson_completions lc
             INNER JOIN lessons l ON l.id = lc.lesson_id
             WHERE lc.student_id = :student_id AND l.course_id = :course_id AND l.is_published = 1',
            ['student_id' => $studentId, 'course_id' => $courseId]
        );
        $completedLessons = (int) ($completedRow['completed'] ?? 0);

        $percent = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100, 2)
            : 0.00;

        $isDone = ($totalLessons > 0 && $completedLessons >= $totalLessons);

        $this->db->execute(
            'UPDATE course_enrollments
             SET progress_percent = :progress,
                 status = :status,
                 completed_at = :completed_at
             WHERE course_id = :course_id AND student_id = :student_id AND status != \'dropped\'',
            [
                'progress'     => $percent,
                'status'       => $isDone ? 'completed' : 'enrolled',
                'completed_at' => $isDone ? date('Y-m-d H:i:s') : null,
                'course_id'    => $courseId,
                'student_id'   => $studentId,
            ]
        );

        return $percent;
    }

    /**
     * Get learning materials across courses a student is enrolled in.
     */
    public function getStudentMaterials(int $studentId, int $courseId = 0, string $search = ''): array
    {
        $sql = 'SELECT lm.*, c.title AS course_title, c.course_code, c.slug AS course_slug,
                       l.title AS lesson_title
                FROM learning_materials lm
                INNER JOIN courses c ON c.id = lm.course_id
                INNER JOIN course_enrollments ce ON ce.course_id = c.id
                LEFT JOIN lessons l ON l.id = lm.lesson_id
                WHERE ce.student_id = :student_id
                  AND ce.status != \'dropped\'
                  AND c.status = \'published\'';

        $params = ['student_id' => $studentId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        if (trim($search) !== '') {
            $sql .= ' AND (lm.title LIKE :q1 OR lm.description LIKE :q2 OR lm.material_category LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $sql .= ' ORDER BY lm.created_at DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Find a learning material with course ownership metadata for authorized downloads.
     */
    public function findMaterialForDownload(int $materialId): ?array
    {
        return $this->db->fetch(
            'SELECT lm.*, c.teacher_id, c.status AS course_status
             FROM learning_materials lm
             INNER JOIN courses c ON c.id = lm.course_id
             WHERE lm.id = :id
             LIMIT 1',
            ['id' => $materialId]
        );
    }

    /**
     * Increment download counter for a learning material.
     */
    public function incrementDownloadCount(int $materialId): void
    {
        $this->db->execute(
            'UPDATE learning_materials SET download_count = download_count + 1 WHERE id = :id',
            ['id' => $materialId]
        );
    }

    /**
     * Aggregate summary statistics for the Student Overview dashboard.
     */
    public function getStudentOverviewStats(int $studentId): array
    {
        $enrolledRow = $this->db->fetch(
            'SELECT COUNT(*) AS total, COALESCE(AVG(progress_percent), 0) AS avg_progress
             FROM course_enrollments ce
             INNER JOIN courses c ON c.id = ce.course_id
             WHERE ce.student_id = :student_id AND ce.status != \'dropped\' AND c.status = \'published\'',
            ['student_id' => $studentId]
        );

        $completedCoursesRow = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM course_enrollments
             WHERE student_id = :student_id AND status = \'completed\'',
            ['student_id' => $studentId]
        );

        $availableMaterialsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM learning_materials lm
             INNER JOIN courses c ON c.id = lm.course_id
             INNER JOIN course_enrollments ce ON ce.course_id = c.id
             WHERE ce.student_id = :student_id
               AND ce.status != \'dropped\'
               AND c.status = \'published\'',
            ['student_id' => $studentId]
        );

        $pendingAssignmentsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM assignments a
             INNER JOIN course_enrollments ce ON ce.course_id = a.course_id
             INNER JOIN courses c ON c.id = a.course_id
             LEFT JOIN assignment_submissions sub
               ON sub.assignment_id = a.id AND sub.student_id = ce.student_id
             WHERE ce.student_id = :student_id
               AND ce.status != \'dropped\'
               AND c.status = \'published\'
               AND a.status = \'published\'
               AND sub.id IS NULL',
            ['student_id' => $studentId]
        );

        $completedAssignmentsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM assignment_submissions sub
             INNER JOIN assignments a ON a.id = sub.assignment_id
             INNER JOIN course_enrollments ce ON ce.course_id = a.course_id
             WHERE sub.student_id = :student_id_sub
               AND ce.student_id = :student_id_ce
               AND ce.status != \'dropped\'',
            ['student_id_sub' => $studentId, 'student_id_ce' => $studentId]
        );

        $avgGradeRow = $this->db->fetch(
            'SELECT COALESCE(AVG((g.score / NULLIF(a.max_score, 0)) * 100), 0) AS avg_percent,
                    COUNT(g.id) AS graded_count
             FROM grades g
             INNER JOIN assignment_submissions sub ON sub.id = g.submission_id
             INNER JOIN assignments a ON a.id = sub.assignment_id
             WHERE sub.student_id = :student_id',
            ['student_id' => $studentId]
        );

        return [
            'enrolled_courses'      => (int) ($enrolledRow['total'] ?? 0),
            'completed_courses'     => (int) ($completedCoursesRow['total'] ?? 0),
            'available_materials'   => (int) ($availableMaterialsRow['total'] ?? 0),
            'avg_progress'          => round((float) ($enrolledRow['avg_progress'] ?? 0), 1),
            'pending_assignments'   => (int) ($pendingAssignmentsRow['total'] ?? 0),
            'completed_assignments' => (int) ($completedAssignmentsRow['total'] ?? 0),
            'avg_grade_percent'     => round((float) ($avgGradeRow['avg_percent'] ?? 0), 1),
            'graded_count'          => (int) ($avgGradeRow['graded_count'] ?? 0),
        ];
    }
}