<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/auth_check.php';

checkCompanyAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Invalid request method';
    header('Location: ../../frontend/company_home.php');
    exit;
}

$flight_id = isset($_POST['flight_id']) ? intval($_POST['flight_id']) : 0;

if ($flight_id === 0) {
    $_SESSION['error'] = 'Invalid flight ID';
    header('Location: ../../frontend/company_home.php');
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();
    
    $db->beginTransaction();

    // Verify company owns this flight
    $verify_query = "SELECT id, company_id, is_completed, is_cancelled 
                     FROM flights 
                     WHERE id = ?";
    $stmt = $db->prepare($verify_query);
    $stmt->execute([$flight_id]);
    $flight = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$flight) {
        $db->rollBack();
        $_SESSION['error'] = 'Flight not found';
        header('Location: ../../frontend/company_home.php');
        exit;
    }

    if ($flight['company_id'] != $_SESSION['user_id']) {
        $db->rollBack();
        $_SESSION['error'] = 'Unauthorized action';
        header('Location: ../../frontend/company_home.php');
        exit;
    }

    if ($flight['is_completed']) {
        $db->rollBack();
        $_SESSION['error'] = 'Flight is already completed';
        header('Location: ../../frontend/flight_info.php?id=' . $flight_id);
        exit;
    }

    if ($flight['is_cancelled']) {
        $db->rollBack();
        $_SESSION['error'] = 'Cannot complete a cancelled flight';
        header('Location: ../../frontend/flight_info.php?id=' . $flight_id);
        exit;
    }

    // Mark flight as completed
    $complete_query = "UPDATE flights SET is_completed = TRUE WHERE id = ?";
    $stmt = $db->prepare($complete_query);
    $stmt->execute([$flight_id]);

    // Update all registered bookings to completed
    $update_bookings = "UPDATE bookings SET status = 'completed' 
                        WHERE flight_id = ? AND status = 'registered'";
    $stmt = $db->prepare($update_bookings);
    $stmt->execute([$flight_id]);

    $db->commit();

    $_SESSION['success'] = 'Flight marked as completed successfully';
    header('Location: ../../frontend/flight_info.php?id=' . $flight_id);
    exit;

} catch (PDOException $e) {
    $db->rollBack();
    $_SESSION['error'] = 'Database error: ' . $e->getMessage();
    header('Location: ../../frontend/company_home.php');
    exit;
}
?>