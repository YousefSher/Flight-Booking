<?php
// backend/profile/update_profile.php
session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'passenger') {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Invalid request method']));
}

$db = (new Database())->connect();
$user_id = $_SESSION['user_id'];
$db->beginTransaction();

try {
    // Check if email is being changed and if it's already taken
    if (isset($_POST['email']) && !empty($_POST['email'])) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$_POST['email'], $user_id]);
        if ($stmt->fetch()) {
            throw new Exception("Email already in use");
        }
        
        // Update with email
        $stmt = $db->prepare("
            UPDATE users 
            SET name = ?, email = ?, telephone = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['name'],
            $_POST['email'],
            $_POST['tel'],
            $user_id
        ]);
    } else {
        // Update without email
        $stmt = $db->prepare("
            UPDATE users 
            SET name = ?, telephone = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['name'],
            $_POST['tel'],
            $user_id
        ]);
    }

    // Handle photo upload if provided
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $photo_id = saveFile(
            $db,
            $user_id,
            $_FILES['photo'],
            'photo',
            dirname(__DIR__) . '/uploads/passengers',
            '/Flight-Booking/backend/uploads/passengers'
        );

        $stmt = $db->prepare("UPDATE passengers SET photo_file_id = ? WHERE user_id = ?");
        $stmt->execute([$photo_id, $user_id]);
    }

    // Handle passport upload if provided
    if (isset($_FILES['passport']) && $_FILES['passport']['error'] === UPLOAD_ERR_OK) {
        $passport_id = saveFile(
            $db,
            $user_id,
            $_FILES['passport'],
            'passport',
            dirname(__DIR__) . '/uploads/passengers',
            '/Flight-Booking/backend/uploads/passengers'
        );

        $stmt = $db->prepare("UPDATE passengers SET passport_file_id = ? WHERE user_id = ?");
        $stmt->execute([$passport_id, $user_id]);
    }

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function saveFile(PDO $db, int $user_id, array $file, string $type, string $diskDir, string $publicBaseUrl) {
    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("File upload failed");
    }

    if (!is_dir($diskDir)) {
        mkdir($diskDir, 0777, true);
    }

    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    if (!in_array($ext, $allowed)) {
        throw new Exception("Invalid file type");
    }

    $filename = uniqid('', true) . '.' . $ext;

    // Absolute filesystem path
    $absolutePath = $diskDir . DIRECTORY_SEPARATOR . $filename;
    
    if (!move_uploaded_file($file["tmp_name"], $absolutePath)) {
        throw new Exception("Failed to move uploaded file");
    }

    // Public URL (what the browser uses)
    $publicUrl = $publicBaseUrl . '/' . $filename;

    $stmt = $db->prepare("INSERT INTO files (user_id, url, type) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $publicUrl, $type]);

    return $db->lastInsertId();
}
?>