<?php
session_start();
require_once 'admin/db-pdo.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'error' => 'Not authenticated']));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success' => false, 'error' => 'Invalid request method']));
}

$user_id = $_SESSION['user_id'];
$note_id = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;

// Verify note ownership
$stmt = $conn->prepare("SELECT user_id, is_pinned FROM notes WHERE id = ?");
$stmt->execute([$note_id]);
$note = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$note || $note['user_id'] != $user_id) {
    die(json_encode(['success' => false, 'error' => 'Note not found or access denied']));
}

try {
    if ($note['is_pinned']) {
        // Unpin the note
        $stmt = $conn->prepare("UPDATE notes SET is_pinned = 0, pinned_at = NULL WHERE id = ?");
        $stmt->execute([$note_id]);
    } else {
        // Pin the note
        $stmt = $conn->prepare("UPDATE notes SET is_pinned = 1, pinned_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$note_id]);
    }

    echo json_encode([
        'success' => true, 
        'is_pinned' => !$note['is_pinned'],
        'message' => !$note['is_pinned'] ? 'Note pinned successfully' : 'Note unpinned successfully'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to update note']);
} 