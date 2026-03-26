<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Homzinterio Elite | Client Portal</title>

    <!-- Favicons -->
    <link href="<?= BASE_PATH ?>/public/assets/icons/hzi.png" rel="icon">
    <link href="<?= BASE_PATH ?>/public/assets/icons/hzi.png" rel="apple-touch-icon">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Inter:wght@300;400;600&display=swap"
        rel="stylesheet">

    <!-- Vendor CSS -->
    <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #3730A3;
            --secondary: #6B7280;
            --background: #F8FAFC;
        }

        body {
            background-color: var(--background);
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 450px;
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.7);
        }

        .heading {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            color: #1E293B;
            letter-spacing: -0.5px;
        }

        .form-control {
            border-radius: 12px;
            padding: 12px 16px;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .form-control:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        .btn-primary {
            background: var(--primary);
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(79, 70, 229, 0.4);
        }

        .logo-box {
            margin-bottom: 30px;
        }

        .logo-box img {
            height: 50px;
        }

        .card-title {
            margin-bottom: 30px;
        }

        .input-group-text {
            border-radius: 0 12px 12px 0;
            background: #f8fafc;
            border-left: none;
            cursor: pointer;
        }

        .pass-input {
            border-right: none;
        }
    </style>
</head>

<body>

    <div class="login-card text-center">
        <div class="logo-box">
            <img src="<?= BASE_PATH ?>/public/assets/icons/hzi.png" alt="Homzinterio Logo">
        </div>

        <div class="card-title">
            <h2 class="heading mb-1">Elite Client Portal</h2>
            <p class="text-secondary small">Experience your design journey in real-time.</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger border-0 rounded-4 small py-3 mb-4">
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_PATH ?>/client/login" class="text-start">
            <div class="mb-4">
                <label class="form-label small fw-bold text-muted ms-1">Registered Email</label>
                <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
            </div>

            <div class="mb-5">
                <div class="d-flex justify-content-between">
                    <label class="form-label small fw-bold text-muted ms-1">Password</label>
                    <a href="<?= BASE_PATH ?>/forgot-password"
                        class="small text-decoration-none fw-semibold">Forgot?</a>
                </div>
                <div class="input-group">
                    <input type="password" name="password" id="clientPassword" class="form-control pass-input"
                        placeholder="••••••••" required>
                    <span class="input-group-text" onclick="togglePass()">
                        <i class="bi bi-eye text-muted" id="eyeIcon"></i>
                    </span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3">
                Sign In to Portal <i class="bi bi-arrow-right-short ms-2"></i>
            </button>
        </form>

        <p class="text-muted extra-small mt-4 mb-0" style="font-size: 0.75rem;">
            By signing in, you agree to our <a href="#" class="text-decoration-none">Privacy Policy</a>
        </p>
    </div>

    <script>
        function togglePass() {
            const input = document.getElementById('clientPassword');
            const icon = document.getElementById('eyeIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
</body>

</html>