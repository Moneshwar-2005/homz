<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>
        <?= $title ?? 'Client Portal' ?>
    </title>

    <!-- Favicons -->
    <link href="<?= BASE_PATH ?>/public/assets/icons/icon-192x192.png" rel="icon">
    <link href="<?= BASE_PATH ?>/public/assets/icons/icon-192x192.png" rel="apple-touch-icon">

    <!-- PWA Support -->
    <link rel="manifest" href="<?= BASE_PATH ?>/manifest.json">
    <meta name="theme-color" content="#0f172a">
    <link rel="apple-touch-icon" href="<?= BASE_PATH ?>/public/assets/icons/hzi.png">

    <!-- CSS Assets -->
    <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_PATH ?>/public/assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
    <link href="<?= BASE_PATH ?>/public/assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');

        :root {
            --hzi-primary: #0f172a;
            --hzi-accent: #4f46e5;
            --hzi-bg: #f8fafc;
            --hzi-glass: rgba(255, 255, 255, 0.75);
            --hzi-card-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.05);
            --hzi-radius: 24px;
        }

        body {
            background-color: #f1f5f9;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #1e293b;
            padding-bottom: 40px;
            letter-spacing: -0.01em;
        }

        h1,
        h2,
        h3,
        h4,
        .fw-black {
            font-family: 'Outfit', sans-serif !important;
            font-weight: 800 !important;
            color: var(--hzi-primary);
        }

        .portal-nav {
            background: var(--hzi-glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            padding: 1rem 2rem;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.02);
            z-index: 1050;
        }

        .main-content {
            max-width: 1140px;
            margin: 1rem auto;
            padding: 0 1.5rem;
        }

        .logo-img {
            height: 36px;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        .user-profile-toggle {
            background: #fff;
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 100px;
            padding: 6px 16px 6px 6px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
        }

        .avatar-circle {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--hzi-primary), #334155);
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }

        /* Bottom Nav - Neo-elegant */
        .bottom-nav {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 30px;
            display: none;
            justify-content: space-around;
            padding: 12px 10px;
            z-index: 1000;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .nav-item-mobile {
            text-align: center;
            color: rgba(255, 255, 255, 0.5);
            text-decoration: none;
            font-size: 0.65rem;
            font-weight: 700;
            flex: 1;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-item-mobile i {
            display: block;
            font-size: 1.4rem;
            margin-bottom: 2px;
            transition: transform 0.3s ease;
        }

        .nav-item-mobile.active {
            color: #fff;
        }

        .nav-item-mobile.active i {
            transform: translateY(-4px);
            color: #818cf8;
        }

        .nav-item-mobile.active::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
            width: 4px;
            height: 4px;
            background: #818cf8;
            border-radius: 50%;
        }

        @media (max-width: 768px) {
            .bottom-nav {
                display: flex;
            }

            .portal-nav {
                padding: 0.8rem 1rem;
            }

            .portal-nav .portal-actions a {
                display: none;
            }

            body {
                padding-bottom: 110px;
            }

            .main-content {
                margin-top: 1rem;
            }
        }

        /* Utility Components */
        .glass-card {
            background: #fff;
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: var(--hzi-radius);
            box-shadow: var(--hzi-card-shadow);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 50px -15px rgba(0, 0, 0, 0.08);
        }
    </style>
</head>

<body class="splash-active">
    <!-- PWA Splash Screen -->
    <div id="pwa-splash-screen">
        <video id="splash-video" muted playsinline autoplay>
            <source src="<?= BASE_PATH ?>/public/assets/img/flashscreen video.mp4" type="video/mp4">
        </video>
    </div>
    <nav class="portal-nav d-flex justify-content-between align-items-center sticky-top">
        <div class="portal-logo d-flex align-items-center gap-2">
            <img src="<?= BASE_PATH ?>/public/assets/icons/hzi.png" alt="Logo" class="logo-img">
            <span class="fs-5 fw-black text-slate">Homzinterio</span>
        </div>
        <div class="portal-actions d-flex align-items-center gap-2">
            <!-- PWA Install Button -->
            <button id="pwa-install-btn"
                style="display:none; align-items:center; gap:6px; background:#0f172a; color:#fff; border:none; border-radius:12px; padding:8px 16px; font-size:13px; font-weight:700; cursor:pointer; transition:all 0.2s;"
                onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                <i class="bi bi-download" style="font-size:14px;"></i>
                <span class="d-none d-sm-inline">Install App</span>
            </button>
            <div class="user-profile-toggle shadow-sm text-slate bg-white">
                <div class="avatar-circle">
                    <?= strtoupper(substr($_SESSION['employee_name'] ?? 'U', 0, 1)) ?>
                </div>
                <span class="d-none d-sm-inline fw-bold opacity-75">
                    <?= htmlspecialchars($_SESSION['employee_name'] ?? 'Client') ?>
                </span>
            </div>
            <a href="<?= BASE_PATH ?>/logout" class="btn btn-dark btn-sm rounded-pill px-4 fw-bold">Logout</a>
        </div>
    </nav>

    <!-- Mobile Bottom Navigation -->
    <div class="bottom-nav">
        <a href="#" class="nav-item-mobile active" onclick="switchTab('overview', this); return false;">
            <i class="bi bi-grid-fill"></i>
            Home
        </a>
        <a href="#" class="nav-item-mobile" onclick="switchTab('timeline', this); return false;">
            <i class="bi bi-layers-half"></i>
            Track
        </a>
        <a href="#" class="nav-item-mobile" onclick="switchTab('payments', this); return false;">
            <i class="bi bi-wallet2"></i>
            Finance
        </a>
        <a href="#" class="nav-item-mobile" onclick="switchTab('docs', this); return false;">
            <i class="bi bi-archive-fill"></i>
            Vault
        </a>
        <a href="<?= BASE_PATH ?>/logout" class="nav-item-mobile text-danger">
            <i class="bi bi-box-arrow-right"></i>
            Exit
        </a>
    </div>

    <main class="main-content">
        <?php include $view; ?>
    </main>

    <footer class="py-5 text-center text-muted extra-small d-none d-md-block">
        &copy; <?= date('Y') ?> Homzinterio Private Limited.
    </footer>

    <script src="<?= BASE_PATH ?>/public/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?= BASE_PATH ?>/sw.js', { scope: '<?= BASE_PATH ?>/' })
                    .then(reg => {
                        console.log('Client SW Registered:', reg.scope);

                        // Check for updates periodically
                        setInterval(() => { reg.update().catch(err => console.log('SW Update Check Failed', err)); }, 60 * 60 * 1000);
                    })
                    .catch(err => console.log('SW Failed', err));

                // Reload the page when a new service worker takes over
                let refreshing = false;
                navigator.serviceWorker.addEventListener('controllerchange', () => {
                    if (!refreshing) {
                        window.location.reload();
                        refreshing = true;
                    }
                });
            });
        }

        // PWA Install Prompt Logic
        let deferredInstallPrompt;
        const clientInstallBtn = document.getElementById('pwa-install-btn');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredInstallPrompt = e;
            if (clientInstallBtn) {
                clientInstallBtn.style.display = 'inline-flex';
            }
        });

        if (clientInstallBtn) {
            clientInstallBtn.addEventListener('click', async () => {
                if (deferredInstallPrompt) {
                    deferredInstallPrompt.prompt();
                    const { outcome } = await deferredInstallPrompt.userChoice;
                    console.log('Install outcome:', outcome);
                    deferredInstallPrompt = null;
                    clientInstallBtn.style.display = 'none';
                }
            });
        }

        window.addEventListener('appinstalled', () => {
            if (clientInstallBtn) clientInstallBtn.style.display = 'none';
        });

        function switchTab(tabId, clickedEl) {
            // Use the desktop tab button — Bootstrap 5 Tab API handles all state
            const tabTrigger = document.getElementById(tabId + '-tab');
            if (tabTrigger) {
                const bsTab = new bootstrap.Tab(tabTrigger);
                bsTab.show();
            }

            // Update mobile bottom nav active state
            document.querySelectorAll('.nav-item-mobile').forEach(el => {
                el.classList.remove('active');
            });
            if (clickedEl) clickedEl.classList.add('active');

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Splash Screen Logic
        document.addEventListener('DOMContentLoaded', () => {
            const splash = document.getElementById('pwa-splash-screen');
            const video = document.getElementById('splash-video');
            const body = document.body;
            
            const hideSplash = () => {
                if (splash && !splash.classList.contains('fade-out')) {
                    splash.classList.add('fade-out');
                    body.classList.remove('splash-active');
                    setTimeout(() => splash.remove(), 600);
                }
            };

            if (video) {
                video.addEventListener('ended', hideSplash);
                setTimeout(hideSplash, 6000);
                video.play().catch(e => {
                    console.log('Splash video failed', e);
                    hideSplash();
                });
            } else {
                hideSplash();
            }
        });
    </script>
</body>

</html>