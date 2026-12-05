<?php
$courseLabels = [];
$courseCompletionValues = [];
foreach (array_slice($reportData['top_courses'] ?? [], 0, 7) as $tc) {
    $courseLabels[] = (string) $tc['course_code'];
    $courseCompletionValues[] = round((float) ($tc['avg_progress'] ?? 0), 1);
}

$totalSubmissions = (int) ($analytics['total_submissions'] ?? 0);
$totalGraded = (int) ($analytics['total_graded'] ?? 0);
$pendingGrading = max(0, $totalSubmissions - $totalGraded);
$gradedRate = $totalSubmissions > 0 ? round(($totalGraded / $totalSubmissions) * 100) : 0;
?>

<!-- Top Summary Header -->
<div class="sb-card p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="h5 mb-1">Academic Platform Analytics</h2>
            <p class="text-muted-ink small mb-0">
                Real-time student enrollments, course completion, coursework evaluation, and resource usage.
            </p>
        </div>
        <a href="<?= e(url('/admin/reports/export')) ?>" class="btn btn-forest btn-sm flex-shrink-0">
            <i class="bi bi-download me-1"></i> Export Course Report (CSV)
        </a>
    </div>
</div>

<!-- Compact Summary KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Active Enrollments</div>
                <div class="sb-stat-value"><?= (int) ($analytics['total_enrollments'] ?? 0) ?></div>
                <div class="sb-stat-sub"><?= (int) ($analytics['completed_enrollments'] ?? 0) ?> completed</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-mortarboard"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Assignments &amp; Tasks</div>
                <div class="sb-stat-value"><?= (int) ($analytics['total_assignments'] ?? 0) ?></div>
                <div class="sb-stat-sub"><?= $totalSubmissions ?> total submissions</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-clipboard2-check"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Evaluated Submissions</div>
                <div class="sb-stat-value"><?= $totalGraded ?></div>
                <div class="sb-stat-sub"><?= $pendingGrading ?> awaiting review</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-award"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="sb-stat-label">Resource Downloads</div>
                <div class="sb-stat-value"><?= (int) ($analytics['total_downloads'] ?? 0) ?></div>
                <div class="sb-stat-sub"><?= e(format_bytes((int) ($analytics['total_storage_bytes'] ?? 0))) ?> stored</div>
            </div>
            <div class="sb-stat-icon"><i class="bi bi-cloud-download"></i></div>
        </div>
    </div>
</div>

<!-- Interactive Charts Grid -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h3 class="h6 mb-0">Average Course Completion</h3>
                    <div class="small text-muted-ink">Lesson completion percentage across top courses</div>
                </div>
                <span class="sb-badge-soft bg-sb-green-soft">Live DB Data</span>
            </div>

            <?php if (!empty($courseLabels)): ?>
                <div class="sb-chart-wrap">
                    <canvas data-chart="bar"
                            data-labels="<?= e(json_encode($courseLabels)) ?>"
                            data-values="<?= e(json_encode($courseCompletionValues)) ?>"
                            data-unit="%"></canvas>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-bar-chart"></i>
                    <p class="small mb-0">No course progress records available yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sb-card p-4 h-100 d-flex flex-column">
            <div class="mb-3">
                <h3 class="h6 mb-0">Assignment Grading Rate</h3>
                <div class="small text-muted-ink">Graded vs pending student submissions</div>
            </div>

            <div class="sb-donut-wrap my-auto">
                <canvas data-chart="donut"
                        data-values="<?= e(json_encode([$totalGraded, $pendingGrading])) ?>"
                        data-colors="<?= e(json_encode(['#244B3B', '#D6A34A'])) ?>"
                        data-center-label="<?= e((string) $gradedRate) ?>%"
                        data-center-sub="Graded"></canvas>
            </div>

            <div class="sb-chart-legend justify-content-center">
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-sb-green-dark"></span>
                    <span>Graded (<?= $totalGraded ?>)</span>
                </span>
                <span class="sb-legend-item">
                    <span class="sb-legend-dot bg-warning"></span>
                    <span>Pending (<?= $pendingGrading ?>)</span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Category & File Storage Tables -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom bg-white">
                <h3 class="h6 mb-0">Courses &amp; Enrollments by Category</h3>
            </div>
            <?php if (!empty($reportData['category_stats'])): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Courses</th>
                                <th>Enrollments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData['category_stats'] as $cat): ?>
                                <tr>
                                    <td class="fw-medium text-primary-ink"><?= e($cat['name']) ?></td>
                                    <td>
                                        <span class="sb-badge-soft <?= (int) $cat['is_active'] === 1 ? 'sb-status-success' : 'bg-light text-muted-ink' ?>">
                                            <?= (int) $cat['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td><?= (int) $cat['courses_count'] ?></td>
                                    <td class="fw-semibold text-sb-green"><?= (int) $cat['enrollments_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4"><p class="small mb-0">No category metrics available.</p></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom bg-white">
                <h3 class="h6 mb-0">Resource Distribution by Format</h3>
            </div>
            <?php if (!empty($reportData['file_types'])): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Format</th>
                                <th>Files</th>
                                <th>Total Size</th>
                                <th>Downloads</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData['file_types'] as $ft): ?>
                                <tr>
                                    <td><span class="sb-badge-soft bg-sb-green-soft"><?= e($ft['file_type']) ?></span></td>
                                    <td><?= (int) $ft['files_count'] ?></td>
                                    <td class="small text-muted-ink"><?= e(format_bytes((int) $ft['total_bytes'])) ?></td>
                                    <td class="fw-semibold text-sb-green"><?= (int) $ft['total_downloads'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4"><p class="small mb-0">No uploaded files recorded yet.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Detailed Course Performance Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0">Course Performance Breakdown</h3>
        <span class="small text-muted-ink"><?= count($reportData['top_courses'] ?? []) ?> courses</span>
    </div>

    <?php if (!empty($reportData['top_courses'])): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Instructor</th>
                        <th>Status</th>
                        <th>Enrolled</th>
                        <th>Avg. Completion</th>
                        <th>Materials</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportData['top_courses'] as $c): ?>
                        <?php $avgProg = round((float) ($c['avg_progress'] ?? 0), 1); ?>
                        <tr>
                            <td>
                                <span class="sb-badge-soft bg-sb-green-soft me-1"><?= e($c['course_code']) ?></span>
                                <span class="fw-medium text-primary-ink"><?= e($c['title']) ?></span>
                            </td>
                            <td class="small text-muted-ink">
                                <?= e(trim(($c['teacher_first_name'] ?? '') . ' ' . ($c['teacher_last_name'] ?? ''))) ?>
                            </td>
                            <td>
                                <span class="sb-badge-soft sb-status-success text-capitalize"><?= e($c['status']) ?></span>
                            </td>
                            <td class="fw-semibold text-primary-ink"><?= (int) $c['enrolled_count'] ?></td>
                            <td>
                                <div class="small fw-medium text-primary-ink mb-1"><?= e((string) $avgProg) ?>%</div>
                                <progress class="w-100" value="<?= $avgProg ?>" max="100"></progress>
                            </td>
                            <td class="small text-muted-ink"><?= (int) $c['materials_count'] ?> files</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-graph-up"></i>
            <p class="small mb-0">No course analytics available yet.</p>
        </div>
    <?php endif; ?>
</div>