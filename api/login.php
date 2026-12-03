<?php
// Load a shared PHP dependency.
require __DIR__ . '/_auth.php';
// Load a shared PHP dependency.
require __DIR__ . '/_rules.php';

// Create or update a value used by this operation.
$method = require_method('GET', 'POST', 'DELETE');

// Check whether this condition is true.
if ($method === 'GET') {
    // Send the JSON response.
    json_out(['user' => require_auth()]);
}

// Check whether this condition is true.
if ($method === 'DELETE') {
    // Execute this PHP statement as part of the operation.
    start_api_session();
    // Create or update a value used by this operation.
    $_SESSION = [];
    // Check whether this condition is true.
    if (ini_get('session.use_cookies')) {
        // Create or update a value used by this operation.
        $params = session_get_cookie_params();
        // Manage the session.
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    // Manage the session.
    session_destroy();
    // Send the JSON response.
    json_out(['ok' => true]);
}

// Create or update a value used by this operation.
$input = json_in();
// Create or update a value used by this operation.
$emailInput = $input['email'] ?? null;
// Create or update a value used by this operation.
$password = $input['password'] ?? null;
// Check whether this condition is true.
if (!is_string($emailInput) || !is_string($password) || $password === '') {
    // Send the JSON response.
    json_out(['error' => 'A valid email and password are required'], 422);
}
// Create or update a value used by this operation.
$email = filter_var(trim($emailInput), FILTER_VALIDATE_EMAIL);
// Check whether this condition is true.
if ($email === false) json_out(['error' => 'A valid email and password are required'], 422);

// Create or update a value used by this operation.
$stmt = db()->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?');
// Create or update a value used by this operation.
$stmt->execute([$email]);
// Create or update a value used by this operation.
$user = $stmt->fetch();
// Check whether this condition is true.
if (!$user || !password_verify($password, $user['password_hash'])) {
    // Send the JSON response.
    json_out(['error' => 'Email or password is incorrect'], 401);
}

// Execute this PHP statement as part of the operation.
start_api_session();
// Manage the session.
session_regenerate_id(true);
// Create or update a value used by this operation.
$_SESSION['user_id'] = (int)$user['id'];
// Execute this PHP statement as part of the operation.
unset($user['password_hash']);
// Send the JSON response.
json_out(['user' => $user]);


