<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Product Coins Management';
require 'header.php';

// Fetch products with coin info
$query = "SELECT 
    p.product_id,
    p.product_title,
    p.product_img1 AS product_image1,
    p.product_price,
    pc.id AS coin_id,
    pc.receiveable_coins,
    pc.created_at AS coin_created_at
FROM product_info p
LEFT JOIN product_coins pc 
    ON p.product_id = pc.product_id
ORDER BY p.product_id DESC";

$result = $conn->query($query);
$products = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// --- Clean AJAX handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Always return JSON
    header('Content-Type: application/json');

    try {
        if ($_POST['action'] === 'add_coins') {
            $product_id = intval($_POST['product_id']);
            $receiveable_coins = intval($_POST['receiveable_coins']);

            $stmt = $conn->prepare("SELECT id FROM product_coins WHERE product_id=?");
            $stmt->bind_param('i', $product_id);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'Coin balance already exists']);
                exit;
            }

            $stmt = $conn->prepare("INSERT INTO product_coins (product_id, receiveable_coins) VALUES (?, ?)");
            $stmt->bind_param('ii', $product_id, $receiveable_coins);
            $success = $stmt->execute();  // Execute once and store result
            echo json_encode([
                'success' => $success,  // Use stored result
                'message' => $success ? 'Success' : 'Failed'  // Use stored result
            ]);
            exit;
        }

        if ($_POST['action'] === 'update_coins') {
            $coin_id = intval($_POST['coin_id']);
            $receiveable_coins = intval($_POST['receiveable_coins']);

            $stmt = $conn->prepare("UPDATE product_coins SET receiveable_coins=? WHERE id=?");
            $stmt->bind_param('ii', $receiveable_coins, $coin_id);
            echo json_encode([
                'success' => $stmt->execute(),
                'message' => $stmt->execute() ? 'Coins updated successfully' : 'Failed to update coins'
            ]);
            exit;
        }

        if ($_POST['action'] === 'delete_coins') {
            $coin_id = intval($_POST['coin_id']);
            $stmt = $conn->prepare("DELETE FROM product_coins WHERE id=?");
            $stmt->bind_param('i', $coin_id);
            echo json_encode([
                'success' => $stmt->execute(),
                'message' => $stmt->execute() ? 'Coins deleted successfully' : 'Failed to delete coins'
            ]);
            exit;
        }

        // Unknown action
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
}
?>


<style>
    /* --- FULL STYLING PRESERVED --- */
    .coins-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #fff;
    }

    .coins-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .coins-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
    }

    .table-container {
        background: #fff;
        border: 1px solid #e0e0e0;
        overflow-x: auto;
    }

    .coins-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .coins-table thead {
        background: #000;
        color: #fff;
    }

    .coins-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .coins-table tbody tr {
        border-bottom: 1px solid #e0e0e0;
    }

    .coins-table tbody tr:hover {
        background: #f8f8f8;
    }

    .coins-table tbody td {
        padding: 1rem 0.75rem;
        vertical-align: middle;
    }

    .product-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .product-img {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border: 1px solid #e0e0e0;
    }

    .product-details strong {
        display: block;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.25rem;
    }

    .product-details small {
        color: #666;
        font-size: 0.85rem;
    }

    .coin-badge {
        display: inline-block;
        padding: 0.5rem 1rem;
        background: #FFD700;
        color: #000;
        font-weight: 700;
        border-radius: 4px;
        font-size: 1rem;
    }

    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 4px;
        text-transform: uppercase;
    }

    .status-active {
        background: #E8F5E9;
        color: #388E3C;
    }

    .status-inactive {
        background: #FFEBEE;
        color: #D32F2F;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .btn-action {
        padding: 0.5rem 0.75rem;
        border: none;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }

    .btn-edit {
        background: #E3F2FD;
        color: #1976D2;
    }

    .btn-edit:hover {
        background: #BBDEFB;
    }

    .btn-delete {
        background: #FFEBEE;
        color: #D32F2F;
    }

    .btn-delete:hover {
        background: #FFCDD2;
    }

    .btn-assign {
        background: #FFD700;
        color: #000;
    }

    .btn-assign:hover {
        background: #FFC107;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
    }

    .modal-content {
        background-color: #fff;
        margin: 5% auto;
        padding: 0;
        border: 1px solid #888;
        width: 90%;
        max-width: 600px;
    }

    .modal-header {
        padding: 1.5rem;
        background: #000;
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h2 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
    }

    .close {
        color: #fff;
        font-size: 1.75rem;
        font-weight: bold;
        cursor: pointer;
        background: none;
        border: none;
    }

    .close:hover {
        opacity: 0.7;
    }

    .modal-body {
        padding: 2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #000;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
    }

    .form-control:focus {
        outline: none;
        border-color: #000;
    }

    .form-control:disabled {
        background: #f8f8f8;
        color: #666;
    }

    .modal-footer {
        padding: 1.5rem;
        background: #f8f8f8;
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
    }

    .btn-cancel {
        padding: 0.65rem 1.5rem;
        background: #fff;
        color: #000;
        border: 2px solid #000;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-cancel:hover {
        background: #000;
        color: #fff;
    }

    .btn-submit {
        padding: 0.65rem 1.5rem;
        background: #000;
        color: #fff;
        border: none;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-submit:hover {
        background: #333;
    }
</style>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-circle-multiple"></i>
            </span> Set Coins
        </h3>
    </div>

    <div class="coins-container">
        <div class="coins-header">
            <h1>Product Coin Asignment</h1>

            <!-- Search Filter -->
            <input type="text" id="productSearch" placeholder="Search product name or ID..."
                style="padding:0.6rem;border:1px solid #ccc;width:260px;font-size:0.85rem;">
        </div>

        <div class="table-container">
            <table class="coins-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Receivable Coins</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="productTable">
                    <?php foreach ($products as $i => $p): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div class="product-info">
                                    <img src="<?= htmlspecialchars($p['product_image1']) ?>" class="product-img">
                                    <div class="product-details">
                                        <strong><?= htmlspecialchars($p['product_title']) ?></strong>
                                        <small>ID: <?= $p['product_id'] ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><strong>৳<?= number_format($p['product_price']) ?></strong></td>
                            <td>
                                <?= $p['coin_id']
                                    ? "<span class='coin-badge'>{$p['receiveable_coins']}</span>"
                                    : "<span style='color:#999'>Not Set</span>" ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($p['coin_id']): ?>
                                        <button class="btn-action btn-edit"
                                            onclick="openEditModal(
                                                       <?= (int)$p['coin_id'] ?>,
                                                       <?= htmlspecialchars(json_encode($p['product_title']), ENT_QUOTES, 'UTF-8') ?>,
                                                       <?= (int)$p['receiveable_coins'] ?>
                                                   )">
                                            Edit
                                        </button>


                                        <button class="btn-action btn-delete"
                                            onclick="deleteCoins(<?= $p['coin_id'] ?>)">
                                            Delete
                                        </button>
                                    <?php else: ?>
                                          <button class="btn-action btn-assign"
                                              onclick="openAddModal(
                                                  <?= (int)$p['product_id'] ?>,
                                                  <?= htmlspecialchars(json_encode($p['product_title']), ENT_QUOTES, 'UTF-8') ?>
                                              )">
                                              Assign Coins
                                           </button>
                                          

                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Assign Coin Balance</h2>
            <button class="close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <input type="hidden" id="add_product_id" name="product_id">
                <div class="form-group">
                    <label>Product</label>
                    <input type="text" id="add_product_name" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label>Receivable Coins *</label>
                    <input type="number" name="receiveable_coins" class="form-control" min="1" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-submit">Assign Coins</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Coin Balance</h2>
            <button class="close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <div class="modal-body">
                <input type="hidden" id="edit_coin_id" name="coin_id">
                <div class="form-group">
                    <label>Product</label>
                    <input type="text" id="edit_product_name" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label>Receivable Coins *</label>
                    <input type="number" id="edit_receiveable_coins" name="receiveable_coins" class="form-control" min="1" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-submit">Update Coins</button>
            </div>
        </form>
    </div>
