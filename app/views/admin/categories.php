<?php
$isEditing = !empty($editingCategory);
$valName = $isEditing ? (string) $editingCategory['name'] : '';
$valDesc = $isEditing ? (string) ($editingCategory['description'] ?? '') : '';
$valActive = $isEditing ? ((int) $editingCategory['is_active'] === 1) : true;
?>

<div class="row g-4">
    <!-- Create / Edit Category Form -->
    <div class="col-lg-4">
        <div class="sb-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0"><?= $isEditing ? 'Edit Category' : 'Add Category' ?></h2>
                <?php if ($isEditing): ?>
                    <a href="<?= e(url('/admin/categories')) ?>" class="btn btn-light btn-sm">Cancel</a>
                <?php endif; ?>
            </div>

            <form action="<?= e(url('/admin/categories')) ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="category_id" value="<?= $isEditing ? (int) $editingCategory['id'] : 0 ?>">

                <div class="mb-3">
                    <label for="catName" class="form-label">Category Name</label>
                    <input type="text"
                           class="form-control"
                           id="catName"
                           name="name"
                           value="<?= e($valName) ?>"
                           placeholder="e.g., Data Science & AI"
                           required>
                </div>

                <div class="mb-3">
                    <label for="catDesc" class="form-label">Description</label>
                    <textarea class="form-control"
                              id="catDesc"
                              name="description"
                              rows="4"
                              placeholder="Describe the subjects covered in this category..."><?= e($valDesc) ?></textarea>
                </div>

                <div class="mb-4 form-check">
                    <input class="form-check-input" type="checkbox" value="1" id="catActive" name="is_active" <?= $valActive ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="catActive">
                        Active (visible in public catalog)
                    </label>
                </div>

                <button type="submit" class="btn btn-forest w-100">
                    <i class="bi bi-save me-1"></i>
                    <?= $isEditing ? 'Update Category' : 'Create Category' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Categories Table -->
    <div class="col-lg-8">
        <div class="sb-table-card">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h3 class="h6 fw-bold mb-0">Academic Course Categories</h3>
                <span class="badge bg-light text-navy"><?= count($categories) ?> Categories</span>
            </div>

            <?php if (!empty($categories)): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Courses</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= e($cat['name']) ?></div>
                                        <small class="text-secondary">
                                            <?= e(mb_strimwidth((string) ($cat['description'] ?? 'No description'), 0, 75, '...')) ?>
                                        </small>
                                    </td>
                                    <td class="small">
                                        <span class="fw-bold text-navy"><?= (int) ($cat['total_courses'] ?? 0) ?></span> total
                                        <div class="text-secondary"><?= (int) ($cat['published_courses'] ?? 0) ?> published</div>
                                    </td>
                                    <td>
                                        <?php if ((int) $cat['is_active'] === 1): ?>
                                            <span class="sb-badge-soft bg-lime-soft">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= e(url('/admin/categories?edit=' . (int) $cat['id'])) ?>" class="btn btn-outline-forest btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?= e(url('/admin/categories/' . (int) $cat['id'] . '/delete')) ?>"
                                                  method="POST"
                                                  data-confirm="Delete category '<?= e($cat['name']) ?>'?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="sb-empty-state">
                    <i class="bi bi-tags"></i>
                    <p class="small mb-0">No categories created yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>