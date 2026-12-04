<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">My Enrolled Courses</h2>
        <p class="text-secondary small mb-0">Open a course workspace to read lessons, download materials, and track completion.</p>
    </div>
    <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm">
        <i class="bi bi-plus-circle me-1"></i> Enroll in More Courses
    </a>
</div>

<?php if (!empty($courses)): ?>
    <div class="row g-4">
        <?php foreach ($courses as $course): ?>
            <div class="col-md-6 col-xl-4">
                <div class="sb-card sb-card-hover h-100 d-flex flex-column">
                    <div class="sb-course-thumb">
                        <?php if (!empty($course['thumbnail_path'])): ?>
                            <img src="<?= e($course['thumbnail_path']) ?>" alt="<?= e($course['title']) ?>">
                        <?php else: ?>
                            <i class="bi bi-journal-bookmark fs-1"></i>
                        <?php endif; ?>
                        <span class="sb-course-code"><?= e($course['course_code']) ?></span>
                    </div>

                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="sb-badge-soft bg-forest-soft"><?= e($course['category_name']) ?></span>
                            <?php if ($course['enrollment_status'] === 'completed'): ?>
                                <span class="sb-badge-soft bg-lime-soft">Completed</span>
                            <?php else: ?>
                                <span class="badge bg-light text-navy">In Progress</span>
                            <?php endif; ?>
                        </div>

                        <h3 class="h5 mb-2">
                            <a href="<?= e(url('/student/courses/' . (int) $course['id'])) ?>" class="text-navy text-decoration-none">
                                <?= e($course['title']) ?>
                            </a>
                        </h3>

                        <p class="text-secondary small mb-3">
                            <i class="bi bi-person me-1"></i>
                            <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
                        </p>

                        <div class="mt-auto">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-secondary">
                                    <?= (int) ($course['completed_lessons'] ?? 0) ?> / <?= (int) ($course['total_lessons'] ?? 0) ?> lessons
                                </span>
                                <span class="fw-bold text-navy"><?= e((string) $course['progress_percent']) ?>%</span>
                            </div>
                            <progress class="w-100 mb-3" value="<?= (float) $course['progress_percent'] ?>" max="100"></progress>

                            <div class="d-flex justify-content-between small text-secondary mb-3 pb-2 border-bottom">
                                <span><i class="bi bi-file-earmark me-1"></i><?= (int) ($course['materials_count'] ?? 0) ?> Materials</span>
                                <span><i class="bi bi-clipboard-check me-1"></i><?= (int) ($course['assignments_count'] ?? 0) ?> Tasks</span>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="<?= e(url('/student/courses/' . (int) $course['id'])) ?>" class="btn btn-forest btn-sm flex-grow-1">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Open Course
                                </a>
                                <form action="<?= e(url('/student/courses/' . (int) $course['id'] . '/drop')) ?>"
                                      method="POST"
                                      data-confirm="Are you sure you want to drop <?= e($course['course_code']) ?>?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Drop Course">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="sb-card sb-empty-state">
        <i class="bi bi-journal-bookmark"></i>
        <h3 class="h6 text-navy">No Enrolled Courses Yet</h3>
        <p class="small mb-3">Explore the course catalog and enroll in your classes to start learning.</p>
        <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm">Browse Available Courses</a>
    </div>
<?php endif; ?>