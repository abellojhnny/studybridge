<?php
$isEditing = !empty($editingLesson);
$formCourseId = $isEditing ? (int) $editingLesson['course_id'] : (int) $selectedCourse;
$formTitle = $isEditing ? (string) $editingLesson['title'] : '';
$formModule = $isEditing ? (string) ($editingLesson['module_category'] ?? '') : '';
$formOrder = $isEditing ? (int) $editingLesson['sort_order'] : (count($lessons) + 1);
$formContent = $isEditing ? (string) ($editingLesson['content'] ?? '') : '';
$formPreview = $isEditing ? ((int) $editingLesson['is_preview'] === 1) : false;
$formPublished = $isEditing ? ((int) $editingLesson['is_published'] === 1) : true;
?>

<div class="row g-4">
    <!-- Add / Edit Lesson Form -->
    <div class="col-lg-5">
        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0"><?= $isEditing ? 'Edit Lesson' : 'Add New Lesson' ?></h2>
                <?php if ($isEditing): ?>
                    <a href="<?= e(url('/teacher/lessons?course_id=' . $selectedCourse)) ?>" class="btn btn-light btn-sm">Cancel Edit</a>
                <?php endif; ?>
            </div>

            <?php if (!empty($courses)): ?>
                <form action="<?= e(url('/teacher/lessons')) ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="lesson_id" value="<?= $isEditing ? (int) $editingLesson['id'] : 0 ?>">

                    <div class="mb-3">
                        <label for="lessonCourse" class="form-label">Course</label>
                        <select class="form-select" id="lessonCourse" name="course_id" required>
                            <option value="">Select Course...</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= (int) $course['id'] ?>" <?= $formCourseId === (int) $course['id'] ? 'selected' : '' ?>>
                                    <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="lessonTitle" class="form-label">Lesson Title</label>
                        <input type="text"
                               class="form-control"
                               id="lessonTitle"
                               name="title"
                               value="<?= e($formTitle) ?>"
                               placeholder="e.g., Week 1: MVC Architecture Basics"
                               required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-8">
                            <label for="lessonCategory" class="form-label">Module / Category</label>
                            <input type="text"
                                   class="form-control"
                                   id="lessonCategory"
                                   name="module_category"
                                   value="<?= e($formModule) ?>"
                                   placeholder="e.g., Module 1: Fundamentals">
                        </div>
                        <div class="col-4">
                            <label for="lessonOrder" class="form-label">Order</label>
                            <input type="number"
                                   class="form-control"
                                   id="lessonOrder"
                                   name="sort_order"
                                   min="1"
                                   value="<?= $formOrder ?>"
                                   required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="lessonContent" class="form-label">Lesson Reading Notes / Content</label>
                        <textarea class="form-control"
                                  id="lessonContent"
                                  name="content"
                                  rows="6"
                                  placeholder="Write lesson overview, learning objectives, and study notes..."><?= e($formContent) ?></textarea>
                    </div>

                    <div class="mb-2 form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="lessonPreview" name="is_preview" <?= $formPreview ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="lessonPreview">
                            Allow public preview (visible to visitors before enrolling)
                        </label>
                    </div>

                    <div class="mb-4 form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="lessonPublished" name="is_published" <?= $formPublished ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="lessonPublished">
                            Publish lesson immediately
                        </label>
                    </div>

                    <button type="submit" class="btn btn-forest w-100">
                        <i class="bi bi-save me-1"></i>
                        <?= $isEditing ? 'Update Lesson' : 'Add Lesson' ?>
                    </button>
                </form>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journal-plus"></i>
                    <p class="small mb-3">Create a course first before adding lessons.</p>
                    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">Create Course</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Lessons Table -->
    <div class="col-lg-7">
        <div class="sb-card p-4 mb-3">
            <form action="<?= e(url('/teacher/lessons')) ?>" method="GET" class="row g-2 align-items-end">
                <div class="col-sm-8">
                    <label for="filterLessonCourse" class="form-label">Filter by Course</label>
                    <select class="form-select form-select-sm" id="filterLessonCourse" name="course_id">
                        <option value="0">All My Courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                                <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4 d-grid">
                    <button type="submit" class="btn btn-navy btn-sm">Filter Lessons</button>
                </div>
            </form>
        </div>

        <div class="sb-table-card">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h3 class="h6 fw-bold mb-0">Course Lessons</h3>
                <span class="badge bg-light text-navy"><?= count($lessons) ?> Lessons</span>
            </div>

            <?php if (!empty($lessons)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Lesson &amp; Course</th>
                                <th>Visibility</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lessons as $lesson): ?>
                                <tr>
                                    <td class="fw-bold text-secondary"><?= (int) $lesson['sort_order'] ?></td>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= e($lesson['title']) ?></div>
                                        <small class="text-secondary">
                                            <?= e($lesson['course_code']) ?>
                                            <?php if (!empty($lesson['module_category'])): ?>
                                                &middot; <?= e($lesson['module_category']) ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ((int) $lesson['is_published'] === 1): ?>
                                            <span class="sb-badge-soft bg-forest-soft">Published</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Draft</span>
                                        <?php endif; ?>
                                        <?php if ((int) $lesson['is_preview'] === 1): ?>
                                            <span class="sb-badge-soft bg-lime-soft ms-1">Preview</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= e(url('/teacher/lessons?course_id=' . $selectedCourse . '&edit=' . (int) $lesson['id'])) ?>"
                                               class="btn btn-outline-forest btn-sm"
                                               title="Edit Lesson">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?= e(url('/teacher/lessons/' . (int) $lesson['id'] . '/delete')) ?>"
                                                  method="POST"
                                                  data-confirm="Delete lesson '<?= e($lesson['title']) ?>'?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete Lesson">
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
                    <i class="bi bi-collection-play"></i>
                    <p class="small mb-0">No lessons found for this selection.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>