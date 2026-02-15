<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Unauthorized");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $qty = $_POST['quantity'];

    $stmt = $conn->prepare("UPDATE groceries SET current_quantity = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("dii", $qty, $id, $_SESSION['user_id']);
    $stmt->execute();

    echo "Slider updated";
}
?>
