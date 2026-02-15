<?php
session_start();
require '../config/db.php';

$id = $_POST['id'];
$name = $_POST['name'];
$unit = $_POST['unit'];
$quantity = floatval($_POST['quantity']);
$low_limit = $_POST['low_limit'];
$user_id = $_SESSION['user_id'];

// Fetch previous quantity before update
$prev = $conn->prepare("SELECT current_quantity FROM groceries WHERE id = ? AND user_id = ?");
$prev->bind_param("ii", $id, $user_id);
$prev->execute();
$prevResult = $prev->get_result();
$prevRow = $prevResult->fetch_assoc();
$oldQty = $prevRow['current_quantity'] ?? 0;

// Format quantity cleanly
function formatQty($qty) {
    return ($qty == (int)$qty) ? (int)$qty : $qty;
}

$difference = $quantity - $oldQty;

if ($difference < 0) {
    $remarkText = "Used " . formatQty(abs($difference)) . " $unit";
} elseif ($difference > 0) {
    $remarkText = "Bought " . formatQty($difference) . " $unit";
} else {
    $remarkText = "Updated grocery details";
}

// Update groceries table
$sql = "UPDATE groceries SET name=?, unit=?, current_quantity=?, low_limit=? WHERE id=? AND user_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssddii", $name, $unit, $quantity, $low_limit, $id, $user_id);
$stmt->execute();

// Log update
$log = $conn->prepare("INSERT INTO grocery_logs (user_id, grocery_id, action, previous_quantity, new_quantity, remarks) VALUES (?, ?, 'edit', ?, ?, ?)");
$log->bind_param("iidds", $user_id, $id, $oldQty, $quantity, $remarkText);
$log->execute();

echo "OK";
?>
