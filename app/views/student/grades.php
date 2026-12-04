<!-- Grade Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Overall Average</div>
                <div class="fs-3 fw-bold text-navy"><?= e((string) ($stats['avg_grade_percent'] ?? 0)) ?>%</div>
                <small class="text-secondary">Across graded coursework</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-award-fill"></i></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Graded Items</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['graded_count'] ?? 0) ?></div>
                <small class="text-secondary">Evaluated submissions</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-check2-all"></i></div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Completed Courses</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['completed_courses'] ?? 0) ?></div>
                <small class="text-secondary">100% lesson progress</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-mortarboard-fill"></i></div>
        </div>
    </div>
</div>

<!-- Grades & Feedback Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Grades &amp; Instructor Feedback</h2>
        <span class="badge bg-light text-navy"><?= count($grades) ?> Graded</span>
    </div>

    <?php if (!empty($grades)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Assignment</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Instructor Feedback</th>
                        <th>Graded By &amp; Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grades as $grade): ?>
                        <?php
                        $maxScore = (float) $grade['max_score'];
                        $score = (float) $grade['score'];
                        $pct = $maxScore > 0 ? round(($score / $maxScore) * 100, 1) : 0;
                        $pctBadge = $pct >= 75 ? 'bg-lime-soft' : ($pct >= 60 ? 'bg-forest-soft' : 'bg-danger-subtle text-danger-emphasis');
                        ?>
                        <tr>
                            <td>
                                <span class="badge bg-navy text-white"><?= e($grade['course_code']) ?></span>
                                <div class="small text-secondary mt-1"><?= e($grade['course_title']) ?></div>
                            </td>
                            <td>
                                <a href="<?= e(url('/student/assignments/' . (int) $grade['assignment_id'] . '/submit')) ?>" class="fw-semibold text-navy">
                                    <?= e($grade['assignment_title']) ?>
                                </a>
                            </td>
                            <td class="fw-bold text-navy">
                                <?= e((string) $grade['score']) ?> / <?= e((string) $grade['max_score']) ?>
                            </td>
                            <td>
                                <span class="sb-badge-soft <?= e($pctBadge) ?>"><?= e((string) $pct) ?>%</span>
                            </td>
                            <td class="small text-secondary">
                                <?= !empty($grade['feedback']) ? nl2br(e($grade['feedback'])) : 'No remarks added.' ?>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-navy">
                                    <?= e(trim(($grade['grader_first_name'] ?? 'Instructor') . ' ' . ($grade['grader_last_name'] ?? ''))) ?>
                                </div>
                                <div class="text-secondary"><?= e(format_date($grade['graded_at'])) ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-award"></i>
            <h3 class="h6 text-navy">No Graded Work Yet</h3>
            <p class="small mb-3">Once your teachers evaluate your submitted assignments, scores and feedback will appear here.</p>
            <a href="<?= e(url('/student/submissions')) ?>" class="btn btn-forest btn-sm">View My Submissions</a>
        </div>
    <?php endif; ?>
</div>