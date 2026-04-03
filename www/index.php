<?php
session_start();
require_once 'admin/db-pdo.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: /guest.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Handle password input for protected notes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['note_password']) && isset($_POST['note_id'])) {
    $note_id = (int)$_POST['note_id'];
    $stmt = $conn->prepare("SELECT password FROM notes WHERE id = ? AND is_password_protected = 1");
    $stmt->execute([$note_id]);
    $note = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($note && password_verify($_POST['note_password'], $note['password'])) {
        $_SESSION['note_access'][$note_id] = true;
        header("Location: " . $_POST['redirect_url']);
        exit;
    } else {
        $_SESSION['error'] = "Incorrect note password.";
        header("Location: /index.php");
        exit;
    }
}

// Get user information
$stmt = $conn->prepare("SELECT username, avatar FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user's labels
$stmt = $conn->prepare("SELECT id, name FROM labels WHERE user_id = ? ORDER BY name ASC");
$stmt->execute([$user_id]);
$labels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's notes
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_label_id = isset($_GET['label_id']) ? (int)$_GET['label_id'] : 0;

// Pagination settings
$items_per_page = 9; // Number of notes per page
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page); // Ensure page is at least 1
$offset = ($current_page - 1) * $items_per_page;

// Get total number of notes for pagination
if ($filter_label_id) {
    $count_sql = "SELECT COUNT(DISTINCT n.id) as total FROM notes n 
                  JOIN note_labels nl ON n.id = nl.note_id 
                  WHERE n.user_id = ? AND nl.label_id = ?";
    $count_params = [$user_id, $filter_label_id];
    if ($search_query) {
        $count_sql .= " AND (n.title LIKE ? OR n.content LIKE ?)";
        $search_term = "%$search_query%";
        $count_params[] = $search_term;
        $count_params[] = $search_term;
    }
} else {
    $count_sql = "SELECT COUNT(*) as total FROM notes WHERE user_id = ?";
    $count_params = [$user_id];
    if ($search_query) {
        $count_sql .= " AND (title LIKE ? OR content LIKE ?)";
        $search_term = "%$search_query%";
        $count_params[] = $search_term;
        $count_params[] = $search_term;
    }
}

$stmt = $conn->prepare($count_sql);
$stmt->execute($count_params);
$total_notes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_notes / $items_per_page);
$current_page = min($current_page, $total_pages); // Ensure page doesn't exceed total

$notes = [];

