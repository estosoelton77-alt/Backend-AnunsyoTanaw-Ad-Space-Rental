<?php
// Load a shared PHP dependency.
require __DIR__ . '/_auth.php';
// Load a shared PHP dependency.
require __DIR__ . '/_rules.php';

// Create or update a value used by this operation.
$user = require_auth();
// Create or update a value used by this operation.
$method = require_method('GET', 'POST', 'PUT', 'DELETE');
// Create or update a value used by this operation.
$pdo = db();
// Create or update a value used by this operation.
$id = isset($_GET['id']) ? positive_id($_GET['id'], 'id') : null;

// Select behavior based on the request method or value.
// Select a request-specific operation.
switch ($method) {
    // Handle this switch branch.
    case 'GET':
        // Create or update a value used by this operation.
        $status = isset($_GET['status'])
            // Execute this PHP statement as part of the operation.
            ? valid_enum($_GET['status'], ['available', 'occupied', 'maintenance'], 'status')
            // Execute this PHP statement as part of the operation.
            : null;
        // Check whether this condition is true.
        if ($id !== null) {
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT id, location, size, monthly_rate, status FROM ad_spaces WHERE id = ?');
            // Create or update a value used by this operation.
            $stmt->execute([$id]);
            // Create or update a value used by this operation.
            $space = $stmt->fetch();
            // Check whether this condition is true.
            if (!$space) json_out(['error' => 'Ad space not found'], 404);
            // Send the JSON response.
            json_out($space);
        }
        // Check whether this condition is true.
        if ($status !== null) {
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT id, location, size, monthly_rate, status FROM ad_spaces WHERE status = ? ORDER BY id');
            // Create or update a value used by this operation.
            $stmt->execute([$status]);
            // Send the JSON response.
            json_out($stmt->fetchAll());
        }
        // Send the JSON response.
        json_out($pdo->query('SELECT id, location, size, monthly_rate, status FROM ad_spaces ORDER BY id')->fetchAll());

    // Handle this switch branch.
    case 'POST':
        // Load a shared PHP dependency.
        require_role('sales_staff');
        // Create or update a value used by this operation.
        $input = json_in();
        // Create or update a value used by this operation.
        $location = required_text($input, 'location', 200);
        // Create or update a value used by this operation.
        $size = required_text($input, 'size', 100);
        // Create or update a value used by this operation.
        $rate = cents_to_money(money_to_cents($input['monthly_rate'] ?? null, 'monthly_rate'));
        // Create or update a value used by this operation.
        $status = valid_enum($input['status'] ?? 'available', ['available', 'occupied', 'maintenance'], 'status');
        // Create or update a value used by this operation.
        $stmt = $pdo->prepare('INSERT INTO ad_spaces (location, size, monthly_rate, status) VALUES (?, ?, ?, ?)');
        // Create or update a value used by this operation.
        $stmt->execute([$location, $size, $rate, $status]);
        // Send the JSON response.
        json_out([
            // Execute this PHP statement as part of the operation.
            'id' => (int)$pdo->lastInsertId(),
            // Execute this PHP statement as part of the operation.
            'location' => $location,
            // Execute this PHP statement as part of the operation.
            'size' => $size,
            // Execute this PHP statement as part of the operation.
            'monthly_rate' => $rate,
            // Execute this PHP statement as part of the operation.
            'status' => $status,
        // Execute this PHP statement as part of the operation.
        ], 201);

    // Handle this switch branch.
    case 'PUT':
        // Load a shared PHP dependency.
        require_role('sales_staff');
        // Check whether this condition is true.
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        // Create or update a value used by this operation.
        $input = json_in();
        // Create or update a value used by this operation.
        $stmt = $pdo->prepare('SELECT id FROM ad_spaces WHERE id = ?');
        // Create or update a value used by this operation.
        $stmt->execute([$id]);
        // Check whether this condition is true.
        if (!$stmt->fetch()) json_out(['error' => 'Ad space not found'], 404);

        // Create or update a value used by this operation.
        $updates = [];
        // Create or update a value used by this operation.
        $values = [];
        // Check whether this condition is true.
        if (array_key_exists('location', $input)) {
            // Create or update a value used by this operation.
            $updates[] = 'location = ?';
            // Create or update a value used by this operation.
            $values[] = required_text($input, 'location', 200);
        }
        // Check whether this condition is true.
        if (array_key_exists('size', $input)) {
            // Create or update a value used by this operation.
            $updates[] = 'size = ?';
            // Create or update a value used by this operation.
            $values[] = required_text($input, 'size', 100);
        }
        // Check whether this condition is true.
        if (array_key_exists('monthly_rate', $input)) {
            // Create or update a value used by this operation.
            $updates[] = 'monthly_rate = ?';
            // Create or update a value used by this operation.
            $values[] = cents_to_money(money_to_cents($input['monthly_rate'], 'monthly_rate'));
        }
        // Check whether this condition is true.
        if (array_key_exists('status', $input)) {
            // Create or update a value used by this operation.
            $updates[] = 'status = ?';
            // Create or update a value used by this operation.
            $values[] = valid_enum($input['status'], ['available', 'occupied', 'maintenance'], 'status');
        }
        // Check whether this condition is true.
        if (!$updates) json_out(['error' => 'Provide at least one field to update'], 422);
        // Create or update a value used by this operation.
        $values[] = $id;
        // Create or update a value used by this operation.
        $pdo->prepare('UPDATE ad_spaces SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($values);
        // Send the JSON response.
        json_out(['ok' => true]);

    // Handle this switch branch.
    case 'DELETE':
        // Load a shared PHP dependency.
        require_role('sales_staff');
        // Check whether this condition is true.
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        // Create or update a value used by this operation.
        $pdo->beginTransaction();
        // Start an operation that may raise an exception.
        // Attempt this operation.
        try {
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT id FROM ad_spaces WHERE id = ? FOR UPDATE');
            // Create or update a value used by this operation.
            $stmt->execute([$id]);
            // Check whether this condition is true.
            if (!$stmt->fetch()) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Ad space not found'], 404);
            }
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE ad_space_id = ?');
            // Create or update a value used by this operation.
            $stmt->execute([$id]);
            // Check whether this condition is true.
            if ((int)$stmt->fetchColumn() > 0) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Cannot delete an ad space that has bookings'], 409);
            }
            // Create or update a value used by this operation.
            $pdo->prepare('DELETE FROM ad_spaces WHERE id = ?')->execute([$id]);
            // Create or update a value used by this operation.
            $pdo->commit();
            // Send the JSON response.
            json_out(['ok' => true]);
        // Execute this PHP statement as part of the operation.
        } catch (Throwable $e) {
            // Check whether this condition is true.
            if ($pdo->inTransaction()) $pdo->rollBack();
            // Execute this PHP statement as part of the operation.
            throw $e;
        }
}


