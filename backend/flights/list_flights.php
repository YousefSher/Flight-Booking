<?php
// Include your Database class [cite: 84]
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $db = $database->connect();

    if (!$db) {
        echo json_encode(['error' => 'Connection failed']);
        exit;
    }

    $query = "SELECT f.id, f.name, f.is_completed, 
              GROUP_CONCAT(fs.city_to ORDER BY fs.sequence_number SEPARATOR ' -> ') as itinerary
              FROM flights f
              LEFT JOIN flight_segments fs ON f.id = fs.flight_id
              GROUP BY f.id
              ORDER BY f.id DESC";

    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $flights = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($flights);

} catch (PDOException $e) {
    echo json_encode(['error' => 'Query error']);
}
?>