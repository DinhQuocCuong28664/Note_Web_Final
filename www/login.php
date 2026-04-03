<?php
session_start();
require_once 'admin/db-pdo.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, is_activated FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['is_activated'] = $user['is_activated'];
        header("Location: /index.php");
        exit;
    } else {
        $error = "Email or password is incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - NoteWeb</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/styles.css">
    <style>
        .guest-body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 60px;
            position: relative;
        }
        .guest-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            padding: 0 2rem;
            z-index: 1000;
        }
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            cursor: pointer;
        }
        .nav-logo {
            font-size: 1.8rem;
            color: #4267B2;
        }
        .nav-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
        }
        .welcome-container {
            background: white;
            border-radius: 15px;
            padding: 2.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 90%;
        }
        .welcome-title {
            color: #2c3e50;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            text-align: center;
        }
        .welcome-subtitle {
            color: #7f8c8d;
            text-align: center;
            margin-bottom: 2rem;
        }
        .form-label {
            color: #2c3e50;
            font-weight: 500;
        }
        .custom-input {
            border-radius: 10px;
            padding: 0.8rem 1rem;
            border: 1px solid #e1e8ed;
            transition: all 0.3s ease;
        }
        .custom-input:focus {
            border-color: #4267B2;
            box-shadow: 0 0 0 0.2rem rgba(66, 103, 178, 0.25);
        }
        .btn-login {
            background-color: #4267B2;
            color: white;
            padding: 0.8rem;
            border-radius: 25px;
            border: none;
            width: 100%;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            background-color: #365899;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        .login-link {
            color: #4267B2;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .login-link:hover {
            color: #365899;
            text-decoration: underline;
        }
        .alert {
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        .alert-danger {
            background-color: #ffe5e5;
            border-color: #ffcccc;
            color: #cc0000;
        }
    </style>
</head>
<body class="guest-body">
    <nav class="guest-navbar">
        <a href="/guest.php" class="navbar-brand">
            <i class="fas fa-sticky-note nav-logo"></i>
            <span class="nav-title">NoteWeb</span>
        </a>
    </nav>

    <div class="welcome-container">
        <h1 class="welcome-title">Login</h1>
        <p class="welcome-subtitle">Welcome back!</p>

        <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

        <form action="/login.php" method="POST" class="text-start">
            <div class="form-group mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control custom-input" id="email" name="email" required>
            </div>
            <div class="form-group mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control custom-input" id="password" name="password" required>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="btn-login w-100">LOGIN</button>
                <div class="mt-3">
                    <a href="/forgot_password.php" class="login-link">Forgot Password?</a>
                </div>
                <p class="mt-3">
                    Don't have an account? <a href="/register.php" class="login-link">Register Now</a>
                </p>
            </div>
        </form>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>