<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Assignment, Submission & Grading Model
 */
class Assignment extends Model
{
    protected string $table = 'assignments';

    /**
     * Get published assignments for a student across their enrolled courses.
     */
    public function getStudentAssignments(int $studentId, int $courseId = 0, string $filter = 'all'): array
    {
        $sql = 'SELECT a.*, c.title AS course_title, c.course_code, c.slug AS course_slug,
                       l.title AS lesson_title,
                       sub.id AS submission_id, sub.status AS submission_status,
                       sub.submitted_at, sub.file_name AS submission_file_name,
                       g.score, g.feedback, g.graded_at
                FROM assignments a
                INNER JOIN courses c ON c.id = a.course_id
                INNER JOIN course_enrollments ce ON ce.course_id = c.id
                LEFT JOIN lessons l ON l.id = a.lesson_id
                LEFT JOIN assignment_submissions sub
                  ON sub.assignment_id = a.id AND sub.student_id = ce.student_id
                LEFT JOIN grades g ON g.submission_id = sub.id
                WHERE ce.student_id = :student_id
                  AND ce.status != \'dropped\'
                  AND c.status = \'published\'
                  AND a.status IN (\'published\', \'closed\')';

        $params = ['student_id' => $studentId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        if ($filter === 'pending') {
            $sql .= ' AND sub.id IS NULL';
        } elseif ($filter === 'submitted') {
            $sql .= ' AND sub.id IS NOT NULL AND g.id IS NULL';
        } elseif ($filter === 'graded') {
            $sql .= ' AND g.id IS NOT NULL';
        }

        $sql .= ' ORDER BY a.due_date ASC, a.created_at DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Find a specific assignment if the student is enrolled in its course.
     */
    public function findForStudent(int $assignmentId, int $studentId): ?array
    {
        $sql = 'SELECT a.*, c.title AS course_title, c.course_code, c.slug AS course_slug,
                       c.teacher_id,
                       sub.id AS submission_id, sub.submission_text, sub.file_name AS submission_file_name,
                       sub.file_path AS submission_file_path, sub.file_size AS submission_file_size,
                       sub.status AS submission_status, sub.submitted_at,
                       g.score, g.feedback, g.graded_at
                FROM assignments a
                INNER JOIN courses c ON c.id = a.course_id
                INNER JOIN course_enrollments ce ON ce.course_id = c.id
                LEFT JOIN assignment_submissions sub
                  ON sub.assignment_id = a.id AND sub.student_id = ce.student_id
                LEFT JOIN grades g ON g.submission_id = sub.id
                WHERE a.id = :assignment_id
                  AND ce.student_id = :student_id
                  AND ce.status != \'dropped\'
                  AND c.status = \'published\'
                  AND a.status IN (\'published\', \'closed\')
                LIMIT 1';

        return $this->db->fetch($sql, [
            'assignment_id' => $assignmentId,
            'student_id'    => $studentId,
        ]);
    }

    /**
     * Create or update a student's assignment submission.
     */
    public function saveStudentSubmission(
        int $assignmentId,
        int $studentId,
        string $submissionText,
        ?array $uploadedFile,
        bool $isLate
    ): int {
        $existing = $this->db->fetch(
            'SELECT * FROM assignment_submissions
             WHERE assignment_id = :assignment_id AND student_id = :student_id
             LIMIT 1',
            [
                'assignment_id' => $assignmentId,
                'student_id'    => $studentId,
            ]
        );

        $status = $isLate ? 'late' : 'submitted';

        if ($existing !== null) {
            $fileName = $uploadedFile['original_name'] ?? $existing['file_name'];
            $storedName = $uploadedFile['stored_name'] ?? $existing['stored_name'];
            $filePath = $uploadedFile['file_path'] ?? $existing['file_path'];
            $fileSize = $uploadedFile['file_size'] ?? $existing['file_size'];

            $this->db->execute(
                'UPDATE assignment_submissions
                 SET submission_text = :submission_text,
                     file_name = :file_name,
                     stored_name = :stored_name,
                     file_path = :file_path,
                     file_size = :file_size,
                     status = :status,
                     submitted_at = NOW()
                 WHERE id = :id',
                [
                    'submission_text' => trim($submissionText) !== '' ? trim($submissionText) : null,
                    'file_name'       => $fileName,
                    'stored_name'     => $storedName,
                    'file_path'       => $filePath,
                    'file_size'       => $fileSize,
                    'status'          => $status,
                    'id'              => (int) $existing['id'],
                ]
            );

            return (int) $existing['id'];
        }

        $this->db->execute(
            'INSERT INTO assignment_submissions
             (assignment_id, student_id, submission_text, file_name, stored_name, file_path, file_size, status)
             VALUES (:assignment_id, :student_id, :submission_text, :file_name, :stored_name, :file_path, :file_size, :status)',
            [
                'assignment_id'   => $assignmentId,
                'student_id'      => $studentId,
                'submission_text' => trim($submissionText) !== '' ? trim($submissionText) : null,
                'file_name'       => $uploadedFile['original_name'] ?? null,
                'stored_name'     => $uploadedFile['stored_name'] ?? null,
                'file_path'       => $uploadedFile['file_path'] ?? null,
                'file_size'       => $uploadedFile['file_size'] ?? null,
                'status'          => $status,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Get all submissions uploaded by a student.
     */
    public function getStudentSubmissions(int $studentId): array
    {
        $sql = 'SELECT sub.*, a.title AS assignment_title, a.due_date, a.max_score,
                       c.id AS course_id, c.title AS course_title, c.course_code,
                       g.score, g.feedback, g.graded_at
                FROM assignment_submissions sub
                INNER JOIN assignments a ON a.id = sub.assignment_id
                INNER JOIN courses c ON c.id = a.course_id
                LEFT JOIN grades g ON g.submission_id = sub.id
                WHERE sub.student_id = :student_id
                ORDER BY sub.submitted_at DESC';

        return $this->db->fetchAll($sql, ['student_id' => $studentId]);
    }

    /**
     * Get all graded submissions with teacher feedback for a student.
     */
    public function getStudentGrades(int $studentId): array
    {
        $sql = 'SELECT g.*, sub.submitted_at, sub.status AS submission_status,
                       a.id AS assignment_id, a.title AS assignment_title, a.max_score, a.due_date,
                       c.id AS course_id, c.title AS course_title, c.course_code,
                       up.first_name AS grader_first_name, up.last_name AS grader_last_name
                FROM grades g
                INNER JOIN assignment_submissions sub ON sub.id = g.submission_id
                INNER JOIN assignments a ON a.id = sub.assignment_id
                INNER JOIN courses c ON c.id = a.course_id
                LEFT JOIN user_profiles up ON up.user_id = g.graded_by
                WHERE sub.student_id = :student_id
                ORDER BY g.graded_at DESC';

        return $this->db->fetchAll($sql, ['student_id' => $studentId]);
    }

    /**
     * Find a submission with ownership details for secure file downloads.
     */
    public function findSubmissionForDownload(int $submissionId): ?array
    {
        return $this->db->fetch(
            'SELECT sub.*, a.course_id, a.title AS assignment_title, c.teacher_id
             FROM assignment_submissions sub
             INNER JOIN assignments a ON a.id = sub.assignment_id
             INNER JOIN courses c ON c.id = a.course_id
             WHERE sub.id = :id
             LIMIT 1',
            ['id' => $submissionId]
        );
    }

    /**
     * Get published assignments belonging to a specific course (for Course Workspace view).
     */
    public function getCourseAssignmentsForStudent(int $courseId, int $studentId): array
    {
        return $this->getStudentAssignments($studentId, $courseId, 'all');
    }

    // -------------------------------------------------------------------------
    // Teacher & Admin Assignment, Submission & Grading Methods
    // -------------------------------------------------------------------------

    /**
     * Get all assignments across courses owned by a teacher.
     */
    public function getByTeacher(int $teacherId, int $courseId = 0): array
    {
        $sql = 'SELECT a.*, c.title AS course_title, c.course_code, l.title AS lesson_title,
                       (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id = a.id) AS submissions_count,
                       (SELECT COUNT(*)
                        FROM assignment_submissions sub
                        INNER JOIN grades g ON g.submission_id = sub.id
                        WHERE sub.assignment_id = a.id) AS graded_count
                FROM assignments a
                INNER JOIN courses c ON c.id = a.course_id
                LEFT JOIN lessons l ON l.id = a.lesson_id
                WHERE c.teacher_id = :teacher_id';

        $params = ['teacher_id' => $teacherId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        $sql .= ' ORDER BY a.due_date DESC, a.created_at DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Find a single assignment verifying it belongs to a course owned by the teacher.
     */
    public function findOwnedByTeacher(int $assignmentId, int $teacherId): ?array
    {
        return $this->db->fetch(
            'SELECT a.*, c.title AS course_title, c.course_code, c.teacher_id
             FROM assignments a
             INNER JOIN courses c ON c.id = a.course_id
             WHERE a.id = :assignment_id AND c.teacher_id = :teacher_id
             LIMIT 1',
            ['assignment_id' => $assignmentId, 'teacher_id' => $teacherId]
        );
    }

    /**
     * Create a new assignment.
     */
    public function createAssignment(array $data): int
    {
        $this->db->execute(
            'INSERT INTO assignments
             (course_id, lesson_id, created_by, title, instructions, max_score, due_date, allow_late, status)
             VALUES (:course_id, :lesson_id, :created_by, :title, :instructions, :max_score, :due_date, :allow_late, :status)',
            [
                'course_id'    => (int) $data['course_id'],
                'lesson_id'    => !empty($data['lesson_id']) ? (int) $data['lesson_id'] : null,
                'created_by'   => (int) $data['created_by'],
                'title'        => trim((string) $data['title']),
                'instructions' => trim((string) $data['instructions']),
                'max_score'    => (float) ($data['max_score'] ?? 100),
                'due_date'     => (string) $data['due_date'],
                'allow_late'   => !empty($data['allow_late']) ? 1 : 0,
                'status'       => $data['status'] ?? 'published',
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing assignment.
     */
    public function updateAssignment(int $assignmentId, array $data): bool
    {
        $this->db->execute(
            'UPDATE assignments
             SET course_id = :course_id,
                 lesson_id = :lesson_id,
                 title = :title,
                 instructions = :instructions,
                 max_score = :max_score,
                 due_date = :due_date,
                 allow_late = :allow_late,
                 status = :status
             WHERE id = :id',
            [
                'course_id'    => (int) $data['course_id'],
                'lesson_id'    => !empty($data['lesson_id']) ? (int) $data['lesson_id'] : null,
                'title'        => trim((string) $data['title']),
                'instructions' => trim((string) $data['instructions']),
                'max_score'    => (float) ($data['max_score'] ?? 100),
                'due_date'     => (string) $data['due_date'],
                'allow_late'   => !empty($data['allow_late']) ? 1 : 0,
                'status'       => $data['status'] ?? 'published',
                'id'           => $assignmentId,
            ]
        );

        return true;
    }

    /**
     * Get student submissions across a teacher's courses for review & grading.
     */
    public function getSubmissionsForTeacher(int $teacherId, int $courseId = 0, string $statusFilter = 'all'): array
    {
        $sql = 'SELECT sub.*, a.id AS assignment_id, a.title AS assignment_title, a.max_score, a.due_date,
                       c.id AS course_id, c.course_code, c.title AS course_title,
                       u.email AS student_email, up.first_name AS student_first_name, up.last_name AS student_last_name,
                       up.student_or_employee_id,
                       g.id AS grade_id, g.score, g.feedback, g.graded_at
                FROM assignment_submissions sub
                INNER JOIN assignments a ON a.id = sub.assignment_id
                INNER JOIN courses c ON c.id = a.course_id
                INNER JOIN users u ON u.id = sub.student_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                LEFT JOIN grades g ON g.submission_id = sub.id
                WHERE c.teacher_id = :teacher_id';

        $params = ['teacher_id' => $teacherId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        if ($statusFilter === 'pending') {
            $sql .= ' AND g.id IS NULL';
        } elseif ($statusFilter === 'graded') {
            $sql .= ' AND g.id IS NOT NULL';
        }

        $sql .= ' ORDER BY CASE WHEN g.id IS NULL THEN 0 ELSE 1 END ASC, sub.submitted_at DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Find a single submission for evaluation by its course teacher.
     */
    public function findSubmissionForTeacher(int $submissionId, int $teacherId): ?array
    {
        return $this->db->fetch(
            'SELECT sub.*, a.title AS assignment_title, a.instructions, a.max_score, a.due_date,
                    c.id AS course_id, c.course_code, c.title AS course_title, c.teacher_id,
                    u.email AS student_email, up.first_name AS student_first_name, up.last_name AS student_last_name,
                    up.student_or_employee_id,
                    g.score, g.feedback, g.graded_at
             FROM assignment_submissions sub
             INNER JOIN assignments a ON a.id = sub.assignment_id
             INNER JOIN courses c ON c.id = a.course_id
             INNER JOIN users u ON u.id = sub.student_id
             LEFT JOIN user_profiles up ON up.user_id = u.id
             LEFT JOIN grades g ON g.submission_id = sub.id
             WHERE sub.id = :submission_id AND c.teacher_id = :teacher_id
             LIMIT 1',
            ['submission_id' => $submissionId, 'teacher_id' => $teacherId]
        );
    }

    /**
     * Save or update a grade and feedback for a student submission atomically.
     */
    public function saveGrade(int $submissionId, int $teacherId, float $score, string $feedback): void
    {
        $this->beginTransaction();

        try {
            $this->db->execute(
                'INSERT INTO grades (submission_id, graded_by, score, feedback, graded_at)
                 VALUES (:submission_id, :graded_by, :score, :feedback, NOW())
                 ON DUPLICATE KEY UPDATE
                     graded_by = VALUES(graded_by),
                     score = VALUES(score),
                     feedback = VALUES(feedback),
                     graded_at = NOW()',
                [
                    'submission_id' => $submissionId,
                    'graded_by'     => $teacherId,
                    'score'         => $score,
                    'feedback'      => trim($feedback) !== '' ? trim($feedback) : null,
                ]
            );

            $this->db->execute(
                'UPDATE assignment_submissions SET status = \'graded\' WHERE id = :id',
                ['id' => $submissionId]
            );

            $this->commit();
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Get all graded records across a teacher's courses.
     */
    public function getGradesForTeacher(int $teacherId, int $courseId = 0): array
    {
        $sql = 'SELECT g.*, sub.id AS submission_id, sub.student_id, sub.submitted_at,
                       a.title AS assignment_title, a.max_score,
                       c.id AS course_id, c.course_code, c.title AS course_title,
                       up.first_name AS student_first_name, up.last_name AS student_last_name,
                       up.student_or_employee_id
                FROM grades g
                INNER JOIN assignment_submissions sub ON sub.id = g.submission_id
                INNER JOIN assignments a ON a.id = sub.assignment_id
                INNER JOIN courses c ON c.id = a.course_id
                LEFT JOIN user_profiles up ON up.user_id = sub.student_id
                WHERE c.teacher_id = :teacher_id';

        $params = ['teacher_id' => $teacherId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        $sql .= ' ORDER BY g.graded_at DESC';

        return $this->db->fetchAll($sql, $params);
    }
}