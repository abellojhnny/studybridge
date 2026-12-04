<?php
$chartLabels = [];
$chartStudents = [];
foreach ($courseAnalytics as $ca) {
    $chartLabels[] = (string) $ca['course_code'];
    $chartStudents[] = (int) ($ca['students_count'] ?? 0);
}

$gradedCount = (int) ($stats['graded_submissions'] ?? 0);
$pendingCount = (int) ($stats['pending_submissions'] ?? 0);
$totalSubs = $gradedCount + $pendingCount;
?>

<!-- Row 1: Compact Teacher KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">My Courses</div>
                <div class="sb-stat-value"><?= (int) ($stats['total_courses'] ?? 0) ?></div>
                <div class="sb-stat-sub"><?= (int) ($stats['published_courses'] ?? 0) ?> published</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-journals"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Total Students</div>
                <div class="sb-stat-value"><?= (int) ($stats['enrolled_students'] ?? 0) ?></div>
                <div class="sb-stat-sub">Unique active learners</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-people"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Pending Submissions</div>
                <div class="sb-stat-value"><?= $pendingCount ?></div>
                <div class="sb-stat-sub">Awaiting evaluation</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-inbox"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Published Materials</div>
                <div class="sb-stat-value"><?= (int) ($stats['total_materials'] ?? 0) ?></div>
                <div class="sb-stat-sub">Uploaded resources</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-folder2-open"></i></div>
        </div>
    </div>
</div>

<!-- Row 2: Course Enrollment Chart & Submission Breakdown Donut -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="sb-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 mb-0">Course Enrollments</h2>
                    <div class="small text-muted-ink">Active students enrolled across your courses</div>
                </div>
                <a href="<?= e(url('/teacher/students')) ?>" class="btn btn-outline-forest btn-sm">See All Students</a>
            </div>

            <?php if (!empty($chartLabels)): ?>
                <div class="sb-chart-wrap">
                    <canvas data-chart="bar"
                            data-labels="<?= e(json_encode($chartLabels)) ?>"
                            data-values="<?= e(json_encode($chartStudents)) ?>"
                            data-unit=""></canvas>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-bar-chart"></i>
                    <p class="small mb-3">Create and publish a course to view student enrollment statistics.</p>
                    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">Create Course</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sb-card p-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 mb-0">Submission Status</h2>
                    <div class="small text-muted-ink">Graded vs pending review</div>
                </div>
                <a href="<?= e(url('/teacher/submissions')) ?>" class="small fw-medium">Queue</a>
            </div>

            <div class="sb-donut-wrap my-auto">
                <canvas data-chart="donut"
                        data-values="<?= e(json_encode([$gradedCount, $pendingCount])) ?>"
                        data-colors="<?= e(json_encode(['#244B3B', '#D6A34A'])) ?>"
                        data-center-label="<?= e((string) $totalSubs) ?>"
                        data-center-sub="Submissions"></canvas>
            </div>

            <div class="sb-chart-legend justify-content-center">
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-sb-green-dark"></span>
                    <span>Graded (<?= $gradedCount ?>)</span>
                </span>
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-warning"></span>
                    <span>Pending (<?= $pendingCount ?>)</span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Recent Courses & Pending Submissions -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Recent Courses</h2>
                <a href="<?= e(url('/teacher/courses')) ?>" class="btn btn-outline-forest btn-sm">See All</a>
            </div>

            <?php if (!empty($courses)): ?>
                <div class="d-grid gap-2">
                    <?php foreach ($courses as $course): ?>
                        <?php
                        $statusBadge = match ($course['status']) {
                            'published' => 'sb-status-success',
                            'archived'  => 'bg-light text-muted-ink',
                            default     => 'sb-status-warning',
                        };
                        ?>
                        <div class="p-3 rounded-3 border bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                            <div class="min-width-0">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="sb-badge-soft bg-sb-green-soft"><?= e($course['course_code']) ?></span>
                                    <span class="fw-semibold text-primary-ink text-truncate"><?= e($course['title']) ?></span>
                                </div>
                                <div class="small text-muted-ink">
                                    <?= (int) ($course['lessons_count'] ?? 0) ?> Lessons &middot;
                                    <?= (int) ($course['materials_count'] ?? 0) ?> Materials &middot;
                                    <?= (int) ($course['students_count'] ?? 0) ?> Students
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="sb-badge-soft <?= e($statusBadge) ?> text-capitalize"><?= e($course['status']) ?></span>
                                <a href="<?= e(url('/teacher/courses/' . (int) $course['id'] . '/edit')) ?>" class="btn btn-outline-forest btn-sm">
                                    Manage
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journals"></i>
                    <p class="small mb-3">You have not created any courses yet.</p>
                    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">Create Course</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Pending Submissions</h2>
                <a href="<?= e(url('/teacher/submissions?status=pending')) ?>" class="btn btn-outline-forest btn-sm">See All</a>
            </div>

            <?php if (!empty($pendingSubmissions)): ?>
                <div class="d-grid gap-2">
                    <?php foreach ($pendingSubmissions as $sub): ?>
                        <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center gap-2">
                            <div class="min-width-0">
                                <div class="fw-medium small text-primary-ink text-truncate">
                                    <?= e(trim(($sub['student_first_name'] ?? 'Student') . ' ' . ($sub['student_last_name'] ?? ''))) ?>
                                </div>
                                <div class="small text-muted-ink text-truncate">
                                    <?= e($sub['course_code']) ?> &middot; <?= e($sub['assignment_title']) ?>
                                </div>
                            </div>
                            <a href="<?= e(url('/teacher/submissions/' . (int) $sub['id'] . '/grade')) ?>" class="btn btn-soft-green btn-sm flex-shrink-0">
                                Grade
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-check2-all"></i>
                    <p class="small mb-0">All student submissions are graded.</p>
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
                <h2 class="h6 mb-0">Recent Published Materials</h2>
                <a href="<?= e(url('/teacher/materials')) ?>" class="small fw-medium">See All</a>
            </div>

            <?php if (!empty($recentMaterials)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Course</th>
                                <th>Type</th>
                                <th class="text-end">Downloads</th>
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
                                    <td class="text-end fw-semibold text-primary-ink"><?= (int) $mat['download_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-folder2-open"></i>
                    <p class="small mb-0">No materials uploaded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sb-card p-4 mb-3">
            <h2 class="h6 mb-3">Quick Actions</h2>
            <div class="row g-2">
                <div class="col-6">
                    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm w-100">
                        <i class="bi bi-plus-circle me-1"></i> New Course
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/teacher/materials')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Upload File
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/teacher/assignments')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-clipboard2-check me-1"></i> Assignment
                    </a>
                </div>
                <div class="col-6">
                    <a href="<?= e(url('/teacher/announcements')) ?>" class="btn btn-outline-forest btn-sm w-100">
                        <i class="bi bi-megaphone me-1"></i> Announce
                    </a>
                </div>
            </div>
        </div>

        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Recent Announcements</h2>
                <a href="<?= e(url('/teacher/announcements')) ?>" class="small fw-medium">See All</a>
            </div>

            <?php if (!empty($recentAnnouncements)): ?>
                <div class="d-grid gap-2">
                    <?php foreach ($recentAnnouncements as $ann): ?>
                        <div class="p-2 px-3 rounded-3 border">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-primary-ink"><?= e($ann['title']) ?></span>
                                <small class="text-muted-ink"><?= e(format_date($ann['published_at'])) ?></small>
                            </div>
                            <div class="small text-muted-ink"><?= e(mb_strimwidth((string) $ann['content'], 0, 72, '...')) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small text-muted-ink mb-0">No announcements published yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>