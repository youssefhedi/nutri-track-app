<?php
// php/food.php
require_once '../includes/config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'search':        searchFoods(); break;
    case 'log':           logFood(); break;
    case 'get_logs':      getLogs(); break;
    case 'delete_log':    deleteLog(); break;
    case 'add_custom':    addCustomFood(); break;
    case 'get_summary':   getDailySummary(); break;
    case 'get_weekly':    getWeeklyReport(); break;
    default:              jsonResponse(['error' => 'Invalid action'], 400);
}

function searchFoods() {
    $db = getDB();
    $q = '%' . trim($_GET['q'] ?? '') . '%';
    $userId = $_SESSION['user_id'] ?? null;

    $stmt = $db->prepare("SELECT id, name, name_fr, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, category FROM foods WHERE (name LIKE ? OR name_fr LIKE ?) AND (is_custom=0 OR user_id=?) LIMIT 20");
    $stmt->execute([$q, $q, $userId]);
    jsonResponse($stmt->fetchAll());
}

function logFood() {
    requireLogin();
    $db = getDB();
    $userId   = $_SESSION['user_id'];
    $foodId   = intval($_POST['food_id']);
    $quantity = floatval($_POST['quantity'] ?? 100);
    $meal     = $_POST['meal_type'] ?? 'lunch';
    $date     = $_POST['log_date'] ?? date('Y-m-d');

    $stmt = $db->prepare("SELECT * FROM foods WHERE id=?");
    $stmt->execute([$foodId]);
    $food = $stmt->fetch();
    if (!$food) jsonResponse(['error' => 'Food not found'], 404);

    $factor   = $quantity / 100;
    $calories = round($food['calories_per_100g'] * $factor, 1);
    $protein  = round($food['protein_per_100g'] * $factor, 1);
    $carbs    = round($food['carbs_per_100g'] * $factor, 1);
    $fat      = round($food['fat_per_100g'] * $factor, 1);

    $db->prepare("INSERT INTO food_logs (user_id, food_id, log_date, meal_type, quantity_g, calories, protein, carbs, fat) VALUES (?,?,?,?,?,?,?,?,?)")
       ->execute([$userId, $foodId, $date, $meal, $quantity, $calories, $protein, $carbs, $fat]);

    jsonResponse(['success' => true, 'calories' => $calories, 'id' => $db->lastInsertId()]);
}

function getLogs() {
    requireLogin();
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $date   = $_GET['date'] ?? date('Y-m-d');

    $stmt = $db->prepare("
        SELECT fl.*, f.name, f.name_fr, f.calories_per_100g 
        FROM food_logs fl 
        JOIN foods f ON fl.food_id = f.id 
        WHERE fl.user_id=? AND fl.log_date=? 
        ORDER BY fl.meal_type, fl.created_at
    ");
    $stmt->execute([$userId, $date]);
    $logs = $stmt->fetchAll();

    // Group by meal
    $grouped = ['breakfast' => [], 'lunch' => [], 'dinner' => [], 'snack' => []];
    foreach ($logs as $log) {
        $grouped[$log['meal_type']][] = $log;
    }

    jsonResponse($grouped);
}

function deleteLog() {
    requireLogin();
    $db = getDB();
    $logId = intval($_POST['log_id']);
    $db->prepare("DELETE FROM food_logs WHERE id=? AND user_id=?")
       ->execute([$logId, $_SESSION['user_id']]);
    jsonResponse(['success' => true]);
}

function addCustomFood() {
    requireLogin();
    $db = getDB();
    $name     = trim($_POST['name'] ?? '');
    $calories = floatval($_POST['calories'] ?? 0);
    $protein  = floatval($_POST['protein'] ?? 0);
    $carbs    = floatval($_POST['carbs'] ?? 0);
    $fat      = floatval($_POST['fat'] ?? 0);

    if (!$name || !$calories) jsonResponse(['error' => 'Name and calories required'], 400);

    $db->prepare("INSERT INTO foods (name, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, is_custom, user_id, category) VALUES (?,?,?,?,?,1,?,'custom')")
       ->execute([$name, $calories, $protein, $carbs, $fat, $_SESSION['user_id']]);

    jsonResponse(['success' => true, 'id' => $db->lastInsertId()]);
}

function getDailySummary() {
    requireLogin();
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $date   = $_GET['date'] ?? date('Y-m-d');

    // Totals
    $stmt = $db->prepare("SELECT COALESCE(SUM(calories),0) as total_cal, COALESCE(SUM(protein),0) as total_protein, COALESCE(SUM(carbs),0) as total_carbs, COALESCE(SUM(fat),0) as total_fat FROM food_logs WHERE user_id=? AND log_date=?");
    $stmt->execute([$userId, $date]);
    $totals = $stmt->fetch();

    // Exercise
    $stmt = $db->prepare("SELECT COALESCE(SUM(calories_burned),0) as burned FROM exercise_logs WHERE user_id=? AND log_date=?");
    $stmt->execute([$userId, $date]);
    $exercise = $stmt->fetch();

    // Goal
    $stmt = $db->prepare("SELECT daily_calorie_goal, weight_kg FROM users WHERE id=?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    jsonResponse([
        'date'           => $date,
        'calories_in'    => round($totals['total_cal'], 1),
        'calories_burned'=> round($exercise['burned'], 1),
        'net_calories'   => round($totals['total_cal'] - $exercise['burned'], 1),
        'calorie_goal'   => $user['daily_calorie_goal'],
        'remaining'      => round($user['daily_calorie_goal'] - $totals['total_cal'] + $exercise['burned'], 1),
        'protein'        => round($totals['total_protein'], 1),
        'carbs'          => round($totals['total_carbs'], 1),
        'fat'            => round($totals['total_fat'], 1),
        'weight'         => $user['weight_kg']
    ]);
}

function getWeeklyReport() {
    requireLogin();
    $db = getDB();
    $userId = $_SESSION['user_id'];

    $stmt = $db->prepare("
        SELECT fl.log_date, 
               SUM(fl.calories) as calories,
               SUM(fl.protein) as protein,
               SUM(fl.carbs) as carbs,
               SUM(fl.fat) as fat,
               COALESCE((SELECT SUM(calories_burned) FROM exercise_logs el WHERE el.user_id=fl.user_id AND el.log_date=fl.log_date), 0) as burned
        FROM food_logs fl 
        WHERE fl.user_id=? AND fl.log_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY fl.log_date 
        ORDER BY fl.log_date
    ");
    $stmt->execute([$userId]);
    $weekly = $stmt->fetchAll();

    // Weight history
    $stmt = $db->prepare("SELECT weight_kg, log_date FROM weight_logs WHERE user_id=? AND log_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY log_date");
    $stmt->execute([$userId]);
    $weightHistory = $stmt->fetchAll();

    jsonResponse(['weekly' => $weekly, 'weight_history' => $weightHistory]);
}
