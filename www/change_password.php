<?php
session_start();
require_once 'admin/db-pdo.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Get current user password
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = '';
    $success = '';

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Check current password
    if (!password_verify($current_password, $user['password'])) {
        $error = "Current password is incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirm password do not match.";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters.";
    } else {
        // Update new password
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $user_id]);
        $success = "Password changed successfully! You will be redirected to the profile page in 3 seconds.";
        // Redirect to profile.php after 3 seconds
        header("Refresh: 3; url=/profile.php");
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - NoteWeb</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/styles.css">
    <style>
        .guest-body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-top: 60px;
        }
        .main-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .welcome-container {
            background: white;
            border-radius: 15px;
            padding: 2.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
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
            justify-content: space-between;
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
        .mode-toggle-btn {
            background: none;
            border: none;
            color: #2c3e50;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
        }
        .dark-mode .mode-toggle-btn {
            color: #ffffff;
        }
        .mode-toggle-btn:hover {
            transform: scale(1.1);
        }
        .password-form {
            margin-top: 2rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        .form-control {
            border-radius: 10px;
            padding: 0.8rem 1rem;
            border: 1px solid var(--border-color);
            background-color: var(--input-bg);
            color: var(--text-color);
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #6384c6;
            box-shadow: 0 0 0 0.2rem rgba(99, 132, 198, 0.25);
        }
        .btn-action {
            background-color: #6384c6;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-action:hover {
            background-color: #1a4789;
            color: white;
            transform: translateY(-2px);
        }
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body class="guest-body">
    <nav class="guest-navbar">
        <a href="/index.php" class="navbar-brand">
            <i class="fas fa-sticky-note nav-logo"></i>
            <span class="nav-title">NoteWeb</span>
        </a>
        <button class="mode-toggle-btn" id="mode-toggle" aria-label="Toggle light/dark mode">
            <i class="fas fa-moon"></i>
        </button>
    </nav>

    <div class="main-container">
        <div class="welcome-container">
            <div class="header-container">
                <h1 class="welcome-title">Change Password</h1>
                <a href="/profile.php" class="btn-action">
                    <i class="fas fa-arrow-left"></i>
                    Back
                </a>
            </div>

            <?php if (isset($error) && $error) echo "<div class='alert alert-danger'>$error</div>"; ?>
            <?php if (isset($success) && $success) echo "<div class='alert alert-success'>$success</div>"; ?>

            <?php if (!isset($success) || !$success): ?>
            <form action="/change_password.php" method="POST" class="password-form">
                <div class="form-group">
                    <label for="current_password" class="form-label">Current Password</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label for="new_password" class="form-label">New Password</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn-action">
                    <i class="fas fa-key"></i>
                    Change Password
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle mode switch
        const modeToggle = document.getElementById('mode-toggle');
        const modeIcon = modeToggle.querySelector('i');

        function setMode(mode) {
            document.documentElement.classList.remove('light-mode', 'dark-mode');
            document.documentElement.classList.add(mode);
            modeIcon.classList.remove('fa-moon', 'fa-sun');
            modeIcon.classList.add(mode === 'dark-mode' ? 'fa-sun' : 'fa-moon');
            localStorage.setItem('themeMode', mode);
        }

        // Initialize mode
        const savedMode = localStorage.getItem('themeMode') || 'light-mode';
        setMode(savedMode);

        // Handle mode switch event
        modeToggle.addEventListener('click', () => {
            const currentMode = document.documentElement.classList.contains('dark-mode') ? 'dark-mode' : 'light-mode';
            const newMode = currentMode === 'dark-mode' ? 'light-mode' : 'dark-mode';
            setMode(newMode);
        });
    </script>
</body>
</html>