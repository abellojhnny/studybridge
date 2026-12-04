<div class="mb-3">
    <a href="<?= e(url('/student/assignments')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to Assignments
    </a>
</div>

<div class="row g-4">
    <!-- Assignment Details -->
    <div class="col-lg-5">
        <div class="sb-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="sb-badge-soft bg-forest-soft"><?= e($assignment['course_code']) ?></span>
                <span class="badge bg-light text-navy">Max: <?= e((string) $assignment['max_score']) ?> pts</span>
            </div>

            <h2 class="h4 mb-1"><?= e($assignment['title']) ?></h2>
            <p class="small text-secondary mb-3"><?= e($assignment['course_title']) ?></p>

            <div class="p-3 rounded-3 bg-light mb-3 small">
                <div class="mb-1">
                    <strong>Due Date:</strong>
                    <span class="<?= $isPastDue ? 'text-danger fw-bold' : 'text-navy' ?>">
                        <?= e(format_datetime($assignment['due_date'])) ?>
                    </span>
                </div>
                <div>
                    <strong>Late Submissions:</strong>
                    <span><?= (int) $assignment['allow_late'] === 1 ? 'Allowed' : 'Not Allowed' ?></span>
                </div>
            </div>

            <h3 class="h6 fw-bold mb-2">Instructions</h3>
            <div class="text-secondary small">
                <?= nl2br(e($assignment['instructions'])) ?>
            </div>
        </div>
    </div>

    <!-- Submission Form / Status -->
    <div class="col-lg-7">
        <?php if ($isGraded): ?>
            <div class="sb-card p-4 mb-4 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 fw-bold mb-0 text-forest">
                        <i class="bi bi-award-fill me-1"></i> Graded Evaluation
                    </h3>
                    <span class="fs-5 fw-bold text-navy">
                        <?= e((string) $assignment['score']) ?> / <?= e((string) $assignment['max_score']) ?>
                    </span>
                </div>
                <p class="small text-secondary mb-2">
                    Graded on <?= e(format_datetime($assignment['graded_at'])) ?>
                </p>
                <div class="p-3 rounded-3 bg-forest-soft small">
                    <strong>Teacher Feedback:</strong>
                    <div class="mt-1">
                        <?= !empty($assignment['feedback']) ? nl2br(e($assignment['feedback'])) : 'No written remarks provided.' ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="sb-card p-4">
            <h3 class="h5 mb-3">
                <?= !empty($assignment['submission_id']) ? 'Your Submission' : 'Upload Your Work' ?>
            </h3>

            <?php if (!empty($assignment['submission_id'])): ?>
                <div class="alert alert-info border-0 small mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong>Status: <span class="text-capitalize"><?= e($assignment['submission_status']) ?></span></strong>
                        <span>Submitted <?= e(format_datetime($assignment['submitted_at'])) ?></span>
                    </div>
                    <?php if (!empty($assignment['submission_file_name'])): ?>
                        <div class="mt-2">
                            <a href="<?= e(url('/submissions/' . (int) $assignment['submission_id'] . '/download')) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download me-1"></i> Download <?= e($assignment['submission_file_name']) ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($canSubmit): ?>
                <form action="<?= e(url('/student/assignments/' . (int) $assignment['id'] . '/submit')) ?>"
                      method="POST"
                      enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <?php if ($isPastDue && (int) $assignment['allow_late'] === 1): ?>
                        <div class="alert alert-warning border-0 small mb-3">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            The deadline has passed. Your work will be marked as a <strong>late submission</strong>.
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="submissionText" class="form-label">Written Notes / Response</label>
                        <textarea class="form-control"
                                  id="submissionText"
                                  name="submission_text"
                                  rows="5"
                                  placeholder="Write your response or notes for your instructor..."><?= e($assignment['submission_text'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="submissionFile" class="form-label">
                            Attach File
                            <span class="text-secondary fw-normal">
                                (Allowed: <?= e(strtoupper(implode(', ', ALLOWED_SUBMISSION_EXTENSIONS))) ?> &middot; Max <?= e(format_bytes(MAX_SUBMISSION_SIZE)) ?>)
                            </span>
                        </label>
                        <input type="file"
                               class="form-control"
                               id="submissionFile"
                               name="submission_file"
                               data-file-info="submissionFileInfo">
                        <div id="submissionFileInfo" class="form-text text-forest fw-semibold"></div>
                        <?php if (!empty($assignment['submission_file_name'])): ?>
                            <div class="form-text">Leave blank to keep your existing attached file (<?= e($assignment['submission_file_name']) ?>).</div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-forest">
                        <i class="bi bi-cloud-upload me-1"></i>
                        <?= !empty($assignment['submission_id']) ? 'Update Submission' : 'Submit Assignment' ?>
                    </button>
                </form>
            <?php elseif (!$isGraded): ?>
                <div class="alert alert-danger border-0 small mb-0">
                    <i class="bi bi-lock-fill me-1"></i>
                    This assignment is closed and no longer accepts submissions.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>