<?php
require_once "../middleware/auth_check.php";
require_once "../config/db.php";

checkCompanyAuth();

$db = (new Database())->connect();
$db->beginTransaction();

try {
    $companyId = $_SESSION["user_id"];

    
    $stmt = $db->prepare("
        UPDATE users
        SET name = ?, email = ?, telephone = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $_POST["name"],
        $_POST["email"],
        $_POST["telephone"],
        $companyId
    ]);


    $locationSQL = "username = ?, bio = ?, address = ?";
    $params = [
        $_POST["username"],
        $_POST["bio"],
        $_POST["address"]
    ];
    
    if (!empty($_POST["latitude"]) && !empty($_POST["longitude"])) {
        $locationSQL .= ", location = ST_GeomFromText(?)";
        $params[] = "POINT(" . $_POST["longitude"] . " " . $_POST["latitude"] . ")";
    }
    
    $stmt = $db->prepare("
        UPDATE companies
        SET $locationSQL
        WHERE user_id = ?
    ");
    $params[] = $companyId;
    $stmt->execute($params);

    /* =========================
       Update logo (optional)
       ========================= */
    if (!empty($_FILES["logo"]["name"])) {

    // Absolute server directory (for saving the file)
    $dir = 'C:\xampp\htdocs\Flight-Booking\backend\uploads\companies';

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $ext = pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION);
    $filename = uniqid('', true) . '.' . $ext;

    $absolutePath = $dir . DIRECTORY_SEPARATOR . $filename;
    move_uploaded_file($_FILES["logo"]["tmp_name"], $absolutePath);

    $publicUrl = '/Flight-Booking/backend/uploads/companies/' . $filename;

    $stmt = $db->prepare("
        INSERT INTO files (user_id, url, type)
        VALUES (?, ?, 'logo')
    ");
    $stmt->execute([$companyId, $publicUrl]);

    $logoId = $db->lastInsertId();

    $stmt = $db->prepare("
        UPDATE companies
        SET logo_file_id = ?
        WHERE user_id = ?
    ");
    $stmt->execute([$logoId, $companyId]);
}



    $db->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    exit;

} catch (Exception $e) {
    $db->rollBack();
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Update failed: ' . $e->getMessage()]);
    exit;
}