<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1">Notifications</h2>
        <p class="text-secondary small mb-0">Stay updated on course enrollments, graded coursework, and academic alerts.</p>
    </div>

    <?php if (!empty($notifications)): ?>
        <form action="<?= e(url('/student/notifications/read-all')) ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-forest btn-sm">
                <i class="bi bi-check2-all me-1"></i> Mark All as Read
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="sb-card p-4">
    <?php if (!empty($notifications)): ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifications as $item): ?>
                <?php
                $isUnread = (int) ($item['is_read'] ?? 0) === 0;
                $iconClass = match ($item['type'] ?? 'info') {
                    'grade'        => 'bi-award-fill text-success',
                    'assignment'   => 'bi-clipboard2-check-fill text-primary',
                    'announcement' => 'bi-megaphone-fill text-warning',
                    'success'      => 'bi-check-circle-fill text-success',
                    'warning'      => 'bi-exclamation-triangle-fill text-warning',
                    default        => 'bi-info-circle-fill text-secondary',
                };
                ?>
                <div class="list-group-item px-3 py-3 rounded-3 mb-2 border <?= $isUnread ? 'bg-forest-soft' : 'bg-white' ?>">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi <?= e($iconClass) ?> fs-4 mt-1"></i>
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-bold text-navy"><?= e($item['title']) ?></span>
                                    <?php if ($isUnread): ?>
                                        <span class="badge bg-success">New</span>
                                    <?php endif; ?>
                                </div>
                                <p class="small text-secondary mb-1"><?= e($item['message']) ?></p>
                                <small class="text-secondary">
                                    <i class="bi bi-clock me-1"></i><?= e(format_datetime($item['created_at'])) ?>
                                </small>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <?php if (!empty($item['related_url'])): ?>
                                <a href="<?= e(url($item['related_url'])) ?>" class="btn btn-forest btn-sm">
                                    Open
                                </a>
                            <?php endif; ?>

                            <?php if ($isUnread): ?>
                                <form action="<?= e(url('/student/notifications/' . (int) $item['id'] . '/read')) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                                        Mark Read
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-bell-slash"></i>
            <h3 class="h6 text-navy">No Notifications</h3>
            <p class="small mb-0">You are all caught up! New updates will appear here.</p>
        </div>
    <?php endif; ?>
</div>