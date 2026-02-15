
// Fetch and display groceries
function fetchGroceries() {
    fetch('load-groceries.php')
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('groceryTableContainer');
            if (!data.length) {
                container.innerHTML = "<p>No groceries found.</p>";
                return;
            }

            let html = `<table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Qty</th>
                        <th>Unit</th>
                        <th>Low Limit</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>`;

            data.forEach(item => {
                const isLow = parseFloat(item.current_quantity) <= parseFloat(item.low_limit);
    html += `<tr${isLow ? ' class="low-stock"' : ''}>
                    <td>${item.name}</td>
                    <td>${item.current_quantity}</td>
                    <td>${item.unit}</td>
                    <td>${item.low_limit}</td>
                    <td class="actions">
                        <button class="edit-btn"
                            data-id="${item.id}"
                            data-name="${item.name}"
                            data-unit="${item.unit}"
                            data-current_quantity="${item.current_quantity}"
                            data-low="${item.low_limit}">
                            Edit
                        </button>
                        <button class="delete-btn" data-id="${item.id}">Delete</button>
                        <button class="update-btn"
                            data-id="${item.id}"
                            data-current_quantity="${item.current_quantity}">
                            Usage Update
                        </button>
                    </td>
                </tr>`;
            });

            html += `</tbody></table>`;
            container.innerHTML = html;

            container.innerHTML = html;

// Show or hide the low stock banner instead of alert
const banner = document.getElementById('lowStockBanner');
const lowStockItems = data.filter(item => parseFloat(item.current_quantity) <= parseFloat(item.low_limit));

if (lowStockItems.length > 0) {
    const names = lowStockItems.map(item => item.name).join(', ');
    banner.textContent = `⚠️ Warning: The following groceries have reached or fallen below their low limit: ${names}`;
    banner.classList.remove('hidden');
} else {
    banner.classList.add('hidden');
}



            // ✅ Now that the HTML is on the page — add the click listeners
            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    console.log('Opening modal for', btn.dataset.name);
                    openEditModal(
                        btn.dataset.id,
                        btn.dataset.name,
                        btn.dataset.unit,
                        btn.dataset.current_quantity,
                        btn.dataset.low
                    );
                });
            });

            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    openDeleteModal(btn.dataset.id);
                });
            });

            document.querySelectorAll('.update-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    openUpdateModal(
                        btn.dataset.id,
                        btn.dataset.current_quantity
                    );
                });
            });
        })
        .catch(err => {
            console.error("Error loading groceries:", err);
            document.getElementById('groceryTableContainer').innerHTML = "<p>Error loading groceries.</p>";
        });
}



// ---- Edit Modal ----
function openEditModal(id, name, unit, current_quantity, lowLimit) {
    const modal = document.getElementById('editModal');
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-unit').value = unit;
    document.getElementById('edit-qty').value = current_quantity;  // ✅ ensure `edit-qty` is used
    document.getElementById('edit-low').value = lowLimit;

    modal.classList.remove('hidden');
    modal.classList.add('show'); // ✅ this is the missing piece
}

function closeEditModal() {
    const modal = document.getElementById('editModal');
    modal.classList.add('hidden');
    modal.classList.remove('show');
}


function saveEdit() {
    const form = document.getElementById('editForm');
    const formData = new FormData(form);

    fetch('update-grocery.php', {
        method: 'POST',
        body: formData
    }).then(res => res.text())
      .then(response => {
        closeEditModal();
        fetchGroceries();
      });
}

// ---- Delete Modal ----
let groceryToDelete = null;

function openDeleteModal(id) {
    groceryToDelete = id;
    const modal = document.getElementById('deleteModal');
    modal.classList.remove('hidden');
    modal.classList.add('show'); // 🔥 Add this for animation/open effect
}

function closeDeleteModal() {
    groceryToDelete = null;
    const modal = document.getElementById('deleteModal');
    modal.classList.add('hidden');
    modal.classList.remove('show'); // 🔥 Add this to clean up
}


function confirmDelete() {
    const formData = new FormData();
    formData.append('id', groceryToDelete);

    fetch('delete-grocery.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(() => {
        closeDeleteModal();
        fetchGroceries();
    });
}


document.addEventListener('DOMContentLoaded', () => {
    fetchGroceries();

    document.getElementById('editForm').addEventListener('submit', function(e) {
        e.preventDefault();
        saveEdit();
    });

    // Add event listener ONCE on usedQtyInput for preview update
    document.getElementById('usedQtyInput').addEventListener('input', updatePreview);
});

// ---- Update Modal ----
function openUpdateModal(id, currentQty) {
    currentQty = parseFloat(currentQty);
    const updateModal = document.getElementById('updateModal');
    updateModal.dataset.id = id;
    updateModal.dataset.current = currentQty;

    document.getElementById('currentQtyDisplay').textContent = currentQty;
    document.getElementById('usedQtyInput').value = "";
    document.getElementById('previewResult').textContent = "";

    updateModal.classList.remove('hidden');
    updateModal.classList.add('show');
}

function updatePreview() {
    const used = parseFloat(document.getElementById('usedQtyInput').value);
    const current = parseFloat(document.getElementById('updateModal').dataset.current);
    const resultEl = document.getElementById('previewResult');

    if (isNaN(used) || used < 0) {
        resultEl.textContent = "Please enter a valid quantity.";
        return;
    }

    if (used > current) {
        resultEl.textContent = "You can't use more than current stock.";
        return;
    }

    const remaining = current - used;
    resultEl.textContent = `You used ${used}. Remaining stock will be ${remaining.toFixed(3)}.`;
}

function saveUpdatedStock() {
    const id = document.getElementById('updateModal').dataset.id;
    const currentQty = parseFloat(document.getElementById('updateModal').dataset.current);
    const usedQty = parseFloat(document.getElementById('usedQtyInput').value);  

    if (isNaN(usedQty) || usedQty < 0 || usedQty > currentQty) {
        alert("Please enter a valid quantity used.");
        return;
    }

    const newQty = currentQty - usedQty;

    const formData = new FormData();
    formData.append('id', id);
    formData.append('quantity', newQty);

    fetch('update-quantity.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(() => {
        closeUpdateModal();
        fetchGroceries();
    })
    .catch(err => {
        alert("Failed to update quantity: " + err.message);
    });
}

function closeUpdateModal() {
    const modal = document.getElementById('updateModal');
    modal.classList.add('hidden');
    modal.classList.remove('show');
    modal.dataset.id = "";
    modal.dataset.current = "";
}


// Expose functions to HTML inline onclicks
window.openEditModal = openEditModal;
window.closeEditModal = closeEditModal;
window.saveEdit = saveEdit;

window.openDeleteModal = openDeleteModal;
window.closeDeleteModal = closeDeleteModal;
window.confirmDelete = confirmDelete;

window.openUpdateModal = openUpdateModal;
window.closeUpdateModal = closeUpdateModal;
window.saveUpdatedStock = saveUpdatedStock;
