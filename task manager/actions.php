<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

if ($action === 'register' || $action === 'login') {
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
        exit;
    }

    if ($action === 'register') {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
            $stmt->execute([$email, $hashedPassword]);
            echo json_encode(['success' => true, 'message' => 'Account created successfully! Please click Log In.']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'That email address is already registered.']);
        }
        exit;
    } 
    
    if ($action === 'login') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            echo json_encode(['success' => true, 'user' => ['email' => $user['email']]]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        }
        exit;
    }
}

if (in_array($action, ['get_tasks', 'add_task', 'toggle_task', 'delete_task'])) {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in again.']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];

    if ($action === 'get_tasks') {
        $stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY created_at ASC");
        $stmt->execute([$user_id]);
        echo json_encode(['success' => true, 'tasks' => $stmt->fetchAll()]);
    }

    if ($action === 'add_task') {
        $title = trim($data['title'] ?? '');
        if (!empty($title)) {
            $stmt = $pdo->prepare("INSERT INTO tasks (user_id, title) VALUES (?, ?)");
            $stmt->execute([$user_id, $title]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Task cannot be empty.']);
        }
    }

    if ($action === 'toggle_task') {
        $stmt = $pdo->prepare("UPDATE tasks SET is_completed = NOT is_completed WHERE id = ? AND user_id = ?");
        $stmt->execute([$data['id'], $user_id]);
        echo json_encode(['success' => true]);
    }

    if ($action === 'delete_task') {
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->execute([$data['id'], $user_id]);
        echo json_encode(['success' => true]);
    }
    exit;
}

if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'check_session') {
    if (isset($_SESSION['user_id'])) {
        echo json_encode(['logged_in' => true, 'email' => $_SESSION['user_email']]);
    } else {
        echo json_encode(['logged_in' => false]);
    }
    exit;
}
?>