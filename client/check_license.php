<?php
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// الاتصال بقاعدة البيانات
require_once 'db_connection.php';

try {
    $customer_id = $_SESSION['customer_id'];
    $stmt = $pdo->prepare("
        SELECT driver_license_number, license_document, license_expiry_date
        FROM customers
        WHERE customer_id = ?
    ");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();

    if (!$customer) {
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
        exit();
    }

    // التحقق مما إذا كانت جميع الحقول مملوءة
    $has_license = !empty($customer['driver_license_number']) &&
                   !empty($customer['license_document']) &&
                   !empty($customer['license_expiry_date']) &&
                   new DateTime($customer['license_expiry_date']) >= new DateTime();

    echo json_encode(['success' => true, 'has_license' => $has_license]);
} catch (Exception $e) {
    error_log("Error checking license: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>