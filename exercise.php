<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

if (isset($_GET['complete']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    if ($item_id) {
        $check = $mysqli->prepare('SELECT ei.id FROM exercise_items ei JOIN exercise_plans ep ON ep.id = ei.plan_id WHERE ei.id = ? AND ep.user_id = ?');
        $check->bind_param('ii', $item_id, $user['id']);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $stmt = $mysqli->prepare('INSERT IGNORE INTO exercise_completions (user_id, item_id) VALUES (?,?)');
            $stmt->bind_param('ii', $user['id'], $item_id);
            $stmt->execute();
        }
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

if (isset($_GET['uncomplete']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    if ($item_id) {
        $stmt = $mysqli->prepare('DELETE FROM exercise_completions WHERE user_id = ? AND item_id = ?');
        $stmt->bind_param('ii', $user['id'], $item_id);
        $stmt->execute();
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

if (isset($_GET['delete']) && is_coach($user) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_id = (int)($_POST['plan_id'] ?? 0);
    if ($plan_id) {
        $stmt = $mysqli->prepare('DELETE FROM exercise_plans WHERE id = ?');
        $stmt->bind_param('i', $plan_id);
        $stmt->execute();
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

if (isset($_GET['archive']) && is_coach($user) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_id = (int)($_POST['plan_id'] ?? 0);
    if ($plan_id) {
        $stmt = $mysqli->prepare('UPDATE exercise_plans SET status = "archived" WHERE id = ?');
        $stmt->bind_param('i', $plan_id);
        $stmt->execute();
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

if (is_coach($user) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_plan_id'])) {
    $plan_id = (int)($_POST['edit_plan_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $week = (int)($_POST['week_number'] ?? 1);
    $exercises = $_POST['exercises'] ?? [];
    if ($plan_id && $title) {
        $mysqli->begin_transaction();
        $stmt = $mysqli->prepare('UPDATE exercise_plans SET title = ?, week_number = ? WHERE id = ?');
        $stmt->bind_param('sii', $title, $week, $plan_id);
        $stmt->execute();

        $stmt = $mysqli->prepare('DELETE ec FROM exercise_completions ec JOIN exercise_items ei ON ei.id = ec.item_id WHERE ei.plan_id = ?');
        $stmt->bind_param('i', $plan_id);
        $stmt->execute();

        $stmt = $mysqli->prepare('DELETE FROM exercise_items WHERE plan_id = ?');
        $stmt->bind_param('i', $plan_id);
        $stmt->execute();

        $stmt = $mysqli->prepare('INSERT INTO exercise_items (plan_id, description, day_number, sort_order) VALUES (?,?,?,?)');
        foreach ($exercises as $idx => $ex) {
            $desc = trim($ex['description'] ?? '');
            $day = (int)($ex['day'] ?? 1);
            if ($desc) {
                $stmt->bind_param('isii', $plan_id, $desc, $day, $idx);
                $stmt->execute();
            }
        }
        $mysqli->commit();
        header('Location: exercise.php?ok=1');
        exit;
    }
}

if (is_coach($user) && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['complete'])
    && !isset($_GET['uncomplete']) && !isset($_GET['delete']) && !isset($_GET['archive'])) {
    $uid = (int)($_POST['user_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $week = (int)($_POST['week_number'] ?? 1);
    $exercises = $_POST['exercises'] ?? [];
    
    if ($uid && $title && !empty($exercises)) {
        $stmt = $mysqli->prepare('INSERT INTO exercise_plans (user_id, title, content, created_by, week_number, status) 
                                        VALUES (?,?,?,?,?,"active")');
        $content = '';
        $stmt->bind_param('issii', $uid, $title, $content, $user['id'], $week);
        $stmt->execute();
        $plan_id = $mysqli->insert_id;

        $stmt = $mysqli->prepare('INSERT INTO exercise_items (plan_id, description, day_number, sort_order) VALUES (?,?,?,?)');
        foreach ($exercises as $idx => $ex) {
            $desc = trim($ex['description'] ?? '');
            $day = (int)($ex['day'] ?? 1);
            if ($desc) {
                $stmt->bind_param('isii', $plan_id, $desc, $day, $idx);
                $stmt->execute();
            }
        }
        
        header('Location: exercise.php?ok=1');
        exit;
    }
}

$plans = []; $users = []; $current_plan = null; $all_plans = []; $edit_plan = null;

if (is_coach($user)) {
    $users = $mysqli->query("SELECT id, name FROM users WHERE role='user' ORDER BY name")->fetch_all(MYSQLI_ASSOC);

    if (isset($_GET['edit'])) {
        $edit_id = (int)($_GET['edit'] ?? 0);
        if ($edit_id) {
            $stmt = $mysqli->prepare('SELECT ep.*, u.name AS user_name FROM exercise_plans ep JOIN users u ON u.id = ep.user_id WHERE ep.id = ?');
            $stmt->bind_param('i', $edit_id);
            $stmt->execute();
            $edit_plan = $stmt->get_result()->fetch_assoc();
            if ($edit_plan) {
                $stmt2 = $mysqli->prepare('SELECT id, description, day_number, sort_order FROM exercise_items WHERE plan_id = ? ORDER BY day_number, sort_order');
                $stmt2->bind_param('i', $edit_plan['id']);
                $stmt2->execute();
                $edit_plan['items'] = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
            }
        }
    }

    $plans = $mysqli->query("
        SELECT ep.*, u.name AS user_name,
        (SELECT COUNT(*) FROM exercise_items WHERE plan_id = ep.id) AS total_exercises,
        (SELECT COUNT(DISTINCT ec.item_id) FROM exercise_completions ec 
         JOIN exercise_items ei ON ei.id = ec.item_id 
         WHERE ei.plan_id = ep.id AND ec.user_id = ep.user_id) AS completed_exercises
        FROM exercise_plans ep
        JOIN users u ON u.id = ep.user_id
        WHERE ep.status = 'active'
        ORDER BY ep.created_at DESC
    ")->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $mysqli->prepare("
        SELECT ep.*, 
        (SELECT COUNT(*) FROM exercise_items WHERE plan_id = ep.id) AS total_exercises
        FROM exercise_plans ep
        WHERE ep.user_id = ? AND ep.status = 'active'
        ORDER BY ep.created_at DESC LIMIT 1
    ");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $current_plan = $stmt->get_result()->fetch_assoc();
    
    if ($current_plan) {
        $stmt = $mysqli->prepare("
            SELECT ei.*, 
            EXISTS(SELECT 1 FROM exercise_completions WHERE user_id = ? AND item_id = ei.id) AS is_completed
            FROM exercise_items ei
            WHERE ei.plan_id = ?
            ORDER BY ei.day_number, ei.sort_order
        ");
        $stmt->bind_param('ii', $user['id'], $current_plan['id']);
        $stmt->execute();
        $current_plan['exercises'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $completed = array_filter($current_plan['exercises'], fn($e) => $e['is_completed']);
        $current_plan['completed_count'] = count($completed);
        $current_plan['completion_percentage'] = $current_plan['total_exercises'] > 0 
            ? round((count($completed) / $current_plan['total_exercises']) * 100) 
            : 0;
    }

    $stmt = $mysqli->prepare('SELECT id, title, week_number, created_at FROM exercise_plans WHERE user_id = ? AND status = "archived" ORDER BY created_at DESC LIMIT 5');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $all_plans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

include __DIR__ . '/exercise_view.php';
