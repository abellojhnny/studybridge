<?php
$isEditing = !empty($editingAssignment);
$formCourseId = $isEditing ? (int) $editingAssignment['course_id'] : (int) $selectedCourse;
$formLessonId = $isEditing ? (int) ($editingAssignment['lesson_id'] ?? 0) : 0;
$formTitle = $isEditing ? (string) $editingAssignment['title'] : '';
$formInstructions = $isEditing ? (string) $editingAssignment['instructions'] : '';
$formMaxScore = $isEditing ? (string) $editingAssignment['max_score'] : '100';
$formDueDate = $isEditing
    ? date('Y-m-d\TH:i', strtotime((string) $editingAssignment['due_date']))
    : date('Y-m-d\TH:i', strtotime('+7 days 23:59'));
$formAllowLate = $isEditing ? ((int) $editingAssignment['allow_late'] === 1) : false;
$formStatus = $isEditing ? (string) $editingAssignment['status'] : 'published';
?>

<div class="row g-4">
    <!-- Create / Edit Assignment Form -->
    <div class="col-lg-5">
        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0"><?= $isEditing ? 'Edit Assignment' : 'Create Assignment' ?></h2>
                <?php if ($isEditing): ?>
                    <a href="<?= e(url('/teacher/assignments?course_id=' . $selectedCourse)) ?>" class="btn btn-light btn-sm">Cancel Edit</a>
                <?php endif; ?>
            </div>

            <?php if (!empty($courses)): ?>
                <form action="<?= e(url('/teacher/assignments')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="assignment_id" value="<?= $isEditing ? (int) $editingAssignment['id'] : 0 ?>">

                    <div class="mb-3">
                        <label for="assignCourse" class="form-label">Course</label>
                        <select class="form-select" id="assignCourse" name="course_id" required>
                            <option value="">Select Course...</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= (int) $course['id'] ?>" <?= $formCourseId === (int) $course['id'] ? 'selected' : '' ?>>
                                    <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="assignLesson" class="form-label">Related Lesson <span class="text-secondary fw-normal">(Optional)</span></label>
                        <select class="form-select" id="assignLesson" name="lesson_id">
                            <option value="0">Course-Wide Assignment</option>
                            <?php foreach ($lessons as $lesson): ?>
                                <option value="<?= (int) $lesson['id'] ?>" <?= $formLessonId === (int) $lesson['id'] ? 'selected' : '' ?>>
                                    <?= e($lesson['course_code']) ?> &middot; <?= e($lesson['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="assignTitle" class="form-label">Assignment Title</label>
                        <input type="text"
                               class="form-control"
                               id="assignTitle"
                               name="title"
                               value="<?= e($formTitle) ?>"
                               placeholder="e.g., Activity 1: Database Normalization"
                               required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-5">
                            <label for="assignMaxScore" class="form-label">Max Score</label>
                            <input type="number"
                                   step="0.01"
                                   min="1"
                                   class="form-control"
                                   id="assignMaxScore"
                                   name="max_score"
                                   value="<?= e($formMaxScore) ?>"
                                   required>
                        </div>
                        <div class="col-7">
                            <label for="assignDue" class="form-label">Submission Deadline</label>
                            <input type="datetime-local"
                                   class="form-control"
                                   id="assignDue"
                                   name="due_date"
                                   value="<?= e($formDueDate) ?>"
                                   required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="assignStatus" class="form-label">Status</label>
                        <select class="form-select" id="assignStatus" name="status">
                            <option value="published" <?= $formStatus === 'published' ? 'selected' : '' ?>>Published (Open to students)</option>
                            <option value="draft" <?= $formStatus === 'draft' ? 'selected' : '' ?>>Draft (Hidden)</option>
                            <option value="closed" <?= $formStatus === 'closed' ? 'selected' : '' ?>>Closed (No more submissions)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="assignInstructions" class="form-label">Instructions &amp; Rubric</label>
                        <textarea class="form-control"
                                  id="assignInstructions"
                                  name="instructions"
                                  rows="5"
                                  placeholder="Explain requirements, expected deliverables, and grading criteria..."
                                  required><?= e($formInstructions) ?></textarea>
                    </div>

                    <div class="mb-4 form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="assignAllowLate" name="allow_late" <?= $formAllowLate ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="assignAllowLate">
                            Allow late submissions after deadline (marked as Late)
                        </label>
                    </div>

                    <button type="submit" class="btn btn-forest w-100">
                        <i class="bi bi-check2-square me-1"></i>
                        <?= $isEditing ? 'Update Assignment' : 'Publish Assignment' ?>
                    </button>
                </form>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journal-plus"></i>
                    <p class="small mb-3">Create a course first before posting assignments.</p>
                    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">Create Course</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Assignments Table -->
    <div class="col-lg-7">
        <div class="sb-card p-4 mb-3">
            <form action="<?= e(url('/teacher/assignments')) ?>" method="GET" class="row g-2 align-items-end">
                <div class="col-sm-8">
                    <label for="filterAssignCourse" class="form-label">Filter by Course</label>
                    <select class="form-select form-select-sm" id="filterAssignCourse" name="course_id">
                        <option value="0">All My Courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                                <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4 d-grid">
                    <button type="submit" class="btn btn-navy btn-sm">Filter</button>
                </div>
            </form>
        </div>

        <div class="sb-table-card">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h3 class="h6 fw-bold mb-0">Assignments List</h3>
                <span class="badge bg-light text-navy"><?= count($assignments) ?> Tasks</span>
            </div>

            <?php if (!empty($assignments)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Assignment</th>
                                <th>Deadline</th>
                                <th>Submissions</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $task): ?>
                                <?php
                                $statusBadge = match ($task['status']) {
                                    'published' => 'bg-lime-soft',
                                    'closed'    => 'bg-secondary-subtle text-secondary',
                                    default     => 'bg-warning-subtle text-warning-emphasis',
                                };
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= e($task['title']) ?></div>
                                        <small class="text-secondary">
                                            <?= e($task['course_code']) ?> &middot; Max <?= e((string) $task['max_score']) ?> pts
                                        </small>
                                    </td>
                                    <td class="small text-secondary"><?= e(format_datetime($task['due_date'])) ?></td>
                                    <td class="small">
                                        <a href="<?= e(url('/teacher/submissions?course_id=' . (int) $task['course_id'])) ?>" class="fw-semibold">
                                            <?= (int) $task['submissions_count'] ?> received
                                        </a>
                                        <div class="text-secondary"><?= (int) $task['graded_count'] ?> graded</div>
                                    </td>
                                    <td>
                                        <span class="sb-badge-soft <?= e($statusBadge) ?> text-capitalize">
                                            <?= e($task['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= e(url('/teacher/assignments?course_id=' . $selectedCourse . '&edit=' . (int) $task['id'])) ?>"
                                               class="btn btn-outline-forest btn-sm"
                                               title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?= e(url('/teacher/assignments/' . (int) $task['id'] . '/delete')) ?>"
                                                  method="POST"
                                                  data-confirm="Delete assignment '<?= e($task['title']) ?>'? Student submissions for this assignment will also be deleted.">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state">
                    <i class="bi bi-card-checklist"></i>
                    <p class="small mb-0">No assignments created yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>