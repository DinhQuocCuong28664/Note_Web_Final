<?php
session_start();
require_once 'admin/db-pdo.php';
require_once 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Input validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all information.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email.";
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = "Username must be between 3 and 50 characters.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = "Username can only contain letters, numbers, and underscores.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Password and confirm password do not match.";
    } else {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = "Username or email is already in use.";
        } else {
            // Create activation token
            $activation_token = bin2hex(random_bytes(32));
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            try {
                $conn->beginTransaction();

                // Save user to database
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, activation_token) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$username, $email, $hashed_password, $activation_token])) {
                    $user_id = $conn->lastInsertId();

                    // Send activation email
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
                        $mail->Subject = 'Activate your Note App Account';
                        $mail->Body = "Click the link to activate your account: <a href='http://localhost:8080/activate.php?token=$activation_token'>Activate</a>";

                        $mail->send();
                        
                        // Automatically log in the user
                        $_SESSION['user_id'] = $user_id;
                        $_SESSION['is_activated'] = false;
                        
                        $conn->commit();
                        header("Location: /index.php");
                        exit;
                    } catch (Exception $e) {
                        $conn->rollBack();
                        $error = "Could not send activation email: {$mail->ErrorInfo}";
                    }
                } else {
                    $conn->rollBack();
                    $error = "Registration error. Please try again.";
                }
            } catch (Exception $e) {
                $conn->rollBack();
                $error = "Registration error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - NoteWeb</title>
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
            max-width: 500px;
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
        .btn-register {
            background-color: #42B72A;
            color: white;
            padding: 0.8rem;
            border-radius: 25px;
            border: none;
            width: 100%;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-register:hover {
            background-color: #36A420;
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
        <h1 class="welcome-title">Create Account</h1>
        <p class="welcome-subtitle">Create an account to start taking notes</p>

        <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
        <?php if (isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

        <form action="/register.php" method="POST" class="text-start">
            <div class="form-group mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control custom-input" id="username" name="username" 
                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
            </div>
            <div class="form-group mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control custom-input" id="email" name="email" 
                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
            </div>
            <div class="form-group mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control custom-input" id="password" name="password" required>
            </div>
            <div class="form-group mb-3">
                <label for="confirm_password" class="form-label">Confirm Password</label>
                <input type="password" class="form-control custom-input" id="confirm_password" name="confirm_password" required>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="btn-register w-100">REGISTER</button>
                <p class="mt-3">
                    Already have an account? <a href="/login.php" class="login-link">Login Now</a>
                </p>
            </div>
        </form>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>