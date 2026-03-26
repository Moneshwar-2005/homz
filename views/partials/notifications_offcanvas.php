<?php
$notifRepo = new NotificationRepository();
$notifService = new NotificationService($notifRepo);
$allNotifications = $notifService->getUnread($_SESSION['user_id']);
?>

<div class="offcanvas offcanvas-end border-0 shadow-lg d-flex flex-column" tabindex="-1" id="notificationsOffcanvas" aria-labelledby="notificationsOffcanvasLabel" style="width: 420px; background: #f8fafc; height: 100vh;">
    <div class="offcanvas-header bg-white border-bottom py-4 px-4 flex-shrink-0">
        <div>
            <h5 class="offcanvas-title fw-black d-flex align-items-center text-dark" id="notificationsOffcanvasLabel" style="font-family: 'Outfit', sans-serif; letter-spacing: -0.02em;">
                <i class="bi bi-lightning-charge-fill me-3 text-indigo fs-4"></i> Notification Center
            </h5>
            <p class="text-muted extra-small fw-bold m-0 mt-1 opacity-75">Your latest project updates and alerts</p>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <!-- Body with auto-scroll -->
    <div class="offcanvas-body p-0 flex-grow-1 overflow-y-auto">
        <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center sticky-top">
            <span class="text-muted extra-small fw-black ls-sm text-uppercase">Recent Alerts</span>
            <a href="<?= BASE_PATH ?>/notifications/mark-all-read" class="text-indigo fw-black extra-small text-decoration-none h-scale">
                <i class="bi bi-check-all me-1"></i> Mark all as read
            </a>
        </div>

        <div class="notifications-list">
            <?php if (empty($allNotifications)): ?>
                <div class="text-center py-5 px-4 h-100 d-flex flex-column align-items-center justify-content-center" style="min-height: 300px;">
                    <div class="p-5 rounded-5 bg-white shadow-sm border mb-4 d-inline-block">
                        <i class="bi bi-stars display-4 text-indigo opacity-25"></i>
                    </div>
                    <h6 class="fw-black text-dark mb-1">Queue Empty</h6>
                    <p class="text-muted small px-5 text-center">When you receive new alerts or project updates, they will appear here.</p>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($allNotifications as $n): 
                        $isRead = (bool)$n['is_read'];
                        $iconClass = $isRead ? 'bg-light text-muted' : 'bg-soft-indigo text-indigo';
                    ?>
                        <div class="list-group-item list-group-item-action p-4 border-0 border-bottom position-relative transition-all <?= $isRead ? 'opacity-75' : 'bg-white' ?>">
                            <a href="<?= BASE_PATH ?>/notifications/read?id=<?= $n['id'] ?>&go=<?= urlencode($n['related_url']) ?>" class="text-decoration-none d-block">
                                <?php if (!$isRead): ?>
                                    <div class="unread-pulse-dot"></div>
                                <?php endif; ?>

                                <div class="d-flex gap-3">
                                    <div class="notif-icon-box <?= $iconClass ?> rounded-circle flex-shrink-0">
                                        <i class="bi bi-bell-fill small"></i>
                                    </div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="mb-0 fw-black small text-dark tracking-tight"><?= htmlspecialchars($n['title']) ?></h6>
                                            <small class="text-muted opacity-50 fw-bold" style="font-size: 9px;"><?= date('h:i A', strtotime($n['created_at'])) ?></small>
                                        </div>
                                        <p class="mb-2 text-muted small lh-sm text-truncate-2"><?= htmlspecialchars($n['message']) ?></p>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="extra-small fw-bold text-indigo bg-soft-indigo rounded-pill px-2 py-0"><?= date('d M Y', strtotime($n['created_at'])) ?></span>
                                            <span class="extra-small text-muted opacity-50 fw-bold">ID: #<?= $n['id'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="p-4 bg-white border-top text-center flex-shrink-0">
        <p class="extra-small text-muted mb-0 fw-bold">End of notification archive</p>
    </div>
</div>

<style>
    .tracking-tight { letter-spacing: -0.01em; }
    .text-truncate-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .extra-small { font-size: 0.7rem; }
    .ls-sm { letter-spacing: 0.05em; }
    .h-scale:hover { transform: scale(1.05); }
    .transition-all { transition: all 0.2s ease; }
    .notif-icon-box { width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; }
    .bg-soft-indigo { background: rgba(79, 70, 229, 0.08); color: #4f46e5; }
    .text-indigo { color: #4f46e5; }
    
    .unread-pulse-dot {
        position: absolute;
        top: 25px;
        left: 10px;
        width: 8px;
        height: 8px;
        background: #4f46e5;
        border-radius: 50%;
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }

    .list-group-item-action:hover {
        background-color: #f1f5f9 !important;
        transform: translateX(4px);
    }
    
    .offcanvas-body::-webkit-scrollbar { width: 4px; }
    .offcanvas-body::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>

