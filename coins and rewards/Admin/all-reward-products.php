<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'All Reward Products';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Start session and connect to database for AJAX requests
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include('database/dbConnection.php');
    
    header('Content-Type: application/json');
    
    try {
        if ($_POST['action'] === 'update_product') {
            $id = intval($_POST['id']);
            $title = trim($_POST['title']);
            $description = trim($_POST['description']);
            $price_in_coins = intval($_POST['price_in_coins']);
            $available_stock = intval($_POST['available_stock']);
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
            
            $stmt = $conn->prepare("UPDATE reward_products SET title=?, description=?, price_in_coins=?, available_stock=?, slug=? WHERE id=?");
            $stmt->bind_param('ssiisi', $title, $description, $price_in_coins, $available_stock, $slug, $id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update product']);
            }
            exit;
        }
        
        if ($_POST['action'] === 'delete_product') {
            $id = intval($_POST['id']);
            
            // Get images to delete
            $stmt = $conn->prepare("SELECT img, img2, img3, img4 FROM reward_products WHERE id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            
            // Delete from database
            $stmt = $conn->prepare("DELETE FROM reward_products WHERE id=?");
            $stmt->bind_param('i', $id);
            
            if ($stmt->execute()) {
                // Delete images
                foreach (['img', 'img2', 'img3', 'img4'] as $img_field) {
                    if ($product[$img_field] && file_exists($product[$img_field])) {
                        unlink($product[$img_field]);
                    }
                }
                echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete product']);
            }
            exit;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
        exit;
    }
}

require 'header.php'; // Only include header once here

// Fetch all reward products with sorting
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'id_desc';
$order_clause = "ORDER BY ";

switch($sort_by) {
    case 'id_asc':
        $order_clause .= "id ASC";
        break;
    case 'id_desc':
        $order_clause .= "id DESC";
        break;
    case 'title_asc':
        $order_clause .= "title ASC";
        break;
    case 'title_desc':
        $order_clause .= "title DESC";
        break;
    case 'price_asc':
        $order_clause .= "price_in_coins ASC";
        break;
    case 'price_desc':
        $order_clause .= "price_in_coins DESC";
        break;
    case 'stock_asc':
        $order_clause .= "available_stock ASC";
        break;
    case 'stock_desc':
        $order_clause .= "available_stock DESC";
        break;
    default:
        $order_clause .= "id DESC";
}

$query = "SELECT * FROM reward_products " . $order_clause;
$result = $conn->query($query);
$products = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
?>

<style>
    .rewards-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #fff;
    }

    .rewards-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .rewards-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
    }

    .btn-add {
        padding: 0.75rem 1.5rem;
        background: #FFD700;
        color: #000;
        border: none;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-add:hover {
        background: #FFC107;
        color: #000;
    }

    .filters-bar {
        display: flex;
        gap: 1rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
    }

    .search-box {
        flex: 1;
        min-width: 250px;
    }

    .search-input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
    }

    .search-input:focus {
        outline: none;
        border-color: #000;
    }

    .sort-box {
        min-width: 200px;
    }

    .sort-select {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
        background: #fff;
        cursor: pointer;
    }

    .sort-select:focus {
        outline: none;
        border-color: #000;
    }

    .table-container {
        background: #fff;
        border: 1px solid #e0e0e0;
        overflow-x: auto;
    }

    .rewards-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .rewards-table thead {
        background: #000;
        color: #fff;
    }

    .rewards-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .rewards-table tbody tr {
        border-bottom: 1px solid #e0e0e0;
    }

    .rewards-table tbody tr:hover {
        background: #f8f8f8;
    }

    .rewards-table tbody td {
        padding: 1rem 0.75rem;
        vertical-align: middle;
    }

    .product-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .product-image {
        width: 60px;
        height: 60px;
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
        display: block;
        max-width: 300px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .coin-price {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1.1rem;
        font-weight: 700;
        color: #000;
    }

    .coin-icon {
        color: #FFD700;
        font-size: 1.3rem;
    }

    .stock-badge {
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 4px;
        text-transform: uppercase;
        display: inline-block;
    }

    .stock-available {
        background: #E8F5E9;
        color: #388E3C;
    }

    .stock-low {
        background: #FFF3E0;
        color: #F57C00;
    }

    .stock-out {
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

    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #999;
    }

    .empty-state i {
        font-size: 1rem;
        /* margin-bottom: 1rem; */
        opacity: 0.5;
    }

    .empty-state p {
        font-size: 1.1rem;
        margin-bottom: 1.5rem;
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
        background-color: rgba(0,0,0,0.5);
    }

    .modal-content {
        background-color: #fff;
        margin: 3% auto;
        padding: 0;
        border: 1px solid #888;
        width: 90%;
        max-width: 700px;
        max-height: 90vh;
        overflow-y: auto;
    }

    .modal-header {
        padding: 1.5rem;
        background: #000;
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 10;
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
        box-sizing: border-box;
    }

    .form-control:focus {
        outline: none;
        border-color: #000;
    }

    textarea.form-control {
        min-height: 100px;
        resize: vertical;
    }

    .modal-footer {
        padding: 1.5rem;
        background: #f8f8f8;
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        position: sticky;
        bottom: 0;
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

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
</style>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-gift-outline"></i>
            </span> All Reward Products
        </h3>
    </div>

    <div class="rewards-container">
        <div class="rewards-header">
            <h1>Reward Products Catalog</h1>
            <a href="add-reward-product.php" class="btn-add">
                <i class="mdi mdi-plus"></i> Add New Product
            </a>
        </div>

        <div class="filters-bar">
            <div class="search-box">
                <input type="text" id="searchInput" class="search-input" 
                       placeholder="Search by product title...">
            </div>
            <div class="sort-box">
                <select class="sort-select" id="sortSelect" onchange="handleSort()">
                    <option value="id_desc" <?php echo $sort_by === 'id_desc' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="id_asc" <?php echo $sort_by === 'id_asc' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="title_asc" <?php echo $sort_by === 'title_asc' ? 'selected' : ''; ?>>Title (A-Z)</option>
                    <option value="title_desc" <?php echo $sort_by === 'title_desc' ? 'selected' : ''; ?>>Title (Z-A)</option>
                    <option value="price_asc" <?php echo $sort_by === 'price_asc' ? 'selected' : ''; ?>>Price (Low to High)</option>
                    <option value="price_desc" <?php echo $sort_by === 'price_desc' ? 'selected' : ''; ?>>Price (High to Low)</option>
                    <option value="stock_asc" <?php echo $sort_by === 'stock_asc' ? 'selected' : ''; ?>>Stock (Low to High)</option>
                    <option value="stock_desc" <?php echo $sort_by === 'stock_desc' ? 'selected' : ''; ?>>Stock (High to Low)</option>
                </select>
            </div>
        </div>

        <?php if (count($products) > 0): ?>
            <div class="table-container">
                <table class="rewards-table" id="rewardsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Description</th>
                            <th>Price in Coins</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $index => $product): ?>
                            <tr data-title="<?php echo strtolower($product['title']); ?>">
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="product-info">
                                        <img src="<?php echo htmlspecialchars($product['img'] ?: 'uploads/placeholder.jpg'); ?>" 
                                             class="product-image" 
                                             alt="<?php echo htmlspecialchars($product['title']); ?>">
                                        <div class="product-details">
                                            <strong><?php echo htmlspecialchars($product['title']); ?></strong>
                                            <small>ID: <?php echo $product['id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <small style="color: #666;">
                                        <?php echo htmlspecialchars(substr($product['description'] ?: 'No description', 0, 60)) . (strlen($product['description']) > 60 ? '...' : ''); ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="coin-price">
                                        <i class="mdi mdi-coin coin-icon"></i>
                                        <?php echo number_format($product['price_in_coins']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $stock = $product['available_stock'];
                                    if ($stock == 0) {
                                        echo '<span class="stock-badge stock-out">Out of Stock</span>';
                                    } elseif ($stock < 10) {
                                        echo '<span class="stock-badge stock-low">Low: ' . $stock . '</span>';
                                    } else {
                                        echo '<span class="stock-badge stock-available">' . $stock . '</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" 
                                                onclick='openEditModal(<?php echo json_encode($product); ?>)'>
                                            <i class="mdi mdi-pencil"></i> Edit
                                        </button>
                                        <button class="btn-action btn-delete" 
                                                onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['title']); ?>')">
                                            <i class="mdi mdi-delete"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="mdi mdi-gift-outline"></i>
                <p>No reward products available</p>
                <a href="add-reward-product.php" class="btn-add">
                    <i class="mdi mdi-plus"></i> Add Your First Product
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Reward Product</h2>
            <button class="close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <div class="modal-body">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label>Product Title *</label>
                    <input type="text" id="edit_title" name="title" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Price in Coins *</label>
                        <input type="number" id="edit_price" name="price_in_coins" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Available Stock *</label>
                        <input type="number" id="edit_stock" name="available_stock" class="form-control" min="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="edit_description" name="description" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-submit">Update Product</button>
            </div>
        </form>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchValue = this.value.toLowerCase();
    const table = document.getElementById('rewardsTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let row of rows) {
        const title = row.getAttribute('data-title');
        row.style.display = title.includes(searchValue) ? '' : 'none';
    }
});

// Sort handling
function handleSort() {
    const sortValue = document.getElementById('sortSelect').value;
    window.location.href = '?sort=' + sortValue;
}

// Modal functions
function openEditModal(product) {
    document.getElementById('edit_id').value = product.id;
    document.getElementById('edit_title').value = product.title;
    document.getElementById('edit_price').value = product.price_in_coins;
    document.getElementById('edit_stock').value = product.available_stock;
    document.getElementById('edit_description').value = product.description || '';
    document.getElementById('editModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Edit form submission
document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'update_product');
    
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
        }).then(() => {
            if (data.success) location.reload();
        });
    })
    .catch(err => {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Something went wrong',
            confirmButtonText: 'OK'
        });
        console.error(err);
    });
});

// Delete product
function deleteProduct(id, title) {
    Swal.fire({
        title: 'Are you sure?',
        text: `This will permanently delete "${title}" from reward products!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_product');
            formData.append('id', id);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                Swal.fire({
                    icon: data.success ? 'success' : 'error',
                    title: data.success ? 'Deleted!' : 'Error',
                    text: data.message,
                    confirmButtonText: 'OK'
                }).then(() => {
                    if (data.success) location.reload();
                });
            })
            .catch(err => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Something went wrong',
                    confirmButtonText: 'OK'
                });
                console.error(err);
            });
        }
    });
}
</script>

<?php require 'footer.php'; ?>