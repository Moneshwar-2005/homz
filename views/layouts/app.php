<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?= $title ?? 'ERP' ?></title>

  <!-- Favicons -->
  <link href="<?= BASE_PATH ?>/public/assets/icons/icon-192x192.png" rel="icon">
  <link href="<?= BASE_PATH ?>/public/assets/icons/icon-192x192.png" rel="apple-touch-icon">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

  <!-- PWA Support -->
  <link rel="manifest" href="<?= BASE_PATH ?>/manifest.json">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="HZ ERP">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="theme-color" content="#0f172a">

  <!-- Vendor CSS -->
  <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= BASE_PATH ?>/public/assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="<?= BASE_PATH ?>/public/assets/vendor/simple-datatables/style.css" rel="stylesheet">

  <!-- Main CSS -->
  <link href="<?= BASE_PATH ?>/public/assets/css/style.css" rel="stylesheet">
  <!-- Custom Alerts CSS -->
  <link href="<?= BASE_PATH ?>/public/assets/css/custom-alerts.css" rel="stylesheet">

  <!-- jQuery UI CSS for sortable styling -->
  <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

  <!-- jQuery and jQuery UI for drag-and-drop functionality -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>

<body class="gradient-body splash-active">
  
  <!-- PWA Splash Screen -->
  <div id="pwa-splash-screen">
      <video id="splash-video" muted playsinline autoplay>
          <source src="<?= BASE_PATH ?>/public/assets/img/flashscreen video.mp4" type="video/mp4">
      </video>
  </div>


  <!-- Main Layout -->
  <?php include __DIR__ . '/sidebar.php'; ?>
  <?php include __DIR__ . '/header.php'; ?>

  <main id="main" class="main">
    <?php include $view; ?>
  </main>

  <!-- Modals & Utilities -->
  <?php include __DIR__ . '/search.php'; ?>
  <?php include __DIR__ . '/footer.php'; ?>

  <!-- Custom Scripts -->
  <script src="<?= BASE_PATH ?>/public/assets/js/custom-alerts.js"></script>


  <script>
    // PWA Service Worker Registration
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('<?= BASE_PATH ?>/sw.js', { scope: '<?= BASE_PATH ?>/' })
          .then(reg => {
            console.log('ERP SW Registered:', reg.scope);

            // Check for updates periodically
            setInterval(() => { reg.update().catch(err => console.log('SW Update Check Failed', err)); }, 60 * 60 * 1000);

            // Setup push notifications after SW is ready
            setupPushNotifications(reg);
          })
          .catch(err => console.log('ERP SW Failed', err));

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

    // VAPID Public Key (must match backend WebPushSender.php)
    const VAPID_PUBLIC_KEY = 'BEl2sQNVVfIVnqtUivGbYz0bKA2DvLPMDY8pRNIUjT5c9rN0X5EkKFi5xRvGFOx5WmQ6UBITJxvBhzMPkVNuYFI';

    function urlBase64ToUint8Array(base64String) {
      const padding = '='.repeat((4 - base64String.length % 4) % 4);
      const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
      const rawData = window.atob(base64);
      const outputArray = new Uint8Array(rawData.length);
      for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
      }
      return outputArray;
    }

    async function setupPushNotifications(swRegistration) {
      if (!('PushManager' in window)) {
        console.log('[Push] Not supported in this browser');
        return;
      }

      const currentPermission = Notification.permission;

      // Already denied — don't ask again
      if (currentPermission === 'denied') return;

      // Already subscribed — sync with server
      const existingSub = await swRegistration.pushManager.getSubscription();
      if (existingSub) {
        await sendSubscriptionToServer(existingSub);
        return;
      }

      // Not subscribed yet — ask after a short delay (non-intrusive)
      if (currentPermission === 'default') {
        setTimeout(async () => {
          try {
            const permission = await Notification.requestPermission();
            if (permission === 'granted') {
              await subscribeToPush(swRegistration);
            }
          } catch (e) {
            console.log('[Push] Permission request failed:', e);
          }
        }, 3000);
      } else if (currentPermission === 'granted') {
        await subscribeToPush(swRegistration);
      }
    }

    async function subscribeToPush(swRegistration) {
      try {
        const subscription = await swRegistration.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY)
        });
        console.log('[Push] Subscribed:', subscription.endpoint);
        await sendSubscriptionToServer(subscription);
      } catch (e) {
        console.log('[Push] Subscribe failed:', e);
      }
    }

    async function sendSubscriptionToServer(subscription) {
      try {
        const subJson = subscription.toJSON();
        await fetch('<?= BASE_PATH ?>/api/push/subscribe', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            endpoint: subJson.endpoint,
            keys: {
              p256dh: subJson.keys.p256dh,
              auth: subJson.keys.auth,
            }
          })
        });
      } catch (e) {
        console.log('[Push] Failed to sync subscription:', e);
      }
    }


    // PWA Install Prompt
    let deferredPrompt;
    const installBtn = document.getElementById('pwa-install-btn');
    const installWrapper = document.getElementById('pwa-install-wrapper');

    window.addEventListener('beforeinstallprompt', (e) => {
      e.preventDefault();
      deferredPrompt = e;
      if (installBtn) {
        installBtn.style.display = 'inline-flex';
      }
      if (installWrapper) {
        installWrapper.style.cssText = 'display:flex!important; align-items:center;';
      }
    });

    if (installBtn) {
      installBtn.addEventListener('click', async () => {
        if (deferredPrompt) {
          deferredPrompt.prompt();
          const { outcome } = await deferredPrompt.userChoice;
          console.log('PWA Install outcome:', outcome);
          deferredPrompt = null;
          installBtn.style.display = 'none';
          if (installWrapper) installWrapper.style.display = 'none';
        }
      });
    }

    window.addEventListener('appinstalled', () => {
      if (installBtn) installBtn.style.display = 'none';
      if (installWrapper) installWrapper.style.display = 'none';
      console.log('PWA was installed!');
    });

    const togglePassword = document.getElementById("togglePassword");
    const passwordInput = document.getElementById("yourPassword");
    const toggleIcon = document.getElementById("toggleIcon");

    if (togglePassword && passwordInput && toggleIcon) {
      togglePassword.addEventListener("click", function () {
        const type = passwordInput.getAttribute("type") === "password" ? "text" : "password";
        passwordInput.setAttribute("type", type);
        toggleIcon.classList.toggle("bi-eye");
        toggleIcon.classList.toggle("bi-eye-slash");
      });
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
        // Fallback: If video fails or takes too long, hide splash after 5s
        setTimeout(hideSplash, 6000);
        
        // Ensure video starts playing (some browsers need interaction but muted should work)
        video.play().catch(e => {
            console.log('Splash video play failed, hiding...', e);
            hideSplash();
        });
      } else {
        hideSplash();
      }
    });
  </script>
</body>

</html>