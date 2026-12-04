<div class="row g-4">
    <!-- Publish Platform Announcement -->
    <div class="col-lg-5">
        <div class="sb-card p-4">
            <h2 class="h5 mb-1">Publish Platform Announcement</h2>
            <p class="text-secondary small mb-4">
                Broadcast official notices to visitors, students, teachers, or all platform accounts.
            </p>

            <form action="<?= e(url('/admin/announcements')) ?>" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="adminAnnTitle" class="form-label">Announcement Title</label>
                    <input type="text"
                           class="form-control"
                           id="adminAnnTitle"
                           name="title"
                           placeholder="e.g., Academic Semester Enrollment Schedule"
                           required>
                </div>

                <div class="mb-3">
                    <label for="adminAnnAudience" class="form-label">Target Audience</label>
                    <select class="form-select" id="adminAnnAudience" name="audience">
                        <option value="public">Public (Visible to Visitors &amp; All Users)</option>
                        <option value="all_users">All Logged-In Users</option>
                        <option value="students">Students Only</option>
                        <option value="teachers">Teachers Only</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="adminAnnContent" class="form-label">Announcement Message</label>
                    <textarea class="form-control"
                              id="adminAnnContent"
                              name="content"
                              rows="5"
                              placeholder="Enter announcement details..."
                              required></textarea>
                </div>

                <div class="mb-2 form-check">
                    <input class="form-check-input" type="checkbox" value="1" id="adminAnnPinned" name="is_pinned">
                    <label class="form-check-label small" for="adminAnnPinned">
                        Pin this announcement to the top
                    </label>
                </div>

                <div class="mb-4 form-check">
                    <input class="form-check-input" type="checkbox" value="1" id="adminAnnNotif" name="broadcast_notification" checked>
                    <label class="form-check-label small" for="adminAnnNotif">
                        Also send in-app notifications to matching active users
                    </label>
                </div>

                <button type="submit" class="btn btn-forest w-100">
                    <i class="bi bi-megaphone me-1"></i> Publish Announcement
                </button>
            </form>
        </div>
    </div>

    <!-- All Announcements List -->
    <div class="col-lg-7">
        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">All Platform Announcements</h3>
                <span class="badge bg-light text-navy"><?= count($announcements) ?> Records</span>
            </div>

            <?php if (!empty($announcements)): ?>
                <div class="d-grid gap-3">
                    <?php foreach ($announcements as $item): ?>
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <?php if ((int) ($item['is_pinned'] ?? 0) === 1): ?>
                                        <span class="sb-badge-soft bg-lime-soft">Pinned</span>
                                    <?php endif; ?>
                                    <span class="sb-badge-soft bg-forest-soft text-capitalize">
                                        <?= e(str_replace('_', ' ', (string) $item['audience'])) ?>
                                    </span>
                                    <?php if (!empty($item['course_code'])): ?>
                                        <span class="badge bg-navy text-white"><?= e($item['course_code']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <form action="<?= e(url('/admin/announcements/' . (int) $item['id'] . '/delete')) ?>"
                                      method="POST"
                                      data-confirm="Delete announcement '<?= e($item['title']) ?>'?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>

                            <h4 class="h6 mb-1"><?= e($item['title']) ?></h4>
                            <p class="small text-secondary mb-2"><?= nl2br(e($item['content'])) ?></p>

                            <div class="d-flex flex-wrap justify-content-between small text-secondary pt-2 border-top">
                                <span>
                                    By: <?= e(trim(($item['author_first_name'] ?? 'Admin') . ' ' . ($item['author_last_name'] ?? ''))) ?>
                                    (<?= e($item['author_role'] ?? 'staff') ?>)
                                </span>
                                <span><?= e(format_datetime($item['published_at'])) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state">
                    <i class="bi bi-megaphone"></i>
                    <p class="small mb-0">No announcements have been published yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>