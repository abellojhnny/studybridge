<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/teacher/grades')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-9">
            <label for="gradeFilterCourse" class="form-label">Filter by Course</label>
            <select class="form-select" id="gradeFilterCourse" name="course_id">
                <option value="0">All My Courses</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                        <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-funnel me-1"></i> Filter Grades
            </button>
        </div>
    </form>
</div>

<!-- Grades Ledger -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Evaluated Grades &amp; Feedback</h2>
        <span class="badge bg-light text-navy"><?= count($grades) ?> Records</span>
    </div>

    <?php if (!empty($grades)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course &amp; Assignment</th>
                        <th>Score</th>
                        <th>Feedback</th>
                        <th>Graded On</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grades as $grade): ?>
                        <?php
                        $stuName = trim(($grade['student_first_name'] ?? 'Student') . ' ' . ($grade['student_last_name'] ?? ''));
                        $max = (float) $grade['max_score'];
                        $pct = $max > 0 ? round(((float) $grade['score'] / $max) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($stuName) ?></div>
                                <small class="text-secondary"><?= e($grade['student_or_employee_id'] ?: '') ?></small>
                            </td>
                            <td>
                                <span class="badge bg-navy text-white"><?= e($grade['course_code']) ?></span>
                                <div class="small fw-semibold text-navy mt-1"><?= e($grade['assignment_title']) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-forest">
                                    <?= e((string) $grade['score']) ?> / <?= e((string) $grade['max_score']) ?>
                                </div>
                                <small class="text-secondary"><?= e((string) $pct) ?>%</small>
                            </td>
                            <td class="small text-secondary">
                                <?= !empty($grade['feedback']) ? e(mb_strimwidth((string) $grade['feedback'], 0, 80, '...')) : '—' ?>
                            </td>
                            <td class="small text-secondary"><?= e(format_date($grade['graded_at'])) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('/teacher/submissions/' . (int) $grade['submission_id'] . '/grade')) ?>"
                                   class="btn btn-outline-forest btn-sm">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-bar-chart-line"></i>
            <h3 class="h6 text-navy">No Graded Submissions Yet</h3>
            <p class="small mb-3">Evaluate pending submissions to populate your course gradebook.</p>
            <a href="<?= e(url('/teacher/submissions')) ?>" class="btn btn-forest btn-sm">Review Submissions</a>
        </div>
    <?php endif; ?>
</div>