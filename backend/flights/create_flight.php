<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'company') {
    header("Location: ../../frontend/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../frontend/add_flight.php?error=Invalid request");
    exit;
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$flight_code = isset($_POST['flight_code']) ? trim($_POST['flight_code']) : '';
$fee_per_passenger = isset($_POST['fee_per_passenger']) ? (float)$_POST['fee_per_passenger'] : -1;
$max_passengers = isset($_POST['max_passengers']) ? (int)$_POST['max_passengers'] : 0;

$city_from = isset($_POST['city_from']) ? $_POST['city_from'] : [];
$city_to = isset($_POST['city_to']) ? $_POST['city_to'] : [];
$start_datetime = isset($_POST['start_datetime']) ? $_POST['start_datetime'] : [];
$end_datetime = isset($_POST['end_datetime']) ? $_POST['end_datetime'] : [];

if ($name === '' || $flight_code === '' || $fee_per_passenger < 0 || $max_passengers <= 0) {
    header("Location: ../../frontend/add_flight.php?error=Please fill all flight fields");
    exit;
}

$segmentsCount = count($city_from);
if ($segmentsCount < 1 || $segmentsCount !== count($city_to) || $segmentsCount !== count($start_datetime) || $segmentsCount !== count($end_datetime)) {
    header("Location: ../../frontend/add_flight.php?error=Invalid segments data");
    exit;
}

function normalizeDatetimeLocal($v) {
    $v = trim((string)$v);
    $v = str_replace('T', ' ', $v);
    if (strlen($v) === 16) $v .= ':00';
    return $v;
}

try {
    $database = new Database();
    $db = $database->connect();

    if (!$db) {
        header("Location: ../../frontend/add_flight.php?error=Connection failed");
        exit;
    }

    $db->beginTransaction();

    $company_id = (int)$_SESSION['user_id'];

    $query = "INSERT INTO flights (company_id, name, flight_code, fee_per_passenger, max_passengers, is_completed)
              VALUES (:company_id, :name, :flight_code, :fee, :maxp, 0)";
    $stmt = $db->prepare($query);

    $ok = $stmt->execute([
        ':company_id' => $company_id,
        ':name'       => $name,
        ':flight_code'=> $flight_code,
        ':fee'        => $fee_per_passenger,
        ':maxp'       => $max_passengers
    ]);

    if (!$ok) {
        $db->rollBack();
        header("Location: ../../frontend/add_flight.php?error=Failed to create flight");
        exit;
    }

    $flight_id = (int)$db->lastInsertId();

    $segQuery = "INSERT INTO flight_segments (flight_id, city_from, city_to, start_datetime, end_datetime, sequence_number)
                 VALUES (:flight_id, :from_city, :to_city, :start_dt, :end_dt, :seq)";
    $segStmt = $db->prepare($segQuery);

    for ($i = 0; $i < $segmentsCount; $i++) {
        $from = trim((string)$city_from[$i]);
        $to   = trim((string)$city_to[$i]);
        $sd   = normalizeDatetimeLocal($start_datetime[$i] ?? '');
        $ed   = normalizeDatetimeLocal($end_datetime[$i] ?? '');

        if ($from === '' || $to === '' || $sd === '' || $ed === '') {
            $db->rollBack();
            header("Location: ../../frontend/add_flight.php?error=Each segment must be complete");
            exit;
        }

        if (strtotime($sd) !== false && strtotime($ed) !== false && strtotime($ed) <= strtotime($sd)) {
            $db->rollBack();
            header("Location: ../../frontend/add_flight.php?error=Arrival must be after departure (segment ".($i+1).")");
            exit;
        }

        $segOk = $segStmt->execute([
            ':flight_id'  => $flight_id,
            ':from_city'  => $from,
            ':to_city'    => $to,
            ':start_dt'   => $sd,
            ':end_dt'     => $ed,
            ':seq'        => $i + 1
        ]);

        if (!$segOk) {
            $db->rollBack();
            header("Location: ../../frontend/add_flight.php?error=Failed to create segments");
            exit;
        }
    }

    $db->commit();

    header("Location: ../../frontend/company_home.php");
    exit;

} catch (PDOException $e) {
    if (isset($db) && $db && $db->inTransaction()) $db->rollBack();
    header("Location: ../../frontend/add_flight.php?error=Database error");
    exit;
}
