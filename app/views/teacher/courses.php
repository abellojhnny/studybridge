<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">My Courses</h2>
        <p class="text-secondary small mb-0">Create, edit, publish, and organize your academic courses.</p>
    </div>
    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">
        <i class="bi bi-plus-circle me-1"></i> Create New Course
    </a>
</div>

<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h3 class="h6 fw-bold mb-0">Course List</h3>
        <span class="badge bg-light text-navy"><?= count($courses) ?> Courses</span>
    </div>

    <?php if (!empty($courses)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Content</th>
                        <th>Students</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                        <?php
                        $statusBadge = match ($course['status']) {
                            'published' => 'bg-lime-soft',
                            'archived'  => 'bg-secondary-subtle text-secondary',
                            default     => 'bg-warning-subtle text-warning-emphasis',
                        };
                        ?>
                        <tr>
                            <td>
                                <span class="badge bg-navy text-white me-1"><?= e($course['course_code']) ?></span>
                                <span class="fw-semibold text-navy"><?= e($course['title']) ?></span>
                                <?php if ((int) ($course['is_featured'] ?? 0) === 1): ?>
                                    <span class="badge bg-forest-soft ms-1">Featured</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= e($course['category_name']) ?></td>
                            <td>
                                <span class="sb-badge-soft <?= e($statusBadge) ?> text-capitalize">
                                    <?= e($course['status']) ?>
                                </span>
                            </td>
                            <td class="small text-secondary">
                                <a href="<?= e(url('/teacher/lessons?course_id=' . (int) $course['id'])) ?>" class="me-2">
                                    <?= (int) $course['lessons_count'] ?> Lessons
                                </a>
                                <a href="<?= e(url('/teacher/materials?course_id=' . (int) $course['id'])) ?>">
                                    <?= (int) $course['materials_count'] ?> Files
                                </a>
                            </td>
                            <td class="small fw-semibold text-navy">
                                <?= (int) $course['students_count'] ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($course['status'] === 'published'): ?>
                                        <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="btn btn-light btn-sm" title="Public Page">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(url('/teacher/courses/' . (int) $course['id'] . '/edit')) ?>" class="btn btn-outline-forest btn-sm" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="<?= e(url('/teacher/courses/' . (int) $course['id'] . '/delete')) ?>"
                                          method="POST"
                                          data-confirm="Delete course <?= e($course['course_code']) ?>? All lessons, materials, and assignments inside it will also be removed.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-journals"></i>
            <h3 class="h6 text-navy">No Courses Created Yet</h3>
            <p class="small mb-3">Start by creating your first course, then add lessons and upload learning materials.</p>
            <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">Create Course</a>
        </div>
    <?php endif; ?>
</div>