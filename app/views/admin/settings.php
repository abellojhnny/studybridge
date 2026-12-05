<?php
$booleanKeys = ['allow_registration', 'maintenance_mode', 'ai_integration_enabled'];
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="sb-card p-4">
            <h2 class="h5 mb-1">Platform Configuration</h2>
            <p class="text-secondary small mb-4">
                Manage global platform behavior, security toggles, upload limits, and module availability.
            </p>

            <?php if (!empty($settings)): ?>
                <form action="<?= e(url('/admin/settings')) ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="d-grid gap-3">
                        <?php foreach ($settings as $setting): ?>
                            <?php
                            $key = (string) $setting['setting_key'];
                            $val = (string) ($setting['setting_value'] ?? '');
                            $label = ucwords(str_replace('_', ' ', $key));
                            $inputId = 'setting_' . $key;
                            ?>
                            <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                                <div class="row align-items-center g-2">
                                    <div class="col-md-7">
                                        <label for="<?= e($inputId) ?>" class="form-label mb-1">
                                            <?= e($label) ?>
                                        </label>
                                        <div class="small text-secondary">
                                            <?= e($setting['description'] ?: 'System setting key: ' . $key) ?>
                                        </div>
                                        <span class="badge bg-white text-navy border mt-1 text-uppercase">
                                            <?= e($setting['setting_group']) ?>
                                        </span>
                                    </div>

                                    <div class="col-md-5">
                                        <?php if (in_array($key, $booleanKeys, true)): ?>
                                            <select class="form-select" id="<?= e($inputId) ?>" name="settings[<?= e($key) ?>]">
                                                <option value="1" <?= $val === '1' ? 'selected' : '' ?>>Enabled (1)</option>
                                                <option value="0" <?= $val === '0' ? 'selected' : '' ?>>Disabled (0)</option>
                                            </select>
                                        <?php elseif ($key === 'max_upload_size_mb'): ?>
                                            <input type="number"
                                                   min="1"
                                                   max="100"
                                                   class="form-control"
                                                   id="<?= e($inputId) ?>"
                                                   name="settings[<?= e($key) ?>]"
                                                   value="<?= e($val) ?>">
                                        <?php else: ?>
                                            <input type="text"
                                                   class="form-control"
                                                   id="<?= e($inputId) ?>"
                                                   name="settings[<?= e($key) ?>]"
                                                   value="<?= e($val) ?>">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-forest">
                            <i class="bi bi-save me-1"></i> Save System Settings
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="sb-empty-state">
                    <i class="bi bi-sliders"></i>
                    <p class="small mb-0">No settings records found in database.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="sb-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-2">
                <i class="bi bi-cpu text-forest me-1"></i> Future AI Integration Readiness
            </h3>
            <p class="small text-secondary mb-3">
                <?= e($siteName) ?> is architected so AI features (study assistant, material summaries, quiz generation, and personalized recommendations) can be plugged in via <code>config/config.php</code> once a valid external AI API key is configured.
            </p>
            <div class="p-3 rounded-3 bg-forest-soft small">
                <strong>Core System Status:</strong> 100% functional independently without requiring an external AI API key.
            </div>
        </div>

        <div class="sb-card p-4">
            <h3 class="h6 fw-bold mb-2">
                <i class="bi bi-shield-check text-forest me-1"></i> Security Defaults
            </h3>
            <ul class="small text-secondary mb-0 ps-3 d-grid gap-2">
                <li>Password hashing via PHP <code>password_hash()</code></li>
                <li>CSRF token validation on all POST forms</li>
                <li>Prepared statements through PDO</li>
                <li>Role-based route enforcement</li>
                <li>Protected storage outside public root</li>
            </ul>
        </div>
    </div>
</div>
