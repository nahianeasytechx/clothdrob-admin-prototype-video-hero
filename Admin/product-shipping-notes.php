<?php
// Handle AJAX requests BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require 'database/dbConnection.php';
    header('Content-Type: application/json');
    
    $action = $_POST['action'];
    
    if ($action === 'search') {
        $search = mysqli_real_escape_string($conn, $_POST['search'] ?? '');
        $query = "SELECT product_id, product_title, product_code, product_img1, product_price 
                  FROM product_info 
                  WHERE product_title LIKE '%$search%' OR product_code LIKE '%$search%'
                  ORDER BY product_title
                  LIMIT 20";
        
        $result = mysqli_query($conn, $query);
        $products = [];
        
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $products[] = $row;
            }
        }
        
        echo json_encode(['success' => true, 'products' => $products]);
        exit;
    }
    
    if ($action === 'get_note') {
        $product_id = intval($_POST['product_id']);
        $query = "SELECT shipping_notes FROM product_shipping_notes WHERE product_id = $product_id";
        $result = mysqli_query($conn, $query);
        
        $note = '';
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $note = $row['shipping_notes'];
        }
        
        echo json_encode(['success' => true, 'note' => $note]);
        exit;
    }
    
    if ($action === 'save_note') {
        $product_id = intval($_POST['product_id']);
        $shipping_notes = mysqli_real_escape_string($conn, $_POST['shipping_notes'] ?? '');
        
        // Check if note exists
        $check_query = "SELECT id FROM product_shipping_notes WHERE product_id = $product_id";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing note
            $update_query = "UPDATE product_shipping_notes SET shipping_notes = '$shipping_notes' WHERE product_id = $product_id";
            $success = mysqli_query($conn, $update_query);
        } else {
            // Insert new note
            $insert_query = "INSERT INTO product_shipping_notes (product_id, shipping_notes) VALUES ($product_id, '$shipping_notes')";
            $success = mysqli_query($conn, $insert_query);
        }
        
        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Shipping note saved successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save shipping note: ' . mysqli_error($conn)]);
        }
        exit;
    }
    
    if ($action === 'delete_note') {
        $product_id = intval($_POST['product_id']);
        $delete_query = "DELETE FROM product_shipping_notes WHERE product_id = $product_id";
        $success = mysqli_query($conn, $delete_query);
        
        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Shipping note deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete shipping note: ' . mysqli_error($conn)]);
        }
        exit;
    }
    
    if ($action === 'get_product_details') {
        $product_id = intval($_POST['product_id']);
        $query = "SELECT p.product_id, p.product_title, p.product_code, p.product_img1, p.product_price,
                         s.shipping_notes
                  FROM product_info p
                  LEFT JOIN product_shipping_notes s ON p.product_id = s.product_id
                  WHERE p.product_id = $product_id";
        
        $result = mysqli_query($conn, $query);
        
        if ($result && $row = mysqli_fetch_assoc($result)) {
            echo json_encode(['success' => true, 'product' => $row]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
        }
        exit;
    }
    
    if ($action === 'load_all_products') {
        $query = "SELECT p.product_id, p.product_title, p.product_code, p.product_img1, p.product_price,
                         s.shipping_notes
                  FROM product_info p
                  LEFT JOIN product_shipping_notes s ON p.product_id = s.product_id
                  ORDER BY p.product_title";
        
        $result = mysqli_query($conn, $query);
        $products = [];
        
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $products[] = $row;
            }
        }
        
        echo json_encode(['success' => true, 'products' => $products]);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

// Now load the page HTML
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Product Shipping Notes';
require 'header.php';
?>

<style>
/* Shipping Notes Page Styling */
.shipping-notes-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 24px;
    background: var(--topback);
}

.search-section {
    background: var(--white);
    border-radius: 20px;
    border: 1px solid rgba(0, 0, 0, 0.05);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    padding: 24px;
    margin-bottom: 24px;
}

.search-box {
    position: relative;
}

.search-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
    z-index: 1;
}

.search-input {
    width: 100%;
    padding: 12px 16px 12px 44px;
    border: 2px solid #ddd;
    border-radius: 12px;
    font-size: 16px;
    outline: none;
    font-family: "Poppins", serif;
    transition: all 0.3s ease;
}

