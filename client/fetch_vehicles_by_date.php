<?php
ob_start();
session_start();

require_once 'db_connection.php';

header('Content-Type: application/json');

try {
    $start_date = isset($_GET['start_date']) ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : null;
    $type = isset($_GET['type']) ? $_GET['type'] : '';
    $max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : null;
    $max_weight = isset($_GET['max_weight']) ? floatval($_GET['max_weight']) : null;
    $wilayas = isset($_GET['location']) && $_GET['location'] !== '' ? explode(',', $_GET['location']) : [];

    if (!$start_date || !$end_date) {
        echo json_encode(['error' => 'Start date and end date are required']);
        exit;
    }

    $start = DateTime::createFromFormat('Y-m-d', $start_date);
    $end = DateTime::createFromFormat('Y-m-d', $end_date);
    if (!$start || !$end || $start > $end || $start < new DateTime('today')) {
        echo json_encode(['error' => 'Invalid date range']);
        exit;
    }

    $query = "
        SELECT v.vehicle_id, v.brand, v.model, v.type, v.description, v.weight, v.daily_rate, v.status,
               IF(f.vehicle_id IS NOT NULL, 1, 0) AS is_favorited, vi.image
        FROM vehicles v
        LEFT JOIN favorites f ON v.vehicle_id = f.vehicle_id AND f.customer_id = ?
        LEFT JOIN vehicle_images vi ON v.vehicle_id = vi.vehicle_id AND vi.is_primary = 1
        WHERE v.status = 'Available'
    ";

    $params = [$_SESSION['customer_id'] ?? 0];
    $conditions = [];

    if ($start_date && $end_date) {
        $query .= " AND v.vehicle_id NOT IN (
            SELECT vehicle_id
            FROM rentals
            WHERE (start_date <= ? AND end_date >= ?)
            AND status NOT IN ('Declined', 'Cancelled')
        )";
        $params[] = $end_date;
        $params[] = $start_date;
    }

    if ($type) {
        $conditions[] = "v.type = ?";
        $params[] = $type;
    }
    if ($max_price) {
        $conditions[] = "v.daily_rate <= ?";
        $params[] = $max_price;
    }
    if ($max_weight) {
        $conditions[] = "v.weight <= ?";
        $params[] = $max_weight;
    }
    if (!empty($wilayas)) {
        $placeholders = implode(',', array_fill(0, count($wilayas), '?'));
        $conditions[] = "v.wilaya IN ($placeholders)";
        $params = array_merge($params, $wilayas);
    }

    if (!empty($conditions)) {
        $query .= " AND " . implode(" AND ", $conditions);
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ensure data integrity
    foreach ($vehicles as &$vehicle) {
        $vehicle['daily_rate'] = is_numeric($vehicle['daily_rate']) ? floatval($vehicle['daily_rate']) : 0;
        $vehicle['weight'] = is_numeric($vehicle['weight']) ? floatval($vehicle['weight']) : null;
        $vehicle['type'] = $vehicle['type'] ?: 'Unknown';
        $vehicle['description'] = $vehicle['description'] ?: 'No description available';
        $vehicle['is_favorited'] = (bool)$vehicle['is_favorited'];
        // Keep image as is from database (could be ../Uploads/vehicule/master.jpg or null)
    }
    unset($vehicle);

    if (empty($vehicles)) {
        $alt_start = (new DateTime($start_date))->modify('+1 week')->format('Y-m-d');
        $alt_end = (new DateTime($end_date))->modify('+1 week')->format('Y-m-d');
        $alt_query = "
            SELECT v.vehicle_id
            FROM vehicles v
            WHERE v.status = 'Available'
            AND v.vehicle_id NOT IN (
                SELECT vehicle_id
                FROM rentals
                WHERE (start_date <= ? AND end_date >= ?)
                AND status NOT IN ('Declined', 'Cancelled')
            )
            LIMIT 1
        ";
        $alt_stmt = $pdo->prepare($alt_query);
        $alt_stmt->execute([$alt_end, $alt_start]);
        $has_alt = $alt_stmt->fetch() !== false;

        if ($has_alt) {
            echo json_encode([
                'vehicles' => [],
                'message' => 'No vehicles available for the selected dates.',
                'suggestion' => "Try dates like $alt_start to $alt_end."
            ]);
        } else {
            echo json_encode([
                'vehicles' => [],
                'message' => 'No vehicles available for the selected dates.',
                'suggestion' => 'Try different dates or fewer filters.'
            ]);
        }
    } else {
        echo json_encode([
            'vehicles' => $vehicles,
            'message' => 'Vehicles loaded successfully.',
            'suggestion' => ''
        ]);
    }

} catch (Exception $e) {
    echo json_encode(['error' => 'Error fetching vehicles: ' . $e->getMessage()]);
}

ob_end_flush();
?>