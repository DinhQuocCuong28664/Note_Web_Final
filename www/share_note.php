<?php
session_start();
require_once 'admin/db-pdo.php';
require 'vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}
$user_id = $_SESSION['user_id'];

$action = isset($_POST['action']) ? $_POST['action'] : '';
$note_id = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;

if (!$note_id || !$action) {
    echo json_encode(['success' => false, 'error' => 'Missing required information']);
    exit;
}

// Check note ownership
$stmt = $conn->prepare("SELECT id, title FROM notes WHERE id = ? AND user_id = ?");
$stmt->execute([$note_id, $user_id]);
$note = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$note) {
    echo json_encode(['success' => false, 'error' => 'Note does not exist or you do not have permission']);
    exit;
}

try {
    $conn->beginTransaction();

    if ($action === 'share') {
        $emails = isset($_POST['emails']) && is_array($_POST['emails']) ? $_POST['emails'] : [];
        $permission = isset($_POST['permission']) && in_array($_POST['permission'], ['read', 'edit']) ? $_POST['permission'] : 'read';

        if (empty($emails)) {
            echo json_encode(['success' => false, 'error' => 'No recipients selected']);
            exit;
        }

        $shared_users = [];
        foreach ($emails as $email) {
            $email = trim($email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            // Find user_id from email
            $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || $user['id'] == $user_id) {
                continue;
            }

            // Add sharing record
            $stmt = $conn->prepare("INSERT IGNORE INTO shared_notes (note_id, shared_with_user_id, permission) VALUES (?, ?, ?)");
            $stmt->execute([$note_id, $user['id'], $permission]);
            $shared_users[] = ['email' => $email, 'username' => $user['username']];
        }

        if (empty($shared_users)) {
            echo json_encode(['success' => false, 'error' => 'No valid users found to share with']);
            $conn->rollBack();
            exit;
        }

        // Update is_shared status
        $stmt = $conn->prepare("UPDATE notes SET is_shared = 1 WHERE id = ?");
        $stmt->execute([$note_id]);

        // Send notification email
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'cbzero28664@gmail.com'; // Should be replaced with environment variable
        $mail->Password = 'jebw zkjy coru dxjk'; // Should be replaced with environment variable
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        $mail->setFrom('cbzero28664@gmail.com', 'Note App');
        $mail->isHTML(true);
        $mail->Subject = 'Note shared with you';
        
        foreach ($shared_users as $user) {
            $mail->addAddress($user['email'], $user['username']);
            $mail->Body = "<p>Hello {$user['username']},</p><p>The note '<strong>" . htmlspecialchars($note['title']) . "</strong>' has been shared with you. You have <strong>" . ($permission == 'read' ? 'read' : 'edit') . "</strong> permission.</p><p><a href='http://localhost:8080/index.php'>View note</a></p>";
            $mail->send();
            $mail->clearAddresses();
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Shared successfully']);
    } elseif ($action === 'revoke') {
        $shared_with_user_id = isset($_POST['shared_with_user_id']) ? (int)$_POST['shared_with_user_id'] : 0;
        if (!$shared_with_user_id) {
            echo json_encode(['success' => false, 'error' => 'Missing recipient ID']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM shared_notes WHERE note_id = ? AND shared_with_user_id = ?");
        $stmt->execute([$note_id, $shared_with_user_id]);

        // Check if there are any remaining shares
        $stmt = $conn->prepare("SELECT 1 FROM shared_notes WHERE note_id = ? LIMIT 1");
        $stmt->execute([$note_id]);
        $has_shares = $stmt->fetch();

        $stmt = $conn->prepare("UPDATE notes SET is_shared = ? WHERE id = ?");
        $stmt->execute([$has_shares ? 1 : 0, $note_id]);

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Permission revoked successfully']);
    } elseif ($action === 'update_permission') {
        $shared_with_user_id = isset($_POST['shared_with_user_id']) ? (int)$_POST['shared_with_user_id'] : 0;
        $permission = isset($_POST['permission']) && in_array($_POST['permission'], ['read', 'edit']) ? $_POST['permission'] : 'read';
        
        if (!$shared_with_user_id) {
            echo json_encode(['success' => false, 'error' => 'Missing recipient ID']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE shared_notes SET permission = ? WHERE note_id = ? AND shared_with_user_id = ?");
        $stmt->execute([$permission, $note_id, $shared_with_user_id]);

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Permission updated successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>