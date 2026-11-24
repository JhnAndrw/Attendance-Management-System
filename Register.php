<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/auth.php";

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (
        $full_name === '' ||
        $username === '' ||
        $password === '' ||
        $confirm === ''
    ) {
        $error = "Please fill in all fields.";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username)) {
        $error = "Username must be 4-30 characters using letters, numbers, _ or .";
    } elseif (strlen($password) < 6) {
        $error = "Password must contain at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare(
            "SELECT id FROM teachers WHERE username = ?"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $error = "That username is already taken.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO teachers
                (full_name, username, password_hash)
                VALUES (?, ?, ?)"
            );

            $stmt->bind_param("sss", $full_name, $username, $hash);

            if ($stmt->execute()) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Teacher Registration | Attendance System</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f0fdf4;
            min-height: 100vh;
        }

        .register-card {
            box-shadow: 0 20px 60px rgba(20, 83, 45, 0.10);
        }

        .register-input {
            transition: .25s ease;
        }

        .register-input:focus {
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
            outline: none;
        }

        .register-button {
            transition: .25s ease;
        }

        .register-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(22, 101, 52, 0.20);
        }
    </style>
</head>

<body class="flex items-center justify-center p-4">

    <div class="w-full max-w-5xl">

        <!-- BRAND -->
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

        <!-- REGISTRATION CARD -->
        <div class="register-card bg-white rounded-3xl border border-green-100 overflow-hidden">

            <div class="grid grid-cols-1 md:grid-cols-5">

                <!-- LEFT FORM -->
                <div class="md:col-span-3 p-7 sm:p-9">

                    <div class="mb-7">

                        <h2 class="text-2xl font-bold text-gray-800">
                            Create Account
                        </h2>

                        <p class="text-sm text-gray-500 mt-2">
                            Register your teacher account to get started.
                        </p>

                    </div>

                    <!-- ERROR MESSAGE -->
                    <?php if ($error): ?>

                        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>

                    <?php endif; ?>

                    <form method="post" class="space-y-5">

                        <!-- FULL NAME -->
                        <div>

                            <label for="full_name" class="block text-sm font-semibold text-gray-700 mb-2">
                                Full Name
                            </label>

                            <input type="text" id="full_name" name="full_name" placeholder="Enter your full name"
                                value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                class="register-input w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3.5 text-sm text-gray-800 placeholder-gray-400"
                                required autofocus autocomplete="name">

                        </div>

                        <!-- USERNAME -->
                        <div>

                            <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">
                                Username
                            </label>

                            <input type="text" id="username" name="username" placeholder="Choose a username"
                                value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                class="register-input w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3.5 text-sm text-gray-800 placeholder-gray-400"
                                required autocomplete="username">

                            <p class="text-xs text-gray-400 mt-2">
                                4-30 characters. Letters, numbers, underscore and period only.
                            </p>

                        </div>

                        <!-- PASSWORD -->
                        <div>

                            <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                                Password
                            </label>

                            <div class="relative">

                                <input type="password" id="password" name="password" placeholder="Minimum 6 characters"
                                    class="register-input w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3.5 pr-16 text-sm text-gray-800 placeholder-gray-400"
                                    required autocomplete="new-password">

                                <button type="button" id="togglePassword"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-green-700 hover:text-green-900">
                                    Show
                                </button>

                            </div>

                        </div>

                        <!-- CONFIRM PASSWORD -->
                        <div>

                            <label for="confirm" class="block text-sm font-semibold text-gray-700 mb-2">
                                Confirm Password
                            </label>

                            <div class="relative">

                                <input type="password" id="confirm" name="confirm" placeholder="Re-enter your password"
                                    class="register-input w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3.5 pr-16 text-sm text-gray-800 placeholder-gray-400"
                                    required autocomplete="new-password">

                                <button type="button" id="toggleConfirm"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-green-700 hover:text-green-900">
                                    Show
                                </button>

                            </div>

                        </div>

                        <!-- REGISTER BUTTON -->
                        <button type="submit"
                            class="register-button w-full rounded-xl bg-green-800 py-3.5 text-sm font-semibold text-white shadow-md hover:bg-green-900">

                            CREATE ACCOUNT

                        </button>

                    </form>

                    <!-- LOGIN LINK -->
                    <div class="mt-7 text-center">

                        <p class="text-sm text-gray-500">
                            Already have an account?

                            <a href="login.php" class="font-semibold text-green-700 hover:text-green-900">
                                Log in here
                            </a>
                        </p>

                    </div>

                </div>

                <!-- RIGHT INSTRUCTIONS -->
                <aside class="md:col-span-2 bg-green-50 border-t md:border-t-0 md:border-l border-green-100 p-7 sm:p-9">

                    <div class="mb-6">

                        <div
                            class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-green-100 text-green-800 text-xl mb-4">
                            ✓
                        </div>

                        <h3 class="text-xl font-bold text-green-900">
                            Registration Guide
                        </h3>

                        <p class="text-sm text-green-700 mt-2">
                            A few things to remember when creating your account.
                        </p>

                    </div>

                    <div class="space-y-5">

                        <div class="flex gap-3">

                            <div
                                class="flex-shrink-0 w-7 h-7 rounded-full bg-green-200 text-green-800 flex items-center justify-center text-xs font-bold">
                                1
                            </div>

                            <div>
                                <h4 class="text-sm font-semibold text-gray-800">
                                    Use your real name
                                </h4>

                                <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                    Enter your complete name so your teacher account can be properly identified.
                                </p>
                            </div>

                        </div>

                        <div class="flex gap-3">

                            <div
                                class="flex-shrink-0 w-7 h-7 rounded-full bg-green-200 text-green-800 flex items-center justify-center text-xs font-bold">
                                2
                            </div>

                            <div>
                                <h4 class="text-sm font-semibold text-gray-800">
                                    Choose a unique username
                                </h4>

                                <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                    Your username must be 4-30 characters and must not already belong to another
                                    account.
                                </p>
                            </div>

                        </div>

                        <div class="flex gap-3">

                            <div
                                class="flex-shrink-0 w-7 h-7 rounded-full bg-green-200 text-green-800 flex items-center justify-center text-xs font-bold">
                                3
                            </div>

                            <div>
                                <h4 class="text-sm font-semibold text-gray-800">
                                    Create a secure password
                                </h4>

                                <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                    Use at least 6 characters. Keep your password private.
                                </p>
                            </div>

                        </div>

                        <div class="flex gap-3">

                            <div
                                class="flex-shrink-0 w-7 h-7 rounded-full bg-green-200 text-green-800 flex items-center justify-center text-xs font-bold">
                                4
                            </div>

                            <div>
                                <h4 class="text-sm font-semibold text-gray-800">
                                    Confirm your password
                                </h4>

                                <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                    Make sure both password fields match before submitting.
                                </p>
                            </div>

                        </div>

                    </div>

                    <div class="mt-8 rounded-xl bg-white border border-green-100 p-4">

                        <p class="text-xs font-semibold text-green-800">
                            <span class="mr-1">🔒</span> Account Security
                        </p>

                        <p class="text-xs text-gray-500 mt-2 leading-relaxed">
                            Your password is securely hashed before being stored in the database.
                        </p>

                    </div>

                </aside>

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
        function setupPasswordToggle(inputId, buttonId) {

            const input = document.getElementById(inputId);
            const button = document.getElementById(buttonId);

            button.addEventListener("click", function () {

                const isPassword = input.type === "password";

                input.type = isPassword ? "text" : "password";

                button.textContent = isPassword ? "Hide" : "Show";

            });

        }

        setupPasswordToggle("password", "togglePassword");
        setupPasswordToggle("confirm", "toggleConfirm");
    </script>

</body>

</html>