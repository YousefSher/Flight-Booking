<?php
session_start();
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/login.php");
    exit;
}

$db = (new Database())->connect();

$email = trim($_POST["email"] ?? "");
$pass  = $_POST["password"] ?? "";

if ($email === "" || $pass === "") {
    die("Email and password are required");
}

$stmt = $db->prepare("
    SELECT id, user_type, name, email, password
    FROM users
    WHERE email = ?
    LIMIT 1
");
$stmt->execute([$email]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($pass, $user["password"])) {
    die("Invalid email or password");
}

session_regenerate_id(true);

$_SESSION["user_id"]   = $user["id"];
$_SESSION["user_type"] = $user["user_type"];
$_SESSION["name"]      = $user["name"];
$_SESSION["email"]     = $user["email"];

header(
    "Location: ../../frontend/" .
    ($user["user_type"] === "company" ? "company_home.php" : "passenger_home.php")
);
exit;




/*<?php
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
?>*/