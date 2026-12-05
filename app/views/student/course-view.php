<?php
$totalLessons = count($lessons);
$completedLessons = 0;
foreach ($lessons as $l) {
    if ((int) ($l['is_completed'] ?? 0) === 1) {
        $completedLessons++;
    }
}
$progressPercent = (float) ($enrollment['progress_percent'] ?? 0);
?>

<!-- Course Workspace Header -->
<div class="sb-card bg-navy text-white p-4 mb-4" style="background-image: linear-gradient(90deg, rgba(20,35,52,.94), rgba(20,35,52,.68)), url('<?= e(CourseCover::imageUrl($course)) ?>'); background-size: cover; background-position: center;">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="sb-badge-soft bg-lime-soft"><?= e($course['category_name']) ?></span>
                <span class="badge bg-dark border border-secondary"><?= e($course['course_code']) ?></span>
            </div>
            <h2 class="h4 text-white mb-1"><?= e($course['title']) ?></h2>
            <p class="text-light opacity-75 small mb-0">
                Instructor: <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
            </p>
        </div>

        <div class="d-flex gap-2 flex-shrink-0">
            <a href="<?= e(url('/student/courses')) ?>" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i> My Courses
            </a>
            <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="btn btn-lime btn-sm">
                <i class="bi bi-eye me-1"></i> Public Overview
            </a>
        </div>
    </div>

    <div class="mt-4 pt-3 border-top border-secondary border-opacity-25">
        <div class="d-flex justify-content-between small mb-1">
            <span>Course Completion Progress (<?= $completedLessons ?> of <?= $totalLessons ?> lessons)</span>
            <span class="fw-bold"><?= e((string) $progressPercent) ?>%</span>
        </div>
        <progress class="w-100" value="<?= $progressPercent ?>" max="100"></progress>
    </div>
</div>

<div class="row g-4">
    <!-- Lessons & Progress Column -->
    <div class="col-lg-7">
        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">Course Lessons</h3>
                <span class="badge bg-light text-navy"><?= $totalLessons ?> Total</span>
            </div>

            <?php if (!empty($lessons)): ?>
                <div class="accordion" id="courseLessonsAccordion">
                    <?php foreach ($lessons as $idx => $lesson): ?>
                        <?php
                        $isDone = (int) ($lesson['is_completed'] ?? 0) === 1;
                        $collapseId = 'lessonCollapse' . (int) $lesson['id'];
                        $headingId = 'lessonHeading' . (int) $lesson['id'];
                        ?>
                        <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                            <h2 class="accordion-header" id="<?= e($headingId) ?>">
                                <button class="accordion-button <?= $idx > 0 ? 'collapsed' : '' ?> fw-semibold"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#<?= e($collapseId) ?>"
                                        aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>"
                                        aria-controls="<?= e($collapseId) ?>">
                                    <span class="badge <?= $isDone ? 'bg-success' : 'bg-secondary' ?> me-2">
                                        <?= $isDone ? 'Done' : ($idx + 1) ?>
                                    </span>
                                    <span><?= e($lesson['title']) ?></span>
                                </button>
                            </h2>
                            <div id="<?= e($collapseId) ?>"
                                 class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>"
                                 aria-labelledby="<?= e($headingId) ?>"
                                 data-bs-parent="#courseLessonsAccordion">
                                <div class="accordion-body">
                                    <?php if (!empty($lesson['module_category'])): ?>
                                        <div class="small text-forest fw-semibold mb-2">
                                            <i class="bi bi-folder2 me-1"></i>Module: <?= e($lesson['module_category']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="text-secondary small mb-3">
                                        <?php if (!empty(trim((string) ($lesson['content'] ?? '')))): ?>
                                            <?= nl2br(e($lesson['content'])) ?>
                                        <?php else: ?>
                                            No written lesson notes provided. Check the learning materials panel for downloadable files.
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                                        <a href="<?= e(url('/courses/' . $course['slug'] . '/lesson/' . $lesson['slug'])) ?>" class="btn btn-light btn-sm">
                                            <i class="bi bi-arrows-fullscreen me-1"></i> Full Lesson View
                                        </a>

                                        <form action="<?= e(url('/student/courses/' . (int) $course['id'] . '/lessons/' . (int) $lesson['id'] . '/toggle')) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm <?= $isDone ? 'btn-outline-secondary' : 'btn-forest' ?>">
                                                <i class="bi <?= $isDone ? 'bi-check-circle-fill' : 'bi-check2-circle' ?> me-1"></i>
                                                <?= $isDone ? 'Completed (Undo)' : 'Mark as Completed' ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journal-text"></i>
                    <p class="small mb-0">No published lessons are available in this course yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Materials & Assignments Column -->
    <div class="col-lg-5">
        <!-- Learning Materials -->
        <div class="sb-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">Learning Materials</h3>
                <span class="badge bg-light text-navy"><?= count($materials) ?> Files</span>
            </div>

            <?php if (!empty($materials)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($materials as $mat): ?>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold small text-navy"><?= e($mat['title']) ?></div>
                                <small class="text-secondary text-uppercase">
                                    <?= e($mat['file_type']) ?> &middot; <?= e(format_bytes((int) $mat['file_size'])) ?>
                                </small>
                            </div>
                            <a href="<?= e(url('/materials/' . (int) $mat['id'] . '/download')) ?>" class="btn btn-outline-forest btn-sm flex-shrink-0">
                                <i class="bi bi-download"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small text-secondary mb-0">No learning materials uploaded for this course yet.</p>
            <?php endif; ?>
        </div>

        <!-- Course Assignments -->
        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">Course Assignments</h3>
                <span class="badge bg-light text-navy"><?= count($assignments) ?> Tasks</span>
            </div>

            <?php if (!empty($assignments)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($assignments as $task): ?>
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div class="fw-semibold small text-navy"><?= e($task['title']) ?></div>
                                <?php if (!empty($task['submission_id'])): ?>
                                    <span class="sb-badge-soft bg-lime-soft text-capitalize"><?= e($task['submission_status']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Pending</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-secondary mb-2">
                                Due: <?= e(format_datetime($task['due_date'])) ?> &middot; Max: <?= e((string) $task['max_score']) ?> pts
                            </div>
                            <a href="<?= e(url('/student/assignments/' . (int) $task['id'] . '/submit')) ?>" class="btn btn-forest btn-sm">
                                <?= !empty($task['submission_id']) ? 'View / Update Submission' : 'Submit Work' ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small text-secondary mb-0">No assignments posted for this course yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
