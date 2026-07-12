<?php
include 'db_config.php'; // Your database connection

// Test insert
$stmt = $pdo->prepare("INSERT INTO bookings (passenger_id, flight_number, source_city, destination_city, journey_date, flight_class, price, booking_status, booking_ref) VALUES (1, 'TEST-123', 'Test City', 'Test Dest', '2024-12-31', 'Economy', '₹1000', 'Confirmed', 'TEST123')");
if ($stmt->execute()) {
    echo "Insert successful!";
} else {
    echo "Insert failed!";
}