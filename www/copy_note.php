<?php
session_start();
require_once 'admin/db-pdo.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$note_id = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;

if (!$note_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid note ID']);
    exit;
}

try {
    $conn->beginTransaction();

    // Check if user has access to the note
    $stmt = $conn->prepare("SELECT n.*, sn.permission 
                           FROM notes n 
                           JOIN shared_notes sn ON n.id = sn.note_id 
                           WHERE n.id = ? AND sn.shared_with_user_id = ?");
    $stmt->execute([$note_id, $user_id]);
    $original_note = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$original_note) {
        echo json_encode(['success' => false, 'error' => 'Note not found or no access']);
        exit;
    }

    // Create a copy of the note
    $stmt = $conn->prepare("INSERT INTO notes (user_id, title, content, created_at, updated_at) 
                           VALUES (?, ?, ?, NOW(), NOW())");
    $new_title = $original_note['title'] . ' (Copy)';
    $stmt->execute([$user_id, $new_title, $original_note['content']]);
    $new_note_id = $conn->lastInsertId();

    // Get labels from the original note
    $stmt = $conn->prepare("SELECT label_id FROM note_labels WHERE note_id = ?");
    $stmt->execute([$note_id]);
    $original_labels = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Copy labels to the new note
    if (!empty($original_labels)) {
        $stmt = $conn->prepare("INSERT INTO note_labels (note_id, label_id) VALUES (?, ?)");
        foreach ($original_labels as $label_id) {
            $stmt->execute([$new_note_id, $label_id]);
        }
    }

    $conn->commit();
    echo json_encode([
        'success' => true, 
        'message' => 'Note copied successfully',
        'note_id' => $new_note_id
    ]);

} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?> 