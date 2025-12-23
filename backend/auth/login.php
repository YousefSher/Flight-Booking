<?php
session_start();

/* =========================
   Database Configuration
   ========================= */
$host = "localhost";
$dbname = "flight_booking_db";
$username = "root";       // default XAMPP
$password = "";           // default XAMPP

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Database connection failed");
}

/* =========================
   Validate Request
   ========================= */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$pass  = $_POST["password"] ?? "";

if (empty($email) || empty($pass)) {
    die("Email and password are required");
}

/* =========================
   Fetch User
   ========================= */
$sql = "SELECT id, user_type, name, email, password
        FROM users
        WHERE email = :email
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute(["email" => $email]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Invalid email or password");
}

/* =========================
   Verify Password
   ========================= */
if (!password_verify($pass, $user["password"])) {
    die("Invalid email or password");
}

/* =========================
   Login Success
   ========================= */
session_regenerate_id(true);

$_SESSION["user_id"]   = $user["id"];
$_SESSION["user_type"] = $user["user_type"];
$_SESSION["name"]      = $user["name"];
$_SESSION["email"]     = $user["email"];

/* =========================
   Redirect by User Type
   ========================= */
if ($user["user_type"] === "company") {
      header("Location: ../../frontend/company_home.php");
} else {
   header("Location: ../../frontend/passenger_home.php");
}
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