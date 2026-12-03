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
        $sql = 'SELECT b.id, b.advertiser_id, u.full_name AS advertiser_name, b.ad_space_id,
                       a.location AS ad_space_location, b.start_date, b.end_date, b.fee,
                       b.status, b.created_at
                FROM bookings b
                JOIN users u ON u.id = b.advertiser_id
                JOIN ad_spaces a ON a.id = b.ad_space_id';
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
            $sql .= ' WHERE b.id = ?';
            // Create or update a value used by this operation.
            $values[] = $id;
        }
        // Create or update a value used by this operation.
        $sql .= ' ORDER BY b.start_date DESC, b.id DESC';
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
        if ($id !== null && !$rows) json_out(['error' => 'Booking not found'], 404);
        // Send the JSON response.
        json_out($id !== null ? $rows[0] : $rows);

    // Handle this switch branch.
    case 'POST':
        // Load a shared PHP dependency.
        require_role('advertiser');
        // Create or update a value used by this operation.
        $input = json_in();
        // Create or update a value used by this operation.
        $spaceId = positive_id($input['ad_space_id'] ?? null, 'ad_space_id');
        // Create or update a value used by this operation.
        $start = iso_date($input['start_date'] ?? null, 'start_date');
        // Create or update a value used by this operation.
        $end = iso_date($input['end_date'] ?? null, 'end_date');
        // Execute this PHP statement as part of the operation.
        validate_booking_period($start, $end);

        // Create or update a value used by this operation.
        $pdo->beginTransaction();
        // Start an operation that may raise an exception.
        // Attempt this operation.
        try {
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT monthly_rate, status FROM ad_spaces WHERE id = ? FOR UPDATE');
            // Create or update a value used by this operation.
            $stmt->execute([$spaceId]);
            // Create or update a value used by this operation.
            $space = $stmt->fetch();
            // Check whether this condition is true.
            if (!$space) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Ad space not found'], 404);
            }
            // Check whether this condition is true.
            if ($space['status'] !== 'available') {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'This ad space is not available for booking'], 409);
            }
            // Create or update a value used by this operation.
            $overlap = $pdo->prepare(
                // Execute this PHP statement as part of the operation.
                "SELECT id FROM bookings
                 WHERE ad_space_id = ? AND status IN ('requested', 'confirmed')
                   AND start_date <= ? AND end_date >= ? LIMIT 1"
            // Execute this PHP statement as part of the operation.
            );
            // Create or update a value used by this operation.
            $overlap->execute([$spaceId, $end->format('Y-m-d'), $start->format('Y-m-d')]);
            // Check whether this condition is true.
            if ($overlap->fetch()) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Booking dates overlap an existing booking for this ad space'], 409);
            }

            // Create or update a value used by this operation.
            $monthlyRateCents = money_to_cents($space['monthly_rate'], 'monthly_rate');
            // Create or update a value used by this operation.
            $feeCents = $monthlyRateCents * booking_month_count($start, $end);
            // Check whether this condition is true.
            if ($feeCents > 9999999999) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'The booking fee exceeds the supported amount'], 422);
            }
            // Create or update a value used by this operation.
            $fee = cents_to_money($feeCents);
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare(
                // Execute this PHP statement as part of the operation.
                "INSERT INTO bookings (advertiser_id, ad_space_id, start_date, end_date, fee, status)
                 VALUES (?, ?, ?, ?, ?, 'requested')"
            // Execute this PHP statement as part of the operation.
            );
            // Create or update a value used by this operation.
            $stmt->execute([
                // Execute this PHP statement as part of the operation.
                (int)$user['id'],
                // Create or update a value used by this operation.
                $spaceId,
                // Create or update a value used by this operation.
                $start->format('Y-m-d'),
                // Create or update a value used by this operation.
                $end->format('Y-m-d'),
                // Create or update a value used by this operation.
                $fee,
            // Execute this PHP statement as part of the operation.
            ]);
            // Create or update a value used by this operation.
            $bookingId = (int)$pdo->lastInsertId();
            // Create or update a value used by this operation.
            $pdo->commit();
            // Send the JSON response.
            json_out([
                // Execute this PHP statement as part of the operation.
                'id' => $bookingId,
                // Execute this PHP statement as part of the operation.
                'advertiser_id' => (int)$user['id'],
                // Execute this PHP statement as part of the operation.
                'ad_space_id' => $spaceId,
                // Execute this PHP statement as part of the operation.
                'start_date' => $start->format('Y-m-d'),
                // Execute this PHP statement as part of the operation.
                'end_date' => $end->format('Y-m-d'),
                // Execute this PHP statement as part of the operation.
                'fee' => $fee,
                // Execute this PHP statement as part of the operation.
                'status' => 'requested',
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
        $pdo->beginTransaction();
        // Start an operation that may raise an exception.
        // Attempt this operation.
        try {
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT ad_space_id, start_date, end_date, status FROM bookings WHERE id = ? FOR UPDATE');
            // Create or update a value used by this operation.
            $stmt->execute([$id]);
            // Create or update a value used by this operation.
            $booking = $stmt->fetch();
            // Check whether this condition is true.
            if (!$booking) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Booking not found'], 404);
            }

            // Create or update a value used by this operation.
            $spaceId = array_key_exists('ad_space_id', $input)
                // Execute this PHP statement as part of the operation.
                ? positive_id($input['ad_space_id'], 'ad_space_id')
                // Execute this PHP statement as part of the operation.
                : (int)$booking['ad_space_id'];
            // Create or update a value used by this operation.
            $start = array_key_exists('start_date', $input)
                // Execute this PHP statement as part of the operation.
                ? iso_date($input['start_date'], 'start_date')
                // Execute this PHP statement as part of the operation.
                : iso_date($booking['start_date'], 'start_date');
            // Create or update a value used by this operation.
            $end = array_key_exists('end_date', $input)
                // Execute this PHP statement as part of the operation.
                ? iso_date($input['end_date'], 'end_date')
                // Execute this PHP statement as part of the operation.
                : iso_date($booking['end_date'], 'end_date');
            // Create or update a value used by this operation.
            $status = array_key_exists('status', $input)
                // Execute this PHP statement as part of the operation.
                ? valid_enum($input['status'], ['requested', 'confirmed', 'cancelled'], 'status')
                // Execute this PHP statement as part of the operation.
                : $booking['status'];
            // Execute this PHP statement as part of the operation.
            validate_booking_period($start, $end);

            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT monthly_rate, status FROM ad_spaces WHERE id = ? FOR UPDATE');
            // Create or update a value used by this operation.
            $stmt->execute([$spaceId]);
            // Create or update a value used by this operation.
            $space = $stmt->fetch();
            // Check whether this condition is true.
            if (!$space) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Ad space not found'], 404);
            }
            // Check whether this condition is true.
            if ($status !== 'cancelled' && $space['status'] !== 'available') {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'This ad space is not available for booking'], 409);
            }
            // Check whether this condition is true.
            if ($status !== 'cancelled') {
                // Create or update a value used by this operation.
                $overlap = $pdo->prepare(
                    // Execute this PHP statement as part of the operation.
                    "SELECT id FROM bookings
                     WHERE ad_space_id = ? AND id <> ? AND status IN ('requested', 'confirmed')
                       AND start_date <= ? AND end_date >= ? LIMIT 1"
                // Execute this PHP statement as part of the operation.
                );
                // Create or update a value used by this operation.
                $overlap->execute([$spaceId, $id, $end->format('Y-m-d'), $start->format('Y-m-d')]);
                // Check whether this condition is true.
                if ($overlap->fetch()) {
                    // Create or update a value used by this operation.
                    $pdo->rollBack();
                    // Send the JSON response.
                    json_out(['error' => 'Booking dates overlap an existing booking for this ad space'], 409);
                }
            }

            // Create or update a value used by this operation.
            $feeCents = money_to_cents($space['monthly_rate'], 'monthly_rate') * booking_month_count($start, $end);
            // Check whether this condition is true.
            if ($feeCents > 9999999999) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'The booking fee exceeds the supported amount'], 422);
            }
            // Create or update a value used by this operation.
            $fee = cents_to_money($feeCents);
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare(
                // Execute this PHP statement as part of the operation.
                'UPDATE bookings SET ad_space_id = ?, start_date = ?, end_date = ?, fee = ?, status = ? WHERE id = ?'
            // Execute this PHP statement as part of the operation.
            );
            // Create or update a value used by this operation.
            $stmt->execute([$spaceId, $start->format('Y-m-d'), $end->format('Y-m-d'), $fee, $status, $id]);
            // Create or update a value used by this operation.
            $pdo->commit();
            // Send the JSON response.
            json_out(['ok' => true, 'fee' => $fee, 'status' => $status]);
        // Execute this PHP statement as part of the operation.
        } catch (Throwable $e) {
            // Check whether this condition is true.
            if ($pdo->inTransaction()) $pdo->rollBack();
            // Execute this PHP statement as part of the operation.
            throw $e;
        }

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
            $stmt = $pdo->prepare('SELECT id FROM bookings WHERE id = ? FOR UPDATE');
            // Create or update a value used by this operation.
            $stmt->execute([$id]);
            // Check whether this condition is true.
            if (!$stmt->fetch()) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Booking not found'], 404);
            }
            // Create or update a value used by this operation.
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE booking_id = ?');
            // Create or update a value used by this operation.
            $stmt->execute([$id]);
            // Check whether this condition is true.
            if ((int)$stmt->fetchColumn() > 0) {
                // Create or update a value used by this operation.
                $pdo->rollBack();
                // Send the JSON response.
                json_out(['error' => 'Cannot delete a booking that has payments'], 409);
            }
            // Create or update a value used by this operation.
            $pdo->prepare('DELETE FROM bookings WHERE id = ?')->execute([$id]);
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


