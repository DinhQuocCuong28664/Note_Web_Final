<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: /index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to NoteWeb</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/styles.css">
</head>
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
        max-width: 500px;
        width: 90%;
        text-align: center;
    }
    .welcome-title {
        color: #2c3e50;
        font-size: 2rem;
        margin-bottom: 1rem;
    }
    .welcome-subtitle {
        color: #7f8c8d;
        margin-bottom: 2rem;
    }
    .features {
        display: flex;
        justify-content: space-around;
        margin: 2rem 0;
    }
    .feature-item {
        text-align: center;
    }
    .feature-icon {
        font-size: 2rem;
        color: #4267B2;
        margin-bottom: 0.5rem;
    }
    .feature-text {
        color: #34495e;
    }
    .action-buttons {
        margin-top: 2rem;
    }
    .btn-login {
        background-color: #4267B2;
        color: white;
        padding: 0.8rem 2rem;
        border-radius: 25px;
        text-decoration: none;
        margin-right: 1rem;
        transition: all 0.3s ease;
    }
    .btn-register {
        background-color: #42B72A;
        color: white;
        padding: 0.8rem 2rem;
        border-radius: 25px;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    .btn-login:hover, .btn-register:hover {
        transform: translateY(-2px);
        color: white;
        text-decoration: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
    .btn-login:hover {
        background-color: #365899;
    }
    .btn-register:hover {
        background-color: #36A420;
    }
</style>
<body class="guest-body">
    <nav class="guest-navbar">
        <div class="navbar-brand">
            <i class="fas fa-sticky-note nav-logo"></i>
            <span class="nav-title">NoteWeb</span>
        </div>
    </nav>

    <div class="welcome-container">
        <h1 class="welcome-title">Welcome to NoteWeb</h1>
        <p class="welcome-subtitle">Manage your notes easily and securely!</p>
        
        <div class="features">
            <div class="feature-item">
                <i class="fas fa-lock feature-icon"></i>
                <div class="feature-text">Secure</div>
            </div>
            <div class="feature-item">
                <i class="fas fa-sync feature-icon"></i>
                <div class="feature-text">Sync</div>
            </div>
            <div class="feature-item">
                <i class="fas fa-mobile-alt feature-icon"></i>
                <div class="feature-text">All Devices</div>
            </div>
        </div>

        <div class="action-buttons">
            <a href="/login.php" class="btn-login">
                LOGIN
            </a>
            <a href="/register.php" class="btn-register">
                REGISTER
            </a>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>