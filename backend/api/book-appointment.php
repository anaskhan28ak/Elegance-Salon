<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config/database.php';

function table_columns(PDO $pdo, string $table): array
{
    $stmt = $pdo->query("DESCRIBE {$table}");
    $columns = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $columns[$column['Field']] = $column;
    }
    return $columns;
}

function enum_values(array $column): array
{
    if (!preg_match_all("/'([^']+)'/", $column['Type'] ?? '', $matches)) {
        return [];
    }
    return $matches[1];
}

function pick_allowed_value(string $requested, array $allowed, string $fallback, array $aliases = []): string
{
    if (in_array($requested, $allowed, true)) {
        return $requested;
    }
    $alias = $aliases[$requested] ?? null;
    if ($alias && in_array($alias, $allowed, true)) {
        return $alias;
    }
    return in_array($fallback, $allowed, true) ? $fallback : ($allowed[0] ?? $fallback);
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Login required']);
    exit();
}

if (!$pdo) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

$serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
$date = $_POST['date'] ?? '';
$time = $_POST['time'] ?? '';

if (!$serviceId || !$date || !$time) {
    http_response_code(422);
    echo json_encode(['error' => 'Service, date, and time are required']);
    exit();
}

$allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
$status = $_POST['status'] ?? 'pending';
$status = in_array($status, $allowedStatuses, true) ? $status : 'pending';

$staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);
$notes = trim($_POST['notes'] ?? '');
$source = trim($_POST['source'] ?? 'website') ?: 'website';

try {
    $appointmentColumns = table_columns($pdo, 'appointments');
    $appointmentData = [
        'customer_id' => $_SESSION['user_id'],
        'service_id' => $serviceId,
        'staff_id' => $staffId ?: null,
        'appointment_date' => $date,
        'appointment_time' => $time,
        'status' => $status,
        'notes' => $notes,
    ];

    if (isset($appointmentColumns['booking_source'])) {
        $appointmentData['booking_source'] = $source;
    } elseif (isset($appointmentColumns['source'])) {
        $appointmentData['source'] = $source;
    }

    $appointmentFields = array_keys($appointmentData);
    $placeholders = implode(', ', array_fill(0, count($appointmentFields), '?'));
    $stmt = $pdo->prepare(
        'INSERT INTO appointments (' . implode(', ', $appointmentFields) . ') VALUES (' . $placeholders . ')'
    );
    $success = $stmt->execute(array_values($appointmentData));
} catch (Exception $e) {
    error_log('Book appointment failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Booking failed. Please try again.']);
    exit();
}

if ($success) {
    $appointmentId = (int) $pdo->lastInsertId();
    $amount = $_POST['total'] ?? $_POST['price'] ?? null;

    if ($amount === null || $amount === '') {
        $priceStmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
        $priceStmt->execute([$serviceId]);
        $amount = $priceStmt->fetchColumn() ?: 0;
    }

    $amount = (float) $amount;
    if ($amount > 0) {
        $paymentColumns = table_columns($pdo, 'payments');
        $allowedPaymentMethods = enum_values($paymentColumns['payment_method'] ?? []);
        $allowedPaymentStatuses = enum_values($paymentColumns['payment_status'] ?? []);
        $paymentMethod = pick_allowed_value($_POST['payment_method'] ?? 'cash', $allowedPaymentMethods, 'cash', ['online' => 'card']);
        $paymentStatus = pick_allowed_value($_POST['payment_status'] ?? 'unpaid', $allowedPaymentStatuses, 'unpaid', ['paid' => 'completed']);
        $invoice = 'INV-' . date('Ymd') . '-' . str_pad((string) $appointmentId, 4, '0', STR_PAD_LEFT);

        $paymentData = [
            'user_id' => $_SESSION['user_id'],
            'appointment_id' => $appointmentId,
            'invoice_number' => $invoice,
            'amount' => $amount,
        ];
        if (isset($paymentColumns['discount'])) {
            $paymentData['discount'] = (float) ($_POST['discount'] ?? 0);
        }
        if (isset($paymentColumns['total_amount'])) {
            $paymentData['total_amount'] = (float) ($_POST['total'] ?? $amount);
        }
        $paymentData['payment_method'] = $paymentMethod;
        $paymentData['payment_status'] = $paymentStatus;

        $paymentFields = array_keys($paymentData);
        $paymentPlaceholders = implode(', ', array_fill(0, count($paymentFields), '?'));
        $paymentStmt = $pdo->prepare(
            'INSERT INTO payments (' . implode(', ', $paymentFields) . ') VALUES (' . $paymentPlaceholders . ')'
        );
        $paymentStmt->execute(array_values($paymentData));
    }
}

echo json_encode(['message' => $success ? 'Appointment booked successfully!' : 'Booking failed']);
?>
