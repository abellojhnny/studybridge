<!-- Course Header -->
<section class="bg-navy text-white py-5" style="background-image: linear-gradient(90deg, rgba(20,35,52,.94), rgba(20,35,52,.68)), url('<?= e(CourseCover::imageUrl($course)) ?>'); background-size: cover; background-position: center;">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>" class="text-light opacity-75">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('/courses')) ?>" class="text-light opacity-75">Courses</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page"><?= e($course['course_code']) ?></li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="sb-badge-soft bg-lime-soft"><?= e($course['category_name']) ?></span>
                    <span class="badge bg-dark border border-secondary"><?= e($course['course_code']) ?></span>
                </div>
                <h1 class="text-white fw-bold mb-3"><?= e($course['title']) ?></h1>
                <p class="text-light opacity-75 mb-4"><?= e($course['short_description']) ?></p>

                <div class="d-flex flex-wrap gap-4 small text-light opacity-75">
                    <span>
                        <i class="bi bi-person-badge me-1"></i>
                        Instructor: <strong class="text-white"><?= e(trim(($course['teacher_first_name'] ?? '') . ' ' . ($course['teacher_last_name'] ?? ''))) ?></strong>
                    </span>
                    <span>
                        <i class="bi bi-collection-play me-1"></i>
                        <?= (int) ($course['lessons_count'] ?? 0) ?> Lessons
                    </span>
                    <span>
                        <i class="bi bi-file-earmark-text me-1"></i>
                        <?= (int) ($course['materials_count'] ?? 0) ?> Resources
                    </span>
                    <span>
                        <i class="bi bi-people me-1"></i>
                        <?= (int) ($course['students_count'] ?? 0) ?> Enrolled
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Course Body -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Main Column -->
            <div class="col-lg-8">
                <!-- Description -->
                <div class="sb-card p-4 mb-4">
                    <h2 class="h5 mb-3">Course Overview</h2>
                    <p class="text-secondary mb-0"><?= nl2br(e($course['description'])) ?></p>
                </div>

                <!-- Lessons / Curriculum -->
                <div class="sb-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Course Lessons &amp; Syllabus</h2>
                        <span class="badge bg-light text-navy"><?= count($lessons) ?> Lessons</span>
                    </div>

                    <?php if (!empty($lessons)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($lessons as $index => $lesson): ?>
                                <?php
                                $isPreview = (int) $lesson['is_preview'] === 1;
                                $canOpen = $isPreview || $isEnrolled || $isOwnerOrAdmin;
                                ?>
                                <div class="list-group-item px-0 py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="badge bg-light text-navy"><?= $index + 1 ?></span>
                                            <span class="fw-semibold text-navy"><?= e($lesson['title']) ?></span>
                                            <?php if ($isPreview): ?>
                                                <span class="sb-badge-soft bg-lime-soft">Free Preview</span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($lesson['module_category'])): ?>
                                            <small class="text-secondary">
                                                <i class="bi bi-folder me-1"></i><?= e($lesson['module_category']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>

                                    <div>
                                        <?php if ($canOpen): ?>
                                            <a href="<?= e(url('/courses/' . $course['slug'] . '/lesson/' . $lesson['slug'])) ?>" class="btn btn-outline-forest btn-sm">
                                                <i class="bi bi-play-circle me-1"></i><?= $isPreview && !$isEnrolled && !$isOwnerOrAdmin ? 'Preview' : 'Open Lesson' ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-light text-secondary">
                                                <i class="bi bi-lock-fill me-1"></i>Enrolled Only
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="sb-empty-state py-4">
                            <i class="bi bi-journal-text"></i>
                            <p class="mb-0 small">No published lessons have been added to this course yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Learning Materials -->
                <div class="sb-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Learning Materials &amp; Downloads</h2>
                        <span class="badge bg-light text-navy"><?= count($materials) ?> Files</span>
                    </div>

                    <?php if (!empty($materials)): ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Material</th>
                                        <th>Format</th>
                                        <th>Size</th>
                                        <th class="text-end">Access</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($materials as $mat): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-navy"><?= e($mat['title']) ?></div>
                                                <?php if (!empty($mat['description'])): ?>
                                                    <small class="text-secondary"><?= e($mat['description']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-light text-navy text-uppercase"><?= e($mat['file_type']) ?></span></td>
                                            <td class="small text-secondary"><?= e(format_bytes((int) $mat['file_size'])) ?></td>
                                            <td class="text-end">
                                                <?php if (empty($authUser)): ?>
                                                    <button type="button"
                                                            class="btn btn-outline-forest btn-sm js-visitor-download"
                                                            data-material-title="<?= e($mat['title']) ?>">
                                                        <i class="bi bi-download me-1"></i>Download
                                                    </button>
                                                <?php elseif ($isEnrolled || $isOwnerOrAdmin): ?>
                                                    <a href="<?= e(url('/materials/' . (int) $mat['id'] . '/download')) ?>" class="btn btn-forest btn-sm">
                                                        <i class="bi bi-download me-1"></i>Download
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-secondary">
                                                        <i class="bi bi-lock me-1"></i>Enroll to Download
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="sb-empty-state py-4">
                            <i class="bi bi-folder2-open"></i>
                            <p class="mb-0 small">No learning materials uploaded for this course yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar Column -->
            <div class="col-lg-4">
                <!-- Enrollment Action Card -->
                <div class="sb-card p-4 mb-4">
                    <h3 class="h5 mb-3">Course Enrollment</h3>

                    <?php if ($isOwnerOrAdmin): ?>
                        <div class="alert alert-info border-0 small mb-3">
                            You have instructor/administrative access to this course.
                        </div>
                        <a href="<?= e(url(Auth::dashboardPathForRole((string) $authUser['role']))) ?>" class="btn btn-navy w-100">
                            <i class="bi bi-speedometer2 me-1"></i> Manage in Dashboard
                        </a>
                    <?php elseif ($isEnrolled): ?>
                        <div class="alert alert-success border-0 small mb-3">
                            <i class="bi bi-check-circle-fill me-1"></i> You are enrolled in this course.
                        </div>
                        <a href="<?= e(url('/student/courses')) ?>" class="btn btn-forest w-100">
                            <i class="bi bi-journal-bookmark me-1"></i> Go to My Courses
                        </a>
                    <?php elseif (!empty($authUser) && ($authUser['role'] ?? '') === 'student'): ?>
                        <p class="text-secondary small mb-3">
                            Enroll now to unlock all lessons, download learning resources, and submit assignments.
                        </p>
                        <form action="<?= e(url('/student/enroll')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                            <button type="submit" class="btn btn-forest w-100">
                                <i class="bi bi-plus-circle me-1"></i> Enroll in This Course
                            </button>
                        </form>
                    <?php elseif (!empty($authUser)): ?>
                        <p class="text-secondary small mb-0">
                            Only student accounts can enroll in courses.
                        </p>
                    <?php else: ?>
                        <p class="text-secondary small mb-3">
                            Sign in or create a free student account to enroll in this course and download materials.
                        </p>
                        <div class="d-grid gap-2">
                            <a href="<?= e(url('/login')) ?>" class="btn btn-forest">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Log In to Enroll
                            </a>
                            <a href="<?= e(url('/register')) ?>" class="btn btn-outline-forest">
                                <i class="bi bi-person-plus me-1"></i> Register as Student
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Instructor Card -->
                <div class="sb-card p-4">
                    <h3 class="h6 text-uppercase text-secondary mb-3">Course Instructor</h3>
                    <?php
                    $tFirst = (string) ($course['teacher_first_name'] ?? 'Teacher');
                    $tLast = (string) ($course['teacher_last_name'] ?? '');
                    $tInitials = strtoupper(substr($tFirst, 0, 1) . substr($tLast !== '' ? $tLast : $tFirst, 0, 1));
                    ?>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="sb-avatar"><?= e($tInitials) ?></span>
                        <div>
                            <div class="fw-bold text-navy"><?= e(trim($tFirst . ' ' . $tLast)) ?></div>
                            <small class="text-secondary"><?= e($course['teacher_department'] ?? 'Academic Faculty') ?></small>
                        </div>
                    </div>
                    <?php if (!empty($course['teacher_bio'])): ?>
                        <p class="small text-secondary mb-3"><?= e($course['teacher_bio']) ?></p>
                    <?php endif; ?>
                    <a href="<?= e(url('/teachers')) ?>" class="btn btn-light btn-sm w-100">
                        View All Faculty Profiles
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
