<?php
$isEdit = !empty($course);
$formAction = $isEdit
    ? url('/teacher/courses/' . (int) $course['id'] . '/edit')
    : url('/teacher/courses/create');

$valCode = $isEdit ? (string) $course['course_code'] : old('course_code');
$valTitle = $isEdit ? (string) $course['title'] : old('title');
$valCat = $isEdit ? (int) $course['category_id'] : (int) old('category_id', '0');
$valStatus = $isEdit ? (string) $course['status'] : old('status', 'published');
$valShort = $isEdit ? (string) $course['short_description'] : old('short_description');
$valDesc = $isEdit ? (string) $course['description'] : old('description');
$valFeatured = $isEdit ? ((int) $course['is_featured'] === 1) : (old('is_featured') === '1');
?>

<div class="mb-3">
    <a href="<?= e(url('/teacher/courses')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to My Courses
    </a>
</div>

<div class="sb-card p-4 p-lg-5">
    <h2 class="h4 mb-1"><?= $isEdit ? 'Edit Course Details' : 'Create a New Course' ?></h2>
    <p class="text-secondary small mb-4">
        Provide accurate course metadata so students can discover and enroll in your class.
    </p>

    <form action="<?= e($formAction) ?>" method="POST">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label for="courseCode" class="form-label">Course Code</label>
                <input type="text"
                       class="form-control"
                       id="courseCode"
                       name="course_code"
                       value="<?= e($valCode) ?>"
                       placeholder="e.g., CS101"
                       maxlength="30"
                       required>
            </div>

            <div class="col-md-8">
                <label for="courseTitle" class="form-label">Course Title</label>
                <input type="text"
                       class="form-control"
                       id="courseTitle"
                       name="title"
                       value="<?= e($valTitle) ?>"
                       placeholder="e.g., Introduction to Web Systems & PHP MVC"
                       maxlength="180"
                       required>
            </div>

            <div class="col-md-6">
                <label for="courseCategory" class="form-label">Academic Category</label>
                <select class="form-select" id="courseCategory" name="category_id" required>
                    <option value="">Select Category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $valCat === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="courseStatus" class="form-label">Publication Status</label>
                <select class="form-select" id="courseStatus" name="status">
                    <option value="draft" <?= $valStatus === 'draft' ? 'selected' : '' ?>>Draft (Hidden from catalog)</option>
                    <option value="published" <?= $valStatus === 'published' ? 'selected' : '' ?>>Published (Visible &amp; open for enrollment)</option>
                    <option value="archived" <?= $valStatus === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>

            <div class="col-12">
                <label for="courseShortDesc" class="form-label">Short Summary</label>
                <input type="text"
                       class="form-control"
                       id="courseShortDesc"
                       name="short_description"
                       value="<?= e($valShort) ?>"
                       maxlength="300"
                       placeholder="Brief 1-2 sentence overview shown on course cards..."
                       required>
            </div>

            <div class="col-12">
                <label for="courseDescription" class="form-label">Full Syllabus &amp; Course Description</label>
                <textarea class="form-control"
                          id="courseDescription"
                          name="description"
                          rows="6"
                          placeholder="Outline course objectives, prerequisites, and grading expectations..."
                          required><?= e($valDesc) ?></textarea>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input"
                           type="checkbox"
                           value="1"
                           id="courseFeatured"
                           name="is_featured"
                           <?= $valFeatured ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="courseFeatured">
                        Highlight as a featured course on the public landing page
                    </label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-check-circle me-1"></i>
                <?= $isEdit ? 'Save Course Changes' : 'Create Course' ?>
            </button>
            <a href="<?= e(url('/teacher/courses')) ?>" class="btn btn-light">Cancel</a>
        </div>
    </form>
</div>