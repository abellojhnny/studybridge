<?php
$firstName = (string) ($profile['first_name'] ?? 'Teacher');
$lastName = (string) ($profile['last_name'] ?? '');
$fullName = trim($firstName . ' ' . $lastName);
$initials = strtoupper(substr($firstName, 0, 1) . substr($lastName !== '' ? $lastName : $firstName, 0, 1));
?>

<div class="row g-4">
    <!-- Faculty Summary Card -->
    <div class="col-lg-4">
        <div class="sb-card p-4 text-center">
            <div class="mb-3 d-flex justify-content-center">
                <?php if (!empty($profile['avatar_path'])): ?>
                    <img src="<?= e(url('/media/avatar/' . (int) $profile['id'])) ?>"
                         alt="<?= e($fullName) ?>"
                         class="sb-avatar sb-avatar-lg">
                <?php else: ?>
                    <span class="sb-avatar sb-avatar-lg"><?= e($initials) ?></span>
                <?php endif; ?>
            </div>

            <h2 class="h5 mb-1"><?= e($fullName) ?></h2>
            <p class="small text-secondary mb-2"><?= e($profile['email'] ?? '') ?></p>
            <span class="sb-badge-soft bg-lime-soft mb-3">Faculty / Teacher</span>

            <hr class="my-3">

            <div class="text-start small d-grid gap-2">
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Employee ID</span>
                    <span class="fw-semibold text-navy"><?= e($profile['student_or_employee_id'] ?: 'Not set') ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Department</span>
                    <span class="fw-semibold text-navy"><?= e($profile['department'] ?: 'Not set') ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Last Login</span>
                    <span class="fw-semibold text-navy"><?= e(format_datetime($profile['last_login_at'] ?? null)) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile & Security Forms -->
    <div class="col-lg-8">
        <div class="sb-card p-4 mb-4">
            <h3 class="h5 mb-3">Edit Faculty Profile</h3>

            <form action="<?= e(url('/teacher/profile')) ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="teacherFirstName" class="form-label">First Name</label>
                        <input type="text"
                               class="form-control"
                               id="teacherFirstName"
                               name="first_name"
                               value="<?= e($profile['first_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="teacherLastName" class="form-label">Last Name</label>
                        <input type="text"
                               class="form-control"
                               id="teacherLastName"
                               name="last_name"
                               value="<?= e($profile['last_name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="teacherEmpId" class="form-label">Employee / Faculty ID</label>
                        <input type="text"
                               class="form-control"
                               id="teacherEmpId"
                               name="student_or_employee_id"
                               value="<?= e($profile['student_or_employee_id'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="teacherDept" class="form-label">Department</label>
                        <input type="text"
                               class="form-control"
                               id="teacherDept"
                               name="department"
                               value="<?= e($profile['department'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="teacherPhone" class="form-label">Phone Number</label>
                        <input type="text"
                               class="form-control"
                               id="teacherPhone"
                               name="phone"
                               value="<?= e($profile['phone'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="teacherAvatar" class="form-label">
                            Profile Picture
                            <span class="text-secondary fw-normal">(Max <?= e(format_bytes(MAX_AVATAR_SIZE)) ?>)</span>
                        </label>
                        <input type="file"
                               class="form-control"
                               id="teacherAvatar"
                               name="avatar"
                               accept=".jpg,.jpeg,.png,.webp"
                               data-file-info="teacherAvatarInfo">
                        <div id="teacherAvatarInfo" class="form-text text-forest fw-semibold"></div>
                    </div>

                    <div class="col-12">
                        <label for="teacherBio" class="form-label">Faculty Bio (Displayed on Public Teacher Profiles)</label>
                        <textarea class="form-control"
                                  id="teacherBio"
                                  name="bio"
                                  rows="3"
                                  placeholder="Share your academic background and areas of expertise..."><?= e($profile['bio'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-forest">
                        <i class="bi bi-save me-1"></i> Save Profile
                    </button>
                </div>
            </form>
        </div>

        <!-- Change Password -->
        <div class="sb-card p-4">
            <h3 class="h5 mb-3">Change Account Password</h3>

            <form action="<?= e(url('/teacher/profile/password')) ?>" method="POST">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="tCurrentPass" class="form-label">Current Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="tCurrentPass" name="current_password" required>
                            <button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="tCurrentPass" aria-label="Toggle password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label for="tNewPass" class="form-label">New Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="tNewPass" name="new_password" minlength="8" required>
                            <button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="tNewPass" aria-label="Toggle password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label for="tConfirmPass" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="tConfirmPass" name="confirm_password" minlength="8" required>
                            <button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="tConfirmPass" aria-label="Toggle password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-navy">
                        <i class="bi bi-shield-lock me-1"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>