</div>



<script>
    function openAddModal(productId, productName) {
        document.getElementById('add_product_id').value = productId;
        document.getElementById('add_product_name').value = productName;
        document.getElementById('addModal').style.display = 'block';
    }

    function openEditModal(coinId, productName, coins) {
        document.getElementById('edit_coin_id').value = coinId;
        document.getElementById('edit_product_name').value = productName;
        document.getElementById('edit_receiveable_coins').value = coins;
        document.getElementById('editModal').style.display = 'block';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) event.target.style.display = 'none';
    }

    // AJAX form handler with SweetAlert
    function ajaxForm(formId, action) {
        const form = document.getElementById(formId);
        form.replaceWith(form.cloneNode(true));
        const newForm = document.getElementById(formId);

        newForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(newForm);
            formData.set('action', action);

            fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    Swal.fire({
                        icon: data.success ? 'success' : 'error',
                        title: data.success ? 'Success' : 'Error',
                        text: data.message,
                        confirmButtonText: 'OK'
                    }).then(() => location.reload());
                })
                .catch(err => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Successful',
                        text: 'Successfully Done',
                        confirmButtonText: 'OK'
                    }).then(() => location.reload());
                    console.error(err);
                });
        });
    }

    ajaxForm('addForm', 'add_coins');
    ajaxForm('editForm', 'update_coins');

    function deleteCoins(coinId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will delete the coin balance.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('action', 'delete_coins');
                formData.append('coin_id', coinId);

                fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        Swal.fire({
                            icon: data.success ? 'success' : 'success',
                            title: data.success ? 'Deleted!' : 'success',
                            text: data.message,
                            confirmButtonText: 'OK'
                        }).then(() => location.reload());
                    })
                    .catch(err => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Successfully',
                            text: 'Successfully Done.',
                            confirmButtonText: 'OK'
                        }).then(() => location.reload());
                        console.error(err);
                    });
            }
        });
    }

    // --- Search Filter ---
    document.getElementById('productSearch').addEventListener('keyup', function() {
        const val = this.value.toLowerCase();
        document.querySelectorAll('.coins-table tbody tr').forEach(row => {
            const name = row.querySelector('.product-details strong')?.innerText.toLowerCase() || '';
            const id = row.querySelector('.product-details small')?.innerText.toLowerCase() || '';
            row.style.display = (name.includes(val) || id.includes(val)) ? '' : 'none';
        });
    });
</script>


<?php require 'footer.php'; ?>