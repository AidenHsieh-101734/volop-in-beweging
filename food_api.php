<?php
require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/db.php';
$user = current_user();

header('Content-Type: application/json; charset=utf-8');

function json_out($data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}


function ensure_seed_foods(mysqli $mysqli)
{
    $res = $mysqli->query('SELECT COUNT(*) AS c FROM foods');
    $row = $res ? $res->fetch_assoc() : ['c' => 0];
    if ((int) $row['c'] > 0)
        return;
    $foods = [
        ['Kipfilet', 165, 31.0, 0.0, 3.6],
        ['Rundgehakt 10%', 217, 26.0, 0.0, 12.0],
        ['Zalm', 208, 20.0, 0.0, 13.0],
        ['Ei', 143, 13.0, 1.1, 9.5],
        ['Magere kwark', 60, 10.0, 4.0, 0.2],
        ['Halfvolle melk', 46, 3.4, 4.8, 1.5],
        ['Havermout', 379, 13.0, 67.0, 7.0],
        ['Witte rijst (ongekookt)', 360, 7.0, 79.0, 0.6],
        ['Volkoren brood', 247, 9.0, 41.0, 3.6],
        ['Aardappel', 77, 2.0, 17.0, 0.1],
        ['Banaan', 89, 1.1, 23.0, 0.3],
        ['Appel', 52, 0.3, 14.0, 0.2],
        ['Avocado', 160, 2.0, 9.0, 15.0],
        ['Pindakaas', 588, 25.0, 20.0, 50.0],
        ['Olijfolie', 884, 0.0, 0.0, 100.0],
        ['Yoghurt mager', 59, 10.0, 3.6, 0.4],
        ['Kipdij', 209, 17.0, 0.0, 15.0],
        ['Tonijn (in water)', 132, 29.0, 0.0, 1.0],
        ['Kikkererwten (gekookt)', 164, 9.0, 27.0, 2.6],
        ['Linzen (gekookt)', 116, 9.0, 20.0, 0.4]
    ];
    $stmt = $mysqli->prepare('INSERT INTO foods (name, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g) VALUES (?,?,?,?,?)');
    foreach ($foods as [$name, $k, $p, $c, $f]) {
        $stmt->bind_param('siddd', $name, $k, $p, $c, $f);
        $stmt->execute();
    }
}

ensure_seed_foods($mysqli);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;

