<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

$q = trim($_GET['q'] ?? '');
$max_cal = (int) ($_GET['max_cal'] ?? 0);
$category = trim($_GET['category'] ?? '');
$max_time = (int) ($_GET['max_time'] ?? 0);
$difficulty = trim($_GET['difficulty'] ?? '');

$sql = 'SELECT r.id, r.title, r.category, r.calories, r.prep_time, r.difficulty, r.servings, r.description, r.ingredients, r.instructions, r.likes, 
        (SELECT COUNT(*) FROM recipe_likes rl WHERE rl.recipe_id = r.id AND rl.user_id = ?) as is_liked 
        FROM recipes r WHERE 1';
$params = [$user['id']];
$types = 'i';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'like') {
    header('Content-Type: application/json');
    $recipe_id = (int) ($_POST['id'] ?? 0);
    $user_id = $user['id'];

    if ($recipe_id) {
        $check = $mysqli->prepare("SELECT 1 FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
        $check->bind_param('ii', $user_id, $recipe_id);
        $check->execute();
        $exists = $check->get_result()->fetch_row();

        if ($exists) {
            $mysqli->query("DELETE FROM recipe_likes WHERE user_id = $user_id AND recipe_id = $recipe_id");
            $mysqli->query("UPDATE recipes SET likes = GREATEST(0, likes - 1) WHERE id = $recipe_id");
            $liked = false;
        } else {
            $mysqli->query("INSERT INTO recipe_likes (user_id, recipe_id) VALUES ($user_id, $recipe_id)");
            $mysqli->query("UPDATE recipes SET likes = likes + 1 WHERE id = $recipe_id");
            $liked = true;
        }

        $stmt = $mysqli->prepare("SELECT likes FROM recipes WHERE id = ?");
        $stmt->bind_param('i', $recipe_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        echo json_encode(['success' => true, 'likes' => $result['likes'], 'liked' => $liked]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}

if ($q !== '') {
    $sql .= ' AND title LIKE ?';
    $params[] = "%$q%";
    $types .= 's';
}
if ($max_cal > 0) {
    $sql .= ' AND (calories IS NULL OR calories <= ?)';
    $params[] = $max_cal;
    $types .= 'i';
}
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
    $types .= 's';
}
if ($max_time > 0) {
    $sql .= ' AND prep_time <= ?';
    $params[] = $max_time;
    $types .= 'i';
}
if ($difficulty !== '') {
    $sql .= ' AND difficulty = ?';
    $params[] = $difficulty;
    $types .= 's';
}

$sort = $_GET['sort'] ?? 'newest';
if ($sort === 'most_liked') {
    $sql .= ' ORDER BY likes DESC, created_at DESC';
} else {
    $sql .= ' ORDER BY created_at DESC';
}

$stmt = $mysqli->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$recipes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categories = $mysqli->query('SELECT DISTINCT category FROM recipes ORDER BY category')->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/recipes_view.php';
