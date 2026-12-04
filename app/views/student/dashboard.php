<!-- Welcome Banner -->
<div class="sb-card bg-navy text-white p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="sb-badge-soft bg-lime-soft mb-2">Student Portal</span>
            <h2 class="h4 text-white mb-1">
                Welcome back, <?= e($authUser['first_name'] ?? 'Student') ?>!
            </h2>
            <p class="text-light opacity-75 small mb-0">
                Track your active courses, upcoming assignment deadlines, and academic progress.
            </p>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <a href="<?= e(url('/student/browse')) ?>" class="btn btn-lime btn-sm">
                <i class="bi bi-compass me-1"></i> Browse Courses
            </a>
            <a href="<?= e(url('/student/assignments')) ?>" class="btn btn-outline-light btn-sm">
                <i class="bi bi-clipboard2-check me-1"></i> View Assignments
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Enrolled Courses</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['enrolled_courses'] ?? 0) ?></div>
                <small class="text-forest"><?= (int) ($stats['completed_courses'] ?? 0) ?> completed</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-journal-bookmark-fill"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Average Progress</div>
                <div class="fs-3 fw-bold text-navy"><?= e((string) ($stats['avg_progress'] ?? 0)) ?>%</div>
                <small class="text-secondary">Across active courses</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-graph-up-arrow"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Pending Assignments</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['pending_assignments'] ?? 0) ?></div>
                <small class="text-secondary">Awaiting submission</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-hourglass-split"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Average Grade</div>
                <div class="fs-3 fw-bold text-navy"><?= e((string) ($stats['avg_grade_percent'] ?? 0)) ?>%</div>
                <small class="text-secondary"><?= (int) ($stats['graded_count'] ?? 0) ?> graded items</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-award-fill"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Active Enrolled Courses -->
    <div class="col-lg-7">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">My Active Courses</h3>
                <a href="<?= e(url('/student/courses')) ?>" class="small fw-semibold">View All</a>
            </div>

            <?php if (!empty($enrolledCourses)): ?>
                <div class="d-grid gap-3">
                    <?php foreach ($enrolledCourses as $course): ?>
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="badge bg-navy text-white me-1"><?= e($course['course_code']) ?></span>
                                    <a href="<?= e(url('/student/courses/' . (int) $course['id'])) ?>" class="fw-bold text-navy text-decoration-none">
                                        <?= e($course['title']) ?>
                                    </a>
                                </div>
                                <span class="sb-badge-soft bg-forest-soft"><?= e((string) $course['progress_percent']) ?>%</span>
                            </div>

                            <progress class="w-100 mb-2" value="<?= (float) $course['progress_percent'] ?>" max="100"></progress>

                            <div class="d-flex justify-content-between align-items-center small text-secondary">
                                <span>
                                    <i class="bi bi-check2-square me-1"></i>
                                    <?= (int) ($course['completed_lessons'] ?? 0) ?> / <?= (int) ($course['total_lessons'] ?? 0) ?> Lessons
                                </span>
                                <a href="<?= e(url('/student/courses/' . (int) $course['id'])) ?>" class="fw-semibold">
                                    Continue Learning <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journal-plus"></i>
                    <p class="small mb-3">You are not enrolled in any courses yet.</p>
                    <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm">Browse Available Courses</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pending Assignments & Announcements -->
    <div class="col-lg-5">
        <div class="sb-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">Upcoming Assignments</h3>
                <a href="<?= e(url('/student/assignments')) ?>" class="small fw-semibold">All Tasks</a>
            </div>

            <?php if (!empty($pendingAssignments)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($pendingAssignments as $task): ?>
                        <?php $isOverdue = strtotime((string) $task['due_date']) < time(); ?>
                        <div class="list-group-item px-0 py-2 border-bottom">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold small text-navy"><?= e($task['title']) ?></div>
                                    <small class="text-secondary"><?= e($task['course_code']) ?> &middot; Due <?= e(format_datetime($task['due_date'])) ?></small>
                                </div>
                                <a href="<?= e(url('/student/assignments/' . (int) $task['id'] . '/submit')) ?>"
                                   class="btn btn-sm <?= $isOverdue ? 'btn-outline-danger' : 'btn-outline-forest' ?> flex-shrink-0">
                                    Submit
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-3">
                    <i class="bi bi-check2-circle"></i>
                    <p class="small mb-0">You have no pending assignments right now.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="sb-card p-4">
            <h3 class="h6 fw-bold mb-3">Recent Announcements</h3>
            <?php if (!empty($announcements)): ?>
                <div class="d-grid gap-3">
                    <?php foreach ($announcements as $ann): ?>
                        <div class="pb-2 border-bottom">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold small text-navy"><?= e($ann['title']) ?></span>
                                <small class="text-secondary"><?= e(format_date($ann['published_at'])) ?></small>
                            </div>
                            <p class="small text-secondary mb-0">
                                <?= e(mb_strimwidth((string) $ann['content'], 0, 95, '...')) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small text-secondary mb-0">No recent announcements.</p>
            <?php endif; ?>
        </div>
    </div>
</div>