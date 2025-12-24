<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Create Order';
require 'header.php';

// Generate a unique invoice number
function generateInvoiceNo() {
    $timestamp = microtime(true) * 10000;
    $uniqueString = 'INV-' . strtoupper(base_convert($timestamp, 10, 36));
    return $uniqueString;
}

// Load JSON data for divisions, districts, and thanas
$divisions = json_decode(file_get_contents('js/division.json'), true)['data'];
$districts = json_decode(file_get_contents('js/district.json'), true)['data'];
$thanas = json_decode(file_get_contents('js/thana.json'), true)['data'];

// Fetch all products for dropdowns
$products = [];
$product_result = mysqli_query($conn, "SELECT product_id, product_title FROM product_info");
while ($row = mysqli_fetch_assoc($product_result)) {
    $products[] = $row;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_full_name'])) {
    $user_full_name = mysqli_real_escape_string($conn, $_POST['user_full_name']);
    $user_phone = mysqli_real_escape_string($conn, $_POST['user_phone']);
    $user_email = mysqli_real_escape_string($conn, $_POST['user_email']);
    $user_address = mysqli_real_escape_string($conn, $_POST['user_address']);
    $city_address = mysqli_real_escape_string($conn, $_POST['city_address']);
    $invoice_no = mysqli_real_escape_string($conn, $_POST['invoice_no']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $order_status = mysqli_real_escape_string($conn, $_POST['order_status']);
    
    // Get location data
    $user_division_id = isset($_POST['division_id']) ? intval($_POST['division_id']) : 0;
    $user_district_id = isset($_POST['district_id']) ? intval($_POST['district_id']) : 0;
    $user_thana_id = isset($_POST['thana_id']) ? intval($_POST['thana_id']) : 0;
    
    $user_id = 0;
    $order_visibility = "Show";
    $order_note = "";

    // Discount amount
    $discount_amount = isset($_POST['discount_amount']) ? intval($_POST['discount_amount']) : 0;
    $total_order_amount = 0;
    
    $errors = [];

    // Validate and insert each product
    if (isset($_POST['products']) && is_array($_POST['products'])) {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            foreach ($_POST['products'] as $item) {
                $product_id = intval($item['product_id']);
                $product_size = mysqli_real_escape_string($conn, $item['product_size']);
                $product_quantity = intval($item['product_quantity']);
                $total_price = intval($item['total_price']);

                // Get product title
                $product_title = '';
                $product_query = mysqli_query($conn, "SELECT product_title FROM product_info WHERE product_id = $product_id");
                if ($product_row = mysqli_fetch_assoc($product_query)) {
                    $product_title = mysqli_real_escape_string($conn, $product_row['product_title']);
                }

                // Check stock availability for this size
                $stock_check = $conn->prepare("SELECT available_stock FROM product_size_list WHERE product_id = ? AND size = ?");
                $stock_check->bind_param("is", $product_id, $product_size);
                $stock_check->execute();
                $stock_result = $stock_check->get_result();
                
                if ($stock_row = $stock_result->fetch_assoc()) {
                    $available_stock = intval($stock_row['available_stock']);
                    
                    if ($available_stock < $product_quantity) {
                        $errors[] = "Insufficient stock for product ID $product_id, size $product_size. Available: $available_stock, Required: $product_quantity";
                        continue;
                    }
                } else {
                    $errors[] = "Size $product_size not found for product ID $product_id";
                    continue;
                }
                $stock_check->close();

                // Insert order
                $sql = "INSERT INTO order_info (
                    user_id, user_full_name, user_phone, user_email, user_address, city_address, 
                    user_division_id, user_district_id, user_thana_id, invoice_no,
                    product_id, product_title, product_quantity, product_size, total_price,
                    payment_method, order_status, order_visibility, order_note
                ) VALUES (
                    $user_id, '$user_full_name', '$user_phone', '$user_email', '$user_address', '$city_address',
                    $user_division_id, $user_district_id, $user_thana_id, '$invoice_no',
                    $product_id, '$product_title', $product_quantity, '$product_size', $total_price,
                    '$payment_method', '$order_status', '$order_visibility', '$order_note'
                )";
                
                if (!mysqli_query($conn, $sql)) {
                    throw new Exception("Error inserting order: " . mysqli_error($conn));
                }

                // Decrease size-wise stock
                $sql_size_stock = "UPDATE product_size_list SET available_stock = available_stock - ? WHERE product_id = ? AND size = ?";
                $stmt_size_stock = $conn->prepare($sql_size_stock);
                $stmt_size_stock->bind_param("iis", $product_quantity, $product_id, $product_size);
                
                if (!$stmt_size_stock->execute()) {
                    throw new Exception("Error updating stock: " . $stmt_size_stock->error);
                }
                $stmt_size_stock->close();

                $total_order_amount += $total_price;
            }

            if (!empty($errors)) {
                throw new Exception(implode("<br>", $errors));
            }

            // Insert discount info
            $sql_discount = "INSERT INTO order_discount_list (invoice_no, total_order_amount, total_discount_amount)
                VALUES ('$invoice_no', '$total_order_amount', '$discount_amount')";
            
            if (!mysqli_query($conn, $sql_discount)) {
                throw new Exception("Error inserting discount: " . mysqli_error($conn));
            }

            // Commit transaction
            mysqli_commit($conn);
            
            echo "<script>window.location.href='invoice.php?inv=" . $invoice_no . "';</script>";
            exit;
            
        } catch (Exception $e) {
            // Rollback on error
            mysqli_rollback($conn);
            echo "<div class='alert alert-danger mt-3'>" . $e->getMessage() . "</div>";
        }
    } else {
        echo "<div class='alert alert-danger mt-3'>No products selected.</div>";
    }
}
?>

