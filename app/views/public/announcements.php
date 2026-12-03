<!-- Page Header -->
<section class="bg-navy text-white py-5">
    <div class="container">
        <span class="sb-hero-badge"><i class="bi bi-megaphone-fill"></i> Notice Board</span>
        <h1 class="text-white fw-bold mb-2">Public Announcements</h1>
        <p class="text-light opacity-75 mb-0">
            Stay informed with academic schedules, platform notices, and official campus updates.
        </p>
    </div>
</section>

<!-- Announcements Feed -->
<section class="py-5">
    <div class="container">
        <?php if (!empty($announcements)): ?>
            <div class="row g-4">
                <?php foreach ($announcements as $item): ?>
                    <div class="col-12">
                        <article class="sb-card p-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <?php if ((int) ($item['is_pinned'] ?? 0) === 1): ?>
                                        <span class="sb-badge-soft bg-lime-soft">
                                            <i class="bi bi-pin-angle-fill"></i> Pinned
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!empty($item['course_title'])): ?>
                                        <a href="<?= e(url('/courses/' . $item['course_slug'])) ?>" class="sb-badge-soft bg-forest-soft text-decoration-none">
                                            <i class="bi bi-journal-bookmark"></i> <?= e($item['course_title']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="sb-badge-soft bg-light text-navy">Platform Notice</span>
                                    <?php endif; ?>
                                </div>

                                <small class="text-secondary">
                                    <i class="bi bi-calendar3 me-1"></i><?= e(format_datetime($item['published_at'])) ?>
                                </small>
                            </div>

                            <h2 class="h5 mb-2"><?= e($item['title']) ?></h2>
                            <p class="text-secondary mb-3"><?= nl2br(e($item['content'])) ?></p>

                            <div class="small text-secondary pt-2 border-top">
                                <i class="bi bi-person-circle me-1"></i>
                                Posted by:
                                <strong class="text-navy">
                                    <?= e(trim(($item['author_first_name'] ?? 'Admin') . ' ' . ($item['author_last_name'] ?? ''))) ?>
                                </strong>
                                <span class="text-capitalize">(<?= e($item['author_role'] ?? 'staff') ?>)</span>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
                <nav class="mt-4" aria-label="Announcements pagination">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(url('/announcements?page=' . ($pagination['current_page'] - 1))) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(url('/announcements?page=' . $p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(url('/announcements?page=' . ($pagination['current_page'] + 1))) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="sb-card sb-empty-state">
                <i class="bi bi-megaphone"></i>
                <h2 class="h6 text-navy">No Public Announcements Yet</h2>
                <p class="small mb-0">Official updates posted by administrators or teachers will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</section>