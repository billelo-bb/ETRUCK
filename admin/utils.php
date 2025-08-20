<?php
function checkUsernameExists($conn, $username, $table = null, $exclude_id = null) {
    $table_pk_map = [
        'customers' => 'customer_id',
        'owners' => 'owner_id',
        'drivers' => 'driver_id',
        'administrators' => 'admin_id'
    ];

    $tables = $table ? [$table] : array_keys($table_pk_map);

    foreach ($tables as $tbl) {
        if (!isset($table_pk_map[$tbl])) {
            error_log("Invalid table: $tbl");
            continue;
        }

        $pk_column = $table_pk_map[$tbl];
        $sql = "SELECT COUNT(*) as count FROM $tbl WHERE username = ?";
        if ($table && $exclude_id) {
            $sql .= " AND $pk_column != ?";
        }
        error_log("Executing query: $sql with username: $username" . ($exclude_id ? ", exclude_id: $exclude_id" : ""));
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Prepare failed for $tbl: " . $conn->error);
            continue;
        }
        if ($table && $exclude_id) {
            $stmt->bind_param("si", $username, $exclude_id);
        } else {
            $stmt->bind_param("s", $username);
        }
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        if ($result['count'] > 0) {
            error_log("Username '$username' found in $tbl");
            $stmt->close();
            return true;
        }
        $stmt->close();
    }
    error_log("Username '$username' not found in any table");
    return false;
}
?>