<div class="content-wrapper">
    <div class="container py-5">
    <div class="card shadow-lg border-0">
        <div class="card-header bg-dark text-white">
            <h1 class="mb-0 p-3">Create New Order</h1>
        </div>
        <div class="card-body p-4">
            <form method="POST" id="orderForm">
                <div class="row">
                    <!-- Left Side: Products -->
                    <div class="col-lg-7 mb-4">
                        <div class="border-0 h-100">
                            <div class="bg-primary text-white">
                                <h5 class="p-3">Products</h5>
                            </div>
                            <div id="products-container">
                                <div class="product-row mb-3 p-2 border rounded">
                                    <div class="row g-3 align-items-end">
                                        <div class="col-md-6">
                                            <label class="form-label">Product</label>
                                            <select name="products[0][product_id]" class="form-select product-select" required>
                                                <option value="">Select Product</option>
                                                <?php foreach ($products as $row): ?>
                                                    <option value="<?php echo $row['product_id']; ?>"><?php echo htmlspecialchars($row['product_title']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Size</label>
                                            <select name="products[0][product_size]" class="form-select size-select" required>
                                                <option value="">Select Size</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Quantity</label>
                                            <input type="number" name="products[0][product_quantity]" class="form-control qty-input" min="1" required>
                                            <small class="text-muted stock-info"></small>
                                        </div>
                                        <div class="col-md-6 mt-2">
                                            <label class="form-label">Total Price</label>
                                            <input type="number" name="products[0][total_price]" class="form-control price-input" required readonly>
                                        </div>
                                        <div class="col-md-6 mt-2 d-flex justify-content-end">
                                            <button type="button" class="btn btn-danger remove-product">Remove</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-primary w-100 mt-3" id="add-product">
                                <b>+ Add Another Product</b>
                            </button>
                        </div>
                    </div>

                    <!-- Right Side: Customer & Order Info -->
                    <div class="col-lg-5">
                        <div class="h-100">
                            <div class="bg-success text-white">
                                <h5 class="p-3">Customer & Order Info</h5>
                            </div>
                            <div>
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="user_full_name" class="form-control" required value="<?php echo isset($_POST['user_full_name']) ? htmlspecialchars($_POST['user_full_name']) : ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="user_phone" class="form-control" required value="<?php echo isset($_POST['user_phone']) ? htmlspecialchars($_POST['user_phone']) : ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="user_email" class="form-control" value="<?php echo isset($_POST['user_email']) ? htmlspecialchars($_POST['user_email']) : ''; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea name="user_address" class="form-control" required><?php echo isset($_POST['user_address']) ? htmlspecialchars($_POST['user_address']) : ''; ?></textarea>
                                </div>
                                
                                <!-- Location Fields -->
                                <div class="mb-3">
                                    <label class="form-label">Division</label>
                                    <select name="division_id" id="division_id" class="form-select" onchange="updateDistricts()">
                                        <option value="">Select Division</option>
                                        <?php foreach ($divisions as $division): ?>
                                            <option value="<?php echo $division['id']; ?>"><?php echo htmlspecialchars($division['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">District</label>
                                    <select name="district_id" id="district_id" class="form-select" onchange="updateThanas()">
                                        <option value="">Select District</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Thana</label>
                                    <select name="thana_id" id="thana_id" class="form-select">
                                        <option value="">Select Thana</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Delivery Location</label>
                                    <select name="city_address" class="form-select">
                                        <option value="">Select Delivery Location</option>
                                        <option value="Inside Dhaka" <?php echo (isset($_POST['city_address']) && $_POST['city_address']=='Inside Dhaka') ? 'selected' : ''; ?>>Inside Dhaka</option>
                                        <option value="Outside Dhaka" <?php echo (isset($_POST['city_address']) && $_POST['city_address']=='Outside Dhaka') ? 'selected' : ''; ?>>Outside Dhaka</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Discount Amount</label>
                                    <input type="number" name="discount_amount" class="form-control" min="0" value="<?php echo isset($_POST['discount_amount']) ? htmlspecialchars($_POST['discount_amount']) : '0'; ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Payment Method</label>
                                    <select name="payment_method" class="form-select" required>
                                        <option value="Cash On Delivery" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'Cash On Delivery') ? 'selected' : ''; ?>>Cash On Delivery</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Invoice No</label>
                                    <input type="text" name="invoice_no" id="invoice_no" class="form-control" readonly value="<?php echo isset($_POST['invoice_no']) ? htmlspecialchars($_POST['invoice_no']) : generateInvoiceNo(); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="order_status" class="form-select">
                                        <option value="Pending" <?php echo (isset($_POST['order_status']) && $_POST['order_status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Shipped" <?php echo (isset($_POST['order_status']) && $_POST['order_status'] == 'Shipped') ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="Completed" <?php echo (isset($_POST['order_status']) && $_POST['order_status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                        <option value="Canceled" <?php echo (isset($_POST['order_status']) && $_POST['order_status'] == 'Canceled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-dark w-100"><b>Create Order</b></button><br>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

</div>

<style>
.card {
    border: 1px solid #e0e0e0 !important;
}

.card-header {
    background: #000 !important;
    border-bottom: 2px solid #000 !important;
}

.bg-primary {
    background: #000 !important;
}

.bg-success {
    background: #333 !important;
}

.btn-outline-primary {
    border: 2px solid #000 !important;
    color: #000 !important;
    background: #fff !important;
}

.btn-outline-primary:hover {
    background: #000 !important;
    color: #fff !important;
}

.btn-dark {
    background: #000 !important;
    border: none !important;
}

.btn-dark:hover {
    background: #333 !important;
}

.btn-danger {
    background: #dc3545 !important;
    border: none !important;
}

.form-control, .form-select {
    border: 1px solid #ccc !important;
    padding: 0.65rem !important;
}

.form-control:focus, .form-select:focus {
    border-color: #000 !important;
    box-shadow: 0 0 0 0.2rem rgba(0,0,0,0.15) !important;
}

.form-label {
    font-weight: 600 !important;
    color: #000 !important;
    font-size: 0.85rem !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    margin-bottom: 0.5rem !important;
}

.product-row {
    background: #f8f8f8 !important;
    border: 1px solid #e0e0e0 !important;
}

.stock-info {
    display: block;
    margin-top: 0.25rem;
    font-weight: 600;
    color: #28a745;
}

.text-muted {
    color: #666 !important;
}
</style>

<script>
// Location data
const divisions = <?php echo json_encode($divisions); ?>;
const districts = <?php echo json_encode($districts); ?>;
const thanas = <?php echo json_encode($thanas); ?>;

function updateDistricts() {
    const divisionId = document.getElementById('division_id').value;
    const districtSelect = document.getElementById('district_id');
    
    if (!districtSelect) return;
    
    const filteredDistricts = districts.filter(district => district.division_id == divisionId);
    
    districtSelect.innerHTML = '<option value="">Select District</option>';
    filteredDistricts.forEach(district => {
        districtSelect.innerHTML += `<option value="${district.id}">${district.name}</option>`;
    });
    
    updateThanas();
}

function updateThanas() {
    const districtId = document.getElementById('district_id').value;
    const thanaSelect = document.getElementById('thana_id');
    
    if (!thanaSelect) return;
    
    const filteredThanas = thanas.filter(thana => thana.district_id == districtId);
    
    thanaSelect.innerHTML = '<option value="">Select Thana</option>';
    filteredThanas.forEach(thana => {
        thanaSelect.innerHTML += `<option value="${thana.id}">${thana.name}</option>`;
    });
}

// Add/Remove product rows
document.getElementById('add-product').addEventListener('click', function() {
    const container = document.getElementById('products-container');
    const index = container.querySelectorAll('.product-row').length;
    const newRow = container.firstElementChild.cloneNode(true);

    newRow.querySelectorAll('select, input').forEach(el => {
        if (el.name) el.name = el.name.replace(/\[\d+\]/, `[${index}]`);
        el.value = '';
        if (el.classList.contains('price-input')) {
            el.removeAttribute('data-base-price');
            el.removeAttribute('data-max-stock');
        }
    });

    newRow.querySelector('.size-select').innerHTML = '<option value="">Select Size</option>';
    newRow.querySelector('.stock-info').textContent = '';

    container.appendChild(newRow);
});

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-product')) {
        const rows = document.querySelectorAll('.product-row');
        if (rows.length > 1) {
            const row = e.target.closest('.product-row');
            
            // Clear all inputs before removing
            row.querySelectorAll('select, input').forEach(el => {
                el.value = '';
            });
            row.querySelector('.stock-info').textContent = '';
            
            row.remove();
        } else {
            // If it's the last row, just clear it
            const row = e.target.closest('.product-row');
            row.querySelectorAll('select, input').forEach(el => {
                el.value = '';
                if (el.classList.contains('price-input')) {
                    el.removeAttribute('data-base-price');
                    el.removeAttribute('data-max-stock');
                }
            });
            row.querySelector('.size-select').innerHTML = '<option value="">Select Size</option>';
            row.querySelector('.stock-info').textContent = '';
        }
    }
});

// Fetch sizes and price when product is selected
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('product-select')) {
        const productId = e.target.value;
        const row = e.target.closest('.product-row');
        const sizeSelect = row.querySelector('.size-select');
        const qtyInput = row.querySelector('.qty-input');
        const priceInput = row.querySelector('.price-input');
        const stockInfo = row.querySelector('.stock-info');

        if (!productId) {
            sizeSelect.innerHTML = '<option value="">Select Size</option>';
            priceInput.value = '';
            qtyInput.value = '';
            stockInfo.textContent = '';
            priceInput.removeAttribute('data-base-price');
            priceInput.removeAttribute('data-max-stock');
            return;
        }

        fetch('fetch-product-info.php?product_id=' + productId)
            .then(res => res.json())
            .then(data => {
                sizeSelect.innerHTML = '<option value="">Select Size</option>';
                if (Array.isArray(data.sizes)) {
                    data.sizes.forEach(function(size) {
                        sizeSelect.innerHTML += `<option value="${size}">${size}</option>`;
                    });
                }
                
                row.setAttribute('data-size-info', JSON.stringify(data.size_data));
                priceInput.value = '';
                qtyInput.value = '';
                stockInfo.textContent = '';
                priceInput.removeAttribute('data-base-price');
                priceInput.removeAttribute('data-max-stock');
            })
            .catch(err => {
                console.error('Error fetching product info:', err);
            });
    }
    
    // Update price and stock when size is selected
    if (e.target.classList.contains('size-select')) {
        const row = e.target.closest('.product-row');
        const size = e.target.value;
        const productId = row.querySelector('.product-select').value;
        const priceInput = row.querySelector('.price-input');
        const qtyInput = row.querySelector('.qty-input');
        const stockInfo = row.querySelector('.stock-info');
        
        if (!size || !productId) {
            priceInput.value = '';
            qtyInput.value = '';
            stockInfo.textContent = '';
            priceInput.removeAttribute('data-base-price');
            priceInput.removeAttribute('data-max-stock');
            return;
        }
        
        fetch(`fetch-product-info.php?product_id=${productId}&size=${size}`)
            .then(res => res.json())
            .then(data => {
                priceInput.setAttribute('data-base-price', data.price);
                priceInput.setAttribute('data-max-stock', data.stock);
                stockInfo.textContent = `Stock: ${data.stock} available`;
                stockInfo.style.color = data.stock > 0 ? '#28a745' : '#dc3545';
                
                // Calculate price if quantity is already entered
                if (qtyInput.value) {
                    const qty = parseInt(qtyInput.value);
                    if (qty > 0) {
                        priceInput.value = data.price * qty;
                    }
                }
            })
            .catch(err => {
                console.error('Error fetching size info:', err);
            });
    }
});

