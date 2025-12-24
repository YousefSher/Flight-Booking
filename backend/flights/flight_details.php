<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$flight_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($flight_id === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid flight ID']);
    exit;
}

$isLoggedIn = isset($_SESSION['user_id']);
$isPassenger = $isLoggedIn && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'passenger';
$isCompany = $isLoggedIn && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'company';

try {
    $database = new Database();
    $db = $database->connect();

    $query = "SELECT f.id, f.company_id, f.name, f.flight_code, f.fee_per_passenger, 
              f.max_passengers, f.is_completed, f.is_cancelled,
              u.name as company_name, u.email as company_email, u.telephone as company_phone,
              c.bio as company_bio, c.address as company_address,
              COUNT(DISTINCT b.id) as booked_seats
              FROM flights f
              JOIN users u ON f.company_id = u.id
              JOIN companies c ON f.company_id = c.user_id
              LEFT JOIN bookings b ON f.id = b.flight_id
              WHERE f.id = ?
              GROUP BY f.id";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$flight_id]);
    $flight = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$flight) {
        http_response_code(404);
        echo json_encode(['error' => 'Flight not found']);
        exit;
    }

    // Calculate available seats
    $flight['available_seats'] = $flight['max_passengers'] - $flight['booked_seats'];

    // Check if user owns this flight
    $flight['is_owner'] = $isCompany && $_SESSION['user_id'] == $flight['company_id'];

    // Get flight segments
    $segments_query = "SELECT * FROM flight_segments WHERE flight_id = ? ORDER BY sequence_number ASC";
    $stmt = $db->prepare($segments_query);
    $stmt->execute([$flight_id]);
    $flight['segments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Check if passenger already booked
    $flight['already_booked'] = false;
    if ($isPassenger) {
        $booking_check = "SELECT id FROM bookings WHERE passenger_id = ? AND flight_id = ?";
        $stmt = $db->prepare($booking_check);
        $stmt->execute([$_SESSION['user_id'], $flight_id]);
        $flight['already_booked'] = $stmt->fetch() ? true : false;
    }

    // Get bookings if owner
    $flight['bookings'] = [];
    if ($flight['is_owner']) {
        $bookings_query = "SELECT b.id, b.status, b.booked_at, 
                          u.name as passenger_name, u.email as passenger_email, 
                          u.telephone as passenger_phone
                          FROM bookings b
                          JOIN users u ON b.passenger_id = u.id
                          WHERE b.flight_id = ?
                          ORDER BY b.status ASC, b.booked_at DESC";
        $stmt = $db->prepare($bookings_query);
        $stmt->execute([$flight_id]);
        $flight['bookings'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Add user context
    $flight['user_context'] = [
        'is_logged_in' => $isLoggedIn,
        'is_passenger' => $isPassenger,
        'is_company' => $isCompany
    ];

    echo json_encode($flight);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error', 'message' => $e->getMessage()]);
}
?>