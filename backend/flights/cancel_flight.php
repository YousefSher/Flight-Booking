<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/auth_check.php';

checkCompanyAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method';
    header('Location: ../../frontend/company_home.php');
    exit;
}

$flight_id = isset($_POST['flight_id']) ? intval($_POST['flight_id']) : 0;

if ($flight_id === 0) {
    $_SESSION['error'] = 'Invalid flight ID';
    header('Location: ../../frontend/company_home.php');
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();
    
    $db->beginTransaction();

    // Verify company owns this flight and get flight details
    $verify_query = "SELECT id, company_id, is_completed, is_cancelled, fee_per_passenger 
                     FROM flights 
                     WHERE id = ?";
    $stmt = $db->prepare($verify_query);
    $stmt->execute([$flight_id]);
    $flight = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$flight) {
        $db->rollBack();
        $_SESSION['error'] = 'Flight not found';
        header('Location: ../../frontend/company_home.php');
        exit;
    }

    if ($flight['company_id'] != $_SESSION['user_id']) {
        $db->rollBack();
        $_SESSION['error'] = 'Unauthorized action';
        header('Location: ../../frontend/company_home.php');
        exit;
    }

    if ($flight['is_completed']) {
        $db->rollBack();
        $_SESSION['error'] = 'Cannot cancel a completed flight';
        header('Location: ../../frontend/flight_info.php?id=' . $flight_id);
        exit;
    }

    if ($flight['is_cancelled']) {
        $db->rollBack();
        $_SESSION['error'] = 'Flight is already cancelled';
        header('Location: ../../frontend/flight_info.php?id=' . $flight_id);
        exit;
    }

    // Get all registered passengers who need refunds
    $passengers_query = "SELECT b.passenger_id, u.id as user_id
                         FROM bookings b
                         JOIN users u ON b.passenger_id = u.id
                         WHERE b.flight_id = ? AND b.status = 'registered'";
    $stmt = $db->prepare($passengers_query);
    $stmt->execute([$flight_id]);
    $registered_passengers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process refunds for registered passengers
    $refund_amount = $flight['fee_per_passenger'];
    foreach ($registered_passengers as $passenger) {
        // Get passenger's account
        $account_query = "SELECT id FROM accounts WHERE user_id = ?";
        $stmt = $db->prepare($account_query);
        $stmt->execute([$passenger['user_id']]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($account) {
            // Add refund to balance
            $update_balance = "UPDATE accounts SET balance = balance + ? WHERE id = ?";
            $stmt = $db->prepare($update_balance);
            $stmt->execute([$refund_amount, $account['id']]);

            // Record transaction
            $transaction_query = "INSERT INTO account_transactions (account_id, amount) VALUES (?, ?)";
            $stmt = $db->prepare($transaction_query);
            $stmt->execute([$account['id'], $refund_amount]);
        }
    }

    // Mark flight as cancelled
    $cancel_query = "UPDATE flights SET is_cancelled = TRUE WHERE id = ?";
    $stmt = $db->prepare($cancel_query);
    $stmt->execute([$flight_id]);

    // Update all bookings to cancelled
    $update_bookings = "UPDATE bookings SET status = 'cancelled' WHERE flight_id = ?";
    $stmt = $db->prepare($update_bookings);
    $stmt->execute([$flight_id]);

    $db->commit();

    $refunded_count = count($registered_passengers);
    $_SESSION['success'] = "Flight cancelled successfully. Refunded $refunded_count registered passenger(s).";
    header('Location: ../../frontend/flight_info.php?id=' . $flight_id);
    exit;

} catch (PDOException $e) {
    $db->rollBack();
    $_SESSION['error'] = 'Database error: ' . $e->getMessage();
    header('Location: ../../frontend/company_home.php');
    exit;
}
?>