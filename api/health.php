<?php
// Quick check: open /api/health.php in the browser. "db": "ok" means PHP can reach your database.
// Load a shared PHP dependency.
require __DIR__ . '/_db.php';
// Start an operation that may raise an exception.
// Attempt this operation.
try { db()->query('SELECT 1'); $db = 'ok'; } catch (Throwable $e) { error_log($e->getMessage()); $db = 'error'; }
// Send the JSON response.
json_out(['api' => 'ok', 'db' => $db, 'php' => PHP_VERSION, 'time' => date('c')]);


