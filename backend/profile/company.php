<?php
require_once "../middleware/auth_check.php";
require_once "../config/db.php";

checkCompanyAuth();

$db = (new Database())->connect();
$companyId = $_SESSION["user_id"];


$stmt = $db->prepare("
    SELECT
        u.name,
        u.email,
        u.telephone,
        c.username,
        c.bio,
        c.address,
        ST_AsText(c.location) AS location,
        f.url AS logo,
        a.balance
    FROM users u
    JOIN companies c ON c.user_id = u.id
    LEFT JOIN files f ON f.id = c.logo_file_id
    LEFT JOIN accounts a ON a.user_id = u.id
    WHERE u.id = ?
");
$stmt->execute([$companyId]);
$company = $stmt->fetch(PDO::FETCH_ASSOC);


$stmt = $db->prepare("
    SELECT id, name, flight_code, fee_per_passenger, max_passengers, is_completed
    FROM flights
    WHERE company_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$companyId]);
$flights = $stmt->fetchAll(PDO::FETCH_ASSOC);

$company['flights'] = $flights;

header('Content-Type: application/json');
echo json_encode($company);