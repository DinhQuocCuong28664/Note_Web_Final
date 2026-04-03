<?php
session_start();
require_once 'admin/db-pdo.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}
$user_id = $_SESSION['user_id'];

$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$content = isset($_POST['content']) ? $_POST['content'] : '';
$note_id = isset($_POST['note_id']) ? (int)$_POST['note_id'] : 0;
$labels = isset($_POST['labels']) && is_array($_POST['labels']) ? $_POST['labels'] : [];
$new_label = isset($_POST['new_label']) ? trim($_POST['new_label']) : '';

if (empty($title)) {
    echo json_encode(['success' => false, 'error' => 'Title cannot be empty']);
    exit;
}

try {
    $conn->beginTransaction();

    // Check edit permissions
    $can_edit = false;
    if ($note_id) {
        $stmt = $conn->prepare("SELECT user_id FROM notes WHERE id = ?");
        $stmt->execute([$note_id]);
        $note = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($note) {
            $owner_id = $note['user_id'];
            $is_owner = ($owner_id == $user_id);
            if ($is_owner) {
                $can_edit = true;
            } else {
                // Check permissions from shared_notes
                $stmt = $conn->prepare("SELECT permission FROM shared_notes WHERE note_id = ? AND shared_with_user_id = ?");
                $stmt->execute([$note_id, $user_id]);
                $shared = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($shared && isset($shared['permission']) && $shared['permission'] === 'edit') {
                    $can_edit = true;
                }
            }
        }
    } else {
        // For new notes, only the owner can create
        $can_edit = true;
    }

    if (!$can_edit) {
        echo json_encode(['success' => false, 'error' => 'You do not have permission to edit this note']);
        exit;
    }

    if ($note_id) {
        // Update existing note
        $stmt = $conn->prepare("UPDATE notes SET title = ?, content = ? WHERE id = ?");
        $stmt->execute([$title, $content, $note_id]);
    } else {
        // Create new note
        $stmt = $conn->prepare("INSERT INTO notes (user_id, title, content) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $title, $content]);
        $note_id = $conn->lastInsertId();
    }

    // Delete all old labels from the note
    $stmt = $conn->prepare("DELETE FROM note_labels WHERE note_id = ?");
    $stmt->execute([$note_id]);

    // Add new label if exists
    if ($new_label) {
        $stmt = $conn->prepare("INSERT IGNORE INTO labels (user_id, name) VALUES (?, ?)");
        $stmt->execute([$user_id, $new_label]);
        $label_id = $conn->lastInsertId();
        if ($label_id) {
            $labels[] = $label_id; // Add new label to the list to attach
        }
    }

    // Attach selected labels
    if (!empty($labels)) {
        $stmt = $conn->prepare("INSERT INTO note_labels (note_id, label_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE note_id = note_id");
        foreach ($labels as $label_id) {
            if (is_numeric($label_id)) {
                $stmt->execute([$note_id, (int)$label_id]);
            }
        }
    }

    $conn->commit();

    // Get list of labels to return
    $stmt = $conn->prepare("SELECT name FROM labels WHERE id IN (SELECT label_id FROM note_labels WHERE note_id = ?)");
    $stmt->execute([$note_id]);
    $label_names = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode(['success' => true, 'note_id' => $note_id, 'labels' => $label_names]);
} catch (PDOException $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>