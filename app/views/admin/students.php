<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/admin/students')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label for="stuSearch" class="form-label">Search Students</label>
            <input type="text" class="form-control" id="stuSearch" name="q" value="<?= e($search) ?>" placeholder="Search by name, email, or Student ID...">
        </div>
        <div class="col-md-3">
            <label for="stuStatus" class="form-label">Account Status</label>
            <select class="form-select" id="stuStatus" name="status">
                <option value="">All Statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-search me-1"></i> Filter Students
            </button>
        </div>
    </form>
</div>

<!-- Students Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Registered Students</h2>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-navy"><?= (int) ($pagination['total_items'] ?? 0) ?> Students</span>
            <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-forest btn-sm">Add User</a>
        </div>
    </div>

    <?php if (!empty($students)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>ID &amp; Program</th>
                        <th>Enrollments</th>
                        <th>Submissions</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $stu): ?>
                        <?php
                        $stuName = trim(($stu['first_name'] ?? '') . ' ' . ($stu['last_name'] ?? '')) ?: 'Student';
                        $statusBadge = match ($stu['status']) {
                            'active'    => 'bg-lime-soft',
                            'suspended' => 'bg-danger-subtle text-danger-emphasis',
                            default     => 'bg-secondary-subtle text-secondary',
                        };
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($stuName) ?></div>
                                <small class="text-secondary"><?= e($stu['email']) ?></small>
                            </td>
                            <td class="small">
                                <div class="text-navy fw-semibold"><?= e($stu['student_or_employee_id'] ?: '—') ?></div>
                                <div class="text-secondary"><?= e($stu['department'] ?: 'No program') ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-navy"><?= (int) ($stu['enrollments_count'] ?? 0) ?> Courses</span>
                            </td>
                            <td class="small text-secondary"><?= (int) ($stu['submissions_count'] ?? 0) ?> files</td>
                            <td>
                                <span class="sb-badge-soft <?= e($statusBadge) ?> text-capitalize"><?= e($stu['status']) ?></span>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('/admin/users/' . (int) $stu['id'] . '/edit')) ?>" class="btn btn-outline-forest btn-sm" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="<?= e(url('/admin/users/' . (int) $stu['id'] . '/status')) ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="<?= $stu['status'] === 'active' ? 'inactive' : 'active' ?>">
                                        <button type="submit"
                                                class="btn btn-sm <?= $stu['status'] === 'active' ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                title="<?= $stu['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                            <i class="bi <?= $stu['status'] === 'active' ? 'bi-pause-circle' : 'bi-check-circle' ?>"></i>
                                        </button>
                                    </form>
                                    <form action="<?= e(url('/admin/users/' . (int) $stu['id'] . '/delete')) ?>"
                                          method="POST"
                                          data-confirm="Delete student account <?= e($stu['email']) ?>?">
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

        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="p-3 border-top bg-white">
                <nav aria-label="Students pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php
                        $buildStuUrl = static function (int $p) use ($status, $search): string {
                            $params = ['page' => $p];
                            if ($status !== '') {
                                $params['status'] = $status;
                            }
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            return url('/admin/students?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildStuUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildStuUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildStuUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-mortarboard"></i>
            <p class="small mb-0">No student accounts found.</p>
        </div>
    <?php endif; ?>
</div>