<div class="row g-4">
    <!-- Upload Material Form -->
    <div class="col-lg-5">
        <div class="sb-card p-4">
            <h2 class="h5 mb-1">Upload Learning Material</h2>
            <p class="text-secondary small mb-4">
                Publish PDF, DOCX, PPTX, XLSX, TXT, or ZIP educational resources for your enrolled students.
            </p>

            <?php if (!empty($courses)): ?>
                <form action="<?= e(url('/teacher/materials')) ?>" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="matCourse" class="form-label">Target Course</label>
                        <select class="form-select" id="matCourse" name="course_id" required>
                            <option value="">Select Course...</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                                    <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="matLesson" class="form-label">Related Lesson <span class="text-secondary fw-normal">(Optional)</span></label>
                        <select class="form-select" id="matLesson" name="lesson_id">
                            <option value="0">General Course Resource</option>
                            <?php foreach ($lessons as $lesson): ?>
                                <option value="<?= (int) $lesson['id'] ?>">
                                    <?= e($lesson['course_code']) ?> &middot; <?= e($lesson['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="matTitle" class="form-label">Resource Title</label>
                        <input type="text"
                               class="form-control"
                               id="matTitle"
                               name="title"
                               placeholder="e.g., Week 1 Lecture Slides"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="matCategory" class="form-label">Resource Category</label>
                        <input type="text"
                               class="form-control"
                               id="matCategory"
                               name="material_category"
                               placeholder="e.g., Lecture Notes, Lab Guide, Worksheet">
                    </div>

                    <div class="mb-3">
                        <label for="matDescription" class="form-label">Description <span class="text-secondary fw-normal">(Optional)</span></label>
                        <textarea class="form-control"
                                  id="matDescription"
                                  name="description"
                                  rows="2"
                                  placeholder="Brief summary of what this file contains..."></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="matFile" class="form-label">
                            Select File
                            <span class="text-secondary fw-normal">(Max <?= e(format_bytes(MAX_MATERIAL_SIZE)) ?>)</span>
                        </label>
                        <div class="sb-file-drop js-file-drop" data-input-target="matFile" tabindex="0" role="group" aria-label="Choose a learning material file or drop it here">
                            <i class="bi bi-cloud-arrow-up fs-3 text-forest" aria-hidden="true"></i>
                            <div class="fw-semibold text-navy">Drop a file here or choose one</div>
                            <div class="small text-secondary">PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, TXT, or ZIP · Maximum 10 MB</div>
                            <div id="teacherMaterialInfo" class="sb-file-drop-info" role="status" aria-live="polite"></div>
                            <button type="button" class="btn btn-outline-forest btn-sm mt-2 js-file-drop-trigger" data-input-target="matFile">
                                Choose File
                            </button>
                        </div>
                        <input type="file"
                               class="d-none"
                               id="matFile"
                               name="material_file"
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip"
                               data-file-info="teacherMaterialInfo"
                               data-max-bytes="<?= (int) MAX_MATERIAL_SIZE ?>"
                               data-allowed-extensions="<?= e(implode(',', ALLOWED_MATERIAL_EXTENSIONS)) ?>">
                        <div class="form-text">Allowed: <?= e(strtoupper(implode(', ', ALLOWED_MATERIAL_EXTENSIONS))) ?></div>
                    </div>

                    <button type="submit" class="btn btn-forest w-100">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Upload Material
                    </button>
                </form>
            <?php else: ?>
                <div class="sb-empty-state py-4">
                    <i class="bi bi-journal-plus"></i>
                    <p class="small mb-3">Create a course first before uploading materials.</p>
                    <a href="<?= e(url('/teacher/courses/create')) ?>" class="btn btn-forest btn-sm">Create Course</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Uploaded Materials Table -->
    <div class="col-lg-7">
        <div class="sb-card p-4 mb-3">
            <form action="<?= e(url('/teacher/materials')) ?>" method="GET" class="row g-2 align-items-end">
                <div class="col-sm-8">
                    <label for="filterMatCourse" class="form-label">Filter by Course</label>
                    <select class="form-select form-select-sm" id="filterMatCourse" name="course_id">
                        <option value="0">All My Courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= (int) $course['id'] ?>" <?= (int) $selectedCourse === (int) $course['id'] ? 'selected' : '' ?>>
                                <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4 d-grid">
                    <button type="submit" class="btn btn-navy btn-sm">Filter Files</button>
                </div>
            </form>
        </div>

        <div class="sb-table-card">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h3 class="h6 fw-bold mb-0">Uploaded Materials</h3>
                <span class="badge bg-light text-navy"><?= count($materials) ?> Files</span>
            </div>

            <?php if (!empty($materials)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Material</th>
                                <th>Course</th>
                                <th>Format</th>
                                <th>Downloads</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materials as $mat): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= e($mat['title']) ?></div>
                                        <small class="text-secondary">
                                            <?= e($mat['file_name']) ?>
                                            <?php if (!empty($mat['lesson_title'])): ?>
                                                &middot; <?= e($mat['lesson_title']) ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-light text-navy"><?= e($mat['course_code']) ?></span>
                                        <?php if (!empty($mat['material_category'])): ?>
                                            <div class="text-secondary mt-1"><?= e($mat['material_category']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="sb-badge-soft bg-forest-soft text-uppercase"><?= e($mat['file_type']) ?></span>
                                        <div class="small text-secondary mt-1"><?= e(format_bytes((int) $mat['file_size'])) ?></div>
                                    </td>
                                    <td class="small fw-semibold text-navy"><?= (int) $mat['download_count'] ?></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= e(url('/materials/' . (int) $mat['id'] . '/download')) ?>"
                                               class="btn btn-outline-forest btn-sm"
                                               title="Download">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <form action="<?= e(url('/teacher/materials/' . (int) $mat['id'] . '/delete')) ?>"
                                                  method="POST"
                                                  data-confirm="Delete learning material '<?= e($mat['title']) ?>'?">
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
                    <i class="bi bi-cloud-arrow-up"></i>
                    <p class="small mb-0">No learning materials uploaded yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>