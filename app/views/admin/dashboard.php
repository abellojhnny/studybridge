<?php
$catLabels = [];
$catEnrollments = [];
foreach ($categoryStats as $cs) {
    $catLabels[] = (string) $cs['name'];
    $catEnrollments[] = (int) ($cs['enrollments_count'] ?? 0);
}

$studentsTotal = (int) ($analytics['students'] ?? 0);
$teachersTotal = (int) ($analytics['teachers'] ?? 0);
$adminsTotal = (int) ($analytics['admins'] ?? 0);
$usersTotal = (int) ($analytics['total_users'] ?? 0);
?>

<!-- Row 1: Compact Administrator KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Total Users</div>
                <div class="sb-stat-value"><?= $usersTotal ?></div>
                <div class="sb-stat-sub"><?= (int) ($analytics['active_users'] ?? 0) ?> active accounts</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-people"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Total Students</div>
                <div class="sb-stat-value"><?= $studentsTotal ?></div>
                <div class="sb-stat-sub"><?= (int) ($analytics['total_enrollments'] ?? 0) ?> active enrollments</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-mortarboard"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Total Teachers</div>
                <div class="sb-stat-value"><?= $teachersTotal ?></div>
                <div class="sb-stat-sub">Active faculty accounts</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-person-workspace"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Total Courses</div>
                <div class="sb-stat-value"><?= (int) ($analytics['total_courses'] ?? 0) ?></div>
                <div class="sb-stat-sub"><?= (int) ($analytics['published_courses'] ?? 0) ?> published</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-journals"></i></div>
        </div>
    </div>
</div>

<!-- Row 2: Category Enrollments Bar Chart + User Distribution Donut -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="sb-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 mb-0">Enrollments by Category</h2>
                    <div class="small text-muted-ink">Active student enrollments across academic categories</div>
                </div>
                <a href="<?= e(url('/admin/reports')) ?>" class="btn btn-outline-forest btn-sm">Full Analytics</a>
            </div>

            <?php if (!empty($catLabels)): ?>
                <div class="sb-chart-wrap">
                    <canvas data-chart="bar"
                            data-labels="<?= e(json_encode($catLabels)) ?>"
                            data-values="<?= e(json_encode($catEnrollments)) ?>"
                            data-unit=""></canvas>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-bar-chart"></i>
                    <p class="small mb-0">No category enrollment data recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sb-card p-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 mb-0">User Breakdown</h2>
                    <div class="small text-muted-ink">Accounts by role</div>
                </div>
                <a href="<?= e(url('/admin/users')) ?>" class="small fw-medium">Manage</a>
            </div>

            <div class="sb-donut-wrap my-auto">
                <canvas data-chart="donut"
                        data-values="<?= e(json_encode([$studentsTotal, $teachersTotal, $adminsTotal])) ?>"
                        data-colors="<?= e(json_encode(['#244B3B', '#4D936A', '#D6A34A'])) ?>"
                        data-center-label="<?= e((string) $usersTotal) ?>"
                        data-center-sub="Users"></canvas>
            </div>

            <div class="sb-chart-legend justify-content-center">
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-sb-green-dark"></span>
                    <span>Students (<?= $studentsTotal ?>)</span>
                </span>
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-success"></span>
                    <span>Teachers (<?= $teachersTotal ?>)</span>
                </span>
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-warning"></span>
                    <span>Admins (<?= $adminsTotal ?>)</span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Top Courses & Recent Activity Logs -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h2 class="h6 mb-0">Top Courses by Enrollment</h2>
                <a href="<?= e(url('/admin/courses')) ?>" class="small fw-medium">See All</a>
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
                                        <span class="sb-badge-soft bg-sb-green-soft me-1"><?= e($course['course_code']) ?></span>
                                        <span class="fw-medium text-primary-ink"><?= e($course['title']) ?></span>
                                    </td>
                                    <td class="small text-muted-ink">
                                        <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
                                    </td>
                                    <td class="fw-semibold text-primary-ink"><?= (int) ($course['enrolled_count'] ?? 0) ?></td>
                                    <td>
                                        <span class="sb-badge-soft sb-status-success">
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
                    <i class="bi bi-journals"></i>
                    <p class="small mb-0">No course activity recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Recent Activity</h2>
                <a href="<?= e(url('/admin/logs')) ?>" class="btn btn-outline-forest btn-sm">See All</a>
            </div>

            <?php if (!empty($recentLogs)): ?>
                <div class="d-grid gap-2">
                    <?php foreach ($recentLogs as $log): ?>
                        <div class="p-2 px-3 rounded-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="sb-badge-soft bg-sb-green-soft"><?= e($log['action']) ?></span>
                                <small class="text-muted-ink"><?= e(format_date($log['created_at'])) ?></small>
                            </div>
                            <div class="small text-primary-ink"><?= e($log['description'] ?: 'System event recorded.') ?></div>
                            <small class="text-muted-ink"><?= e($log['user_email'] ?: 'Guest / System') ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-shield-check"></i>
                    <p class="small mb-0">No activity logs recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Row 4: Recent Learning Materials & Quick Actions -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h2 class="h6 mb-0">Recent Learning Materials</h2>
                <a href="<?= e(url('/admin/materials')) ?>" class="small fw-medium">See All</a>
            </div>

            <?php if (!empty($recentMaterials)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Course</th>
                                <th>Format</th>
                                <th class="text-end">Size</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentMaterials as $mat): ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium text-primary-ink"><?= e($mat['title']) ?></div>
                                        <small class="text-muted-ink"><?= e($mat['file_name']) ?></small>
                                    </td>
                                    <td><span class="sb-badge-soft bg-sb-green-soft"><?= e($mat['course_code']) ?></span></td>
                                    <td class="small text-uppercase text-muted-ink"><?= e($mat['file_type']) ?></td>
                                    <td class="text-end small text-muted-ink"><?= e(format_bytes((int) $mat['file_size'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-folder2-open"></i>
                    <p class="small mb-0">No learning materials uploaded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sb-card p-4 h-100">
            <h2 class="h6 mb-3">Quick Actions</h2>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <a href="<?= e(url('/admin/users')) ?>" class="btn btn-forest btn-sm w-100">
                        <i class="bi bi-person-plus me-1"></i> Manage Users
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/admin/courses')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-journals me-1"></i> Review Courses
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/admin/reports')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-bar-chart-line me-1"></i> Analytics
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/admin/settings')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-gear me-1"></i> Settings
                    </a>
                </div>
            </div>

            <div class="p-3 rounded-3 bg-sb-green-soft small">
                <div class="fw-semibold mb-1">Storage &amp; Engagement Summary</div>
                <div>
                    <?= (int) ($analytics['total_materials'] ?? 0) ?> files &middot;
                    <?= e(format_bytes((int) ($analytics['total_storage_bytes'] ?? 0))) ?> stored &middot;
                    <?= (int) ($analytics['total_downloads'] ?? 0) ?> downloads
                </div>
            </div>
        </div>
    </div>
</div>