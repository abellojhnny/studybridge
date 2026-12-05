/**
 * STUDYBRIDGE AI - Core Frontend Interactivity & Lightweight Chart Engine
 */
document.addEventListener('DOMContentLoaded', () => {
    initDashboardSidebar();
    initThemeToggle();
    initPasswordToggles();
    initVisitorDownloadPrompts();
    initConfirmDialogs();
    initFileUploadPreviews();
    initProfileAvatarPicker();
    initDashboardCharts();
    initButtonLoadingStates();
    initAutoDismissAlerts();
});

/**
 * Persist the selected dashboard color theme and animate the icon transition.
 */
function initThemeToggle() {
    const toggle = document.getElementById('themeToggle');
    if (!toggle) {
        return;
    }

    const root = document.documentElement;
    const icon = toggle.querySelector('i');

    const syncToggle = () => {
        const isDark = root.dataset.theme === 'dark';
        toggle.setAttribute('aria-pressed', String(isDark));
        toggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        toggle.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
        if (icon) {
            icon.classList.toggle('bi-moon-stars', !isDark);
            icon.classList.toggle('bi-sun', isDark);
        }
    };

    syncToggle();
    toggle.addEventListener('click', () => {
        const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        const applyTheme = () => {
            root.dataset.theme = nextTheme;
            syncToggle();
        };

        try {
            window.localStorage.setItem('sb_theme', nextTheme);
        } catch (error) {}

        toggle.classList.remove('is-animating');
        void toggle.offsetWidth;
        toggle.classList.add('is-animating');

        if (typeof document.startViewTransition === 'function') {
            const bounds = toggle.getBoundingClientRect();
            root.style.setProperty('--sb-theme-origin', `${bounds.left + bounds.width / 2}px ${bounds.top + bounds.height / 2}px`);
            const transition = document.startViewTransition(applyTheme);
            const clearOrigin = () => root.style.removeProperty('--sb-theme-origin');
            transition.finished.then(clearOrigin, clearOrigin);
        } else {
            root.classList.add('sb-theme-changing');
            applyTheme();
            window.setTimeout(() => root.classList.remove('sb-theme-changing'), 580);
        }

        window.setTimeout(() => {
            toggle.classList.remove('is-animating');
        }, 620);
    });
}

/**
 * Desktop collapsible slim sidebar (persisted in localStorage) + mobile drawer.
 */
function initDashboardSidebar() {
    const toggleBtn = document.getElementById('sidebarToggle');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const sidebar = document.getElementById('dashboardSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (!sidebar) {
        return;
    }

    const storageKey = 'sb_sidebar_collapsed';
    if (window.innerWidth >= 992 && localStorage.getItem(storageKey) === '1') {
        document.body.classList.add('sb-sidebar-collapsed');
    }

    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            const collapsed = document.body.classList.toggle('sb-sidebar-collapsed');
            localStorage.setItem(storageKey, collapsed ? '1' : '0');
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 240);
        });
    }

    const closeMobileSidebar = () => {
        sidebar.classList.remove('is-open');
        if (backdrop) {
            backdrop.classList.remove('is-open');
        }
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('is-open');
            if (backdrop) {
                backdrop.classList.toggle('is-open', isOpen);
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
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
        if (input.classList.contains('js-avatar-input')) {
            return;
        }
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
 * Clickable circular profile picture upload with instant live preview.
 */
function initProfileAvatarPicker() {
    const triggers = document.querySelectorAll('.js-avatar-trigger');
    const fileInputs = document.querySelectorAll('.js-avatar-input');

    triggers.forEach((trigger) => {
        const inputId = trigger.getAttribute('data-input-target');
        const targetInput = inputId ? document.getElementById(inputId) : null;
        if (!targetInput) {
            return;
        }

        trigger.addEventListener('click', () => {
            targetInput.click();
        });

        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                targetInput.click();
            }
        });
    });

    fileInputs.forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) {
                return;
            }

            const previewId = input.getAttribute('data-preview-img');
            const fallbackId = input.getAttribute('data-fallback-el');
            const infoId = input.getAttribute('data-file-info');

            const previewImg = previewId ? document.getElementById(previewId) : null;
            const fallbackEl = fallbackId ? document.getElementById(fallbackId) : null;
            const infoEl = infoId ? document.getElementById(infoId) : null;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const maxBytes = 2 * 1024 * 1024;

            if (!allowedTypes.includes(file.type)) {
                input.value = '';
                if (infoEl) {
                    infoEl.classList.remove('text-forest');
                    infoEl.classList.add('text-danger');
                    infoEl.textContent = 'Invalid file type. Please choose a JPG, PNG, or WEBP image.';
                }
                return;
            }

            if (file.size > maxBytes) {
                input.value = '';
                if (infoEl) {
                    infoEl.classList.remove('text-forest');
                    infoEl.classList.add('text-danger');
                    infoEl.textContent = 'Image exceeds the 2 MB maximum size limit.';
                }
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                if (previewImg && e.target && typeof e.target.result === 'string') {
                    previewImg.src = e.target.result;
                    previewImg.classList.remove('d-none');
                }
                if (fallbackEl) {
                    fallbackEl.classList.add('d-none');
                }
                if (infoEl) {
                    infoEl.classList.remove('text-danger');
                    infoEl.classList.add('text-forest');
                    const kb = (file.size / 1024).toFixed(1);
                    infoEl.textContent = `Preview ready (${file.name}, ${kb} KB). Click Save Profile to apply.`;
                }
            };
            reader.readAsDataURL(file);
        });
    });
}

