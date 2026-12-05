<footer class="sb-dashboard-footer d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
    <div>
        <span class="fw-medium text-primary-ink"><?= e($siteName) ?></span>
        <span>&middot; <?= e($siteTagline) ?></span>
    </div>
    <div>
        <span>&copy; <?= date('Y') ?> Smart Academic Learning &amp; Resource Management System</span>
    </div>
</footer>

<!-- Global Confirmation Modal -->
<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-body p-4 text-center">
                <div class="mb-3 text-warning fs-1"><i class="bi bi-exclamation-circle"></i></div>
                <h6 class="fw-semibold mb-2">Confirm Action</h6>
                <p class="text-muted-ink small mb-4" id="confirmActionMessage">Are you sure you want to proceed?</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3" id="confirmActionSubmitBtn">Confirm</button>
                </div>
            </div>
        </div>
    </div>
</div>
