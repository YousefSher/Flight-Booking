<?php
session_start();

function checkCompanyAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    if ($_SESSION['user_type'] !== 'company') {
        header("Location: passenger_home.php?error=unauthorized");
        exit;
    }
}
?>