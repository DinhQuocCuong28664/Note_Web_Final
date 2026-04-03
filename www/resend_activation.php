<?php
session_start();
require_once 'admin/db-pdo.php';
require_once 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

try {
    // Get user email and current activation token
    $stmt = $conn->prepare("SELECT email, activation_token FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    // Generate new activation token if needed
    if (!$user['activation_token']) {
        $activation_token = bin2hex(random_bytes(32));
        $stmt = $conn->prepare("UPDATE users SET activation_token = ? WHERE id = ?");
        $stmt->execute([$activation_token, $_SESSION['user_id']]);
    } else {
        $activation_token = $user['activation_token'];
    }

    // Send activation email
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'cbzero28664@gmail.com';
    $mail->Password = 'jebw zkjy coru dxjk';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom('cbzero28664@gmail.com', 'Note App');
    $mail->addAddress($user['email']);
    $mail->isHTML(true);
    $mail->Subject = 'Activate your Note App Account';
    $mail->Body = "Click the link to activate your account: <a href='http://localhost:8080/activate.php?token=$activation_token'>Activate</a>";

    $mail->send();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Could not send activation email: ' . $e->getMessage()]);
}
?> 