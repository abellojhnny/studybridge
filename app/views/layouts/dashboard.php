<?php
$userRole = (string) ($authUser['role'] ?? 'student');
$firstName = (string) ($authUser['first_name'] ?? 'User');
$lastName = (string) ($authUser['last_name'] ?? '');
$fullName = trim($firstName . ' ' . $lastName);
$initials = strtoupper(substr($firstName, 0, 1) . substr($lastName !== '' ? $lastName : $firstName, 0, 1));
$unreadNotificationsCount = (int) ($unreadNotificationsCount ?? 0);

$sidebarMenus = [
    'student' => [
        ['label' => 'Learning', 'items' => [
            ['path' => '/student/dashboard', 'icon' => 'bi-grid-1x2-fill', 'text' => 'Overview', 'exact' => true],
            ['path' => '/student/courses', 'icon' => 'bi-journal-bookmark-fill', 'text' => 'My Courses', 'exact' => false],
            ['path' => '/student/browse', 'icon' => 'bi-compass-fill', 'text' => 'Browse Courses', 'exact' => false],
            ['path' => '/student/materials', 'icon' => 'bi-file-earmark-arrow-down-fill', 'text' => 'Learning Materials', 'exact' => false],
        ]],
        ['label' => 'Academics', 'items' => [
            ['path' => '/student/assignments', 'icon' => 'bi-clipboard2-check-fill', 'text' => 'Assignments', 'exact' => false],
            ['path' => '/student/submissions', 'icon' => 'bi-upload', 'text' => 'My Submissions', 'exact' => false],
            ['path' => '/student/grades', 'icon' => 'bi-award-fill', 'text' => 'Grades & Feedback', 'exact' => false],
        ]],
        ['label' => 'Account', 'items' => [
            ['path' => '/student/notifications', 'icon' => 'bi-bell-fill', 'text' => 'Notifications', 'exact' => false],
            ['path' => '/student/profile', 'icon' => 'bi-person-badge-fill', 'text' => 'My Profile', 'exact' => false],
            ['path' => '/student/settings', 'icon' => 'bi-gear-fill', 'text' => 'Account Settings', 'exact' => false],
        ]],
    ],
    'teacher' => [
        ['label' => 'Teaching', 'items' => [
            ['path' => '/teacher/dashboard', 'icon' => 'bi-grid-1x2-fill', 'text' => 'Overview', 'exact' => true],
            ['path' => '/teacher/courses', 'icon' => 'bi-journals', 'text' => 'My Courses', 'exact' => true],
            ['path' => '/teacher/courses/create', 'icon' => 'bi-plus-square-fill', 'text' => 'Create Course', 'exact' => true],
            ['path' => '/teacher/lessons', 'icon' => 'bi-collection-play-fill', 'text' => 'Manage Lessons', 'exact' => false],
            ['path' => '/teacher/materials', 'icon' => 'bi-cloud-arrow-up-fill', 'text' => 'Upload Materials', 'exact' => false],
        ]],
        ['label' => 'Evaluation', 'items' => [
            ['path' => '/teacher/assignments', 'icon' => 'bi-card-checklist', 'text' => 'Assignments', 'exact' => false],
            ['path' => '/teacher/submissions', 'icon' => 'bi-inbox-fill', 'text' => 'Student Submissions', 'exact' => false],
            ['path' => '/teacher/students', 'icon' => 'bi-people-fill', 'text' => 'Enrolled Students', 'exact' => false],
            ['path' => '/teacher/grades', 'icon' => 'bi-bar-chart-line-fill', 'text' => 'Grades & Feedback', 'exact' => false],
        ]],
        ['label' => 'Communication', 'items' => [
            ['path' => '/teacher/announcements', 'icon' => 'bi-megaphone-fill', 'text' => 'Announcements', 'exact' => false],
            ['path' => '/teacher/profile', 'icon' => 'bi-person-gear', 'text' => 'Profile Settings', 'exact' => false],
        ]],
    ],
    'admin' => [
        ['label' => 'Overview', 'items' => [
            ['path' => '/admin/dashboard', 'icon' => 'bi-speedometer2', 'text' => 'Dashboard', 'exact' => true],
            ['path' => '/admin/reports', 'icon' => 'bi-graph-up', 'text' => 'Reports & Analytics', 'exact' => false],
        ]],
        ['label' => 'User Management', 'items' => [
            ['path' => '/admin/users', 'icon' => 'bi-people-fill', 'text' => 'All Users', 'exact' => false],
            ['path' => '/admin/students', 'icon' => 'bi-mortarboard-fill', 'text' => 'Students', 'exact' => false],
            ['path' => '/admin/teachers', 'icon' => 'bi-person-workspace', 'text' => 'Teachers', 'exact' => false],
        ]],
        ['label' => 'Academic Content', 'items' => [
            ['path' => '/admin/courses', 'icon' => 'bi-journal-richtext', 'text' => 'Courses', 'exact' => false],
            ['path' => '/admin/categories', 'icon' => 'bi-tags-fill', 'text' => 'Categories', 'exact' => false],
            ['path' => '/admin/materials', 'icon' => 'bi-folder2-open', 'text' => 'Learning Materials', 'exact' => false],
            ['path' => '/admin/assignments', 'icon' => 'bi-clipboard-data-fill', 'text' => 'Assignments', 'exact' => false],
            ['path' => '/admin/enrollments', 'icon' => 'bi-card-list', 'text' => 'Enrollments', 'exact' => false],
        ]],
        ['label' => 'Platform', 'items' => [
            ['path' => '/admin/announcements', 'icon' => 'bi-megaphone-fill', 'text' => 'Announcements', 'exact' => false],
            ['path' => '/admin/logs', 'icon' => 'bi-shield-lock-fill', 'text' => 'Activity Logs', 'exact' => false],
            ['path' => '/admin/settings', 'icon' => 'bi-sliders', 'text' => 'System Settings', 'exact' => false],
        ]],
    ],
];

