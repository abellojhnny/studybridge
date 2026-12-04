<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/teacher/submissions')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="subFilterCourse" class="form-label">Filter by Course</label>
            <select class="form-select" id="subFilterCourse" name="course_id">
                <option value="0">All My Courses</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                        <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-5">
            <label for="subFilterStatus" class="form-label">Evaluation Status</label>
            <select class="form-select" id="subFilterStatus" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Submissions</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending Grading</option>
                <option value="graded" <?= $statusFilter === 'graded' ? 'selected' : '' ?>>Already Graded</option>
            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
        </div>
    </form>
</div>

<!-- Submissions Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Student Submissions</h2>
        <span class="badge bg-light text-navy"><?= count($submissions) ?> Submissions</span>
    </div>

    <?php if (!empty($submissions)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course &amp; Assignment</th>
                        <th>Attached File</th>
                        <th>Submitted</th>
                        <th>Status / Score</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $sub): ?>
                        <?php
                        $studentName = trim(($sub['student_first_name'] ?? '') . ' ' . ($sub['student_last_name'] ?? ''));
                        $isGraded = !empty($sub['grade_id']);
                        $statusBadge = match ($sub['status']) {
                            'graded' => 'bg-lime-soft',
                            'late'   => 'bg-warning-subtle text-warning-emphasis',
                            default  => 'bg-forest-soft',
                        };
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($studentName) ?></div>
                                <small class="text-secondary">
                                    <?= e($sub['student_or_employee_id'] ?: $sub['student_email']) ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-navy text-white"><?= e($sub['course_code']) ?></span>
                                <div class="small fw-semibold text-navy mt-1"><?= e($sub['assignment_title']) ?></div>
                            </td>
                            <td>
                                <?php if (!empty($sub['file_name'])): ?>
                                    <a href="<?= e(url('/submissions/' . (int) $sub['id'] . '/download')) ?>" class="small fw-semibold">
                                        <i class="bi bi-download me-1"></i><?= e($sub['file_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="small text-secondary">Text only</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= e(format_datetime($sub['submitted_at'])) ?></td>
                            <td>
                                <span class="sb-badge-soft <?= e($statusBadge) ?> text-capitalize mb-1">
                                    <?= e($sub['status']) ?>
                                </span>
                                <?php if ($isGraded): ?>
                                    <div class="small fw-bold text-forest">
                                        <?= e((string) $sub['score']) ?> / <?= e((string) $sub['max_score']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('/teacher/submissions/' . (int) $sub['id'] . '/grade')) ?>"
                                   class="btn btn-sm <?= $isGraded ? 'btn-outline-forest' : 'btn-forest' ?>">
                                    <?= $isGraded ? 'Update Grade' : 'Evaluate & Grade' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-inbox"></i>
            <h3 class="h6 text-navy">No Student Submissions Found</h3>
            <p class="small mb-0">Submitted student coursework will appear here once students upload their work.</p>
        </div>
    <?php endif; ?>
</div>