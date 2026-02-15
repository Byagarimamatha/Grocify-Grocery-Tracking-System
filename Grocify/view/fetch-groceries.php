<?php
session_start();
require_once '../config/db.php';

$user_id = $_SESSION['user_id'];
$res = $conn->prepare("SELECT * FROM groceries WHERE user_id = ? ORDER BY (current_quantity / base_quantity) ASC");
$res->bind_param("i", $user_id);
$res->execute();
$result = $res->get_result();

echo "<table><tr>
<th>S.No</th><th>Name</th><th>Quantity</th><th>Unit</th><th>Low Limit</th><th>Visual Tracker</th><th>Actions</th></tr>";

$i = 1;
while ($row = $result->fetch_assoc()) {
    $base = $row['base_quantity'] ?: $row['current_quantity'];
    $used_pct = ($row['current_quantity'] / $base) * 100;
    $barColor = $used_pct > 70 ? "#4CAF50" : ($used_pct > 40 ? "#FFA500" : "#F44336");
    $lowWarning = $row['current_quantity'] <= $row['low_limit'] ? "⚠️" : "";

    $blocks = '';
    $filled = round($used_pct / 20);
    for ($b = 1; $b <= 5; $b++) {
        $blocks .= "<span class='block " . ($b <= $filled ? "filled" : "empty") . "' style='background:" . ($b <= $filled ? $barColor : "#f1f1f1") . "'></span>";
    }

    echo "<tr>
        <td>$i</td>
        <td>{$row['name']} $lowWarning</td>
        <td>{$row['current_quantity']}</td>
        <td>{$row['unit']}</td>
        <td>{$row['low_limit']}</td>
        <td>
            <div class='block-bar'>$blocks</div>
            <button class='update-btn' onclick='openUpdateModal({$row['id']}, {$row['base_quantity']}, {$row['current_quantity']})'>Update Stock</button>
        </td>
        <td>
            <button class='edit-btn' onclick=\"openEditModal('{$row['id']}', '{$row['name']}', '{$row['unit']}', '{$row['current_quantity']}', '{$row['low_limit']}')\">Edit</button>
            <button class='delete-btn' onclick=\"openDeleteModal('{$row['id']}')\">Delete</button>
        </td>
    </tr>";
    $i++;
}
echo "</table>";
