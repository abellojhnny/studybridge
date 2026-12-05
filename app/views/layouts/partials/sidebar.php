<?php
$userRole = (string) ($authUser['role'] ?? 'student');

$sidebarMenus = [
    'student' => [
        ['label' => 'Academic', 'items' => [
            ['path' => '/student/dashboard', 'icon' => 'bi-grid-1x2', 'text' => 'Dashboard', 'exact' => true],
            ['path' => '/student/browse', 'icon' => 'bi-compass', 'text' => 'Courses', 'exact' => false],
            ['path' => '/student/courses', 'icon' => 'bi-journal-bookmark', 'text' => 'My Enrollments', 'exact' => false],
            ['path' => '/student/materials', 'icon' => 'bi-folder2-open', 'text' => 'Learning Materials', 'exact' => false],
            ['path' => '/student/assignments', 'icon' => 'bi-clipboard2-check', 'text' => 'Assignments', 'exact' => false],
            ['path' => '/student/submissions', 'icon' => 'bi-cloud-arrow-up', 'text' => 'Submissions', 'exact' => false],
            ['path' => '/student/grades', 'icon' => 'bi-award', 'text' => 'Grades', 'exact' => false],
            ['path' => '/student/notifications', 'icon' => 'bi-bell', 'text' => 'Notifications', 'exact' => false],
        ]],
        ['label' => 'Account', 'items' => [
            ['path' => '/student/profile', 'icon' => 'bi-person-circle', 'text' => 'Profile', 'exact' => false],
            ['path' => '/student/settings', 'icon' => 'bi-gear', 'text' => 'Settings', 'exact' => false],
        ]],
    ],
    'teacher' => [
        ['label' => 'Teaching', 'items' => [
            ['path' => '/teacher/dashboard', 'icon' => 'bi-grid-1x2', 'text' => 'Dashboard', 'exact' => true],
            ['path' => '/teacher/courses', 'icon' => 'bi-journals', 'text' => 'Courses', 'exact' => true],
            ['path' => '/teacher/courses/create', 'icon' => 'bi-plus-square', 'text' => 'Create Course', 'exact' => true],
            ['path' => '/teacher/lessons', 'icon' => 'bi-collection-play', 'text' => 'Lessons', 'exact' => false],
            ['path' => '/teacher/materials', 'icon' => 'bi-folder2-open', 'text' => 'Learning Materials', 'exact' => false],
            ['path' => '/teacher/assignments', 'icon' => 'bi-clipboard2-check', 'text' => 'Assignments', 'exact' => false],
            ['path' => '/teacher/submissions', 'icon' => 'bi-inbox', 'text' => 'Submissions', 'exact' => false],
            ['path' => '/teacher/students', 'icon' => 'bi-people', 'text' => 'My Enrollments', 'exact' => false],
            ['path' => '/teacher/grades', 'icon' => 'bi-bar-chart-line', 'text' => 'Grades', 'exact' => false],
            ['path' => '/teacher/announcements', 'icon' => 'bi-megaphone', 'text' => 'Reports & Notices', 'exact' => false],
        ]],
        ['label' => 'Account', 'items' => [
            ['path' => '/teacher/profile', 'icon' => 'bi-person-circle', 'text' => 'Profile', 'exact' => false],
        ]],
    ],
    'admin' => [
        ['label' => 'Overview', 'items' => [
            ['path' => '/admin/dashboard', 'icon' => 'bi-grid-1x2', 'text' => 'Dashboard', 'exact' => true],
            ['path' => '/admin/reports', 'icon' => 'bi-bar-chart-line', 'text' => 'Reports', 'exact' => false],
        ]],
        ['label' => 'Management', 'items' => [
            ['path' => '/admin/courses', 'icon' => 'bi-journals', 'text' => 'Courses', 'exact' => false],
            ['path' => '/admin/categories', 'icon' => 'bi-tags', 'text' => 'Categories', 'exact' => false],
            ['path' => '/admin/materials', 'icon' => 'bi-folder2-open', 'text' => 'Learning Materials', 'exact' => false],
            ['path' => '/admin/assignments', 'icon' => 'bi-clipboard2-check', 'text' => 'Assignments', 'exact' => false],
            ['path' => '/admin/enrollments', 'icon' => 'bi-card-checklist', 'text' => 'My Enrollments', 'exact' => false],
            ['path' => '/admin/users', 'icon' => 'bi-people', 'text' => 'Users', 'exact' => false],
            ['path' => '/admin/students', 'icon' => 'bi-mortarboard', 'text' => 'Students', 'exact' => false],
            ['path' => '/admin/teachers', 'icon' => 'bi-person-workspace', 'text' => 'Teachers', 'exact' => false],
            ['path' => '/admin/announcements', 'icon' => 'bi-bell', 'text' => 'Notifications', 'exact' => false],
            ['path' => '/admin/logs', 'icon' => 'bi-shield-check', 'text' => 'Activity Logs', 'exact' => false],
        ]],
        ['label' => 'Account', 'items' => [
            ['path' => '/admin/settings', 'icon' => 'bi-gear', 'text' => 'Settings', 'exact' => false],
            ['path' => '/admin/profile', 'icon' => 'bi-person-circle', 'text' => 'Profile', 'exact' => false],
        ]],
    ],
];

$roleMenu = $sidebarMenus[$userRole] ?? $sidebarMenus['student'];
?>

<div class="sb-sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sb-sidebar" id="dashboardSidebar" aria-label="Sidebar Navigation">
    <div class="sb-sidebar-header">
        <a href="<?= e(url(Auth::dashboardPathForRole($userRole))) ?>" class="sb-sidebar-brand text-decoration-none">
            <span class="sb-brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <div class="sb-brand-text">
                <div class="lh-1"><?= e($siteName) ?></div>
                <div class="sb-role-subtext"><?= e(ucfirst($userRole)) ?> Portal</div>
            </div>
        </a>
        <button type="button"
                class="sb-collapse-btn d-none d-lg-inline-flex"
                id="sidebarCollapseBtn"
                title="Collapse or expand sidebar"
                aria-label="Collapse or expand sidebar">
            <i class="bi bi-chevron-left"></i>
        </button>
    </div>

    <nav class="sb-sidebar-nav">
        <?php foreach ($roleMenu as $group): ?>
            <div class="sb-sidebar-label"><?= e($group['label']) ?></div>
            <?php foreach ($group['items'] as $item): ?>
                <a href="<?= e(url($item['path'])) ?>"
                   title="<?= e($item['text']) ?>"
                   aria-label="<?= e($item['text']) ?>"
                   class="sb-sidebar-link <?= is_active_route($item['path'], $item['exact']) ? 'active' : '' ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span class="sb-sidebar-text"><?= e($item['text']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="sb-sidebar-label">Portal</div>
        <a href="<?= e(url('/')) ?>" title="Public Catalog" aria-label="Public Catalog" class="sb-sidebar-link">
            <i class="bi bi-globe"></i>
            <span class="sb-sidebar-text">Public Catalog</span>
        </a>
    </nav>

    <div class="sb-sidebar-footer">
        <form action="<?= e(url('/logout')) ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="sb-logout-btn" title="Logout" aria-label="Logout">
                <i class="bi bi-box-arrow-right"></i>
                <span class="sb-sidebar-text">Logout</span>
            </button>
        </form>
    </div>
</aside>
