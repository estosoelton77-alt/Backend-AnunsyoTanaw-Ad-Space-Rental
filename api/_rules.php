<?php
declare(strict_types=1);

require_once __DIR__ . '/_db.php';

function require_method(string ...$allowed): string {
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        json_out(['error' => 'Method not allowed'], 405);
    }
    return $method;
}

function required_text(array $input, string $field, int $maxLength): string {
    $value = $input[$field] ?? null;
    if (!is_string($value)) {
        json_out(['error' => "$field is required"], 422);
    }
    $value = trim($value);
    if ($value === '' || mb_strlen($value) > $maxLength) {
        json_out(['error' => "$field is required and must be at most $maxLength characters"], 422);
    }
    return $value;
}

function positive_id($value, string $field): int {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) json_out(['error' => "$field must be a positive integer"], 422);
    return $id;
}

function iso_date($value, string $field): DateTimeImmutable {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        json_out(['error' => "$field must use YYYY-MM-DD format"], 422);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        $date === false ||
        ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) ||
        $date->format('Y-m-d') !== $value
    ) {
        json_out(['error' => "$field must be a valid calendar date"], 422);
    }
    return $date;
}

function money_to_cents($value, string $field): int {
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        json_out(['error' => "$field must be a non-negative amount with up to two decimal places"], 422);
    }
    $raw = is_float($value) ? json_encode($value) : (string)$value;
    if (!preg_match('/^(0|[1-9]\d{0,7})(?:\.(\d{1,2}))?$/', $raw, $matches)) {
        json_out(['error' => "$field must be a non-negative amount with up to two decimal places"], 422);
    }
    $fraction = str_pad($matches[2] ?? '', 2, '0');
    return ((int)$matches[1] * 100) + (int)$fraction;
}

function cents_to_money(int $cents): string {
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

function booking_month_count(DateTimeImmutable $start, DateTimeImmutable $end): int {
    return (($end->format('Y') - $start->format('Y')) * 12)
        + ($end->format('n') - $start->format('n')) + 1;
}

function validate_booking_period(DateTimeImmutable $start, DateTimeImmutable $end): void {
    if ($end < $start) json_out(['error' => 'end_date must be on or after start_date'], 422);
}

function valid_enum($value, array $allowed, string $field): string {
    if (!is_string($value) || !in_array($value, $allowed, true)) {
        json_out(['error' => "$field has an invalid value"], 422);
    }
    return $value;
}
