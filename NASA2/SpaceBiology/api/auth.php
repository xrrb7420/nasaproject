<?php
// auth.php — Register, Login, Logout, and Me endpoints using session-based auth

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cors.php';

ensure_session();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function current_user_or_null(PDO $pdo): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT id, email, name, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

try {
    $pdo = get_pdo();

    if ($method === 'GET' && $action === 'me') {
        $user = current_user_or_null($pdo);
        if ($user) return json_response(['user' => $user], 200);
        return json_response(['user' => null], 200);
    }

    if ($method === 'GET' && $action === 'logout') {
        session_destroy();
        return json_response(['message' => 'Logged out'], 200);
    }

    if ($method === 'POST' && $action === 'register') {
        $data = $_POST;
        if (empty($data)) {
            $data = get_json_input();
        }
        $email = strtolower(trim($data['email'] ?? ''));
        $name = trim($data['name'] ?? '');
        $password = $data['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $name === '') {
            return json_response(['error' => 'Invalid input'], 422);
        }
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return json_response(['error' => 'Email already registered'], 409);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, name) VALUES (?, ?, ?)');
        $stmt->execute([$email, $hash, $name]);
        $userId = (int)$pdo->lastInsertId();
        $_SESSION['user_id'] = $userId;
        return json_response(['message' => 'Registered', 'user' => ['id' => $userId, 'email' => $email, 'name' => $name]], 201);
    }

    if ($method === 'POST' && $action === 'login') {
        // Local dev autologin: if enabled via .env (APP_AUTOLOGIN_ANY=true), skip credential checks
        // WARNING: Never enable in production. Intended only for local demos.
        global $ENV;
        if (isset($ENV['APP_AUTOLOGIN_ANY']) && strtolower($ENV['APP_AUTOLOGIN_ANY']) === 'true') {
            $row = null;
            $try = $pdo->query('SELECT id, email, name FROM users ORDER BY id ASC LIMIT 1');
            $row = $try->fetch();
            if (!$row) {
                $pwd = bin2hex(random_bytes(8));
                $hash = password_hash($pwd, PASSWORD_DEFAULT);
                $ins = $pdo->prepare('INSERT INTO users (email, password_hash, name) VALUES (?, ?, ?)');
                $ins->execute(['guest@local.test', $hash, 'Guest']);
                $row = ['id' => (int)$pdo->lastInsertId(), 'email' => 'guest@local.test', 'name' => 'Guest'];
            }
            $_SESSION['user_id'] = (int)$row['id'];
            return json_response(['message' => 'Logged in (autologin)', 'user' => ['id' => (int)$row['id'], 'email' => $row['email'], 'name' => $row['name']]], 200);
        }
        $data = $_POST;
        if (empty($data)) {
            $data = get_json_input();
        }
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return json_response(['error' => 'Invalid credentials'], 422);
        }
        $stmt = $pdo->prepare('SELECT id, password_hash, email, name FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return json_response(['error' => 'Invalid credentials'], 401);
        }
        $_SESSION['user_id'] = (int)$row['id'];
        return json_response(['message' => 'Logged in', 'user' => ['id' => (int)$row['id'], 'email' => $row['email'], 'name' => $row['name']]], 200);
    }

    // Fallback Method not allowed
    json_response(['error' => 'Unsupported action'], 405);
} catch (Throwable $e) {
    app_log('auth error: ' . $e->getMessage());
    json_response(['error' => 'Server error'], 500);
}

?>

