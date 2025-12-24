    <?php
    session_start();

    $flight_id = isset($_GET['id']) ? intval($_GET['id']) : 1;
    $db_error = true;
    $isLoggedIn = isset($_SESSION['user_id']);
    $isPassenger = $isLoggedIn && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'passenger';
    $isCompany = $isLoggedIn && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'company';
    $isOwner = false;
    $already_booked = false;
    $bookings = [];

    $flight = [
        'id' => $flight_id,
        'name' => 'Flight to Paradise',
        'flight_code' => 'SK-' . str_pad($flight_id, 4, '0', STR_PAD_LEFT),
        'company_name' => 'SkyWings Airlines',
        'company_email' => 'info@skywings.com',
        'company_phone' => '+1-800-SKY-WING',
        'company_bio' => 'Leading airline providing exceptional service for over 20 years',
        'company_address' => '123 Airport Boulevard, Sky City',
        'fee_per_passenger' => 299.99,
        'max_passengers' => 150,
        'booked_seats' => 45,
        'is_completed' => false,
        'is_cancelled' => false
    ];

    $segments = [
        [
            'id' => 1,
            'city_from' => 'New York',
            'city_to' => 'London',
            'start_datetime' => date('Y-m-d H:i:s', strtotime('+3 days 10:00')),
            'end_datetime' => date('Y-m-d H:i:s', strtotime('+3 days 18:30')),
            'sequence_number' => 1
        ]
    ];

    $available_seats = $flight['max_passengers'] - $flight['booked_seats'];

    try {
        require_once __DIR__ . '/../backend/config/db.php';
        $database = new Database();
        $db = $database->connect();

        if ($db) {
            $db_error = false;
            $flight_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

            if ($flight_id === 0) {
                header('Location: passenger_home.php');
                exit;
            }

            $query = "SELECT f.*, u.name as company_name, u.email as company_email, u.telephone as company_phone,
                    c.bio as company_bio, c.address as company_address,
                    COUNT(DISTINCT b.id) as booked_seats
                    FROM flights f
                    JOIN users u ON f.company_id = u.id
                    JOIN companies c ON f.company_id = c.user_id
                    LEFT JOIN bookings b ON f.id = b.flight_id
                    WHERE f.id = ?
                    GROUP BY f.id";
            $stmt = $db->prepare($query);
            $stmt->execute([$flight_id]);
            $flight = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($flight) {
                // Check if logged-in company owns this flight
                if ($isCompany && $_SESSION['user_id'] == $flight['company_id']) {
                    $isOwner = true;
                    
                    // Get all bookings for this flight
                    $bookings_query = "SELECT b.id, b.status, b.booked_at, 
                                    u.name as passenger_name, u.email as passenger_email, 
                                    u.telephone as passenger_phone
                                    FROM bookings b
                                    JOIN users u ON b.passenger_id = u.id
                                    WHERE b.flight_id = ?
                                    ORDER BY b.status ASC, b.booked_at DESC";
                    $stmt = $db->prepare($bookings_query);
                    $stmt->execute([$flight_id]);
                    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                $segments_query = "SELECT * FROM flight_segments WHERE flight_id = ? ORDER BY sequence_number ASC";
                $stmt = $db->prepare($segments_query);
                $stmt->execute([$flight_id]);
                $segments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $already_booked = false;
                if ($isPassenger) {
                    $booking_check = "SELECT id FROM bookings WHERE passenger_id = ? AND flight_id = ?";
                    $stmt = $db->prepare($booking_check);
                    $stmt->execute([$_SESSION['user_id'], $flight_id]);
                    $already_booked = $stmt->fetch() ? true : false;
                }

                $available_seats = $flight['max_passengers'] - $flight['booked_seats'];
            }
        }
    } catch (Exception $e) {
        $db_error = true;
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($flight['name']); ?> - Flight Details</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                line-height: 1.6;
                color: #333;
                background: #f5f7fa;
            }

            .header {
                background: #006ce4;
                color: white;
                padding: 1rem 0;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }

            .nav-container {
                max-width: 1200px;
                margin: 0 auto;
                padding: 0 20px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .logo {
                font-size: 1.8rem;
                font-weight: bold;
                display: flex;
                align-items: center;
                gap: 10px;
                text-decoration: none;
                color: white;
            }

            .company-logo {
                height: 40px;
                width: 40px;
                border-radius: 6px;
                object-fit: cover;
                background: #fff;
            }

            .nav-links {
                display: flex;
                gap: 25px;
                align-items: center;
            }

            .nav-links a {
                color: white;
                text-decoration: none;
                font-weight: 500;
                transition: opacity 0.3s;
            }

            .nav-links a:hover {
                opacity: 0.8;
            }

            .btn-back {
                background: rgba(255, 255, 255, 0.2);
                padding: 8px 20px;
                border-radius: 20px;
                text-decoration: none;
                color: white;
                transition: background 0.3s;
            }

            .btn-back:hover {
                background: rgba(255, 255, 255, 0.3);
            }

            .container {
                max-width: 1200px;
                margin: 40px auto;
                padding: 0 20px;
            }

            .flight-header-card {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                margin-bottom: 30px;
            }

            .flight-title {
                display: flex;
                justify-content: space-between;
                align-items: start;
                margin-bottom: 30px;
                flex-wrap: wrap;
                gap: 20px;
            }

            .title-left h1 {
                font-size: 2.5rem;
                color: #333;
                margin-bottom: 10px;
            }

            .flight-code-badge {
                background: #006ce4;
                color: white;
                padding: 8px 20px;
                border-radius: 25px;
                font-weight: bold;
                display: inline-block;
            }

            .company-info {
                display: flex;
                align-items: center;
                gap: 15px;
                margin-top: 15px;
            }

            .company-info span {
                color: #666;
                font-size: 1.1rem;
            }

            .status-badge {
                padding: 10px 20px;
                border-radius: 25px;
                font-weight: bold;
                text-align: center;
            }

            .status-available {
                background: #e8f5e9;
                color: #2e7d32;
            }

            .status-full {
                background: #ffebee;
                color: #c62828;
            }

            .status-completed {
                background: #e0e0e0;
                color: #616161;
            }

            .status-cancelled {
                background: #ffebee;
                color: #d32f2f;
            }

            .route-display {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 30px;
                background: rgba(0, 108, 228, 0.1);
                border-radius: 15px;
                margin-bottom: 30px;
            }

            .route-point {
                flex: 1;
                text-align: center;
            }

            .route-city {
                font-size: 2.5rem;
                font-weight: bold;
                color: #333;
                margin-bottom: 10px;
            }

            .route-time {
                color: #666;
                font-size: 1.1rem;
            }

            .route-date {
                color: #999;
                font-size: 0.9rem;
                margin-top: 5px;
            }

            .route-connector {
                flex: 0 0 150px;
                display: flex;
                flex-direction: column;
                align-items: center;
                position: relative;
            }

            .plane-icon {
                font-size: 3rem;
                color: #006ce4;
                transform: rotate(90deg);
            }

            .duration {
                margin-top: 10px;
                color: #666;
                font-weight: 600;
            }

            .info-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }

            .info-item {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 10px;
                text-align: center;
            }

            .info-label {
                color: #999;
                font-size: 0.9rem;
                margin-bottom: 8px;
                text-transform: uppercase;
                letter-spacing: 1px;
            }

            .info-value {
                color: #333;
                font-size: 1.5rem;
                font-weight: bold;
            }

            .price-value {
                color: #006ce4;
                font-size: 2rem;
            }

            .flight-path {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                margin-bottom: 30px;
            }

            .flight-path h2 {
                margin-bottom: 30px;
                color: #333;
            }

            .segments-timeline {
                position: relative;
                padding-left: 40px;
            }

            .segment {
                position: relative;
                padding-bottom: 40px;
            }

            .segment:last-child {
                padding-bottom: 0;
            }

            .segment::before {
                content: '';
                position: absolute;
                left: -25px;
                top: 0;
                width: 15px;
                height: 15px;
                background: #006ce4;
                border-radius: 50%;
                border: 3px solid white;
                box-shadow: 0 0 0 2px #006ce4;
            }

            .segment:not(:last-child)::after {
                content: '';
                position: absolute;
                left: -18px;
                top: 15px;
                width: 2px;
                height: calc(100% - 15px);
                background: #e0e0e0;
            }

            .segment-content {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 10px;
            }

            .segment-route {
                display: flex;
                align-items: center;
                gap: 15px;
                margin-bottom: 15px;
            }

            .segment-city {
                font-size: 1.3rem;
                font-weight: bold;
                color: #333;
            }

            .segment-arrow {
                color: #006ce4;
                font-size: 1.5rem;
            }

            .segment-times {
                display: flex;
                gap: 30px;
                color: #666;
                flex-wrap: wrap;
            }

            .time-info {
                display: flex;
                flex-direction: column;
            }

            .time-label {
                font-size: 0.85rem;
                color: #999;
                margin-bottom: 5px;
            }

            .time-value {
                font-weight: 600;
            }

            .company-card {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                margin-bottom: 30px;
            }

            .company-card h2 {
                margin-bottom: 20px;
                color: #333;
            }

            .company-details {
                display: grid;
                gap: 20px;
            }

            .detail-row {
                display: flex;
                align-items: start;
                gap: 15px;
            }

            .detail-icon {
                font-size: 1.5rem;
                width: 40px;
                text-align: center;
            }

            .detail-content h3 {
                color: #666;
                font-size: 0.9rem;
                font-weight: 500;
                margin-bottom: 5px;
            }

            .detail-content p {
                color: #333;
                font-size: 1.1rem;
            }

            .booking-section {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                position: sticky;
                top: 20px;
            }

            .booking-section h3 {
                margin-bottom: 20px;
                color: #333;
            }

            .price-display {
                text-align: center;
                padding: 30px;
                background: rgba(0, 108, 228, 0.1);
                border-radius: 10px;
                margin-bottom: 25px;
            }

            .price-label {
                color: #666;
                font-size: 0.9rem;
                margin-bottom: 10px;
            }

            .price-amount {
                color: #006ce4;
                font-size: 3rem;
                font-weight: bold;
            }

            .btn-book {
                width: 100%;
                padding: 15px;
                background: #006ce4;
                color: white;
                border: none;
                border-radius: 10px;
                font-size: 1.2rem;
                font-weight: bold;
                cursor: pointer;
                transition: transform 0.3s, box-shadow 0.3s;
                text-decoration: none;
                display: block;
                text-align: center;
            }

            .btn-book:hover:not(:disabled) {
                transform: translateY(-2px);
                box-shadow: 0 5px 20px rgba(0, 108, 228, 0.4);
            }

            .btn-book:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }

            .btn-booked {
                background: #4caf50;
            }

            .btn-complete {
                background: #4caf50;
                margin-bottom: 15px;
            }

            .btn-cancel {
                background: #f44336;
            }

            .booking-info {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                margin-top: 20px;
                font-size: 0.9rem;
                color: #666;
            }

            .alert {
                padding: 15px 20px;
                border-radius: 8px;
                margin-bottom: 20px;
            }

            .alert-info {
                background: #e3f2fd;
                color: #1565c0;
            }

            .alert-warning {
                background: #fff3e0;
                color: #e65100;
            }

            .alert-success {
                background: #e8f5e9;
                color: #2e7d32;
            }

            .content-layout {
                display: grid;
                grid-template-columns: 1fr 400px;
                gap: 30px;
                align-items: start;
            }

            .btn-message {
                width: 100%;
                padding: 12px;
                background: white;
                color: #006ce4;
                border: 2px solid #006ce4;
                border-radius: 10px;
                font-size: 1.1rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s;
                text-decoration: none;
                display: block;
                text-align: center;
                margin-top: 15px;
            }

            .btn-message:hover {
                background: #f0f7ff;
                border-color: #0056b3;
                color: #0056b3;
            }

            /* Bookings Management */
            .bookings-section {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                margin-bottom: 30px;
            }

            .bookings-section h2 {
                margin-bottom: 30px;
                color: #333;
            }

            .booking-tabs {
                display: flex;
                gap: 10px;
                margin-bottom: 25px;
                border-bottom: 2px solid #e0e0e0;
            }

            .tab-btn {
                padding: 12px 24px;
                background: none;
                border: none;
                border-bottom: 3px solid transparent;
                font-size: 1rem;
                font-weight: 600;
                color: #666;
                cursor: pointer;
                transition: all 0.3s;
            }

            .tab-btn.active {
                color: #006ce4;
                border-bottom-color: #006ce4;
            }

            .tab-btn:hover {
                color: #006ce4;
            }

            .bookings-list {
                display: none;
            }

            .bookings-list.active {
                display: block;
            }

            .booking-card {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 10px;
                margin-bottom: 15px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 20px;
            }

            .booking-passenger-info {
                flex: 1;
            }

            .booking-passenger-info h4 {
                color: #333;
                margin-bottom: 8px;
                font-size: 1.1rem;
            }

            .booking-passenger-info p {
                color: #666;
                font-size: 0.9rem;
                margin: 4px 0;
            }

            .booking-actions {
                display: flex;
                gap: 10px;
            }

            .btn-register {
                padding: 8px 20px;
                background: #4caf50;
                color: white;
                border: none;
                border-radius: 6px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s;
            }

            .btn-register:hover {
                background: #45a049;
            }

            .no-bookings {
                text-align: center;
                padding: 40px;
                color: #999;
            }

            @media (max-width: 1024px) {
                .content-layout {
                    grid-template-columns: 1fr;
                }

                .booking-section {
                    position: static;
                }
            }

            @media (max-width: 768px) {
                .route-display {
                    flex-direction: column;
                    gap: 20px;
                }

                .route-connector {
                    transform: rotate(90deg);
                }

                .flight-title {
                    flex-direction: column;
                }

                .route-city {
                    font-size: 2rem;
                }

                .info-grid {
                    grid-template-columns: 1fr;
                }

                .booking-card {
                    flex-direction: column;
                    align-items: flex-start;
                }

                .booking-actions {
                    width: 100%;
                }

                .btn-register {
                    flex: 1;
                }
            }
        </style>
    </head>
    <body>
        <header class="header">
            <nav class="nav-container">
                <a href="index.php" class="logo">
                    <img src="uploads/logo.jpeg" alt="Logo" class="company-logo">
                    Travelio
                </a>
                <div class="nav-links">
                    <a href="<?php echo $isCompany ? 'company_home.php' : 'passenger_home.php'; ?>" class="btn-back">← Back to Home</a>
                </div>
            </nav>
        </header>

        <div class="container">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <strong>Success!</strong> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-warning">
                    <strong>Error:</strong> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if ($db_error): ?>
                <div style="background: #fff3cd; border: 1px solid #ffc107; color: #856404; padding: 20px; border-radius: 10px; text-align: center; margin-bottom: 30px;">
                    <strong>⚠️ Database Connection Error</strong><br>
                    <small>Displaying demo flight data. Please fix the database configuration to see live data.</small>
                </div>
            <?php endif; ?>
            
            <div class="flight-header-card">
                <div class="flight-title">
                    <div class="title-left">
                        <h1><?php echo htmlspecialchars($flight['name']); ?></h1>
                        <div class="flight-code-badge">Flight code: <?php echo htmlspecialchars($flight['flight_code']); ?></div>
                        <div class="flight-code-badge">Flight <i></i>d: <?php echo htmlspecialchars($flight['id']); ?></div>
                        <div class="company-info">
                            <span>Operated by <strong><?php echo htmlspecialchars($flight['company_name']); ?></strong></span>
                        </div>
                    </div>
                    <div>
                        <?php if ($flight['is_cancelled']): ?>
                            <div class="status-badge status-cancelled">Flight Cancelled</div>
                        <?php elseif ($flight['is_completed']): ?>
                            <div class="status-badge status-completed">Flight Completed</div>
                        <?php elseif ($available_seats > 0): ?>
                            <div class="status-badge status-available">Available</div>
                        <?php else: ?>
                            <div class="status-badge status-full">Fully Booked</div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (count($segments) > 0): ?>
                    <div class="route-display">
                        <div class="route-point">
                            <div class="route-city"><?php echo htmlspecialchars($segments[0]['city_from']); ?></div>
                            <div class="route-time"><?php echo date('H:i', strtotime($segments[0]['start_datetime'])); ?></div>
                            <div class="route-date"><?php echo date('D, M d, Y', strtotime($segments[0]['start_datetime'])); ?></div>
                        </div>
                        <div class="route-connector">
                            <div class="plane-icon">✈</div>
                            <?php
                            $first_segment = $segments[0];
                            $last_segment = end($segments);
                            $duration_seconds = strtotime($last_segment['end_datetime']) - strtotime($first_segment['start_datetime']);
                            $hours = floor($duration_seconds / 3600);
                            $minutes = floor(($duration_seconds % 3600) / 60);
                            ?>
                            <div class="duration"><?php echo $hours; ?>h <?php echo $minutes; ?>m</div>
                        </div>
                        <div class="route-point">
                            <div class="route-city"><?php echo htmlspecialchars($last_segment['city_to']); ?></div>
                            <div class="route-time"><?php echo date('H:i', strtotime($last_segment['end_datetime'])); ?></div>
                            <div class="route-date"><?php echo date('D, M d, Y', strtotime($last_segment['end_datetime'])); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Price per Passenger</div>
                        <div class="info-value price-value">$<?php echo number_format($flight['fee_per_passenger'], 2); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Available Seats</div>
                        <div class="info-value"><?php echo $available_seats; ?> / <?php echo $flight['max_passengers']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Total Stops</div>
                        <div class="info-value"><?php echo max(0, count($segments) - 1); ?></div>
                    </div>
                </div>
            </div>

            <div class="content-layout">
                <div>
                    <?php if ($isOwner && !empty($bookings)): ?>
                        <div class="bookings-section">
                            <h2>👥 Passenger Management</h2>
                            
                            <div class="booking-tabs">
                                <button class="tab-btn active" onclick="showTab('pending')">Pending</button>
                                <button class="tab-btn" onclick="showTab('registered')">Registered</button>
                                <button class="tab-btn" onclick="showTab('all')">All</button>
                            </div>

                            <div id="pending-list" class="bookings-list active">
                                <?php
                                $pending = array_filter($bookings, fn($b) => $b['status'] === 'pending');
                                if (count($pending) > 0):
                                    foreach ($pending as $booking):
                                ?>
                                    <div class="booking-card">
                                        <div class="booking-passenger-info">
                                            <h4><?php echo htmlspecialchars($booking['passenger_name']); ?></h4>
                                            <p>📧 <?php echo htmlspecialchars($booking['passenger_email']); ?></p>
                                            <p>📞 <?php echo htmlspecialchars($booking['passenger_phone']); ?></p>
                                            <p style="color: #999; font-size: 0.85rem;">Booked: <?php echo date('M d, Y H:i', strtotime($booking['booked_at'])); ?></p>
                                        </div>
                                        <div class="booking-actions">
                                            <form method="POST" action="../backend/flights/register_passenger.php" style="display: inline;">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" class="btn-register">✓ Register</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php
                                    endforeach;
                                else:
                                ?>
                                    <div class="no-bookings">No pending passengers</div>
                                <?php endif; ?>
                            </div>

                            <div id="registered-list" class="bookings-list">
                                <?php
                                $registered = array_filter($bookings, fn($b) => $b['status'] === 'registered');
                                if (count($registered) > 0):
                                    foreach ($registered as $booking):
                                ?>
                                    <div class="booking-card">
                                        <div class="booking-passenger-info">
                                            <h4><?php echo htmlspecialchars($booking['passenger_name']); ?> ✓</h4>
                                            <p>📧 <?php echo htmlspecialchars($booking['passenger_email']); ?></p>
                                            <p>📞 <?php echo htmlspecialchars($booking['passenger_phone']); ?></p>
                                            <p style="color: #4caf50; font-weight: 600; font-size: 0.85rem;">Registered</p>
                                        </div>
                                    </div>
                                <?php
                                    endforeach;
                                else:
                                ?>
                                    <div class="no-bookings">No registered passengers yet</div>
                                <?php endif; ?>
                            </div>

                            <div id="all-list" class="bookings-list">
                                <?php foreach ($bookings as $booking): ?>
                                    <div class="booking-card">
                                        <div class="booking-passenger-info">
                                            <h4><?php echo htmlspecialchars($booking['passenger_name']); ?></h4>
                                            <p>📧 <?php echo htmlspecialchars($booking['passenger_email']); ?></p>
                                            <p>📞 <?php echo htmlspecialchars($booking['passenger_phone']); ?></p>
                                            <p style="font-weight: 600; color: <?php 
                                                echo $booking['status'] === 'registered' ? '#4caf50' : 
                                                    ($booking['status'] === 'pending' ? '#ff9800' : 
                                                    ($booking['status'] === 'completed' ? '#2196f3' : '#f44336')); 
                                            ?>;">
                                                Status: <?php echo ucfirst($booking['status']); ?>
                                            </p>
                                        </div>
                                        <?php if ($booking['status'] === 'pending'): ?>
                                            <div class="booking-actions">
                                                <form method="POST" action="../backend/flights/register_passenger.php" style="display: inline;">
                                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                    <button type="submit" class="btn-register">✓ Register</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="flight-path">
                        <h2>✈️ Flight Journey</h2>
                        <div class="segments-timeline">
                            <?php foreach ($segments as $segment): ?>
                                <div class="segment">
                                    <div class="segment-content">
                                        <div class="segment-route">
                                            <span class="segment-city"><?php echo htmlspecialchars($segment['city_from']); ?></span>
                                            <span class="segment-arrow">→</span>
                                            <span class="segment-city"><?php echo htmlspecialchars($segment['city_to']); ?></span>
                                        </div>
                                        <div class="segment-times">
                                            <div class="time-info">
                                                <span class="time-label">Departure</span>
                                                <span class="time-value"><?php echo date('M d, Y H:i', strtotime($segment['start_datetime'])); ?></span>
                                            </div>
                                            <div class="time-info">
                                                <span class="time-label">Arrival</span>
                                                <span class="time-value"><?php echo date('M d, Y H:i', strtotime($segment['end_datetime'])); ?></span>
                                            </div>
                                            <?php
                                            $segment_duration = strtotime($segment['end_datetime']) - strtotime($segment['start_datetime']);
                                            $seg_hours = floor($segment_duration / 3600);
                                            $seg_minutes = floor(($segment_duration % 3600) / 60);
                                            ?>
                                            <div class="time-info">
                                                <span class="time-label">Duration</span>
                                                <span class="time-value"><?php echo $seg_hours; ?>h <?php echo $seg_minutes; ?>m</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="company-card">
                        <h2>🏢 About <?php echo htmlspecialchars($flight['company_name']); ?></h2>
                        <div class="company-details">
                            <?php if ($flight['company_bio']): ?>
                                <div class="detail-row">
                                    <div class="detail-icon">📝</div>
                                    <div class="detail-content">
                                        <h3>About</h3>
                                        <p><?php echo htmlspecialchars($flight['company_bio']); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="detail-row">
                                <div class="detail-icon">📧</div>
                                <div class="detail-content">
                                    <h3>Email</h3>
                                    <p><?php echo htmlspecialchars($flight['company_email']); ?></p>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-icon">📞</div>
                                <div class="detail-content">
                                    <h3>Phone</h3>
                                    <p><?php echo htmlspecialchars($flight['company_phone']); ?></p>
                                </div>
                            </div>
                            <?php if ($flight['company_address']): ?>
                                <div class="detail-row">
                                    <div class="detail-icon">📍</div>
                                    <div class="detail-content">
                                        <h3>Address</h3>
                                        <p><?php echo htmlspecialchars($flight['company_address']); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Booking/Company Actions Section -->
                <div class="booking-section">
                    <?php if ($isOwner): ?>
                        <h3>Flight Management</h3>
                        
                        <div class="price-display">
                            <div class="price-label">Price per Passenger</div>
                            <div class="price-amount">$<?php echo number_format($flight['fee_per_passenger'], 2); ?></div>
                        </div>

                        <?php if ($flight['is_cancelled']): ?>
                            <div class="alert alert-warning">
                                This flight has been cancelled
                            </div>
                            <button class="btn-book" disabled>Flight Cancelled</button>
                        <?php elseif ($flight['is_completed']): ?>
                            <div class="alert alert-success">
                                This flight has been completed
                            </div>
                            <button class="btn-book" disabled>Flight Completed</button>
                        <?php else: ?>
                            <form method="POST" action="../backend/flights/complete_flight.php" onsubmit="return confirm('Are you sure you want to mark this flight as completed? This action cannot be undone.');">
                                <input type="hidden" name="flight_id" value="<?php echo $flight_id; ?>">
                                <button type="submit" class="btn-book btn-complete">✓ Complete Flight</button>
                            </form>

                            <form method="POST" action="../backend/flights/cancel_flight.php" onsubmit="return confirm('Are you sure you want to cancel this flight? All registered passengers will be refunded. This action cannot be undone.');">
                                <input type="hidden" name="flight_id" value="<?php echo $flight_id; ?>">
                                <button type="submit" class="btn-book btn-cancel">✗ Cancel Flight</button>
                            </form>

                            <div class="booking-info">
                                ℹ️ Completing marks the flight as finished. Cancelling refunds all registered passengers.
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <h3>Book This Flight</h3>
                        
                        <div class="price-display">
                            <div class="price-label">Total Price</div>
                            <div class="price-amount">$<?php echo number_format($flight['fee_per_passenger'], 2); ?></div>
                        </div>

                        <?php if (!$isLoggedIn): ?>
                            <div class="alert alert-info">
                                Please <a href="login.php" style="color: inherit; font-weight: bold;">login</a> to book this flight
                            </div>
                            <a href="login.php" class="btn-book">Login to Book</a>
                        <?php elseif (!$isPassenger): ?>
                            <div class="alert alert-warning">
                                Only passengers can book flights
                            </div>
                        <?php elseif ($flight['is_cancelled']): ?>
                            <div class="alert alert-warning">
                                This flight has been cancelled
                            </div>
                            <button class="btn-book" disabled>Flight Cancelled</button>
                        <?php elseif ($flight['is_completed']): ?>
                            <div class="alert alert-warning">
                                This flight has been completed
                            </div>
                            <button class="btn-book" disabled>Flight Completed</button>
                        <?php elseif ($already_booked): ?>
                            <div class="alert alert-success">
                                ✓ You have already booked this flight
                            </div>
                            <button class="btn-book btn-booked" disabled>Already Booked</button>
                        <?php elseif ($available_seats <= 0): ?>
                            <div class="alert alert-warning">
                                This flight is fully booked
                            </div>
                            <button class="btn-book" disabled>Sold Out</button>
                        <?php else: ?>
                            <form action="../backend/bookings/book_flight.php" method="POST">
                                <input type="hidden" name="flight_id" value="<?php echo $flight_id; ?>">
                                
                                <div style="margin-bottom: 15px;">
                                    <label style="display: block; margin-bottom: 5px; font-weight: 600;">Payment Method:</label>
                                    <select name="payment_method" class="form-control" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ddd;">
                                        <option value="cash">Pay with Cash</option>
                                        <option value="balance">Pay with Account Balance</option>
                                    </select>
                                </div>

                                <button type="submit" class="btn-book">Confirm Booking</button>
                            </form>

                            <?php if (!$isOwner): ?>
                                <button id="start-chat-btn" 
                                        class="btn-message" 
                                        data-company-id="<?php echo $flight['company_id']; ?>" 
                                        data-flight-name="<?php echo htmlspecialchars($flight['name']); ?>">
                                    Message Company
                                </button>
                            <?php endif; ?>

                            <div class="booking-info">
                                ℹ️ Your booking will be confirmed instantly and you'll receive all flight details
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script>
            function showTab(tab) {
                // Hide all lists
                document.querySelectorAll('.bookings-list').forEach(list => {
                    list.classList.remove('active');
                });
                
                // Deactivate all tabs
                document.querySelectorAll('.tab-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                
                // Show selected list and activate button
                if (tab === 'pending') {
                    document.getElementById('pending-list').classList.add('active');
                    event.target.classList.add('active');
                } else if (tab === 'registered') {
                    document.getElementById('registered-list').classList.add('active');
                    event.target.classList.add('active');
                } else if (tab === 'all') {
                    document.getElementById('all-list').classList.add('active');
                    event.target.classList.add('active');
                }
            }

            $(document).ready(function() {
                $('#start-chat-btn').on('click', function() {
                    const btn = $(this);
                    const companyId = btn.data('company-id');
                    const flightName = btn.data('flight-name');
                    
                    btn.prop('disabled', true).html('Starting chat...');
                    
                    const initialMsg = "Hello, I have a question regarding the flight: " + flightName;

                    $.ajax({
                        url: '../backend/messages/send_message.php',
                        type: 'POST',
                        data: {
                            to_id: companyId,
                            content: initialMsg
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.status === 'success') {
                                window.location.href = "messages.php";
                            } else {
                                alert("Error starting chat: " + response.message);
                                btn.prop('disabled', false).html('Message Company');
                            }
                        },
                        error: function() {
                            alert("Connection error. Could not reach the messaging server.");
                            btn.prop('disabled', false).html('Message Company');
                        }
                    });
                });
            });
        </script>
    </body>
    </html>