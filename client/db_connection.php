<?php
$host = 'localhost';
$dbname = 'rentaldb'; // تغيير اسم قاعدة البيانات إلى rentaldb
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    error_log("Connection error: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}
?>