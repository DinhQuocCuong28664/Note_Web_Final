<?php
require_once 'admin/db-pdo.php';
require_once 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Create password reset token
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour')); // Expires in 1 hour

        // Save token to database
        $stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE email = ?");
        $stmt->execute([$token, $expiry, $email]);

        // Send email with reset link
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'cbzero28664@gmail.com';
            $mail->Password = 'jebw zkjy coru dxjk';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('cbzero28664@gmail.com', 'Note App');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Reset Password - NoteWeb';
            $mail->Body = "Click on the link to reset your password: <a href='http://localhost:8080/reset_password.php?token=$token'>Reset Password</a><br>This link will expire in 1 hour.";

            $mail->send();
            $success = "Password reset link has been sent to your email.";
        } catch (Exception $e) {
            $error = "Không thể gửi email: {$mail->ErrorInfo}";
        }
    } else {
        $error = "Email không tồn tại trong hệ thống.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - NoteWeb</title>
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
            max-width: 450px;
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
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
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
        .alert-success {
            background-color: #e5ffe5;
            border-color: #ccffcc;
            color: #006600;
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
        <h1 class="welcome-title">Forgot Password?</h1>
        <p class="welcome-subtitle">Enter your email to receive a password reset link</p>

        <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
        <?php if (isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

        <form action="/forgot_password.php" method="POST" class="text-start">
            <div class="form-group mb-4">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control custom-input" id="email" name="email" 
                    placeholder="Enter your registered email" required>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="btn-login w-100">
                    <i class="fas fa-paper-plane me-2"></i>SEND LINK
                </button>
                <p class="mt-3">
                    <a href="/login.php" class="login-link">
                        <i class="fas fa-arrow-left me-1"></i>Back to Login
                    </a>
                </p>
            </div>
        </form>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>