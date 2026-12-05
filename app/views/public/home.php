<!-- Hero Section -->
<section class="sb-hero">
    <video class="sb-hero-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true">
        <source src="<?= e(asset('hero-study.mp4')) ?>" type="video/mp4">
    </video>
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="sb-hero-badge">
                    <i class="bi bi-mortarboard"></i>
                    <span><?= e(APP_SUBTITLE) ?></span>
                </div>
                <h1 class="sb-hero-title fw-bold">
                    Centralized Academic Learning &amp; Resource Hub.
                </h1>
                <p class="sb-hero-subtitle">
                    Discover structured courses, preview lessons, download verified study resources, and monitor assignments and academic progress in one modern platform.
                </p>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <a href="<?= e(url('/courses')) ?>" class="btn btn-light text-sb-green fw-semibold">
                        <i class="bi bi-compass me-1"></i> Explore Courses
                    </a>
                    <?php if (empty($authUser)): ?>
                        <a href="<?= e(url('/register')) ?>" class="btn btn-outline-light">
                            <i class="bi bi-person-plus me-1"></i> Create Student Account
                        </a>
                    <?php else: ?>
                        <a href="<?= e(url(Auth::dashboardPathForRole((string) $authUser['role']))) ?>" class="btn btn-outline-light">
                            <i class="bi bi-grid-1x2 me-1"></i> Go to Dashboard
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Quick Search Bar -->
                <form action="<?= e(url('/courses')) ?>" method="GET" class="row g-2">
                    <div class="col-sm-8">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-0"><i class="bi bi-search text-muted-ink"></i></span>
                            <input type="text" name="q" class="form-control border-0" placeholder="Search courses, course codes, or study materials...">
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <button type="submit" class="btn btn-soft-green w-100 fw-semibold">Search Catalog</button>
                    </div>
                </form>
            </div>

            <div class="col-lg-5">
                <div class="sb-hero-panel">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-white fw-semibold">Platform Snapshot</span>
                        <span class="sb-badge-soft bg-sb-green-soft">Live Database</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-sb-green-dark border border-light border-opacity-10">
                                <div class="fs-4 fw-bold text-white"><?= (int) ($stats['courses'] ?? 0) ?></div>
                                <div class="small text-light opacity-75">Published Courses</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-sb-green-dark border border-light border-opacity-10">
                                <div class="fs-4 fw-bold text-white"><?= (int) ($stats['teachers'] ?? 0) ?></div>
                                <div class="small text-light opacity-75">Active Faculty</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-sb-green-dark border border-light border-opacity-10">
                                <div class="fs-4 fw-bold text-white"><?= (int) ($stats['students'] ?? 0) ?></div>
                                <div class="small text-light opacity-75">Enrolled Learners</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-sb-green-dark border border-light border-opacity-10">
                                <div class="fs-4 fw-bold text-white"><?= (int) ($stats['materials'] ?? 0) ?></div>
                                <div class="small text-light opacity-75">Study Resources</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Academic Categories -->
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <h2 class="h5 mb-1">Academic Departments &amp; Categories</h2>
                <p class="text-muted-ink small mb-0">Browse curated courses organized by academic discipline.</p>
            </div>
            <a href="<?= e(url('/courses')) ?>" class="btn btn-outline-forest btn-sm">View All Courses</a>
        </div>

        <div class="row g-3">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $cat): ?>
                    <div class="col-6 col-md-4 col-lg">
                        <a href="<?= e(url('/courses?category=' . urlencode((string) $cat['slug']))) ?>" class="sb-card sb-card-hover p-3 d-block h-100 text-decoration-none">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="sb-stat-icon"><i class="bi bi-folder2-open"></i></span>
                                <span class="sb-badge-soft bg-sb-green-soft"><?= (int) ($cat['courses_count'] ?? 0) ?> Courses</span>
                            </div>
                            <h3 class="h6 mb-1 text-primary-ink"><?= e($cat['name']) ?></h3>
                            <p class="small text-muted-ink mb-0"><?= e(mb_strimwidth((string) ($cat['description'] ?? ''), 0, 65, '...')) ?></p>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="sb-card sb-empty-state">
                        <i class="bi bi-tags"></i>
                        <p class="mb-0">No active categories found yet.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Featured Courses -->
