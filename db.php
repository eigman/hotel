<?php
declare(strict_types=1);

$host = '127.0.0.1';
$user = 'root';
$password = 'root';
$database = 'hotel_db';
$port = 3306;

$conn = new mysqli($host, $user, $password, $database, $port);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

return $conn;
