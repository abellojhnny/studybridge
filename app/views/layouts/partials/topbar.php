<?php
$userRole = (string) ($authUser['role'] ?? 'student');
$firstName = (string) ($authUser['first_name'] ?? 'User');
$lastName = (string) ($authUser['last_name'] ?? '');
$fullName = trim($firstName . ' ' . $lastName);
$initials = strtoupper(substr($firstName, 0, 1) . substr($lastName !== '' ? $lastName : $firstName, 0, 1));
$unreadNotificationsCount = (int) ($unreadNotificationsCount ?? 0);

$topbarAvatarUrl = FileUpload::profileImageUrl(
    $authUser['avatar_path'] ?? null,
    isset($authUser['id']) ? (int) $authUser['id'] : null
);

$searchRoute = match ($userRole) {
    'admin'   => '/admin/users',
    'teacher' => '/courses',
    default   => '/student/browse',
};

$searchPlaceholder = match ($userRole) {
    'admin'   => 'Search users, emails, IDs...',
    'teacher' => 'Search courses or resources...',
    default   => 'Search courses or materials...',
};

$notifRoute = match ($userRole) {
    'admin'   => '/admin/announcements',
    'teacher' => '/teacher/submissions',
    default   => '/student/notifications',
};

$profileRoute = match ($userRole) {
    'admin'   => '/admin/profile',
    'teacher' => '/teacher/profile',
    default   => '/student/profile',
};
?>

<header class="sb-topbar">
    <div class="d-flex align-items-center gap-3 min-width-0">
        <button type="button"
                class="sb-icon-btn d-lg-none"
                id="sidebarToggle"
                aria-label="Open menu">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div class="sb-topbar-title">
            <h1 class="h6 mb-0 fw-semibold text-primary-ink"><?= e($headerTitle ?? 'Dashboard') ?></h1>
            <?php if (!empty($headerSubtitle)): ?>
                <div class="small text-muted-ink"><?= e($headerSubtitle) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3">
        <form action="<?= e(url($searchRoute)) ?>" method="GET" class="sb-topbar-search">
            <input type="text"
                   name="q"
                   value="<?= e((string) ($_GET['q'] ?? '')) ?>"
                   placeholder="<?= e($searchPlaceholder) ?>"
                   aria-label="Search">
            <button type="submit" class="sb-topbar-search-btn" aria-label="Submit search">
                <i class="bi bi-search"></i>
            </button>
        </form>

        <button type="button"
                class="sb-icon-btn sb-theme-toggle"
                id="themeToggle"
                aria-label="Switch to dark mode"
                aria-pressed="false"
                title="Switch to dark mode">
            <i class="bi bi-moon-stars" aria-hidden="true"></i>
        </button>

        <a href="<?= e(url($notifRoute)) ?>" class="sb-icon-btn" title="Notifications">
            <i class="bi bi-bell"></i>
            <?php if ($userRole === 'student' && $unreadNotificationsCount > 0): ?>
                <span class="sb-notif-dot">
                    <?= $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount ?>
                </span>
            <?php endif; ?>
        </a>

        <div class="dropdown">
            <button class="sb-profile-pill dropdown-toggle border-1"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <?php if ($topbarAvatarUrl !== null): ?>
                    <img src="<?= e($topbarAvatarUrl) ?>" alt="<?= e($fullName) ?>" class="sb-avatar sb-avatar-sm">
                <?php else: ?>
                    <span class="sb-avatar sb-avatar-sm"><?= e($initials) ?></span>
                <?php endif; ?>
                <div class="d-none d-md-block text-start lh-sm">
                    <div class="small fw-semibold text-primary-ink"><?= e($fullName) ?></div>
                    <div class="sb-role-subtext text-capitalize"><?= e($userRole) ?></div>
                </div>
            </button>

            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold small text-primary-ink"><?= e($fullName) ?></div>
                    <div class="text-muted-ink sb-dropdown-email"><?= e($authUser['email'] ?? '') ?></div>
                </li>
                <li>
                    <a class="dropdown-item small" href="<?= e(url($profileRoute)) ?>">
                        <i class="bi bi-person me-2"></i>Profile
                    </a>
                </li>
                <?php if ($userRole === 'student'): ?>
                    <li>
                        <a class="dropdown-item small" href="<?= e(url('/student/settings')) ?>">
                            <i class="bi bi-gear me-2"></i>Settings
                        </a>
                    </li>
                <?php elseif ($userRole === 'admin'): ?>
                    <li>
                        <a class="dropdown-item small" href="<?= e(url('/admin/settings')) ?>">
                            <i class="bi bi-sliders me-2"></i>System Settings
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a class="dropdown-item small" href="<?= e(url('/')) ?>">
                        <i class="bi bi-globe me-2"></i>Public Website
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="<?= e(url('/logout')) ?>" method="POST" class="px-2">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item small text-danger rounded">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>