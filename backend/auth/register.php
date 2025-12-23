<?php
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Invalid request");
}

$db = (new Database())->connect();
$db->beginTransaction();

try {

    // --------------------
    // Common fields
    // --------------------
    $email = $_POST["email"];
    $name  = $_POST["name"];
    $tel   = $_POST["tel"];
    $type  = $_POST["type"];
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);

    // --------------------
    // Insert user
    // --------------------
    $stmt = $db->prepare("
        INSERT INTO users (user_type, name, email, password, telephone)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$type, $name, $email, $password, $tel]);

    $user_id = $db->lastInsertId();

    // --------------------
    // Create account
    // --------------------
    $stmt = $db->prepare("INSERT INTO accounts (user_id) VALUES (?)");
    $stmt->execute([$user_id]);

    // --------------------
    // File helper
    // --------------------
    function saveFile($db, $user_id, $file, $type, $dir) {
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $ext = pathinfo($file["name"], PATHINFO_EXTENSION);
        $path = $dir . uniqid() . "." . $ext;

        move_uploaded_file($file["tmp_name"], $path);

        $stmt = $db->prepare("
            INSERT INTO files (user_id, url, type)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $path, $type]);

        return $db->lastInsertId();
    }

    // --------------------
    // Passenger
    // --------------------
    if ($type === "passenger") {
        $photo_id = saveFile($db, $user_id, $_FILES["photo"], "photo", "../uploads/passengers/");
        $passport_id = saveFile($db, $user_id, $_FILES["passport"], "passport", "../uploads/passengers/");

        $stmt = $db->prepare("
            INSERT INTO passengers (user_id, photo_file_id, passport_file_id)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $photo_id, $passport_id]);
    }

    // --------------------
    // Company
    // --------------------
    if ($type === "company") {

        $logo_id = null;
        if (!empty($_FILES["logo"]["name"])) {
            $logo_id = saveFile($db, $user_id, $_FILES["logo"], "logo", "../uploads/companies/");
        }

        $locationWKT = null;
        if ($_POST["lat"] !== "" && $_POST["lng"] !== "") {
            $locationWKT = "POINT({$_POST['lng']} {$_POST['lat']})";
        }

        $stmt = $db->prepare("
            INSERT INTO companies
            (user_id, username, bio, address, location, logo_file_id)
            VALUES (?, ?, ?, ?, " . ($locationWKT ? "ST_GeomFromText(?)" : "NULL") . ", ?)
        ");

        $params = [
            $user_id,
            $name,
            $_POST["bio"] ?? null,
            $_POST["address"] ?? null
        ];

        if ($locationWKT) $params[] = $locationWKT;
        $params[] = $logo_id;

        $stmt->execute($params);
    }

    $db->commit();
    header("Location: ../../frontend/login.php");
    exit;

} catch (Exception $e) {
    $db->rollBack();
    exit("Registration failed");
}
