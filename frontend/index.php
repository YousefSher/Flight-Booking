<?php
session_start();

// Initialize variables
$featured_flights = [];
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['name'] : '';
$userType = $isLoggedIn ? $_SESSION['user_type'] : '';
$db_error = true; // Temporarily disabled database connection

// Database connection temporarily disabled
// Uncomment and fix backend/config/db.php to enable database features
/*
try {
    require_once __DIR__ . '/../backend/config/db.php';
    $database = new Database();
    $db = $database->connect();

    if ($db) {
        $db_error = false;
        // Fetch featured flights
        $query = "SELECT f.*, u.name as company_name, 
                  fs_first.city_from as origin, fs_last.city_to as destination,
                  fs_first.start_datetime as departure_time, fs_last.end_datetime as arrival_time,
                  COUNT(DISTINCT b.id) as booked_seats
                  FROM flights f
                  JOIN users u ON f.company_id = u.id
                  LEFT JOIN flight_segments fs_first ON f.id = fs_first.flight_id AND fs_first.sequence_number = 1
                  LEFT JOIN flight_segments fs_last ON f.id = fs_last.flight_id AND fs_last.sequence_number = (
                      SELECT MAX(sequence_number) FROM flight_segments WHERE flight_id = f.id
                  )
                  LEFT JOIN bookings b ON f.id = b.flight_id
                  WHERE f.is_completed = FALSE
                  GROUP BY f.id
                  ORDER BY f.created_at DESC
                  LIMIT 6";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $featured_flights = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $db_error = true;
}
*/
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flight Booking - Your Journey Begins Here</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        }

        .logo::before {
            content: "✈";
            font-size: 2rem;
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

        .btn {
            padding: 10px 25px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-primary {
            background: white;
            color: #667eea;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .btn-outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-outline:hover {
            background: white;
            color: #667eea;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 20px;
            text-align: center;
        }

        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .hero p {
            font-size: 1.3rem;
            margin-bottom: 40px;
            opacity: 0.95;
        }

        /* Search Box */
        .search-box {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 900px;
            margin: -60px auto 0;
            position: relative;
            z-index: 10;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-search {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.3s;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 60px 20px;
        }

        /* Section Titles */
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-title h2 {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 10px;
        }

        .section-title p {
            color: #666;
            font-size: 1.1rem;
        }

        /* Flight Cards */
        .flights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .flight-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .flight-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .flight-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .flight-code {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .company-name {
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .flight-body {
            padding: 25px;
        }

        .route {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px dashed #e0e0e0;
        }

        .city {
            flex: 1;
            text-align: center;
        }

        .city-name {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }

        .city-time {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .route-arrow {
            flex: 0 0 60px;
            text-align: center;
            color: #667eea;
            font-size: 2rem;
        }

        .flight-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .detail-item {
            text-align: center;
        }

        .detail-label {
            color: #999;
            font-size: 0.85rem;
            margin-bottom: 5px;
        }

        .detail-value {
            color: #333;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .price {
            color: #667eea;
        }

        .seats {
            color: #4caf50;
        }

        .flight-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-view {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.3s;
        }

        .btn-view:hover {
            transform: translateX(5px);
        }

        /* Features Section */
        .features {
            background: white;
            padding: 60px 20px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .feature-item {
            text-align: center;
        }

        .feature-icon {
            font-size: 3rem;
            margin-bottom: 20px;
        }

        .feature-item h3 {
            color: #333;
            margin-bottom: 10px;
        }

        .feature-item p {
            color: #666;
        }

        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 30px 20px;
            margin-top: 60px;
        }

        .footer p {
            opacity: 0.8;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .flights-grid {
                grid-template-columns: 1fr;
            }

            .nav-links {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <nav class="nav-container">
            <div class="logo">SkyBooker</div>
            <div class="nav-links">
                <?php if ($isLoggedIn): ?>
                    <?php if ($userType === 'passenger'): ?>
                        <a href="search.php">Search Flights</a>
                        <a href="passenger_profile.php">My Bookings</a>
                        <a href="messages.php">Messages</a>
                    <?php endif; ?>
                    <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
                    <a href="../backend/auth/login.php?logout=true" class="btn btn-outline">Logout</a>
                <?php else: ?>
                    <a href="search.php">Search Flights</a>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Find Your Perfect Flight</h1>
            <p>Book flights to your dream destination with the best prices and service</p>
        </div>
    </section>

    <!-- Search Box -->
    <div class="container">
        <div class="search-box">
            <form action="search.php" method="GET" class="search-form">
                <div class="form-group">
                    <label for="from">From</label>
                    <input type="text" id="from" name="from" placeholder="Departure City" required>
                </div>
                <div class="form-group">
                    <label for="to">To</label>
                    <input type="text" id="to" name="to" placeholder="Arrival City" required>
                </div>
                <div class="form-group">
                    <label for="date">Departure Date</label>
                    <input type="date" id="date" name="date" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-search">Search Flights</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Featured Flights -->
    <div class="container">
        <div class="section-title">
            <h2>Featured Flights</h2>
            <p>Discover our most popular destinations</p>
        </div>

        <?php if ($db_error): ?>
            <div style="background: #fff3cd; border: 1px solid #ffc107; color: #856404; padding: 20px; border-radius: 10px; text-align: center; margin-bottom: 30px;">
                <strong>⚠️ Database Connection Error</strong><br>
                <small>The page is displaying in demo mode. Please fix the database configuration to see live data.</small>
            </div>
        <?php endif; ?>

        <?php if (count($featured_flights) > 0): ?>
            <div class="flights-grid">
                <?php foreach ($featured_flights as $flight): ?>
                    <?php
                    $available_seats = $flight['max_passengers'] - $flight['booked_seats'];
                    $departure_date = date('M d, H:i', strtotime($flight['departure_time']));
                    $arrival_date = date('M d, H:i', strtotime($flight['arrival_time']));
                    ?>
                    <div class="flight-card">
                        <div class="flight-header">
                            <div class="flight-code"><?php echo htmlspecialchars($flight['flight_code']); ?></div>
                            <div class="company-name"><?php echo htmlspecialchars($flight['company_name']); ?></div>
                        </div>
                        <div class="flight-body">
                            <div class="route">
                                <div class="city">
                                    <div class="city-name"><?php echo htmlspecialchars($flight['origin']); ?></div>
                                    <div class="city-time"><?php echo $departure_date; ?></div>
                                </div>
                                <div class="route-arrow">→</div>
                                <div class="city">
                                    <div class="city-name"><?php echo htmlspecialchars($flight['destination']); ?></div>
                                    <div class="city-time"><?php echo $arrival_date; ?></div>
                                </div>
                            </div>
                            <div class="flight-details">
                                <div class="detail-item">
                                    <div class="detail-label">Price</div>
                                    <div class="detail-value price">$<?php echo number_format($flight['fee_per_passenger'], 2); ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Available Seats</div>
                                    <div class="detail-value seats"><?php echo $available_seats; ?></div>
                                </div>
                            </div>
                            <div class="flight-footer">
                                <a href="flight_info.php?id=<?php echo $flight['id']; ?>" class="btn-view">View Details →</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #666; font-size: 1.2rem;">No flights available at the moment. Check back soon!</p>
        <?php endif; ?>
    </div>

    <!-- Features Section -->
    <section class="features">
        <div class="section-title">
            <h2>Why Choose Us</h2>
            <p>Experience the best flight booking service</p>
        </div>
        <div class="features-grid">
            <div class="feature-item">
                <div class="feature-icon">💰</div>
                <h3>Best Prices</h3>
                <p>Find the most competitive prices for your flights</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">⚡</div>
                <h3>Fast Booking</h3>
                <p>Book your flight in just a few clicks</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">🛡️</div>
                <h3>Secure Payment</h3>
                <p>Your transactions are safe and secure</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon">📱</div>
                <h3>24/7 Support</h3>
                <p>Get help anytime you need it</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Flight Booking System. All rights reserved.</p>
    </footer>
</body>
</html>
