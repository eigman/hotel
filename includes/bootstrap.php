<?php
declare(strict_types=1);

session_start();

$conn = require __DIR__ . '/../db.php';

if (!isset($_SESSION['booking_cart']) || !is_array($_SESSION['booking_cart'])) {
    $_SESSION['booking_cart'] = [];
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function isAuth(): bool
{
    return isset($_SESSION['user_phone']);
}

// Временная таблица для демонстрации INSERT/UPDATE/DELETE (пункты 9-11).
$conn->query("
CREATE TABLE IF NOT EXISTS temp_rooms (
    room_id INT PRIMARY KEY,
    room_number INT NOT NULL,
    floor INT NOT NULL,
    room_type VARCHAR(100) NOT NULL,
    room_status VARCHAR(100) NOT NULL,
    cost_per_day DECIMAL(10,2) NOT NULL
) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4
");

$conn->query("
CREATE TABLE IF NOT EXISTS guestbook (
    id INT AUTO_INCREMENT PRIMARY KEY,
    author_name VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
