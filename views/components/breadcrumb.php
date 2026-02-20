<?php
/**
 * Breadcrumb Component
 * @param string $title Page Title
 * @param array $items Array of breadcrumb items ['label' => '...', 'link' => '...']
 * @param array $buttons Optional array of buttons ['label' => '...', 'onclick' => '...', 'class' => '...', 'link' => '...', 'icon' => '...']
 */
?>
<style>
    .premium-breadcrumb-wrapper {
        background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        border-radius: 16px;
        padding: 24px 32px;
        color: #fff;
        margin-bottom: 30px;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        position: relative;
        overflow: hidden;
    }

    .premium-breadcrumb-wrapper::after {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 150px;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.03));
        pointer-events: none;
    }

    .premium-breadcrumb-wrapper .breadcrumb {
        margin-bottom: 8px;
        background: transparent;
        padding: 0;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item {
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.6) !important;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item a {
        color: rgba(255, 255, 255, 0.8) !important;
        text-decoration: none;
        transition: color 0.2s;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item a:hover {
        color: #fff !important;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item.active {
        color: #fff !important;
    }

    .premium-breadcrumb-wrapper .breadcrumb-item+.breadcrumb-item::before {
        color: rgba(255, 255, 255, 0.3) !important;
    }

    .premium-breadcrumb-wrapper h1 {
        font-size: 1.75rem;
        font-weight: 700;
        margin: 0;
        letter-spacing: -0.5px;
        display: flex;
        align-items: center;
        gap: 12px;
        color: #fff;
    }

    .premium-breadcrumb-wrapper .header-actions {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .premium-breadcrumb-wrapper .btn-action {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #fff;
        padding: 8px 16px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        width: auto;
    }

    .premium-breadcrumb-wrapper .btn-action:hover {
        background: rgba(255, 255, 255, 0.2);
        border-color: rgba(255, 255, 255, 0.3);
        transform: translateY(-2px);
        color: #fff;
    }

    .premium-breadcrumb-wrapper .btn-action.btn-primary-action {
        background: #fff;
        color: #1e293b;
        border-color: #fff;
    }

    .premium-breadcrumb-wrapper .btn-action.btn-primary-action:hover {
        background: #f8fafc;
        transform: translateY(-2px);
        color: #0f172a;
    }
</style>

<div class="premium-breadcrumb-wrapper">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_PATH ?>/dashboard">Dashboard</a></li>
                    <?php if (isset($items) && is_array($items)): ?>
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
            <h1><?= htmlspecialchars($title ?? 'Page') ?></h1>
        </div>

        <?php if (isset($buttons) && is_array($buttons)): ?>
            <div class="header-actions">
                <?php foreach ($buttons as $btn): ?>
                    <?php
                    $class = $btn['class'] ?? 'btn-action';
                    $icon = isset($btn['icon']) ? "<i class='{$btn['icon']}'></i>" : "";

                    $attributes = "";
                    if (isset($btn['dataset']) && is_array($btn['dataset'])) {
                        foreach ($btn['dataset'] as $key => $val) {
                            $attributes .= " data-{$key}=\"" . htmlspecialchars($val) . "\"";
                        }
                    }

                    if (isset($btn['link'])):
                        ?>
                        <a href="<?= $btn['link'] ?>" class="<?= $class ?>" <?= $attributes ?>>
                            <?= $icon ?>             <?= htmlspecialchars($btn['label'] ?? '') ?>
                        </a>
                    <?php else: ?>
                        <button type="button" onclick="<?= $btn['onclick'] ?? '' ?>" class="<?= $class ?>" <?= $attributes ?>>
                            <?= $icon ?>             <?= htmlspecialchars($btn['label'] ?? '') ?>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>