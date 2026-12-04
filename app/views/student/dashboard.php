<?php
$chartLabels = [];
$chartValues = [];
foreach ($chartCourses as $c) {
    $chartLabels[] = (string) $c['course_code'];
    $chartValues[] = round((float) ($c['progress_percent'] ?? 0), 1);
}

$pendingCount = (int) ($stats['pending_assignments'] ?? 0);
$completedCount = (int) ($stats['completed_assignments'] ?? 0);
$totalAssignTasks = $pendingCount + $completedCount;
$completionRate = $totalAssignTasks > 0 ? round(($completedCount / $totalAssignTasks) * 100) : 0;
?>

<!-- Row 1: Compact Academic KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Enrolled Courses</div>
                <div class="sb-stat-value"><?= (int) ($stats['enrolled_courses'] ?? 0) ?></div>
                <div class="sb-stat-sub"><?= (int) ($stats['completed_courses'] ?? 0) ?> completed</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-journal-bookmark"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Available Learning Materials</div>
                <div class="sb-stat-value"><?= (int) ($stats['available_materials'] ?? 0) ?></div>
                <div class="sb-stat-sub">Across your courses</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-folder2-open"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Pending Assignments</div>
                <div class="sb-stat-value"><?= $pendingCount ?></div>
                <div class="sb-stat-sub">Awaiting submission</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-hourglass-split"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Completed Assignments</div>
                <div class="sb-stat-value"><?= $completedCount ?></div>
                <div class="sb-stat-sub">Avg grade: <?= e((string) ($stats['avg_grade_percent'] ?? 0)) ?>%</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-check2-circle"></i></div>
        </div>
    </div>
</div>