// Auto-calc total price and validate stock
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('qty-input')) {
        const row = e.target.closest('.product-row');
        const qty = parseInt(e.target.value) || 0;
        const priceInput = row.querySelector('.price-input');
        const basePrice = parseInt(priceInput.getAttribute('data-base-price')) || 0;
        const maxStock = parseInt(priceInput.getAttribute('data-max-stock')) || 0;
        
        if (!basePrice) {
            alert('Please select a product and size first!');
            e.target.value = '';
            return;
        }
        
        if (qty > maxStock && maxStock > 0) {
            alert(`Only ${maxStock} items available in stock!`);
            e.target.value = maxStock;
            priceInput.value = basePrice * maxStock;
        } else if (qty > 0) {
            priceInput.value = basePrice * qty;
        } else {
            priceInput.value = '';
        }
    }
});

// Validate form before submission
document.getElementById('orderForm').addEventListener('submit', function(e) {
    const rows = document.querySelectorAll('.product-row');
    let isValid = true;
    
    rows.forEach(row => {
        const productSelect = row.querySelector('.product-select');
        const sizeSelect = row.querySelector('.size-select');
        const qtyInput = row.querySelector('.qty-input');
        const priceInput = row.querySelector('.price-input');
        
        if (productSelect.value && (!sizeSelect.value || !qtyInput.value || !priceInput.value)) {
            isValid = false;
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        alert('Please complete all product details (Product, Size, Quantity) before submitting!');
    }
});
</script>

<?php require 'footer.php'; ?>