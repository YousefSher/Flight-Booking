<?php
require_once "../backend/config/db.php";
function getActiveFlightSegmentsByFlightId(int $flightId): array {
    try {
        $database = new Database();
        $db = $database->connect();
        $query = "
            SELECT fs.id, fs.flight_id, fs.city_from, fs.city_to, fs.start_datetime, fs.end_datetime,fs.sequence_number
            FROM flight_segments fs INNER JOIN flights f ON f.id = fs.flight_id
            WHERE f.is_completed = 0 AND fs.flight_id = :flight_id
            ORDER BY fs.sequence_number ASC
        ";
        $stmt = $db->prepare($query);
        $stmt->bindValue(':flight_id', $flightId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}
function search(string $from = '', string $to = '', string $date = ''): array {
    try {
        $database = new Database();
        $db = $database->connect();

       $query = "
            SELECT
                f.id AS flight_id, f.flight_code, f.fee_per_passenger, f.max_passengers, c.username AS company_name,`file`.url AS company_logo,
                MIN(fs.start_datetime) AS departure_time, MAX(fs.end_datetime) AS arrival_time, COUNT(fs.id) AS stops,f.is_completed as is_complete
            FROM flights f
            INNER JOIN flight_segments fs ON fs.flight_id = f.id
            INNER JOIN companies c ON c.user_id = f.company_id
            LEFT JOIN files `file` ON `file`.id = c.logo_file_id AND `file`.type = 'logo'
            WHERE f.is_completed = 0
            AND (:from = '' OR fs.city_from LIKE(:from))
            AND (:to = '' OR fs.city_to LIKE(:to))
            AND (:date = '' OR DATE(fs.start_datetime) = :date)
            GROUP BY 
                f.id,
                f.flight_code,
                f.fee_per_passenger,
                f.max_passengers,
                c.username,
                `file`.url
            ORDER BY departure_time ASC
        ";


        $stmt = $db->prepare($query);
        $stmt->bindValue(':from', $from === '' ? '' : "$from%", PDO::PARAM_STR);
        $stmt->bindValue(':to', $to === '' ? '' : "$to%", PDO::PARAM_STR);
        $stmt->bindValue(':date', $date, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        echo "<pre>Search Error: " . $e->getMessage() . "</pre>";
        return [];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Flight Search</title>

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
</head>
<body>

<?php
function displaySegments(int $flight_id): string {
    $segments = getActiveFlightSegmentsByFlightId($flight_id);
    $html = '';

    foreach ($segments as $segment) {
        $html .= displaySegment($segment);
    }

    return $html;
}

function displaySegment(array $segment): string {
    $startTime = date('H:i', strtotime($segment['start_datetime']));
    $endTime = date('H:i', strtotime($segment['end_datetime']));
    $fromCode = strtoupper($segment['city_from']); // or you can map full city names to airport codes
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
            <button class="select-btn">
                Select Flight 
                <svg width="16" height="16" fill="white" viewBox="0 0 16 16"><path d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/></svg>
            </button>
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
        }
        ?>
    </div>
</div>
</body>
</html>