<!-- Row 2: Learning Progress Chart + Task Breakdown Donut -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="sb-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 mb-0">Learning Progress</h2>
                    <div class="small text-muted-ink">Lesson completion percentage by enrolled course</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="sb-badge-soft bg-sb-green-soft">
                        Avg <?= e((string) ($stats['avg_progress'] ?? 0)) ?>%
                    </span>
                    <a href="<?= e(url('/student/courses')) ?>" class="btn btn-outline-forest btn-sm">See All</a>
                </div>
            </div>

            <?php if (!empty($chartLabels)): ?>
                <div class="sb-chart-wrap">
                    <canvas data-chart="bar"
                            data-labels="<?= e(json_encode($chartLabels)) ?>"
                            data-values="<?= e(json_encode($chartValues)) ?>"
                            data-unit="%"></canvas>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-bar-chart"></i>
                    <p class="small mb-3">Enroll in courses to track your lesson progress chart here.</p>
                    <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm">Browse Courses</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sb-card p-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 mb-0">Assignment Breakdown</h2>
                    <div class="small text-muted-ink">Submitted vs pending tasks</div>
                </div>
                <a href="<?= e(url('/student/assignments')) ?>" class="small fw-medium">Details</a>
            </div>

            <div class="sb-donut-wrap my-auto">
                <canvas data-chart="donut"
                        data-values="<?= e(json_encode([$completedCount, $pendingCount])) ?>"
                        data-colors="<?= e(json_encode(['#244B3B', '#D6A34A'])) ?>"
                        data-center-label="<?= e((string) $completionRate) ?>%"
                        data-center-sub="Completed"></canvas>
            </div>

            <div class="sb-chart-legend justify-content-center">
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-sb-green-dark"></span>
                    <span>Completed (<?= $completedCount ?>)</span>
                </span>
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-warning"></span>
                    <span>Pending (<?= $pendingCount ?>)</span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Recent Courses & Upcoming Assignments -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Recent Courses</h2>
                <a href="<?= e(url('/student/courses')) ?>" class="btn btn-outline-forest btn-sm">See All</a>
            </div>

            <?php if (!empty($enrolledCourses)): ?>
                <div class="d-grid gap-3">
                    <?php foreach ($enrolledCourses as $course): ?>
                        <div class="p-3 rounded-3 border bg-white">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div class="min-width-0">
                                    <span class="sb-badge-soft bg-sb-green-soft me-1"><?= e($course['course_code']) ?></span>
                                    <a href="<?= e(url('/student/courses/' . (int) $course['id'])) ?>" class="fw-semibold text-primary-ink">
                                        <?= e($course['title']) ?>
                                    </a>
                                </div>
                                <span class="small fw-semibold text-sb-green"><?= e((string) $course['progress_percent']) ?>%</span>
                            </div>
                            <progress class="w-100 mb-2" value="<?= (float) $course['progress_percent'] ?>" max="100"></progress>
                            <div class="d-flex justify-content-between align-items-center small text-muted-ink">
                                <span>
                                    <?= (int) ($course['completed_lessons'] ?? 0) ?> / <?= (int) ($course['total_lessons'] ?? 0) ?> lessons
                                </span>
                                <a href="<?= e(url('/student/courses/' . (int) $course['id'])) ?>" class="fw-medium">
                                    Open Course <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journal-bookmark"></i>
                    <p class="small mb-3">You are not enrolled in any courses yet.</p>
                    <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm">Explore Courses</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Upcoming Assignments</h2>
                <a href="<?= e(url('/student/assignments')) ?>" class="btn btn-outline-forest btn-sm">See All</a>
            </div>

            <?php if (!empty($pendingAssignments)): ?>
                <div class="d-grid gap-2">
                    <?php foreach ($pendingAssignments as $task): ?>
                        <?php $isOverdue = strtotime((string) $task['due_date']) < time(); ?>
                        <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center gap-2">
                            <div class="min-width-0">
                                <div class="fw-medium small text-primary-ink text-truncate"><?= e($task['title']) ?></div>
                                <div class="small text-muted-ink">
                                    <?= e($task['course_code']) ?> &middot;
                                    <span class="<?= $isOverdue ? 'text-danger fw-medium' : '' ?>">
                                        Due <?= e(format_date($task['due_date'])) ?>
                                    </span>
                                </div>
                            </div>
                            <a href="<?= e(url('/student/assignments/' . (int) $task['id'] . '/submit')) ?>"
                               class="btn btn-sm <?= $isOverdue ? 'btn-outline-danger' : 'btn-soft-green' ?> flex-shrink-0">
                                Submit
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-check2-circle"></i>
                    <p class="small mb-0">No pending assignments right now.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Row 4: Recent Learning Materials, Notifications & Quick Actions -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h2 class="h6 mb-0">Recent Learning Materials</h2>
                <a href="<?= e(url('/student/materials')) ?>" class="small fw-medium">See All</a>
            </div>

            <?php if (!empty($recentMaterials)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Course</th>
                                <th>Format</th>
                                <th class="text-end">Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentMaterials as $mat): ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium text-primary-ink"><?= e($mat['title']) ?></div>
                                        <small class="text-muted-ink"><?= e(format_date($mat['created_at'])) ?></small>
                                    </td>
                                    <td><span class="sb-badge-soft bg-sb-green-soft"><?= e($mat['course_code']) ?></span></td>
                                    <td class="small text-uppercase text-muted-ink"><?= e($mat['file_type']) ?></td>
                                    <td class="text-end">
                                        <a href="<?= e(url('/materials/' . (int) $mat['id'] . '/download')) ?>" class="btn btn-outline-forest btn-sm">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-folder2-open"></i>
                    <p class="small mb-0">No learning materials available yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sb-card p-4 mb-3">
            <h2 class="h6 mb-3">Quick Actions</h2>
            <div class="row g-2">
                <div class="col-6">
                    <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm w-100">
                        <i class="bi bi-compass me-1"></i> Browse Courses
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/student/materials')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-folder2-open me-1"></i> Study Files
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/student/grades')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-award me-1"></i> View Grades
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/student/profile')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-person-circle me-1"></i> Edit Profile
                    </a>
                </div>
            </div>
        </div>

        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Recent Notifications</h2>
                <a href="<?= e(url('/student/notifications')) ?>" class="small fw-medium">See All</a>
            </div>

            <?php if (!empty($recentNotifications)): ?>
                <div class="d-grid gap-2">
                    <?php foreach ($recentNotifications as $notif): ?>
                        <div class="p-2 px-3 rounded-3 border <?= (int) $notif['is_read'] === 0 ? 'bg-sb-green-soft' : 'bg-white' ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-primary-ink"><?= e($notif['title']) ?></span>
                                <small class="text-muted-ink"><?= e(format_date($notif['created_at'])) ?></small>
                            </div>
                            <div class="small text-muted-ink"><?= e(mb_strimwidth((string) $notif['message'], 0, 72, '...')) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small text-muted-ink mb-0">You have no recent notifications.</p>
            <?php endif; ?>
        </div>
    </div>
</div>