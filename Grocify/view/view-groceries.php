<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Update Groceries</title>
    <link rel="stylesheet" href="view-groceries.css">
    <script defer src="view-groceries.js"></script>
</head>
<body>
    <?php include '../partials/header.php'; ?>

    <div class="container">
        <h2>📦 Your Groceries</h2>
        <div id="lowStockBanner" class="hidden"></div>
        <div id="groceryTableContainer">
            <p>Loading groceries...</p>
        </div>
    </div>

    <div id="editModal" class="modal hidden">
        <div class="modal-content">
            <h3>Edit Grocery</h3>
            <form id="editForm">
                <input type="hidden" name="id" id="edit-id">
                <label>Name:<input type="text" name="name" id="edit-name" required></label><br>
                <label>Unit:<input type="text" name="unit" id="edit-unit" required></label><br>
                <label>Quantity:<input type="number" name="quantity" id="edit-qty" step="0.001" required></label><br>
                <label>Low Limit:<input type="number" name="low_limit" id="edit-low" required step="0.01" required></label><br>
                <div class="modal-actions">
                    <button type="submit">Save</button>
                    <button type="button" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="deleteModal" class="modal hidden">
  <div class="modal-content">
    <h3>Delete Grocery</h3>
    <p>Are you sure you want to delete this grocery item?</p>
    <div class="modal-actions">
      <button onclick="confirmDelete()">Delete</button>
      <button onclick="closeDeleteModal()">Cancel</button>
    </div>
  </div>
</div>



    <div id="updateModal" class="modal hidden" data-id="" data-current="">
  <div class="modal-content">
    <h3>Usage</h3> <h4>Update Stock</h4>


    <p><strong>Current Quantity:</strong> <span id="currentQtyDisplay">--</span></p>

    <label for="usedQtyInput">How much did you use?</label> <br><br>
    <input type="number" id="usedQtyInput" min="0" step="0.01">

    <p id="previewResult" class="stock-preview"></p>

    <div class="modal-actions">
      <button onclick="saveUpdatedStock()">Save</button>
      <button onclick="closeUpdateModal()">Cancel</button>
    </div>
  </div>
</div>


<?php include '../partials/footer.php'; ?>

</body>
</html>
