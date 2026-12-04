<?php
$studentName = trim(($submission['student_first_name'] ?? '') . ' ' . ($submission['student_last_name'] ?? ''));
?>

<div class="mb-3">
    <a href="<?= e(url('/teacher/submissions')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Submissions
    </a>
</div>

<div class="row g-4">
    <!-- Student Submission Details -->
    <div class="col-lg-7">
        <div class="sb-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <span class="sb-badge-soft bg-forest-soft mb-2"><?= e($submission['course_code']) ?> &middot; <?= e($submission['course_title']) ?></span>
                    <h2 class="h4 mb-1"><?= e($submission['assignment_title']) ?></h2>
                    <small class="text-secondary">
                        Due <?= e(format_datetime($submission['due_date'])) ?> &middot; Max Score: <?= e((string) $submission['max_score']) ?> pts
                    </small>
                </div>
                <span class="sb-badge-soft bg-lime-soft text-capitalize"><?= e($submission['status']) ?></span>
            </div>

            <div class="p-3 rounded-3 bg-light mb-4 small">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <span class="text-secondary">Student:</span>
                        <strong class="text-navy ms-1"><?= e($studentName) ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-secondary">Email:</span>
                        <span class="text-navy ms-1"><?= e($submission['student_email']) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-secondary">ID Number:</span>
                        <span class="text-navy ms-1"><?= e($submission['student_or_employee_id'] ?: 'N/A') ?></span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-secondary">Submitted At:</span>
                        <span class="text-navy ms-1"><?= e(format_datetime($submission['submitted_at'])) ?></span>
                    </div>
                </div>
            </div>

            <h3 class="h6 fw-bold mb-2">Student Written Response</h3>
            <div class="p-3 rounded-3 border bg-white mb-4 small text-navy">
                <?php if (!empty(trim((string) ($submission['submission_text'] ?? '')))): ?>
                    <?= nl2br(e($submission['submission_text'])) ?>
                <?php else: ?>
                    <span class="text-secondary">No written notes submitted by student.</span>
                <?php endif; ?>
            </div>

            <h3 class="h6 fw-bold mb-2">Attached Submission File</h3>
            <?php if (!empty($submission['file_name'])): ?>
                <div class="p-3 rounded-3 bg-forest-soft d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="small">
                        <div class="fw-bold text-navy"><i class="bi bi-file-earmark-check me-1"></i><?= e($submission['file_name']) ?></div>
                        <div class="text-secondary"><?= e(format_bytes((int) ($submission['file_size'] ?? 0))) ?></div>
                    </div>
                    <a href="<?= e(url('/submissions/' . (int) $submission['id'] . '/download')) ?>" class="btn btn-forest btn-sm">
                        <i class="bi bi-download me-1"></i> Download File
                    </a>
                </div>
            <?php else: ?>
                <p class="small text-secondary mb-0">No file was attached to this submission.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Grade & Feedback Form -->
    <div class="col-lg-5">
        <div class="sb-card p-4">
            <h3 class="h5 mb-1">Assign Grade &amp; Feedback</h3>
            <p class="text-secondary small mb-4">
                Saving a grade will update the student's academic record and send them an automatic notification.
            </p>

            <form action="<?= e(url('/teacher/submissions/' . (int) $submission['id'] . '/grade')) ?>" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="gradeScore" class="form-label">
                        Score <span class="text-secondary fw-normal">(0 to <?= e((string) $submission['max_score']) ?>)</span>
                    </label>
                    <input type="number"
                           step="0.01"
                           min="0"
                           max="<?= e((string) $submission['max_score']) ?>"
                           class="form-control"
                           id="gradeScore"
                           name="score"
                           value="<?= e($submission['score'] !== null ? (string) $submission['score'] : '') ?>"
                           placeholder="Enter numeric score"
                           required>
                </div>

                <div class="mb-4">
                    <label for="gradeFeedback" class="form-label">Instructor Feedback &amp; Remarks</label>
                    <textarea class="form-control"
                              id="gradeFeedback"
                              name="feedback"
                              rows="6"
                              placeholder="Provide constructive feedback, strengths, and areas for improvement..."><?= e($submission['feedback'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-forest w-100">
                    <i class="bi bi-award me-1"></i> Save Grade &amp; Feedback
                </button>
            </form>

            <?php if (!empty($submission['graded_at'])): ?>
                <div class="mt-3 pt-3 border-top small text-secondary">
                    Last graded: <?= e(format_datetime($submission['graded_at'])) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>