if ($filter_label_id) {
    $sql = "SELECT n.* FROM notes n 
            JOIN note_labels nl ON n.id = nl.note_id 
            WHERE n.user_id = ? AND nl.label_id = ?";
    $params = [$user_id, $filter_label_id];
    if ($search_query) {
        $sql .= " AND (n.title LIKE ? OR n.content LIKE ?)";
        $search_term = "%$search_query%";
        $params[] = $search_term;
        $params[] = $search_term;
    }
    $sql .= " ORDER BY n.is_pinned DESC, n.pinned_at DESC, n.updated_at DESC LIMIT " . (int)$items_per_page . " OFFSET " . (int)$offset;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $sql = "SELECT * FROM notes WHERE user_id = ?";
    $params = [$user_id];
    if ($search_query) {
        $sql .= " AND (title LIKE ? OR content LIKE ?)";
        $search_term = "%$search_query%";
        $params[] = $search_term;
        $params[] = $search_term;
    }
    $sql .= " ORDER BY is_pinned DESC, pinned_at DESC, updated_at DESC LIMIT " . (int)$items_per_page . " OFFSET " . (int)$offset;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get shared notes with user
$stmt = $conn->prepare("SELECT n.*, s.permission 
                        FROM notes n 
                        JOIN shared_notes s ON n.id = s.note_id 
                        WHERE s.shared_with_user_id = ? 
                        ORDER BY n.created_at DESC");
$stmt->execute([$user_id]);
$shared_notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get labels for each note
$note_labels = [];
foreach (array_merge($notes, $shared_notes) as $note) {
    $stmt = $conn->prepare("SELECT l.id, l.name FROM labels l 
                            JOIN note_labels nl ON l.id = nl.label_id 
                            WHERE nl.note_id = ?");
    $stmt->execute([$note['id']]);
    $note_labels[$note['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NoteWeb - Home</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Quill CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/styles.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding-top: 60px;
        }
        .guest-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            padding: 0 2rem;
            z-index: 1000;
            justify-content: space-between;
        }
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            cursor: pointer;
        }
        .nav-logo {
            font-size: 1.8rem;
            color: #4267B2;
        }
        .nav-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
        }
        .navbar-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .mode-toggle-btn {
            background: none;
            border: none;
            color: #2c3e50;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
        }
        .dark-mode .mode-toggle-btn {
            color: #ffffff;
        }
        .mode-toggle-btn:hover {
            transform: scale(1.1);
        }
        .btn-nav {
            background-color: #6384c6;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-nav:hover {
            background-color: #1a4789;
            color: white;
            transform: translateY(-2px);
        }
        .btn-nav.btn-danger {
            background-color: #dc3545;
        }
        .btn-nav.btn-danger:hover {
            background-color: #c82333;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #2c3e50;
        }
        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #6384c6;
        }
        .user-avatar-placeholder {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background-color: #e9ecef;
            border: 2px solid #6384c6;
        }
        .note-app-container {
            background: white;
            border-radius: 15px;
            padding: 2.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            max-width: 1200px;
            margin: 2rem auto;
        }
        .dark-mode body {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
        }
        .dark-mode .note-app-container {
            background: var(--card-bg);
        }

        /* Alert styles */
        .alert {
            border-radius: 10px;
            margin-bottom: 1.5rem;
            padding: 1rem 1.5rem;
            position: relative;
        }
        .alert-danger {
            background-color: #ffe5e5;
            border-color: #ffcccc;
            color: #cc0000;
        }
        .alert-success {
            background-color: #e5ffe5;
            border-color: #ccffcc;
            color: #006600;
        }
        .alert-warning {
            background-color: #fff3cd;
            border-color: #ffeeba;
            color: #856404;
        }
        .alert-warning .alert-content {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding-right: 2rem;
        }
        .alert .btn-warning {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #000;
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
            border-radius: 15px;
            white-space: nowrap;
        }
        .alert .btn-warning:hover {
            background-color: #e0a800;
            border-color: #d39e00;
            transform: translateY(-1px);
        }
        .alert .btn-close {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 1.25rem;
            padding: 0;
            margin: 0;
            opacity: 0.5;
            cursor: pointer;
            width: 1rem;
            height: 1rem;
        }
        .alert .btn-close:hover {
            opacity: 0.75;
        }
        .alert .btn-close::before {
            content: "×";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        /* Controls container styles */
        .controls-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }

        .dark-mode .controls-container {
            background: var(--card-bg);
        }

        .search-filter-form .input-group {
            margin-bottom: 1rem !important;
        }

        .search-filter-form .form-control {
            border-radius: 20px 0 0 20px;
            padding: 0.8rem 1.2rem;
            border: 1px solid var(--border-color);
            background-color: var(--input-bg);
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .search-filter-form .form-control:focus {
            box-shadow: 0 0 0 0.2rem rgba(99, 132, 198, 0.25);
            border-color: #6384c6;
        }

        .search-filter-form .input-group-append .btn {
            border-radius: 0 20px 20px 0;
            padding: 0.8rem 1.5rem;
            background-color: #6384c6;
            border-color: #6384c6;
            color: white;
            transition: all 0.3s ease;
        }

        .search-filter-form .input-group-append .btn:hover {
            background-color: #1a4789;
            border-color: #1a4789;
            transform: translateY(-2px);
        }

        .search-filter-form select.form-control {
            border-radius: 20px;
            padding: 0.8rem 1.2rem;
            cursor: pointer;
            background-color: var(--input-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .search-filter-form select.form-control:focus {
            box-shadow: 0 0 0 0.2rem rgba(99, 132, 198, 0.25);
            border-color: #6384c6;
        }

        .view-toggle {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .view-toggle .btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .view-toggle .btn:hover {
            background-color: #6384c6;
            border-color: #6384c6;
            color: white;
            transform: translateY(-2px);
        }

        .view-toggle .btn.active {
            background-color: #6384c6;
            border-color: #6384c6;
            color: white;
        }

        .view-toggle .btn i {
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .controls-container {
                padding: 1.5rem;
            }

            .view-toggle {
                justify-content: center;
                margin-top: 1rem;
            }

            .search-filter-form .input-group {
                margin-bottom: 1rem !important;
            }
        }

        .note-form-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-color);
        }

        .dark-mode .note-form-container {
            background: var(--card-bg);
        }

        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .custom-input {
            border-radius: 10px;
            padding: 0.8rem 1rem;
            border: 1px solid var(--border-color);
            background-color: var(--input-bg);
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .custom-input:focus {
            border-color: #6384c6;
            box-shadow: 0 0 0 0.2rem rgba(99, 132, 198, 0.25);
        }

        .btn-action {
            background-color: #6384c6;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-action:hover {
            background-color: #1a4789;
            color: white;
            transform: translateY(-2px);
        }

        #editor {
            border-radius: 10px;
            border: 1px solid var(--border-color);
            margin-bottom: 1rem;
        }

        .ql-toolbar {
            border-radius: 10px 10px 0 0;
            border-color: var(--border-color) !important;
            background-color: var(--input-bg) !important;
        }

        .ql-container {
            border-radius: 0 0 10px 10px;
            border-color: var(--border-color) !important;
            background-color: var(--input-bg) !important;
        }

        .form-check-inline {
            margin-right: 1rem;
            margin-bottom: 0.5rem;
        }

        .form-check-input {
            cursor: pointer;
        }

        .form-check-label {
            cursor: pointer;
            user-select: none;
        }

        /* Note container styles */
        .note-container {
            margin-top: 2rem;
            margin-bottom: 2rem;
        }

        .note-container.grid-view {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .note-container.list-view {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .note-item {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .dark-mode .note-item {
            background: var(--card-bg);
        }

        .note-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .note-item h5 {
            color: var(--text-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .note-item h5 .fa-thumbtack {
            font-size: 0.9rem;
        }

        .note-content {
            color: var(--text-color);
            font-size: 0.95rem;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .note-item small {
            color: #6c757d;
            font-size: 0.85rem;
            display: block;
            margin-bottom: 0.5rem;
        }

        .labels {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge-info {
            background-color: #17a2b8;
            color: white;
        }

        .note-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .note-actions .btn {
            width: 35px;
            height: 35px;
            padding: 0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            border: none;
        }

        .note-actions .btn:hover {
            transform: translateY(-2px);
        }

        .note-actions .btn i {
            font-size: 0.9rem;
        }

        .note-actions .btn-purple {
            background-color: #6f42c1;
            color: white;
        }

        .note-actions .btn-warning {
            background-color: #ffc107;
            color: #000;
        }

        .note-actions .btn-success {
            background-color: #28a745;
            color: white;
        }

        .note-actions .btn-danger {
            background-color: #dc3545;
            color: white;
        }

        .no-notes {
            text-align: center;
            padding: 2rem;
            color: var(--text-color);
            background: white;
            border-radius: 15px;
            border: 1px solid var(--border-color);
            margin: 2rem 0;
        }

        .dark-mode .no-notes {
            background: var(--card-bg);
        }

        /* Password prompt styles */
        .password-prompt {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 1rem;
            border: 1px solid var(--border-color);
        }

        .dark-mode .password-prompt {
            background: var(--card-bg);
        }

        .password-prompt .form-control {
            max-width: 250px;
            margin: 1rem 0;
        }

        .password-prompt .btn {
            padding: 0.5rem 1rem;
            border-radius: 20px;
        }

        @media (max-width: 768px) {
            .note-container.grid-view {
                grid-template-columns: 1fr;
            }

            .note-item {
                padding: 1.2rem;
            }

            .note-actions {
                flex-wrap: wrap;
            }
        }

        /* Modal styles */
        .modal-content {
            background: var(--card-bg);
            border-radius: 15px;
            border: 1px solid var(--border-color);
        }

        .dark-mode .modal-content {
            background: #2d2d2d;
            border-color: #404040;
        }

        .modal-header {
            border-bottom: 1px solid var(--border-color);
            padding: 1.5rem;
        }

        .dark-mode .modal-header {
            border-color: #404040;
        }

        .modal-title {
            color: var(--text-color);
            font-weight: 600;
        }

        .dark-mode .modal-title {
            color: #ffffff;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 1.5rem;
        }

        .dark-mode .modal-footer {
            border-color: #404040;
        }

        .modal .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .dark-mode .modal .form-label {
            color: #ffffff;
        }

        .modal .form-control {
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
            color: var(--text-color);
            border-radius: 10px;
            padding: 0.8rem 1rem;
        }

        .dark-mode .modal .form-control {
            background-color: #333333;
            border-color: #404040;
            color: #ffffff;
        }

        .modal .form-control:focus {
            border-color: #6384c6;
            box-shadow: 0 0 0 0.2rem rgba(99, 132, 198, 0.25);
        }

        .modal .btn-secondary {
            background-color: #6c757d;
            border: none;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .modal .btn-secondary:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        .modal .btn-success {
            background-color: #28a745;
            border: none;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .modal .btn-success:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        .modal .close {
            color: var(--text-color);
            opacity: 0.5;
            transition: all 0.3s ease;
        }

        .dark-mode .modal .close {
            color: #ffffff;
        }

        .modal .close:hover {
            opacity: 1;
        }

        /* Share modal specific styles */
        #shareModal textarea {
            min-height: 100px;
            resize: vertical;
        }

        .dark-mode #shareModal textarea::placeholder {
            color: #888888;
        }

        #shareModal select {
            background-color: var(--input-bg);
            border: 1px solid var(--border-color);
            color: var(--text-color);
            border-radius: 10px;
            padding: 0.8rem 1rem;
        }

        .dark-mode #shareModal select {
            background-color: #333333;
            border-color: #404040;
            color: #ffffff;
        }

        #shareModal select:focus {
            border-color: #6384c6;
            box-shadow: 0 0 0 0.2rem rgba(99, 132, 198, 0.25);
        }

        .dark-mode #shareModal select option {
            background-color: #333333;
            color: #ffffff;
        }
    </style>
</head>
<body>
    <nav class="guest-navbar">
        <a href="/index.php" class="navbar-brand">
            <i class="fas fa-sticky-note nav-logo"></i>
            <span class="nav-title">NoteWeb</span>
        </a>
        <div class="navbar-right">
            <div class="user-info">
                <?php if ($user['avatar']): ?>
                    <img src="/<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="user-avatar">
                <?php else: ?>
                    <div class="user-avatar-placeholder"></div>
                <?php endif; ?>
                <span><?php echo htmlspecialchars($user['username']); ?></span>
            </div>
            <button class="mode-toggle-btn" id="mode-toggle" aria-label="Toggle light/dark mode">
                    <i class="fas fa-moon"></i>
                </button>
            <a href="/profile.php" class="btn-nav">
                <i class="fas fa-user"></i>
                Profile
            </a>
            <a href="/labels.php" class="btn-nav">
                <i class="fas fa-tags"></i>
                Labels
            </a>
            <a href="/logout.php" class="btn-nav btn-danger">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
            </div>
    </nav>

    <div class="note-app-container">
        <?php if (isset($_SESSION['is_activated']) && !$_SESSION['is_activated']): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <div class="alert-content">
                    <strong>Your account is not verified!</strong> Please check your email to complete the activation process. 
                    <a href="#" class="btn btn-sm btn-warning" id="resend-activation">Resend activation email</a>
        </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Search, Filter and View Toggle Controls -->
        <div class="controls-container mb-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <form method="GET" action="" class="search-filter-form">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" name="search" placeholder="Search by title or content..." value="<?php echo htmlspecialchars($search_query); ?>">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <select class="form-control" name="label_id" id="filter-label" onchange="this.form.submit()">
                                <option value="0" <?php echo $filter_label_id == 0 ? 'selected' : ''; ?>>All Labels</option>
                                <?php foreach ($labels as $label): ?>
                                    <option value="<?php echo $label['id']; ?>" <?php echo $filter_label_id == $label['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($label['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="col-md-4 text-right">
                    <div class="view-toggle">
                        <button class="btn btn-outline-secondary btn-sm view-btn" data-view="grid" title="Grid view">
                            <i class="fas fa-th-large"></i>
                        </button>
                        <button class="btn btn-outline-secondary btn-sm view-btn" data-view="list" title="List view">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notification -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <!-- Add note form -->
        <div class="mb-4 note-form-container">
            <div class="form-group">
                <label for="title" class="form-label">Title</label>
                <input type="text" class="form-control custom-input" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="content" class="form-label">Content</label>
                <div id="editor" style="min-height: 150px;"></div>
                <input type="hidden" id="content" name="content">
            </div>
            <div class="form-group">
                <button type="button" id="new-note-btn" class="btn-action">
                    <i class="fas fa-plus me-2"></i>New Note
                </button>
                    </div>
            <div class="form-group">
                <label class="form-label">Assign labels:</label>
                <div id="label-checkboxes">
                    <?php if (empty($labels)): ?>
                        <p>No labels yet. Please create labels in the "Labels" page.</p>
                    <?php else: ?>
                        <?php foreach ($labels as $label): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input label-checkbox" type="checkbox" 
                                       value="<?php echo $label['id']; ?>" 
                                       data-label-name="<?php echo htmlspecialchars($label['name']); ?>">
                                <label class="form-check-label"><?php echo htmlspecialchars($label['name']); ?></label>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div id="autosave-status" class="text-muted small mt-2"></div>
        </div>

        <!-- My notes list -->
        <div class="note-container" id="note-container">
            <?php if (empty($notes)): ?>
                <div class="no-notes">No notes found.</div>
            <?php else: ?>
                <?php foreach ($notes as $row): ?>
                    <div class="note-item" data-note-id="<?php echo $row['id']; ?>">
                        <h5>
                            <?php if ($row['is_pinned']): ?>
                                <i class="fas fa-thumbtack text-purple" title="Pinned note"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['title']); ?>
                            <?php if ($row['is_password_protected']): ?>
                                <i class="fas fa-lock ml-2" title="Note protected by password"></i>
                            <?php endif; ?>
                            <?php if ($row['is_shared']): ?>
                                <i class="fas fa-share-alt ml-2" title="Note shared"></i>
                            <?php endif; ?>
                        </h5>
                        <?php if ($row['is_password_protected'] && !isset($_SESSION['note_access'][$row['id']])): ?>
                            <div class="note-content">
                                <form action="/index.php" method="POST" class="password-prompt">
                                    <input type="hidden" name="note_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="redirect_url" value="/edit_note.php?id=<?php echo $row['id']; ?>">
                                    <div class="form-group">
                                        <label for="note_password_<?php echo $row['id']; ?>">Enter password to view</label>
                                        <input type="password" class="form-control" id="note_password_<?php echo $row['id']; ?>" name="note_password" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-unlock"></i> Open
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="note-content">
                                <?php echo substr(strip_tags($row['content']), 0, 100) . (strlen(strip_tags($row['content'])) > 100 ? '...' : ''); ?>
                            </div>
                            <small>
                                <?php if ($row['updated_at'] != $row['created_at']): ?>
                                    Updated: <?php echo $row['updated_at']; ?>
                                <?php else: ?>
                                    Created: <?php echo $row['created_at']; ?>
                                <?php endif; ?>
                            </small>
                            <?php if (!empty($note_labels[$row['id']])): ?>
                                <div class="labels mt-1">
                                    <?php foreach ($note_labels[$row['id']] as $label): ?>
                                        <span class="badge badge-info mr-1"><?php echo htmlspecialchars($label['name']); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <div class="note-actions mt-2">
                                <button type="button" class="btn btn-sm btn-purple pin-btn" data-note-id="<?php echo $row['id']; ?>" data-toggle="tooltip" title="<?php echo $row['is_pinned'] ? 'Unpin' : 'Pin'; ?> note">
                                    <i class="fas fa-thumbtack <?php echo $row['is_pinned'] ? 'text-white' : 'text-white'; ?>"></i>
                                </button>
                                <a href="/edit_note.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning" data-toggle="tooltip" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-success share-btn" data-note-id="<?php echo $row['id']; ?>" data-toggle="modal" data-target="#shareModal" title="Share">
                                    <i class="fas fa-share-alt"></i>
                                </button>
                                <a href="/delete_note.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete?')" data-toggle="tooltip" title="Delete">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($current_page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo ($current_page - 1); ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $filter_label_id ? '&label_id=' . $filter_label_id : ''; ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php
                $start_page = max(1, $current_page - 2);
                $end_page = min($total_pages, $start_page + 4);
                $start_page = max(1, $end_page - 4);
                
                for ($i = $start_page; $i <= $end_page; $i++):
                ?>
                    <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $filter_label_id ? '&label_id=' . $filter_label_id : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>

                <?php if ($current_page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo ($current_page + 1); ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $filter_label_id ? '&label_id=' . $filter_label_id : ''; ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>

        <!-- Shared notes with me -->
        <h4>Shared notes with me</h4>
        <div class="note-container" id="shared-note-container">
            <?php if (empty($shared_notes)): ?>
                <div class="no-notes">No notes shared with you.</div>
            <?php else: ?>
                <?php foreach ($shared_notes as $row): ?>
                    <div class="note-item" data-note-id="<?php echo $row['id']; ?>">
                        <h5>
                            <?php echo htmlspecialchars($row['title']); ?>
                            <?php if ($row['is_password_protected']): ?>
                                <i class="fas fa-lock ml-2" title="Note protected by password"></i>
                            <?php endif; ?>
                            <span class="badge badge-secondary ml-2"><?php echo $row['permission'] === 'read' ? 'Read only' : 'Editable'; ?></span>
                        </h5>
                        <?php if ($row['is_password_protected'] && !isset($_SESSION['note_access'][$row['id']])): ?>
                            <div class="note-content">
                                <form action="/index.php" method="POST" class="password-prompt">
                                    <input type="hidden" name="note_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="redirect_url" value="/edit_note.php?id=<?php echo $row['id']; ?>">
                                    <div class="form-group">
                                        <label for="note_password_<?php echo $row['id']; ?>">Enter password to view</label>
                                        <input type="password" class="form-control" id="note_password_<?php echo $row['id']; ?>" name="note_password" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-unlock"></i> Open
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="note-content">
                                <?php echo substr(strip_tags($row['content']), 0, 100) . (strlen(strip_tags($row['content'])) > 100 ? '...' : ''); ?>
                            </div>
                            <small>Created: <?php echo $row['created_at']; ?></small>
                            <?php if (!empty($note_labels[$row['id']])): ?>
                                <div class="labels mt-1">
                                    <?php foreach ($note_labels[$row['id']] as $label): ?>
                                        <span class="badge badge-info mr-1"><?php echo htmlspecialchars($label['name']); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <div class="note-actions mt-2">
                                <a href="/edit_note.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning" data-toggle="tooltip" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-info copy-note-btn" data-note-id="<?php echo $row['id']; ?>" data-toggle="tooltip" title="Make a copy">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Share note modal -->
        <div class="modal fade" id="shareModal" tabindex="-1" role="dialog" aria-labelledby="shareModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="shareModalLabel">Share note</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="share-form">
                            <div class="form-group">
                                <label for="share-emails">Recipient emails (enter multiple emails, separated by commas):</label>
                                <textarea class="form-control" id="share-emails" name="emails" placeholder="email1@example.com,email2@example.com" required></textarea>
                            </div>
                            <div class="form-group">
                                <label for="permission">Access permission:</label>
                                <select class="form-control" id="permission" name="permission">
                                    <option value="read">Read only</option>
                                    <option value="edit">Editable</option>
                                </select>
                            </div>
                            <input type="hidden" id="share-note-id" name="note_id">
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-success" id="share-submit-btn">Share</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        $(function () {
            $('[data-toggle="tooltip"]').tooltip();
        });

        // Function to reorder notes based on pin status
        function reorderNotes() {
            const noteContainer = document.getElementById('note-container');
            const notes = Array.from(noteContainer.children);
            
            notes.sort((a, b) => {
                const aPinned = a.querySelector('.fa-thumbtack.text-purple') !== null;
                const bPinned = b.querySelector('.fa-thumbtack.text-purple') !== null;
                
                if (aPinned === bPinned) {
                    // If both are pinned or both are unpinned, maintain current order
                    return 0;
                }
                return aPinned ? -1 : 1;
            });

            // Clear and re-append notes in new order
            noteContainer.innerHTML = '';
            notes.forEach(note => noteContainer.appendChild(note));
        }

        // Handle pin/unpin notes
        document.querySelectorAll('.pin-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                try {
                    const noteId = btn.dataset.noteId;
                    const icon = btn.querySelector('.fa-thumbtack');
                    if (!icon) {
                        console.error('Pin icon not found');
                        return;
                    }

                    const noteItem = btn.closest('.note-item');
                    const pinnedIcon = noteItem.querySelector('h5 .fa-thumbtack');

                    const formData = new FormData();
                    formData.append('note_id', noteId);

                    const response = await fetch('/pin_note.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    
                    const result = await response.json();

                    if (result.success) {
                        // Update the pin status visually
                        if (result.is_pinned) {
                            icon.classList.add('text-white');
                            btn.setAttribute('title', 'Unpin note');
                            btn.setAttribute('data-original-title', 'Unpin note');
                            // Add pinned icon to title if not exists
                            if (!pinnedIcon) {
                                const newPinnedIcon = document.createElement('i');
                                newPinnedIcon.className = 'fas fa-thumbtack text-purple';
                                newPinnedIcon.title = 'Pinned note';
                                noteItem.querySelector('h5').insertBefore(newPinnedIcon, noteItem.querySelector('h5').firstChild);
                            }
                        } else {
                            icon.classList.add('text-white');
                            btn.setAttribute('title', 'Pin note');
                            btn.setAttribute('data-original-title', 'Pin note');
                            // Remove pinned icon from title
                            if (pinnedIcon) {
                                pinnedIcon.remove();
                            }
                        }
                        
                        // Refresh tooltip
                        $(btn).tooltip('dispose').tooltip();
                        
                        // Show success message with animation
                        const toast = document.createElement('div');
                        toast.className = 'alert alert-success alert-dismissible fade';
                        toast.style.position = 'fixed';
                        toast.style.top = '20px';
                        toast.style.right = '20px';
                        toast.style.zIndex = '9999';
                        toast.style.transform = 'translateX(100%)';
                        toast.style.transition = 'transform 0.3s ease-in-out';
                        toast.innerHTML = `
                            ${result.message}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        `;
                        document.body.appendChild(toast);
                        
                        // Trigger animation
                        setTimeout(() => {
                            toast.classList.add('show');
                            toast.style.transform = 'translateX(0)';
                        }, 10);
                        
                        // Remove toast after 3 seconds with animation
                        setTimeout(() => {
                            toast.style.transform = 'translateX(100%)';
                            setTimeout(() => toast.remove(), 300);
                        }, 3000);

                        // Reorder notes without page reload
                        reorderNotes();

                        // Add animation to the moved note
                        noteItem.style.transition = 'all 0.3s ease-in-out';
                        noteItem.style.backgroundColor = result.is_pinned ? 'var(--card-bg)' : 'var(--card-bg)';
                        setTimeout(() => {
                            noteItem.style.backgroundColor = '';
                        }, 300);
                    } else {
                        throw new Error(result.error || 'Failed to update pin status');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Error: ' + error.message);
                }
            });
        });

        // Initialize Quill editor
        const quill = new Quill('#editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                    ['image', 'link'],
                    [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                ]
            }
        });

        // Handle image upload from toolbar Quill
        quill.getModule('toolbar').addHandler('image', function() {
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/jpeg,image/png,image/gif');
            input.onchange = async function() {
                if (input.files[0]) {
                    if (input.files[0].size > 2 * 1024 * 1024) {
                        alert('Image size exceeds 2MB!');
                        return;
                    }
                    const formData = new FormData();
                    formData.append('image', input.files[0]);
                    try {
                        const response = await fetch('/upload_image.php', {
                            method: 'POST',
                            body: formData
                        });
                        if (!response.ok) {
                            throw new Error('Server error when uploading image');
                        }
                        const result = await response.json();
                        if (result.success) {
                            const range = quill.getSelection();
                            quill.insertEmbed(range ? range.index : quill.getLength(), 'image', '/' + result.path);
                        } else {
                            alert('Image upload error: ' + (result.error || 'Unknown'));
                        }
                    } catch (error) {
                        alert('Image upload error: ' + error.message);
                    }
                }
            };
            input.click();
        });

        // Autosave logic
        let currentNoteId = null;
        let autosaveTimeout = null;
        const autosaveStatus = document.getElementById('autosave-status');

        async function autosave() {
            const title = document.getElementById('title').value.trim();
            const content = quill.root.innerHTML;

            if (!title && content === '<p><br></p>') {
                autosaveStatus.textContent = 'No content to save';
                return;
            }

            autosaveStatus.textContent = 'Saving...';

            try {
                const formData = new FormData();
                formData.append('title', title);
                formData.append('content', content);
                if (currentNoteId) {
                    formData.append('note_id', currentNoteId);
                }

                const selectedLabels = [];
                document.querySelectorAll('.label-checkbox:checked').forEach(checkbox => {
                    selectedLabels.push(checkbox.value);
                });
                selectedLabels.forEach(labelId => formData.append('labels[]', labelId));

                const response = await fetch('/save_note.php', {
                    method: 'POST',
                    body: formData
                });
                if (!response.ok) {
                    throw new Error('Server error when saving note');
                }
                const result = await response.json();

                if (result.success) {
                    autosaveStatus.textContent = 'Saved at ' + new Date().toLocaleTimeString();
                    if (!currentNoteId && result.note_id) {
                        currentNoteId = result.note_id;
                        const noteContainer = document.getElementById('note-container');
                        const newNote = document.createElement('div');
                        newNote.className = 'note-item';
                        newNote.dataset.noteId = currentNoteId;
                        let labelsHtml = '';
                        if (result.labels && result.labels.length) {
                            labelsHtml = '<div class="labels mt-1">' + result.labels.map(l => `<span class="badge badge-info mr-1">${l}</span>`).join(' ') + '</div>';
                        }
                        newNote.innerHTML = `
                            <h5>${title}</h5>
                            <div class="note-content">${content}</div>
                            <small>Created: ${new Date().toLocaleString()}</small>
                            ${labelsHtml}
                            <div class="note-actions mt-2">
                                <button type="button" class="btn btn-sm btn-purple pin-btn" data-note-id="${currentNoteId}" data-toggle="tooltip" title="Pin note">
                                    <i class="fas fa-thumbtack text-white"></i>
                                </button>
                                <a href="/edit_note.php?id=${currentNoteId}" class="btn btn-sm btn-warning" data-toggle="tooltip" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-success share-btn" data-note-id="${currentNoteId}" data-toggle="modal" data-target="#shareModal" title="Share">
                                    <i class="fas fa-share-alt"></i>
                                </button>
                                <a href="/delete_note.php?id=${currentNoteId}" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete?')" data-toggle="tooltip" title="Delete">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        `;
                        noteContainer.prepend(newNote);
                        // Initialize tooltip for new note buttons
                        $(newNote).find('[data-toggle="tooltip"]').tooltip();
                        
                        // Add pin button event listener for new note
                        const newPinBtn = newNote.querySelector('.pin-btn');
                        if (newPinBtn) {
                            newPinBtn.addEventListener('click', async () => {
                                try {
                                    const noteId = newPinBtn.dataset.noteId;
                                    const icon = newPinBtn.querySelector('.fa-thumbtack');
                                    if (!icon) {
                                        console.error('Pin icon not found');
                                        return;
                                    }

                                    const noteItem = newPinBtn.closest('.note-item');
                                    const pinnedIcon = noteItem.querySelector('h5 .fa-thumbtack');

                                    const formData = new FormData();
                                    formData.append('note_id', noteId);

                                    const response = await fetch('/pin_note.php', {
                                        method: 'POST',
                                        body: formData
                                    });
                                    
                                    if (!response.ok) {
                                        throw new Error(`HTTP error! status: ${response.status}`);
                                    }
                                    
                                    const result = await response.json();

                                    if (result.success) {
                                        // Update the pin status visually
                                        if (result.is_pinned) {
                                            icon.classList.add('text-white');
                                            newPinBtn.setAttribute('title', 'Unpin note');
                                            newPinBtn.setAttribute('data-original-title', 'Unpin note');
                                            // Add pinned icon to title if not exists
                                            if (!pinnedIcon) {
                                                const newPinnedIcon = document.createElement('i');
                                                newPinnedIcon.className = 'fas fa-thumbtack text-purple';
                                                newPinnedIcon.title = 'Pinned note';
                                                noteItem.querySelector('h5').insertBefore(newPinnedIcon, noteItem.querySelector('h5').firstChild);
                                            }
                                        } else {
                                            icon.classList.add('text-white');
                                            newPinBtn.setAttribute('title', 'Pin note');
                                            newPinBtn.setAttribute('data-original-title', 'Pin note');
                                            // Remove pinned icon from title
                                            if (pinnedIcon) {
                                                pinnedIcon.remove();
                                            }
                                        }
                                        
                                        // Refresh tooltip
                                        $(newPinBtn).tooltip('dispose').tooltip();
                                        
                                        // Reorder notes without page reload
                                        reorderNotes();

                                        // Add animation to the moved note
                                        noteItem.style.transition = 'all 0.3s ease-in-out';
                                        noteItem.style.backgroundColor = result.is_pinned ? 'var(--card-bg)' : 'var(--card-bg)';
                                        setTimeout(() => {
                                            noteItem.style.backgroundColor = '';
                                        }, 300);
                                    } else {
                                        throw new Error(result.error || 'Failed to update pin status');
                                    }
                                } catch (error) {
                                    console.error('Error:', error);
                                    alert('Error: ' + error.message);
                                }
                            });
                        }
                    } else {
                        const noteItem = document.querySelector(`[data-note-id="${currentNoteId}"]`);
                        if (noteItem) {
                            noteItem.querySelector('h5').textContent = title;
                            noteItem.querySelector('.note-content').innerHTML = content;
                            if (result.labels && result.labels.length) {
                                const labelsDiv = noteItem.querySelector('.labels') || document.createElement('div');
                                labelsDiv.className = 'labels mt-1';
                                labelsDiv.innerHTML = result.labels.map(l => `<span class="badge badge-info mr-1">${l}</span>`).join(' ');
                                if (!noteItem.querySelector('.labels')) noteItem.insertBefore(labelsDiv, noteItem.querySelector('.note-actions'));
                            }
                        }
                    }
                } else {
                    autosaveStatus.textContent = 'Error: ' + result.error;
                }
            } catch (error) {
                autosaveStatus.textContent = 'Error: ' + error.message;
            }
        }

        document.getElementById('title').addEventListener('input', () => {
            clearTimeout(autosaveTimeout);
            autosaveTimeout = setTimeout(autosave, 1000);
        });

        quill.on('text-change', () => {
            clearTimeout(autosaveTimeout);
            autosaveTimeout = setTimeout(autosave, 1000);
        });

        function clearForm() {
            document.getElementById('title').value = '';
            quill.setContents([]);
            currentNoteId = null;
            document.querySelectorAll('.label-checkbox').forEach(checkbox => checkbox.checked = false);
            autosaveStatus.textContent = '';
        }

        document.getElementById('new-note-btn').addEventListener('click', clearForm);

        document.querySelectorAll('.label-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', async () => {
                const labelId = checkbox.value;
                const action = checkbox.checked ? 'assign' : 'remove';

                try {
                    const formData = new FormData();
                    formData.append('note_id', currentNoteId || '0');
                    formData.append('label_id', labelId);
                    formData.append('action', action);

                    const response = await fetch('/assign_label.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success && currentNoteId) {
                        autosave();
                    } else {
                        alert('Error: ' + result.error);
                        checkbox.checked = !checkbox.checked;
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                    checkbox.checked = !checkbox.checked;
                }
            });
        });

        // Handle view switch
        const noteContainer = document.getElementById('note-container');
        const sharedNoteContainer = document.getElementById('shared-note-container');
        const viewButtons = document.querySelectorAll('.view-btn');

        function setView(view) {
            if (view === 'grid') {
                noteContainer.classList.remove('list-view');
                noteContainer.classList.add('grid-view');
                sharedNoteContainer.classList.remove('list-view');
                sharedNoteContainer.classList.add('grid-view');
                viewButtons.forEach(btn => btn.classList.toggle('active', btn.dataset.view === 'grid'));
            } else {
                noteContainer.classList.remove('grid-view');
                noteContainer.classList.add('list-view');
                sharedNoteContainer.classList.remove('grid-view');
                sharedNoteContainer.classList.add('list-view');
                viewButtons.forEach(btn => btn.classList.toggle('active', btn.dataset.view === 'list'));
            }
            localStorage.setItem('noteView', view);
        }

        // Initialize view mode
        const savedView = localStorage.getItem('noteView') || 'grid';
        setView(savedView);

        // Handle view switch event
        viewButtons.forEach(button => {
            button.addEventListener('click', () => {
                setView(button.dataset.view);
            });
        });

        // Handle mode switch
        const modeToggle = document.getElementById('mode-toggle');
        const modeIcon = modeToggle.querySelector('i');

        function setMode(mode) {
            document.documentElement.classList.remove('light-mode', 'dark-mode');
            document.documentElement.classList.add(mode);
            modeIcon.classList.remove('fa-moon', 'fa-sun');
            modeIcon.classList.add(mode === 'dark-mode' ? 'fa-sun' : 'fa-moon');
            localStorage.setItem('themeMode', mode);
        }

        // Initialize mode
        const savedMode = localStorage.getItem('themeMode') || 'light-mode';
        setMode(savedMode);

        // Handle mode switch event
        modeToggle.addEventListener('click', () => {
            const currentMode = document.documentElement.classList.contains('dark-mode') ? 'dark-mode' : 'light-mode';
            const newMode = currentMode === 'dark-mode' ? 'light-mode' : 'dark-mode';
            setMode(newMode);
        });

        // Handle note sharing
        let currentShareNoteId = null;

        document.querySelectorAll('.share-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                currentShareNoteId = btn.dataset.noteId;
                document.getElementById('share-note-id').value = currentShareNoteId;
                document.getElementById('share-emails').value = ''; // Clear old content
            });
        });

        document.getElementById('share-submit-btn').addEventListener('click', async () => {
            const emails = document.getElementById('share-emails').value.split(',').map(e => e.trim());
            const permission = document.getElementById('permission').value;
            const noteId = document.getElementById('share-note-id').value;

            if (!emails || emails.length === 0 || emails[0] === '') {
                alert('Please enter at least one email!');
                return;
            }

            try {
                const formData = new FormData();
                formData.append('action', 'share');
                formData.append('note_id', noteId);
                formData.append('permission', permission);
                emails.forEach(email => formData.append('emails[]', email));

                const response = await fetch('/share_note.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    alert('Sharing successful!');
                    $('#shareModal').modal('hide');
                    location.reload();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        });

        document.getElementById('resend-activation')?.addEventListener('click', async (e) => {
            e.preventDefault();
            try {
                const response = await fetch('/resend_activation.php', {
                    method: 'POST'
                });
                const result = await response.json();
                if (result.success) {
                    alert('Activation email has been resent. Please check your inbox.');
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        });

        // Handle copying shared notes
        document.querySelectorAll('.copy-note-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                try {
                    const noteId = btn.dataset.noteId;
                    const formData = new FormData();
                    formData.append('note_id', noteId);

                    const response = await fetch('/copy_note.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    
                    const result = await response.json();

                    if (result.success) {
                        // Show success message
                        const toast = document.createElement('div');
                        toast.className = 'alert alert-success alert-dismissible fade show';
                        toast.style.position = 'fixed';
                        toast.style.top = '20px';
                        toast.style.right = '20px';
                        toast.style.zIndex = '9999';
                        toast.innerHTML = `
                            Note copied successfully! Refreshing page...
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        `;
                        document.body.appendChild(toast);

                        // Refresh page after 1 second
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        throw new Error(result.error || 'Failed to copy note');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Error: ' + error.message);
                }
            });
        });

        // Handle revoking access
        document.querySelectorAll('.revoke-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('Are you sure you want to revoke access to this user?')) return;

                const userId = btn.dataset.userId;
                const noteId = btn.closest('tr').dataset.noteId; // Thêm data-note-id vào tr

                try {
                    const formData = new FormData();
                    formData.append('action', 'revoke');  // Thêm action parameter
                    formData.append('note_id', noteId);
                    formData.append('shared_with_user_id', userId);

                    const response = await fetch('/share_note.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        alert('Revoke successful!');
                        location.reload();
                    } else {
                        alert('Error: ' + result.error);
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                }
            });
        });

        // Handle updating permission
        document.querySelectorAll('.permission-select').forEach(select => {
            select.addEventListener('change', async () => {
                const userId = select.dataset.userId;
                const noteId = select.closest('tr').dataset.noteId; // Thêm data-note-id vào tr
                const permission = select.value;

                try {
                    const formData = new FormData();
                    formData.append('action', 'update_permission');  // Thêm action parameter
                    formData.append('note_id', noteId);
                    formData.append('shared_with_user_id', userId);
                    formData.append('permission', permission);

                    const response = await fetch('/share_note.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        alert('Permission updated successfully!');
                    } else {
                        alert('Error: ' + result.error);
                        select.value = select.dataset.originalValue;
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                    select.value = select.dataset.originalValue;
                }
            });
        });

        // Handle alert dismissal
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(alert => {
                const closeButton = alert.querySelector('.btn-close');
                if (closeButton) {
                    closeButton.addEventListener('click', function() {
                        const bsAlert = new bootstrap.Alert(alert);
                        bsAlert.close();
                    });
                }
            });
        });
    </script>
</body>
</html>