.search-input:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.products-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.product-card {
    flex: 0 0 calc(50% - 10px);
    max-width: calc(50% - 10px);
}

.product-card {
    background: var(--white);
    border-radius: 16px;
    border: 1px solid rgba(0, 0, 0, 0.05);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    overflow: hidden;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
}

.product-card-header {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    border-bottom: 1px solid #e5e7eb;
}

.product-image {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 12px;
    background: var(--topback);
    flex-shrink: 0;
}

.product-image-placeholder {
    width: 80px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--topback);
    border-radius: 12px;
    color: #9ca3af;
    font-size: 32px;
}

.product-info {
    flex: 1;
    min-width: 0;
}

.product-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--black);
    margin-bottom: 6px;
    font-family: "Poppins", serif;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.product-code {
    font-size: 13px;
    color: #6b7280;
    margin-bottom: 6px;
}

.product-price {
    font-size: 15px;
    font-weight: 600;
    color: var(--theme);
}

.product-card-body {
    padding: 20px;
}

.notes-label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 10px;
    font-family: "Poppins", serif;
}

.notes-textarea {
    width: 100%;
    min-height: 100px;
    padding: 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-family: inherit;
    font-size: 14px;
    resize: vertical;
    outline: none;
    transition: all 0.3s ease;
}

.notes-textarea:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.save-btn {
    width: 100%;
    padding: 10px 20px;
    background: linear-gradient(135deg, var(--theme), var(--themehover));
    color: var(--white);
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    font-family: "Poppins", serif;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 12px;
}

.save-btn:hover {
    background: linear-gradient(135deg, var(--themehover), #b91c1c);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(239, 68, 68, 0.3);
}

.save-btn:disabled {
    background: #9ca3af;
    cursor: not-allowed;
    transform: none;
}

.empty-state {
    flex: 0 0 100%;
    text-align: center;
    padding: 80px 20px;
    color: #9ca3af;
    font-family: "Poppins", serif;
    font-size: 16px;
}

.empty-state i {
    font-size: 64px;
    margin-bottom: 16px;
    display: block;
    color: #d1d5db;
}

.loading-state {
    flex: 0 0 100%;
    text-align: center;
    padding: 40px;
    color: #6b7280;
    font-family: "Poppins", serif;
}

.load-all-btn {
    padding: 12px 30px;
    background: #6366f1;
    color: var(--white);
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    font-family: "Poppins", serif;
    cursor: pointer;
    transition: all 0.3s ease;
    display: block;
    margin: 0 auto;
}

.load-all-btn:hover {
    background: #4f46e5;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(99, 102, 241, 0.3);
}

@media (max-width: 991px) {
    .product-card {
        flex: 0 0 100%;
        max-width: 100%;
    }
}

@media (max-width: 767px) {
    .shipping-notes-container {
        padding: 16px;
    }
    
    .search-section {
        padding: 16px;
    }
    
    .product-card-header {
        padding: 16px;
    }
    
    .product-card-body {
        padding: 16px;
    }
    
    .product-image,
    .product-image-placeholder {
        width: 60px;
        height: 60px;
    }
    
    .product-title {
        font-size: 14px;
    }
    
    .product-code {
        font-size: 12px;
    }
    
    .notes-textarea {
        min-height: 80px;
    }
}
</style>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-truck-delivery"></i>
            </span> Product Shipping Notes
        </h3>
    </div>
    
    <div class="shipping-notes-container">
        <!-- Search Section -->
        <div class="search-section">
            <div class="search-box">
                <div class="search-icon">
                    <i class="mdi mdi-magnify"></i>
                </div>
                <input type="text" 
                       class="search-input" 
                       id="productSearch" 
                       placeholder="Search products by name or code..." 
                       autocomplete="off">
            </div>
            <button type="button" class="load-all-btn" id="loadAllBtn" style="margin-top: 16px;">
                <i class="mdi mdi-view-grid"></i> Load All Products
            </button>
        </div>
        
        <!-- Products Grid -->
        <div class="products-grid" id="productsGrid">
            <div class="empty-state">
                <i class="mdi mdi-magnify"></i>
                Search for products or click "Load All Products" to get started
            </div>
        </div>
    </div>
</div>

<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
let searchTimeout = null;
const searchInput = document.getElementById('productSearch');
const productsGrid = document.getElementById('productsGrid');
const loadAllBtn = document.getElementById('loadAllBtn');

// Search functionality
searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const searchTerm = this.value.trim();
    
    if (searchTerm.length < 2) {
        productsGrid.innerHTML = `
            <div class="empty-state">
                <i class="mdi mdi-magnify"></i>
                Search for products or click "Load All Products" to get started
            </div>`;
        return;
    }
    
    searchTimeout = setTimeout(() => {
        searchProducts(searchTerm);
    }, 300);
});

