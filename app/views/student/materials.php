<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/student/materials')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="materialSearch" class="form-label">Search Materials</label>
            <input type="text"
                   class="form-control"
                   id="materialSearch"
                   name="q"
                   value="<?= e($search) ?>"
                   placeholder="Search by title, description, or category...">
        </div>

        <div class="col-md-5">
            <label for="materialCourse" class="form-label">Enrolled Course</label>
            <select name="course_id" id="materialCourse" class="form-select">
                <option value="0">All Enrolled Courses</option>
                <?php foreach ($enrolledCourses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                        <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
        </div>
    </form>
</div>

<!-- Materials Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Authorized Study Resources</h2>
        <span class="badge bg-light text-navy"><?= count($materials) ?> Resources</span>
    </div>

    <?php if (!empty($materials)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Resource Title</th>
                        <th>Course &amp; Lesson</th>
                        <th>Category</th>
                        <th>Format / Size</th>
                        <th>Uploaded</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $mat): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($mat['title']) ?></div>
                                <?php if (!empty($mat['description'])): ?>
                                    <small class="text-secondary"><?= e(mb_strimwidth((string) $mat['description'], 0, 75, '...')) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= e(url('/student/courses/' . (int) $mat['course_id'])) ?>" class="fw-semibold small">
                                    <?= e($mat['course_code']) ?> - <?= e($mat['course_title']) ?>
                                </a>
                                <?php if (!empty($mat['lesson_title'])): ?>
                                    <div class="small text-secondary"><?= e($mat['lesson_title']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-navy">
                                    <?= e($mat['material_category'] ?: 'General') ?>
                                </span>
                            </td>
                            <td>
                                <span class="sb-badge-soft bg-forest-soft text-uppercase"><?= e($mat['file_type']) ?></span>
                                <div class="small text-secondary mt-1"><?= e(format_bytes((int) $mat['file_size'])) ?></div>
                            </td>
                            <td class="small text-secondary"><?= e(format_date($mat['created_at'])) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('/materials/' . (int) $mat['id'] . '/download')) ?>" class="btn btn-forest btn-sm">
                                    <i class="bi bi-download me-1"></i> Download
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-file-earmark-arrow-down"></i>
            <h3 class="h6 text-navy">No Learning Materials Found</h3>
            <p class="small mb-3">Enroll in courses or adjust your filters to view downloadable study resources.</p>
            <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm">Browse Courses</a>
        </div>
    <?php endif; ?>
</div>