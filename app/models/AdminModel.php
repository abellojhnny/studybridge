<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Administrator Platform Model
 * Handles system analytics, user governance, enrollments, assignments,
 * activity logs, system settings, and reports.
 */
class AdminModel extends Model
{
    protected string $table = 'users';

    /**
     * Gather overall platform metrics for the Admin Dashboard.
     */
    public function getDashboardAnalytics(): array
    {
        $usersRow = $this->db->fetch(
            'SELECT COUNT(*) AS total_users,
                    SUM(CASE WHEN role = \'student\' THEN 1 ELSE 0 END) AS students,
                    SUM(CASE WHEN role = \'teacher\' THEN 1 ELSE 0 END) AS teachers,
                    SUM(CASE WHEN role = \'admin\' THEN 1 ELSE 0 END) AS admins,
                    SUM(CASE WHEN status = \'active\' THEN 1 ELSE 0 END) AS active_users
             FROM users'
        );

        $coursesRow = $this->db->fetch(
            'SELECT COUNT(*) AS total_courses,
                    SUM(CASE WHEN status = \'published\' THEN 1 ELSE 0 END) AS published_courses
             FROM courses'
        );

        $enrollmentsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total_enrollments,
                    SUM(CASE WHEN status = \'completed\' THEN 1 ELSE 0 END) AS completed_enrollments
             FROM course_enrollments
             WHERE status != \'dropped\''
        );

        $materialsRow = $this->db->fetch(
            'SELECT COUNT(*) AS total_materials,
                    COALESCE(SUM(download_count), 0) AS total_downloads,
                    COALESCE(SUM(file_size), 0) AS total_storage_bytes
             FROM learning_materials'
        );

        $assignmentsRow = $this->db->fetch(
            'SELECT (SELECT COUNT(*) FROM assignments) AS total_assignments,
                    (SELECT COUNT(*) FROM assignment_submissions) AS total_submissions,
                    (SELECT COUNT(*) FROM grades) AS total_graded'
        );

        return [
            'total_users'           => (int) ($usersRow['total_users'] ?? 0),
            'students'              => (int) ($usersRow['students'] ?? 0),
            'teachers'              => (int) ($usersRow['teachers'] ?? 0),
            'admins'                => (int) ($usersRow['admins'] ?? 0),
            'active_users'          => (int) ($usersRow['active_users'] ?? 0),
            'total_courses'         => (int) ($coursesRow['total_courses'] ?? 0),
            'published_courses'     => (int) ($coursesRow['published_courses'] ?? 0),
            'total_enrollments'     => (int) ($enrollmentsRow['total_enrollments'] ?? 0),
            'completed_enrollments' => (int) ($enrollmentsRow['completed_enrollments'] ?? 0),
            'total_materials'       => (int) ($materialsRow['total_materials'] ?? 0),
            'total_downloads'       => (int) ($materialsRow['total_downloads'] ?? 0),
            'total_storage_bytes'   => (int) ($materialsRow['total_storage_bytes'] ?? 0),
            'total_assignments'     => (int) ($assignmentsRow['total_assignments'] ?? 0),
            'total_submissions'     => (int) ($assignmentsRow['total_submissions'] ?? 0),
            'total_graded'          => (int) ($assignmentsRow['total_graded'] ?? 0),
        ];
    }

    /**
     * Count users matching optional role, status, and search filters.
     */
    public function countUsers(string $role = '', string $status = '', string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM users u
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';
        $params = [];

        if ($role !== '') {
            $sql .= ' AND u.role = :role';
            $params['role'] = $role;
        }

        if ($status !== '') {
            $sql .= ' AND u.status = :status';
            $params['status'] = $status;
        }

        if (trim($search) !== '') {
            $sql .= ' AND (u.email LIKE :q1 OR up.first_name LIKE :q2 OR up.last_name LIKE :q3 OR up.student_or_employee_id LIKE :q4)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
        }

        $row = $this->db->fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Fetch paginated users with profile details and academic activity counts.
     */
    public function getUsers(
        string $role = '',
        string $status = '',
        string $search = '',
        int $limit = 15,
        int $offset = 0
    ): array {
        $sql = 'SELECT u.id, u.email, u.role, u.status, u.last_login_at, u.created_at,
                       up.first_name, up.last_name, up.student_or_employee_id, up.department, up.phone,
                       (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.student_id = u.id AND ce.status != \'dropped\') AS enrollments_count,
                       (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.student_id = u.id) AS submissions_count,
                       (SELECT COUNT(*) FROM courses c WHERE c.teacher_id = u.id) AS courses_count
                FROM users u
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';

        $params = [];

        if ($role !== '') {
            $sql .= ' AND u.role = :role';
            $params['role'] = $role;
        }

        if ($status !== '') {
            $sql .= ' AND u.status = :status';
            $params['status'] = $status;
        }

        if (trim($search) !== '') {
            $sql .= ' AND (u.email LIKE :q1 OR up.first_name LIKE :q2 OR up.last_name LIKE :q3 OR up.student_or_employee_id LIKE :q4)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
        }

        $sql .= ' ORDER BY u.created_at DESC LIMIT :limit OFFSET :offset';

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
     * Update a user's status (active, inactive, suspended).
     */
    public function updateUserStatus(int $userId, string $status): bool
    {
        if (!in_array($status, ['active', 'inactive', 'suspended'], true)) {
            return false;
        }

        $this->db->execute(
            'UPDATE users SET status = :status WHERE id = :id',
            ['status' => $status, 'id' => $userId]
        );

        return true;
    }

    /**
     * Update a user's role, email, status, and profile details atomically.
     */
    public function updateUserAccount(int $userId, array $data): void
    {
        $this->beginTransaction();

        try {
            $this->db->execute(
                'UPDATE users SET email = :email, role = :role, status = :status WHERE id = :id',
                [
                    'email'  => strtolower(trim((string) $data['email'])),
                    'role'   => (string) $data['role'],
                    'status' => (string) $data['status'],
                    'id'     => $userId,
                ]
            );

            $idNum = trim((string) ($data['student_or_employee_id'] ?? ''));

            $this->db->execute(
                'UPDATE user_profiles
                 SET first_name = :first_name,
                     last_name = :last_name,
                     student_or_employee_id = :id_number,
                     department = :department,
                     phone = :phone
                 WHERE user_id = :user_id',
                [
                    'first_name' => trim((string) $data['first_name']),
                    'last_name'  => trim((string) $data['last_name']),
                    'id_number'  => $idNum !== '' ? $idNum : null,
                    'department' => trim((string) ($data['department'] ?? '')) ?: null,
                    'phone'      => trim((string) ($data['phone'] ?? '')) ?: null,
                    'user_id'    => $userId,
                ]
            );

            $this->commit();
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Get all active teachers (for course assignment dropdowns).
     */
    public function getAllTeachersList(): array
    {
        return $this->db->fetchAll(
            'SELECT u.id, u.email, up.first_name, up.last_name, up.department
             FROM users u
             LEFT JOIN user_profiles up ON up.user_id = u.id
             WHERE u.role = \'teacher\' AND u.status = \'active\'
             ORDER BY up.last_name ASC, up.first_name ASC'
        );
    }

    /**
     * Count all assignments across the platform.
     */
    public function countAllAssignments(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM assignments a
                INNER JOIN courses c ON c.id = a.course_id
                WHERE 1=1';
        $params = [];

        if (trim($search) !== '') {
            $sql .= ' AND (a.title LIKE :q1 OR c.title LIKE :q2 OR c.course_code LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $row = $this->db->fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Get paginated assignments across all courses.
     */
    public function getAllAssignments(string $search = '', int $limit = 15, int $offset = 0): array
    {
        $sql = 'SELECT a.*, c.title AS course_title, c.course_code,
                       up.first_name AS creator_first_name, up.last_name AS creator_last_name,
                       (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id = a.id) AS submissions_count
                FROM assignments a
                INNER JOIN courses c ON c.id = a.course_id
                INNER JOIN users u ON u.id = a.created_by
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';

        $params = [];

        if (trim($search) !== '') {
            $sql .= ' AND (a.title LIKE :q1 OR c.title LIKE :q2 OR c.course_code LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $sql .= ' ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset';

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
     * Count enrollments for Admin monitoring.
     */
    public function countAllEnrollments(string $status = '', string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM course_enrollments ce
                INNER JOIN courses c ON c.id = ce.course_id
                INNER JOIN users u ON u.id = ce.student_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';
        $params = [];

        if ($status !== '') {
            $sql .= ' AND ce.status = :status';
            $params['status'] = $status;
        }

        if (trim($search) !== '') {
            $sql .= ' AND (c.title LIKE :q1 OR c.course_code LIKE :q2 OR u.email LIKE :q3 OR up.first_name LIKE :q4 OR up.last_name LIKE :q5)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
            $params['q5'] = $term;
        }

        $row = $this->db->fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Fetch paginated enrollments for Admin management.
     */
    public function getAllEnrollments(
        string $status = '',
        string $search = '',
        int $limit = 15,
        int $offset = 0
    ): array {
        $sql = 'SELECT ce.*, c.title AS course_title, c.course_code,
                       u.email AS student_email, up.first_name, up.last_name, up.student_or_employee_id
                FROM course_enrollments ce
                INNER JOIN courses c ON c.id = ce.course_id
                INNER JOIN users u ON u.id = ce.student_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';

        $params = [];

        if ($status !== '') {
            $sql .= ' AND ce.status = :status';
            $params['status'] = $status;
        }

        if (trim($search) !== '') {
            $sql .= ' AND (c.title LIKE :q1 OR c.course_code LIKE :q2 OR u.email LIKE :q3 OR up.first_name LIKE :q4 OR up.last_name LIKE :q5)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
            $params['q5'] = $term;
        }

        $sql .= ' ORDER BY ce.enrolled_at DESC LIMIT :limit OFFSET :offset';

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
     * Update enrollment status (enrolled, completed, dropped).
     */
    public function updateEnrollmentStatus(int $enrollmentId, string $status): bool
    {
        if (!in_array($status, ['enrolled', 'completed', 'dropped'], true)) {
            return false;
        }

        $this->db->execute(
            'UPDATE course_enrollments
             SET status = :status,
                 completed_at = CASE WHEN :status_check = \'completed\' THEN NOW() ELSE NULL END
             WHERE id = :id',
            ['status' => $status, 'status_check' => $status, 'id' => $enrollmentId]
        );

        return true;
    }

    /**
     * Count audit activity logs matching optional filters.
     */
    public function countActivityLogs(string $action = '', string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM activity_logs al
                LEFT JOIN users u ON u.id = al.user_id
                WHERE 1=1';
        $params = [];

        if (trim($action) !== '') {
            $sql .= ' AND al.action = :action';
            $params['action'] = trim($action);
        }

        if (trim($search) !== '') {
            $sql .= ' AND (al.description LIKE :q1 OR al.action LIKE :q2 OR u.email LIKE :q3 OR al.ip_address LIKE :q4)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
        }

        $row = $this->db->fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Get paginated audit activity logs.
     */
    public function getActivityLogs(
        string $action = '',
        string $search = '',
        int $limit = 20,
        int $offset = 0
    ): array {
        $sql = 'SELECT al.*, u.email AS user_email, u.role AS user_role,
                       up.first_name, up.last_name
                FROM activity_logs al
                LEFT JOIN users u ON u.id = al.user_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';

        $params = [];

        if (trim($action) !== '') {
            $sql .= ' AND al.action = :action';
            $params['action'] = trim($action);
        }

        if (trim($search) !== '') {
            $sql .= ' AND (al.description LIKE :q1 OR al.action LIKE :q2 OR u.email LIKE :q3 OR al.ip_address LIKE :q4)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
        }

        $sql .= ' ORDER BY al.created_at DESC, al.id DESC LIMIT :limit OFFSET :offset';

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
     * Get all distinct action names for the Activity Logs filter dropdown.
     */
    public function getDistinctLogActions(): array
    {
        return $this->db->fetchAll('SELECT DISTINCT action FROM activity_logs ORDER BY action ASC');
    }

    /**
     * Get all system settings ordered by group.
     */
    public function getAllSettings(): array
    {
        return $this->db->fetchAll('SELECT * FROM system_settings ORDER BY setting_group ASC, id ASC');
    }

    /**
     * Update system settings by key.
     */
    public function updateSettings(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->db->execute(
                'UPDATE system_settings SET setting_value = :val WHERE setting_key = :key',
                ['val' => (string) $value, 'key' => (string) $key]
            );
        }
    }

    /**
     * Compile analytical breakdowns for Reports & Analytics page.
     */
    public function getReportsAnalytics(): array
    {
        $categoryStats = $this->db->fetchAll(
            'SELECT cat.name, cat.is_active,
                    COUNT(DISTINCT c.id) AS courses_count,
                    COUNT(DISTINCT CASE WHEN ce.status != \'dropped\' THEN ce.id END) AS enrollments_count
             FROM course_categories cat
             LEFT JOIN courses c ON c.category_id = cat.id
             LEFT JOIN course_enrollments ce ON ce.course_id = c.id
             GROUP BY cat.id, cat.name, cat.is_active
             ORDER BY enrollments_count DESC, courses_count DESC'
        );

        $topCourses = $this->db->fetchAll(
            'SELECT c.course_code, c.title, c.status,
                    up.first_name AS teacher_first_name, up.last_name AS teacher_last_name,
                    COUNT(DISTINCT CASE WHEN ce.status != \'dropped\' THEN ce.id END) AS enrolled_count,
                    COALESCE(AVG(CASE WHEN ce.status != \'dropped\' THEN ce.progress_percent END), 0) AS avg_progress,
                    (SELECT COUNT(*) FROM learning_materials lm WHERE lm.course_id = c.id) AS materials_count
             FROM courses c
             LEFT JOIN user_profiles up ON up.user_id = c.teacher_id
             LEFT JOIN course_enrollments ce ON ce.course_id = c.id
             GROUP BY c.id, c.course_code, c.title, c.status, up.first_name, up.last_name
             ORDER BY enrolled_count DESC, c.created_at DESC
             LIMIT 10'
        );

        $fileTypes = $this->db->fetchAll(
            'SELECT UPPER(file_type) AS file_type,
                    COUNT(*) AS files_count,
                    COALESCE(SUM(file_size), 0) AS total_bytes,
                    COALESCE(SUM(download_count), 0) AS total_downloads
             FROM learning_materials
             GROUP BY file_type
             ORDER BY files_count DESC'
        );

        return [
            'category_stats' => $categoryStats,
            'top_courses'    => $topCourses,
            'file_types'     => $fileTypes,
        ];
    }
}