<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/teacher/students')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-9">
            <label for="stuFilterCourse" class="form-label">Filter by Course</label>
            <select class="form-select" id="stuFilterCourse" name="course_id">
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
                <i class="bi bi-funnel me-1"></i> Filter Students
            </button>
        </div>
    </form>
</div>

<!-- Enrolled Students Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Enrolled Students &amp; Progress</h2>
        <span class="badge bg-light text-navy"><?= count($students) ?> Enrollments</span>
    </div>

    <?php if (!empty($students)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Lesson Progress</th>
                        <th>Avg. Assignment Grade</th>
                        <th>Status</th>
                        <th>Enrolled Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $stu): ?>
                        <?php
                        $stuName = trim(($stu['first_name'] ?? 'Student') . ' ' . ($stu['last_name'] ?? ''));
                        $avgGrade = round((float) ($stu['course_avg_grade'] ?? 0), 1);
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($stuName) ?></div>
                                <small class="text-secondary">
                                    <?= e($stu['student_email']) ?>
                                    <?php if (!empty($stu['student_or_employee_id'])): ?>
                                        &middot; ID: <?= e($stu['student_or_employee_id']) ?>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-navy text-white"><?= e($stu['course_code']) ?></span>
                                <div class="small text-secondary mt-1"><?= e($stu['course_title']) ?></div>
                            </td>
                            <td>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold text-navy"><?= e((string) $stu['progress_percent']) ?>%</span>
                                </div>
                                <progress class="w-100" value="<?= (float) $stu['progress_percent'] ?>" max="100"></progress>
                            </td>
                            <td>
                                <?php if ($avgGrade > 0): ?>
                                    <span class="sb-badge-soft bg-forest-soft"><?= e((string) $avgGrade) ?>%</span>
                                <?php else: ?>
                                    <span class="small text-secondary">No grades yet</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="sb-badge-soft <?= $stu['enrollment_status'] === 'completed' ? 'bg-lime-soft' : 'bg-light text-navy' ?> text-capitalize">
                                    <?= e($stu['enrollment_status']) ?>
                                </span>
                            </td>
                            <td class="small text-secondary"><?= e(format_date($stu['enrolled_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-people"></i>
            <h3 class="h6 text-navy">No Enrolled Students Found</h3>
            <p class="small mb-0">Once students enroll in your published courses, their progress will appear here.</p>
        </div>
    <?php endif; ?>
</div>