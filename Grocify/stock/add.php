<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$success = $error = "";

// Handle success message from redirect
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $unit = $_POST['unit'];
    $qty = floatval($_POST['quantity']);
    $limit = floatval($_POST['low_limit']);
    $user_id = $_SESSION['user_id'];

    if ($qty <= 0 || $limit < 0 || !$name || !$unit) {
        $error = "Please fill valid inputs!";
    } else {
        $stmt = $conn->prepare("SELECT id FROM groceries WHERE user_id = ? AND name = ?");
        $stmt->bind_param("is", $user_id, $name);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "You already added this grocery!";
        } else {
            $stmt = $conn->prepare("INSERT INTO groceries (user_id, name, unit, current_quantity, low_limit) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issdd", $user_id, $name, $unit, $qty, $limit);
            if ($stmt->execute()) {
                // Inserted grocery ID
                $grocery_id = $conn->insert_id;

                // Insert log entry
                $logStmt = $conn->prepare("INSERT INTO grocery_logs (user_id, grocery_id, action, previous_quantity, new_quantity, remarks) VALUES (?, ?, 'edit', 0, ?, ?)");
                $remarks = 'Bought ' . $qty . $unit . ' (initial)';
                $logStmt->bind_param("iiis", $user_id, $grocery_id, $qty, $remarks);
                $logStmt->execute();

                // Redirect to avoid form resubmission alert
                $_SESSION['success_message'] = "Added successfully!";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            } else {
                $error = "Error while inserting.";
            }
        }
    }
}

// Fetch groceries
$user_id = $_SESSION['user_id'];
$groceries = [];
$stmt = $conn->prepare("SELECT name, unit, current_quantity, low_limit FROM groceries WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $groceries[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Add Grocery</title>
    <link rel="stylesheet" href="add.css">
</head>
<body>

<?php include '../partials/header.php'; ?>

<div class="add-form">
    <h2>➕ Add Grocery</h2>

    <?php if ($error) echo "<p class='error'>$error</p>"; ?>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>

    <form method="POST">
        <input type="text" name="name" placeholder="Grocery Name (e.g. Basmati Rice)" required>
        <select name="unit" required>
            <option value="">Unit</option>
            <option value="kg">kg</option>
            <option value="litre">litre</option>
            <option value="pieces">pieces</option>
        </select>
        <input type="number" step="0.01" name="quantity" placeholder="How much did you buy?" required>
        <input type="number" step="0.01" name="low_limit" placeholder="Low stock alert level" required>
        <button type="submit" name="add">Add Grocery</button>
    </form>

    <div class="bottom-links">
        <a href="../dashboard/index.php">🏠 Go to Dashboard</a> <br><br>
    </div>

    <hr>
    <br><br>
    <?php if (count($groceries)): ?>
        <h3>🛒 Your Current Groceries</h3>
        <table>
            <tr>
                <th>Name</th>
                <th>Quantity</th>
                <th>Low Limit</th>
            </tr>
            <?php foreach ($groceries as $g): ?>
                <tr>
                    <td><?= htmlspecialchars($g['name']) ?></td>
                    <td><?= $g['current_quantity'] . ' ' . $g['unit'] ?></td>
                    <td><?= $g['low_limit'] . ' ' . $g['unit'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p style="margin-top:20px;">No groceries added yet.</p>
    <?php endif; ?>
</div>

<footer class="footer">
    <p>&copy; <?= date('Y') ?> Grocify – Track smart. Waste less.</p>
</footer>

</body>
</html>
