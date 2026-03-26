<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Homzinterio | Login</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Vendor CSS -->
    <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= BASE_PATH ?>/public/assets/css/style.css" rel="stylesheet">

    <style>
        :root {
            --hzi-primary: #0f172a;
            --hzi-accent: #4f46e5;
            --hzi-bg-gradient: radial-gradient(circle at 0% 0%, #1e293b 0%, #0f172a 100%);
            --hzi-glass: rgba(255, 255, 255, 0.05);
            --hzi-border: rgba(255, 255, 255, 0.1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--hzi-bg-gradient);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            margin: 0;
            overflow: hidden;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--hzi-border);
            border-radius: 32px;
            padding: 3rem;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.5);
            position: relative;
            z-index: 10;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, transparent 100%);
            border-radius: 34px;
            z-index: -1;
        }

        h1, h5 {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
        }

        .brand-logo {
            height: 60px;
            margin-bottom: 2rem;
            filter: drop-shadow(0 0 20px rgba(79, 70, 229, 0.3));
        }

        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #fff;
            padding: 0.75rem 1rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--hzi-accent);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
            color: #fff;
        }

        .btn-login {
            background: #fff;
            color: #000;
            border: none;
            border-radius: 12px;
            padding: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(255, 255, 255, 0.3);
            background: #f8fafc;
        }

        .floating-bg {
            position: absolute;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            z-index: 1;
        }

        .bg-1 { top: -10%; right: -5%; }
        .bg-2 { bottom: -10%; left: -5%; }

        .input-group-text {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-left: none;
            color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 0.5rem;
        }

        .alert {
            background: rgba(220, 38, 38, 0.1);
            border: 1px solid rgba(220, 38, 38, 0.2);
            color: #f87171;
            border-radius: 12px;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>
    <div class="floating-bg bg-1"></div>
    <div class="floating-bg bg-2"></div>

    <div class="login-card text-center">
        <img src="<?= BASE_PATH ?>/public/assets/icons/hzi.png" alt="Homzinterio" class="brand-logo">
        <h5 class="mb-4">Staff Login</h5>

        <?php if (!empty($error)): ?>
            <div class="alert mb-4">
                <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_PATH ?>/login" class="text-start">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="name@homzinterio.com" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="yourPassword" class="form-control" placeholder="••••••••" required>
                    <span class="input-group-text" id="togglePassword">
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </span>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100 py-3 mb-3">
                Login <i class="bi bi-arrow-right ms-2"></i>
            </button>
            
            <p class="text-center mt-4 small opacity-50">
                &copy; <?= date('Y') ?> Homzinterio Private Limited
            </p>
        </form>
    </div>

    <script>
        const togglePassword = document.getElementById("togglePassword");
        const passwordInput = document.getElementById("yourPassword");
        const toggleIcon = document.getElementById("toggleIcon");

        togglePassword.addEventListener("click", () => {
            const type = passwordInput.type === "password" ? "text" : "password";
            passwordInput.type = type;
            toggleIcon.classList.toggle("bi-eye");
            toggleIcon.classList.toggle("bi-eye-slash");
        });
    </script>
</body>
</html>
