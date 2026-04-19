<?php
// php/auth.php
require_once '../includes/config.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        registerUser();
        break;
    case 'login':
        loginUser();
        break;
    case 'logout':
        logoutUser();
        break;
    case 'update_profile':
        updateProfile();
        break;
    case 'get_profile':
        getProfile();
        break;
    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}

function registerUser() {
    $db = getDB();
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $age       = intval($_POST['age'] ?? 25);
    $gender    = $_POST['gender'] ?? 'male';
    $height    = floatval($_POST['height'] ?? 170);
    $weight    = floatval($_POST['weight'] ?? 70);
    $activity  = $_POST['activity_level'] ?? 'moderate';
    $goal      = $_POST['goal'] ?? 'maintain';

    if (!$username || !$email || !$password) {
        jsonResponse(['error' => 'Missing required fields'], 400);
    }

    // Check duplicates
    $stmt = $db->prepare("SELECT id FROM users WHERE email=? OR username=?");
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'Email or username already exists'], 409);
    }

    // Calculate calorie goal
    $bmr = calculateBMR($weight, $height, $age, $gender);
    $tdee = calculateTDEE($bmr, $activity);
    $calorieGoal = calculateCalorieGoal($tdee, $goal);

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, first_name, age, gender, height_cm, weight_kg, activity_level, goal, daily_calorie_goal) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$username, $email, $hash, $firstName, $age, $gender, $height, $weight, $activity, $goal, $calorieGoal]);

    $userId = $db->lastInsertId();
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;

    // Log initial weight
    $db->prepare("INSERT INTO weight_logs (user_id, weight_kg, log_date) VALUES (?,?,CURDATE())")
       ->execute([$userId, $weight]);

    jsonResponse(['success' => true, 'user' => ['id' => $userId, 'username' => $username, 'calorie_goal' => $calorieGoal]]);
}

function loginUser() {
    $db = getDB();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        jsonResponse(['error' => 'Missing credentials'], 400);
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['error' => 'Invalid email or password'], 401);
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];

    jsonResponse(['success' => true, 'user' => [
        'id' => $user['id'],
        'username' => $user['username'],
        'first_name' => $user['first_name'],
        'calorie_goal' => $user['daily_calorie_goal'],
        'goal' => $user['goal'],
        'weight' => $user['weight_kg'],
        'height' => $user['height_cm']
    ]]);
}

function logoutUser() {
    session_destroy();
    jsonResponse(['success' => true]);
}

function updateProfile() {
    requireLogin();
    $db = getDB();
    $userId = $_SESSION['user_id'];

    $age      = intval($_POST['age'] ?? 25);
    $gender   = $_POST['gender'] ?? 'male';
    $height   = floatval($_POST['height'] ?? 170);
    $weight   = floatval($_POST['weight'] ?? 70);
    $activity = $_POST['activity_level'] ?? 'moderate';
    $goal     = $_POST['goal'] ?? 'maintain';

    $bmr = calculateBMR($weight, $height, $age, $gender);
    $tdee = calculateTDEE($bmr, $activity);
    $calorieGoal = calculateCalorieGoal($tdee, $goal);

    $db->prepare("UPDATE users SET age=?, gender=?, height_cm=?, weight_kg=?, activity_level=?, goal=?, daily_calorie_goal=? WHERE id=?")
       ->execute([$age, $gender, $height, $weight, $activity, $goal, $calorieGoal, $userId]);

    // Log weight
    $db->prepare("INSERT INTO weight_logs (user_id, weight_kg, log_date) VALUES (?,?,CURDATE()) ON DUPLICATE KEY UPDATE weight_kg=?")
       ->execute([$userId, $weight, $weight]);

    jsonResponse(['success' => true, 'calorie_goal' => $calorieGoal, 'bmr' => round($bmr), 'tdee' => round($tdee)]);
}

function getProfile() {
    requireLogin();
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, first_name, age, gender, height_cm, weight_kg, activity_level, goal, daily_calorie_goal FROM users WHERE id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) jsonResponse(['error' => 'User not found'], 404);

    $bmr = calculateBMR($user['weight_kg'], $user['height_cm'], $user['age'], $user['gender']);
    $tdee = calculateTDEE($bmr, $user['activity_level']);
    $bmi = $user['weight_kg'] / (($user['height_cm']/100) ** 2);

    $user['bmr'] = round($bmr);
    $user['tdee'] = round($tdee);
    $user['bmi'] = round($bmi, 1);

    jsonResponse($user);
}
