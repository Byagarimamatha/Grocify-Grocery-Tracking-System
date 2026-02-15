<?php
session_start();
require '../config/db.php';

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT * FROM groceries WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$groceries = [];
while ($row = $result->fetch_assoc()) {
    $groceries[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'unit' => $row['unit'],
        'current_quantity' => $row['current_quantity'],
        'low_limit' => $row['low_limit']
    ];
}

header('Content-Type: application/json');
echo json_encode($groceries);
