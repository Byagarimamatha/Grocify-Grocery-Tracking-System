<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require '../config/db.php';

$userId = $_SESSION['user_id'];

// Query 1: Get current quantities
$currentSql = "SELECT name, unit, current_quantity FROM groceries WHERE user_id = ?";
$currentStmt = $conn->prepare($currentSql);
$currentStmt->bind_param("i", $userId);
$currentStmt->execute();
$currentResult = $currentStmt->get_result();

// Query 2: Get daily summary logs
$sql = "
    SELECT 
        DATE(gl.log_time) AS log_date,
        g.name AS grocery_name,
        g.unit,
        g.current_quantity,
        SUM(CASE 
            WHEN gl.remarks LIKE '%Used%' THEN gl.previous_quantity - gl.new_quantity
            ELSE 0 END) AS total_used,
        SUM(CASE 
            WHEN gl.remarks LIKE '%Bought%' THEN gl.new_quantity - gl.previous_quantity
            ELSE 0 END) AS total_bought
    FROM grocery_logs gl
    JOIN groceries g ON gl.grocery_id = g.id
    WHERE gl.user_id = ?
    GROUP BY log_date, g.name, g.unit, g.current_quantity
    ORDER BY log_date DESC, g.name
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

// Query for chart data: total used and bought grouped by grocery name
$chartSql = "
    SELECT 
        g.name,
        g.unit,
        SUM(CASE 
            WHEN gl.remarks LIKE '%Used%' THEN gl.previous_quantity - gl.new_quantity
            ELSE 0 END) AS total_used,
        SUM(CASE 
            WHEN gl.remarks LIKE '%Bought%' THEN gl.new_quantity - gl.previous_quantity
            ELSE 0 END) AS total_bought
    FROM grocery_logs gl
    JOIN groceries g ON gl.grocery_id = g.id
    WHERE gl.user_id = ?
    GROUP BY g.name, g.unit
    ORDER BY g.name
";
$chartStmt = $conn->prepare($chartSql);
$chartStmt->bind_param("i", $userId);
$chartStmt->execute();
$chartResult = $chartStmt->get_result();

$labels = [];
$usedData = [];
$boughtData = [];

while ($row = $chartResult->fetch_assoc()) {
    $labels[] = $row['name'];
    $usedData[] = (float)$row['total_used'];
    $boughtData[] = (float)$row['total_bought'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <title>Grocery Stats</title>
    <link rel="stylesheet" href="stats.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php include '../partials/header.php'; ?>

<main class="background-wrapper">
    <div class="overlay">
        <div class="dashboard-container">
            <h2>📦 Current Grocery Quantities</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Unit</th>
                        <th>Current Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $currentResult->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['unit']) ?></td>
                            <td><?= htmlspecialchars($row['current_quantity']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <h2>Summary Report</h2>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Total Used</th>
                        <th>Total Bought</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['grocery_name']) ?> (<?= htmlspecialchars($row['unit']) ?>)</td>
                        <td><?= number_format($row['total_used'] ?: 0, 2) ?></td>
                        <!-- <td><?= $row['total_used'] ?: 0 ?></td> -->
                        <td><?= $row['total_bought'] ?: 0 ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>

            <h3>📉 Chart: Usage vs Purchase</h3>
            <canvas id="usageChart" width="400" height="200"></canvas>
        </div>
    </div>
</main>

<?php include '../partials/footer.php'; ?>

<script>
    const toggle = document.getElementById('dropdownToggle');
    const menu = document.getElementById('dropdownMenu');

    if (toggle && menu) {
        toggle.addEventListener('click', () => menu.classList.toggle('show'));
        window.addEventListener('click', e => {
        if (!toggle.contains(e.target) && !menu.contains(e.target)) {
            menu.classList.remove('show');
        }
        });
    }


    // Dynamic chart data from PHP
    const labels = <?= json_encode($labels) ?>;
    const usedData = <?= json_encode($usedData) ?>;
    const boughtData = <?= json_encode($boughtData) ?>;

    const ctx = document.getElementById('usageChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Used',
                    data: usedData,
                    backgroundColor: 'rgba(255, 99, 132, 0.7)',
                },
                {
                    label: 'Bought',
                    data: boughtData,
                    backgroundColor: 'rgba(75, 192, 192, 0.7)',
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' },
                title: { display: true, text: 'Grocery Usage vs Purchase' }
            }
        }
    });
</script>

</body>
</html>