/**
 * Render lightweight, high-DPI HTML5 Canvas Bar & Donut charts from real DB JSON attributes.
 */
function initDashboardCharts() {
    const barCanvases = document.querySelectorAll('canvas[data-chart="bar"]');
    const donutCanvases = document.querySelectorAll('canvas[data-chart="donut"]');

    if (!barCanvases.length && !donutCanvases.length) {
        return;
    }

    const renderAll = () => {
        barCanvases.forEach((canvas) => drawBarChart(canvas));
        donutCanvases.forEach((canvas) => drawDonutChart(canvas));
    };

    renderAll();

    let resizeTimer = null;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(renderAll, 120);
    });
}

function drawBarChart(canvas) {
    const parent = canvas.parentElement;
    if (!parent) {
        return;
    }

    let labels = [];
    let values = [];
    try {
        labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
        values = JSON.parse(canvas.getAttribute('data-values') || '[]');
    } catch {
        return;
    }

    if (!labels.length || !values.length) {
        return;
    }

    const unit = canvas.getAttribute('data-unit') || '';
    const dpr = window.devicePixelRatio || 1;
    const width = parent.clientWidth;
    const height = parent.clientHeight || 235;

    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }
    ctx.scale(dpr, dpr);
    ctx.clearRect(0, 0, width, height);

    const padTop = 18;
    const padBottom = 34;
    const padLeft = 36;
    const padRight = 12;
    const plotW = Math.max(40, width - padLeft - padRight);
    const plotH = Math.max(40, height - padTop - padBottom);

    const maxRaw = Math.max(...values.map((v) => Number(v) || 0), 1);
    const maxVal = unit === '%' ? Math.max(100, maxRaw) : Math.ceil(maxRaw * 1.15);

    // Subtle horizontal gridlines
    ctx.strokeStyle = '#EAECE7';
    ctx.lineWidth = 1;
    ctx.fillStyle = '#858B85';
    ctx.font = '11px Inter, system-ui, sans-serif';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';

    const steps = 4;
    for (let i = 0; i <= steps; i++) {
        const y = padTop + (plotH / steps) * i;
        const tickVal = Math.round(maxVal - (maxVal / steps) * i);
        ctx.beginPath();
        ctx.setLineDash([3, 3]);
        ctx.moveTo(padLeft, y);
        ctx.lineTo(width - padRight, y);
        ctx.stroke();
        ctx.setLineDash([]);
        ctx.fillText(`${tickVal}${unit}`, padLeft - 6, y);
    }

    const slotW = plotW / labels.length;
    const barW = Math.min(44, Math.max(16, slotW * 0.48));
    const maxIndex = values.indexOf(Math.max(...values));

    labels.forEach((label, idx) => {
        const val = Math.max(0, Number(values[idx]) || 0);
        const barH = Math.max(3, (val / maxVal) * plotH);
        const x = padLeft + idx * slotW + (slotW - barW) / 2;
        const y = padTop + plotH - barH;
        const radius = Math.min(8, barW / 2, barH);

        ctx.fillStyle = idx === maxIndex ? '#244B3B' : '#CFE0D5';
        ctx.beginPath();
        ctx.moveTo(x, y + radius);
        ctx.arcTo(x, y, x + barW, y, radius);
        ctx.arcTo(x + barW, y, x + barW, y + barH, radius);
        ctx.lineTo(x + barW, padTop + plotH);
        ctx.lineTo(x, padTop + plotH);
        ctx.closePath();
        ctx.fill();

        // Value above bar
        ctx.fillStyle = '#252A27';
        ctx.font = '600 11px Inter, system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'bottom';
        ctx.fillText(`${val}${unit}`, x + barW / 2, y - 4);

        // X-axis label (truncated cleanly)
        ctx.fillStyle = '#858B85';
        ctx.font = '11px Inter, system-ui, sans-serif';
        ctx.textBaseline = 'top';
        const cleanLabel = String(label).length > 12 ? `${String(label).slice(0, 11)}…` : String(label);
        ctx.fillText(cleanLabel, x + barW / 2, padTop + plotH + 9);
    });
}

