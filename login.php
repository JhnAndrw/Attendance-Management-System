<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/auth.php";

if (is_logged_in()) {
  header("Location: index.php");
  exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  $stmt = $conn->prepare("
        SELECT id, full_name, password_hash
        FROM teachers
        WHERE username = ?
    ");

  $stmt->bind_param("s", $username);
  $stmt->execute();

  $t = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if ($t && password_verify($password, $t['password_hash'])) {
    session_regenerate_id(true);

    $_SESSION['teacher_id'] = $t['id'];
    $_SESSION['teacher_name'] = $t['full_name'];

    header("Location: index.php");
    exit;
  }

  $error = "Mali ang username o password.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <title>Teacher Login | Attendance System</title>

  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <style>
    * {
      font-family: 'Poppins', sans-serif;
    }

    body {
      background: #f0fdf4;
      min-height: 100vh;
    }

    .login-card {
      box-shadow: 0 20px 60px rgba(20, 83, 45, 0.10);
    }

    .login-input {
      transition: .25s ease;
    }

    .login-input:focus {
      border-color: #16a34a;
      box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
      outline: none;
    }

    .login-button {
      transition: .25s ease;
    }

    .login-button:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(22, 101, 52, 0.20);
    }
  </style>
</head>

<body class="flex items-center justify-center p-4">

  <div class="w-full max-w-md">

    <!-- LOGO / BRAND -->
    <div class="text-center mb-7">

      <div
        class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-green-800 text-white text-3xl font-bold shadow-lg mb-4">
        A
      </div>

      <h1 class="text-2xl font-bold text-green-900">
        Attendance System
      </h1>

      <p class="text-sm text-gray-500 mt-2">
        School Management Portal
      </p>

    </div>

    <!-- LOGIN CARD -->
    <div class="login-card bg-white rounded-3xl p-7 sm:p-9 border border-green-100">

      <div class="mb-7">

        <h2 class="text-2xl font-bold text-gray-800">
          Welcome Back!
        </h2>

        <p class="text-sm text-gray-500 mt-2">
          Sign in to access your teacher dashboard.
        </p>

      </div>

      <!-- ERROR MESSAGE -->
      <?php if ($error): ?>

        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
          <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

      <?php endif; ?>

      <!-- SUCCESS MESSAGE -->
      <?php if (isset($_GET['registered'])): ?>

        <div class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
          Registration successful! You can now log in.
        </div>

      <?php endif; ?>

      <!-- LOGIN FORM -->
      <form method="post" class="space-y-5">

        <div>

          <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">
            Username
          </label>

          <input type="text" id="username" name="username" placeholder="Enter your username"
            value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            class="login-input w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3.5 text-sm text-gray-800 placeholder-gray-400"
            required autofocus autocomplete="username">

        </div>

        <div>

          <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
            Password
          </label>

          <div class="relative">

            <input type="password" id="password" name="password" placeholder="Enter your password"
              class="login-input w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3.5 pr-16 text-sm text-gray-800 placeholder-gray-400"
              required autocomplete="current-password">

            <button type="button" id="togglePassword"
              class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-green-700 hover:text-green-900">
              Show
            </button>

          </div>

        </div>

        <button type="submit"
          class="login-button w-full rounded-xl bg-green-800 py-3.5 text-sm font-semibold text-white shadow-md hover:bg-green-900">

          LOG IN

        </button>

      </form>

      <!-- REGISTER LINK -->
      <div class="mt-7 text-center">

        <p class="text-sm text-gray-500">
          Don't have an account?

          <a href="Register.php" class="font-semibold text-green-700 hover:text-green-900">
            Register here
          </a>
        </p>

      </div>

    </div>

    <!-- FOOTER -->
    <p class="text-center text-xs text-gray-400 mt-7">
      Attendance Management System
    </p>

    <p class="text-center text-xs text-gray-400 mt-1">
      &copy; <?= date('Y') ?> All rights reserved.
    </p>

  </div>

  <script>
    const passwordInput = document.getElementById("password");
    const togglePassword = document.getElementById("togglePassword");

    togglePassword.addEventListener("click", function () {

      const isPassword = passwordInput.type === "password";

      passwordInput.type = isPassword ? "text" : "password";

      togglePassword.textContent = isPassword ? "Hide" : "Show";

    });
  </script>

</body>

</html>