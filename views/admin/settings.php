<div class="container-fluid py-4">
    <div class="row mb-4 align-items-center">
        <div class="col-auto">
            <div class="icon-shape bg-primary-soft text-primary rounded-circle mb-0" style="width: 48px; height: 48px; display: flex; align-items: center; justify-content: center;">
                <i class="bi bi-gear-fill fs-4"></i>
            </div>
        </div>
        <div class="col">
            <h1 class="h3 mb-0 fw-bold">System Settings</h1>
            <p class="text-muted small mb-0">Manage core application configuration and sensitive credentials.</p>
        </div>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>

    <form action="<?= BASE_PATH ?>/admin/settings/update" method="POST">
        <div class="row g-4">
            <?php foreach ($groups as $groupName => $settings): ?>
                <?php if (empty($settings)) continue; ?>
                <div class="col-12 col-xl-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="mb-0 fw-bold small text-uppercase text-muted letter-spacing-1">
                                <?= $groupName ?> Settings
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <?php foreach ($settings as $s): ?>
                                <div class="mb-4 last-child-mb-0">
                                    <label class="form-label fw-bold text-dark mb-1 small"><?= htmlspecialchars($s['description'] ?: $s['setting_key']) ?></label>
                                    <div class="input-group input-group-merge">
                                        <?php if ($s['is_encrypted']): ?>
                                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-shield-lock"></i></span>
                                            <input type="password" name="settings[<?= $s['setting_key'] ?>]" 
                                                   class="form-control bg-light border-start-0" 
                                                   value="<?= htmlspecialchars($s['setting_value']) ?>" 
                                                   onfocus="this.type='text'" onblur="this.type='password'">
                                        <?php else: ?>
                                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-input-cursor"></i></span>
                                            <input type="text" name="settings[<?= $s['setting_key'] ?>]" 
                                                   class="form-control bg-light border-start-0" 
                                                   value="<?= htmlspecialchars($s['setting_value']) ?>">
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-text mt-1 opacity-50" style="font-size: 0.75rem;">
                                        Key: <code><?= $s['setting_key'] ?></code>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-4 text-end">
            <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">
                <i class="bi bi-save me-2"></i> Save All Settings
            </button>
        </div>
    </form>
</div>

<style>
.bg-primary-soft { background-color: rgba(13, 110, 253, 0.1); }
.letter-spacing-1 { letter-spacing: 1px; }
.last-child-mb-0:last-child { margin-bottom: 0 !important; }
.input-group-text { color: #94a3b8; }
.form-control:focus { box-shadow: none; border-color: #0d6efd; }
.card { border-radius: 12px; }
</style>
