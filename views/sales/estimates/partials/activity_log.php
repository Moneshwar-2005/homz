<?php

/**
 * Estimate Activity Log Timeline
 * Displays a timeline of all activities for an estimate
 */
?>

<div class="activity-timeline">
    <?php if (empty($activities)): ?>
        <div class="text-center text-muted py-4">
            <i class="bi bi-clock-history" style="font-size: 2rem;"></i>
            <p class="mt-2 mb-0">No activity recorded yet</p>
        </div>
    <?php else: ?>
        <?php foreach ($activities as $activity): ?>
            <div class="timeline-item mb-3">
                <div class="d-flex align-items-start">
                    <div class="timeline-icon me-3">
                        <div class="rounded-circle bg-<?= $activity['color'] ?> bg-opacity-10 text-<?= $activity['color'] ?> d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="<?= $activity['icon'] ?>"></i>
                        </div>
                    </div>
                    <div class="timeline-content flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div>
                                <span class="fw-bold text-dark"><?= htmlspecialchars($activity['action']) ?></span>
                                <span class="text-muted small ms-2">by <?= htmlspecialchars($activity['user']) ?></span>
                            </div>
                            <span class="text-muted small"><?= date('d M Y, h:i A', strtotime($activity['timestamp'])) ?></span>
                        </div>
                        <?php if ($activity['description']): ?>
                            <p class="text-muted small mb-1"><?= htmlspecialchars($activity['description']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($activity['details']['old_value']) || !empty($activity['details']['new_value'])): ?>
                            <div class="mt-2">
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#details-<?= $activity['id'] ?>">
                                    <i class="bi bi-eye"></i> View Details
                                </button>
                                <div class="collapse mt-2" id="details-<?= $activity['id'] ?>">
                                    <div class="card card-body bg-light small">
                                        <?php if (!empty($activity['details']['old_value'])): ?>
                                            <div class="mb-2">
                                                <strong>Previous:</strong>
                                                <pre class="mb-0 mt-1"><?= htmlspecialchars(json_encode($activity['details']['old_value'], JSON_PRETTY_PRINT)) ?></pre>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($activity['details']['new_value'])): ?>
                                            <div>
                                                <strong>Updated:</strong>
                                                <pre class="mb-0 mt-1"><?= htmlspecialchars(json_encode($activity['details']['new_value'], JSON_PRETTY_PRINT)) ?></pre>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
    .activity-timeline {
        position: relative;
    }

    .timeline-item {
        position: relative;
        padding-left: 0;
    }

    .timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 18px;
        top: 36px;
        bottom: -12px;
        width: 2px;
        background: #e9ecef;
    }

    .timeline-content pre {
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 8px;
        font-size: 0.75rem;
        max-height: 200px;
        overflow-y: auto;
    }
</style>