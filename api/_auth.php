<?php
declare(strict_types=1);

// Load a shared PHP dependency.
require_once __DIR__ . '/_db.php';

// Define a reusable helper.
function start_api_session(): void {
    // Check whether this condition is true.
    if (session_status() === PHP_SESSION_ACTIVE) return;
    // Manage the session.
    session_set_cookie_params([
        // Execute this PHP statement as part of the operation.
        'lifetime' => 0,
        // Execute this PHP statement as part of the operation.
        'path' => '/',
        // Execute this PHP statement as part of the operation.
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        // Execute this PHP statement as part of the operation.
        'httponly' => true,
        // Execute this PHP statement as part of the operation.
        'samesite' => 'Lax',
    // Execute this PHP statement as part of the operation.
    ]);
    // Manage the session.
    session_start();
}

// Define a reusable helper.
function current_user(): ?array {
    // Execute this PHP statement as part of the operation.
    start_api_session();
    // Create or update a value used by this operation.
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    // Check whether this condition is true.
    if (!$userId) return null;

    // Create or update a value used by this operation.
    $stmt = db()->prepare('SELECT id, full_name, email, role FROM users WHERE id = ?');
    // Create or update a value used by this operation.
    $stmt->execute([$userId]);
    // Create or update a value used by this operation.
    $user = $stmt->fetch();
    // Return the computed value to the caller.
    // Return the computed value.
    return $user ?: null;
}

// Define a reusable helper.
function require_auth(): array {
    // Create or update a value used by this operation.
    $user = current_user();
    // Check whether this condition is true.
    if ($user === null) json_out(['error' => 'Authentication required'], 401);
    // Return the computed value to the caller.
    // Return the computed value.
    return $user;
}

// Define a reusable helper.
function require_role(string ...$roles): array {
    // Create or update a value used by this operation.
    $user = require_auth();
    // Check whether this condition is true.
    if (!in_array($user['role'], $roles, true)) {
        // Send the JSON response.
        json_out(['error' => 'You do not have permission to perform this action'], 403);
    }
    // Return the computed value to the caller.
    // Return the computed value.
    return $user;
}


