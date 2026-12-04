<!-- Search Bar -->
<div class="sb-card p-4 mb-4">
    <form action="<?= e(url('/admin/materials')) ?>" method="GET" class="row g-3 align-items-end">
        <div class="col-md-9">
            <label for="adminMatSearch" class="form-label">Search Uploaded Learning Materials</label>
            <input type="text"
                   class="form-control"
                   id="adminMatSearch"
                   name="q"
                   value="<?= e($search) ?>"
                   placeholder="Search by title, filename, or course title...">
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-forest">
                <i class="bi bi-search me-1"></i> Search Files
            </button>
        </div>
    </form>
</div>

<!-- Materials Table -->
<div class="sb-table-card">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h6 fw-bold mb-0">Platform File Uploads</h2>
        <span class="badge bg-light text-navy"><?= (int) ($pagination['total_items'] ?? 0) ?> Files</span>
    </div>

    <?php if (!empty($materials)): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Resource &amp; Filename</th>
                        <th>Course</th>
                        <th>Uploaded By</th>
                        <th>Format / Size</th>
                        <th>Downloads</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $mat): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($mat['title']) ?></div>
                                <small class="text-secondary"><?= e($mat['file_name']) ?></small>
                            </td>
                            <td class="small">
                                <span class="badge bg-navy text-white"><?= e($mat['course_code']) ?></span>
                                <div class="text-secondary mt-1"><?= e($mat['course_title']) ?></div>
                            </td>
                            <td class="small text-secondary">
                                <?= e(trim(($mat['uploader_first_name'] ?? '') . ' ' . ($mat['uploader_last_name'] ?? ''))) ?>
                                <div><?= e(format_date($mat['created_at'])) ?></div>
                            </td>
                            <td>
                                <span class="sb-badge-soft bg-forest-soft text-uppercase"><?= e($mat['file_type']) ?></span>
                                <div class="small text-secondary mt-1"><?= e(format_bytes((int) $mat['file_size'])) ?></div>
                            </td>
                            <td class="small fw-bold text-navy"><?= (int) $mat['download_count'] ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('/materials/' . (int) $mat['id'] . '/download')) ?>" class="btn btn-outline-forest btn-sm" title="Download">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <form action="<?= e(url('/admin/materials/' . (int) $mat['id'] . '/delete')) ?>"
                                          method="POST"
                                          data-confirm="Remove uploaded file '<?= e($mat['file_name']) ?>'?">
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

        <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="p-3 border-top bg-white">
                <nav aria-label="Materials pagination">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php
                        $buildMatUrl = static function (int $p) use ($search): string {
                            $params = ['page' => $p];
                            if ($search !== '') {
                                $params['q'] = $search;
                            }
                            return url('/admin/materials?' . http_build_query($params));
                        };
                        ?>
                        <li class="page-item <?= !$pagination['has_prev'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildMatUrl($pagination['current_page'] - 1)) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildMatUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= !$pagination['has_next'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildMatUrl($pagination['current_page'] + 1)) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="sb-empty-state">
            <i class="bi bi-folder2-open"></i>
            <p class="small mb-0">No uploaded learning materials found.</p>
        </div>
    <?php endif; ?>
</div>