<!-- Admin Header Banner -->
<div class="sb-card bg-navy text-white p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="sb-badge-soft bg-lime-soft mb-2">System Administration</span>
            <h2 class="h4 text-white mb-1">Platform Governance &amp; Analytics</h2>
            <p class="text-light opacity-75 small mb-0">
                Monitor users, courses, enrollments, uploaded resources, and system-wide audit logs.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="<?= e(url('/admin/users')) ?>" class="btn btn-lime btn-sm">
                <i class="bi bi-people me-1"></i> Manage Users
            </a>
            <a href="<?= e(url('/admin/reports')) ?>" class="btn btn-outline-light btn-sm">
                <i class="bi bi-graph-up me-1"></i> Reports
            </a>
            <a href="<?= e(url('/admin/settings')) ?>" class="btn btn-outline-light btn-sm">
                <i class="bi bi-sliders me-1"></i> Settings
            </a>
        </div>
    </div>
</div>

<!-- Primary Platform Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Total Users</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($analytics['total_users'] ?? 0) ?></div>
                <small class="text-forest">
                    <?= (int) ($analytics['students'] ?? 0) ?> Students &middot; <?= (int) ($analytics['teachers'] ?? 0) ?> Teachers
                </small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-people-fill"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Total Courses</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($analytics['total_courses'] ?? 0) ?></div>
                <small class="text-secondary"><?= (int) ($analytics['published_courses'] ?? 0) ?> published</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-journal-richtext"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Active Enrollments</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($analytics['total_enrollments'] ?? 0) ?></div>
                <small class="text-forest"><?= (int) ($analytics['completed_enrollments'] ?? 0) ?> completed</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-card-checklist"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Uploaded Files</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($analytics['total_materials'] ?? 0) ?></div>
                <small class="text-secondary">
                    <?= e(format_bytes((int) ($analytics['total_storage_bytes'] ?? 0))) ?> &middot; <?= (int) ($analytics['total_downloads'] ?? 0) ?> downloads
                </small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-hdd-stack-fill"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Top Courses Table -->
    <div class="col-lg-7">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h3 class="h6 fw-bold mb-0">Top Courses by Enrollment</h3>
                <a href="<?= e(url('/admin/courses')) ?>" class="small fw-semibold">All Courses</a>
            </div>

            <?php if (!empty($topCourses)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Instructor</th>
                                <th>Enrolled</th>
                                <th>Avg. Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topCourses as $course): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-navy text-white me-1"><?= e($course['course_code']) ?></span>
                                        <span class="fw-semibold text-navy small"><?= e($course['title']) ?></span>
                                    </td>
                                    <td class="small text-secondary">
                                        <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
                                    </td>
                                    <td class="fw-bold text-navy"><?= (int) ($course['enrolled_count'] ?? 0) ?></td>
                                    <td>
                                        <span class="sb-badge-soft bg-forest-soft">
                                            <?= e((string) round((float) ($course['avg_progress'] ?? 0), 1)) ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state">
                    <i class="bi bi-journal-bookmark"></i>
                    <p class="small mb-0">No course activity recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent System Activity Logs -->
    <div class="col-lg-5">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">Recent Activity Logs</h3>
                <a href="<?= e(url('/admin/logs')) ?>" class="small fw-semibold">Full Audit Log</a>
            </div>

            <?php if (!empty($recentLogs)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentLogs as $log): ?>
                        <div class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-light text-navy"><?= e($log['action']) ?></span>
                                <small class="text-secondary"><?= e(format_datetime($log['created_at'])) ?></small>
                            </div>
                            <div class="small text-secondary">
                                <?= e($log['description'] ?: 'System event recorded.') ?>
                            </div>
                            <small class="text-secondary">
                                Actor: <?= e($log['user_email'] ?: 'Guest / System') ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-shield-lock"></i>
                    <p class="small mb-0">No activity logs recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>