<?php
require_once "../backend/config/db.php";
require_once "../backend/flights/search_flights.php";
?>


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
            <span class="badge'.htmlspecialchars((int)$flight['is_complete'] === 0? "not-complete" : "complete").'">'.htmlspecialchars((int)$flight['is_complete'] === 0? "Not Complete" : "Complete").'</span>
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

