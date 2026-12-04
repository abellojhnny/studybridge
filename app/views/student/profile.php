<?php
$firstName = (string) ($profile['first_name'] ?? 'Student');
$lastName = (string) ($profile['last_name'] ?? '');
$fullName = trim($firstName . ' ' . $lastName);
$initials = strtoupper(substr($firstName, 0, 1) . substr($lastName !== '' ? $lastName : $firstName, 0, 1));
$avatarUrl = FileUpload::profileImageUrl(
    $profile['avatar_path'] ?? null,
    isset($profile['id']) ? (int) $profile['id'] : null
);
?>

<div class="row g-4">
    <!-- Profile Summary Card with Clickable Circular Avatar -->
    <div class="col-lg-4">
        <div class="sb-card p-4 text-center">
            <div class="mb-3">
                <div class="sb-avatar-picker js-avatar-trigger"
                     data-input-target="studentAvatarInput"
                     role="button"
                     tabindex="0"
                     title="Click to change profile picture">
                    <img src="<?= $avatarUrl !== null ? e($avatarUrl) : '' ?>"
                         alt="<?= e($fullName) ?>"
                         id="studentAvatarPreviewImg"
                         class="sb-avatar-preview <?= $avatarUrl === null ? 'd-none' : '' ?>">
                    <span id="studentAvatarInitialsFallback"
                          class="sb-avatar sb-avatar-xl <?= $avatarUrl !== null ? 'd-none' : '' ?>">
                        <?= e($initials) ?>
                    </span>
                    <span class="sb-avatar-overlay">
                        <i class="bi bi-camera-fill"></i>
                        <span>Change Photo</span>
                    </span>
                </div>
                <div class="small text-secondary mt-2">Click photo to choose a new picture</div>
            </div>

            <h2 class="h5 mb-1"><?= e($fullName) ?></h2>
            <p class="small text-secondary mb-2"><?= e($profile['email'] ?? '') ?></p>
            <span class="sb-badge-soft bg-forest-soft text-capitalize mb-3">
                <?= e($profile['role'] ?? 'student') ?>
            </span>

            <hr class="my-3">

            <div class="text-start small d-grid gap-2">
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Student ID</span>
                    <span class="fw-semibold text-navy"><?= e($profile['student_or_employee_id'] ?: 'Not set') ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Department</span>
                    <span class="fw-semibold text-navy"><?= e($profile['department'] ?: 'Not set') ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Member Since</span>
                    <span class="fw-semibold text-navy"><?= e(format_date($profile['created_at'] ?? null)) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Form -->
    <div class="col-lg-8">
        <div class="sb-card p-4">
            <h3 class="h5 mb-3">Edit Personal Profile</h3>

            <form action="<?= e(url('/student/profile')) ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <!-- Hidden file input triggered by clicking the circular avatar -->
                <input type="file"
                       class="d-none js-avatar-input"
                       id="studentAvatarInput"
                       name="avatar"
                       accept=".jpg,.jpeg,.png,.webp"
                       data-preview-img="studentAvatarPreviewImg"
                       data-fallback-el="studentAvatarInitialsFallback"
                       data-file-info="studentAvatarFileInfo">

                <div class="row g-3">
                    <div class="col-12">
                        <div class="p-3 rounded-3 bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <div class="small fw-semibold text-navy">Profile Picture</div>
                                <div id="studentAvatarFileInfo" class="small text-forest fw-semibold">
                                    Click your circular picture on the left or use the button to select JPG, PNG, or WEBP (max <?= e(format_bytes(MAX_AVATAR_SIZE)) ?>).
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-forest btn-sm js-avatar-trigger" data-input-target="studentAvatarInput">
                                <i class="bi bi-image me-1"></i> Choose Image
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="profileFirstName" class="form-label">First Name</label>
                        <input type="text"
                               class="form-control"
                               id="profileFirstName"
                               name="first_name"
                               value="<?= e($profile['first_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="profileLastName" class="form-label">Last Name</label>
                        <input type="text"
                               class="form-control"
                               id="profileLastName"
                               name="last_name"
                               value="<?= e($profile['last_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="profileStudentId" class="form-label">Student ID Number</label>
                        <input type="text"
                               class="form-control"
                               id="profileStudentId"
                               name="student_or_employee_id"
                               value="<?= e($profile['student_or_employee_id'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="profileDepartment" class="form-label">Program / Department</label>
                        <input type="text"
                               class="form-control"
                               id="profileDepartment"
                               name="department"
                               value="<?= e($profile['department'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="profilePhone" class="form-label">Phone Number</label>
                        <input type="text"
                               class="form-control"
                               id="profilePhone"
                               name="phone"
                               value="<?= e($profile['phone'] ?? '') ?>"
                               placeholder="+63 9XX XXX XXXX">
                    </div>

                    <div class="col-12">
                        <label for="profileBio" class="form-label">Short Bio / Academic Interests</label>
                        <textarea class="form-control"
                                  id="profileBio"
                                  name="bio"
                                  rows="3"
                                  placeholder="Tell teachers and peers about your academic focus..."><?= e($profile['bio'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-forest">
                        <i class="bi bi-save me-1"></i> Save Profile Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>