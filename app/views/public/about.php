<!-- Page Header -->
<section class="bg-navy text-white py-5">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="sb-hero-badge"><i class="bi bi-building-check"></i> About <?= e($siteName) ?></span>
                <h1 class="text-white fw-bold mb-3">Empowering Academic Collaboration &amp; Structured Learning</h1>
                <p class="text-light opacity-75 mb-0">
                    <?= e($siteName) ?> is a centralized academic learning and resource management platform designed to bridge students, educators, and academic administrators in one cohesive digital workspace.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(url('/courses')) ?>" class="btn btn-lime">
                    <i class="bi bi-journal-bookmark me-1"></i> Explore Course Catalog
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision -->
<section class="py-5">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="sb-card p-4 h-100">
                    <div class="sb-stat-icon bg-forest-soft mb-3"><i class="bi bi-bullseye"></i></div>
                    <h2 class="h4 mb-2">Our Mission</h2>
                    <p class="text-secondary mb-0">
                        To simplify how educational institutions organize learning materials, deliver lessons, manage coursework submissions, and track student progress with clarity, security, and academic integrity.
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="sb-card p-4 h-100">
                    <div class="sb-stat-icon bg-lime-soft mb-3"><i class="bi bi-lightbulb"></i></div>
                    <h2 class="h4 mb-2">Our Vision</h2>
                    <p class="text-secondary mb-0">
                        To establish a clean, dependable, and extensible academic environment ready for modern classrooms—built with modular architecture prepared for future AI-assisted study tools.
                    </p>
                </div>
            </div>
        </div>

        <!-- Role Experiences -->
        <div class="text-center mb-4">
            <h2 class="h3 mb-2">Built for Every Academic Role</h2>
            <p class="text-secondary mb-0">Dedicated portals tailored to each user's responsibilities.</p>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="sb-card p-4 h-100">
                    <span class="sb-badge-soft bg-light text-navy mb-3">Visitors</span>
                    <h3 class="h6 mb-2">Open Course Discovery</h3>
                    <p class="small text-secondary mb-0">
                        Browse public course catalogs, read course syllabi, preview open lessons, view faculty profiles, and read public announcements.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="sb-card p-4 h-100">
                    <span class="sb-badge-soft bg-forest-soft mb-3">Students</span>
                    <h3 class="h6 mb-2">Focused Learning Hub</h3>
                    <p class="small text-secondary mb-0">
                        Enroll in courses, download verified study materials, upload assignments before deadlines, and track grades and completion progress.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="sb-card p-4 h-100">
                    <span class="sb-badge-soft bg-lime-soft mb-3">Teachers</span>
                    <h3 class="h6 mb-2">Course &amp; Grading Suite</h3>
                    <p class="small text-secondary mb-0">
                        Publish structured lessons, upload PDF/DOCX/PPTX/XLSX resources, manage assignments, review submissions, and grade student work.
                    </p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="sb-card p-4 h-100">
                    <span class="sb-badge-soft bg-navy text-white mb-3">Administrators</span>
                    <h3 class="h6 mb-2">Full System Governance</h3>
                    <p class="small text-secondary mb-0">
                        Manage users, courses, categories, enrollments, announcements, audit activity logs, analytics reports, and platform settings.
                    </p>
                </div>
            </div>
        </div>

        <!-- Live Platform Impact -->
        <div class="sb-card bg-navy text-white p-4 p-lg-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-5">
                    <h2 class="h4 text-white mb-2">Platform Overview</h2>
                    <p class="text-light opacity-75 small mb-0">
                        Live metrics recorded directly from the <?= e($siteName) ?> academic database.
                    </p>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3 text-center">
                        <div class="col-6 col-sm-3">
                            <div class="fs-3 fw-bold text-white"><?= (int) ($stats['courses'] ?? 0) ?></div>
                            <div class="small text-light opacity-75">Courses</div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="fs-3 fw-bold text-white"><?= (int) ($stats['teachers'] ?? 0) ?></div>
                            <div class="small text-light opacity-75">Teachers</div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="fs-3 fw-bold text-white"><?= (int) ($stats['students'] ?? 0) ?></div>
                            <div class="small text-light opacity-75">Students</div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="fs-3 fw-bold text-white"><?= (int) ($stats['materials'] ?? 0) ?></div>
                            <div class="small text-light opacity-75">Resources</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
