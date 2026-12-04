<!-- Search & Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/student/browse')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-6">
            <label for="browseSearch" class="form-label">Search Courses</label>
            <input type="text"
                   class="form-control"
                   id="browseSearch"
                   name="q"
                   value="<?= e($search) ?>"
                   placeholder="Search by title, course code, or keyword...">
        </div>

        <div class="col-md-4">
            <label for="browseCategory" class="form-label">Category</label>
            <select name="category" id="browseCategory" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $categorySlug === (string) $cat['slug'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?> (<?= (int) ($cat['courses_count'] ?? 0) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-search me-1"></i> Filter
            </button>
        </div>
    </form>
</div>

<?php if (!empty($courses)): ?>
    <div class="row g-4">
        <?php foreach ($courses as $course): ?>
            <?php $isEnrolled = !empty($course['enrollment_status']); ?>
            <div class="col-md-6 col-xl-4">
                <div class="sb-card sb-card-hover h-100 d-flex flex-column">
                    <div class="sb-course-thumb">
                        <?php if (!empty($course['thumbnail_path'])): ?>
                            <img src="<?= e($course['thumbnail_path']) ?>" alt="<?= e($course['title']) ?>">
                        <?php else: ?>
                            <i class="bi bi-book-half fs-1"></i>
                        <?php endif; ?>
                        <span class="sb-course-code"><?= e($course['course_code']) ?></span>
                    </div>

                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="sb-badge-soft bg-forest-soft"><?= e($course['category_name']) ?></span>
                            <?php if ($isEnrolled): ?>
                                <span class="sb-badge-soft bg-lime-soft">Enrolled</span>
                            <?php endif; ?>
                        </div>

                        <h3 class="h5 mb-2"><?= e($course['title']) ?></h3>
                        <p class="text-secondary small flex-grow-1 mb-3">
                            <?= e(mb_strimwidth((string) $course['short_description'], 0, 110, '...')) ?>
                        </p>

                        <div class="d-flex justify-content-between small text-secondary pt-3 border-top mb-3">
                            <span>
                                <i class="bi bi-person me-1"></i>
                                <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
                            </span>
                            <span>
                                <i class="bi bi-collection-play me-1"></i>
                                <?= (int) ($course['lessons_count'] ?? 0) ?> Lessons
                            </span>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="btn btn-outline-secondary btn-sm">
                                Details
                            </a>
                            <?php if ($isEnrolled): ?>
                                <a href="<?= e(url('/student/courses/' . (int) $course['id'])) ?>" class="btn btn-navy btn-sm flex-grow-1">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Open Workspace
                                </a>
                            <?php else: ?>
                                <form action="<?= e(url('/student/enroll')) ?>" method="POST" class="flex-grow-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                                    <button type="submit" class="btn btn-forest btn-sm w-100">
                                        <i class="bi bi-plus-circle me-1"></i> Enroll Now
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
        <nav class="mt-4" aria-label="Browse courses pagination">
            <ul class="pagination justify-content-center">
                <?php
                $buildBrowseUrl = static function (int $p) use ($search, $categorySlug): string {
                    $params = ['page' => $p];
                    if ($search !== '') {
                        $params['q'] = $search;
                    }
                    if ($categorySlug !== '') {
                        $params['category'] = $categorySlug;
                    }
                    return url('/student/browse?' . http_build_query($params));
                };
                ?>
                <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e($buildBrowseUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                </li>
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                    <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e($buildBrowseUrl($p)) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e($buildBrowseUrl($pagination['current_page'] + 1)) ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
<?php else: ?>
    <div class="sb-card sb-empty-state">
        <i class="bi bi-compass"></i>
        <h3 class="h6 text-navy">No Courses Found</h3>
        <p class="small mb-3">Try clearing your filters or check back once instructors publish new courses.</p>
        <a href="<?= e(url('/student/browse')) ?>" class="btn btn-forest btn-sm">Reset Filters</a>
    </div>
<?php endif; ?>