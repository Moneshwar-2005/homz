<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Reset Password | Homzinterio ERP</title>

  <!-- Google Fonts -->
  <link
    href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700|Nunito:300,400,600,700|Poppins:300,400,500,600,700"
    rel="stylesheet">

  <!-- Vendor CSS -->
  <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_PATH ?>/public/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= BASE_PATH ?>/public/assets/css/style.css" rel="stylesheet">

  <style>
    :root {
      --primary-color: #4154f1;
      --secondary-color: #717ff5;
      --dark-bg: #0f172a;
    }

    body {
      background: radial-gradient(circle at top right, #1e293b, #0f172a);
      color: #f8fafc;
      font-family: 'Poppins', sans-serif;
      min-vh: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .reset-card {
      background: rgba(30, 41, 59, 0.7);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 20px;
      padding: 3rem;
      width: 100%;
      max-width: 450px;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
      animation: fadeIn 0.6s ease-out;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .logo-section img {
      height: 70px;
      margin-bottom: 2rem;
      filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.2));
    }

    .card-title {
      font-weight: 700;
      color: #fff;
      margin-bottom: 0.5rem;
      letter-spacing: -0.5px;
    }

    .card-subtitle {
      color: #94a3b8;
      font-size: 0.9rem;
      margin-bottom: 2rem;
    }

    .form-label {
      color: #cbd5e1;
      font-weight: 500;
      font-size: 0.85rem;
    }

    .form-control {
      background: rgba(15, 23, 42, 0.6);
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: #fff;
      padding: 0.75rem 1rem;
      border-radius: 10px;
      transition: all 0.3s;
    }

    .form-control:focus {
      background: rgba(15, 23, 42, 0.8);
      border-color: var(--primary-color);
      box-shadow: 0 0 0 4px rgba(65, 84, 241, 0.2);
      color: #fff;
    }

    .btn-primary {
      background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
      border: none;
      padding: 0.75rem;
      border-radius: 10px;
      font-weight: 600;
      margin-top: 1rem;
      transition: transform 0.2s;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 15px -3px rgba(65, 84, 241, 0.4);
    }

    .alert {
      background: rgba(239, 68, 68, 0.1);
      border: 1px solid rgba(239, 68, 68, 0.2);
      color: #f87171;
      border-radius: 10px;
      font-size: 0.85rem;
    }

    .password-field {
      position: relative;
    }

    .password-toggle {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      cursor: pointer;
      z-index: 10;
    }
  </style>
</head>

<body>

  <div class="reset-card text-center">
    <div class="logo-section">
      <img src="<?= BASE_PATH ?>/public/assets/img/selecth.jpeg" alt="Logo">
    </div>

    <h1 class="card-title h3">Create New Password</h1>
    <p class="card-subtitle">Please choose a strong password that you haven't used before.</p>

    <?php displayFlash(); ?>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger mb-4"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_PATH ?>/reset-password" class="text-start" id="resetForm">
      <input type="hidden" name="token" value="<?= htmlspecialchars($_GET['token'] ?? $_POST['token'] ?? '') ?>">

      <div class="mb-3">
        <label for="password" class="form-label">New Password</label>
        <div class="password-field">
          <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required
            autofocus minlength="6">
          <i class="bi bi-eye password-toggle" id="togglePassword"></i>
        </div>
      </div>

      <div class="mb-4">
        <label for="confirm_password" class="form-label">Confirm Password</label>
        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="••••••••"
          required minlength="6">
        <div class="invalid-feedback" id="matchError"
          style="display:none; color: #f87171; font-size: 0.75rem; margin-top: 5px;">
          Passwords do not match
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100">
        Update Password
      </button>
    </form>
  </div>

  <script>
    const resetForm = document.getElementById('resetForm');
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    const matchError = document.getElementById('matchError');
    const togglePassword = document.getElementById('togglePassword');

    togglePassword.addEventListener('click', function () {
      const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
      password.setAttribute('type', type);
      confirm.setAttribute('type', type);
      this.classList.toggle('bi-eye');
      this.classList.toggle('bi-eye-slash');
    });

    resetForm.onsubmit = function (e) {
      if (password.value !== confirm.value) {
        e.preventDefault();
        matchError.style.display = 'block';
        confirm.classList.add('is-invalid');
      } else {
        matchError.style.display = 'none';
        confirm.classList.remove('is-invalid');
      }
    };
  </script>

</body>

</html>