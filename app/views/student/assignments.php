<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/student/assignments')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="assignCourse" class="form-label">Filter by Course</label>
            <select name="course_id" id="assignCourse" class="form-select">
                <option value="0">All Enrolled Courses</option>
                <?php foreach ($enrolledCourses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                        <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-5">
            <label for="assignStatus" class="form-label">Assignment Status</label>
            <select name="status" id="assignStatus" class="form-select">
                <option value="all" <?= $selectedFilter === 'all' ? 'selected' : '' ?>>All Assignments</option>
                <option value="pending" <?= $selectedFilter === 'pending' ? 'selected' : '' ?>>Pending Submission</option>
                <option value="submitted" <?= $selectedFilter === 'submitted' ? 'selected' : '' ?>>Submitted (Awaiting Grade)</option>
                <option value="graded" <?= $selectedFilter === 'graded' ? 'selected' : '' ?>>Graded</option>
            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-funnel me-1"></i> Apply
            </button>
        </div>
    </form>
</div>

<!-- Assignments Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Course Assignments &amp; Deadlines</h2>
        <span class="badge bg-light text-navy"><?= count($assignments) ?> Tasks</span>
    </div>

    <?php if (!empty($assignments)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Course</th>
                        <th>Due Date</th>
                        <th>Max Score</th>
                        <th>Status</th>
                        <th>Grade</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $task): ?>
                        <?php
                        $isPastDue = strtotime((string) $task['due_date']) < time();
                        $hasSub = !empty($task['submission_id']);
                        $isGraded = ($task['submission_status'] ?? '') === 'graded';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($task['title']) ?></div>
                                <?php if (!empty($task['lesson_title'])): ?>
                                    <small class="text-secondary">Lesson: <?= e($task['lesson_title']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= e(url('/student/courses/' . (int) $task['course_id'])) ?>" class="small fw-semibold">
                                    <?= e($task['course_code']) ?>
                                </a>
                            </td>
                            <td>
                                <div class="small <?= $isPastDue && !$hasSub ? 'text-danger fw-bold' : 'text-navy' ?>">
                                    <?= e(format_datetime($task['due_date'])) ?>
                                </div>
                                <?php if ($isPastDue && !$hasSub): ?>
                                    <small class="text-danger">Past Due</small>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= e((string) $task['max_score']) ?> pts</td>
                            <td>
                                <?php if ($isGraded): ?>
                                    <span class="sb-badge-soft bg-lime-soft">Graded</span>
                                <?php elseif ($hasSub): ?>
                                    <span class="sb-badge-soft bg-forest-soft text-capitalize"><?= e($task['submission_status']) ?></span>
                                <?php elseif ($task['status'] === 'closed'): ?>
                                    <span class="badge bg-secondary">Closed</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($task['score'] !== null): ?>
                                    <span class="fw-bold text-forest"><?= e((string) $task['score']) ?> / <?= e((string) $task['max_score']) ?></span>
                                <?php else: ?>
                                    <span class="text-secondary small">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('/student/assignments/' . (int) $task['id'] . '/submit')) ?>"
                                   class="btn btn-sm <?= $hasSub ? 'btn-outline-forest' : 'btn-forest' ?>">
                                    <?= $hasSub ? 'View Submission' : 'Submit Work' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-clipboard2-check"></i>
            <h3 class="h6 text-navy">No Assignments Found</h3>
            <p class="small mb-0">No assignments match your selected filters.</p>
        </div>
    <?php endif; ?>
</div>