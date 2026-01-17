<?php
require_once 'app/core/Database.php';

$token = '6b8b62d26fbfd1a4e1df220290f58c55';
$db = Database::getConnection();

echo "Checking token: $token\n";

// Check 1: Is it in 'token' column?
$stmt = $db->prepare("SELECT id, name, token, booking_token FROM projects WHERE token = ?");
$stmt->execute([$token]);
$p1 = $stmt->fetch(PDO::FETCH_ASSOC);

if ($p1) {
    echo "Found in 'token' column:\n";
    print_r($p1);
} else {
    echo "Not found in 'token' column.\n";
}

// Check 2: Is it in 'booking_token' column?
$stmt = $db->prepare("SELECT id, name, token, booking_token FROM projects WHERE booking_token = ?");
$stmt->execute([$token]);
$p2 = $stmt->fetch(PDO::FETCH_ASSOC);

if ($p2) {
    echo "Found in 'booking_token' column:\n";
    print_r($p2);
} else {
    echo "Not found in 'booking_token' column.\n";
}