if ($method === 'GET' && $action === 'search') {
    $q = trim($_GET['q'] ?? '');
    if ($q === '')
        json_out(['items' => []]);
    $like = '%' . $q . '%';

    $stmt = $mysqli->prepare('SELECT id, name, brand, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g FROM foods WHERE name LIKE ? ORDER BY name LIMIT 50');
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $local = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
    foreach ($local as &$it) {
        $it['source'] = 'local';
    }

    $ustmt = $mysqli->prepare('SELECT id, name, brand, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g FROM user_foods WHERE user_id = ? AND name LIKE ? ORDER BY name LIMIT 50');
    $ustmt->bind_param('is', $user['id'], $like);
    $ustmt->execute();
    $userFoods = $ustmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
    foreach ($userFoods as &$uf) {
        $uf['source'] = 'user';
    }

    $apiItems = [];
    try {
        $url = 'https://world.openfoodfacts.org/cgi/search.pl?search_simple=1&action=process&json=1&page_size=50&fields=product_name_brands,brands,nutriments&search_terms=' . urlencode($q);
        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw) {
            $json = json_decode($raw, true);
            if (!empty($json['products']) && is_array($json['products'])) {
                foreach ($json['products'] as $p) {
                    $name = trim(($p['product_name_brands'] ?? '') ?: ($p['product_name'] ?? ''));
                    if ($name === '')
                        continue;
                    $brand = isset($p['brands']) ? $p['brands'] : null;
                    $n = $p['nutriments'] ?? [];
                    $k = (int) round($n['energy-kcal_100g'] ?? ($n['energy-kcal_value'] ?? 0));
                    $prot = isset($n['proteins_100g']) ? (float) $n['proteins_100g'] : 0.0;
                    $carb = isset($n['carbohydrates_100g']) ? (float) $n['carbohydrates_100g'] : 0.0;
                    $fat = isset($n['fat_100g']) ? (float) $n['fat_100g'] : 0.0;
                    if ($k <= 0 && $prot <= 0 && $carb <= 0 && $fat <= 0)
                        continue;
                    $apiItems[] = [
                        'id' => null,
                        'name' => $name,
                        'brand' => $brand,
                        'kcal_per_100g' => $k,
                        'protein_per_100g' => round($prot, 2),
                        'carbs_per_100g' => round($carb, 2),
                        'fat_per_100g' => round($fat, 2),
                        'source' => 'api'
                    ];
                    if (count($apiItems) >= 50)
                        break;
                }
            }
        }
    } catch (Throwable $e) { }

    $items = array_merge($userFoods, $local, $apiItems);
    json_out(['items' => $items]);
}

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $act = $body['action'] ?? '';
    if ($act === 'add_log') {
        $foodId = (int) ($body['food_id'] ?? 0);
        $grams = (int) ($body['grams'] ?? 100);
        $logDate = $body['log_date'] ?? date('Y-m-d');
        if ($foodId <= 0 || $grams <= 0)
            json_out(['error' => 'invalid'], 400);
        $stmt = $mysqli->prepare('SELECT name, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g FROM foods WHERE id = ?');
        $stmt->bind_param('i', $foodId);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();
        if (!$food)
            json_out(['error' => 'not_found'], 404);
        $factor = $grams / 100.0;
        $kcal = (int) round($food['kcal_per_100g'] * $factor);
        $protein = round($food['protein_per_100g'] * $factor, 2);
        $carbs = round($food['carbs_per_100g'] * $factor, 2);
        $fat = round($food['fat_per_100g'] * $factor, 2);
        $ins = $mysqli->prepare('INSERT INTO food_entries (user_id, log_date, food_id, food_name, grams, kcal, protein, carbs, fat) VALUES (?,?,?,?,?,?,?,?,?)');
        $ins->bind_param('isisiiddd', $user['id'], $logDate, $foodId, $food['name'], $grams, $kcal, $protein, $carbs, $fat);
        $ins->execute();
        json_out(['ok' => true]);
    }
    if ($act === 'delete_entry') {
        $entryId = (int) ($body['entry_id'] ?? 0);
        if ($entryId <= 0)
            json_out(['error' => 'invalid'], 400);
        $del = $mysqli->prepare('DELETE FROM food_entries WHERE id = ? AND user_id = ?');
        $del->bind_param('ii', $entryId, $user['id']);
        $del->execute();
        json_out(['ok' => true]);
    }
    if ($act === 'add_custom_food') {
        $name = trim($body['name'] ?? '');
        $brand = trim($body['brand'] ?? '') ?: null;
        $kcal = (int) ($body['kcal_per_100g'] ?? 0);
        $protein = (float) ($body['protein_per_100g'] ?? 0);
        $carbs = (float) ($body['carbs_per_100g'] ?? 0);
        $fat = (float) ($body['fat_per_100g'] ?? 0);
        if ($name === '' || $kcal < 0 || $protein < 0 || $carbs < 0 || $fat < 0)
            json_out(['error' => 'invalid'], 400);
        $ins = $mysqli->prepare('INSERT INTO user_foods (user_id, name, brand, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g) VALUES (?,?,?,?,?,?,?)');
        $ins->bind_param('issiddd', $user['id'], $name, $brand, $kcal, $protein, $carbs, $fat);
        $ins->execute();
        json_out(['ok' => true, 'id' => $mysqli->insert_id]);
    }
    if ($act === 'add_user_food_log') {
        $foodId = (int) ($body['food_id'] ?? 0);
        $grams = (int) ($body['grams'] ?? 100);
        $logDate = $body['log_date'] ?? date('Y-m-d');

        if ($foodId <= 0) {
            json_out(['error' => 'invalid'], 400);
        }

        $stmt = $mysqli->prepare('SELECT name, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g FROM user_foods WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $foodId, $user['id']);
        $stmt->execute();
        $food = $stmt->get_result()->fetch_assoc();

        if (!$food) {
            json_out(['error' => 'not_found'], 404);
        }

        $factor = $grams / 100.0;
        $kcal = (int) round($food['kcal_per_100g'] * $factor);
        $protein = round($food['protein_per_100g'] * $factor, 2);
        $carbs = round($food['carbs_per_100g'] * $factor, 2);
        $fat = round($food['fat_per_100g'] * $factor, 2);

        $ins = $mysqli->prepare('INSERT INTO food_entries (user_id, log_date, food_id, food_name, grams, kcal, protein, carbs, fat) VALUES (?,?,?,?,?,?,?,?,?)');
        $nullId = null;
        $ins->bind_param('isisiiddd', $user['id'], $logDate, $nullId, $food['name'], $grams, $kcal, $protein, $carbs, $fat);

        if (!$ins->execute()) {
            json_out(['error' => 'db_error', 'msg' => $ins->error], 500);
        }
        json_out(['ok' => true]);
    }

    if ($act === 'add_log') {
        $source = $body['food_source'] ?? 'local';
        $grams = (int) ($body['grams'] ?? 100);
        $logDate = $body['log_date'] ?? date('Y-m-d');
        if ($grams <= 0)
            json_out(['error' => 'invalid'], 400);
        if ($source === 'local') {
            $foodId = (int) ($body['food_id'] ?? 0);
            if ($foodId <= 0)
                json_out(['error' => 'invalid'], 400);
            $stmt = $mysqli->prepare('SELECT name, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g FROM foods WHERE id = ?');
            $stmt->bind_param('i', $foodId);
            $stmt->execute();
            $food = $stmt->get_result()->fetch_assoc();
            if (!$food)
                json_out(['error' => 'not_found'], 404);
            $factor = $grams / 100.0;
            $kcal = (int) round($food['kcal_per_100g'] * $factor);
            $protein = round($food['protein_per_100g'] * $factor, 2);
            $carbs = round($food['carbs_per_100g'] * $factor, 2);
            $fat = round($food['fat_per_100g'] * $factor, 2);
            $ins = $mysqli->prepare('INSERT INTO food_entries (user_id, log_date, food_id, food_name, grams, kcal, protein, carbs, fat) VALUES (?,?,?,?,?,?,?,?,?)');
            $ins->bind_param('isisiiddd', $user['id'], $logDate, $foodId, $food['name'], $grams, $kcal, $protein, $carbs, $fat);
            $ins->execute();
            json_out(['ok' => true]);
        } elseif ($source === 'user') {
            $foodId = (int) ($body['food_id'] ?? 0);
            if ($foodId <= 0) {
                json_out(['error' => 'invalid'], 400);
            }
            $stmt = $mysqli->prepare('SELECT name, kcal_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g FROM user_foods WHERE id = ? AND user_id = ?');
            $stmt->bind_param('ii', $foodId, $user['id']);
            $stmt->execute();
            $food = $stmt->get_result()->fetch_assoc();
            if (!$food) {
                json_out(['error' => 'not_found'], 404);
            }
            $factor = $grams / 100.0;
            $kcal = (int) round($food['kcal_per_100g'] * $factor);
            $protein = round($food['protein_per_100g'] * $factor, 2);
            $carbs = round($food['carbs_per_100g'] * $factor, 2);
            $fat = round($food['fat_per_100g'] * $factor, 2);
            $ins = $mysqli->prepare('INSERT INTO food_entries (user_id, log_date, food_id, food_name, grams, kcal, protein, carbs, fat) VALUES (?,?,?,?,?,?,?,?,?)');
            $nullId = null;
            $ins->bind_param('isisiiddd', $user['id'], $logDate, $nullId, $food['name'], $grams, $kcal, $protein, $carbs, $fat);
            if (!$ins->execute()) {
                json_out(['error' => 'db_error', 'msg' => $ins->error], 500);
            }
            json_out(['ok' => true]);
        } elseif ($source === 'api') {
            $food = $body['food'] ?? [];
            $name = trim($food['name'] ?? '');
            $k100 = (int) ($food['kcal_per_100g'] ?? 0);
            $p100 = (float) ($food['protein_per_100g'] ?? 0);
            $c100 = (float) ($food['carbs_per_100g'] ?? 0);
            $f100 = (float) ($food['fat_per_100g'] ?? 0);
            if ($name === '')
                json_out(['error' => 'invalid'], 400);
            $factor = $grams / 100.0;
            $kcal = (int) round($k100 * $factor);
            $protein = round($p100 * $factor, 2);
            $carbs = round($c100 * $factor, 2);
            $fat = round($f100 * $factor, 2);
            $ins = $mysqli->prepare('INSERT INTO food_entries (user_id, log_date, food_id, food_name, grams, kcal, protein, carbs, fat) VALUES (?,?,?,?,?,?,?,?,?)');
            $nullId = null;
            $ins->bind_param('isisiiddd', $user['id'], $logDate, $nullId, $name, $grams, $kcal, $protein, $carbs, $fat);
            $ins->execute();
            json_out(['ok' => true]);
        } else {
            json_out(['error' => 'invalid_source'], 400);
        }
    }
    if ($act === 'save_goals') {
        $g = $body['goals'] ?? [];
        $kcal = (int) ($g['kcal'] ?? 0);
        $protein = (int) ($g['protein'] ?? 0);
        $carbs = (int) ($g['carbs'] ?? 0);
        $fat = (int) ($g['fat'] ?? 0);
        if ($kcal <= 0)
            json_out(['error' => 'invalid'], 400);
        $stmt = $mysqli->prepare('INSERT INTO user_goals (user_id, target_calories, target_protein, target_carbs, target_fat) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE target_calories=VALUES(target_calories), target_protein=VALUES(target_protein), target_carbs=VALUES(target_carbs), target_fat=VALUES(target_fat)');
        $stmt->bind_param('iiiii', $user['id'], $kcal, $protein, $carbs, $fat);
        $stmt->execute();
        json_out(['ok' => true]);
    }
    json_out(['error' => 'unknown_action'], 400);
}