$roleMenu = $sidebarMenus[$userRole] ?? $sidebarMenus['student'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? APP_NAME . ' Dashboard') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
</head>
<body class="sb-dashboard-body">

<div class="sb-sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sb-sidebar" id="dashboardSidebar">
    <a href="<?= e(url(Auth::dashboardPathForRole($userRole))) ?>" class="sb-sidebar-brand text-decoration-none">
        <span class="sb-brand-mark bg-lime-soft"><i class="bi bi-mortarboard-fill"></i></span>
        <div>
            <div class="lh-1"><?= e(APP_NAME) ?></div>
            <small class="text-secondary fw-normal" style="font-size: 0.7rem;"><?= e(ucfirst($userRole)) ?> Portal</small>
        </div>
    </a>

    <nav class="sb-sidebar-nav">
        <?php foreach ($roleMenu as $group): ?>
            <div class="sb-sidebar-label"><?= e($group['label']) ?></div>
            <?php foreach ($group['items'] as $item): ?>
                <a href="<?= e(url($item['path'])) ?>"
                   class="sb-sidebar-link <?= is_active_route($item['path'], $item['exact']) ? 'active' : '' ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['text']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="sb-sidebar-label">Public Portal</div>
        <a href="<?= e(url('/')) ?>" class="sb-sidebar-link">
            <i class="bi bi-globe"></i>
            <span>Public Website</span>
        </a>
    </nav>

    <div class="p-3 border-top border-secondary border-opacity-25">
        <form action="<?= e(url('/logout')) ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Sign Out
            </button>
        </form>
    </div>
</aside>

<header class="sb-topbar">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-light btn-sm d-lg-none" id="sidebarToggle" aria-label="Toggle Menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div>
            <h1 class="h6 mb-0 fw-bold"><?= e($headerTitle ?? 'Dashboard') ?></h1>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <?php if ($userRole === 'student'): ?>
            <a href="<?= e(url('/student/notifications')) ?>" class="btn btn-light btn-sm position-relative" title="Notifications">
                <i class="bi bi-bell"></i>
                <?php if ($unreadNotificationsCount > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success">
                        <?= $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <div class="dropdown">
            <button class="btn btn-light btn-sm d-flex align-items-center gap-2 dropdown-toggle border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="sb-avatar" style="width:32px;height:32px;font-size:0.75rem;"><?= e($initials) ?></span>
                <span class="d-none d-md-inline fw-semibold text-navy"><?= e($fullName) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-bold small"><?= e($fullName) ?></div>
                    <div class="text-secondary" style="font-size:0.75rem;"><?= e($authUser['email'] ?? '') ?></div>
                </li>
                <?php if ($userRole === 'student'): ?>
                    <li><a class="dropdown-item small" href="<?= e(url('/student/profile')) ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                    <li><a class="dropdown-item small" href="<?= e(url('/student/settings')) ?>"><i class="bi bi-gear me-2"></i>Settings</a></li>
                <?php elseif ($userRole === 'teacher'): ?>
                    <li><a class="dropdown-item small" href="<?= e(url('/teacher/profile')) ?>"><i class="bi bi-person me-2"></i>Profile Settings</a></li>
                <?php elseif ($userRole === 'admin'): ?>
                    <li><a class="dropdown-item small" href="<?= e(url('/admin/settings')) ?>"><i class="bi bi-sliders me-2"></i>System Settings</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="<?= e(url('/logout')) ?>" method="POST" class="px-2">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item small text-danger rounded">
                            <i class="bi bi-box-arrow-right me-2"></i>Log Out
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<main class="sb-dashboard-main">
    <?php if (!empty($flashMessages)): ?>
        <?php foreach ($flashMessages as $flash): ?>
            <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show shadow-sm border-0 mb-3" role="alert" data-auto-dismiss="true">
                <?= e($flash['message'] ?? '') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?= $content ?>
</main>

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