<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require '../config/db.php';

$userId = $_SESSION['user_id'];
$sql = "
    SELECT 
        DATE(gl.log_time) AS date,
        TIME_FORMAT(gl.log_time, '%l:%i %p') AS time,
        g.name AS grocery_name,
        g.unit,
        gl.previous_quantity,
        gl.new_quantity,
        gl.action,
        gl.remarks
    FROM grocery_logs gl
    JOIN groceries g ON gl.grocery_id = g.id
    WHERE gl.user_id = ?
    ORDER BY gl.log_time DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Daily Tracker</title>
    <link rel="stylesheet" href="daywise.css">
</head>
<body>

<?php include '../partials/header.php'; ?>

<main class="background-wrapper">
    <div class="overlay">
        <div class="dashboard-container">
            <h2>📅 All Grocery Logs</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Item</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
<?php while ($row = $result->fetch_assoc()):
    $remarks = $row['remarks'];
    $colorClass = 'neutral';

    if (stripos($remarks, 'used') !== false) {
        $colorClass = 'red';
    } elseif (stripos($remarks, 'bought') !== false) {
        $colorClass = 'green';
    } elseif (stripos($remarks, 'updated grocery details') !== false) {
        $colorClass = 'blue';
    }
?>
    <tr>
        <td><?= $row['date'] ?></td>
        <td><?= $row['time'] ?></td>
        <td><?= htmlspecialchars($row['grocery_name']) ?></td>
        <td colspan="3">
            <span class="badge <?= $colorClass ?>">
                <?= htmlspecialchars($remarks) ?>
            </span>
        </td>
    </tr>
<?php endwhile; ?>
</tbody>

            </table>
        </div>
    </div>
</main>

<?php include '../partials/footer.php'; ?>

<script>
    const toggle = document.getElementById('dropdownToggle');
    const menu = document.getElementById('dropdownMenu');

    toggle.addEventListener('click', () => {
        menu.classList.toggle('show');
    });

    window.addEventListener('click', function(e) {
        if (!toggle.contains(e.target) && !menu.contains(e.target)) {
            menu.classList.remove('show');
        }
    });
</script>

</body>
</html>
