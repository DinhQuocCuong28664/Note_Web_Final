<?php
session_start();
require_once 'admin/db-pdo.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'You need to be logged in to perform this action.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = isset($_POST['action']) ? $_POST['action'] : '';

if (!$action) {
    echo json_encode(['success' => false, 'error' => 'Action not specified.']);
    exit;
}

try {
    if ($action === 'add') {
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        if (!$name) {
            echo json_encode(['success' => false, 'error' => 'Label name cannot be empty.']);
            exit;
        }
        $stmt = $conn->prepare("INSERT INTO labels (user_id, name) VALUES (?, ?)");
        $stmt->execute([$user_id, $name]);
        $label_id = $conn->lastInsertId();
        echo json_encode(['success' => true, 'label_id' => $label_id, 'name' => $name]);
    } elseif ($action === 'rename') {
        $label_id = isset($_POST['label_id']) ? (int)$_POST['label_id'] : 0;
        $new_name = isset($_POST['new_name']) ? trim($_POST['new_name']) : '';
        if (!$label_id || !$new_name) {
            echo json_encode(['success' => false, 'error' => 'Missing label information or new name.']);
            exit;
        }
        $stmt = $conn->prepare("UPDATE labels SET name = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_name, $label_id, $user_id]);
        echo json_encode(['success' => true, 'new_name' => $new_name]);
    } elseif ($action === 'delete') {
        $label_id = isset($_POST['label_id']) ? (int)$_POST['label_id'] : 0;
        if (!$label_id) {
            echo json_encode(['success' => false, 'error' => 'Missing label ID.']);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM labels WHERE id = ? AND user_id = ?");
        $stmt->execute([$label_id, $user_id]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>