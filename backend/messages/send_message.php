<?php
// backend/messages/send_message.php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$from_id = $_SESSION['user_id'];

if (isset($_POST['to_id'])) {
    $to_id = (int)$_POST['to_id'];
} else {
    $to_id = 0;
}

if (isset($_POST['content'])) {
    $content = trim($_POST['content']);
} else {
    $content = '';
}

if (empty($content) || strlen($content) > 200) {
    echo json_encode(['status' => 'error', 'message' => 'Message must be 1-200 characters.']);
    exit;
}

if ($to_id === 0 || $to_id === $from_id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid recipient.']);
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();

    $query = "INSERT INTO messages (from_id, to_id, content) VALUES (:from, :to, :content)";
    $stmt = $db->prepare($query);
    
    $result = $stmt->execute([
        ':from'    => $from_id,
        ':to'      => $to_id,
        ':content' => $content
    ]);

    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'Message sent.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to send message.']);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error.']);
}
?>