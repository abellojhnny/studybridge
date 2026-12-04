<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/admin/courses')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label for="adminCourseSearch" class="form-label">Search Courses</label>
            <input type="text" class="form-control" id="adminCourseSearch" name="q" value="<?= e($search) ?>" placeholder="Search by course title or course code...">
        </div>
        <div class="col-md-3">
            <label for="adminCourseStatus" class="form-label">Status</label>
            <select class="form-select" id="adminCourseStatus" name="status">
                <option value="">All Statuses</option>
                <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
            </select>
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-funnel me-1"></i> Filter Courses
            </button>
        </div>
    </form>
</div>

<!-- Courses Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">All Courses</h2>
        <span class="badge bg-light text-navy"><?= (int) ($pagination['total_items'] ?? 0) ?> Courses</span>
    </div>

    <?php if (!empty($courses)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Instructor</th>
                        <th>Stats</th>
                        <th>Moderation (Status &amp; Featured)</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr>
                            <td>
                                <span class="badge bg-navy text-white me-1"><?= e($course['course_code']) ?></span>
                                <span class="fw-semibold text-navy"><?= e($course['title']) ?></span>
                                <div class="small text-secondary mt-1"><?= e($course['category_name']) ?></div>
                            </td>
                            <td class="small text-secondary">
                                <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
                            </td>
                            <td class="small text-secondary">
                                <div><?= (int) ($course['students_count'] ?? 0) ?> Students</div>
                                <div><?= (int) ($course['lessons_count'] ?? 0) ?> Lessons</div>
                            </td>
                            <td>
                                <form action="<?= e(url('/admin/courses/' . (int) $course['id'] . '/status')) ?>" method="POST" class="d-flex flex-wrap align-items-center gap-2">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-select form-select-sm w-auto">
                                        <option value="published" <?= $course['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                                        <option value="draft" <?= $course['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                                        <option value="archived" <?= $course['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                                    </select>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="is_featured"
                                               value="1"
                                               id="feat<?= (int) $course['id'] ?>"
                                               <?= (int) ($course['is_featured'] ?? 0) === 1 ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="feat<?= (int) $course['id'] ?>">Featured</label>
                                    </div>
                                    <button type="submit" class="btn btn-outline-forest btn-sm">Update</button>
                                </form>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ($course['status'] === 'published'): ?>
                                        <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="btn btn-light btn-sm" title="View Public Course">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <form action="<?= e(url('/admin/courses/' . (int) $course['id'] . '/delete')) ?>"
                                          method="POST"
                                          data-confirm="Delete course <?= e($course['course_code']) ?> permanently?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Course">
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

        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="p-3 border-top bg-white">
                <nav aria-label="Courses pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php
                        $buildCUrl = static function (int $p) use ($status, $search): string {
                            $params = ['page' => $p];
                            if ($status !== '') {
                                $params['status'] = $status;
                            }
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            return url('/admin/courses?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildCUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildCUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildCUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-journal-richtext"></i>
            <p class="small mb-0">No courses found.</p>
        </div>
    <?php endif; ?>
</div>