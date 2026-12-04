<div class="row g-4">
    <!-- Publish Announcement Form -->
    <div class="col-lg-5">
        <div class="sb-card p-4">
            <h2 class="h5 mb-1">Publish Announcement</h2>
            <p class="text-secondary small mb-4">
                Notify enrolled students in a specific course or post a public academic notice.
            </p>

            <form action="<?= e(url('/teacher/announcements')) ?>" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="annTitle" class="form-label">Announcement Title</label>
                    <input type="text"
                           class="form-control"
                           id="annTitle"
                           name="title"
                           placeholder="e.g., Midterm Review Schedule"
                           required>
                </div>

                <div class="mb-3">
                    <label for="annAudience" class="form-label">Audience</label>
                    <select class="form-select" id="annAudience" name="audience">
                        <option value="course">Specific Course (Notifies Enrolled Students)</option>
                        <option value="students">All Students</option>
                        <option value="public">Public Notice Board</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="annCourse" class="form-label">Course <span class="text-secondary fw-normal">(Required when audience is Specific Course)</span></label>
                    <select class="form-select" id="annCourse" name="course_id">
                        <option value="0">Select Course...</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= (int) $course['id'] ?>">
                                <?= e($course['course_code']) ?> - <?= e($course['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="annContent" class="form-label">Message</label>
                    <textarea class="form-control"
                              id="annContent"
                              name="content"
                              rows="5"
                              placeholder="Write your announcement details..."
                              required></textarea>
                </div>

                <div class="mb-4 form-check">
                    <input class="form-check-input" type="checkbox" value="1" id="annPinned" name="is_pinned">
                    <label class="form-check-label small" for="annPinned">
                        Pin this announcement to the top
                    </label>
                </div>

                <button type="submit" class="btn btn-forest w-100">
                    <i class="bi bi-megaphone me-1"></i> Publish Announcement
                </button>
            </form>
        </div>
    </div>

    <!-- Teacher Announcements List -->
    <div class="col-lg-7">
        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0">My Published Announcements</h3>
                <span class="badge bg-light text-navy"><?= count($announcements) ?> Total</span>
            </div>

            <?php if (!empty($announcements)): ?>
                <div class="d-grid gap-3">
                    <?php foreach ($announcements as $item): ?>
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <?php if ((int) $item['is_pinned'] === 1): ?>
                                        <span class="sb-badge-soft bg-lime-soft">Pinned</span>
                                    <?php endif; ?>
                                    <span class="sb-badge-soft bg-forest-soft text-capitalize">
                                        <?= e(str_replace('_', ' ', (string) $item['audience'])) ?>
                                    </span>
                                    <?php if (!empty($item['course_code'])): ?>
                                        <span class="badge bg-navy text-white"><?= e($item['course_code']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <form action="<?= e(url('/teacher/announcements/' . (int) $item['id'] . '/delete')) ?>"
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
                            <small class="text-secondary">
                                <i class="bi bi-calendar3 me-1"></i><?= e(format_datetime($item['published_at'])) ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="sb-empty-state">
                    <i class="bi bi-megaphone"></i>
                    <p class="small mb-0">You have not published any announcements yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>