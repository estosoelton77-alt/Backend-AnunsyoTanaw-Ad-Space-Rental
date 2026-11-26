<?php
require __DIR__ . '/_auth.php';
require __DIR__ . '/_rules.php';

$user = require_auth();
$method = require_method('GET', 'POST', 'PUT', 'DELETE');
$pdo = db();
$id = isset($_GET['id']) ? positive_id($_GET['id'], 'id') : null;

switch ($method) {
    case 'GET':
        $sql = 'SELECT b.id, b.advertiser_id, u.full_name AS advertiser_name, b.ad_space_id,
                       a.location AS ad_space_location, b.start_date, b.end_date, b.fee,
                       b.status, b.created_at
                FROM bookings b
                JOIN users u ON u.id = b.advertiser_id
                JOIN ad_spaces a ON a.id = b.ad_space_id';
        $values = [];
        if ($user['role'] === 'advertiser') {
            $sql .= ' WHERE b.advertiser_id = ?';
            $values[] = (int)$user['id'];
        } elseif ($id !== null) {
            $sql .= ' WHERE b.id = ?';
            $values[] = $id;
        }
        $sql .= ' ORDER BY b.start_date DESC, b.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $rows = $stmt->fetchAll();
        if ($id !== null && $user['role'] === 'advertiser') {
            $rows = array_values(array_filter($rows, static function (array $row) use ($id): bool {
                return (int)$row['id'] === $id;
            }));
        }
        if ($id !== null && !$rows) json_out(['error' => 'Booking not found'], 404);
        json_out($id !== null ? $rows[0] : $rows);

    case 'POST':
        require_role('advertiser');
        $input = json_in();
        $spaceId = positive_id($input['ad_space_id'] ?? null, 'ad_space_id');
        $start = iso_date($input['start_date'] ?? null, 'start_date');
        $end = iso_date($input['end_date'] ?? null, 'end_date');
        validate_booking_period($start, $end);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT monthly_rate, status FROM ad_spaces WHERE id = ? FOR UPDATE');
            $stmt->execute([$spaceId]);
            $space = $stmt->fetch();
            if (!$space) {
                $pdo->rollBack();
                json_out(['error' => 'Ad space not found'], 404);
            }
            if ($space['status'] !== 'available') {
                $pdo->rollBack();
                json_out(['error' => 'This ad space is not available for booking'], 409);
            }
            $overlap = $pdo->prepare(
                "SELECT id FROM bookings
                 WHERE ad_space_id = ? AND status IN ('requested', 'confirmed')
                   AND start_date <= ? AND end_date >= ? LIMIT 1"
            );
            $overlap->execute([$spaceId, $end->format('Y-m-d'), $start->format('Y-m-d')]);
            if ($overlap->fetch()) {
                $pdo->rollBack();
                json_out(['error' => 'Booking dates overlap an existing booking for this ad space'], 409);
            }

            $monthlyRateCents = money_to_cents($space['monthly_rate'], 'monthly_rate');
            $feeCents = $monthlyRateCents * booking_month_count($start, $end);
            if ($feeCents > 9999999999) {
                $pdo->rollBack();
                json_out(['error' => 'The booking fee exceeds the supported amount'], 422);
            }
            $fee = cents_to_money($feeCents);
            $stmt = $pdo->prepare(
                "INSERT INTO bookings (advertiser_id, ad_space_id, start_date, end_date, fee, status)
                 VALUES (?, ?, ?, ?, ?, 'requested')"
            );
            $stmt->execute([
                (int)$user['id'],
                $spaceId,
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
                $fee,
            ]);
            $bookingId = (int)$pdo->lastInsertId();
            $pdo->commit();
            json_out([
                'id' => $bookingId,
                'advertiser_id' => (int)$user['id'],
                'ad_space_id' => $spaceId,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'fee' => $fee,
                'status' => 'requested',
            ], 201);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

    case 'PUT':
        require_role('sales_staff');
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        $input = json_in();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT ad_space_id, start_date, end_date, status FROM bookings WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $booking = $stmt->fetch();
            if (!$booking) {
                $pdo->rollBack();
                json_out(['error' => 'Booking not found'], 404);
            }

            $spaceId = array_key_exists('ad_space_id', $input)
                ? positive_id($input['ad_space_id'], 'ad_space_id')
                : (int)$booking['ad_space_id'];
            $start = array_key_exists('start_date', $input)
                ? iso_date($input['start_date'], 'start_date')
                : iso_date($booking['start_date'], 'start_date');
            $end = array_key_exists('end_date', $input)
                ? iso_date($input['end_date'], 'end_date')
                : iso_date($booking['end_date'], 'end_date');
            $status = array_key_exists('status', $input)
                ? valid_enum($input['status'], ['requested', 'confirmed', 'cancelled'], 'status')
                : $booking['status'];
            validate_booking_period($start, $end);

            $stmt = $pdo->prepare('SELECT monthly_rate, status FROM ad_spaces WHERE id = ? FOR UPDATE');
            $stmt->execute([$spaceId]);
            $space = $stmt->fetch();
            if (!$space) {
                $pdo->rollBack();
                json_out(['error' => 'Ad space not found'], 404);
            }
            if ($status !== 'cancelled' && $space['status'] !== 'available') {
                $pdo->rollBack();
                json_out(['error' => 'This ad space is not available for booking'], 409);
            }
            if ($status !== 'cancelled') {
                $overlap = $pdo->prepare(
                    "SELECT id FROM bookings
                     WHERE ad_space_id = ? AND id <> ? AND status IN ('requested', 'confirmed')
                       AND start_date <= ? AND end_date >= ? LIMIT 1"
                );
                $overlap->execute([$spaceId, $id, $end->format('Y-m-d'), $start->format('Y-m-d')]);
                if ($overlap->fetch()) {
                    $pdo->rollBack();
                    json_out(['error' => 'Booking dates overlap an existing booking for this ad space'], 409);
                }
            }

            $feeCents = money_to_cents($space['monthly_rate'], 'monthly_rate') * booking_month_count($start, $end);
            if ($feeCents > 9999999999) {
                $pdo->rollBack();
                json_out(['error' => 'The booking fee exceeds the supported amount'], 422);
            }
            $fee = cents_to_money($feeCents);
            $stmt = $pdo->prepare(
                'UPDATE bookings SET ad_space_id = ?, start_date = ?, end_date = ?, fee = ?, status = ? WHERE id = ?'
            );
            $stmt->execute([$spaceId, $start->format('Y-m-d'), $end->format('Y-m-d'), $fee, $status, $id]);
            $pdo->commit();
            json_out(['ok' => true, 'fee' => $fee, 'status' => $status]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

    case 'DELETE':
        require_role('sales_staff');
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id FROM bookings WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                $pdo->rollBack();
                json_out(['error' => 'Booking not found'], 404);
            }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE booking_id = ?');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $pdo->rollBack();
                json_out(['error' => 'Cannot delete a booking that has payments'], 409);
            }
            $pdo->prepare('DELETE FROM bookings WHERE id = ?')->execute([$id]);
            $pdo->commit();
            json_out(['ok' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
}
