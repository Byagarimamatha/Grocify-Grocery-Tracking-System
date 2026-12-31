<?php

error_reporting(E_ALL);        
ini_set('display_errors', 1);  
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require '../config/db.php'; // or adjust path if needed

$userId = $_SESSION['user_id'];

$lowStockItems = [];

$stmt = $conn->prepare("SELECT name, unit, current_quantity, low_limit FROM groceries WHERE user_id = ? AND current_quantity <= low_limit");
$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $lowStockItems[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Grocify Dashboard</title>
    <link rel="stylesheet" href="dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
<img src="bg.png" alt="" class="bg-img" />
<div class="bg-geometry"></div>

<header class="header">
    <a href="../dashboard/index.php" class="logo">🛒 Grocify</a>
    <div class="user-dropdown" id="userDropdown">
    <span class="user-icon" id="userIcon">👤 <?php echo $_SESSION['name'] ?? 'User'; ?></span>
    <div class="dropdown" id="dropdownMenu">
        <a href="../dashboard/index.php">🏠 Dashboard</a>
        <a href="../view/view-groceries.php" target="_blank">📦 Update Groceries</a>
        <a href="../stock/add.php" target="_blank">📦 Add a New Grocery</a>
        <a href="../stats/stats.php" target="_blank">📊 View Stats</a>
        <a href="../auth/logout.php">🚪 Logout</a>
    </div>
</div>

</header>

<main>
    <div class="dashboard-container">
        <h1>Welcome to Grocify, <?php echo $_SESSION['name'] ?? 'User'; ?> 👋</h1>

        <div class="alert-section <?php echo empty($lowStockItems) ? 'ok' : 'warning'; ?>">
    <h3><?php echo empty($lowStockItems) ? "🎉 You're all set!" : '🚨 Low Stock Alerts'; ?></h3>


    <?php if (empty($lowStockItems)): ?>
        <p>🛒 Stock levels look great!</p>
    <?php else: ?>
        <ul class="low-stock-list">
            <?php foreach ($lowStockItems as $item): ?>
                <li>
                    🔴 <strong><?= htmlspecialchars($item['name']) ?></strong> – 
                    <?= $item['current_quantity'] ?> <?= $item['unit'] ?? '' ?> (Limit: <?= $item['low_limit'] ?>)
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>



        <div class="main-actions">
            <button onclick="window.open('../stock/add.php', '_blank')">🆕 Add Grocery Item</button>
            <button onclick="window.open('../view/view-groceries.php', '_blank')">✏️ Update Groceries</button>
            <button onclick="window.open('../stats/daywise.php', '_blank')">📅 Daily Usage Report</button>
            <button onclick="window.open('../stats/monthwise.php', '_blank')">📈 Monthly Summar</button>
            <button onclick="window.open('../stats/stats.php', '_blank')">📊 Full Statistics</button>
        </div>
    </div>
</main>

<footer class="footer">
    <p>&copy; <?php echo date('Y'); ?> Grocify – Track smart. Waste less.</p>
</footer>
<script>
    const userIcon = document.getElementById('userIcon');
    const userDropdown = document.getElementById('userDropdown');

    // Toggle dropdown on user icon click
    userIcon.addEventListener('click', function (e) {
        e.stopPropagation(); // Stop bubbling so outside click doesn't trigger immediately
        userDropdown.classList.toggle('active');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function (e) {
        if (!userDropdown.contains(e.target)) {
            userDropdown.classList.remove('active');
        }
    });
</script>

</body>
</html>
