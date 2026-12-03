<section class="sb-auth-wrapper">
    <div class="sb-auth-card">
        <div class="text-center mb-4">
            <div class="sb-brand-mark mx-auto mb-3"><i class="bi bi-key-fill"></i></div>
            <h1 class="h4 fw-bold mb-1">Forgot Your Password?</h1>
            <p class="text-secondary small mb-0">
                Enter your registered academic email address and we will generate a secure password reset link.
            </p>
        </div>

        <?php if (!empty($devResetUrl)): ?>
            <div class="alert alert-success border-0 shadow-sm small mb-4">
                <div class="fw-bold mb-1"><i class="bi bi-wrench-adjustable me-1"></i> Local Development Reset Link</div>
                <p class="mb-2">Because XAMPP runs locally without an email server, use this link to test resetting your password:</p>
                <a href="<?= e($devResetUrl) ?>" class="btn btn-forest btn-sm w-100">
                    Open Password Reset Page
                </a>
            </div>
        <?php endif; ?>

        <form action="<?= e(url('/forgot-password')) ?>" method="POST">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="forgotEmail" class="form-label">Email Address</label>
                <input type="email"
                       class="form-control"
                       id="forgotEmail"
                       name="email"
                       value="<?= e(old('email')) ?>"
                       placeholder="you@school.edu"
                       required
                       autofocus>
            </div>

            <button type="submit" class="btn btn-forest w-100 mb-3">
                <i class="bi bi-envelope-check me-1"></i> Generate Reset Link
            </button>
        </form>

        <div class="text-center pt-3 border-top small">
            <a href="<?= e(url('/login')) ?>" class="fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Back to Sign In
            </a>
        </div>
    </div>
</section>