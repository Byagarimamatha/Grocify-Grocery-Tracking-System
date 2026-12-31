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
        DATE_FORMAT(gl.log_time, '%M %Y') AS month,
        g.name AS grocery_name,
        g.unit,
        CASE
            WHEN gl.action = 'usage' THEN 'Used'
            WHEN gl.action = 'edit' AND gl.new_quantity < gl.previous_quantity THEN 'Used'
            WHEN gl.action = 'edit' AND gl.new_quantity > gl.previous_quantity THEN 'Bought'
        END AS action_type,
        SUM(
            CASE 
                WHEN gl.action = 'usage' THEN gl.previous_quantity - gl.new_quantity
                WHEN gl.action = 'edit' AND gl.new_quantity < gl.previous_quantity THEN gl.previous_quantity - gl.new_quantity
                WHEN gl.action = 'edit' AND gl.new_quantity > gl.previous_quantity THEN gl.new_quantity - gl.previous_quantity
                ELSE 0
            END
        ) AS total_quantity
    FROM grocery_logs gl
    JOIN groceries g ON gl.grocery_id = g.id
    WHERE gl.user_id = ? 
      AND (
          gl.action = 'usage' 
          OR (gl.action = 'edit' AND gl.previous_quantity != gl.new_quantity)
      )
    GROUP BY month, g.name, g.unit, action_type
    ORDER BY month DESC, g.name, action_type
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
    <title>Monthly Usage</title>
    <link rel="stylesheet" href="monthwise.css">
</head>
<body>

<?php include '../partials/header.php'; ?>

<!-- Main Content -->
<main class="background-wrapper">
    <div class="overlay">
        <div class="dashboard-container">
            <h2>📆 Monthly Usage Report</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Item</th>
                        <th>Total Used</th>
                        <th>Unit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['month'] ?></td>
                            <td><?= htmlspecialchars($row['grocery_name']) ?></td>
                            <td class="<?= strtolower($row['action_type']) ?>"> <?= number_format($row['total_quantity'], 2) ?> (<?= $row['action_type'] ?>) </td>
                            <td><?= htmlspecialchars($row['unit']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Footer -->
<?php include '../partials/footer.php'; ?>

<!-- Dropdown Script -->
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
