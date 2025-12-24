<?php
// backend/bookings/book_flight.php
session_start();
require_once  '../config/db.php';

// Authorization: Only passengers can book
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'passenger') {
    $_SESSION['error'] = "Unauthorized access.";
    header("Location: ../../frontend/index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['flight_id'])) {
    $passenger_id = $_SESSION['user_id'];
    $flight_id = (int)$_POST['flight_id'];
    $payment_method = $_POST['payment_method']; // 'cash' or 'balance'

    try {
        $database = new Database();
        $db = $database->connect();
        
        // Force exceptions so errors are caught by the catch block
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $db->beginTransaction();

        // 1. Fetch Flight Details including company_id and Account Balance with a lock
        $query = "SELECT f.fee_per_passenger, f.max_passengers, f.company_id, a.balance, a.id as account_id,
                    (SELECT COUNT(*) FROM bookings WHERE flight_id = f.id) as current_bookings
                  FROM flights f
                  JOIN accounts a ON a.user_id = :p_id
                  WHERE f.id = :f_id FOR UPDATE";
        
        $stmt = $db->prepare($query);
        $stmt->execute([':p_id' => $passenger_id, ':f_id' => $flight_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            throw new Exception("Flight or Account not found.");
        }

        // Check seat availability
        if ($data['current_bookings'] >= $data['max_passengers']) {
            throw new Exception("This flight is fully booked.");
        }

        // 2. Updated Payment & Status Logic
        // ENUM options: 'pending' (Cash), 'registered' (Balance)
        $status = 'pending'; 

        if ($payment_method === 'balance') {
            if ($data['balance'] < $data['fee_per_passenger']) {
                throw new Exception("Insufficient account balance. Current: $" . number_format($data['balance'], 2));
            }
            
            // Deduct from passenger account
            $updatePassengerAccount = $db->prepare("UPDATE accounts SET balance = balance - ? WHERE user_id = ?");
            $updatePassengerAccount->execute([$data['fee_per_passenger'], $passenger_id]);
            
            // Record passenger transaction (negative for deduction)
            $passengerTransaction = $db->prepare("INSERT INTO account_transactions (account_id, amount) VALUES (?, ?)");
            $passengerTransaction->execute([$data['account_id'], -$data['fee_per_passenger']]);
            
            // Get or create company account
            $companyAccountQuery = $db->prepare("SELECT id, balance FROM accounts WHERE user_id = ?");
            $companyAccountQuery->execute([$data['company_id']]);
            $companyAccount = $companyAccountQuery->fetch(PDO::FETCH_ASSOC);
            
            if (!$companyAccount) {
                // Create company account if it doesn't exist
                $createCompanyAccount = $db->prepare("INSERT INTO accounts (user_id, balance) VALUES (?, ?)");
                $createCompanyAccount->execute([$data['company_id'], $data['fee_per_passenger']]);
                $companyAccountId = $db->lastInsertId();
            } else {
                // Add to company account
                $updateCompanyAccount = $db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");
                $updateCompanyAccount->execute([$data['fee_per_passenger'], $companyAccount['id']]);
                $companyAccountId = $companyAccount['id'];
            }
            
            // Record company transaction (positive for credit)
            $companyTransaction = $db->prepare("INSERT INTO account_transactions (account_id, amount) VALUES (?, ?)");
            $companyTransaction->execute([$companyAccountId, $data['fee_per_passenger']]);
            
            // Use 'registered' for paid bookings per your ENUM
            $status = 'registered'; 
        }

        // 3. Insert the Booking record into your columns
        $insert = "INSERT INTO bookings (passenger_id, flight_id, status, booked_at) VALUES (?, ?, ?, NOW())";
        $stmt = $db->prepare($insert);
        $stmt->execute([$passenger_id, $flight_id, $status]);

        $db->commit();
        $_SESSION['success'] = "Flight booked successfully! Payment method: " . ucfirst($payment_method);
        header("Location: ../../frontend/flight_info.php?id=" . $flight_id);
        exit;

    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        $_SESSION['error'] = "Booking Failed: " . $e->getMessage();
        header("Location: ../../frontend/flight_info.php?id=" . $flight_id);
        exit;
    }
}
?>