if ($method === 'GET' && $action === 'get_goals') {
    $asUserId = isset($_GET['as_user_id']) ? (int) $_GET['as_user_id'] : 0;
    $targetUserId = ($asUserId && is_coach($user)) ? $asUserId : $user['id'];
    $stmt = $mysqli->prepare('SELECT target_calories, target_protein, target_carbs, target_fat FROM user_goals WHERE user_id = ?');
    $stmt->bind_param('i', $targetUserId);
    $stmt->execute();
    $g = $stmt->get_result()->fetch_assoc();
    if (!$g)
        json_out(['goals' => null]);
    json_out([
        'goals' => [
            'kcal' => (int) $g['target_calories'],
            'protein' => (int) $g['target_protein'],
            'carbs' => (int) $g['target_carbs'],
            'fat' => (int) $g['target_fat'],
        ]
    ]);
}

if ($method === 'GET' && $action === 'today') {
    $date = $_GET['date'] ?? date('Y-m-d');
    $asUserId = isset($_GET['as_user_id']) ? (int) $_GET['as_user_id'] : 0;
    $targetUserId = ($asUserId && is_coach($user)) ? $asUserId : $user['id'];
    $stmt = $mysqli->prepare('SELECT id, food_name, grams, kcal, protein, carbs, fat FROM food_entries WHERE user_id = ? AND log_date = ? ORDER BY created_at DESC');
    $stmt->bind_param('is', $targetUserId, $date);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $totals = ['kcal' => 0, 'protein' => 0.0, 'carbs' => 0.0, 'fat' => 0.0];
    foreach ($items as $it) {
        $totals['kcal'] += (int) $it['kcal'];
        $totals['protein'] += (float) $it['protein'];
        $totals['carbs'] += (float) $it['carbs'];
        $totals['fat'] += (float) $it['fat'];
    }
    $gstmt = $mysqli->prepare('SELECT target_calories, target_protein, target_carbs, target_fat FROM user_goals WHERE user_id = ?');
    $gstmt->bind_param('i', $targetUserId);
    $gstmt->execute();
    $g = $gstmt->get_result()->fetch_assoc();
    $goals = $g ? [
        'kcal' => (int) $g['target_calories'],
        'protein' => (int) $g['target_protein'],
        'carbs' => (int) $g['target_carbs'],
        'fat' => (int) $g['target_fat'],
    ] : null;
    json_out(['items' => $items, 'totals' => $totals, 'goals' => $goals]);
}

