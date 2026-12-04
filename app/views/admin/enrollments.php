<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/admin/enrollments')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label for="enrollSearch" class="form-label">Search Enrollments</label>
            <input type="text"
                   class="form-control"
                   id="enrollSearch"
                   name="q"
                   value="<?= e($search) ?>"
                   placeholder="Search by student name, email, or course...">
        </div>
        <div class="col-md-3">
            <label for="enrollStatus" class="form-label">Status</label>
            <select class="form-select" id="enrollStatus" name="status">
                <option value="">All Statuses</option>
                <option value="enrolled" <?= $status === 'enrolled' ? 'selected' : '' ?>>Enrolled</option>
                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="dropped" <?= $status === 'dropped' ? 'selected' : '' ?>>Dropped</option>
            </select>
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
        </div>
    </form>
</div>

<!-- Enrollments Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Course Enrollments</h2>
        <span class="badge bg-light text-navy"><?= (int) ($pagination['total_items'] ?? 0) ?> Records</span>
    </div>

    <?php if (!empty($enrollments)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Progress</th>
                        <th>Enrolled Date</th>
                        <th>Status Management</th>
                        <th class="text-end">Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $enr): ?>
                        <?php
                        $stuName = trim(($enr['first_name'] ?? '') . ' ' . ($enr['last_name'] ?? '')) ?: 'Student';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($stuName) ?></div>
                                <small class="text-secondary">
                                    <?= e($enr['student_email']) ?>
                                    <?php if (!empty($enr['student_or_employee_id'])): ?>
                                        &middot; <?= e($enr['student_or_employee_id']) ?>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td class="small">
                                <span class="badge bg-navy text-white"><?= e($enr['course_code']) ?></span>
                                <div class="text-secondary mt-1"><?= e($enr['course_title']) ?></div>
                            </td>
                            <td>
                                <div class="small fw-semibold text-navy mb-1"><?= e((string) $enr['progress_percent']) ?>%</div>
                                <progress class="w-100" value="<?= (float) $enr['progress_percent'] ?>" max="100"></progress>
                            </td>
                            <td class="small text-secondary"><?= e(format_date($enr['enrolled_at'])) ?></td>
                            <td>
                                <form action="<?= e(url('/admin/enrollments/' . (int) $enr['id'] . '/status')) ?>" method="POST" class="d-inline-flex gap-2 align-items-center">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-select form-select-sm w-auto">
                                        <option value="enrolled" <?= $enr['status'] === 'enrolled' ? 'selected' : '' ?>>Enrolled</option>
                                        <option value="completed" <?= $enr['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                        <option value="dropped" <?= $enr['status'] === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline-forest btn-sm">Save</button>
                                </form>
                            </td>
                            <td class="text-end">
                                <form action="<?= e(url('/admin/enrollments/' . (int) $enr['id'] . '/delete')) ?>"
                                      method="POST"
                                      data-confirm="Remove this enrollment record permanently?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Enrollment">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="p-3 border-top bg-white">
                <nav aria-label="Enrollments pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php
                        $buildEUrl = static function (int $p) use ($status, $search): string {
                            $params = ['page' => $p];
                            if ($status !== '') {
                                $params['status'] = $status;
                            }
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            return url('/admin/enrollments?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildEUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildEUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildEUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-card-list"></i>
            <p class="small mb-0">No enrollment records found.</p>
        </div>
    <?php endif; ?>
</div>