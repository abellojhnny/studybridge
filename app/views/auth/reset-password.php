<section class="sb-auth-wrapper">
    <div class="sb-auth-card">
        <div class="text-center mb-4">
            <div class="sb-brand-mark mx-auto mb-3"><i class="bi bi-shield-lock-fill"></i></div>
            <h1 class="h4 fw-bold mb-1">Set a New Password</h1>
            <p class="text-secondary small mb-0">
                Resetting password for <strong class="text-navy"><?= e($email) ?></strong>
            </p>
        </div>

        <form action="<?= e(url('/reset-password')) ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <div class="mb-3">
                <label for="resetPassword" class="form-label">New Password</label>
                <div class="input-group">
                    <input type="password"
                           class="form-control"
                           id="resetPassword"
                           name="password"
                           minlength="8"
                           placeholder="Minimum 8 characters"
                           required
                           autofocus>
                    <button class="btn btn-outline-secondary js-toggle-password"
                            type="button"
                            data-target="resetPassword"
                            aria-label="Toggle password visibility">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <label for="resetConfirmPassword" class="form-label">Confirm New Password</label>
                <div class="input-group">
                    <input type="password"
                           class="form-control"
                           id="resetConfirmPassword"
                           name="confirm_password"
                           minlength="8"
                           placeholder="Re-enter new password"
                           required>
                    <button class="btn btn-outline-secondary js-toggle-password"
                            type="button"
                            data-target="resetConfirmPassword"
                            aria-label="Toggle password visibility">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-forest w-100 mb-3">
                <i class="bi bi-check2-circle me-1"></i> Update Password
            </button>
        </form>

        <div class="text-center pt-3 border-top small">
            <a href="<?= e(url('/login')) ?>" class="fw-semibold">Cancel and return to Login</a>
        </div>
    </div>
</section>