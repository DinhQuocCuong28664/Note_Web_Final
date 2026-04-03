<?php
session_start();
require_once 'admin/db-pdo.php';

$token = $_GET['token'] ?? '';
if ($token) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE activation_token = ? AND is_activated = FALSE");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        $stmt = $conn->prepare("UPDATE users SET is_activated = TRUE, activation_token = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);
        $_SESSION['is_activated'] = true; // Cập nhật trạng thái trong session
        $message = "Your account has been activated! <a href='/login.php'>Login</a>";
    } else {
        $message = "Invalid token or account already activated.";
    }
} else {
    $message = "No token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <title>Activate Account</title>
</head>
<body>
    <div class="container">
        <h3 class="mt-3 mb-3">Activate Account</h3>
        <div class="alert alert-info"><?php echo $message; ?></div>
    </div>
</body>
</html>