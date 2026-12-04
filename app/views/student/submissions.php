<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">My Assignment Submissions</h2>
        <p class="text-secondary small mb-0">Review all coursework you have uploaded, submission timestamps, and grading status.</p>
    </div>
    <a href="<?= e(url('/student/assignments')) ?>" class="btn btn-forest btn-sm">
        <i class="bi bi-clipboard2-check me-1"></i> View All Assignments
    </a>
</div>

<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h3 class="h6 fw-bold mb-0">Submission History</h3>
        <span class="badge bg-light text-navy"><?= count($submissions) ?> Records</span>
    </div>

    <?php if (!empty($submissions)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Course</th>
                        <th>Submitted File</th>
                        <th>Submitted At</th>
                        <th>Status</th>
                        <th>Score</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td class="fw-semibold text-navy"><?= e($sub['assignment_title']) ?></td>
                            <td>
                                <span class="badge bg-light text-navy"><?= e($sub['course_code']) ?></span>
                            </td>
                            <td>
                                <?php if (!empty($sub['file_name'])): ?>
                                    <a href="<?= e(url('/submissions/' . (int) $sub['id'] . '/download')) ?>" class="small fw-semibold">
                                        <i class="bi bi-paperclip me-1"></i><?= e($sub['file_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-secondary small">Text response only</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= e(format_datetime($sub['submitted_at'])) ?></td>
                            <td>
                                <?php
                                $statusClass = match ($sub['status']) {
                                    'graded'   => 'bg-lime-soft',
                                    'late'     => 'bg-warning-subtle text-warning-emphasis',
                                    'returned' => 'bg-info-subtle text-info-emphasis',
                                    default    => 'bg-forest-soft',
                                };
                                ?>
                                <span class="sb-badge-soft <?= e($statusClass) ?> text-capitalize">
                                    <?= e($sub['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($sub['score'] !== null): ?>
                                    <span class="fw-bold text-forest"><?= e((string) $sub['score']) ?> / <?= e((string) $sub['max_score']) ?></span>
                                <?php else: ?>
                                    <span class="text-secondary small">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('/student/assignments/' . (int) $sub['assignment_id'] . '/submit')) ?>" class="btn btn-outline-forest btn-sm">
                                    Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-upload"></i>
            <h3 class="h6 text-navy">No Submissions Yet</h3>
            <p class="small mb-3">Once you upload work for an assignment, it will appear in this history log.</p>
            <a href="<?= e(url('/student/assignments')) ?>" class="btn btn-forest btn-sm">Go to Assignments</a>
        </div>
    <?php endif; ?>
</div>