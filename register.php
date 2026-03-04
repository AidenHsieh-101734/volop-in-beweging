<?php
require_once __DIR__ . '/db.php';
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }

define('COACH_PRIVATE_KEY', 'COACH2024SECRET');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $pass_confirm = $_POST['password-confirm'] ?? '';
    $role = trim($_POST['role'] ?? 'user');
    $private_key = trim($_POST['private_key'] ?? '');

    if (!$name || !$email || !$pass) {
        $error = 'Alle velden zijn verplicht';
    }
    elseif ($pass !== $pass_confirm)
    {
        $error = 'De wachtwoorden komen niet overeen';
    }
    elseif (!in_array($role, ['user', 'coach'])) {
        $error = 'Ongeldige rol geselecteerd';
    }
    elseif ($role === 'coach' && $private_key !== COACH_PRIVATE_KEY) {
        $error = 'Ongeldige coach sleutel';
    }
    else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)');
        $stmt->bind_param('ssss', $name, $email, $hash, $role);
        if ($stmt->execute()) {
            $_SESSION['user_id'] = $stmt->insert_id;
            header('Location: index.php');
            exit;
        } else {
            $error = 'E-mail bestaat al';
        }
    }
}
include __DIR__ . '/register_view.php';
