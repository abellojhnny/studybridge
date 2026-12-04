<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/admin/logs')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="logSearch" class="form-label">Search Audit Logs</label>
            <input type="text"
                   class="form-control"
                   id="logSearch"
                   name="q"
                   value="<?= e($search) ?>"
                   placeholder="Search by description, email, action, or IP address...">
        </div>

        <div class="col-md-4">
            <label for="logAction" class="form-label">Action Event</label>
            <select class="form-select" id="logAction" name="action">
                <option value="">All Actions</option>
                <?php foreach ($actions as $act): ?>
                    <option value="<?= e($act['action']) ?>" <?= $action === (string) $act['action'] ? 'selected' : '' ?>>
                        <?= e($act['action']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-funnel me-1"></i> Filter Logs
            </button>
        </div>
    </form>
</div>

<!-- Activity Logs Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">System Audit Trail</h2>
        <span class="badge bg-light text-navy"><?= (int) ($pagination['total_items'] ?? 0) ?> Events</span>
    </div>

    <?php if (!empty($logs)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User / Actor</th>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="small text-secondary"><?= e(format_datetime($log['created_at'])) ?></td>
                            <td class="small">
                                <?php if (!empty($log['user_email'])): ?>
                                    <div class="fw-semibold text-navy">
                                        <?= e(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''))) ?: 'User' ?>
                                    </div>
                                    <div class="text-secondary">
                                        <?= e($log['user_email']) ?> (<?= e($log['user_role'] ?? '') ?>)
                                    </div>
                                <?php else: ?>
                                    <span class="text-secondary">Guest / System</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-navy"><?= e($log['action']) ?></span>
                            </td>
                            <td class="small text-secondary">
                                <?php if (!empty($log['entity_type'])): ?>
                                    <?= e($log['entity_type']) ?>
                                    <?= !empty($log['entity_id']) ? '#' . (int) $log['entity_id'] : '' ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= e($log['description'] ?: '—') ?></td>
                            <td class="small text-secondary"><?= e($log['ip_address'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="p-3 border-top bg-white">
                <nav aria-label="Activity logs pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php
                        $buildLogUrl = static function (int $p) use ($action, $search): string {
                            $params = ['page' => $p];
                            if ($action !== '') {
                                $params['action'] = $action;
                            }
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            return url('/admin/logs?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildLogUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildLogUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildLogUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-shield-lock"></i>
            <p class="small mb-0">No activity log entries found.</p>
        </div>
    <?php endif; ?>
</div>