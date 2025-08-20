<?php
// fetch_vehicles.php
header('Content-Type: application/json');

require_once 'db_connection.php';
session_start();

try {
    // Check if user is logged in and has Accepted status
    $customer_id = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true ? $_SESSION['customer_id'] : null;
    $is_accepted = false;

    if ($customer_id) {
        $stmt = $pdo->prepare("SELECT status FROM customers WHERE customer_id = ?");
        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        $is_accepted = $customer && $customer['status'] === 'Accepted';
    }

    // Base query
    $query = '
      SELECT 
          v.vehicle_id, 
          v.brand, 
          v.model, 
          v.daily_rate, 
          v.description, 
          v.type, 
          v.status, 
          v.weight, 
          v.available_without_driver, 
          v.location, 
          vi.image,
          v.verification_status
      FROM vehicles v
      LEFT JOIN vehicle_images vi ON v.vehicle_id = vi.vehicle_id AND vi.is_primary = 1
      WHERE v.status = :status_available
        AND v.verification_status = :verification_verified';

    $params = [
        ':status_available' => 'Available',
        ':verification_verified' => 'verified'
    ];
    $conditions = [];

    // Type filter
    if (!empty($_GET['type'])) {
        $conditions[] = 'v.type = :type';
        $params[':type'] = $_GET['type'];
    } else {
        $conditions[] = 'v.type IS NOT NULL AND v.type != ""';
    }

    // Price filter (using daily_rate directly)
    if (!empty($_GET['max_price']) && is_numeric($_GET['max_price'])) {
        $max_price = floatval($_GET['max_price']);
        $conditions[] = 'v.daily_rate <= :max_price';
        $params[':max_price'] = $max_price;
    }

    // Weight filter
    if (!empty($_GET['max_weight']) && is_numeric($_GET['max_weight'])) {
        $conditions[] = 'v.weight <= :max_weight AND v.weight IS NOT NULL';
        $params[':max_weight'] = floatval($_GET['max_weight']);
    }

    // Location (wilayas) filter
    if (!empty($_GET['wilayas'])) {
        $wilayas = explode(',', $_GET['wilayas']);
        $placeholders = [];
        foreach ($wilayas as $index => $wilaya) {
            $key = ':wilaya' . $index;
            $placeholders[] = $key;
            $params[$key] = trim($wilaya);
        }
        $conditions[] = 'v.location IN (' . implode(',', $placeholders) . ') AND v.location IS NOT NULL';
    }

    // Driver filter
    if (!empty($_GET['driver'])) {
        if ($_GET['driver'] === 'with') {
            $conditions[] = '(v.available_without_driver = 0 OR EXISTS (
                SELECT 1 FROM drivers d WHERE d.assigned_vehicle_id = v.vehicle_id AND d.availability = "Available"
            ))';
        } elseif ($_GET['driver'] === 'without') {
            $conditions[] = 'v.available_without_driver = 1';
        }
    }

    // Append conditions to query
    if (!empty($conditions)) {
        $query .= ' AND ' . implode(' AND ', $conditions);
    }

    // Order results
    $query .= ' ORDER BY v.vehicle_id';

    // Prepare and execute query
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ensure data integrity and add is_favorited
    foreach ($vehicles as &$vehicle) {
        $vehicle['daily_rate'] = is_numeric($vehicle['daily_rate']) ? floatval($vehicle['daily_rate']) : 0;
        $vehicle['weight'] = is_numeric($vehicle['weight']) ? floatval($vehicle['weight']) : null;
        // No default image assignment or path cleaning; keep image as is from database
        $vehicle['type'] = $vehicle['type'] ?: 'Unknown';
        $vehicle['description'] = $vehicle['description'] ?: 'No description available';
        $vehicle['location'] = $vehicle['location'] ?: 'Not specified';

        // Add is_favorited field
        $vehicle['is_favorited'] = false;
        if ($is_accepted) {
            $fav_stmt = $pdo->prepare("SELECT favorite_id FROM favorites WHERE customer_id = ? AND vehicle_id = ?");
            $fav_stmt->execute([$customer_id, $vehicle['vehicle_id']]);
            $vehicle['is_favorited'] = $fav_stmt->fetch(PDO::FETCH_ASSOC) !== false;
        }
    }
    unset($vehicle);

    // Return JSON response
    echo json_encode($vehicles, JSON_NUMERIC_CHECK);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>