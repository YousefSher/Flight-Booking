<?php
session_start();
if ($passwordMatches) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_type'] = $user['user_type'];
    
    if ($_SESSION['user_type'] === 'company') {
        header("Location: ../../frontend/company_home.php");
    } else {
        header("Location: ../../frontend/passenger_home.php");
    }
    exit;
}
?>