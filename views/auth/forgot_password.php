<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Forgot Password | Homzinterio ERP</title>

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

    .forgot-card {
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

    .back-to-login {
      color: #94a3b8;
      text-decoration: none;
      font-size: 0.85rem;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      margin-top: 2rem;
      transition: color 0.2s;
    }

    .back-to-login:hover {
      color: #fff;
    }

    .alert {
      background: rgba(16, 185, 129, 0.1);
      border: 1px solid rgba(16, 185, 129, 0.2);
      color: #34d399;
      border-radius: 10px;
      font-size: 0.85rem;
    }
  </style>
</head>

<body>

  <div class="forgot-card text-center">
    <div class="logo-section">
      <img src="<?= BASE_PATH ?>/public/assets/img/selecth.jpeg" alt="Logo">
    </div>

    <h1 class="card-title h3">Forgot Password?</h1>
    <p class="card-subtitle">Enter your registered email address and we'll send you a link to reset your password.</p>

    <?php displayFlash(); ?>

    <form method="POST" action="<?= BASE_PATH ?>/forgot-password" class="text-start">
      <div class="mb-3">
        <label for="email" class="form-label">Email Address</label>
        <input type="email" name="email" id="email" class="form-control" placeholder="name@company.com" required
          autofocus>
      </div>

      <button type="submit" class="btn btn-primary w-100">
        Send Reset Link
      </button>
    </form>

    <a href="<?= BASE_PATH ?>/" class="back-to-login">
      <i class="bi bi-arrow-left"></i> Back to Login
    </a>
  </div>

</body>

</html>