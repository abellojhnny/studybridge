<section class="sb-auth-wrapper">
    <div class="sb-auth-card sb-auth-card-wide">
        <div class="text-center mb-4">
            <div class="sb-brand-mark mx-auto mb-3"><i class="bi bi-person-plus-fill"></i></div>
            <h1 class="h4 fw-bold mb-1">Create Your Student Account</h1>
            <p class="text-secondary small mb-0">Join <?= e($siteName) ?> to enroll in courses, download resources, and submit coursework.</p>
        </div>

        <form action="<?= e(url('/register')) ?>" method="POST">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="regFirstName" class="form-label">First Name</label>
                    <input type="text"
                           class="form-control"
                           id="regFirstName"
                           name="first_name"
                           value="<?= e(old('first_name')) ?>"
                           placeholder="Juan"
                           required>
                </div>

                <div class="col-md-6">
                    <label for="regLastName" class="form-label">Last Name</label>
                    <input type="text"
                           class="form-control"
                           id="regLastName"
                           name="last_name"
                           value="<?= e(old('last_name')) ?>"
                           placeholder="Dela Cruz"
                           required>
                </div>

                <div class="col-12">
                    <label for="regEmail" class="form-label">Academic Email Address</label>
                    <input type="email"
                           class="form-control"
                           id="regEmail"
                           name="email"
                           value="<?= e(old('email')) ?>"
                           placeholder="student@school.edu"
                           required>
                </div>

                <div class="col-md-6">
                    <label for="regStudentId" class="form-label">Student ID <span class="text-secondary fw-normal">(Optional)</span></label>
                    <input type="text"
                           class="form-control"
                           id="regStudentId"
                           name="student_or_employee_id"
                           value="<?= e(old('student_or_employee_id')) ?>"
                           placeholder="2026-00123">
                </div>

                <div class="col-md-6">
                    <label for="regDepartment" class="form-label">Program / Department</label>
                    <input type="text"
                           class="form-control"
                           id="regDepartment"
                           name="department"
                           value="<?= e(old('department')) ?>"
                           placeholder="BS Computer Science">
                </div>

                <div class="col-md-6">
                    <label for="regPassword" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password"
                               class="form-control"
                               id="regPassword"
                               name="password"
                               minlength="8"
                               placeholder="Minimum 8 characters"
                               required>
                        <button class="btn btn-outline-secondary js-toggle-password"
                                type="button"
                                data-target="regPassword"
                                aria-label="Toggle password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="regConfirmPassword" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <input type="password"
                               class="form-control"
                               id="regConfirmPassword"
                               name="confirm_password"
                               minlength="8"
                               placeholder="Repeat password"
                               required>
                        <button class="btn btn-outline-secondary js-toggle-password"
                                type="button"
                                data-target="regConfirmPassword"
                                aria-label="Toggle password visibility">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-forest w-100 mt-4 mb-3">
                <i class="bi bi-check-circle me-1"></i> Register Student Account
            </button>
        </form>

        <div class="text-center pt-3 border-top small">
            <span class="text-secondary">Already have an account?</span>
            <a href="<?= e(url('/login')) ?>" class="fw-semibold ms-1">Sign in here</a>
        </div>
    </div>
</section>
