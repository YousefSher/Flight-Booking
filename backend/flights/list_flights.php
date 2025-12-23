<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SESSION['user_type'] !== 'company') {
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$company_id = $_SESSION['user_id'];

try {
    $database = new Database();
    $db = $database->connect();

    $query = "SELECT f.id, f.name, f.is_completed, 
              GROUP_CONCAT(fs.city_to ORDER BY fs.sequence_number SEPARATOR ' -> ') as itinerary
              FROM flights f
              LEFT JOIN flight_segments fs ON f.id = fs.flight_id
              WHERE f.company_id = :company_id
              GROUP BY f.id
              ORDER BY f.id DESC";

    $stmt = $db->prepare($query);
    $stmt->execute([':company_id' => $company_id]);
    
    $flights = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($flights);

} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error']);
}
?>