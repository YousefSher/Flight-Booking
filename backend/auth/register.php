<?php
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Invalid request");
}

$db = (new Database())->connect();
$db->beginTransaction();

try {

    /* =========================
       Common fields
       ========================= */
    $email    = $_POST["email"];
    $name     = $_POST["name"];
    $tel      = $_POST["tel"];
    $type     = $_POST["type"];
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);

    /* =========================
       Insert user
       ========================= */
    $stmt = $db->prepare("
        INSERT INTO users (user_type, name, email, password, telephone)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$type, $name, $email, $password, $tel]);

    $user_id = $db->lastInsertId();

    /* =========================
       Create account
       ========================= */
    $stmt = $db->prepare("INSERT INTO accounts (user_id) VALUES (?)");
    $stmt->execute([$user_id]);

    /* =========================
       File helper (FIXED)
       ========================= */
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
        move_uploaded_file($file["tmp_name"], $absolutePath);

        // Public URL (what the browser uses)
        $publicUrl = $publicBaseUrl . '/' . $filename;

        $stmt = $db->prepare("
            INSERT INTO files (user_id, url, type)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $publicUrl, $type]);

        return $db->lastInsertId();
    }

    /* =========================
       Passenger
       ========================= */
    if ($type === "passenger") {

        $photo_id = saveFile(
            $db,
            $user_id,
            $_FILES["photo"],
            "photo",
            'C:\xampp\htdocs\Flight-Booking\backend\uploads\passengers',
            '/Flight-Booking/backend/uploads/passengers'
        );

        $passport_id = saveFile(
            $db,
            $user_id,
            $_FILES["passport"],
            "passport",
            'C:\xampp\htdocs\Flight-Booking\backend\uploads\passengers',
            '/Flight-Booking/backend/uploads/passengers'
        );

        $stmt = $db->prepare("
            INSERT INTO passengers (user_id, photo_file_id, passport_file_id)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $photo_id, $passport_id]);
    }

    /* =========================
       Company
       ========================= */
    if ($type === "company") {

        $logo_id = null;
        if (!empty($_FILES["logo"]["name"])) {
            $logo_id = saveFile(
                $db,
                $user_id,
                $_FILES["logo"],
                "logo",
                'C:\xampp\htdocs\Flight-Booking\backend\uploads\companies',
                '/Flight-Booking/backend/uploads/companies'
            );
        }

        $locationWKT = null;
        if (
            isset($_POST["lat"], $_POST["lng"]) &&
            $_POST["lat"] !== '' &&
            $_POST["lng"] !== ''
        ) {
            $locationWKT = "POINT({$_POST['lng']} {$_POST['lat']})";
        }

        $sql = "
            INSERT INTO companies
            (user_id, username, bio, address, location, logo_file_id)
            VALUES (?, ?, ?, ?, " . ($locationWKT ? "ST_GeomFromText(?, 4326)" : "NULL") . ", ?)
        ";

        $stmt = $db->prepare($sql);

        $params = [
            $user_id,
            $name,
            $_POST["bio"] ?? null,
            $_POST["address"] ?? null
        ];

        if ($locationWKT) {
            $params[] = $locationWKT;
        }

        $params[] = $logo_id;

        $stmt->execute($params);
    }

    $db->commit();
    header("Location: ../../frontend/login.php");
    exit;

} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    exit("Registration failed: " . $e->getMessage());
}
