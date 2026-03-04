<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

$today_totals = ['kcal' => 0, 'protein' => 0.0, 'carbs' => 0.0, 'fat' => 0.0];
$stmt = $mysqli->prepare('SELECT COALESCE(SUM(kcal),0) AS kcal, COALESCE(SUM(protein),0) AS protein, COALESCE(SUM(carbs),0) AS carbs, COALESCE(SUM(fat),0) AS fat FROM food_entries WHERE user_id = ? AND log_date = CURDATE()');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$today_totals['kcal'] = (int)($row['kcal'] ?? 0);
$today_totals['protein'] = (float)($row['protein'] ?? 0.0);
$today_totals['carbs'] = (float)($row['carbs'] ?? 0.0);
$today_totals['fat'] = (float)($row['fat'] ?? 0.0);

$goals = null;
$gstmt = $mysqli->prepare('SELECT target_calories, target_protein, target_carbs, target_fat FROM user_goals WHERE user_id = ?');
$gstmt->bind_param('i', $user['id']);
$gstmt->execute();
$g = $gstmt->get_result()->fetch_assoc();
if ($g) {
    $goals = [
        'kcal' => (int)$g['target_calories'],
        'protein' => (int)$g['target_protein'],
        'carbs' => (int)$g['target_carbs'],
        'fat' => (int)$g['target_fat']
    ];
}

$pct = null;
if ($goals) {
    $pct = [
        'kcal' => $goals['kcal'] > 0 ? round(($today_totals['kcal'] / $goals['kcal']) * 100) : 0,
        'protein' => $goals['protein'] > 0 ? round(($today_totals['protein'] / $goals['protein']) * 100) : 0,
        'carbs' => $goals['carbs'] > 0 ? round(($today_totals['carbs'] / $goals['carbs']) * 100) : 0,
        'fat' => $goals['fat'] > 0 ? round(($today_totals['fat'] / $goals['fat']) * 100) : 0
    ];
}

$today_met = false;
if ($goals) {
    $metKcal = $goals['kcal'] > 0 && $today_totals['kcal'] >= $goals['kcal'] * 0.95 && $today_totals['kcal'] <= $goals['kcal'] * 1.05;
    $metProtein = $goals['protein'] > 0 && $today_totals['protein'] >= $goals['protein'];
    $today_met = $metKcal && $metProtein;
}

$last_entry = null;
$lstmt = $mysqli->prepare('SELECT food_name, grams, kcal, protein, carbs, fat, log_date, created_at FROM food_entries WHERE user_id = ? AND log_date = CURDATE() ORDER BY created_at DESC LIMIT 1');
$lstmt->bind_param('i', $user['id']);
$lstmt->execute();
$last_entry = $lstmt->get_result()->fetch_assoc();
if (!$last_entry) {
    $lstmt2 = $mysqli->prepare('SELECT food_name, grams, kcal, protein, carbs, fat, log_date, created_at FROM food_entries WHERE user_id = ? ORDER BY log_date DESC, created_at DESC LIMIT 1');
    $lstmt2->bind_param('i', $user['id']);
    $lstmt2->execute();
    $last_entry = $lstmt2->get_result()->fetch_assoc();
}

$plan = null;
$stmt = $mysqli->prepare('
    SELECT ep.id, ep.title, ep.content, ep.created_at,
    (SELECT COUNT(*) FROM exercise_items WHERE plan_id = ep.id) AS total_exercises,
    (SELECT COUNT(DISTINCT ec.item_id) FROM exercise_completions ec 
     JOIN exercise_items ei ON ei.id = ec.item_id 
     WHERE ei.plan_id = ep.id AND ec.user_id = ?) AS completed_exercises
    FROM exercise_plans ep
    WHERE ep.user_id = ? AND ep.status = "active"
    ORDER BY ep.created_at DESC LIMIT 1
');
$stmt->bind_param('ii', $user['id'], $user['id']);
$stmt->execute();
$plan = $stmt->get_result()->fetch_assoc();

if ($plan) {
    $plan['completion_percentage'] = $plan['total_exercises'] > 0 
        ? round(($plan['completed_exercises'] / $plan['total_exercises']) * 100) 
        : 0;
}

$stmt = $mysqli->prepare('SELECT c.message, c.created_at, u.name AS from_name FROM chat_messages c JOIN users u ON u.id = c.sender_id WHERE c.sender_id = ? OR c.receiver_id = ? ORDER BY c.created_at DESC LIMIT 5');
$stmt->bind_param('ii', $user['id'], $user['id']);
$stmt->execute();
$recent_chat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/index_view.php';