// Load all products
loadAllBtn.addEventListener('click', function() {
    loadAllProducts();
});

function searchProducts(searchTerm) {
    productsGrid.innerHTML = '<div class="loading-state"><i class="mdi mdi-loading mdi-spin"></i> Searching...</div>';
    
    const formData = new FormData();
    formData.append('action', 'search');
    formData.append('search', searchTerm);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            displayProducts(data.products);
        } else {
            throw new Error(data.message || 'Unknown error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        productsGrid.innerHTML = `<div class="empty-state"><i class="mdi mdi-alert-circle"></i>Error loading products: ${error.message}</div>`;
    });
}

function loadAllProducts() {
    productsGrid.innerHTML = '<div class="loading-state"><i class="mdi mdi-loading mdi-spin"></i> Loading all products...</div>';
    
    const formData = new FormData();
    formData.append('action', 'load_all_products');
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            displayProducts(data.products);
        } else {
            throw new Error(data.message || 'Unknown error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        productsGrid.innerHTML = `<div class="empty-state"><i class="mdi mdi-alert-circle"></i>Error loading products: ${error.message}</div>`;
    });
}

function displayProducts(products) {
    if (products.length === 0) {
        productsGrid.innerHTML = `
            <div class="empty-state">
                <i class="mdi mdi-package-variant-closed"></i>
                No products found
            </div>`;
        return;
    }
    
    productsGrid.innerHTML = products.map(product => {
        const imgSrc = product.product_img1 ? `../product_images/${product.product_img1}` : '';
        const notes = product.shipping_notes || '';
        
        return `
            <div class="product-card" data-product-id="${product.product_id}">
                <div class="product-card-header">
                    ${imgSrc ? 
                        `<img src="${imgSrc}" class="product-image" alt="${product.product_title}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="product-image-placeholder" style="display:none;"><i class="mdi mdi-package-variant"></i></div>` :
                        `<div class="product-image-placeholder"><i class="mdi mdi-package-variant"></i></div>`
                    }
                    <div class="product-info">
                        <div class="product-title" title="${product.product_title}">${product.product_title}</div>
                        ${product.product_code ? `<div class="product-code">Code: ${product.product_code}</div>` : ''}
                        <div class="product-price">৳${parseFloat(product.product_price).toFixed(2)}</div>
                    </div>
                </div>
                <div class="product-card-body">
                    <label class="notes-label">Shipping Notes</label>
                    <textarea class="notes-textarea" 
                              placeholder="Enter shipping notes for this product..."
                              data-product-id="${product.product_id}">${notes}</textarea>
                    <button type="button" class="save-btn" onclick="saveNote(${product.product_id})">
                        <i class="mdi mdi-content-save"></i> Save Note
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

function saveNote(productId) {
    const card = document.querySelector(`[data-product-id="${productId}"]`);
    const textarea = card.querySelector('.notes-textarea');
    const saveBtn = card.querySelector('.save-btn');
    const shippingNotes = textarea.value;
    
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Saving...';
    
    const formData = new FormData();
    formData.append('action', 'save_note');
    formData.append('product_id', productId);
    formData.append('shipping_notes', shippingNotes);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Saved!',
                text: data.message,
                timer: 2000,
                showConfirmButton: false
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message,
                confirmButtonColor: '#6366f1'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'An error occurred while saving: ' + error.message,
            confirmButtonColor: '#6366f1'
        });
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i class="mdi mdi-content-save"></i> Save Note';
    });
}
</script>

<?php require 'footer.php'; ?>