<section class="py-3">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <h2 class="h5 mb-1">Featured Courses</h2>
                <p class="text-muted-ink small mb-0">Explore published courses, preview lessons, and view syllabi.</p>
            </div>
            <a href="<?= e(url('/courses')) ?>" class="fw-medium small">
                Browse full catalog <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if (!empty($featuredCourses)): ?>
            <div class="row g-4">
                <?php foreach ($featuredCourses as $course): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="sb-card sb-card-hover h-100 d-flex flex-column">
                            <div class="sb-course-thumb">
                                <?php if (!empty($course['thumbnail_path'])): ?>
                                    <img src="<?= e($course['thumbnail_path']) ?>" alt="<?= e($course['title']) ?>">
                                <?php else: ?>
                                    <i class="bi bi-journal-code fs-1"></i>
                                <?php endif; ?>
                                <span class="sb-course-code"><?= e($course['course_code']) ?></span>
                            </div>

                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="mb-2">
                                    <span class="sb-badge-soft bg-sb-green-soft"><?= e($course['category_name']) ?></span>
                                </div>
                                <h3 class="h6 mb-2">
                                    <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="text-primary-ink text-decoration-none">
                                        <?= e($course['title']) ?>
                                    </a>
                                </h3>
                                <p class="text-muted-ink small flex-grow-1 mb-3">
                                    <?= e(mb_strimwidth((string) $course['short_description'], 0, 110, '...')) ?>
                                </p>

                                <div class="d-flex align-items-center justify-content-between pt-3 border-top small text-muted-ink">
                                    <span>
                                        <i class="bi bi-person-circle me-1"></i>
                                        <?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?>
                                    </span>
                                    <span>
                                        <i class="bi bi-collection-play me-1"></i>
                                        <?= (int) ($course['lessons_count'] ?? 0) ?> Lessons
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sb-card sb-empty-state">
                <i class="bi bi-journal-bookmark"></i>
                <h3 class="h6 text-primary-ink">No Published Courses Yet</h3>
                <p class="small mb-3">Courses published by teachers will appear here automatically.</p>
                <a href="<?= e(url('/login')) ?>" class="btn btn-forest btn-sm">Sign In as Teacher or Admin</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Platform Capabilities -->
<section class="py-5">
    <div class="container">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="sb-card p-4 h-100">
                    <div class="sb-stat-icon mb-3"><i class="bi bi-folder-check"></i></div>
                    <h3 class="h6 mb-2">Organized Learning Resources</h3>
                    <p class="text-muted-ink small mb-0">
                        Access PDF lecture notes, presentations, spreadsheets, and course handouts securely categorized by lesson.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sb-card p-4 h-100">
                    <div class="sb-stat-icon mb-3"><i class="bi bi-clipboard2-check"></i></div>
                    <h3 class="h6 mb-2">Assignments &amp; Grading</h3>
                    <p class="text-muted-ink small mb-0">
                        Track submission deadlines, upload coursework online, and receive structured grades and instructor feedback.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sb-card p-4 h-100">
                    <div class="sb-stat-icon mb-3"><i class="bi bi-graph-up-arrow"></i></div>
                    <h3 class="h6 mb-2">Real-Time Progress Tracking</h3>
                    <p class="text-muted-ink small mb-0">
                        Monitor completed lessons, enrollment milestones, and academic notifications across all your courses.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Latest Announcements -->
<section class="py-3">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <h2 class="h5 mb-1">Latest Announcements</h2>
                <p class="text-muted-ink small mb-0">Academic updates, schedules, and campus notices.</p>
            </div>
            <a href="<?= e(url('/announcements')) ?>" class="fw-medium small">
                All announcements <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if (!empty($announcements)): ?>
            <div class="row g-3">
                <?php foreach ($announcements as $item): ?>
                    <div class="col-md-4">
                        <div class="sb-card p-4 h-100 d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="sb-badge-soft bg-sb-green-soft">
                                    <?= (int) $item['is_pinned'] === 1 ? 'Pinned Notice' : 'Announcement' ?>
                                </span>
                                <small class="text-muted-ink"><?= e(format_date($item['published_at'])) ?></small>
                            </div>
                            <h3 class="h6 mb-2"><?= e($item['title']) ?></h3>
                            <p class="small text-muted-ink flex-grow-1 mb-3">
                                <?= e(mb_strimwidth((string) $item['content'], 0, 140, '...')) ?>
                            </p>
                            <div class="small text-muted-ink pt-2 border-top">
                                <i class="bi bi-person me-1"></i>
                                <?= e(trim(($item['author_first_name'] ?? 'System') . ' ' . ($item['author_last_name'] ?? ''))) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sb-card sb-empty-state">
                <i class="bi bi-megaphone"></i>
                <p class="mb-0">No public announcements have been posted yet.</p>
            </div>
        <?php endif; ?>
    </div>
</section>