<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Announcement Model
 * Handles public, role-targeted, and course-specific announcements.
 */
class Announcement extends Model
{
    protected string $table = 'announcements';

    /**
     * Count published public announcements.
     */
    public function countPublic(): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS total
             FROM announcements
             WHERE audience = \'public\' AND published_at <= NOW()'
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Fetch paginated public announcements (pinned first, newest first).
     */
    public function getPublicAnnouncements(int $limit = 10, int $offset = 0): array
    {
        $sql = 'SELECT a.*, up.first_name AS author_first_name, up.last_name AS author_last_name,
                       u.role AS author_role, c.title AS course_title, c.slug AS course_slug
                FROM announcements a
                INNER JOIN users u ON u.id = a.author_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                LEFT JOIN courses c ON c.id = a.course_id
                WHERE a.audience = \'public\' AND a.published_at <= NOW()
                ORDER BY a.is_pinned DESC, a.published_at DESC
                LIMIT :limit OFFSET :offset';

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch latest announcements for a logged-in student (public, all_users, students, and enrolled courses).
     */
    public function getForStudent(int $studentId, int $limit = 8): array
    {
        $sql = 'SELECT a.*, up.first_name AS author_first_name, up.last_name AS author_last_name,
                       c.title AS course_title, c.course_code
                FROM announcements a
                INNER JOIN users u ON u.id = a.author_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                LEFT JOIN courses c ON c.id = a.course_id
                WHERE a.published_at <= NOW()
                  AND (
                      a.audience IN (\'public\', \'all_users\', \'students\')
                      OR (
                          a.audience = \'course\'
                          AND a.course_id IN (
                              SELECT ce.course_id
                              FROM course_enrollments ce
                              WHERE ce.student_id = :student_id AND ce.status != \'dropped\'
                          )
                      )
                  )
                ORDER BY a.is_pinned DESC, a.published_at DESC
                LIMIT :limit';

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch announcements created by a specific teacher.
     */
    public function getByAuthor(int $authorId): array
    {
        $sql = 'SELECT a.*, c.title AS course_title, c.course_code
                FROM announcements a
                LEFT JOIN courses c ON c.id = a.course_id
                WHERE a.author_id = :author_id
                ORDER BY a.is_pinned DESC, a.published_at DESC';

        return $this->db->fetchAll($sql, ['author_id' => $authorId]);
    }

    /**
     * Fetch all announcements for admin management.
     */
    public function getAllWithDetails(int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT a.*, up.first_name AS author_first_name, up.last_name AS author_last_name,
                       u.role AS author_role, c.title AS course_title, c.course_code
                FROM announcements a
                INNER JOIN users u ON u.id = a.author_id
                LEFT JOIN user_profiles up ON up.user_id = u.id
                LEFT JOIN courses c ON c.id = a.course_id
                ORDER BY a.is_pinned DESC, a.published_at DESC
                LIMIT :limit OFFSET :offset';

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Create a new announcement.
     */
    public function createAnnouncement(array $data): int
    {
        $this->db->execute(
            'INSERT INTO announcements (author_id, course_id, title, content, audience, is_pinned, published_at)
             VALUES (:author_id, :course_id, :title, :content, :audience, :is_pinned, :published_at)',
            [
                'author_id'    => (int) $data['author_id'],
                'course_id'    => !empty($data['course_id']) ? (int) $data['course_id'] : null,
                'title'        => trim((string) $data['title']),
                'content'      => trim((string) $data['content']),
                'audience'     => $data['audience'] ?? 'public',
                'is_pinned'    => !empty($data['is_pinned']) ? 1 : 0,
                'published_at' => $data['published_at'] ?? date('Y-m-d H:i:s'),
            ]
        );

        return (int) $this->db->lastInsertId();
    }
}