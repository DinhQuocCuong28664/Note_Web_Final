<?php
session_start();
require_once 'admin/db-pdo.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /login.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// Get user's labels
$stmt = $conn->prepare("SELECT id, name FROM labels WHERE user_id = ? ORDER BY name ASC");
$stmt->execute([$user_id]);
$labels = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Labels - NoteWeb</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/styles.css">
    <style>
        .guest-body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-top: 60px;
        }
        .main-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .welcome-container {
            background: white;
            border-radius: 15px;
            padding: 2.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        .labels-container {
            margin-top: 2rem;
        }
        .label-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .label-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            margin-bottom: 0.5rem;
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .label-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .label-name {
            font-size: 1rem;
            color: var(--text-color);
        }
        .label-actions {
            display: flex;
            gap: 0.5rem;
        }
        .btn-edit, .btn-delete {
            padding: 0.5rem;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        .btn-edit {
            background-color: #6384c6;
            color: white;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
        }
        .btn-edit:hover, .btn-delete:hover {
            transform: translateY(-2px);
        }
        .btn-add {
            background-color: #2ed1b5;
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-add:hover {
            background-color: #159b7f;
            transform: translateY(-2px);
        }
        .btn-back {
            background-color: #6384c6;
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-back:hover {
            background-color: #1a4789;
            color: white;
            transform: translateY(-2px);
        }
        .guest-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }
        .mode-toggle-btn {
            background: none;
            border: none;
            color: #2c3e50;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0.5rem;
            transition: all 0.3s ease;
            margin-left: auto;
        }
        .dark-mode .mode-toggle-btn {
            color: #ffffff;
        }
        .mode-toggle-btn:hover {
            transform: scale(1.1);
        }
    </style>
</head>
<body class="guest-body">
    <nav class="guest-navbar">
        <a href="/index.php" class="navbar-brand">
            <i class="fas fa-sticky-note nav-logo"></i>
            <span class="nav-title">NoteWeb</span>
        </a>
        <button class="mode-toggle-btn" id="mode-toggle" aria-label="Toggle light/dark mode">
            <i class="fas fa-moon"></i>
        </button>
    </nav>

    <div class="main-container">
        <div class="welcome-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="welcome-title">Manage Labels</h1>
                <a href="/index.php" class="btn-back">
                    <i class="fas fa-arrow-left me-2"></i>Back
                </a>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <div class="labels-container">
                <div class="input-group mb-4">
                    <input type="text" class="form-control custom-input" id="new-label-input" 
                        placeholder="Enter new label name...">
                    <button class="btn-add" id="add-label-btn">
                        <i class="fas fa-plus me-2"></i>Add Label
                    </button>
                </div>

                <ul class="label-list" id="label-list">
                    <?php foreach ($labels as $label): ?>
                        <li class="label-item" data-label-id="<?php echo $label['id']; ?>">
                            <span class="label-name"><?php echo htmlspecialchars($label['name']); ?></span>
                            <div class="label-actions">
                                <button class="btn-edit rename-label-btn" title="Rename">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-delete delete-label-btn" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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

        document.getElementById('add-label-btn').addEventListener('click', async () => {
            const nameInput = document.getElementById('new-label-input');
            const name = nameInput.value.trim();
            if (!name) {
                alert('Label name cannot be empty!');
                return;
            }

            try {
                const formData = new FormData();
                formData.append('action', 'add');
                formData.append('name', name);

                const response = await fetch('/manage_labels.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    const labelList = document.getElementById('label-list');
                    const newLabel = document.createElement('li');
                    newLabel.className = 'label-item';
                    newLabel.dataset.labelId = result.label_id;
                    newLabel.innerHTML = `
                        <span class="label-name">${name}</span>
                        <div class="label-actions">
                            <button class="btn-edit rename-label-btn" title="Rename">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-delete delete-label-btn" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                    labelList.appendChild(newLabel);
                    nameInput.value = '';
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        });

        document.getElementById('label-list').addEventListener('click', async (e) => {
            const target = e.target.closest('button');
            if (!target) return;
            
            const labelItem = target.closest('.label-item');
            const labelId = labelItem.dataset.labelId;

            if (target.classList.contains('rename-label-btn')) {
                const newName = prompt('Enter new name for the label:', labelItem.querySelector('.label-name').textContent);
                if (newName && newName.trim()) {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'rename');
                        formData.append('label_id', labelId);
                        formData.append('new_name', newName.trim());

                        const response = await fetch('/manage_labels.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();

                        if (result.success) {
                            labelItem.querySelector('.label-name').textContent = newName.trim();
                        } else {
                            alert('Error: ' + result.error);
                        }
                    } catch (error) {
                        alert('Error: ' + error.message);
                    }
                }
            } else if (target.classList.contains('delete-label-btn')) {
                if (confirm('Are you sure you want to delete this label?')) {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'delete');
                        formData.append('label_id', labelId);

                        const response = await fetch('/manage_labels.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();

                        if (result.success) {
                            labelItem.remove();
                        } else {
                            alert('Error: ' + result.error);
                        }
                    } catch (error) {
                        alert('Error: ' + error.message);
                    }
                }
            }
        });
    </script>
</body>
</html>