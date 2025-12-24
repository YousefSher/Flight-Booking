<?php
require_once "../backend/config/db.php";
require_once "../backend/flights/search_flights.php";
?>
<?php
session_start();

// Initialize variables
$featured_flights = [];
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? $_SESSION['name'] : '';
$userType = $isLoggedIn ? $_SESSION['user_type'] : '';
$db_error = false;

try {
    require_once __DIR__ . '/../backend/config/db.php';
    $database = new Database();
    $db = $database->connect();

    if ($db) {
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
            background-color: white !important;
            color: #006ce4 !important;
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
            color: #006ce4;
        }

        /* Hero Section */
        .hero {
            background: #006ce4;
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
            color: #006ce4;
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
            border-color: #006ce4;
        }

        .btn-search {
            background: #006ce4;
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
            box-shadow: 0 5px 15px rgba(0, 108, 228, 0.4);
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
            background: #006ce4;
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
            color: #006ce4;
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
            color: #006ce4;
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
            background: #006ce4;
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
    <header class="header">
        <nav class="nav-container">
            <div class="logo">
                <img src="uploads/logo.jpeg" alt="Logo" class="company-logo">
                Travelio
            </div>
            <div class="nav-links">
                <?php if ($isLoggedIn): ?>
                    <?php if ($userType === 'passenger'): ?>
                        <a href="search.php">Search Flights</a>
                        <a href="passenger_profile.php">My Bookings</a>
                        <a href="messages.php">Messages</a>
                    <?php endif; ?>
                    <span>Welcome, <?php echo htmlspecialchars($userName); ?></span>
                    <a href="../backend/auth/logout.php" class="btn btn-outline">Logout</a>
                <?php else: ?>
                    <a href="search.php">Search Flights</a>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <link rel="stylesheet" href="./css/search.style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
    $(document).ready(function () {
        const $nav = $(".navbar");
        $(window).on("scroll", function () {
            if ($(this).scrollTop() > $nav.outerHeight()) {
                $nav.addClass("scrolled");
            } else {
                $nav.removeClass("scrolled");
            }
        });
    });
    </script>


<?php
function displaySegments(int $flight_id){
    $segments = getActiveFlightSegmentsByFlightId($flight_id);
    $html = '';
    foreach ($segments as $segment) {
        $html .= displaySegment($segment);
    }
    return $html;
}

function displaySegment(array $segment){
    $startTime = date('H:i', strtotime($segment['start_datetime']));
    $endTime = date('H:i', strtotime($segment['end_datetime']));
    $fromCode = strtoupper($segment['city_from']);
    $toCode = strtoupper($segment['city_to']);
    return '
    <div class="flight-timeline">
        <div><span class="time">'.$startTime.'</span><span class="airport-code">'.$fromCode.'</span></div>
        <div class="route-line"></div>
        <div><span class="time">'.$endTime.'</span><span class="airport-code">'.$toCode.'</span></div>
    </div>
    ';
}
function displayCard(array $flight): string {
    $logo = $flight['company_logo'];
    $segmentsHtml = displaySegments((int)$flight['flight_id']);
    $departureTime = !empty($flight['departure_time']) ? date('d M Y', strtotime($flight['departure_time'])) : '';
    $duration = '';
    if (!empty($flight['departure_time']) && !empty($flight['arrival_time'])) {
        $start = new DateTime($flight['departure_time']);
        $end = new DateTime($flight['arrival_time']);
        $diff = $start->diff($end);
        $duration = $diff->format('%hH %iM');
    }
    return '
    <div class="flight-card">
        <div class="flight-row">
            <p class="badge departure-badge">Departure</p>
            <p class="class-type">'.$departureTime.'</p>
            <div class="airline-info">
                <img src="'.$logo.'" alt="'.$flight['company_name'].'">
                <div>
                    <h4>'.$flight['company_name'].'</h4>
                </div>
            </div>
            '.$segmentsHtml.'
            <div class="duration-info">
                <strong>'.$duration.'</strong><br>
                <small style="color:#888">'.((int)$flight['stops']).' Stops</small>
            </div>
        </div>
        <div class="price-section">
            <span class="tag '.htmlspecialchars((int)$flight['is_complete'] === 0? "not-complete" : "complete").'">'.htmlspecialchars((int)$flight['is_complete'] === 0? "Not Complete" : "Complete").'</span>
            <div class="price">US$ '.htmlspecialchars($flight['fee_per_passenger']).'</div>
            <div class="refundable">Refundable</div>
            <a href="flight_info.php?id='.$flight['flight_id'].'">
                <button class="select-btn">
                    Select Flight 
                </button>
            </a>
        </div>
    </div>
    ';
}
function displayCards(string $from, string $to, string $date): string {
    $flights = search($from, $to, $date);
    $html = '';
    if (empty($flights)) {
        return '<p>No flights found.</p>';
    }
    foreach ($flights as $flight) {
        $html .= displayCard($flight);
    }
    return $html;
}
?>
<div id="search-container">
    <div id="bg-image">
        <div id="frame">
            <div id="bg-image-text">
                <p>CHOOSE YOUR FLIGHT</p>
                <h1>SEARCH</h1>
            </div>
        </div>
    </div>
    <form method="GET">
        <div id="search-bar">
            <div class="from">
                <label>From</label><br>
                <input type="text" name="from" value="<?= htmlspecialchars($_GET['from'] ?? '') ?>">
            </div>
            <div class="to">
                <label>To</label><br>
                <input type="text" name="to" value="<?= htmlspecialchars($_GET['to'] ?? '') ?>">
            </div>
            <div class="date">
                <label>Date</label><br>
                <input type="date" name="date" value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">
            </div>
            <button type="submit">Search</button>
        </div>
    </form>
    <div class="search-result">
        <?php
        if (isset($_GET['from']) || isset($_GET['to']) || isset($_GET['date'])) {
            echo displayCards(
                $_GET['from'] ?? '',
                $_GET['to'] ?? '',
                $_GET['date'] ?? ''
            );
        }else{
            echo displayCards('','','');
        }
        ?>
    </div>
</div>

