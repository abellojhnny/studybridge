<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Course Category Model
 */
class Category extends Model
{
    protected string $table = 'course_categories';

    /**
     * Get all categories with total and published course counts.
     */
    public function getAllWithCounts(): array
    {
        $sql = 'SELECT cat.*,
                       (SELECT COUNT(*) FROM courses c WHERE c.category_id = cat.id) AS total_courses,
                       (SELECT COUNT(*) FROM courses c WHERE c.category_id = cat.id AND c.status = \'published\') AS published_courses
                FROM course_categories cat
                ORDER BY cat.name ASC';

        return $this->db->fetchAll($sql);
    }

    /**
     * Check whether a category name already exists.
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM course_categories WHERE name = :name';
        $params = ['name' => trim($name)];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        return $this->db->fetch($sql . ' LIMIT 1', $params) !== null;
    }

    /**
     * Create a new category.
     */
    public function createCategory(array $data): int
    {
        $name = trim((string) $data['name']);
        $slug = $this->generateUniqueSlug($name);

        $this->db->execute(
            'INSERT INTO course_categories (name, slug, description, is_active)
             VALUES (:name, :slug, :description, :is_active)',
            [
                'name'        => $name,
                'slug'        => $slug,
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'is_active'   => !empty($data['is_active']) ? 1 : 0,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing category.
     */
    public function updateCategory(int $id, array $data): bool
    {
        $name = trim((string) $data['name']);
        $slug = $this->generateUniqueSlug($name, $id);

        $this->db->execute(
            'UPDATE course_categories
             SET name = :name,
                 slug = :slug,
                 description = :description,
                 is_active = :is_active
             WHERE id = :id',
            [
                'name'        => $name,
                'slug'        => $slug,
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'is_active'   => !empty($data['is_active']) ? 1 : 0,
                'id'          => $id,
            ]
        );

        return true;
    }

    /**
     * Check if any courses are assigned to this category before deletion.
     */
    public function hasCourses(int $categoryId): bool
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS total FROM courses WHERE category_id = :category_id',
            ['category_id' => $categoryId]
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Generate a unique URL slug for a category.
     */
    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base = slugify($name);
        $slug = $base;
        $counter = 1;

        while (true) {
            $sql = 'SELECT id FROM course_categories WHERE slug = :slug';
            $params = ['slug' => $slug];

            if ($excludeId !== null) {
                $sql .= ' AND id != :exclude_id';
                $params['exclude_id'] = $excludeId;
            }

            if ($this->db->fetch($sql . ' LIMIT 1', $params) === null) {
                return $slug;
            }

            $counter++;
            $slug = $base . '-' . $counter;
        }
    }
}