<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$my_id = $_SESSION['user_id'];

if (isset($_GET['partner_id'])) {
    $partner_id = (int)$_GET['partner_id'];
} else {
    echo json_encode([]);
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();

    $query = "SELECT content, from_id, sent_at 
              FROM messages 
              WHERE (from_id = :me AND to_id = :partner) 
                 OR (from_id = :partner AND to_id = :me) 
              ORDER BY sent_at ASC";

    $stmt = $db->prepare($query);
    $stmt->execute([':me' => $my_id, ':partner' => $partner_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($messages as &$msg) {
        if ($msg['from_id'] == $my_id) {
            $msg['sent_by_me'] = true;
        } else {
            $msg['sent_by_me'] = false;
        }
    }

    echo json_encode($messages);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>