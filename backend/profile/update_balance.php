<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'passenger') {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Invalid request method']));
}

$db = (new Database())->connect();
$user_id = $_SESSION['user_id'];

try {
    if (!isset($_POST['amount'])) {
        throw new Exception("Amount is required");
    }

    $amount = floatval($_POST['amount']);

    if ($amount <= 0) {
        throw new Exception("Amount must be positive");
    }

    $db->beginTransaction();

    $stmt = $db->prepare("SELECT id, balance FROM accounts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        throw new Exception("Account not found");
    }

    $new_balance = $account['balance'] + $amount;

    $stmt = $db->prepare("UPDATE accounts SET balance = ? WHERE id = ?");
    $stmt->execute([$new_balance, $account['id']]);

    $stmt = $db->prepare("
        INSERT INTO account_transactions (account_id, amount) 
        VALUES (?, ?)
    ");
    $stmt->execute([$account['id'], $amount]);

    $db->commit();

    echo json_encode([
        'success' => true,
        'new_balance' => number_format($new_balance, 2, '.', ''),
        'message' => 'Balance updated successfully'
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>