<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? APP_NAME . ' - ' . APP_TAGLINE) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg fixed-top sb-navbar">
    <div class="container">
        <a class="navbar-brand sb-brand" href="<?= e(url('/')) ?>">
            <span class="sb-brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span><?= e(APP_NAME) ?></span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="publicNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= is_active_route('/', true) ? 'active' : '' ?>" href="<?= e(url('/')) ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= is_active_route('/courses') ? 'active' : '' ?>" href="<?= e(url('/courses')) ?>">Courses</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= is_active_route('/teachers') ? 'active' : '' ?>" href="<?= e(url('/teachers')) ?>">Teachers</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= is_active_route('/announcements') ? 'active' : '' ?>" href="<?= e(url('/announcements')) ?>">Announcements</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= is_active_route('/about', true) ? 'active' : '' ?>" href="<?= e(url('/about')) ?>">About Us</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (!empty($authUser)): ?>
                    <a href="<?= e(url(Auth::dashboardPathForRole((string) $authUser['role']))) ?>" class="btn btn-forest btn-sm">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                    <form action="<?= e(url('/logout')) ?>" method="POST" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('/login')) ?>" class="btn btn-outline-forest btn-sm">Log In</a>
                    <a href="<?= e(url('/register')) ?>" class="btn btn-forest btn-sm">Get Started</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="sb-public-main">
    <?php if (!empty($flashMessages)): ?>
        <div class="container pt-3">
            <?php foreach ($flashMessages as $flash): ?>
                <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show shadow-sm border-0" role="alert" data-auto-dismiss="true">
                    <?= e($flash['message'] ?? '') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="sb-footer mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="sb-brand-mark bg-forest-soft"><i class="bi bi-mortarboard-fill"></i></span>
                    <span class="fs-5 fw-bold text-white"><?= e(APP_NAME) ?></span>
                </div>
                <p class="small mb-2"><?= e(APP_SUBTITLE) ?></p>
                <p class="small text-lime fw-semibold mb-0"><?= e(APP_TAGLINE) ?></p>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Explore</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="<?= e(url('/')) ?>">Home</a></li>
                    <li><a href="<?= e(url('/courses')) ?>">Course Catalog</a></li>
                    <li><a href="<?= e(url('/teachers')) ?>">Faculty &amp; Teachers</a></li>
                    <li><a href="<?= e(url('/announcements')) ?>">Announcements</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>Academic Access</h6>
                <ul class="list-unstyled d-grid gap-2">
                    <li><a href="<?= e(url('/about')) ?>">About StudyBridge</a></li>
                    <li><a href="<?= e(url('/login')) ?>">Student &amp; Faculty Login</a></li>
                    <li><a href="<?= e(url('/register')) ?>">Student Registration</a></li>
                    <li><a href="<?= e(url('/forgot-password')) ?>">Reset Password</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6>Platform Standards</h6>
                <p class="small mb-1"><i class="bi bi-shield-check me-2"></i>Role-Based Academic Access</p>
                <p class="small mb-1"><i class="bi bi-folder-check me-2"></i>Organized Course Materials</p>
                <p class="small mb-0"><i class="bi bi-graph-up-arrow me-2"></i>Assignment &amp; Progress Tracking</p>
            </div>
        </div>
        <hr class="border-secondary opacity-25 my-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
            <span><?= e(APP_TAGLINE) ?></span>
        </div>
    </div>
</footer>

<!-- Visitor Login Required Modal for Protected Material Downloads -->
<div class="modal fade" id="visitorAuthModal" tabindex="-1" aria-labelledby="visitorAuthModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="visitorAuthModalLabel">
                    <i class="bi bi-lock-fill text-forest me-2"></i>Account Required to Download
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="text-secondary mb-3">
                    To download <strong id="visitorModalMaterialTitle">this learning resource</strong>, enroll in courses, or submit assignments, please sign in or create a free student account.
                </p>
                <div class="d-grid gap-2">
                    <a href="<?= e(url('/login')) ?>" class="btn btn-forest">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Log In to My Account
                    </a>
                    <a href="<?= e(url('/register')) ?>" class="btn btn-outline-forest">
                        <i class="bi bi-person-plus me-1"></i> Create Student Account
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Global Confirmation Modal -->
<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-body p-4 text-center">
                <div class="mb-3 text-warning fs-1"><i class="bi bi-exclamation-circle"></i></div>
                <h6 class="fw-bold mb-2">Confirm Action</h6>
                <p class="text-secondary small mb-4" id="confirmActionMessage">Are you sure you want to proceed?</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3" id="confirmActionSubmitBtn">Confirm</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
<?php clear_old_input(); ?>