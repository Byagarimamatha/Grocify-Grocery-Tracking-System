<?php
session_start();
require_once '../config/db.php';

$id = $_POST['id'];
$user_id = $_SESSION['user_id'];

// Get old quantity before deletion
$get = $conn->prepare("SELECT current_quantity FROM groceries WHERE id = ? AND user_id = ?");
$get->bind_param("ii", $id, $user_id);
$get->execute();
$getResult = $get->get_result();
$row = $getResult->fetch_assoc();
$oldQty = $row['current_quantity'] ?? 0;

// Delete the grocery
$stmt = $conn->prepare("DELETE FROM groceries WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

// Log deletion
$log = $conn->prepare("INSERT INTO grocery_logs (user_id, grocery_id, action, previous_quantity, new_quantity, remarks) VALUES (?, ?, 'delete', ?, 0, 'Deleted item')");
$log->bind_param("iidd", $user_id, $id, $oldQty, 0);
$log->execute();

echo "Deleted";
?>
