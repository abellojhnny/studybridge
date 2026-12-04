<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Notification Model
 * Handles user notifications and unread badge counts.
 */
class Notification extends Model
{
    protected string $table = 'notifications';

    /**
     * Get notifications for a specific user ordered newest first.
     */
    public function getForUser(int $userId, int $limit = 40): array
    {
        $sql = 'SELECT * FROM notifications
                WHERE user_id = :user_id
                ORDER BY is_read ASC, created_at DESC
                LIMIT :limit';

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Count unread notifications for a user.
     */
    public function countUnread(int $userId): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS total FROM notifications WHERE user_id = :user_id AND is_read = 0',
            ['user_id' => $userId]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Mark a single notification as read (scoped to owning user).
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $affected = $this->db->execute(
            'UPDATE notifications
             SET is_read = 1, read_at = NOW()
             WHERE id = :id AND user_id = :user_id AND is_read = 0',
            ['id' => $notificationId, 'user_id' => $userId]
        );

        return $affected > 0;
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(int $userId): int
    {
        return $this->db->execute(
            'UPDATE notifications
             SET is_read = 1, read_at = NOW()
             WHERE user_id = :user_id AND is_read = 0',
            ['user_id' => $userId]
        );
    }

    /**
     * Create a notification for a single user.
     */
    public function createNotification(
        int $userId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $relatedUrl = null
    ): int {
        $allowedTypes = ['info', 'success', 'warning', 'assignment', 'grade', 'announcement'];
        $safeType = in_array($type, $allowedTypes, true) ? $type : 'info';

        $this->db->execute(
            'INSERT INTO notifications (user_id, title, message, type, related_url)
             VALUES (:user_id, :title, :message, :type, :related_url)',
            [
                'user_id'     => $userId,
                'title'       => mb_substr(trim($title), 0, 160),
                'message'     => trim($message),
                'type'        => $safeType,
                'related_url' => $relatedUrl,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Send a notification to all actively enrolled students in a course.
     */
    public function notifyCourseStudents(
        int $courseId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $relatedUrl = null
    ): int {
        $students = $this->db->fetchAll(
            'SELECT student_id FROM course_enrollments WHERE course_id = :course_id AND status != \'dropped\'',
            ['course_id' => $courseId]
        );

        $count = 0;
        foreach ($students as $row) {
            $this->createNotification((int) $row['student_id'], $title, $message, $type, $relatedUrl);
            $count++;
        }

        return $count;
    }
}