<header id="header" class="header d-flex align-items-center p-3">
    <div class="d-flex align-items-center justify-content-between">
        <i class="bi bi-list toggle-sidebar-btn"></i>
        <a href="<?= BASE_PATH ?>/dashboard">
            <img src="<?= BASE_PATH ?>/public/assets/img/logo/hzi.png" alt="Logo" class="img-fluid d-block" style="height: 40px;" id="logo_superadmin">
        </a>
    </div>
    <nav class="header-nav ms-auto">
        <ul class="d-flex align-items-center">
            <li class="nav-item d-flex align-items-center pe-3">
                <?php include __DIR__ . '/../partials/notifications.php'; ?>
            </li>
            <li class="nav-item dropdown pe-3">
                <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-4 me-2"></i>
                    <span class="d-none d-md-block dropdown-toggle ps-2"><?= $_SESSION['employee_name'] ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile shadow border-0">
                    <li class="dropdown-header text-start px-3 py-2">
                        <h6 class="mb-0 fw-bold"><?= $_SESSION['employee_name'] ?></h6>
                        <span class="small text-muted">User Account</span>
                    </li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center py-2 px-3" href="<?= BASE_PATH ?>/change-password">
                            <i class="bi bi-gear me-2"></i>
                            <span>Change Password</span>
                        </a>
                    </li>
                </ul>
            </li>
            <li class="nav-item d-flex align-items-center px-2">
                <a href="<?= BASE_PATH ?>/logout" title="Logout">
                    <i class="bi bi-box-arrow-right" style="color: #292a2b; font-size: 30px; font-weight: bold;"></i>
                </a>
            </li>
        </ul>
    </nav>
</header>

<?php displayFlash(); ?>