if ($method === 'GET' && $action === 'week_stats') {
    $today = new DateTime();
    $offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;
    $start = (clone $today)->modify(($offset * 7 - 6) . ' day')->format('Y-m-d');
    $end = (clone $today)->modify(($offset * 7) . ' day')->format('Y-m-d');
    $asUserId = isset($_GET['as_user_id']) ? (int) $_GET['as_user_id'] : 0;
    $targetUserId = ($asUserId && is_coach($user)) ? $asUserId : $user['id'];
    $stmt = $mysqli->prepare("SELECT log_date, SUM(kcal) AS kcal, SUM(protein) AS protein, SUM(carbs) AS carbs, SUM(fat) AS fat FROM food_entries WHERE user_id = ? AND log_date BETWEEN ? AND ? GROUP BY log_date");
    $stmt->bind_param('iss', $targetUserId, $start, $end);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $byDate = [];
    foreach ($rows as $r) {
        $byDate[$r['log_date']] = $r;
    }
    $gstmt = $mysqli->prepare('SELECT target_calories, target_protein FROM user_goals WHERE user_id = ?');
    $gstmt->bind_param('i', $targetUserId);
    $gstmt->execute();
    $g = $gstmt->get_result()->fetch_assoc();
    $goalK = $g ? (int) $g['target_calories'] : 0;
    $goalP = $g ? (int) $g['target_protein'] : 0;
    $days = [];
    $metCount = 0;
    $dates = [];
    for ($i = 6; $i >= 0; $i--) {
        $dates[] = (new DateTime($start))->modify("+$i day")->format('Y-m-d');
    }
    foreach ($dates as $d) {
        $k = isset($byDate[$d]) ? (int) $byDate[$d]['kcal'] : 0;
        $p = isset($byDate[$d]) ? (float) $byDate[$d]['protein'] : 0.0;
        $c = isset($byDate[$d]) ? (float) $byDate[$d]['carbs'] : 0.0;
        $f = isset($byDate[$d]) ? (float) $byDate[$d]['fat'] : 0.0;
        $pctK = ($goalK > 0) ? (($k / $goalK) * 100) : 0;
        $met = false;
        if ($goalK > 0) {
            $met = ($k >= $goalK * 0.95 && $k <= $goalK * 1.05);
        }
        if ($goalP > 0) {
            $met = $met && ($p >= $goalP);
        }
        if ($met)
            $metCount++;
        $days[] = [
            'date' => $d,
            'kcal' => $k,
            'protein' => $p,
            'carbs' => $c,
            'fat' => $f,
            'pctOfKcal' => round($pctK),
            'met' => $met
        ];
    }
    $summary = [
        'metDays' => $metCount,
        'totalDays' => count($dates),
        'percentMet' => round(($metCount / max(1, count($dates))) * 100)
    ];
    json_out(['days' => $days, 'summary' => $summary]);
}

