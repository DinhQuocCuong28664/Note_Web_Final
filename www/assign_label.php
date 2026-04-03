<?php
session_start();
require_once 'admin/db-pdo.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'You need to login to perform this action.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$note_id = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;
$label_id = isset($_POST['label_id']) ? (int)$_POST['label_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if (!$note_id || !$label_id || !$action) {
    echo json_encode(['success' => false, 'error' => 'Missing required information.']);
    exit;
}

// Check if note and label belong to user
$stmt = $conn->prepare("SELECT 1 FROM notes WHERE id = ? AND user_id = ?");
$stmt->execute([$note_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Note does not exist or you do not have permission.']);
    exit;
}

$stmt = $conn->prepare("SELECT 1 FROM labels WHERE id = ? AND user_id = ?");
$stmt->execute([$label_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Label does not exist or you do not have permission.']);
    exit;
}

try {
    if ($action === 'assign') {
        $stmt = $conn->prepare("INSERT IGNORE INTO note_labels (note_id, label_id) VALUES (?, ?)");
        $stmt->execute([$note_id, $label_id]);
        echo json_encode(['success' => true, 'action' => 'assigned']);
    } elseif ($action === 'remove') {
        $stmt = $conn->prepare("DELETE FROM note_labels WHERE note_id = ? AND label_id = ?");
        $stmt->execute([$note_id, $label_id]);
        echo json_encode(['success' => true, 'action' => 'removed']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>