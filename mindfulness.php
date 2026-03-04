<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$exercise = null;
if ($id) {
    $stmt = $mysqli->prepare('SELECT * FROM mindfulness_exercises WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $exercise = $stmt->get_result()->fetch_assoc();
}
$items = $mysqli->query('SELECT id, title, type, duration_minutes FROM mindfulness_exercises ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
include __DIR__ . '/mindfulness_view.php';
