<?php
session_start();
require_once 'admin/db-pdo.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}
$user_id = $_SESSION['user_id'];

if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['image'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    $upload_dir = 'uploads/notes/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0775, true);
        chown($upload_dir, 'www-data');
        chgrp($upload_dir, 'www-data');
    }

    if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $user_id . '_' . time() . '.' . $ext;
        $destination = $upload_dir . $filename;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            echo json_encode(['success' => true, 'path' => $destination]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Cannot save image']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid image format or exceeds 2MB']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'No image was uploaded']);
}
?>