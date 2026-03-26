<?php
// Breadcrumb
$breadcrumb = [
    'title' => 'Executive Dashboard',
    'items' => [['label' => 'Dashboard']],
];

// Data Setup (Extracted from $data passed by controller)
$isSuperadmin = in_array(strtolower($_SESSION['user_role'] ?? ''), ['superadmin', 'admin']);
$projectRepo = new ProjectRepository();
$requestService = new RequestService($projectRepo, new EstimateRepository(), new NotificationService(new NotificationRepository()), new EmployeeRepository());
$allPendings = $requestService->getRequests('pending', [], $_SESSION['user_employee_id'], $isSuperadmin);
$recentReqs = array_slice($allPendings, 0, 5);
$count = count($allPendings);

// Notification Count
$notifRepo = new NotificationRepository();
$notifService = new NotificationService($notifRepo);
$notifCount = $notifService->unreadCount($_SESSION['user_id']);
$dashboardNotifs = $notifService->getUnread($_SESSION['user_id']);
$recentActivity = array_slice($dashboardNotifs, 0, 3);
?>

<div class="hz-dashboard animate__animated animate__fadeIn">
    <!-- Header: Greeting & Quick Actions -->
    <div class="d-flex flex-wrap align-items-end justify-content-between mb-5 gap-4">
        <div>
            <h5 class="section-tag mb-2">Overview</h5>
            <h1 class="display-5 fw-black text-dark tracking-tighter mb-1">
                Welcome, <span class="text-indigo"><?= explode(' ', $_SESSION['employee_name'] ?? 'Team')[0] ?></span>.
            </h1>
            <p class="text-muted fw-bold small m-0 ls-sm">
                <i class="bi bi-clock-history me-2"></i>Last activity sync was <?= date('h:i A') ?>
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">

            <a href="<?= BASE_PATH ?>/projects?action=create" class="btn btn-dark rounded-4 px-4 py-2 fw-black shadow-sm h-100">
                <i class="bi bi-plus-lg me-2"></i>Create Project
            </a>
        </div>
    </div>

    <div class="row g-5">
        <!-- Main Column: Primary Workflow -->
        <div class="col-lg-8">
            <div class="d-flex align-items-center justify-content-between mb-4 px-2">
                <h4 class="fw-black text-dark m-0">Pending Approvals</h4>
                <div class="d-flex gap-2">
                     <button class="btn btn-white btn-sm border rounded-pill fw-bold px-3 shadow-none">All Cities <i class="bi bi-chevron-down ms-1"></i></button>
                     <a href="<?= BASE_PATH ?>/projects/requests" class="btn btn-link btn-sm text-indigo fw-black text-decoration-none">Open Full List</a>
                </div>
            </div>

            <!-- Enhanced Table -->
            <div class="glass-container p-4 rounded-5 border border-white mb-5">
                <div class="table-responsive">
                    <table class="table table-borderless align-middle m-0">
                        <thead class="text-muted extra-small text-uppercase fw-black ls-lg">
                            <tr>
                                <th class="pb-3">Project & Priority</th>
                                <th class="pb-3 text-center">Type</th>
                                <th class="pb-3 text-center">Identity</th>
                                <th class="pb-3 text-end pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentReqs)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5">
                                        <div class="p-5">
                                            <i class="bi bi-check2-circle display-4 text-emerald opacity-25 mb-3 d-block"></i>
                                            <h6 class="fw-black text-dark mb-1">Queue Empty</h6>
                                            <p class="text-muted small m-0">All requests have been successfully verified.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: foreach ($recentReqs as $r): 
                                $isDiscount = ($r['request_type'] == 'special_discount');
                                $typeLabel = $isDiscount ? 'Discount' : 'Complimentary';
                                $typeCol = $isDiscount ? 'indigo' : 'emerald';
                                ?>
                                <tr class="op-row">
                                    <td class="py-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="dot-status bg-<?= $typeCol ?>"></div>
                                            <div>
                                                <div class="fw-black text-dark fs-6 mb-0"><?= htmlspecialchars($r['project_name']) ?></div>
                                                <small class="text-muted fw-bold extra-small text-uppercase ls-sm"><?= date('d M, Y', strtotime($r['created_at'])) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                         <span class="badge bg-grad-<?= $typeCol ?> rounded-pill px-3 py-2 extra-small fw-black shadow-none border-0">
                                            <?= strtoupper($typeLabel) ?>
                                         </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex align-items-center gap-2 bg-light rounded-pill px-3 py-1 border">
                                            <span class="extra-small fw-black text-dark"><?= htmlspecialchars($r['created_by_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="<?= BASE_PATH ?>/projects/requests" class="btn btn-dark btn-sm rounded-pill px-4 fw-black shadow-sm">Process</a>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <h4 class="fw-black text-dark mb-4 px-2">Recent Activity</h4>
            <div class="activity-timeline position-relative px-2">
               <?php foreach (array_slice($recentActivity ?? [], 0, 4) as $act): ?>
                <div class="activity-item pb-5 position-relative">
                    <div class="activity-marker shadow-sm"></div>
                    <div class="activity-content bg-white p-4 rounded-5 border shadow-sm ms-4">
                         <div class="d-flex justify-content-between mb-2">
                            <span class="badge bg-indigo bg-opacity-10 text-indigo rounded-pill px-2 py-1 extra-small fw-black ls-sm"><?= htmlspecialchars($act['title']) ?></span>
                            <small class="text-muted extra-small fw-bold ls-sm"><?= date('h:i A', strtotime($act['created_at'])) ?></small>
                         </div>
                         <p class="small text-dark m-0 fw-bold"><?= htmlspecialchars($act['message']) ?></p>
                    </div>
                </div>
               <?php endforeach; ?>
               
               <?php if (empty($recentActivity)): ?>
                <div class="text-center py-5">
                     <div class="p-5 rounded-5 bg-light border border-dashed text-muted">
                        <i class="bi bi-stars fs-4 d-block mb-2"></i>
                        <span class="extra-small fw-black ls-sm uppercase">No Recent Activity</span>
                     </div>
                </div>
               <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar: Shortcuts & Notifications -->
        <div class="col-lg-4">
             <h4 class="fw-black text-dark mb-4">Quick Actions</h4>
             <div class="row g-3 mb-5">
                <div class="col-12">
                    <a href="<?= BASE_PATH ?>/projects?action=create" class="quick-cmd-btn bg-white border shadow-sm rounded-4 p-3 d-flex align-items-center text-decoration-none">
                        <div class="cmd-icon-box bg-soft-orange text-orange me-3 shadow-none" style="width: 42px; height: 42px; min-width: 42px;"><i class="bi bi-plus-circle-fill fs-6"></i></div>
                        <div>
                            <h6 class="fw-black text-dark mb-0 small">Create Project</h6>
                            <p class="extra-small text-muted fw-bold m-0 ls-sm">Add New Engagement</p>
                        </div>
                    </a>
                </div>
                <div class="col-12">
                    <a href="<?= BASE_PATH ?>/sales/products" class="quick-cmd-btn bg-white border shadow-sm rounded-4 p-3 d-flex align-items-center text-decoration-none">
                        <div class="cmd-icon-box bg-soft-emerald text-emerald me-3 shadow-none" style="width: 42px; height: 42px; min-width: 42px;"><i class="bi bi-box-fill fs-6"></i></div>
                        <div>
                            <h6 class="fw-black text-dark mb-0 small">View Catalog</h6>
                            <p class="extra-small text-muted fw-bold m-0 ls-sm">Browse Items</p>
                        </div>
                    </a>
                </div>
                <div class="col-12">
                    <a href="#" class="quick-cmd-btn bg-white border shadow-sm rounded-4 p-3 d-flex align-items-center text-decoration-none">
                        <div class="cmd-icon-box bg-soft-crimson text-crimson me-3 shadow-none" style="width: 42px; height: 42px; min-width: 42px;"><i class="bi bi-gear-wide-connected fs-6"></i></div>
                        <div>
                            <h6 class="fw-black text-dark mb-0 small">Settings</h6>
                            <p class="extra-small text-muted fw-bold m-0 ls-sm">System Workspace</p>
                        </div>
                    </a>
                </div>
            </div>

            <div class="mt-4 p-5 rounded-5 bg-grad-indigo text-white shadow-lg text-center position-relative overflow-hidden">
                <h5 class="fw-black mb-1">Notifications</h5>
                <p class="text-white text-opacity-75 small mb-4 fw-bold">You have <?= $notifCount ?? 0 ?> alerts waiting.</p>
                <button type="button" data-bs-toggle="offcanvas" data-bs-target="#notificationsOffcanvas" class="btn btn-white btn-sm px-4 rounded-pill fw-black shadow-sm hZI-hover">Open Hub</button>
                <div class="decor-circle-white"></div>
            </div>
        </div>
    </div>
</div>

<script>


    // Keyboard Shortcut Mock

</script>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@900&display=swap');

    :root {
        --hzi-indigo: #4f46e5;
        --hzi-crimson: #f43f5e;
        --hzi-emerald: #10b981;
        --hzi-orange: #f59e0b;
        --soft-indigo: rgba(79, 70, 229, 0.08);
        --soft-blue: rgba(13, 110, 253, 0.05);
        --soft-emerald: rgba(16, 185, 129, 0.08);
        --soft-orange: rgba(245, 158, 11, 0.08);
        --soft-crimson: rgba(244, 63, 94, 0.08);
    }

    .fw-black { font-weight: 800 !important; }
    .display-5, .display-6 { font-family: 'Outfit', sans-serif !important; letter-spacing: -0.04em !important; }
    .tracking-tighter { letter-spacing: -0.05em; }
    .ls-sm { letter-spacing: 0.02em; }
    .ls-lg { letter-spacing: 0.15em; }
    .extra-small { font-size: 0.65rem; }

    .hz-dashboard { padding: 1.5rem 0.5rem; }



    /* Op Table */
    .glass-container { background: rgba(255,255,255,0.6); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); box-shadow: 0 40px 100px -20px rgba(0,0,0,0.03); }
    .op-row { transition: all 0.3s; border-radius: 24px; }
    .op-row:hover { background: #fff; transform: scale(1.005); box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05); cursor: pointer; }
    .dot-status { width: 8px; height: 32px; border-radius: 100px; }
    .bg-grad-indigo { background: linear-gradient(135deg, var(--hzi-indigo) 0%, #6366f1 100%) !important; }
    .bg-grad-emerald { background: linear-gradient(135deg, var(--hzi-emerald) 0%, #34d399 100%) !important; }
    
    /* Quick Cmd */
    .quick-cmd-btn { transition: all 0.3s ease; border-color: rgba(0,0,0,0.05) !important; position: relative; overflow: hidden; }
    .quick-cmd-btn:hover { border-color: var(--hzi-indigo) !important; transform: translateY(-5px); box-shadow: 0 20px 40px -10px rgba(0,0,0,0.05); color: inherit; }
    .cmd-icon-box { width: 50px; height: 50px; border-radius: 16px; display: flex; align-items: center; justify-content: center; }
    
    /* Activity Feed */
    .activity-marker { position: absolute; left: 0; top: 10px; width: 12px; height: 12px; background: var(--hzi-indigo); border-radius: 50%; border: 3px solid #fff; box-shadow: 0 0 0 4px var(--soft-indigo); z-index: 2; }
    .activity-timeline::before { content: ''; position: absolute; left: 5px; top: 10px; bottom: 0; width: 2px; background: #eef2f6; z-index: 1; }
    
    /* Utility */
    .section-tag { font-size: 10px; font-weight: 900; background: var(--soft-emerald); color: var(--hzi-emerald); padding: 4px 12px; border-radius: 100px; display: inline-block; text-transform: uppercase; letter-spacing: 1px; }
    .no-outline:focus { outline: none; }
    .bg-soft-orange { background: var(--soft-orange); }
    .text-orange { color: var(--hzi-orange); }
    .text-emerald { color: var(--hzi-emerald); }
    .text-indigo { color: var(--hzi-indigo); }
    .text-crimson { color: var(--hzi-crimson); }
    .bg-soft-emerald { background: var(--soft-emerald); }
    .bg-soft-crimson { background: var(--soft-crimson); }
    .decor-circle-white { position: absolute; top: -50px; right: -50px; width: 150px; height: 150px; background: rgba(255,255,255,0.1); border-radius: 50%; }
    .hZI-hover:hover { transform: scale(1.05); }

    @keyframes pulse-emerald { 0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); } 70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); } 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); } }
</style>