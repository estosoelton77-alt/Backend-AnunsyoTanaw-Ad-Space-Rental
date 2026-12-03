<?php
declare(strict_types=1);

// Load a shared PHP dependency.
require_once __DIR__ . '/_db.php';

// Define a reusable helper.
function require_method(string ...$allowed): string {
    // Create or update a value used by this operation.
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    // Check whether this condition is true.
    if (!in_array($method, $allowed, true)) {
        // Set an HTTP response header.
        header('Allow: ' . implode(', ', $allowed));
        // Send the JSON response.
        json_out(['error' => 'Method not allowed'], 405);
    }
    // Return the computed value to the caller.
    // Return the computed value.
    return $method;
}

// Define a reusable helper.
function required_text(array $input, string $field, int $maxLength): string {
    // Create or update a value used by this operation.
    $value = $input[$field] ?? null;
    // Check whether this condition is true.
    if (!is_string($value)) {
        // Send the JSON response.
        json_out(['error' => "$field is required"], 422);
    }
    // Create or update a value used by this operation.
    $value = trim($value);
    // Check whether this condition is true.
    if ($value === '' || mb_strlen($value) > $maxLength) {
        // Send the JSON response.
        json_out(['error' => "$field is required and must be at most $maxLength characters"], 422);
    }
    // Return the computed value to the caller.
    // Return the computed value.
    return $value;
}

// Define a reusable helper.
function positive_id($value, string $field): int {
    // Create or update a value used by this operation.
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    // Check whether this condition is true.
    if ($id === false) json_out(['error' => "$field must be a positive integer"], 422);
    // Return the computed value to the caller.
    // Return the computed value.
    return $id;
}

// Define a reusable helper.
function iso_date($value, string $field): DateTimeImmutable {
    // Check whether this condition is true.
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        // Send the JSON response.
        json_out(['error' => "$field must use YYYY-MM-DD format"], 422);
    }
    // Create or update a value used by this operation.
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    // Create or update a value used by this operation.
    $errors = DateTimeImmutable::getLastErrors();
    // Check whether this condition is true.
    if (
        // Create or update a value used by this operation.
        $date === false ||
        // Execute this PHP statement as part of the operation.
        ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) ||
        // Create or update a value used by this operation.
        $date->format('Y-m-d') !== $value
    // Execute this PHP statement as part of the operation.
    ) {
        // Send the JSON response.
        json_out(['error' => "$field must be a valid calendar date"], 422);
    }
    // Return the computed value to the caller.
    // Return the computed value.
    return $date;
}

// Define a reusable helper.
function money_to_cents($value, string $field): int {
    // Check whether this condition is true.
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        // Send the JSON response.
        json_out(['error' => "$field must be a non-negative amount with up to two decimal places"], 422);
    }
    // Create or update a value used by this operation.
    $raw = is_float($value) ? json_encode($value) : (string)$value;
    // Check whether this condition is true.
    if (!preg_match('/^(0|[1-9]\d{0,7})(?:\.(\d{1,2}))?$/', $raw, $matches)) {
        // Send the JSON response.
        json_out(['error' => "$field must be a non-negative amount with up to two decimal places"], 422);
    }
    // Create or update a value used by this operation.
    $fraction = str_pad($matches[2] ?? '', 2, '0');
    // Return the computed value to the caller.
    // Return the computed value.
    return ((int)$matches[1] * 100) + (int)$fraction;
}

// Define a reusable helper.
function cents_to_money(int $cents): string {
    // Return the computed value to the caller.
    // Return the computed value.
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

// Define a reusable helper.
function booking_month_count(DateTimeImmutable $start, DateTimeImmutable $end): int {
    // Return the computed value to the caller.
    // Return the computed value.
    return (($end->format('Y') - $start->format('Y')) * 12)
        // Execute this PHP statement as part of the operation.
        + ($end->format('n') - $start->format('n')) + 1;
}

// Define a reusable helper.
function validate_booking_period(DateTimeImmutable $start, DateTimeImmutable $end): void {
    // Check whether this condition is true.
    if ($end < $start) json_out(['error' => 'end_date must be on or after start_date'], 422);
}

// Define a reusable helper.
function valid_enum($value, array $allowed, string $field): string {
    // Check whether this condition is true.
    if (!is_string($value) || !in_array($value, $allowed, true)) {
        // Send the JSON response.
        json_out(['error' => "$field has an invalid value"], 422);
    }
    // Return the computed value to the caller.
    // Return the computed value.
    return $value;
}


