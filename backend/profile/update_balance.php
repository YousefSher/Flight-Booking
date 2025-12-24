<?php
// backend/passenger/update_balance.php
session_start();

// Check authentication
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
    // Validate amount is provided
    if (!isset($_POST['amount'])) {
        throw new Exception("Amount is required");
    }

    $amount = floatval($_POST['amount']);

    // Validate amount is positive
    if ($amount <= 0) {
        throw new Exception("Amount must be positive");
    }

    $db->beginTransaction();

    // Get current account
    $stmt = $db->prepare("SELECT id, balance FROM accounts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        throw new Exception("Account not found");
    }

    // Calculate new balance
    $new_balance = $account['balance'] + $amount;

    // Update account balance
    $stmt = $db->prepare("UPDATE accounts SET balance = ? WHERE id = ?");
    $stmt->execute([$new_balance, $account['id']]);

    // Record transaction in account_transactions table
    $stmt = $db->prepare("
        INSERT INTO account_transactions (account_id, amount) 
        VALUES (?, ?)
    ");
    $stmt->execute([$account['id'], $amount]);

    $db->commit();

    // Return success with new balance
    echo json_encode([
        'success' => true,
        'new_balance' => number_format($new_balance, 2, '.', ''),
        'message' => 'Balance updated successfully'
    ]);

} catch (Exception $e) {
    // Rollback on error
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