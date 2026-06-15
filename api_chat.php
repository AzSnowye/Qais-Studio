<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!$pdo) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? '';

// Generate a guest ID if the user is not logged in but has a guest session
if (!$user_id && isset($_SESSION['guest_id'])) {
    $user_id = $_SESSION['guest_id'];
    $role = 'customer';
}

if (!$user_id && !in_array($action, ['init_guest', 'get_admin_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

switch ($action) {
    case 'init_guest':
        $username = trim($_POST['username'] ?? '');
        if (empty($username)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama tidak boleh kosong']);
            exit;
        }

        // Check if user already exists
        $stmt = $pdo->prepare("SELECT id, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['role'] === 'admin') {
                echo json_encode(['status' => 'error', 'message' => 'Username ini dilindungi (Admin). Silakan gunakan nama lain.']);
                exit;
            }
            $_SESSION['guest_id'] = $existing['id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'customer';
            echo json_encode(['status' => 'success', 'user_id' => $existing['id'], 'username' => $username]);
        } else {
            // Auto register guest with dummy password
            $dummy_password = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'customer')");
            $stmt->execute([$username, $dummy_password]);
            $new_id = $pdo->lastInsertId();
            
            $_SESSION['guest_id'] = $new_id;
            $_SESSION['username'] = $username;
            $_SESSION['role'] = 'customer';
            echo json_encode(['status' => 'success', 'user_id' => $new_id, 'username' => $username]);
        }
        break;

    case 'send':
        $message = trim($_POST['message'] ?? '');
        $receiver_id = intval($_POST['receiver_id'] ?? 0);

        if (empty($message) || !$receiver_id) {
            echo json_encode(['status' => 'error', 'message' => 'Pesan atau penerima tidak valid']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $receiver_id, $message]);
        
        echo json_encode(['status' => 'success', 'message_id' => $pdo->lastInsertId()]);
        break;

    case 'fetch':
        $chat_partner_id = intval($_GET['partner_id'] ?? 0);
        if (!$chat_partner_id) {
            echo json_encode(['status' => 'error', 'message' => 'Partner ID tidak valid']);
            exit;
        }

        // Fetch messages between current user and partner
        $stmt = $pdo->prepare("
            SELECT m.*, u.username as sender_name 
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) 
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$user_id, $chat_partner_id, $chat_partner_id, $user_id]);
        $messages = $stmt->fetchAll();

        // Mark messages from partner as read
        $update = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $update->execute([$chat_partner_id, $user_id]);

        echo json_encode(['status' => 'success', 'messages' => $messages]);
        break;

    case 'get_admin_id':
        // Find admin ID
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
        $stmt->execute();
        $admin = $stmt->fetch();
        if ($admin) {
            echo json_encode(['status' => 'success', 'admin_id' => $admin['id']]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Admin tidak ditemukan']);
        }
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Action tidak dikenali']);
        break;
}
?>
