<?php
require_once __DIR__ . '/db.php';
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $stmt = $mysqli->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    if ($u && password_verify($pass, $u['password_hash'])) {
        $_SESSION['user_id'] = (int)$u['id'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Onjuiste inloggegevens';
    }
}
include __DIR__ . '/login_view.php';
