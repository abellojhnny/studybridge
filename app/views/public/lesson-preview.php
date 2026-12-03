<!-- Lesson Header -->
<section class="bg-navy text-white py-4">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= e(url('/courses')) ?>" class="text-light opacity-75">Courses</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="text-light opacity-75"><?= e($course['title']) ?></a></li>
                <li class="breadcrumb-item active text-white" aria-current="page"><?= e($lesson['title']) ?></li>
            </ol>
        </nav>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <span class="sb-badge-soft bg-lime-soft mb-2">
                    <?= (int) $lesson['is_preview'] === 1 ? 'Public Lesson Preview' : 'Course Lesson' ?>
                </span>
                <h1 class="h3 text-white fw-bold mb-1"><?= e($lesson['title']) ?></h1>
                <?php if (!empty($lesson['module_category'])): ?>
                    <small class="text-light opacity-75">
                        <i class="bi bi-folder2 me-1"></i>Module: <?= e($lesson['module_category']) ?>
                    </small>
                <?php endif; ?>
            </div>
            <div>
                <a href="<?= e(url('/courses/' . $course['slug'])) ?>" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Course
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Lesson Content & Curriculum -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="sb-card p-4 p-lg-5">
                    <?php if (!empty(trim((string) ($lesson['content'] ?? '')))): ?>
                        <div class="text-navy">
                            <?= nl2br(e($lesson['content'])) ?>
                        </div>
                    <?php else: ?>
                        <div class="sb-empty-state py-4">
                            <i class="bi bi-file-text"></i>
                            <p class="mb-0">Lesson reading notes have not been added yet.</p>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($authUser) && !$isEnrolled): ?>
                        <hr class="my-4">
                        <div class="p-4 rounded-3 bg-forest-soft d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <div>
                                <h2 class="h6 fw-bold mb-1">Want full access to all lessons and downloads?</h2>
                                <p class="small mb-0">Sign in or register as a student to enroll in <?= e($course['title']) ?>.</p>
                            </div>
                            <div class="d-flex gap-2 flex-shrink-0">
                                <a href="<?= e(url('/login')) ?>" class="btn btn-forest btn-sm">Log In</a>
                                <a href="<?= e(url('/register')) ?>" class="btn btn-outline-forest btn-sm">Register</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="sb-card p-4">
                    <h2 class="h6 text-uppercase text-secondary mb-3">Course Curriculum</h2>
                    <div class="list-group list-group-flush">
                        <?php foreach ($allLessons as $idx => $item): ?>
                            <?php
                            $isCurrent = ((int) $item['id'] === (int) $lesson['id']);
                            $itemAllowed = ((int) $item['is_preview'] === 1) || $isEnrolled
                                || (!empty($authUser) && in_array($authUser['role'], ['admin', 'teacher'], true));
                            ?>
                            <?php if ($itemAllowed): ?>
                                <a href="<?= e(url('/courses/' . $course['slug'] . '/lesson/' . $item['slug'])) ?>"
                                   class="list-group-item list-group-item-action px-2 py-2 rounded border-0 mb-1 <?= $isCurrent ? 'bg-forest-soft fw-bold' : '' ?>">
                                    <div class="d-flex justify-content-between align-items-center small">
                                        <span><?= $idx + 1 ?>. <?= e($item['title']) ?></span>
                                        <?php if ((int) $item['is_preview'] === 1): ?>
                                            <span class="badge bg-light text-forest">Preview</span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php else: ?>
                                <div class="list-group-item px-2 py-2 border-0 text-secondary small d-flex justify-content-between align-items-center">
                                    <span><?= $idx + 1 ?>. <?= e($item['title']) ?></span>
                                    <i class="bi bi-lock-fill"></i>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>