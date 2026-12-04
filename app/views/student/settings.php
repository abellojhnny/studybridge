<div class="row g-4">
    <!-- Account Overview -->
    <div class="col-lg-5">
        <div class="sb-card p-4 h-100">
            <h2 class="h5 mb-3">Account Information</h2>
            <div class="d-grid gap-3 small">
                <div class="p-3 rounded-3 bg-light">
                    <div class="text-secondary mb-1">Registered Email</div>
                    <div class="fw-bold text-navy"><?= e($profile['email'] ?? '') ?></div>
                </div>

                <div class="p-3 rounded-3 bg-light">
                    <div class="text-secondary mb-1">Account Role &amp; Status</div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="sb-badge-soft bg-forest-soft text-capitalize"><?= e($profile['role'] ?? 'student') ?></span>
                        <span class="sb-badge-soft bg-lime-soft text-capitalize"><?= e($profile['status'] ?? 'active') ?></span>
                    </div>
                </div>

                <div class="p-3 rounded-3 bg-light">
                    <div class="text-secondary mb-1">Last Sign In</div>
                    <div class="fw-semibold text-navy"><?= e(format_datetime($profile['last_login_at'] ?? null)) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password -->
    <div class="col-lg-7">
        <div class="sb-card p-4">
            <h2 class="h5 mb-1">Change Account Password</h2>
            <p class="text-secondary small mb-4">Use a strong password of at least 8 characters to keep your academic account secure.</p>

            <form action="<?= e(url('/student/settings/password')) ?>" method="POST">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="currentPassword" class="form-label">Current Password</label>
                    <div class="input-group">
                        <input type="password"
                               class="form-control"
                               id="currentPassword"
                               name="current_password"
                               required>
                        <button class="btn btn-outline-secondary js-toggle-password"
                                type="button"
                                data-target="currentPassword"
                                aria-label="Toggle current password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="newPassword" class="form-label">New Password</label>
                    <div class="input-group">
                        <input type="password"
                               class="form-control"
                               id="newPassword"
                               name="new_password"
                               minlength="8"
                               placeholder="Minimum 8 characters"
                               required>
                        <button class="btn btn-outline-secondary js-toggle-password"
                                type="button"
                                data-target="newPassword"
                                aria-label="Toggle new password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="confirmPassword" class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <input type="password"
                               class="form-control"
                               id="confirmPassword"
                               name="confirm_password"
                               minlength="8"
                               placeholder="Repeat new password"
                               required>
                        <button class="btn btn-outline-secondary js-toggle-password"
                                type="button"
                                data-target="confirmPassword"
                                aria-label="Toggle confirm password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-forest">
                    <i class="bi bi-shield-check me-1"></i> Update Password
                </button>
            </form>
        </div>
    </div>
</div>