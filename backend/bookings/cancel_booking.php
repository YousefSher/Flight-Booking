<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in as passenger
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'passenger') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

$passenger_id = (int)$_SESSION['user_id'];
$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;

if ($booking_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid booking ID']);
    exit;
}

try {
    require_once __DIR__ . '/../config/db.php';
    $database = new Database();
    $db = $database->connect();

    if (!$db) {
        echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
        exit;
    }

    // Start transaction
    $db->beginTransaction();

    // Get booking details and verify ownership
    $query = "SELECT b.id, b.passenger_id, b.flight_id, b.status, f.fee_per_passenger
              FROM bookings b
              JOIN flights f ON b.flight_id = f.id
              WHERE b.id = ? AND b.passenger_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$booking_id, $passenger_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        $db->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Booking not found or unauthorized']);
        exit;
    }

    // Check if already completed
    if ($booking['status'] === 'completed') {
        $db->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Cannot cancel completed flights']);
        exit;
    }

    $refund_amount = 0;
    $message = '';

    // If registered (paid), process refund
    if ($booking['status'] === 'registered') {
        $refund_amount = $booking['fee_per_passenger'];
        
        // Get current balance
        $balance_query = "SELECT balance FROM passengers WHERE user_id = ?";
        $stmt = $db->prepare($balance_query);
        $stmt->execute([$passenger_id]);
        $passenger = $stmt->fetch(PDO::FETCH_ASSOC);
        $current_balance = $passenger ? (float)$passenger['balance'] : 0;
        
        // Add refund to balance
        $new_balance = $current_balance + $refund_amount;
        $update_balance = "UPDATE passengers SET balance = ? WHERE user_id = ?";
        $stmt = $db->prepare($update_balance);
        $stmt->execute([$new_balance, $passenger_id]);
        
        $message = "Booking cancelled successfully. $" . number_format($refund_amount, 2) . " refunded to your account.";
    } else {
        // Pending booking - just cancel
        $message = "Pending booking cancelled successfully.";
    }

    // Delete the booking
    $delete_query = "DELETE FROM bookings WHERE id = ?";
    $stmt = $db->prepare($delete_query);
    $stmt->execute([$booking_id]);

    // Commit transaction
    $db->commit();

    echo json_encode([
        'status' => 'success',
        'message' => $message,
        'refund_amount' => $refund_amount
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode([
        'status' => 'error',
        'message' => 'Error canceling booking: ' . $e->getMessage()
    ]);
}
