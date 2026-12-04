<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Learning Material Model
 * Manages uploaded educational resources (PDF, DOCX, PPTX, XLSX, etc.).
 */
class Material extends Model
{
    protected string $table = 'learning_materials';

    /**
     * Get all learning materials uploaded for courses owned by a teacher.
     */
    public function getByTeacher(int $teacherId, int $courseId = 0): array
    {
        $sql = 'SELECT lm.*, c.title AS course_title, c.course_code,
                       l.title AS lesson_title
                FROM learning_materials lm
                INNER JOIN courses c ON c.id = lm.course_id
                LEFT JOIN lessons l ON l.id = lm.lesson_id
                WHERE c.teacher_id = :teacher_id';

        $params = ['teacher_id' => $teacherId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        $sql .= ' ORDER BY lm.created_at DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Find a learning material verifying ownership by the course's teacher.
     */
    public function findOwnedByTeacher(int $materialId, int $teacherId): ?array
    {
        return $this->db->fetch(
            'SELECT lm.*, c.title AS course_title, c.teacher_id
             FROM learning_materials lm
             INNER JOIN courses c ON c.id = lm.course_id
             WHERE lm.id = :material_id AND c.teacher_id = :teacher_id
             LIMIT 1',
            ['material_id' => $materialId, 'teacher_id' => $teacherId]
        );
    }

    /**
     * Record a newly uploaded learning material in the database.
     */
    public function createMaterial(array $data): int
    {
        $this->db->execute(
            'INSERT INTO learning_materials
             (course_id, lesson_id, uploaded_by, title, description, material_category,
              file_name, stored_name, file_path, file_type, mime_type, file_size, is_public_preview)
             VALUES (:course_id, :lesson_id, :uploaded_by, :title, :description, :material_category,
                     :file_name, :stored_name, :file_path, :file_type, :mime_type, :file_size, :is_public_preview)',
            [
                'course_id'         => (int) $data['course_id'],
                'lesson_id'         => !empty($data['lesson_id']) ? (int) $data['lesson_id'] : null,
                'uploaded_by'       => (int) $data['uploaded_by'],
                'title'             => trim((string) $data['title']),
                'description'       => trim((string) ($data['description'] ?? '')) ?: null,
                'material_category' => trim((string) ($data['material_category'] ?? '')) ?: null,
                'file_name'         => (string) $data['file_name'],
                'stored_name'       => (string) $data['stored_name'],
                'file_path'         => (string) $data['file_path'],
                'file_type'         => strtolower((string) $data['file_type']),
                'mime_type'         => (string) $data['mime_type'],
                'file_size'         => (int) $data['file_size'],
                'is_public_preview' => !empty($data['is_public_preview']) ? 1 : 0,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Count all learning materials (for Admin monitoring and pagination).
     */
    public function countAllFiltered(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM learning_materials lm
                INNER JOIN courses c ON c.id = lm.course_id
                WHERE 1=1';
        $params = [];

        if (trim($search) !== '') {
            $sql .= ' AND (lm.title LIKE :q1 OR lm.file_name LIKE :q2 OR c.title LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $row = $this->db->fetch($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Get paginated learning materials across the platform (for Admin monitoring).
     */
    public function getAllFiltered(string $search = '', int $limit = 15, int $offset = 0): array
    {
        $sql = 'SELECT lm.*, c.title AS course_title, c.course_code,
                       up.first_name AS uploader_first_name, up.last_name AS uploader_last_name
                FROM learning_materials lm
                INNER JOIN courses c ON c.id = lm.course_id
                INNER JOIN users u ON u.id = lm.uploaded_by
                LEFT JOIN user_profiles up ON up.user_id = u.id
                WHERE 1=1';

        $params = [];

        if (trim($search) !== '') {
            $sql .= ' AND (lm.title LIKE :q1 OR lm.file_name LIKE :q2 OR c.title LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $sql .= ' ORDER BY lm.created_at DESC LIMIT :limit OFFSET :offset';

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