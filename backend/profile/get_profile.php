<?php
// backend/passenger/get_profile.php
session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'passenger') {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$db = (new Database())->connect();
$user_id = $_SESSION['user_id'];

try {
    // Fetch passenger data with files
    $stmt = $db->prepare("
        SELECT 
            u.name, u.email, u.telephone,
            p.photo_file_id, p.passport_file_id,
            f_photo.url as photo_url,
            f_passport.url as passport_url,
            a.balance,
            a.id as account_id
        FROM users u
        INNER JOIN passengers p ON u.id = p.user_id
        LEFT JOIN files f_photo ON p.photo_file_id = f_photo.id
        LEFT JOIN files f_passport ON p.passport_file_id = f_passport.id
        INNER JOIN accounts a ON u.id = a.user_id
        WHERE u.id = ?
    ");
    $stmt->execute([$user_id]);
    $passenger = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$passenger) {
        throw new Exception("Passenger not found");
    }

    // Fetch bookings with flight details
    $stmt = $db->prepare("
        SELECT 
            b.id as booking_id,
            b.status,
            b.booked_at,
            f.id as flight_id,
            f.name as flight_name,
            f.flight_code,
            f.fee_per_passenger,
            f.is_completed,
            f.is_cancelled,
            c.username as company_name,
            (SELECT CONCAT(city_from, ' → ', city_to) 
             FROM flight_segments 
             WHERE flight_id = f.id 
             ORDER BY sequence_number 
             LIMIT 1) as route,
            (SELECT start_datetime 
             FROM flight_segments 
             WHERE flight_id = f.id 
             ORDER BY sequence_number 
             LIMIT 1) as departure_time
        FROM bookings b
        INNER JOIN flights f ON b.flight_id = f.id
        INNER JOIN companies c ON f.company_id = c.user_id
        WHERE b.passenger_id = ?
        ORDER BY b.booked_at DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'passenger' => $passenger,
        'bookings' => $bookings
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>