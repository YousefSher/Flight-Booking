<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'passenger') {
    header("Location: ../../frontend/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../frontend/passenger_profile.php?error=Invalid request");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$telephone = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : ''; // optional (لو الفورم عندك فيه email)

if ($name === '' || $telephone === '') {
    header("Location: ../../frontend/passenger_profile.php?error=Name and telephone are required");
    exit;
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../../frontend/passenger_profile.php?error=Invalid email format");
    exit;
}

function getAllowedExt($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    return in_array($ext, $allowed) ? $ext : '';
}

function saveUpload($fileKey, $user_id, $type) {
    // returns ['ok'=>bool, 'error'=>string, 'url'=>string, 'fs_path'=>string]
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'skip' => true];
    }

    if ($_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed'];
    }

    $ext = getAllowedExt($_FILES[$fileKey]['name']);
    if ($ext === '') {
        return ['ok' => false, 'error' => 'Invalid file type'];
    }

    // photo لازم يبقى image فقط
    if ($type === 'photo' && $ext === 'pdf') {
        return ['ok' => false, 'error' => 'Photo must be jpg/png'];
    }

    $uploadDir = __DIR__ . '/../../frontend/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $newName = $type . "_" . $user_id . "_" . time() . "." . $ext;
    $destPath = $uploadDir . "/" . $newName;

    if (!move_uploaded_file($_FILES[$fileKey]['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save file'];
    }

    // this is what frontend pages use: uploads/xxx.ext (relative to /frontend/)
    $url = "uploads/" . $newName;

    return ['ok' => true, 'skip' => false, 'url' => $url, 'fs_path' => $destPath];
}

try {
    $database = new Database();
    $db = $database->connect();

    if (!$db) {
        header("Location: ../../frontend/passenger_profile.php?error=Connection failed");
        exit;
    }

    $db->beginTransaction();

    // 1) Update users info
    if ($email !== '') {
        $q = "UPDATE users SET name = :name, telephone = :tel, email = :email WHERE id = :id";
        $stmt = $db->prepare($q);
        $ok = $stmt->execute([
            ':name'  => $name,
            ':tel'   => $telephone,
            ':email' => $email,
            ':id'    => $user_id
        ]);
    } else {
        $q = "UPDATE users SET name = :name, telephone = :tel WHERE id = :id";
        $stmt = $db->prepare($q);
        $ok = $stmt->execute([
            ':name' => $name,
            ':tel'  => $telephone,
            ':id'   => $user_id
        ]);
    }

    if (!$ok) {
        $db->rollBack();
        header("Location: ../../frontend/passenger_profile.php?error=Failed to update user data");
        exit;
    }

    // 2) Ensure passenger row exists
    $q2 = "INSERT INTO passengers (user_id) VALUES (:id)
           ON DUPLICATE KEY UPDATE user_id = user_id";
    $stmt = $db->prepare($q2);
    if (!$stmt->execute([':id' => $user_id])) {
        $db->rollBack();
        header("Location: ../../frontend/passenger_profile.php?error=Failed to prepare passenger profile");
        exit;
    }

    // 3) Handle uploads (photo + passport)
    // Adjust keys to match your form input names: photo / passport
    $photoRes = saveUpload('photo', $user_id, 'photo');
    if (!$photoRes['ok']) {
        $db->rollBack();
        header("Location: ../../frontend/passenger_profile.php?error=" . urlencode($photoRes['error']));
        exit;
    }

    $passportRes = saveUpload('passport', $user_id, 'passport');
    if (!$passportRes['ok']) {
        $db->rollBack();
        header("Location: ../../frontend/passenger_profile.php?error=" . urlencode($passportRes['error']));
        exit;
    }

    // 4) Insert into files table + update passengers with file IDs
    if (empty($photoRes['skip']) && isset($photoRes['url'])) {
        $q3 = "INSERT INTO files (user_id, url, type) VALUES (:uid, :url, 'photo')";
        $stmt = $db->prepare($q3);
        if (!$stmt->execute([':uid' => $user_id, ':url' => $photoRes['url']])) {
            $db->rollBack();
            header("Location: ../../frontend/passenger_profile.php?error=Failed to save photo record");
            exit;
        }

        $photo_file_id = (int) $db->lastInsertId();

        $q4 = "UPDATE passengers SET photo_file_id = :fid WHERE user_id = :uid";
        $stmt = $db->prepare($q4);
        if (!$stmt->execute([':fid' => $photo_file_id, ':uid' => $user_id])) {
            $db->rollBack();
            header("Location: ../../frontend/passenger_profile.php?error=Failed to link photo");
            exit;
        }
    }

    if (empty($passportRes['skip']) && isset($passportRes['url'])) {
        $q5 = "INSERT INTO files (user_id, url, type) VALUES (:uid, :url, 'passport')";
        $stmt = $db->prepare($q5);
        if (!$stmt->execute([':uid' => $user_id, ':url' => $passportRes['url']])) {
            $db->rollBack();
            header("Location: ../../frontend/passenger_profile.php?error=Failed to save passport record");
            exit;
        }

        $passport_file_id = (int) $db->lastInsertId();

        $q6 = "UPDATE passengers SET passport_file_id = :fid WHERE user_id = :uid";
        $stmt = $db->prepare($q6);
        if (!$stmt->execute([':fid' => $passport_file_id, ':uid' => $user_id])) {
            $db->rollBack();
            header("Location: ../../frontend/passenger_profile.php?error=Failed to link passport");
            exit;
        }
    }

    $db->commit();

    // Update session name (so header shows new name)
    $_SESSION['name'] = $name;

    header("Location: ../../frontend/passenger_profile.php?success=Profile updated successfully");
    exit;

} catch (Exception $e) {
    // if transaction started, rollback
    if (isset($db) && $db && $db->inTransaction()) {
        $db->rollBack();
    }
    header("Location: ../../frontend/passenger_profile.php?error=Server error");
    exit;
}
