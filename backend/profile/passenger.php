<?php
// backend/profile/passenger.php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

// --- Auth check ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// لو عندك user_type في السيشن وعايز تمنع غير passenger
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'passenger') {
    echo json_encode(['status' => 'error', 'message' => 'Only passenger can access this endpoint']);
    exit;
}

function getPassengerData($db, $user_id) {
    $q = "SELECT 
            u.id, u.name, u.email, u.telephone,
            p.photo_file_id,
            f1.url AS photo_url
          FROM users u
          LEFT JOIN passengers p ON p.user_id = u.id
          LEFT JOIN files f1 ON f1.id = p.photo_file_id
          WHERE u.id = ?
          LIMIT 1";
    $stmt = $db->prepare($q);
    $stmt->execute([$user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) return null;

    // لو مفيش صورة حط default (اختياري)
    if (empty($row['photo_url'])) {
        $row['photo_url'] = 'uploads/default_user.png'; // لو عندك default في frontend/uploads
    }

    return $row;
}

function saveUploadedFileAndGetId($db, $user_id, $fileKey, $type) {
    if (!isset($_FILES[$fileKey]) || !is_array($_FILES[$fileKey])) {
        return null;
    }

    $f = $_FILES[$fileKey];

    if (!isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // مفيش ملف مرفوع
    }

    if ($f['error'] !== UPLOAD_ERR_OK) {
        return ['__error__' => 'Upload failed (code ' . $f['error'] . ')'];
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        return ['__error__' => 'Only JPG, JPEG, PNG, WEBP are allowed'];
    }

    // هنحفظ داخل: frontend/uploads
    $uploadDir = __DIR__ . '/../../frontend/uploads';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $safeName = 'passenger_' . $user_id . '_' . time() . '.' . $ext;
    $targetPath = $uploadDir . '/' . $safeName;

    if (!move_uploaded_file($f['tmp_name'], $targetPath)) {
        return ['__error__' => 'Failed to save uploaded file'];
    }

    // url اللي الفرونت هيشوفه: uploads/...
    $url = 'uploads/' . $safeName;

    // insert in files table
    $ins = "INSERT INTO files (user_id, url, type) VALUES (?, ?, ?)";
    $stmt = $db->prepare($ins);
    $ok = $stmt->execute([$user_id, $url, $type]);

    if (!$ok) {
        return ['__error__' => 'DB insert file failed'];
    }

    return (int)$db->lastInsertId();
}

try {
    $database = new Database();
    $db = $database->connect();

    if (!$db) {
        echo json_encode(['status' => 'error', 'message' => 'Connection failed']);
        exit;
    }

    // --- GET: return passenger data ---
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $data = getPassengerData($db, $user_id);
        echo json_encode(['status' => 'success', 'data' => $data]);
        exit;
    }

    // --- POST: update passenger profile ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $telephone = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';

        if ($name === '' || $telephone === '') {
            echo json_encode(['status' => 'error', 'message' => 'Name and telephone are required']);
            exit;
        }

        // بسيط: طول الرقم
        if (strlen($telephone) < 6 || strlen($telephone) > 20) {
            echo json_encode(['status' => 'error', 'message' => 'Telephone length is invalid']);
            exit;
        }

        $db->beginTransaction();

        // 1) Update users
        $uq = "UPDATE users SET name = ?, telephone = ? WHERE id = ?";
        $stmt = $db->prepare($uq);
        $ok = $stmt->execute([$name, $telephone, $user_id]);

        if (!$ok) {
            $db->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to update user data']);
            exit;
        }

        // 2) Ensure passengers row exists
        $iq = "INSERT IGNORE INTO passengers (user_id) VALUES (?)";
        $stmt = $db->prepare($iq);
        $stmt->execute([$user_id]);

        // 3) Handle photo upload (input name MUST be: photo)
        $photoId = saveUploadedFileAndGetId($db, $user_id, 'photo', 'photo');
        if (is_array($photoId) && isset($photoId['__error__'])) {
            $db->rollBack();
            echo json_encode(['status' => 'error', 'message' => $photoId['__error__']]);
            exit;
        }

        if (is_int($photoId) && $photoId > 0) {
            $pq = "UPDATE passengers SET photo_file_id = ? WHERE user_id = ?";
            $stmt = $db->prepare($pq);
            $ok = $stmt->execute([$photoId, $user_id]);
            if (!$ok) {
                $db->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Failed to link photo to passenger']);
                exit;
            }
        }

        $db->commit();

        // return fresh data
        $data = getPassengerData($db, $user_id);
        echo json_encode(['status' => 'success', 'message' => 'Profile updated', 'data' => $data]);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;

} catch (Exception $e) {
    // لو transaction مفتوح
    try { if (isset($db) && $db && $db->inTransaction()) $db->rollBack(); } catch (Exception $x) {}
    echo json_encode(['status' => 'error', 'message' => 'Server error']);
    exit;
}