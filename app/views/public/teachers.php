<!-- Page Header -->
<section class="sb-hero py-5">
    <div class="container">
        <span class="sb-hero-badge"><i class="bi bi-person-workspace"></i> Academic Faculty</span>
        <h1 class="sb-hero-title fw-bold mb-2">Meet Our Teachers &amp; Instructors</h1>
        <p class="text-light opacity-75 mb-0">
            Dedicated educators authoring courses, curating study resources, and mentoring students on <?= e(APP_NAME) ?> AI.
        </p>
    </div>
</section>

<!-- Teachers Directory -->
<section class="py-5">
    <div class="container">
        <?php if (!empty($teachers)): ?>
            <div class="row g-4">
                <?php foreach ($teachers as $teacher): ?>
                    <?php
                    $firstName = (string) ($teacher['first_name'] ?? 'Teacher');
                    $lastName = (string) ($teacher['last_name'] ?? '');
                    $fullName = trim($firstName . ' ' . $lastName);
                    $initials = strtoupper(substr($firstName, 0, 1) . substr($lastName !== '' ? $lastName : $firstName, 0, 1));
                    $teacherAvatarUrl = FileUpload::profileImageUrl(
                        $teacher['avatar_path'] ?? null,
                        isset($teacher['id']) ? (int) $teacher['id'] : null
                    );
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="sb-card sb-card-hover p-4 h-100 d-flex flex-column">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if ($teacherAvatarUrl !== null): ?>
                                    <img src="<?= e($teacherAvatarUrl) ?>"
                                         alt="<?= e($fullName) ?>"
                                         class="sb-avatar sb-avatar-lg">
                                <?php else: ?>
                                    <span class="sb-avatar sb-avatar-lg"><?= e($initials) ?></span>
                                <?php endif; ?>
                                <div>
                                    <h2 class="h6 mb-1"><?= e($fullName) ?></h2>
                                    <div class="small text-sb-green fw-medium">
                                        <?= e($teacher['department'] ?: 'Academic Faculty') ?>
                                    </div>
                                </div>
                            </div>

                            <p class="text-muted-ink small flex-grow-1 mb-3">
                                <?= e(!empty($teacher['bio']) ? $teacher['bio'] : 'Course instructor and academic mentor on ' . APP_NAME . ' AI.') ?>
                            </p>

                            <div class="d-flex align-items-center justify-content-between pt-3 border-top small">
                                <span class="sb-badge-soft bg-sb-green-soft">
                                    <i class="bi bi-journal-bookmark"></i>
                                    <?= (int) ($teacher['published_courses_count'] ?? 0) ?> Published Courses
                                </span>
                                <a href="<?= e(url('/courses')) ?>" class="fw-medium">
                                    View Courses <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="sb-card sb-empty-state">
                <i class="bi bi-people"></i>
                <h2 class="h6 text-primary-ink">No Teacher Profiles Available Yet</h2>
                <p class="small mb-0">Active faculty accounts added by the administrator will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</section>