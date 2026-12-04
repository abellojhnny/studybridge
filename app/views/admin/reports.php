<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">Reports &amp; Academic Analytics</h2>
        <p class="text-secondary small mb-0">Live engagement, course performance, and file storage analytics.</p>
    </div>
    <a href="<?= e(url('/admin/reports/export')) ?>" class="btn btn-forest btn-sm">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Course Report (CSV)
    </a>
</div>

<!-- Academic Activity Summary -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Total Assignments</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($analytics['total_assignments'] ?? 0) ?></div>
                <small class="text-secondary">Across all courses</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-clipboard-check"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Student Submissions</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($analytics['total_submissions'] ?? 0) ?></div>
                <small class="text-forest"><?= (int) ($analytics['total_graded'] ?? 0) ?> evaluated</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-upload"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Resource Downloads</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($analytics['total_downloads'] ?? 0) ?></div>
                <small class="text-secondary">Authorized downloads</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-cloud-download"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Storage Used</div>
                <div class="fs-3 fw-bold text-navy"><?= e(format_bytes((int) ($analytics['total_storage_bytes'] ?? 0))) ?></div>
                <small class="text-secondary"><?= (int) ($analytics['total_materials'] ?? 0) ?> materials</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-hdd"></i></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Category Breakdown -->
    <div class="col-lg-6">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom bg-white">
                <h3 class="h6 fw-bold mb-0">Courses &amp; Enrollments by Category</h3>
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
                                    <td class="fw-semibold text-navy"><?= e($cat['name']) ?></td>
                                    <td>
                                        <span class="sb-badge-soft <?= (int) $cat['is_active'] === 1 ? 'bg-lime-soft' : 'bg-light text-secondary' ?>">
                                            <?= (int) $cat['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td><?= (int) $cat['courses_count'] ?></td>
                                    <td class="fw-bold text-forest"><?= (int) $cat['enrollments_count'] ?></td>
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

    <!-- File Uploads by Format -->
    <div class="col-lg-6">
        <div class="sb-table-card h-100">
            <div class="p-3 px-4 border-bottom bg-white">
                <h3 class="h6 fw-bold mb-0">Resource Distribution by File Format</h3>
            </div>
            <?php if (!empty($reportData['file_types'])): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>File Type</th>
                                <th>Files</th>
                                <th>Total Size</th>
                                <th>Downloads</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData['file_types'] as $ft): ?>
                                <tr>
                                    <td><span class="badge bg-navy text-white"><?= e($ft['file_type']) ?></span></td>
                                    <td><?= (int) $ft['files_count'] ?></td>
                                    <td class="small text-secondary"><?= e(format_bytes((int) $ft['total_bytes'])) ?></td>
                                    <td class="fw-bold text-forest"><?= (int) $ft['total_downloads'] ?></td>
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

<!-- Top Courses Performance Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom bg-white">
        <h3 class="h6 fw-bold mb-0">Course Enrollment &amp; Completion Analytics</h3>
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
                                <span class="badge bg-navy text-white me-1"><?= e($c['course_code']) ?></span>
                                <span class="fw-semibold text-navy"><?= e($c['title']) ?></span>
                            </td>
                            <td class="small text-secondary">
                                <?= e(trim(($c['teacher_first_name'] ?? '') . ' ' . ($c['teacher_last_name'] ?? ''))) ?>
                            </td>
                            <td>
                                <span class="sb-badge-soft bg-forest-soft text-capitalize"><?= e($c['status']) ?></span>
                            </td>
                            <td class="fw-bold text-navy"><?= (int) $c['enrolled_count'] ?></td>
                            <td>
                                <div class="small fw-semibold text-navy mb-1"><?= e((string) $avgProg) ?>%</div>
                                <progress class="w-100" value="<?= $avgProg ?>" max="100"></progress>
                            </td>
                            <td class="small text-secondary"><?= (int) $c['materials_count'] ?> files</td>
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