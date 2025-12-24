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

$booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;

if ($booking_id === 0) {
    $_SESSION['error'] = 'Invalid booking ID';
    header('Location: ../../frontend/company_home.php');
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();

    // Verify this company owns the flight for this booking
    $verify_query = "SELECT b.id, b.flight_id, b.status, f.company_id 
                     FROM bookings b
                     JOIN flights f ON b.flight_id = f.id
                     WHERE b.id = ?";
    $stmt = $db->prepare($verify_query);
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        $_SESSION['error'] = 'Booking not found';
        header('Location: ../../public/company_home.php');
        exit;
    }

    if ($booking['company_id'] != $_SESSION['user_id']) {
        $_SESSION['error'] = 'Unauthorized action';
        header('Location: ../../public/company_home.php');
        exit;
    }

    if ($booking['status'] !== 'pending') {
        $_SESSION['error'] = 'Can only register pending passengers';
        header('Location: ../../frontend/flight_info.php?id=' . $booking['flight_id']);
        exit;
    }

    // Update booking status to registered
    $update_query = "UPDATE bookings SET status = 'registered' WHERE id = ?";
    $stmt = $db->prepare($update_query);
    $stmt->execute([$booking_id]);

    $_SESSION['success'] = 'Passenger registered successfully';
    header('Location: ../../frontend/flight_info.php?id=' . $booking['flight_id']);
    exit;

} catch (PDOException $e) {
    $_SESSION['error'] = 'Database error: ' . $e->getMessage();
    header('Location: ../../frontend/company_home.php');
    exit;
}
?>