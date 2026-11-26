<?php
require __DIR__ . '/_auth.php';
require __DIR__ . '/_rules.php';

$method = require_method('GET', 'POST', 'DELETE');

if ($method === 'GET') {
    json_out(['user' => require_auth()]);
}

if ($method === 'DELETE') {
    start_api_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_out(['ok' => true]);
}

$input = json_in();
$emailInput = $input['email'] ?? null;
$password = $input['password'] ?? null;
if (!is_string($emailInput) || !is_string($password) || $password === '') {
    json_out(['error' => 'A valid email and password are required'], 422);
}
$email = filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL);
if ($email === false) json_out(['error' => 'A valid email and password are required'], 422);

$stmt = db()->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user || !password_verify($password, $user['password_hash'])) {
    json_out(['error' => 'Email or password is incorrect'], 401);
}

start_api_session();
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
unset($user['password_hash']);
json_out(['user' => $user]);