function drawDonutChart(canvas) {
    const parent = canvas.parentElement;
    if (!parent) {
        return;
    }

    let values = [];
    let colors = [];
    try {
        values = JSON.parse(canvas.getAttribute('data-values') || '[]');
        colors = JSON.parse(canvas.getAttribute('data-colors') || '[]');
    } catch {
        return;
    }

    const defaultColors = ['#244B3B', '#4D936A', '#D6A34A', '#D66B6B', '#EAECE7'];
    const total = values.reduce((sum, v) => sum + (Number(v) || 0), 0);
    const centerLabel = canvas.getAttribute('data-center-label') || String(total);
    const centerSub = canvas.getAttribute('data-center-sub') || 'Total';

    const dpr = window.devicePixelRatio || 1;
    const width = parent.clientWidth;
    const height = parent.clientHeight || 195;

    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }
    ctx.scale(dpr, dpr);
    ctx.clearRect(0, 0, width, height);

    const cx = width / 2;
    const cy = height / 2;
    const outerR = Math.min(cx, cy) - 10;
    const thickness = Math.max(18, outerR * 0.28);
    const radius = outerR - thickness / 2;

    if (total <= 0) {
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.strokeStyle = '#EAECE7';
        ctx.lineWidth = thickness;
        ctx.stroke();
    } else {
        let startAngle = -Math.PI / 2;
        values.forEach((rawVal, idx) => {
            const val = Math.max(0, Number(rawVal) || 0);
            if (val <= 0) {
                return;
            }
            const sliceAngle = (val / total) * Math.PI * 2;
            ctx.beginPath();
            ctx.arc(cx, cy, radius, startAngle, startAngle + sliceAngle);
            ctx.strokeStyle = colors[idx] || defaultColors[idx % defaultColors.length];
            ctx.lineWidth = thickness;
            ctx.lineCap = 'butt';
            ctx.stroke();
            startAngle += sliceAngle;
        });
    }

    // Center label
    ctx.fillStyle = '#252A27';
    ctx.font = '700 20px Inter, system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(centerLabel, cx, cy - 7);

    ctx.fillStyle = '#858B85';
    ctx.font = '500 11px Inter, system-ui, sans-serif';
    ctx.fillText(centerSub, cx, cy + 13);
}

/**
 * Lightweight button feedback on form submit.
 */
function initButtonLoadingStates() {
    const forms = document.querySelectorAll('form:not([data-confirm])');
    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('button[type="submit"][data-loading-text]');
            if (!submitBtn || !form.checkValidity()) {
                return;
            }
            submitBtn.disabled = true;
            submitBtn.textContent = submitBtn.getAttribute('data-loading-text') || 'Saving...';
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