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
$stmt = $conn->prepare("SELECT title, content, is_password_protected, password, user_id FROM notes WHERE id = ?");
$stmt->execute([$note_id]);
$note = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$note) {
    $_SESSION['error'] = "Note does not exist.";
    header("Location: /index.php");
    exit;
}

// Check access permissions
$is_owner = $note['user_id'] == $user_id;
$has_access = $is_owner;
$shared = false;
if (!$is_owner) {
    $stmt = $conn->prepare("SELECT permission FROM shared_notes WHERE note_id = ? AND shared_with_user_id = ?");
    $stmt->execute([$note_id, $user_id]);
    $shared = $stmt->fetch(PDO::FETCH_ASSOC);
    $has_access = $shared !== false;
}
$can_edit = $is_owner || ($has_access && isset($shared['permission']) && $shared['permission'] === 'edit');

// Check password if note is protected
$password_verified = true;
if ($note['is_password_protected'] && !isset($_SESSION['note_access'][$note_id])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['note_password'])) {
        if (password_verify($_POST['note_password'], $note['password'])) {
            $_SESSION['note_access'][$note_id] = true;
            $password_verified = true;
        } else {
            $_SESSION['error'] = "Incorrect note password.";
            $password_verified = false;
        }
    } else {
        $password_verified = false;
    }
}

// Check access permissions
if (!$has_access && !$password_verified) {
    $_SESSION['error'] = "You do not have permission to access this note.";
    header("Location: /index.php");
    exit;
}

// Handle enabling/disabling password or changing password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manage_password']) && $password_verified && $is_owner) {
    $is_password_protected = isset($_POST['is_password_protected']) ? 1 : 0;
    $current_password = isset($_POST['current_password']) ? trim($_POST['current_password']) : '';
    $disable_current_password = isset($_POST['disable_current_password']) ? trim($_POST['disable_current_password']) : '';
    $new_password = isset($_POST['new_note_password']) ? trim($_POST['new_note_password']) : '';
    $confirm_password = isset($_POST['confirm_new_password']) ? trim($_POST['confirm_new_password']) : '';

    // Case 1: Enabling password protection for the first time
    if ($is_password_protected && !$note['is_password_protected']) {
        if (empty($new_password)) {
            $_SESSION['error'] = "New password cannot be empty.";
        } elseif (strlen($new_password) < 6) {
            $_SESSION['error'] = "Password must be at least 6 characters.";
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error'] = "New passwords do not match.";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE notes SET is_password_protected = 1, password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $note_id]);
            $_SESSION['success'] = "Password protection enabled successfully!";
            header("Location: /edit_note.php?id=$note_id");
            exit;
        }
    }
    // Case 2: Changing existing password
    elseif ($is_password_protected && $note['is_password_protected']) {
        if (empty($current_password)) {
            $_SESSION['error'] = "Current password is required.";
        } elseif (!password_verify($current_password, $note['password'])) {
            $_SESSION['error'] = "Current password is incorrect.";
        } elseif (empty($new_password)) {
            $_SESSION['error'] = "New password cannot be empty.";
        } elseif (strlen($new_password) < 6) {
            $_SESSION['error'] = "New password must be at least 6 characters.";
        } elseif ($new_password !== $confirm_password) {
            $_SESSION['error'] = "New passwords do not match.";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE notes SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $note_id]);
            $_SESSION['success'] = "Password updated successfully!";
            header("Location: /edit_note.php?id=$note_id");
            exit;
        }
    }
    // Case 3: Disabling password protection
    elseif (!$is_password_protected && $note['is_password_protected']) {
        if (empty($disable_current_password)) {
            $_SESSION['error'] = "Please enter current password to disable protection.";
        } elseif (!password_verify($disable_current_password, $note['password'])) {
            $_SESSION['error'] = "Current password is incorrect.";
        } else {
            $stmt = $conn->prepare("UPDATE notes SET is_password_protected = 0, password = NULL WHERE id = ?");
            $stmt->execute([$note_id]);
            $_SESSION['success'] = "Password protection disabled successfully!";
            header("Location: /edit_note.php?id=$note_id");
            exit;
        }
    }
}

