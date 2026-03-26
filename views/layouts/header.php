<style>
    #header {
        background: rgba(255, 255, 255, 0.8) !important;
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        height: 70px;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 1050;
        padding: 0 24px !important;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .header-content-wrapper {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .nav-profile-pill {
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        padding: 6px 16px 6px 6px;
        border-radius: 100px;
        display: flex;
        align-items: center;
        gap: 12px;
        transition: all 0.3s;
        text-decoration: none !important;
        cursor: pointer;
    }

    .nav-profile-pill:hover {
        background: #fff;
        border-color: var(--carbon-active);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    }

    .profile-avatar-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.75rem;
    }

    .profile-name-text {
        font-family: "Outfit", sans-serif;
        font-weight: 700;
        font-size: 0.85rem;
        color: #1e293b;
    }

    .action-icon-btn {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        transition: all 0.2s;
        cursor: pointer;
        position: relative;
    }

    .action-icon-btn:hover {
        background: #f1f5f9;
        color: #1e293b;
        transform: translateY(-2px);
    }

    .logout-btn-premium {
        background: #fee2e2;
        color: #ef4444 !important;
        border-radius: 12px;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }

    .logout-btn-premium:hover {
        background: #ef4444;
        color: #fff !important;
        transform: rotate(15deg);
    }

    /* Adjust main content for fixed header */
    @media (min-width: 1200px) {
        #main { margin-top: 90px !important; }
    }
</style>

<header id="header" class="header d-flex align-items-center">
    <div class="header-content-wrapper">
        <div class="d-flex align-items-center gap-4">
            <div class="action-icon-btn toggle-sidebar-btn d-lg-none">
                <i class="bi bi-list fs-4"></i>
            </div>
            <a href="<?= BASE_PATH ?>/dashboard" class="d-flex align-items-center">
                <img src="<?= BASE_PATH ?>/public/assets/img/logo/hzi.png" alt="Logo" class="img-fluid"
                    style="height: 32px;" id="logo_superadmin">

            </a>
        </div>

        <nav class="header-nav">
            <ul class="d-flex align-items-center gap-1 m-0 p-0" style="list-style: none;">
                
                <li class="nav-item">
                    <?php include __DIR__ . '/../partials/notifications.php'; ?>
                </li>

                <li class="nav-item dropdown px-2">
                    <a class="nav-profile-pill dropdown-toggle-no-caret" href="#" data-bs-toggle="dropdown">
                        <div class="profile-avatar-circle shadow-sm"><?= strtoupper(substr($_SESSION['employee_name'], 0, 1)) ?></div>
                        <div class="profile-name-text d-none d-md-block"><?= $_SESSION['employee_name'] ?></div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-premium border-0 rounded-4 mt-3 p-2" style="min-width: 240px;">
                        <li class="dropdown-header text-start px-3 py-3">
                            <h6 class="mb-0 fw-black fs-6"><?= $_SESSION['employee_name'] ?></h6>
                            <span class="extra-small text-muted fw-bold ls-sm">User Role</span>
                        </li>
                        <li><hr class="dropdown-divider opacity-50"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center py-2 px-3 rounded-3" href="#">
                                <i class="bi bi-gear me-3 text-muted"></i>
                                <span class="fw-bold small">Settings</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item ms-2">
                    <a href="<?= BASE_PATH ?>/logout" class="logout-btn-premium" title="Logout">
                        <i class="bi bi-power fs-5"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</header>

<?php displayFlash(); ?>