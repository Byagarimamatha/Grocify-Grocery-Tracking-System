<?php
session_start();
require '../config/db.php';

$id = $_POST['id'];
$newQty = floatval($_POST['quantity']);
$user_id = $_SESSION['user_id'];

// Get previous quantity and unit
$get = $conn->prepare("SELECT current_quantity, unit FROM groceries WHERE id = ? AND user_id = ?");
$get->bind_param("ii", $id, $user_id);
$get->execute();
$getResult = $get->get_result();
$row = $getResult->fetch_assoc();

$currentQty = $row['current_quantity'] ?? 0;
$unit = $row['unit'] ?? '';
$difference = $newQty - $currentQty;

function formatQty($qty) {
    return ($qty == (int)$qty) ? (int)$qty : $qty;
}

if ($difference < 0) {
    $note = "Used " . formatQty(abs($difference)) . " $unit";
    $action = 'usage';
} elseif ($difference > 0) {
    $note = "Bought " . formatQty($difference) . " $unit";
    $action = 'edit'; // or 'restock' if you want a separate action
} else {
    $note = "Updated grocery details";
    $action = 'edit';
}

// Update groceries table
$sql = "UPDATE groceries SET current_quantity = ? WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("dii", $newQty, $id, $user_id);
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

// Insert into grocery_logs
$log = $conn->prepare("INSERT INTO grocery_logs (user_id, grocery_id, action, previous_quantity, new_quantity, remarks) VALUES (?, ?, ?, ?, ?, ?)");
if (!$log) {
    die("Prepare failed for logs: " . $conn->error);
}
$log->bind_param("iissds", $user_id, $id, $action, $currentQty, $newQty, $note);
if (!$log->execute()) {
    die("Execute failed for logs: " . $log->error);
}

echo "Quantity updated.";
?>
