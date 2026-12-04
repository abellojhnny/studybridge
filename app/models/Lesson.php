<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Lesson Model
 * Handles course lessons, module organization, ordering, and public preview settings.
 */
class Lesson extends Model
{
    protected string $table = 'lessons';

    /**
     * Get all lessons belonging to courses owned by a specific teacher.
     */
    public function getByTeacher(int $teacherId, int $courseId = 0): array
    {
        $sql = 'SELECT l.*, c.title AS course_title, c.course_code, c.slug AS course_slug
                FROM lessons l
                INNER JOIN courses c ON c.id = l.course_id
                WHERE c.teacher_id = :teacher_id';

        $params = ['teacher_id' => $teacherId];

        if ($courseId > 0) {
            $sql .= ' AND c.id = :course_id';
            $params['course_id'] = $courseId;
        }

        $sql .= ' ORDER BY c.course_code ASC, l.sort_order ASC, l.id ASC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get all lessons for a given course (including unpublished drafts for teachers/admins).
     */
    public function getByCourse(int $courseId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM lessons WHERE course_id = :course_id ORDER BY sort_order ASC, id ASC',
            ['course_id' => $courseId]
        );
    }

    /**
     * Find a single lesson verifying it belongs to a course owned by the teacher.
     */
    public function findOwnedByTeacher(int $lessonId, int $teacherId): ?array
    {
        return $this->db->fetch(
            'SELECT l.*, c.title AS course_title, c.course_code, c.teacher_id
             FROM lessons l
             INNER JOIN courses c ON c.id = l.course_id
             WHERE l.id = :lesson_id AND c.teacher_id = :teacher_id
             LIMIT 1',
            ['lesson_id' => $lessonId, 'teacher_id' => $teacherId]
        );
    }

    /**
     * Create a new lesson inside a course.
     */
    public function createLesson(array $data): int
    {
        $courseId = (int) $data['course_id'];
        $title = trim((string) $data['title']);
        $slug = $this->generateUniqueSlug($courseId, $title);

        $this->db->execute(
            'INSERT INTO lessons
             (course_id, title, slug, module_category, content, sort_order, is_preview, is_published)
             VALUES (:course_id, :title, :slug, :module_category, :content, :sort_order, :is_preview, :is_published)',
            [
                'course_id'       => $courseId,
                'title'           => $title,
                'slug'            => $slug,
                'module_category' => trim((string) ($data['module_category'] ?? '')) ?: null,
                'content'         => trim((string) ($data['content'] ?? '')) ?: null,
                'sort_order'      => max(1, (int) ($data['sort_order'] ?? 1)),
                'is_preview'      => !empty($data['is_preview']) ? 1 : 0,
                'is_published'    => !empty($data['is_published']) ? 1 : 0,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing lesson.
     */
    public function updateLesson(int $lessonId, array $data): bool
    {
        $courseId = (int) $data['course_id'];
        $title = trim((string) $data['title']);
        $slug = $this->generateUniqueSlug($courseId, $title, $lessonId);

        $this->db->execute(
            'UPDATE lessons
             SET course_id = :course_id,
                 title = :title,
                 slug = :slug,
                 module_category = :module_category,
                 content = :content,
                 sort_order = :sort_order,
                 is_preview = :is_preview,
                 is_published = :is_published
             WHERE id = :id',
            [
                'course_id'       => $courseId,
                'title'           => $title,
                'slug'            => $slug,
                'module_category' => trim((string) ($data['module_category'] ?? '')) ?: null,
                'content'         => trim((string) ($data['content'] ?? '')) ?: null,
                'sort_order'      => max(1, (int) ($data['sort_order'] ?? 1)),
                'is_preview'      => !empty($data['is_preview']) ? 1 : 0,
                'is_published'    => !empty($data['is_published']) ? 1 : 0,
                'id'              => $lessonId,
            ]
        );

        return true;
    }

    /**
     * Generate a unique lesson slug within a course.
     */
    public function generateUniqueSlug(int $courseId, string $title, ?int $excludeLessonId = null): string
    {
        $baseSlug = slugify($title);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $sql = 'SELECT id FROM lessons WHERE course_id = :course_id AND slug = :slug';
            $params = ['course_id' => $courseId, 'slug' => $slug];

            if ($excludeLessonId !== null) {
                $sql .= ' AND id != :exclude_id';
                $params['exclude_id'] = $excludeLessonId;
            }

            if ($this->db->fetch($sql . ' LIMIT 1', $params) === null) {
                return $slug;
            }

            $counter++;
            $slug = $baseSlug . '-' . $counter;
        }
    }
}