<?php
$notificationRepo = new NotificationRepository();
$notificationService = new NotificationService($notificationRepo);

$notifications = $notificationService->getUnread($_SESSION['user_id']);
$count = $notificationService->unreadCount($_SESSION['user_id']);
// Limit display to 20 recent unread
$recentNotifications = array_slice($notifications, 0, 20);
?>

<div class="dropdown">
    <button class="btn btn-light position-relative p-2 rounded-3 hover-lift border-0 shadow-none bg-transparent" type="button" id="notificationDropdownBtn"
        data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-bell" style="color: #292a2b; font-size: 24px;"></i>
        <?php if ($count > 0): ?>
            <span class="position-absolute translate-middle badge rounded-pill bg-danger border border-white" style="top: 10px; right: -5px; font-size: 0.6rem;">
                <?= $count > 99 ? '99+' : $count ?>
            </span>
        <?php endif; ?>
    </button>

    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 mt-3 py-0 overflow-hidden" aria-labelledby="notificationDropdownBtn"
        style="width: 380px;">

        <li class="dropdown-header bg-light py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-black m-0 text-dark">Notifications</h6>
            <?php if ($count > 0): ?>
                <span class="badge bg-primary rounded-pill px-3 py-1 fw-bold extra-small"><?= $count ?> New</span>
            <?php endif; ?>
        </li>

        <li class="p-0">
            <div class="notif-scroll-area" style="max-height: 480px; overflow-y: auto;">
                <?php if (empty($recentNotifications)): ?>
                    <div class="dropdown-item text-center py-5 opacity-50">
                        <i class="bi bi-bell-slash display-5 mb-3 text-muted"></i>
                        <p class="small fw-bold">No new notifications</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentNotifications as $n): ?>
                        <a class="dropdown-item p-3 border-bottom d-flex gap-3 hover-highlight"
                            href="<?= BASE_PATH ?>/notifications/read?id=<?= $n['id'] ?>&go=<?= urlencode($n['related_url']) ?>">
                            <div class="p-2 bg-soft-blue text-blue rounded-circle flex-shrink-0" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                                <i class="bi bi-lightning-fill small"></i>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <h6 class="mb-1 fw-bold small text-dark"><?= htmlspecialchars($n['title']) ?></h6>
                                <p class="mb-1 text-muted small text-truncate-2"><?= htmlspecialchars($n['message']) ?></p>
                                <small class="text-muted extra-small d-flex align-items-center">
                                    <i class="bi bi-clock me-1"></i> <?= date('d M, H:i', strtotime($n['created_at'])) ?>
                                </small>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </li>

        <li class="p-3 bg-light text-center">
            <button class="btn btn-sm btn-dark w-100 rounded-pill fw-bold py-2 shadow-sm" type="button" 
                    data-bs-toggle="offcanvas" data-bs-target="#notificationsOffcanvas">
                See All Notifications <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </li>
    </ul>
</div>

<style>
.text-truncate-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.bg-soft-blue { background: rgba(13, 110, 253, 0.1); color: #0d6efd; }
.hover-highlight:hover { background-color: #f7f9fc !important; }
.notif-scroll-area::-webkit-scrollbar { width: 4px; }
.notif-scroll-area::-webkit-scrollbar-thumb { background: #e0e0e0; border-radius: 10px; }
.extra-small { font-size: 0.7rem; }
</style>

<?php include __DIR__ . '/notifications_offcanvas.php'; ?>