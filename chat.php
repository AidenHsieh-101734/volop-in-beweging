<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

$stmt = $mysqli->prepare('UPDATE users SET last_activity = NOW() WHERE id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();

function first_coach_id($mysqli): int
{
    $row = $mysqli->query("SELECT id FROM users WHERE role='coach' ORDER BY id LIMIT 1")->fetch_assoc();
    return $row ? (int)$row['id'] : 0;
}

$partner_id = 0;
if (is_coach($user)) {
    $partner_id = (int)($_GET['user_id'] ?? 0);
    if (!$partner_id) {
        $r = $mysqli->query("SELECT DISTINCT CASE WHEN sender_id = {$user['id']} THEN receiver_id ELSE sender_id END AS uid FROM chat_messages WHERE sender_id = {$user['id']} OR receiver_id = {$user['id']} ORDER BY MAX(created_at) DESC LIMIT 1");
        $row = $r ? $r->fetch_assoc() : null;
        $partner_id = $row ? (int)$row['uid'] : 0;
    }
} else {
    $partner_id = (int)($_GET['coach_id'] ?? 0);
    if (!$partner_id) {
        $r = $mysqli->query("SELECT DISTINCT CASE WHEN sender_id = {$user['id']} THEN receiver_id ELSE sender_id END AS uid FROM chat_messages WHERE sender_id = {$user['id']} OR receiver_id = {$user['id']} ORDER BY MAX(created_at) DESC LIMIT 1");
        $row = $r ? $r->fetch_assoc() : null;
        $partner_id = $row ? (int)$row['uid'] : first_coach_id($mysqli);
    }
}

if (isset($_GET['fetch']) && $partner_id) {
    $stmt = $mysqli->prepare('SELECT c.*, su.name AS sender_name FROM chat_messages c JOIN users su ON su.id = c.sender_id WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at ASC');
    $stmt->bind_param('iiii', $user['id'], $partner_id, $partner_id, $user['id']);
    $stmt->execute();
    $msgs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    header('Content-Type: application/json');
    echo json_encode(['messages' => $msgs, 'user_id' => $user['id']]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = trim($_POST['message'] ?? '');
    $to = (int)($_POST['to_id'] ?? 0);
    if ($msg !== '' && $to) {
        $stmt = $mysqli->prepare('INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?,?,?)');
        $stmt->bind_param('iis', $user['id'], $to, $msg);
        $stmt->execute();
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    $redirect_param = '';
    if (is_coach($user) && $to) {
        $redirect_param = '?user_id=' . $to;
    } elseif (!is_coach($user) && $to) {
        $redirect_param = '?coach_id=' . $to;
    }
    header('Location: chat.php' . $redirect_param);
    exit;
}

$messages = [];
$partner = null;
$users = [];

if ($partner_id) {
    $stmt = $mysqli->prepare('SELECT id, name FROM users WHERE id = ?');
    $stmt->bind_param('i', $partner_id);
    $stmt->execute();
    $partner = $stmt->get_result()->fetch_assoc();

    $stmt = $mysqli->prepare('SELECT c.*, su.name AS sender_name FROM chat_messages c JOIN users su ON su.id = c.sender_id WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at ASC');
    $stmt->bind_param('iiii', $user['id'], $partner_id, $partner_id, $user['id']);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

if (is_coach($user)) {
    $users = $mysqli->query("\n        SELECT id, name, role,\n        CASE WHEN TIMESTAMPDIFF(MINUTE, last_activity, NOW()) <= 1 THEN 1 ELSE 0 END AS is_online\n        FROM users \n        WHERE role='user' \n        ORDER BY name\n    ")->fetch_all(MYSQLI_ASSOC);
} else {
    $users = $mysqli->query("\n        SELECT id, name, role,\n        CASE WHEN TIMESTAMPDIFF(MINUTE, last_activity, NOW()) <= 1 THEN 1 ELSE 0 END AS is_online\n        FROM users \n        WHERE role='coach' \n        ORDER BY name\n    ")->fetch_all(MYSQLI_ASSOC);
}

$partner_online = false;
if ($partner) {
    $stmt = $mysqli->prepare('SELECT CASE WHEN TIMESTAMPDIFF(MINUTE, last_activity, NOW()) <= 5 THEN 1 ELSE 0 END AS is_online FROM users WHERE id = ?');
    $stmt->bind_param('i', $partner_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $partner_online = $result ? (bool)$result['is_online'] : false;
}

include __DIR__ . '/chat_view.php';
