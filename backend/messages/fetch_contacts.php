<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$my_id = $_SESSION['user_id'];

try {
    $database = new Database();
    $db = $database->connect();

    $query = "SELECT DISTINCT 
                u.id, 
                u.name, 
                u.user_type
              FROM messages m
              JOIN users u ON (u.id = m.from_id OR u.id = m.to_id)
              WHERE (m.from_id = :my_id OR m.to_id = :my_id) 
              AND u.id != :my_id";

    $stmt = $db->prepare($query);
    $stmt->execute([':my_id' => $my_id]);
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($contacts);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>