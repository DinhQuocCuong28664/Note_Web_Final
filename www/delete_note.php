<?php
session_start();
require_once 'admin/db-pdo.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$note_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get note information
$stmt = $conn->prepare("SELECT content, is_password_protected, password FROM notes WHERE id = ? AND user_id = ?");
$stmt->execute([$note_id, $user_id]);
$note = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$note) {
    $_SESSION['error'] = "Ghi chú không tồn tại hoặc bạn không có quyền xóa.";
    header("Location: /index.php");
    exit;
}

// Check password if note is protected
if ($note['is_password_protected'] && !isset($_SESSION['note_access'][$note_id])) {
    $_SESSION['error'] = "Please enter the password to delete the note.";
    header("Location: /index.php");
    exit;
}

// Delete image if exists
if ($note['content'] && file_exists($note['content'])) {
    unlink($note['content']);
}

// Delete note
$stmt = $conn->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
if ($stmt->execute([$note_id, $user_id])) {
    unset($_SESSION['note_access'][$note_id]); // Delete access
    $_SESSION['success'] = "Note deleted successfully!";
} else {
    $_SESSION['error'] = "Error deleting note.";    
}

header("Location: /index.php");
exit;
?>