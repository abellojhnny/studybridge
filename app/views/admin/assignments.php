<!-- Search Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/admin/assignments')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-9">
            <label for="adminAssignSearch" class="form-label">Search Assignments</label>
            <input type="text"
                   class="form-control"
                   id="adminAssignSearch"
                   name="q"
                   value="<?= e($search) ?>"
                   placeholder="Search by assignment title, course title, or course code...">
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </form>
</div>

<!-- Assignments Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">All Course Assignments</h2>
        <span class="badge bg-light text-navy"><?= (int) ($pagination['total_items'] ?? 0) ?> Assignments</span>
    </div>

    <?php if (!empty($assignments)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Course</th>
                        <th>Created By</th>
                        <th>Due Date</th>
                        <th>Submissions</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $task): ?>
                        <?php
                        $statusBadge = match ($task['status']) {
                            'published' => 'bg-lime-soft',
                            'closed'    => 'bg-secondary-subtle text-secondary',
                            default     => 'bg-warning-subtle text-warning-emphasis',
                        };
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($task['title']) ?></div>
                                <small class="text-secondary">Max Score: <?= e((string) $task['max_score']) ?> pts</small>
                            </td>
                            <td class="small">
                                <span class="badge bg-navy text-white"><?= e($task['course_code']) ?></span>
                                <div class="text-secondary mt-1"><?= e($task['course_title']) ?></div>
                            </td>
                            <td class="small text-secondary">
                                <?= e(trim(($task['creator_first_name'] ?? '') . ' ' . ($task['creator_last_name'] ?? ''))) ?>
                            </td>
                            <td class="small text-secondary"><?= e(format_datetime($task['due_date'])) ?></td>
                            <td class="small fw-semibold text-navy"><?= (int) ($task['submissions_count'] ?? 0) ?></td>
                            <td>
                                <span class="sb-badge-soft <?= e($statusBadge) ?> text-capitalize">
                                    <?= e($task['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <form action="<?= e(url('/admin/assignments/' . (int) $task['id'] . '/delete')) ?>"
                                      method="POST"
                                      data-confirm="Delete assignment '<?= e($task['title']) ?>' and all its submissions?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Assignment">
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
                <nav aria-label="Assignments pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php
                        $buildAUrl = static function (int $p) use ($search): string {
                            $params = ['page' => $p];
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            return url('/admin/assignments?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildAUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildAUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildAUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-clipboard-data"></i>
            <p class="small mb-0">No assignments found.</p>
        </div>
    <?php endif; ?>
</div>