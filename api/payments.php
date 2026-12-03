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
        $sql = 'SELECT p.id, p.booking_id, p.amount, p.paid_at, p.payment_method
                FROM payments p JOIN bookings b ON b.id = p.booking_id';
        // Create or update a value used by this operation.
        $values = [];
        // Check whether this condition is true.
        if ($user['role'] === 'advertiser') {
            // Create or update a value used by this operation.
            $sql .= ' WHERE b.advertiser_id = ?';
            // Create or update a value used by this operation.
            $values[] = (int)$user['id'];
        // Execute this PHP statement as part of the operation.
        } elseif ($id !== null) {
            // Create or update a value used by this operation.
            $sql .= ' WHERE p.id = ?';
            // Create or update a value used by this operation.
            $values[] = $id;
        }
        // Create or update a value used by this operation.
        $sql .= ' ORDER BY p.paid_at DESC, p.id DESC';
        // Create or update a value used by this operation.
        $stmt = $pdo->prepare($sql);
        // Create or update a value used by this operation.
        $stmt->execute($values);
        // Create or update a value used by this operation.
        $rows = $stmt->fetchAll();
        // Check whether this condition is true.
        if ($id !== null && $user['role'] === 'advertiser') {
            // Create or update a value used by this operation.
            $rows = array_values(array_filter($rows, static function (array $row) use ($id): bool {
                // Return the computed value to the caller.
                // Return the computed value.
                return (int)$row['id'] === $id;
            // Execute this PHP statement as part of the operation.
            }));
        }
        // Check whether this condition is true.
        if ($id !== null && !$rows) json_out(['error' => 'Payment not found'], 404);
        // Send the JSON response.
        json_out($id !== null ? $rows[0] : $rows);

    // Handle this switch branch.
    case 'POST':
        // Load a shared PHP dependency.
        require_role('sales_staff');
        // Create or update a value used by this operation.
        $input = json_in();
        // Create or update a value used by this operation.
        $bookingId = positive_id($input['booking_id'] ?? null, 'booking_id');
        // Create or update a value used by this operation.
        $amountCents = money_to_cents($input['amount'] ?? null, 'amount');
        // Check whether this condition is true.
        if ($amountCents === 0) json_out(['error' => 'amount must be greater than zero'], 422);
        // Create or update a value used by this operation.
        $method = valid_enum($input['payment_method'] ?? null, ['cash', 'bank_transfer', 'gcash', 'other'], 'payment_method');
        // Create or update a value used by this operation.
        $paidAt = isset($input['paid_at']) ? $input['paid_at'] : date('Y-m-d H:i:s');
        // Check whether this condition is true.
        if (!is_string($paidAt)) json_out(['error' => 'paid_at must use YYYY-MM-DD HH:MM:SS format'], 422);
        // Create or update a value used by this operation.
        $paidDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $paidAt);
        // Create or update a value used by this operation.
        $dateErrors = DateTimeImmutable::getLastErrors();
        // Check whether this condition is true.
        if (
            // Create or update a value used by this operation.
            $paidDate === false ||
            // Execute this PHP statement as part of the operation.
            ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
            // Create or update a value used by this operation.
            $paidDate->format('Y-m-d H:i:s') !== $paidAt
        // Execute this PHP statement as part of the operation.
        ) {
            // Send the JSON response.
            json_out(['error' => 'paid_at must use a valid YYYY-MM-DD HH:MM:SS date and time'], 422);
        }

        // Create or update a value used by this operation.
        $amount = cents_to_money($amountCents);
        // Create or update a value used by this operation.
        $pdo->beginTransaction();
        // Start an operation that may raise an exception.
        // Attempt this operation.
        try {
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT status FROM bookings WHERE id = ? FOR UPDATE');
            // Create or update a value used by this operation.
            $stmt->execute([$bookingId]);
            // Create or update a value used by this operation.
            $bookingStatus = $stmt->fetchColumn();
            // Check whether this condition is true.
            if ($bookingStatus === false) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Booking not found'], 404);
            }
            // Check whether this condition is true.
            if ($bookingStatus === 'cancelled') {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Cannot record a payment for a cancelled booking'], 409);
            }
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('INSERT INTO payments (booking_id, amount, paid_at, payment_method) VALUES (?, ?, ?, ?)');
            // Create or update a value used by this operation.
            $stmt->execute([$bookingId, $amount, $paidAt, $method]);
            // Create or update a value used by this operation.
            $paymentId = (int)$pdo->lastInsertId();
            // Create or update a value used by this operation.
            $pdo->commit();
            // Send the JSON response.
            json_out([
                // Execute this PHP statement as part of the operation.
                'id' => $paymentId,
                // Execute this PHP statement as part of the operation.
                'booking_id' => $bookingId,
                // Execute this PHP statement as part of the operation.
                'amount' => $amount,
                // Execute this PHP statement as part of the operation.
                'paid_at' => $paidAt,
                // Execute this PHP statement as part of the operation.
                'payment_method' => $method,
            // Execute this PHP statement as part of the operation.
            ], 201);
        // Execute this PHP statement as part of the operation.
        } catch (Throwable $e) {
            // Check whether this condition is true.
            if ($pdo->inTransaction()) $pdo->rollBack();
            // Execute this PHP statement as part of the operation.
            throw $e;
        }

    // Handle this switch branch.
    case 'PUT':
        // Load a shared PHP dependency.
        require_role('sales_staff');
        // Check whether this condition is true.
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        // Create or update a value used by this operation.
        $input = json_in();
        // Create or update a value used by this operation.
        $stmt = $pdo->prepare('SELECT id FROM payments WHERE id = ?');
        // Create or update a value used by this operation.
        $stmt->execute([$id]);
        // Check whether this condition is true.
        if (!$stmt->fetch()) json_out(['error' => 'Payment not found'], 404);

        // Create or update a value used by this operation.
        $updates = [];
        // Create or update a value used by this operation.
        $values = [];
        // Check whether this condition is true.
        if (array_key_exists('amount', $input)) {
            // Create or update a value used by this operation.
            $cents = money_to_cents($input['amount'], 'amount');
            // Check whether this condition is true.
            if ($cents === 0) json_out(['error' => 'amount must be greater than zero'], 422);
            // Create or update a value used by this operation.
            $updates[] = 'amount = ?';
            // Create or update a value used by this operation.
            $values[] = cents_to_money($cents);
        }
        // Check whether this condition is true.
        if (array_key_exists('paid_at', $input)) {
            // Check whether this condition is true.
            if (!is_string($input['paid_at'])) json_out(['error' => 'paid_at must use YYYY-MM-DD HH:MM:SS format'], 422);
            // Create or update a value used by this operation.
            $paidDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $input['paid_at']);
            // Create or update a value used by this operation.
            $dateErrors = DateTimeImmutable::getLastErrors();
            // Check whether this condition is true.
            if (
                // Create or update a value used by this operation.
                $paidDate === false ||
                // Execute this PHP statement as part of the operation.
                ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
                // Create or update a value used by this operation.
                $paidDate->format('Y-m-d H:i:s') !== $input['paid_at']
            // Execute this PHP statement as part of the operation.
            ) {
                // Send the JSON response.
                json_out(['error' => 'paid_at must use a valid YYYY-MM-DD HH:MM:SS date and time'], 422);
            }
            // Create or update a value used by this operation.
            $updates[] = 'paid_at = ?';
            // Create or update a value used by this operation.
            $values[] = $input['paid_at'];
        }
        // Check whether this condition is true.
        if (array_key_exists('payment_method', $input)) {
            // Create or update a value used by this operation.
            $updates[] = 'payment_method = ?';
            // Create or update a value used by this operation.
            $values[] = valid_enum($input['payment_method'], ['cash', 'bank_transfer', 'gcash', 'other'], 'payment_method');
        }
        // Check whether this condition is true.
        if (!$updates) json_out(['error' => 'Provide at least one field to update'], 422);
        // Create or update a value used by this operation.
        $values[] = $id;
        // Create or update a value used by this operation.
        $pdo->prepare('UPDATE payments SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($values);
        // Send the JSON response.
        json_out(['ok' => true]);

    // Handle this switch branch.
    case 'DELETE':
        // Load a shared PHP dependency.
        require_role('sales_staff');
        // Check whether this condition is true.
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        // Create or update a value used by this operation.
        $stmt = $pdo->prepare('DELETE FROM payments WHERE id = ?');
        // Create or update a value used by this operation.
        $stmt->execute([$id]);
        // Check whether this condition is true.
        if ($stmt->rowCount() === 0) json_out(['error' => 'Payment not found'], 404);
        // Send the JSON response.
        json_out(['ok' => true]);
}


