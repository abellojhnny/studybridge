<div class="mb-3">
    <a href="<?= e(url('/admin/users')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back to User Management
    </a>
</div>

<div class="sb-card p-4 p-lg-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 mb-1">Edit User Account</h2>
            <p class="text-secondary small mb-0">
                Updating account details for <strong class="text-navy"><?= e($editUser['email']) ?></strong>
            </p>
        </div>
        <span class="sb-badge-soft bg-forest-soft text-capitalize"><?= e($editUser['role']) ?></span>
    </div>

    <form action="<?= e(url('/admin/users/' . (int) $editUser['id'] . '/edit')) ?>" method="POST">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label for="editFirstName" class="form-label">First Name</label>
                <input type="text"
                       class="form-control"
                       id="editFirstName"
                       name="first_name"
                       value="<?= e($editUser['first_name'] ?? '') ?>"
                       required>
            </div>

            <div class="col-md-6">
                <label for="editLastName" class="form-label">Last Name</label>
                <input type="text"
                       class="form-control"
                       id="editLastName"
                       name="last_name"
                       value="<?= e($editUser['last_name'] ?? '') ?>"
                       required>
            </div>

            <div class="col-md-6">
                <label for="editEmail" class="form-label">Email Address</label>
                <input type="email"
                       class="form-control"
                       id="editEmail"
                       name="email"
                       value="<?= e($editUser['email']) ?>"
                       required>
            </div>

            <div class="col-md-3">
                <label for="editRole" class="form-label">Account Role</label>
                <select class="form-select" id="editRole" name="role">
                    <option value="student" <?= $editUser['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="teacher" <?= $editUser['role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="admin" <?= $editUser['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="editStatus" class="form-label">Account Status</label>
                <select class="form-select" id="editStatus" name="status">
                    <option value="active" <?= $editUser['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $editUser['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="suspended" <?= $editUser['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="editIdNumber" class="form-label">Student / Employee ID</label>
                <input type="text"
                       class="form-control"
                       id="editIdNumber"
                       name="student_or_employee_id"
                       value="<?= e($editUser['student_or_employee_id'] ?? '') ?>">
            </div>

            <div class="col-md-4">
                <label for="editDepartment" class="form-label">Department / Program</label>
                <input type="text"
                       class="form-control"
                       id="editDepartment"
                       name="department"
                       value="<?= e($editUser['department'] ?? '') ?>">
            </div>

            <div class="col-md-4">
                <label for="editPhone" class="form-label">Phone Number</label>
                <input type="text"
                       class="form-control"
                       id="editPhone"
                       name="phone"
                       value="<?= e($editUser['phone'] ?? '') ?>">
            </div>

            <div class="col-12">
                <label for="editNewPassword" class="form-label">
                    Reset Password <span class="text-secondary fw-normal">(Optional — leave blank to keep current password)</span>
                </label>
                <div class="input-group">
                    <input type="password"
                           class="form-control"
                           id="editNewPassword"
                           name="new_password"
                           minlength="8"
                           placeholder="Minimum 8 characters if resetting">
                    <button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="editNewPassword" aria-label="Toggle password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-save me-1"></i> Save Account Changes
            </button>
            <a href="<?= e(url('/admin/users')) ?>" class="btn btn-light">Cancel</a>
        </div>
    </form>
</div>