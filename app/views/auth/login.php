<section class="sb-auth-wrapper">
    <div class="sb-auth-card">
        <div class="text-center mb-4">
            <div class="sb-brand-mark mx-auto mb-3"><i class="bi bi-mortarboard-fill"></i></div>
            <h1 class="h4 fw-bold mb-1">Sign In to <?= e($siteName) ?></h1>
            <p class="text-secondary small mb-0">Access your courses, materials, and academic dashboard.</p>
        </div>

        <form action="<?= e(url('/login')) ?>" method="POST" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="loginEmail" class="form-label">Email Address</label>
                <input type="email"
                       class="form-control"
                       id="loginEmail"
                       name="email"
                       value="<?= e(old('email')) ?>"
                       placeholder="you@school.edu"
                       required
                       autofocus>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="loginPassword" class="form-label mb-0">Password</label>
                    <a href="<?= e(url('/forgot-password')) ?>" class="small fw-semibold">Forgot password?</a>
                </div>
                <div class="input-group">
                    <input type="password"
                           class="form-control"
                           id="loginPassword"
                           name="password"
                           placeholder="Enter your password"
                           required>
                    <button class="btn btn-outline-secondary js-toggle-password"
                            type="button"
                            data-target="loginPassword"
                            aria-label="Toggle password visibility">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-forest w-100 mt-2 mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Log In
            </button>
        </form>

        <div class="text-center pt-3 border-top small">
            <span class="text-secondary">New student on <?= e($siteName) ?>?</span>
            <a href="<?= e(url('/register')) ?>" class="fw-semibold ms-1">Create an account</a>
        </div>
    </div>
</section>
