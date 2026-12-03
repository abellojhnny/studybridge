/**
 * STUDYBRIDGE - Core Frontend Interactivity (Vanilla JavaScript)
 */
document.addEventListener('DOMContentLoaded', () => {
    initDashboardSidebar();
    initPasswordToggles();
    initVisitorDownloadPrompts();
    initConfirmDialogs();
    initFileUploadPreviews();
    initAutoDismissAlerts();
});

/**
 * Mobile responsive sidebar drawer for student, teacher, and admin dashboards.
 */
function initDashboardSidebar() {
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('dashboardSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (!toggleBtn || !sidebar) {
        return;
    }

    const closeSidebar = () => {
        sidebar.classList.remove('is-open');
        if (backdrop) {
            backdrop.classList.remove('is-open');
        }
    };

    toggleBtn.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('is-open');
        if (backdrop) {
            backdrop.classList.toggle('is-open', isOpen);
        }
    });

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }
}

/**
 * Show / hide password input toggles.
 */
function initPasswordToggles() {
    const toggleButtons = document.querySelectorAll('.js-toggle-password');

    toggleButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            }
        });
    });
}

/**
 * Display login/register modal prompt when visitors click Download on protected materials.
 */
function initVisitorDownloadPrompts() {
    const triggers = document.querySelectorAll('.js-visitor-download');
    const modalEl = document.getElementById('visitorAuthModal');

    if (!triggers.length || !modalEl || typeof bootstrap === 'undefined') {
        return;
    }

    const modal = new bootstrap.Modal(modalEl);
    const titleTarget = document.getElementById('visitorModalMaterialTitle');

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            const materialTitle = trigger.getAttribute('data-material-title') || 'this learning resource';
            if (titleTarget) {
                titleTarget.textContent = materialTitle;
            }
            modal.show();
        });
    });
}

/**
 * Confirm destructive actions using a clean Bootstrap modal or native fallback.
 */
function initConfirmDialogs() {
    const confirmForms = document.querySelectorAll('form[data-confirm]');
    const confirmLinks = document.querySelectorAll('a[data-confirm]');
    const modalEl = document.getElementById('confirmActionModal');

    if (!modalEl || typeof bootstrap === 'undefined') {
        confirmForms.forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (!window.confirm(form.getAttribute('data-confirm') || 'Are you sure?')) {
                    e.preventDefault();
                }
            });
        });

        confirmLinks.forEach((link) => {
            link.addEventListener('click', (e) => {
                if (!window.confirm(link.getAttribute('data-confirm') || 'Are you sure?')) {
                    e.preventDefault();
                }
            });
        });
        return;
    }

    const modal = new bootstrap.Modal(modalEl);
    const messageEl = document.getElementById('confirmActionMessage');
    const confirmBtn = document.getElementById('confirmActionSubmitBtn');
    let pendingForm = null;
    let pendingHref = null;

    confirmForms.forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }
            e.preventDefault();
            pendingForm = form;
            pendingHref = null;
            if (messageEl) {
                messageEl.textContent = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            }
            modal.show();
        });
    });

    confirmLinks.forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            pendingForm = null;
            pendingHref = link.getAttribute('href');
            if (messageEl) {
                messageEl.textContent = link.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            }
            modal.show();
        });
    });

    if (confirmBtn) {
        confirmBtn.addEventListener('click', () => {
            modal.hide();
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                pendingForm.submit();
            } else if (pendingHref) {
                window.location.href = pendingHref;
            }
        });
    }
}

/**
 * Display selected file name and size on upload inputs.
 */
function initFileUploadPreviews() {
    const fileInputs = document.querySelectorAll('input[type="file"][data-file-info]');

    fileInputs.forEach((input) => {
        input.addEventListener('change', () => {
            const targetId = input.getAttribute('data-file-info');
            const targetEl = targetId ? document.getElementById(targetId) : null;
            if (!targetEl) {
                return;
            }

            const file = input.files && input.files[0];
            if (!file) {
                targetEl.textContent = '';
                return;
            }

            const sizeKb = (file.size / 1024).toFixed(1);
            const displaySize = file.size >= 1048576
                ? `${(file.size / 1048576).toFixed(2)} MB`
                : `${sizeKb} KB`;

            targetEl.textContent = `Selected: ${file.name} (${displaySize})`;
        });
    });
}

/**
 * Smoothly fade out flash alerts marked with data-auto-dismiss.
 */
function initAutoDismissAlerts() {
    const alerts = document.querySelectorAll('.alert[data-auto-dismiss="true"]');
    alerts.forEach((alert) => {
        setTimeout(() => {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                bsAlert.close();
            }
        }, 5500);
    });
}