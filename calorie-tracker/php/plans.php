<?php
// php/plans.php
require_once '../includes/config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'generate':        generateMealPlan(); break;
    case 'get_plans':       getPlans(); break;
    case 'log_exercise':    logExercise(); break;
    case 'get_exercises':   getExercises(); break;
    case 'delete_exercise': deleteExercise(); break;
    default:                jsonResponse(['error' => 'Invalid action'], 400);
}

function generateMealPlan() {
    requireLogin();
    $db = getDB();
    $userId = $_SESSION['user_id'];

    // Get user data
    $stmt = $db->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    $goal         = $user['goal'];
    $calorieGoal  = $user['daily_calorie_goal'];
    $planName     = "Plan " . date('d/m/Y');

    // Macro split based on goal
    if ($goal === 'lose_weight') {
        $proteinPct = 0.35; $carbsPct = 0.40; $fatPct = 0.25;
    } elseif ($goal === 'gain_weight') {
        $proteinPct = 0.25; $carbsPct = 0.50; $fatPct = 0.25;
    } else {
        $proteinPct = 0.30; $carbsPct = 0.45; $fatPct = 0.25;
    }

    // Meal calorie split
    $mealSplit = ['breakfast' => 0.25, 'lunch' => 0.35, 'dinner' => 0.30, 'snack' => 0.10];

    // Fetch foods by category
    $foods = [];
    $stmt = $db->prepare("SELECT * FROM foods WHERE is_custom=0");
    $stmt->execute();
    $allFoods = $stmt->fetchAll();
    foreach ($allFoods as $f) {
        $foods[$f['category']][] = $f;
    }

    // Build 7-day plan
    $days = [];
    for ($day = 1; $day <= 7; $day++) {
        $meals = [];
        foreach ($mealSplit as $mealType => $pct) {
            $mealCal = $calorieGoal * $pct;
            $items = [];

            if ($mealType === 'breakfast') {
                $picks = ['grains', 'dairy', 'fruits'];
            } elseif ($mealType === 'lunch' || $mealType === 'dinner') {
                $picks = ['protein', 'grains', 'vegetables'];
            } else {
                $picks = ['fruits', 'nuts'];
            }

            $totalCal = 0;
            foreach ($picks as $cat) {
                if (empty($foods[$cat])) continue;
                $food = $foods[$cat][array_rand($foods[$cat])];
                $portion = ($mealCal * 0.35) / ($food['calories_per_100g'] / 100);
                $portion = max(50, min(350, round($portion)));
                $actualCal = round(($food['calories_per_100g'] / 100) * $portion);
                $items[] = [
                    'food_id'    => $food['id'],
                    'food_name'  => $food['name'],
                    'food_fr'    => $food['name_fr'],
                    'quantity_g' => $portion,
                    'calories'   => $actualCal,
                    'protein'    => round(($food['protein_per_100g'] / 100) * $portion, 1),
                    'carbs'      => round(($food['carbs_per_100g'] / 100) * $portion, 1),
                    'fat'        => round(($food['fat_per_100g'] / 100) * $portion, 1),
                ];
                $totalCal += $actualCal;
            }

            $meals[$mealType] = ['items' => $items, 'total_calories' => $totalCal];
        }
        $days[$day] = $meals;
    }

    // Save plan
    $db->prepare("INSERT INTO meal_plans (user_id, plan_name, goal, total_calories, duration_days) VALUES (?,?,?,?,7)")
       ->execute([$userId, $planName, $goal, $calorieGoal]);
    $planId = $db->lastInsertId();

    // Save items
    foreach ($days as $dayNum => $meals) {
        foreach ($meals as $mealType => $mealData) {
            foreach ($mealData['items'] as $item) {
                $db->prepare("INSERT INTO meal_plan_items (plan_id, day_number, meal_type, food_id, quantity_g) VALUES (?,?,?,?,?)")
                   ->execute([$planId, $dayNum, $mealType, $item['food_id'], $item['quantity_g']]);
            }
        }
    }

    jsonResponse([
        'success'      => true,
        'plan_id'      => $planId,
        'plan_name'    => $planName,
        'calorie_goal' => $calorieGoal,
        'goal'         => $goal,
        'days'         => $days
    ]);
}

function getPlans() {
    requireLogin();
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM meal_plans WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    jsonResponse($stmt->fetchAll());
}

// Exercise types with MET values (approx calories per kg per minute)
const EXERCISES = [
    'Running (8km/h)'    => ['type' => 'cardio',   'met' => 8.3],
    'Running (10km/h)'   => ['type' => 'cardio',   'met' => 10.0],
    'Cycling (moderate)' => ['type' => 'cardio',   'met' => 6.8],
    'Swimming'           => ['type' => 'cardio',   'met' => 7.0],
    'Walking (brisk)'    => ['type' => 'cardio',   'met' => 4.3],
    'Jump Rope'          => ['type' => 'cardio',   'met' => 11.8],
    'Weight Training'    => ['type' => 'strength', 'met' => 5.0],
    'HIIT'               => ['type' => 'cardio',   'met' => 8.0],
    'Yoga'               => ['type' => 'flexibility', 'met' => 2.5],
    'Football (soccer)'  => ['type' => 'sport',    'met' => 7.0],
    'Basketball'         => ['type' => 'sport',    'met' => 6.5],
    'Tennis'             => ['type' => 'sport',    'met' => 7.3],
    'Hiking'             => ['type' => 'cardio',   'met' => 5.3],
    'Rowing machine'     => ['type' => 'cardio',   'met' => 7.0],
    'Pilates'            => ['type' => 'flexibility', 'met' => 3.0],
];

function logExercise() {
    requireLogin();
    $db = getDB();
    $userId   = $_SESSION['user_id'];
    $name     = trim($_POST['exercise_name'] ?? '');
    $duration = intval($_POST['duration'] ?? 30);
    $date     = $_POST['log_date'] ?? date('Y-m-d');
    $type     = $_POST['exercise_type'] ?? 'cardio';

    // Get user weight for calorie calc
    $stmt = $db->prepare("SELECT weight_kg FROM users WHERE id=?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $weight = $user['weight_kg'] ?? 70;

    $exercises = EXERCISES;
    $met = $exercises[$name]['met'] ?? 6.0;
    $caloriesBurned = round($met * $weight * ($duration / 60));

    $db->prepare("INSERT INTO exercise_logs (user_id, exercise_name, duration_minutes, calories_burned, log_date, exercise_type) VALUES (?,?,?,?,?,?)")
       ->execute([$userId, $name, $duration, $caloriesBurned, $date, $type]);

    jsonResponse(['success' => true, 'calories_burned' => $caloriesBurned, 'id' => $db->lastInsertId()]);
}

function getExercises() {
    requireLogin();
    $db = getDB();
    $date = $_GET['date'] ?? date('Y-m-d');
    $stmt = $db->prepare("SELECT * FROM exercise_logs WHERE user_id=? AND log_date=? ORDER BY created_at");
    $stmt->execute([$_SESSION['user_id'], $date]);
    jsonResponse(['logs' => $stmt->fetchAll(), 'exercise_list' => array_keys(EXERCISES)]);
}

function deleteExercise() {
    requireLogin();
    $db = getDB();
    $db->prepare("DELETE FROM exercise_logs WHERE id=? AND user_id=?")
       ->execute([intval($_POST['log_id']), $_SESSION['user_id']]);
    jsonResponse(['success' => true]);
}
