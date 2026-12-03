<!-- Catalog Header & Search -->
<section class="bg-navy text-white py-5">
    <div class="container">
        <div class="row align-items-end g-4">
            <div class="col-lg-7">
                <h1 class="text-white fw-bold mb-2">Course Catalog &amp; Resource Search</h1>
                <p class="text-light opacity-75 mb-0">
                    Discover published academic courses, preview lessons, and search available learning materials.
                </p>
            </div>
            <div class="col-lg-5">
                <form action="<?= e(url('/courses')) ?>" method="GET" class="row g-2">
                    <?php if ($categorySlug !== ''): ?>
                        <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
                    <?php endif; ?>
                    <div class="col-8">
                        <input type="text" name="q" value="<?= e($search) ?>" class="form-control border-0" placeholder="Search courses or materials...">
                    </div>
                    <div class="col-4">
                        <button type="submit" class="btn btn-lime w-100">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Category Filter Pills -->
        <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
            <?php
            $allUrlParams = $search !== '' ? ['q' => $search] : [];
            $allUrl = url('/courses' . (!empty($allUrlParams) ? '?' . http_build_query($allUrlParams) : ''));
            ?>
            <a href="<?= e($allUrl) ?>"
               class="btn btn-sm <?= $categorySlug === '' ? 'btn-navy' : 'btn-outline-secondary' ?>">
                All Categories
            </a>

            <?php foreach ($categories as $cat): ?>
                <?php
                $catParams = ['category' => $cat['slug']];
                if ($search !== '') {
                    $catParams['q'] = $search;
                }
                $catUrl = url('/courses?' . http_build_query($catParams));
                $isActiveCat = ($categorySlug === (string) $cat['slug']);
                ?>
                <a href="<?= e($catUrl) ?>"
                   class="btn btn-sm <?= $isActiveCat ? 'btn-forest' : 'btn-outline-secondary' ?>">
                    <?= e($cat['name']) ?>
                    <span class="badge bg-light text-navy ms-1"><?= (int) ($cat['courses_count'] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>

            <?php if ($search !== '' || $categorySlug !== ''): ?>
                <a href="<?= e(url('/courses')) ?>" class="btn btn-sm btn-link text-danger ms-auto">
                    <i class="bi bi-x-circle me-1"></i> Clear Filters
                </a>
            <?php endif; ?>
        </div>

        <!-- Matching Learning Materials (when searching) -->
        <?php if ($search !== ''): ?>
            <div class="sb-table-card mb-5">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                    <h2 class="h6 mb-0 fw-bold">
                        <i class="bi bi-file-earmark-text text-forest me-2"></i>
                        Matching Learning Materials for "<?= e($search) ?>"
                    </h2>
                    <span class="badge bg-light text-navy"><?= count($matchingMaterials) ?> Found</span>
                </div>

                <?php if (!empty($matchingMaterials)): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Resource Title</th>
                                    <th>Course</th>
                                    <th>Type</th>
                                    <th>Size</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($matchingMaterials as $mat): ?>
                                    <tr>
                                        <td class="fw-semibold text-navy"><?= e($mat['title']) ?></td>
                                        <td>
                                            <a href="<?= e(url('/courses/' . $mat['course_slug'])) ?>" class="small fw-semibold">
                                                <?= e($mat['course_code']) ?> - <?= e($mat['course_title']) ?>
                                            </a>
                                        </td>
                                        <td><span class="badge bg-light text-navy text-uppercase"><?= e($mat['file_type']) ?></span></td>
                                        <td class="text-secondary small"><?= e(format_bytes((int) $mat['file_size'])) ?></td>
                                        <td class="text-end">
                                            <?php if (empty($authUser)): ?>
                                                <button type="button"
                                                        class="btn btn-outline-forest btn-sm js-visitor-download"
                                                        data-material-title="<?= e($mat['title']) ?>">
                                                    <i class="bi bi-download me-1"></i> Download
                                                </button>
                                            <?php else: ?>
                                                <a href="<?= e(url('/courses/' . $mat['course_slug'])) ?>" class="btn btn-forest btn-sm">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i> Open Course
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="p-4 text-center text-secondary small">
                        No learning materials matched "<?= e($search) ?>".
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Course Grid -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Published Courses</h2>
            <span class="text-secondary small">
                Showing <?= count($courses) ?> of <?= (int) ($pagination['total_items'] ?? 0) ?> courses
            </span>
        </div>

        <?php if (!empty($courses)): ?>
            <div class="row g-4">
                <?php foreach ($courses as $course): ?>
                    <div class="col-md-6 col-lg-4">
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
                                    <small class="text-secondary">
                                        <i class="bi bi-people me-1"></i><?= (int) ($course['students_count'] ?? 0) ?>
                                    </small>
                                </div>

                                <h3 class="h5 mb-2">
                                    <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="text-navy text-decoration-none">
                                        <?= e($course['title']) ?>
                                    </a>
                                </h3>

                                <p class="text-secondary small flex-grow-1 mb-3">
                                    <?= e(mb_strimwidth((string) $course['short_description'], 0, 115, '...')) ?>
                                </p>

                                <div class="d-flex align-items-center justify-content-between pt-3 border-top small text-secondary mb-3">
                                    <span>
                                        <i class="bi bi-person me-1"></i>
                                        <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
                                    </span>
                                    <span>
                                        <i class="bi bi-file-earmark me-1"></i>
                                        <?= (int) ($course['materials_count'] ?? 0) ?> Files
                                    </span>
                                </div>

                                <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="btn btn-outline-forest btn-sm w-100">
                                    View Course Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
                <nav class="mt-5" aria-label="Course catalog pagination">
                    <ul class="pagination justify-content-center">
                        <?php
                        $buildPageUrl = static function (int $targetPage) use ($search, $categorySlug): string {
                            $params = ['page' => $targetPage];
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            if ($categorySlug !== '') {
                                $params['category'] = $categorySlug;
                            }
                            return url('/courses?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildPageUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>

                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildPageUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildPageUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="sb-card sb-empty-state">
                <i class="bi bi-search"></i>
                <h3 class="h6 text-navy">No Courses Found</h3>
                <p class="small mb-3">Try adjusting your search keywords or selecting another category.</p>
                <a href="<?= e(url('/courses')) ?>" class="btn btn-forest btn-sm">Reset Catalog</a>
            </div>
        <?php endif; ?>
    </div>
</section>