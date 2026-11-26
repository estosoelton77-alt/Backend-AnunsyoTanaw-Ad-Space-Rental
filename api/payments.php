<?php
require __DIR__ . '/_auth.php';
require __DIR__ . '/_rules.php';

$user = require_auth();
$method = require_method('GET', 'POST', 'PUT', 'DELETE');
$pdo = db();
$id = isset($_GET['id']) ? positive_id($_GET['id'], 'id') : null;

switch ($method) {
    case 'GET':
        $sql = 'SELECT p.id, p.booking_id, p.amount, p.paid_at, p.payment_method
                FROM payments p JOIN bookings b ON b.id = p.booking_id';
        $values = [];
        if ($user['role'] === 'advertiser') {
            $sql .= ' WHERE b.advertiser_id = ?';
            $values[] = (int)$user['id'];
        } elseif ($id !== null) {
            $sql .= ' WHERE p.id = ?';
            $values[] = $id;
        }
        $sql .= ' ORDER BY p.paid_at DESC, p.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        $rows = $stmt->fetchAll();
        if ($id !== null && $user['role'] === 'advertiser') {
            $rows = array_values(array_filter($rows, static function (array $row) use ($id): bool {
                return (int)$row['id'] === $id;
            }));
        }
        if ($id !== null && !$rows) json_out(['error' => 'Payment not found'], 404);
        json_out($id !== null ? $rows[0] : $rows);

    case 'POST':
        require_role('sales_staff');
        $input = json_in();
        $bookingId = positive_id($input['booking_id'] ?? null, 'booking_id');
        $amountCents = money_to_cents($input['amount'] ?? null, 'amount');
        if ($amountCents === 0) json_out(['error' => 'amount must be greater than zero'], 422);
        $method = valid_enum($input['payment_method'] ?? null, ['cash', 'bank_transfer', 'gcash', 'other'], 'payment_method');
        $paidAt = isset($input['paid_at']) ? $input['paid_at'] : date('Y-m-d H:i:s');
        if (!is_string($paidAt)) json_out(['error' => 'paid_at must use YYYY-MM-DD HH:MM:SS format'], 422);
        $paidDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $paidAt);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $paidDate === false ||
            ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
            $paidDate->format('Y-m-d H:i:s') !== $paidAt
        ) {
            json_out(['error' => 'paid_at must use a valid YYYY-MM-DD HH:MM:SS date and time'], 422);
        }

        $amount = cents_to_money($amountCents);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT status FROM bookings WHERE id = ? FOR UPDATE');
            $stmt->execute([$bookingId]);
            $bookingStatus = $stmt->fetchColumn();
            if ($bookingStatus === false) {
                $pdo->rollBack();
                json_out(['error' => 'Booking not found'], 404);
            }
            if ($bookingStatus === 'cancelled') {
                $pdo->rollBack();
                json_out(['error' => 'Cannot record a payment for a cancelled booking'], 409);
            }
            $stmt = $pdo->prepare('INSERT INTO payments (booking_id, amount, paid_at, payment_method) VALUES (?, ?, ?, ?)');
            $stmt->execute([$bookingId, $amount, $paidAt, $method]);
            $paymentId = (int)$pdo->lastInsertId();
            $pdo->commit();
            json_out([
                'id' => $paymentId,
                'booking_id' => $bookingId,
                'amount' => $amount,
                'paid_at' => $paidAt,
                'payment_method' => $method,
            ], 201);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

    case 'PUT':
        require_role('sales_staff');
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        $input = json_in();
        $stmt = $pdo->prepare('SELECT id FROM payments WHERE id = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) json_out(['error' => 'Payment not found'], 404);

        $updates = [];
        $values = [];
        if (array_key_exists('amount', $input)) {
            $cents = money_to_cents($input['amount'], 'amount');
            if ($cents === 0) json_out(['error' => 'amount must be greater than zero'], 422);
            $updates[] = 'amount = ?';
            $values[] = cents_to_money($cents);
        }
        if (array_key_exists('paid_at', $input)) {
            if (!is_string($input['paid_at'])) json_out(['error' => 'paid_at must use YYYY-MM-DD HH:MM:SS format'], 422);
            $paidDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $input['paid_at']);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $paidDate === false ||
                ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
                $paidDate->format('Y-m-d H:i:s') !== $input['paid_at']
            ) {
                json_out(['error' => 'paid_at must use a valid YYYY-MM-DD HH:MM:SS date and time'], 422);
            }
            $updates[] = 'paid_at = ?';
            $values[] = $input['paid_at'];
        }
        if (array_key_exists('payment_method', $input)) {
            $updates[] = 'payment_method = ?';
            $values[] = valid_enum($input['payment_method'], ['cash', 'bank_transfer', 'gcash', 'other'], 'payment_method');
        }
        if (!$updates) json_out(['error' => 'Provide at least one field to update'], 422);
        $values[] = $id;
        $pdo->prepare('UPDATE payments SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($values);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('sales_staff');
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        $stmt = $pdo->prepare('DELETE FROM payments WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) json_out(['error' => 'Payment not found'], 404);
        json_out(['ok' => true]);
}
