    <?php
    session_start();

    $flight_id = isset($_GET['id']) ? intval($_GET['id']) : 1;
    $db_error = true;
    $isLoggedIn = isset($_SESSION['user_id']);
    $isPassenger = $isLoggedIn && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'passenger';
    $already_booked = false;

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
        'is_completed' => false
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
                $segments_query = "SELECT * FROM flight_segments WHERE flight_id = ? ORDER BY sequence_number ASC";
                $stmt = $db->prepare($segments_query);
                $stmt->execute([$flight_id]);
                $segments = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $already_booked = false;
                if (isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'passenger') {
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

            /* Header */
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

            /* Container */
            .container {
                max-width: 1200px;
                margin: 40px auto;
                padding: 0 20px;
            }

            /* Flight Header Card */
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

            /* Route Display */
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

            /* Info Grid */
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

            /* Flight Path */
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

            /* Company Info */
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

            /* Booking Section */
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

            .booking-info {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                margin-top: 20px;
                font-size: 0.9rem;
                color: #666;
            }

            /* Alert Messages */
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

            /* Layout */
            .content-layout {
                display: grid;
                grid-template-columns: 1fr 400px;
                gap: 30px;
                align-items: start;
            }

            /* Responsive */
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
        </style>
    </head>
    <body>
        <!-- Header -->
        <header class="header">
            <nav class="nav-container">
                <a href="index.php" class="logo">
                    <img src="uploads/logo.jpeg" alt="Logo" class="company-logo">
                    Travelio
                </a>
                <div class="nav-links">
                    <a href="company_home.php" class="btn-back">← Back to Home</a>
                </div>
            </nav>
        </header>

        <!-- Main Content -->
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
            
            <!-- Flight Header -->
            <div class="flight-header-card">
                <div class="flight-title">
                    <div class="title-left">
                        <h1><?php echo htmlspecialchars($flight['name']); ?></h1>
                        <div class="flight-code-badge"><?php echo htmlspecialchars($flight['flight_code']); ?></div>
                        <div class="company-info">
                            <span>Operated by <strong><?php echo htmlspecialchars($flight['company_name']); ?></strong></span>
                        </div>
                    </div>
                    <div>
                        <?php if ($flight['is_completed']): ?>
                            <div class="status-badge status-completed">Flight Completed</div>
                        <?php elseif ($available_seats > 0): ?>
                            <div class="status-badge status-available">Available</div>
                        <?php else: ?>
                            <div class="status-badge status-full">Fully Booked</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Route Display -->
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

                <!-- Info Grid -->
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

            <!-- Content Layout -->
            <div class="content-layout">
                <div>
                    <!-- Flight Path -->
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

                    <!-- Company Info -->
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

                <!-- Booking Section -->
                <div class="booking-section">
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
                        <button id="start-chat-btn" 
                                class="btn-message" 
                                data-company-id="<?php echo $flight['company_id']; ?>" 
                                data-flight-name="<?php echo htmlspecialchars($flight['name']); ?>">
                                Message Company
                        </button>

                        <div class="booking-info">
                            ℹ️ Your booking will be confirmed instantly and you'll receive all flight details
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#start-chat-btn').on('click', function() {
            const companyId = $(this).data('company-id');
            const flightName = $(this).data('flight-name');
            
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