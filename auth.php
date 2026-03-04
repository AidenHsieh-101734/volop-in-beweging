<?php
require_once __DIR__ . '/db.php';

function current_user() {
    global $mysqli;
    if (!isset($_SESSION['user_id'])) return null;
    $uid = (int)$_SESSION['user_id'];
    $stmt = $mysqli->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    return $res->fetch_assoc() ?: null;
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function is_coach($user) {
    return isset($user['role']) && $user['role'] === 'coach';
}