
<?php
// includes/config.php
require_once __DIR__ . '/../php/dotenv.php';
loadEnv();

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'calorie_tracker');
define('SITE_URL', getenv('SITE_URL') ?: 'http://localhost/calorie-tracker');

// Activity multipliers (Harris-Benedict)
define('ACTIVITY_MULTIPLIERS', [
    'sedentary'   => 1.2,
    'light'       => 1.375,
    'moderate'    => 1.55,
    'active'      => 1.725,
    'very_active' => 1.9
]);

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

function calculateBMR($weight, $height, $age, $gender) {
    if ($gender === 'male') {
        return 88.362 + (13.397 * $weight) + (4.799 * $height) - (5.677 * $age);
    } else {
        return 447.593 + (9.247 * $weight) + (3.098 * $height) - (4.330 * $age);
    }
}

function calculateTDEE($bmr, $activity_level) {
    $multipliers = ACTIVITY_MULTIPLIERS;
    return $bmr * ($multipliers[$activity_level] ?? 1.55);
}

function calculateCalorieGoal($tdee, $goal) {
    switch ($goal) {
        case 'lose_weight': return round($tdee - 500);
        case 'gain_weight': return round($tdee + 300);
        default: return round($tdee);
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Not authenticated']);
        exit;
    }
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

session_start();
