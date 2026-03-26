<?php
/**
 * Breadcrumb Component
 * Extracts $breadcrumb array if provided via include
 */
if (isset($breadcrumb) && is_array($breadcrumb)) {
    extract($breadcrumb);
}

// Fallback values
$title = $title ?? 'Page';
$items = $items ?? [];
$buttons = $buttons ?? [];
?>

<style>
    .premium-breadcrumb-wrapper {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 24px 32px;
        margin-bottom: 30px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        position: relative;
        overflow: hidden;
    }

    .premium-breadcrumb-wrapper .breadcrumb {
        margin-bottom: 8px;
        background: transparent !important;
        padding: 0 !important;
        position: relative;
        z-index: 1;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        color: #94a3b8 !important;
        display: flex;
        align-items: center;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item a {
        color: #64748b !important;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item a:hover {
        color: #4361ee !important;
        transform: translateY(-1px);
    }

    .premium-breadcrumb-wrapper .breadcrumb-item.active {
        color: #1e293b !important;
    }

    /* Force override Bootstrap default separator */
    .premium-breadcrumb-wrapper .breadcrumb-item+.breadcrumb-item::before {
        content: "\F285" !important;
        font-family: "bootstrap-icons" !important;
        font-size: 0.7rem !important;
        color: #cbd5e1 !important;
        padding: 0 12px !important;
        float: none !important;
    }

    .premium-breadcrumb-wrapper h1 {
        font-size: 1.85rem;
        font-weight: 800;
        margin: 0;
        letter-spacing: -1px;
        display: flex;
        align-items: center;
        gap: 12px;
        color: #0f172a;
        position: relative;
        z-index: 1;
    }

    .premium-breadcrumb-wrapper .header-actions {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        justify-content: flex-end;
        position: relative;
        z-index: 2;
    }

    .premium-breadcrumb-wrapper .btn-action {
        background: #fff;
        border: 1px solid #e2e8f0;
        color: #475569;
        padding: 10px 20px;
        border-radius: 14px;
        font-weight: 700;
        font-size: 0.85rem;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        white-space: nowrap;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        text-decoration: none;
        width: auto;
    }

    .premium-breadcrumb-wrapper .btn-action:hover {
        background: #f8fafc;
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
        color: #1e293b;
    }

    .premium-breadcrumb-wrapper .btn-action.btn-primary-action {
        background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);
        color: #fff;
        border: none;
    }

    .premium-breadcrumb-wrapper .btn-action.btn-warning-action {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #fff;
        border: none;
    }
</style>

<div class="premium-breadcrumb-wrapper">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_PATH ?>/dashboard" title="Dashboard">
                            <i class="bi bi-house-door-fill"></i>
                        </a>
                    </li>
                    <?php if (!empty($items) && is_array($items)): ?>
                        <?php foreach ($items as $item): ?>
                            <li class="breadcrumb-item <?= !isset($item['link']) ? 'active' : '' ?>">
                                <?php if (isset($item['link'])): ?>
                                    <a href="<?= $item['link'] ?>"><?= htmlspecialchars($item['label'] ?? '') ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars($item['label'] ?? '') ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ol>
            </nav>
            <h1><?= $title ?></h1>
        </div>

        <?php if (!empty($buttons) && is_array($buttons)): ?>
            <div class="header-actions">
                <?php foreach ($buttons as $btn): ?>
                    <?php
                    $class = $btn['class'] ?? 'btn-action';
                    $icon = isset($btn['icon']) ? "<i class='{$btn['icon']}'></i>" : "";
                    $target = isset($btn['target']) ? "target='{$btn['target']}'" : "";

                    $attributes = "";
                    if (isset($btn['dataset']) && is_array($btn['dataset'])) {
                        foreach ($btn['dataset'] as $key => $val) {
                            $attributes .= " data-{$key}=\"" . htmlspecialchars($val) . "\"";
                        }
                    }

                    if (isset($btn['link'])):
                        ?>
                        <a href="<?= $btn['link'] ?>" class="<?= $class ?>" <?= $attributes ?>             <?= $target ?>>
                            <?= $icon ?> <span><?= htmlspecialchars($btn['label'] ?? '') ?></span>
                        </a>
                    <?php else: ?>
                        <button type="button" onclick="<?= $btn['onclick'] ?? '' ?>" class="<?= $class ?>" <?= $attributes ?>>
                            <?= $icon ?> <span><?= htmlspecialchars($btn['label'] ?? '') ?></span>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>