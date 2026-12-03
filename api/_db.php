<?php
declare(strict_types=1);

// Define a reusable helper.
function load_config(): array {
    // Create or update a value used by this operation.
    $server = __DIR__ . '/../../config.php';
    // Check whether this condition is true.
    if (is_file($server)) return require $server;
    // Create or update a value used by this operation.
    $local = __DIR__ . '/config.local.php';
    // Check whether this condition is true.
    if (is_file($local)) return require $local;
    // Send the JSON response.
    json_out(['error' => 'No database config. Copy api/config.local.example.php to api/config.local.php'], 500);
}

// Define a reusable helper.
function db(): PDO {
    // Execute this PHP statement as part of the operation.
    static $pdo = null;
    // Check whether this condition is true.
    if ($pdo instanceof PDO) return $pdo;
    // Create or update a value used by this operation.
    $c = load_config();
    // Create or update a value used by this operation.
    $pdo = new PDO(
        // Execute this PHP statement as part of the operation.
        "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
        // Create or update a value used by this operation.
        $c['db_user'],
        // Create or update a value used by this operation.
        $c['db_pass'],
        // Execute this PHP statement as part of the operation.
        [
            // Execute this PHP statement as part of the operation.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Execute this PHP statement as part of the operation.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Execute this PHP statement as part of the operation.
            PDO::ATTR_EMULATE_PREPARES => false,
        // Execute this PHP statement as part of the operation.
        ]
    // Execute this PHP statement as part of the operation.
    );
    // Return the computed value to the caller.
    // Return the computed value.
    return $pdo;
}

// Define a reusable helper.
function json_out($data, int $status = 200): never {
    // Execute this PHP statement as part of the operation.
    http_response_code($status);
    // Set an HTTP response header.
    header('Content-Type: application/json; charset=utf-8');
    // Write output directly to the response.
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    // Execute this PHP statement as part of the operation.
    exit;
}

// Define a reusable helper.
function json_in(): array {
    // Create or update a value used by this operation.
    $decoded = json_decode(file_get_contents('php://input') ?: '');
    // Check whether this condition is true.
    if (!is_object($decoded)) {
        // Send the JSON response.
        json_out(['error' => 'Request body must be a JSON object'], 400);
    }
    // Return the computed value to the caller.
    // Return the computed value.
    return get_object_vars($decoded);
}

// Configure the final handler for uncaught PHP exceptions.
set_exception_handler(function (Throwable $e): void {
    // Write error details to the PHP log.
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    // Send the JSON response.
    json_out(['error' => 'Server error'], 500);
});


