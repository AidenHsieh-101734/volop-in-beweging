<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

require_once __DIR__ . '/db.php';

$coach_clients = [];
$selected_client = null;
$selected_client_id = 0;

if (is_coach($user)) {
    $res = $mysqli->query("SELECT id, name FROM users WHERE role <> 'coach' ORDER BY name");
    $coach_clients = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt = $mysqli->prepare("\n        SELECT u.id, u.name, u.last_activity,\n               COALESCE(t.kcal, 0) AS kcal_today,\n               COALESCE(t.protein, 0) AS protein_today,\n               COALESCE(t.carbs, 0) AS carbs_today,\n               COALESCE(t.fat, 0) AS fat_today,\n               g.target_calories AS goal_kcal,\n               g.target_protein AS goal_protein,\n               g.target_carbs AS goal_carbs,\n               g.target_fat AS goal_fat\n        FROM users u\n        LEFT JOIN (\n            SELECT user_id, SUM(kcal) AS kcal, SUM(protein) AS protein, SUM(carbs) AS carbs, SUM(fat) AS fat\n            FROM food_entries\n            WHERE log_date = CURDATE()\n            GROUP BY user_id\n        ) t ON t.user_id = u.id\n        LEFT JOIN user_goals g ON g.user_id = u.id\n        WHERE u.role = 'user'\n        ORDER BY u.last_activity DESC, u.name ASC\n    ");
    $stmt->execute();
    $coach_overview = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
    foreach ($coach_overview as &$c) {
        $c['pct_kcal'] = ($c['goal_kcal'] > 0) ? round(($c['kcal_today'] / $c['goal_kcal']) * 100) : 0;
        $c['pct_protein'] = ($c['goal_protein'] > 0) ? round(($c['protein_today'] / $c['goal_protein']) * 100) : 0;
    }

	if (isset($_GET['user_id'])) {
		$selected_client_id = max(0, (int)$_GET['user_id']);
	} else {
		$r = $mysqli->query("
			SELECT CASE WHEN sender_id = {$user['id']} THEN receiver_id ELSE sender_id END AS uid,
			       MAX(created_at) AS last_at
			FROM chat_messages
			WHERE sender_id = {$user['id']} OR receiver_id = {$user['id']}
			GROUP BY uid
			ORDER BY last_at DESC
			LIMIT 1
		");
		$row = $r ? $r->fetch_assoc() : null;
		if ($row) $selected_client_id = (int)$row['uid'];
	}
	if (!$selected_client_id && !empty($coach_clients)) {
		$selected_client_id = (int)$coach_clients[0]['id'];
	}
	if ($selected_client_id) {
		$stmt = $mysqli->prepare('SELECT id, name FROM users WHERE id = ? AND role <> "coach"');
		$stmt->bind_param('i', $selected_client_id);
		$stmt->execute();
		$selected_client = $stmt->get_result()->fetch_assoc() ?: null;
		if (!$selected_client) $selected_client_id = 0;
	}
}

include __DIR__ . '/food_tracker_view.php';
