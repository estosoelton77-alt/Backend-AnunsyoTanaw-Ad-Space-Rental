<?php
require __DIR__ . '/_auth.php';
require __DIR__ . '/_rules.php';

$user = require_auth();
$method = require_method('GET', 'POST', 'PUT', 'DELETE');
$pdo = db();
$id = isset($_GET['id']) ? positive_id($_GET['id'], 'id') : null;

switch ($method) {
    case 'GET':
        $status = isset($_GET['status'])
            ? valid_enum($_GET['status'], ['available', 'occupied', 'maintenance'], 'status')
            : null;
        if ($id !== null) {
            $stmt = $pdo->prepare('SELECT id, location, size, monthly_rate, status FROM ad_spaces WHERE id = ?');
            $stmt->execute([$id]);
            $space = $stmt->fetch();
            if (!$space) json_out(['error' => 'Ad space not found'], 404);
            json_out($space);
        }
        if ($status !== null) {
            $stmt = $pdo->prepare('SELECT id, location, size, monthly_rate, status FROM ad_spaces WHERE status = ? ORDER BY id');
            $stmt->execute([$status]);
            json_out($stmt->fetchAll());
        }
        json_out($pdo->query('SELECT id, location, size, monthly_rate, status FROM ad_spaces ORDER BY id')->fetchAll());

    case 'POST':
        require_role('sales_staff');
        $input = json_in();
        $location = required_text($input, 'location', 200);
        $size = required_text($input, 'size', 100);
        $rate = cents_to_money(money_to_cents($input['monthly_rate'] ?? null, 'monthly_rate'));
        $status = valid_enum($input['status'] ?? 'available', ['available', 'occupied', 'maintenance'], 'status');
        $stmt = $pdo->prepare('INSERT INTO ad_spaces (location, size, monthly_rate, status) VALUES (?, ?, ?, ?)');
        $stmt->execute([$location, $size, $rate, $status]);
        json_out([
            'id' => (int)$pdo->lastInsertId(),
            'location' => $location,
            'size' => $size,
            'monthly_rate' => $rate,
            'status' => $status,
        ], 201);

    case 'PUT':
        require_role('sales_staff');
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        $input = json_in();
        $stmt = $pdo->prepare('SELECT id FROM ad_spaces WHERE id = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) json_out(['error' => 'Ad space not found'], 404);

        $updates = [];
        $values = [];
        if (array_key_exists('location', $input)) {
            $updates[] = 'location = ?';
            $values[] = required_text($input, 'location', 200);
        }
        if (array_key_exists('size', $input)) {
            $updates[] = 'size = ?';
            $values[] = required_text($input, 'size', 100);
        }
        if (array_key_exists('monthly_rate', $input)) {
            $updates[] = 'monthly_rate = ?';
            $values[] = cents_to_money(money_to_cents($input['monthly_rate'], 'monthly_rate'));
        }
        if (array_key_exists('status', $input)) {
            $updates[] = 'status = ?';
            $values[] = valid_enum($input['status'], ['available', 'occupied', 'maintenance'], 'status');
        }
        if (!$updates) json_out(['error' => 'Provide at least one field to update'], 422);
        $values[] = $id;
        $pdo->prepare('UPDATE ad_spaces SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($values);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('sales_staff');
        if ($id === null) json_out(['error' => 'Missing id'], 400);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id FROM ad_spaces WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                $pdo->rollBack();
                json_out(['error' => 'Ad space not found'], 404);
            }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE ad_space_id = ?');
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                $pdo->rollBack();
                json_out(['error' => 'Cannot delete an ad space that has bookings'], 409);
            }
            $pdo->prepare('DELETE FROM ad_spaces WHERE id = ?')->execute([$id]);
            $pdo->commit();
            json_out(['ok' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
}