if ($method === 'GET' && $action === 'recent') {
    $days = max(1, min(90, (int) ($_GET['days'] ?? 30)));
    $asUserId = isset($_GET['as_user_id']) ? (int) $_GET['as_user_id'] : 0;
    $targetUserId = ($asUserId && is_coach($user)) ? $asUserId : $user['id'];
    $start = (new DateTime())->modify('-' . ($days - 1) . ' day')->format('Y-m-d');
    $end = (new DateTime())->format('Y-m-d');
    $stmt = $mysqli->prepare('SELECT log_date, food_name, grams, kcal, protein, carbs, fat FROM food_entries WHERE user_id = ? AND log_date BETWEEN ? AND ? ORDER BY log_date DESC, created_at DESC');
    $stmt->bind_param('iss', $targetUserId, $start, $end);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
    $byDate = [];
    foreach ($rows as $r) {
        $d = $r['log_date'];
        if (!isset($byDate[$d])) {
            $byDate[$d] = [
                'date' => $d,
                'items' => [],
                'totals' => ['kcal' => 0, 'protein' => 0.0, 'carbs' => 0.0, 'fat' => 0.0]
            ];
        }
        $byDate[$d]['items'][] = [
            'food_name' => $r['food_name'],
            'grams' => (int) $r['grams'],
            'kcal' => (int) $r['kcal']
        ];
        $byDate[$d]['totals']['kcal'] += (int) $r['kcal'];
        $byDate[$d]['totals']['protein'] += (float) $r['protein'];
        $byDate[$d]['totals']['carbs'] += (float) $r['carbs'];
        $byDate[$d]['totals']['fat'] += (float) $r['fat'];
    }
    $daysArr = array_values($byDate);
    usort($daysArr, function ($a, $b) {
        return strcmp($b['date'], $a['date']);
    });
    json_out([
        'range' => ['start' => $start, 'end' => $end],
        'days' => $daysArr
    ]);
}

if ($method === 'GET' && $action === 'user_search') {
    if (!is_coach($user))
        json_out(['error' => 'forbidden'], 403);
    $q = trim($_GET['q'] ?? '');
    $like = '%' . $q . '%';
    if ($q === '') {
        $sql = "SELECT u.id, u.name
				FROM (
					SELECT CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS uid, MAX(created_at) AS last_at
					FROM chat_messages
					WHERE sender_id = ? OR receiver_id = ?
					GROUP BY uid
				) c
				JOIN users u ON u.id = c.uid
				ORDER BY c.last_at DESC
				LIMIT 200";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('iii', $user['id'], $user['id'], $user['id']);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
        if (!$rows) {
            $stmt = $mysqli->prepare("SELECT id, name FROM users WHERE role <> 'coach' ORDER BY name LIMIT 200");
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
        }
        json_out(['users' => $rows]);
    } else {
        $stmt = $mysqli->prepare("SELECT id, name FROM users WHERE role <> 'coach' AND name LIKE ? ORDER BY name LIMIT 200");
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
        json_out(['users' => $rows]);
    }
}

json_out(['error' => 'not_found'], 404);
