<!-- Welcome Banner -->
<div class="sb-card bg-navy text-white p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="sb-badge-soft bg-lime-soft mb-2">Teacher Portal</span>
            <h2 class="h4 text-white mb-1">
                Welcome, <?= e($authUser['first_name'] ?? 'Instructor') ?>!
            </h2>
            <p class="text-light opacity-75 small mb-0">
                Manage your academic courses, publish study materials, and evaluate student submissions.
            </p>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-lime btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Create Course
            </a>
            <a href="<?= e(url('/teacher/submissions')) ?>" class="btn btn-outline-light btn-sm">
                <i class="bi bi-inbox me-1"></i> Submissions
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">My Courses</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['total_courses'] ?? 0) ?></div>
                <small class="text-forest"><?= (int) ($stats['published_courses'] ?? 0) ?> published</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-journals"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Enrolled Students</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['enrolled_students'] ?? 0) ?></div>
                <small class="text-secondary">Unique active learners</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-people-fill"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Learning Materials</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['total_materials'] ?? 0) ?></div>
                <small class="text-secondary">Uploaded study files</small>
            </div>
            <div class="sb-stat-icon bg-forest-soft"><i class="bi bi-file-earmark-richtext-fill"></i></div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="sb-stat-card">
            <div>
                <div class="text-secondary small fw-semibold">Pending Grading</div>
                <div class="fs-3 fw-bold text-navy"><?= (int) ($stats['pending_submissions'] ?? 0) ?></div>
                <small class="text-secondary">Submissions awaiting review</small>
            </div>
            <div class="sb-stat-icon bg-lime-soft"><i class="bi bi-inbox-fill"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Courses -->
    <div class="col-lg-6">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">My Courses</h3>
                <a href="<?= e(url('/teacher/courses')) ?>" class="small fw-semibold">Manage All</a>
            </div>

            <?php if (!empty($courses)): ?>
                <div class="d-grid gap-3">
                    <?php foreach ($courses as $course): ?>
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="badge bg-navy text-white me-1"><?= e($course['course_code']) ?></span>
                                    <span class="fw-bold text-navy"><?= e($course['title']) ?></span>
                                </div>
                                <?php
                                $badgeClass = match ($course['status']) {
                                    'published' => 'bg-lime-soft',
                                    'archived'  => 'bg-secondary-subtle text-secondary',
                                    default     => 'bg-warning-subtle text-warning-emphasis',
                                };
                                ?>
                                <span class="sb-badge-soft <?= e($badgeClass) ?> text-capitalize"><?= e($course['status']) ?></span>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center small text-secondary gap-2">
                                <span>
                                    <?= (int) ($course['lessons_count'] ?? 0) ?> Lessons &middot;
                                    <?= (int) ($course['materials_count'] ?? 0) ?> Materials &middot;
                                    <?= (int) ($course['students_count'] ?? 0) ?> Students
                                </span>
                                <a href="<?= e(url('/teacher/courses/' . (int) $course['id'] . '/edit')) ?>" class="fw-semibold">
                                    Edit Course <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journal-plus"></i>
                    <p class="small mb-3">You haven't created any courses yet.</p>
                    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">Create Your First Course</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pending Student Submissions -->
    <div class="col-lg-6">
        <div class="sb-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">Submissions Awaiting Grading</h3>
                <a href="<?= e(url('/teacher/submissions?status=pending')) ?>" class="small fw-semibold">View Queue</a>
            </div>

            <?php if (!empty($pendingSubmissions)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($pendingSubmissions as $sub): ?>
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold small text-navy">
                                    <?= e(trim(($sub['student_first_name'] ?? 'Student') . ' ' . ($sub['student_last_name'] ?? ''))) ?>
                                </div>
                                <div class="small text-secondary">
                                    <?= e($sub['course_code']) ?> &middot; <?= e($sub['assignment_title']) ?>
                                </div>
                                <small class="text-secondary">Submitted <?= e(format_datetime($sub['submitted_at'])) ?></small>
                            </div>
                            <a href="<?= e(url('/teacher/submissions/' . (int) $sub['id'] . '/grade')) ?>" class="btn btn-forest btn-sm flex-shrink-0">
                                Grade
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-check2-all"></i>
                    <p class="small mb-0">All student submissions have been evaluated.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>