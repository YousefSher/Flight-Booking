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
            AND f.is_cancelled = 0
            AND (:from = '' OR fs.city_from LIKE(:from))
            AND (:to = '' OR fs.city_to LIKE(:to))
            AND (:date = '' OR DATE(fs.start_datetime) >= :date)
            GROUP BY 
                f.id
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