<?php
session_start();
require_once 'admin/db-pdo.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Get user information
$stmt = $conn->prepare("SELECT email, created_at, avatar FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $error = '';
    $success = '';

    $file = $_FILES['avatar'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    $upload_dir = 'uploads/avatars/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0775, true);
        chown($upload_dir, 'www-data');
        chgrp($upload_dir, 'www-data');
    }

    if ($file['error'] === UPLOAD_ERR_OK) {
        if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $user_id . '_' . time() . '.' . $ext;
            $destination = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                if ($user['avatar'] && file_exists($user['avatar'])) {
                    unlink($user['avatar']);
                }

                $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$destination, $user_id]);
                $success = "Update profile picture successfully!";
                $user['avatar'] = $destination;
            } else {
                $error = "Cannot save image. Check uploads/avatars directory permissions.";
            }
        } else {
            $error = "Invalid image format (only JPEG, PNG, GIF supported) or exceeds 2MB.";
        }
    } else {
        $error = "Error uploading image: " . $file['error'];
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - NoteWeb</title>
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
            max-width: 800px;
            margin: 0 auto;
        }
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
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
        }
        .btn-action:hover {
            background-color: #1a4789;
            color: white;
            transform: translateY(-2px);
        }
        .btn-warning {
            background-color: #ffc107;
            color: #000;
        }
        .btn-warning:hover {
            background-color: #e0a800;
            color: #000;
        }
        .btn-danger {
            background-color: #dc3545;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .profile-card {
            background-color: var(--card-bg);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }
        .profile-title {
            color: var(--text-color);
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .profile-info {
            margin-bottom: 1rem;
        }
        .profile-info strong {
            color: var(--text-color);
            min-width: 150px;
            display: inline-block;
        }
        .avatar-container {
            text-align: center;
            margin: 1.5rem 0;
        }
        .avatar-img {
            max-width: 150px;
            border-radius: 50%;
            border: 3px solid #6384c6;
            padding: 3px;
        }
        .file-upload {
            margin: 1.5rem 0;
        }
        .file-upload label {
            color: var(--text-color);
            margin-bottom: 0.5rem;
            display: block;
            user-select: none;
            pointer-events: none;
        }
        .custom-file-input {
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 0.8rem;
            width: 100%;
            margin-bottom: 1rem;
            cursor: pointer;
        }
        .custom-file-input::-webkit-file-upload-button {
            background-color: #6384c6;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 20px;
            margin-right: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .custom-file-input::-webkit-file-upload-button:hover {
            background-color: #1a4789;
            transform: translateY(-2px);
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
            <div class="profile-header">
                <h1 class="welcome-title">Profile Information</h1>
                <div class="btn-group">
                    <a href="/index.php" class="btn-action">
                        <i class="fas fa-arrow-left me-2"></i>Back
                    </a>
                    <a href="/change_password.php" class="btn-action btn-warning">
                        <i class="fas fa-key me-2"></i>Change Password
                    </a>
                    <a href="/logout.php" class="btn-action btn-danger">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>

            <?php if (isset($error) && $error) echo "<div class='alert alert-danger'>$error</div>"; ?>
            <?php if (isset($success) && $success) echo "<div class='alert alert-success'>$success</div>"; ?>

            <div class="profile-card">
                <h2 class="profile-title">Account Information</h2>
                <div class="profile-info">
                    <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?>
                </div>
                <div class="profile-info">
                    <strong>Created:</strong> <?php echo htmlspecialchars($user['created_at']); ?>
                </div>
                
                <div class="avatar-container">
                    <?php if ($user['avatar']): ?>
                        <img src="/<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="avatar-img">
                    <?php else: ?>
                        <div class="text-muted">No avatar uploaded</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="profile-card">
                <h2 class="profile-title">Update Avatar</h2>
                <form action="/profile.php" method="POST" enctype="multipart/form-data">
                    <div class="file-upload">
                        <label for="avatar">Choose image (JPEG, PNG, GIF, max 2MB):</label>
                        <input type="file" class="custom-file-input" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif">
                    </div>
                    <button type="submit" class="btn-action">
                        <i class="fas fa-upload me-2"></i>Update
                    </button>
                </form>
            </div>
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