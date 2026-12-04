<!-- Create User Account Card -->
<div class="sb-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h5 mb-0">Create New User Account</h2>
            <small class="text-secondary">Add student, teacher, or administrator accounts directly.</small>
        </div>
        <button class="btn btn-outline-forest btn-sm"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#createUserCollapse"
                aria-expanded="false"
                aria-controls="createUserCollapse">
            <i class="bi bi-person-plus me-1"></i> New User Form
        </button>
    </div>

    <div class="collapse" id="createUserCollapse">
        <form action="<?= e(url('/admin/users/create')) ?>" method="POST" class="pt-3 border-top">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-3">
                    <label for="uFirstName" class="form-label">First Name</label>
                    <input type="text" class="form-control" id="uFirstName" name="first_name" required>
                </div>
                <div class="col-md-3">
                    <label for="uLastName" class="form-label">Last Name</label>
                    <input type="text" class="form-control" id="uLastName" name="last_name" required>
                </div>
                <div class="col-md-3">
                    <label for="uEmail" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="uEmail" name="email" required>
                </div>
                <div class="col-md-3">
                    <label for="uPassword" class="form-label">Temporary Password</label>
                    <input type="password" class="form-control" id="uPassword" name="password" minlength="8" placeholder="Min 8 chars" required>
                </div>

                <div class="col-md-3">
                    <label for="uRole" class="form-label">Role</label>
                    <select class="form-select" id="uRole" name="role">
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="uStatus" class="form-label">Account Status</label>
                    <select class="form-select" id="uStatus" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="uIdNumber" class="form-label">Student / Employee ID</label>
                    <input type="text" class="form-control" id="uIdNumber" name="student_or_employee_id">
                </div>
                <div class="col-md-3">
                    <label for="uDepartment" class="form-label">Department / Program</label>
                    <input type="text" class="form-control" id="uDepartment" name="department">
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-forest btn-sm">
                    <i class="bi bi-check-circle me-1"></i> Create Account
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Filter Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/admin/users')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="filterUserQ" class="form-label">Search Users</label>
            <input type="text" class="form-control" id="filterUserQ" name="q" value="<?= e($search) ?>" placeholder="Search by name, email, or ID number...">
        </div>
        <div class="col-md-3">
            <label for="filterUserRole" class="form-label">Role</label>
            <select class="form-select" id="filterUserRole" name="role">
                <option value="">All Roles</option>
                <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Students</option>
                <option value="teacher" <?= $role === 'teacher' ? 'selected' : '' ?>>Teachers</option>
                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrators</option>
            </select>
        </div>
        <div class="col-md-2">
            <label for="filterUserStatus" class="form-label">Status</label>
            <select class="form-select" id="filterUserStatus" name="status">
                <option value="">All Statuses</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-navy">Filter</button>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h3 class="h6 fw-bold mb-0">All Platform Accounts</h3>
        <span class="badge bg-light text-navy"><?= (int) ($pagination['total_items'] ?? 0) ?> Users</span>
    </div>

    <?php if (!empty($users)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Department / ID</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php
                        $fullName = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: 'User';
                        $roleBadge = match ($u['role']) {
                            'admin'   => 'bg-navy text-white',
                            'teacher' => 'bg-lime-soft',
                            default   => 'bg-forest-soft',
                        };
                        $statusBadge = match ($u['status']) {
                            'active'    => 'bg-lime-soft',
                            'suspended' => 'bg-danger-subtle text-danger-emphasis',
                            default     => 'bg-secondary-subtle text-secondary',
                        };
                        $isSelf = ((int) $u['id'] === (int) Auth::id());
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($fullName) ?></div>
                                <small class="text-secondary"><?= e($u['email']) ?></small>
                            </td>
                            <td>
                                <span class="sb-badge-soft <?= e($roleBadge) ?> text-capitalize"><?= e($u['role']) ?></span>
                            </td>
                            <td class="small text-secondary">
                                <div><?= e($u['department'] ?: '—') ?></div>
                                <div><?= e($u['student_or_employee_id'] ?: '') ?></div>
                            </td>
                            <td>
                                <span class="sb-badge-soft <?= e($statusBadge) ?> text-capitalize"><?= e($u['status']) ?></span>
                            </td>
                            <td class="small text-secondary"><?= e(format_datetime($u['last_login_at'])) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('/admin/users/' . (int) $u['id'] . '/edit')) ?>" class="btn btn-outline-forest btn-sm" title="Edit User">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <?php if (!$isSelf): ?>
                                        <form action="<?= e(url('/admin/users/' . (int) $u['id'] . '/status')) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button type="submit"
                                                    class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                    title="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                                <i class="bi <?= $u['status'] === 'active' ? 'bi-pause-circle' : 'bi-check-circle' ?>"></i>
                                            </button>
                                        </form>

                                        <form action="<?= e(url('/admin/users/' . (int) $u['id'] . '/delete')) ?>"
                                              method="POST"
                                              data-confirm="Permanently delete account <?= e($u['email']) ?>?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete User">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="p-3 border-top bg-white">
                <nav aria-label="Users pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php
                        $buildUserUrl = static function (int $p) use ($role, $status, $search): string {
                            $params = ['page' => $p];
                            if ($role !== '') {
                                $params['role'] = $role;
                            }
                            if ($status !== '') {
                                $params['status'] = $status;
                            }
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            return url('/admin/users?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildUserUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildUserUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildUserUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-people"></i>
            <p class="small mb-0">No user accounts matched your filter criteria.</p>
        </div>
    <?php endif; ?>
</div>