// Get user's labels
$stmt = $conn->prepare("SELECT id, name FROM labels WHERE user_id = ? ORDER BY name ASC");
$stmt->execute([$user_id]);
$labels = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get labels assigned to the note
$stmt = $conn->prepare("SELECT label_id FROM note_labels WHERE note_id = ?");
$stmt->execute([$note_id]);
$assigned_labels = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get list of shared users (if owner)
$shared_users = [];
if ($is_owner) {
    $stmt = $conn->prepare("SELECT u.id, u.email, u.username, s.permission 
                            FROM shared_notes s 
                            JOIN users u ON s.shared_with_user_id = u.id 
                            WHERE s.note_id = ?");
    $stmt->execute([$note_id]);
    $shared_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Note - NoteWeb</title>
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

        .container {
            background: white;
            border-radius: 15px;
            padding: 2.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin: 2rem auto;
            max-width: 1000px;
        }

        .dark-mode .container {
            background: var(--card-bg);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .form-control {
            border-radius: 10px;
            padding: 0.8rem 1rem;
            border: 1px solid var(--border-color);
            background-color: var(--input-bg);
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #6384c6;
            box-shadow: 0 0 0 0.2rem rgba(99, 132, 198, 0.25);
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

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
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

        .alert {
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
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

        .alert-info {
            background-color: #e5f5ff;
            border-color: #b3e5ff;
            color: #0066cc;
        }

        .table {
            background-color: var(--card-bg);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 1rem;
        }

        .table th {
            background-color: rgba(99, 132, 198, 0.1);
            color: var(--text-color);
            font-weight: 600;
            border-bottom: 2px solid var(--border-color);
        }

        .table td {
            color: var(--text-color);
            vertical-align: middle;
        }

        .permission-select {
            max-width: 150px;
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.875rem;
            border-radius: 15px;
        }

        .password-fields {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        #share-form {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1.5rem;
                margin: 1rem;
            }

            .btn-action {
                width: 100%;
                justify-content: center;
                margin-bottom: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <nav class="guest-navbar">
        <a href="/index.php" class="navbar-brand">
            <i class="fas fa-sticky-note nav-logo"></i>
            <span class="nav-title">NoteWeb</span>
        </a>
        <button class="mode-toggle-btn" id="mode-toggle" aria-label="Toggle light/dark mode">
            <i class="fas fa-moon"></i>
        </button>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
            <h2>Edit Note</h2>
            <a href="/index.php" class="btn-action">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <?php if (!$password_verified): ?>
            <form action="/edit_note.php?id=<?php echo $note_id; ?>" method="POST">
                <div class="form-group">
                    <label for="note_password">Enter note password</label>
                    <input type="password" class="form-control" id="note_password" name="note_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Verify</button>
            </form>
        <?php else: ?>
            <div>
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($note['title']); ?>" <?php echo $can_edit ? '' : 'disabled'; ?> required>
                </div>
                <div class="form-group">
                    <label for="content">Content</label>
                    <div id="editor" style="min-height: 150px;"><?php echo $note['content']; ?></div>
                    <input type="hidden" id="content" name="content">
                </div>
                <?php if ($is_owner): ?>
                    <div class="form-group">
                        <label>Assign labels:</label>
                        <div id="label-checkboxes">
                            <?php if (empty($labels)): ?>
                                <p>No labels found. Please create labels in the "Labels" page.</p>
                            <?php else: ?>
                                <?php foreach ($labels as $label): ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input label-checkbox" type="checkbox" 
                                               value="<?php echo $label['id']; ?>" 
                                               data-label-name="<?php echo htmlspecialchars($label['name']); ?>"
                                               <?php echo in_array($label['id'], $assigned_labels) ? 'checked' : ''; ?>>
                                        <label class="form-check-label"><?php echo htmlspecialchars($label['name']); ?></label>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($can_edit): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> To add your own labels to this note, use the "Make a copy" button on the home page.
                    </div>
                <?php endif; ?>
                <?php if ($is_owner): ?>
                    <div class="form-group">
                        <label>Password Protection:</label>
                        <form action="/edit_note.php?id=<?php echo $note_id; ?>" method="POST" id="password-form">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="is_password_protected" name="is_password_protected" 
                                       <?php echo $note['is_password_protected'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_password_protected">Enable password protection</label>
                            </div>

                            <?php if ($note['is_password_protected']): ?>
                            <!-- Fields for changing existing password -->
                            <div class="password-fields" id="change_password_fields">
                                <div class="form-group">
                                    <label for="current_password">Current Password:</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password">
                                </div>
                                <div class="form-group">
                                    <label for="new_note_password">New Password (min. 6 characters):</label>
                                    <input type="password" class="form-control" id="new_note_password" name="new_note_password">
                                </div>
                                <div class="form-group">
                                    <label for="confirm_new_password">Confirm New Password:</label>
                                    <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password">
                                </div>
                            </div>
                            <?php else: ?>
                            <!-- Fields for setting new password -->
                            <div class="password-fields" id="new_password_fields" style="display: none;">
                                <div class="form-group">
                                    <label for="new_note_password">New Password (min. 6 characters):</label>
                                    <input type="password" class="form-control" id="new_note_password" name="new_note_password">
                                </div>
                                <div class="form-group">
                                    <label for="confirm_new_password">Confirm New Password:</label>
                                    <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password">
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Fields for disabling password protection -->
                            <div class="password-fields" id="disable_password_fields" style="display: none;">
                                <div class="form-group">
                                    <label for="disable_current_password">Enter Current Password to Disable Protection:</label>
                                    <input type="password" class="form-control" id="disable_current_password" name="disable_current_password">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary" name="manage_password">Update Password Protection</button>
                        </form>
                    </div>
                    <div class="form-group">
                        <label>Share note:</label>
                        <form id="share-form">
                            <div class="form-group">
                                <label for="share-emails">Recipient emails (separate multiple emails with commas):</label>
                                <textarea class="form-control" id="share-emails" name="emails" placeholder="email1@example.com,email2@example.com"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="permission">Access permission:</label>
                                <select class="form-control" id="permission" name="permission">
                                    <option value="read">Read only</option>
                                    <option value="edit">Edit</option>
                                </select>
                            </div>
                            <button type="button" class="btn btn-success" id="share-btn">Share</button>
                        </form>
                    </div>
                    <?php if (!empty($shared_users)): ?>
                        <div class="form-group">
                            <label>Shared users:</label>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Email</th>
                                        <th>Permission</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($shared_users as $user): ?>
                                        <tr data-note-id="<?php echo $note_id; ?>">
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <select class="form-control permission-select" data-user-id="<?php echo $user['id']; ?>">
                                                    <option value="read" <?php echo $user['permission'] === 'read' ? 'selected' : ''; ?>>Read only</option>
                                                    <option value="edit" <?php echo $user['permission'] === 'edit' ? 'selected' : ''; ?>>Edit</option>
                                                </select>
                                            </td>
                                            <td>
                                                <button class="btn btn-danger btn-sm revoke-btn" data-user-id="<?php echo $user['id']; ?>">Revoke</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <div id="autosave-status" class="text-muted small mt-2"></div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>
    <script>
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

        // Handle password protection fields visibility
        const passwordProtectedCheckbox = document.getElementById('is_password_protected');
        const changePasswordFields = document.getElementById('change_password_fields');
        const newPasswordFields = document.getElementById('new_password_fields');
        const disablePasswordFields = document.getElementById('disable_password_fields');
        const passwordForm = document.getElementById('password-form');

        if (passwordProtectedCheckbox) {
            let previousState = passwordProtectedCheckbox.checked;

            // Set initial visibility
            const isProtected = passwordProtectedCheckbox.checked;
            if (changePasswordFields) {
                changePasswordFields.style.display = isProtected ? 'block' : 'none';
            }
            if (newPasswordFields) {
                newPasswordFields.style.display = isProtected && !<?php echo $note['is_password_protected'] ? 'true' : 'false'; ?> ? 'block' : 'none';
            }
            if (disablePasswordFields) {
                disablePasswordFields.style.display = !isProtected && <?php echo $note['is_password_protected'] ? 'true' : 'false'; ?> ? 'block' : 'none';
            }

            passwordProtectedCheckbox.addEventListener('change', function() {
                const isEnabling = !previousState && this.checked;
                const isDisabling = previousState && !this.checked;
                
                if (changePasswordFields) {
                    changePasswordFields.style.display = this.checked ? 'block' : 'none';
                }
                if (newPasswordFields) {
                    newPasswordFields.style.display = isEnabling ? 'block' : 'none';
                }
                if (disablePasswordFields) {
                    disablePasswordFields.style.display = isDisabling ? 'block' : 'none';
                }

                // Clear password fields
                if (changePasswordFields) {
                    changePasswordFields.querySelectorAll('input').forEach(input => input.value = '');
                }
                if (newPasswordFields) {
                    newPasswordFields.querySelectorAll('input').forEach(input => input.value = '');
                }
                if (disablePasswordFields) {
                    disablePasswordFields.querySelectorAll('input').forEach(input => input.value = '');
                }

                previousState = this.checked;
            });
        }

        <?php if ($password_verified): ?>
        // Initialize Quill editor
        const quill = new Quill('#editor', {
            theme: 'snow',
            modules: {
                toolbar: <?php echo $can_edit ? "[['bold', 'italic', 'underline'], ['image', 'link'], [{'list': 'ordered'}, {'list': 'bullet'}]]" : "false"; ?>
            }
        });

        // Handle image upload through Quill toolbar
        <?php if ($can_edit): ?>
        quill.getModule('toolbar').addHandler('image', function() {
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/jpeg,image/png,image/gif');
            input.onchange = async function() {
                if (input.files[0]) {
                    if (input.files[0].size > 2 * 1024 * 1024) {
                        alert('Image exceeds 2MB!');
                        return;
                    }
                    const formData = new FormData();
                    formData.append('image', input.files[0]);
                    try {
                        const response = await fetch('/upload_image.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();
                        if (result.success) {
                            const range = quill.getSelection();
                            quill.insertEmbed(range ? range.index : quill.getLength(), 'image', '/' + result.path);
                        } else {
                            alert('Error uploading image: ' + result.error);
                        }
                    } catch (error) {
                        alert('Error uploading image: ' + error.message);
                    }
                }
            };
            input.click();
        });
        <?php endif; ?>

        // Autosave logic
        const noteId = <?php echo $note_id; ?>;
        let autosaveTimeout = null;
        const autosaveStatus = document.getElementById('autosave-status');

        async function autosave() {
            <?php if (!$can_edit): ?>
            return;
            <?php endif; ?>
            const title = document.getElementById('title').value.trim();
            const content = quill.root.innerHTML;

            if (!title) {
                autosaveStatus.textContent = 'Title cannot be empty';
                return;
            }

            autosaveStatus.textContent = 'Saving...';

            try {
                const formData = new FormData();
                formData.append('title', title);
                formData.append('content', content);
                formData.append('note_id', noteId);

                const selectedLabels = [];
                document.querySelectorAll('.label-checkbox:checked').forEach(checkbox => {
                    selectedLabels.push(checkbox.value);
                });
                selectedLabels.forEach(labelId => formData.append('labels[]', labelId));

                const response = await fetch('/save_note.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    autosaveStatus.textContent = 'Saved at ' + new Date().toLocaleTimeString();
                } else {
                    autosaveStatus.textContent = 'Error: ' + result.error;
                }
            } catch (error) {
                autosaveStatus.textContent = 'Error: ' + error.message;
            }
        }

        <?php if ($can_edit): ?>
        document.getElementById('title').addEventListener('input', () => {
            clearTimeout(autosaveTimeout);
            autosaveTimeout = setTimeout(autosave, 1000);
        });

        quill.on('text-change', () => {
            clearTimeout(autosaveTimeout);
            autosaveTimeout = setTimeout(autosave, 1000);
        });

        // Handle label assignment/removal
        document.querySelectorAll('.label-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', async () => {
                const labelId = checkbox.value;
                const action = checkbox.checked ? 'assign' : 'remove';

                try {
                    const formData = new FormData();
                    formData.append('note_id', noteId);
                    formData.append('label_id', labelId);
                    formData.append('action', action);

                    const response = await fetch('/assign_label.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (!result.success) {
                        alert('Error: ' + result.error);
                        checkbox.checked = !checkbox.checked;
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                    checkbox.checked = !checkbox.checked;
                }
            });
        });
        <?php endif; ?>

        // Handle sharing note
        <?php if ($is_owner): ?>
        document.getElementById('share-btn').addEventListener('click', async () => {
            const emails = document.getElementById('share-emails').value.split(',').map(e => e.trim());
            const permission = document.getElementById('permission').value;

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
                    location.reload();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        });

        // Handle revoking access
        document.querySelectorAll('.revoke-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('Are you sure you want to revoke access to this user?')) return;

                const userId = btn.dataset.userId;

                try {
                    const formData = new FormData();
                    formData.append('action', 'revoke');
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
                const permission = select.value;

                try {
                    const formData = new FormData();
                    formData.append('action', 'update_permission');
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
        <?php endif; ?>
        <?php endif; ?>
    </script>
</body>
</html>