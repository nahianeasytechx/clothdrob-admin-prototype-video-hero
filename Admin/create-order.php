<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Create Order';
require 'header.php';

// Load JSON data for divisions, districts, and thanas
$divisions = json_decode(file_get_contents('js/division.json'), true)['data'];
$districts = json_decode(file_get_contents('js/district.json'), true)['data'];
$thanas = json_decode(file_get_contents('js/thana.json'), true)['data'];

// Fetch all products for search
$products = [];
$product_result = mysqli_query($conn, "SELECT product_id, product_title, product_img1, product_price FROM product_info");
while ($row = mysqli_fetch_assoc($product_result)) {
    $products[] = $row;
}

// Generate a unique invoice number
function generateInvoiceNo() {
    $timestamp = microtime(true) * 10000;
    $uniqueString = 'INV-' . strtoupper(base_convert($timestamp, 10, 36));
    return $uniqueString;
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
    
    $user_division_id = isset($_POST['division_id']) ? intval($_POST['division_id']) : 0;
    $user_district_id = isset($_POST['district_id']) ? intval($_POST['district_id']) : 0;
    $user_thana_id = isset($_POST['thana_id']) ? intval($_POST['thana_id']) : 0;
    
    $user_id = 0;
    $order_visibility = "Show";
    $order_note = mysqli_real_escape_string($conn, $_POST['order_note'] ?? '');

    $discount_amount = isset($_POST['discount_amount']) ? intval($_POST['discount_amount']) : 0;
    $total_order_amount = 0;
    
    $errors = [];

    if (isset($_POST['products']) && is_array($_POST['products'])) {
        mysqli_begin_transaction($conn);
        
        try {
            foreach ($_POST['products'] as $item) {
                $product_id = intval($item['product_id']);
                $product_size = mysqli_real_escape_string($conn, $item['product_size']);
                $product_quantity = intval($item['product_quantity']);
                $total_price = intval($item['total_price']);

                $product_title = '';
                $product_query = mysqli_query($conn, "SELECT product_title FROM product_info WHERE product_id = $product_id");
                if ($product_row = mysqli_fetch_assoc($product_query)) {
                    $product_title = mysqli_real_escape_string($conn, $product_row['product_title']);
                }
// Check if product has sizes in product_size_list
$sizeCheck = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM product_size_list WHERE product_id = $product_id");
$sizeRow = mysqli_fetch_assoc($sizeCheck);

if ($sizeRow['cnt'] > 0) {
    // Product has sizes, size must be selected
    if (empty($product_size)) {
        $errors[] = "Size not selected for product ID $product_id";
        continue;
    }

    // Check stock for selected size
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
        $errors[] = "Selected size not found for product ID $product_id";
        continue;
    }
    $stock_check->close();
} else {
    // Product has no sizes — skip size check
    $product_size = ''; // Optional: store empty string or NULL in DB
}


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

                $sql_size_stock = "UPDATE product_size_list SET available_stock = available_stock - ? WHERE product_id = ? AND size = ?";
                $stmt_size_stock = $conn->prepare($sql_size_stock);
                $stmt_size_stock->bind_param("iis", $product_quantity, $product_id, $product_size);
                
                if (!$stmt_size_stock->execute()) {
                    throw new Exception("Error updating size stock: " . $stmt_size_stock->error);
                }
                $stmt_size_stock->close();

                $sql_stock = "UPDATE product_info SET available_stock = available_stock - ? WHERE product_id = ?";
                $stmt_stock = $conn->prepare($sql_stock);
                $stmt_stock->bind_param("ii", $product_quantity, $product_id);
                if (!$stmt_stock->execute()) {
                    throw new Exception("Error updating product stock: " . $stmt_stock->error);
                }
                $stmt_stock->close();

                $total_order_amount += $total_price;
            }

            if (!empty($errors)) {
                throw new Exception(implode("<br>", $errors));
            }

            $sql_discount = "INSERT INTO order_discount_list (invoice_no, total_order_amount, total_discount_amount)
                VALUES ('$invoice_no', '$total_order_amount', '$discount_amount')";
            
            if (!mysqli_query($conn, $sql_discount)) {
                throw new Exception("Error inserting discount: " . mysqli_error($conn));
            }

            mysqli_commit($conn);
            
            echo "<script>
                Swal.fire({
                    icon: 'success',
                    title: 'Order Created!',
                    text: 'Order has been created successfully',
                    confirmButtonColor: '#6366f1'
                }).then((result) => {
                    window.location.href = 'invoice.php?inv=" . $invoice_no . "';
                });
            </script>";
            exit;
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo "<script>
                Swal.fire({
                    icon: 'error',
                    title: 'Order Failed',
                    html: '" . addslashes($e->getMessage()) . "',
                    confirmButtonColor: '#6366f1'
                });
            </script>";
        }
    }
}
?>

 <style>


/* ==================== CREATE ORDER PAGE STYLING ==================== */
/* Base styling matching dashboard */
.order-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 24px;
    background: var(--topback);
    min-height: 100vh;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.order-header h1 {
    font-size: 28px;
    font-weight: 700;
    color: var(--black);
    margin: 0;
    font-family: "Poppins", serif;
}

/* Card styling matching dashboard */
.order-grid {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 24px;
}

.left-panel, .right-panel .section-card {
    background: var(--white);
    border-radius: 20px;
    border: 1px solid rgba(0, 0, 0, 0.05);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    overflow: hidden;
            position: relative;
}
/* Left Panel - Dynamic Height */
.left-panel {
    background: var(--white);
    border-radius: 20px;
    border: 1px solid rgba(0, 0, 0, 0.05);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    overflow: hidden;
    position: sticky;
    top: 24px;
    align-self: flex-start;
    min-height: 500px; /* Initial minimum height */
    display: flex;
    flex-direction: column;
    height: auto; /* Let it grow with content */
}

/* Left panel inner sections */
.left-panel .section-header {
    flex-grow: 1; /* Prevent header from shrinking */
}

.left-panel:hover, .right-panel .section-card:hover {
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
}
.right-panel .section-card {

    margin-bottom: 10px;
}
.section-header {
    padding: 20px 24px;
    border-bottom: 1px solid #e5e7eb;
    font-weight: 600;
    font-size: 16px;
    color: var(--black);
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-family: "Poppins", serif;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
}

.section-body {
    padding: 24px;
}


/* Form inputs matching dashboard styling */
.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
    font-family: "Poppins", serif;
}

.form-input, .form-select, .form-textarea, .search-input {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #d1d5db;
    border-radius: 12px;
    font-size: 14px;
    outline: none;
    font-family: "Poppins", serif;
    transition: all 0.3s ease;
    background: var(--white);
}

.form-input:focus, .form-select:focus, .form-textarea:focus, .search-input:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.form-textarea {
    min-height: 80px;
    resize: vertical;
}

/* Search box styling */
.search-box {
    position: relative;
    margin-bottom: 16px;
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
    padding-left: 44px;
    background: var(--white);
}

.search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: var(--white);
    border: 1px solid #d1d5db;
    border-radius: 12px;
    margin-top: 4px;
    max-height: 300px;
    overflow-y: auto;
    z-index: 1000;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
}

.search-result-item {
    padding: 12px 16px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid #f3f4f6;
    transition: all 0.2s ease;
}

.search-result-item:hover {
    background: var(--topback);
}

.search-result-item:last-child {
    border-bottom: none;
}

/* Product card styling */
.selected-product-item {
    display: flex;
    gap: 16px;
    padding: 20px;
    background: var(--topback);
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    margin-bottom: 16px;
    transition: all 0.3s ease;
}

.selected-product-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
}
.product-title-row{
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;

}

.product-image {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 12px;
    background: var(--white);
    flex-shrink: 0;
}

.product-details {
    flex: 1;
}

.product-name {
    font-size: 16px;
    font-weight: 600;
    color: var(--black);
    margin-bottom: 8px;
    font-family: "Poppins", serif;
}

/* Product controls */
.product-controls {
    display: grid;
    grid-template-columns: 1fr 120px;
    gap: 12px;
    margin-top: 12px;
}
.product-thumb img {
    width: 40px;
}
.control-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.control-label {
    font-size: 13px;
    color: #6b7280;
    font-weight: 500;
    font-family: "Poppins", serif;
}

.control-select {
    padding: 10px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    background: var(--white);
    font-family: "Poppins", serif;
    width: 85px;
}

/* Price display */
.price-display {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid #e5e7eb;
    font-family: "Poppins", serif;
}

.price-label {
    font-size: 14px;
    color: #6b7280;
}

.price-amount {
    font-size: 16px;
    font-weight: 600;
    color: var(--black);
}

/* Payment summary */
.payment-summary {
    background: var(--topback);
    padding: 20px;
    border-radius: 16px;
    margin-top: 20px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    font-size: 15px;
    font-family: "Poppins", serif;
}

.summary-row.total {
    padding-top: 16px;
    border-top: 2px solid #e5e7eb;
    font-weight: 700;
    font-size: 18px;
    color: var(--black);
    margin-top: 8px;
}

.summary-label {
    color: #6b7280;
    font-weight: 500;
}

.summary-value {
    color: var(--black);
    font-weight: 600;
}

/* Buttons matching dashboard */
.btn-cancel, .btn-submit, .remove-btn {
    border: none;
    font-weight: 500;
    font-family: "Poppins", serif;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-cancel {
    padding: 12px 24px;
    background: #6b7280;
    color: var(--white);
    border-radius: 12px;
    font-size: 15px;
}

.btn-cancel:hover {
    background: #4b5563;
    transform: translateY(-2px);
}

.btn-submit {
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--theme), var(--themehover));
    color: var(--white);
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
}

.btn-submit:hover {
    background: linear-gradient(135deg, var(--themehover), #b91c1c);
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(239, 68, 68, 0.3);
}

.remove-btn {
    background: none;
    border: none;
    color: #ef4444;
    padding: 4px;
    font-size: 18px;
}

.remove-btn:hover {
    color: #dc2626;
    transform: scale(1.1);
}

/* Action buttons container */
.action-buttons {
    display: flex;
    gap: 16px;
    padding: 24px;
    background: var(--white);
    border-radius: 20px;
    margin-left: auto;
}

/* Status badges matching dashboard */
.customer-info {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    background: #f0fdf4;
    border: 1px solid #86efac;
    border-radius: 8px;
    font-size: 14px;
    color: #15803d;
    margin-top: 8px;
    font-family: "Poppins", serif;
}

.edit-link {
    color: #6366f1;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    transition: color 0.2s;
}

.edit-link:hover {
    color: #4f46e5;
    text-decoration: underline;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #9ca3af;
    font-family: "Poppins", serif;
    font-size: 16px;
}

/* Responsive design */
@media (max-width: 1199px) {
    .order-grid {
        grid-template-columns: 1fr;
    }
    
    .left-panel, .right-panel .section-card {
        margin-bottom: 20px;

    }
}

@media (max-width: 767px) {
    .order-container {
        padding: 16px;
    }
    
    .section-header, .section-body {
        padding: 16px;
    }
    
    .product-controls {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
        padding: 16px;
    }
    
    .btn-cancel, .btn-submit {
        width: 100%;
    }
}

/* Badge variants matching dashboard */
.meta-badge {
    padding: 6px 12px;
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    color: #92400e;
    display: inline-block;
    font-family: "Poppins", serif;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Helper text */
.helper-text {
    font-size: 14px;
    color: #6b7280;
    margin-bottom: 20px;
    font-family: "Poppins", serif;
    line-height: 1.5;
}

/* Hover effects */
.section-card:hover {
    transform: translateY(-5px);
}

.search-result-item:hover {
    background: linear-gradient(90deg, #f8fafc 0%, #f1f5f9 100%);
}
</style>

<div class="content-wrapper">
            <div class="page-header">
              <h3 class="page-title">
                <span class="page-title-icon bg-gradient-primary text-white me-2">
                  <i class="mdi mdi-home"></i>
                </span> Create Order
              </h3>
            </div>
    <form method="POST" id="orderForm">
        <div class="order-grid">
            <!-- Left Panel -->
            <div class="left-panel">

                <div class="section-body">
                    <!-- Search Box -->
                     <div class="section-header" style="padding: 6px; background:transparent; border:0">
                        Search Products
                    </div>
                    <div class="search-box">
                      <div class="search-icon">
                             <i class="mdi mdi-magnify"></i>
                      </div>
                        <input type="text" 
                               class="search-input" 
                               id="productSearch" 
                               placeholder="Search products" 
                               autocomplete="off">
                        <div class="search-results" id="searchResults" style="display: none;"></div>
                    </div>

                    <!-- Selected Products Container -->
                    <div class="selected-products" id="selectedProducts"></div>
                </div>

                <!-- Payment Section -->
                <div style="border-top: 1px solid #e5e7eb;">
                    <div class="section-header" style="cursor: pointer;" onclick="togglePayment()">
                        Payment
                    </div>
                    <div class="section-body" id="paymentSection" style="padding-bottom: 0;">
                        
                        <div class="payment-summary">
                            <div class="summary-row">
                                <span class="summary-label">Subtotal</span>
                                <span class="summary-value" id="subtotalDisplay">৳0.00</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Discount</span>
                                <span class="summary-value" style="color: #ef4444;">-৳<span id="discountDisplay">0</span></span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Shipping</span>
                                <span class="summary-value">৳0.00</span>
                            </div>
                            <div class="summary-row total">
                                <span class="summary-label">Total</span>
                                <span class="summary-value" id="totalDisplay">৳0.00</span>
                            </div>
                        </div>

                        <div class="form-group" style="margin-top: 20px;">
                            <label class="form-label">Discount Amount</label>
                            <input type="number" name="discount_amount" id="discountAmount" class="form-input" value="0" min="0" >
                        </div>

                    </div>
                </div>
                        <!-- Action Buttons -->
        <div class="action-buttons">
            <button type="button" class="btn-cancel" onclick="window.history.back()">Cancel</button>
            <button type="submit" class="btn-submit">Create order</button>
        </div>
            </div>

            <!-- Right Panel -->
            <div class="right-panel">
                <!-- Notes Section -->
                <div class="section-card">
                    <div class="section-header">
                        Notes
                        <svg width="16" height="16" stroke="currentColor" fill="none" stroke-width="2">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                    </div>
                    <div class="section-body">
                        <textarea name="order_note" class="form-textarea" placeholder="Add notes about customer or order"></textarea>
                    </div>
                </div>

                <!-- Customer Section -->
                <div class="section-card">
                    <div class="section-header">
                        Customers
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </div>
                    <div class="section-body">
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="user_full_name" class="form-input" required>
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="section-card">
                    <div class="section-header">
                        Contact Information
                        <svg width="16" height="16" stroke="currentColor" fill="none" stroke-width="2">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                    </div>
                    <div class="section-body">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="user_email" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" name="user_phone" class="form-input" required>
                        </div>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="section-card">
                    <div class="section-header">
                        Shipping address
                        <svg width="16" height="16" stroke="currentColor" fill="none" stroke-width="2">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                    </div>
                    <div class="section-body">
                        <div class="form-group">
                            <label class="form-label">Address</label>
                            <textarea name="user_address" class="form-textarea" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Division</label>
                            <select name="division_id" id="division_id" class="form-input" onchange="updateDistricts()">
                                <option value="">Select Division</option>
                                <?php foreach ($divisions as $division): ?>
                                    <option value="<?php echo $division['id']; ?>"><?php echo htmlspecialchars($division['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">District</label>
                            <select name="district_id" id="district_id" class="form-input" onchange="updateThanas()">
                                <option value="">Select District</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Thana</label>
                            <select name="thana_id" id="thana_id" class="form-input">
                                <option value="">Select Thana</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Delivery Location</label>
                            <select name="city_address" class="form-input">
                                <option value="">Select Location</option>
                                <option value="Inside Dhaka">Inside Dhaka</option>
                                <option value="Outside Dhaka">Outside Dhaka</option>
                            </select>
                        </div>
                    </div>
                </div>




                <!-- Order Details -->
                <div class="section-card">
                    <div class="section-header">Order Details</div>
                    <div class="section-body">
                        <div class="form-group">
                            <label class="form-label">Invoice No</label>
                            <input type="text" name="invoice_no" class="form-input" readonly value="<?php echo generateInvoiceNo(); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-input" required>
                                <option value="Cash On Delivery">Cash On Delivery</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Credit Card">Credit Card</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Order Status</label>
                            <select name="order_status" class="form-input">
                                <option value="Pending">Pending</option>
                                <option value="Shipped">Shipped</option>
                                <option value="Completed">Completed</option>
                                <option value="Canceled">Canceled</option>
                            </select>
                        </div>
                    </div>
                </div>

            </div>
            
        </div>


    </form>
</div>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

   
   
<script>
// ================== GLOBAL VARIABLES ==================
const productsData = <?php echo json_encode($products); ?>;
const divisions = <?php echo json_encode($divisions); ?>;
const districts = <?php echo json_encode($districts); ?>;
const thanas = <?php echo json_encode($thanas); ?>;

let selectedProducts = [];
let productCounter = 0;

// ================== LOCATION FUNCTIONS ==================
function updateDistricts() {
    const divisionId = document.getElementById('division_id').value;
    const districtSelect = document.getElementById('district_id');
    
    if (!districtSelect) return;
    
    // Filter districts by selected division
    const filteredDistricts = districts.filter(district => district.division_id == divisionId);
    
    districtSelect.innerHTML = '<option value="">Select District</option>';
    filteredDistricts.forEach(district => {
        districtSelect.innerHTML += `<option value="${district.id}">${district.name}</option>`;
    });
    
    // Clear thana when district changes
    updateThanas();
}

function updateThanas() {
    const districtId = document.getElementById('district_id').value;
    const thanaSelect = document.getElementById('thana_id');
    
    if (!thanaSelect) return;
    
    // Filter thanas by selected district
    const filteredThanas = thanas.filter(thana => thana.district_id == districtId);
    
    thanaSelect.innerHTML = '<option value="">Select Thana</option>';
    filteredThanas.forEach(thana => {
        thanaSelect.innerHTML += `<option value="${thana.id}">${thana.name}</option>`;
    });
}

// ================== SEARCH FUNCTIONALITY ==================
const searchInput = document.getElementById('productSearch');
const searchResults = document.getElementById('searchResults');

const getProductImage = (product) => {
    if (product.product_img1) {
        return `
            <img 
                src="../product_images/${product.product_img1}" 
                alt="${product.product_title}"
                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
            >
            <div class="product-thumb-placeholder" style="display:none;">
                <i class="mdi mdi-image-off"></i>
            </div>
        `;
    }
    return `<div class="product-thumb-placeholder"><i class="mdi mdi-package-variant"></i></div>`;
};

searchInput.addEventListener('input', function () {
    const query = this.value.toLowerCase().trim();
    if (!query) {
        searchResults.style.display = 'none';
        return;
    }

    const filtered = productsData.filter(p =>
        p.product_title.toLowerCase().includes(query)
    );

    searchResults.innerHTML = filtered.length
        ? filtered.map(product => `
            <div class="search-result-item" onclick="selectProduct(${product.product_id})">
                <div class="product-thumb">${getProductImage(product)}</div>
                <div class="product-info-text">
                    <div class="name">${product.product_title}</div>
                    <div class="price">৳${parseFloat(product.product_price).toFixed(2)}</div>
                </div>
            </div>
        `).join('')
        : `<div style="padding:16px;text-align:center;color:#9ca3af;">No products found</div>`;

    searchResults.style.display = 'block';
});

// Hide search results when clicking outside
document.addEventListener('click', function(e) {
    if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
        searchResults.style.display = 'none';
    }
});

// ================== SELECT PRODUCT ==================
function selectProduct(productId) {
    const product = productsData.find(p => p.product_id == productId);
    if (!product) return;

    searchInput.value = '';
    searchResults.style.display = 'none';

    fetch('fetch-product-info.php?product_id=' + productId)
        .then(res => res.json())
        .then(data => {
            const hasVariants = data.sizes && data.sizes.length > 0;

            // Block duplicate ONLY for no-variant products
            if (!hasVariants && selectedProducts.some(p => p.id == productId)) {
                Swal.fire({
                    icon: 'info',
                    title: 'Already added',
                    text: 'This product has no variants and can only be added once.',
                    confirmButtonColor: '#6366f1'
                });
                return;
            }

            selectedProducts.push({
                id: productId,
                name: product.product_title,
                image: product.product_img1,
                product_price: product.product_price,
                sizes: data.sizes || [],
                sizeData: data.size_data || {},
                hasVariants,
                counter: productCounter++,
                selectedSize: '', // Store selected size
                quantity: 1 // Store quantity
            });

            renderSelectedProducts();
            calculateAllProducts();
            updateTotals();
        })
        .catch(error => {
            console.error('Error fetching product info:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to load product information.',
                confirmButtonColor: '#6366f1'
            });
        });
}

// ================== SAVE CURRENT VALUES BEFORE RENDER ==================
function saveCurrentValues() {
    selectedProducts.forEach((product, index) => {
        const container = document.querySelector(`[data-index="${index}"]`);
        if (!container) return;

        // Save quantity
        const qtyInput = container.querySelector('input[name*="product_quantity"]');
        if (qtyInput) {
            product.quantity = parseInt(qtyInput.value) || 1;
        }

        // Save selected size
        if (product.hasVariants) {
            const sizeSelect = container.querySelector('select[name*="product_size"]');
            if (sizeSelect) {
                product.selectedSize = sizeSelect.value;
            }
        }
    });
}

// ================== RENDER SELECTED PRODUCTS ==================
function renderSelectedProducts() {
    // Save current values before re-rendering
    saveCurrentValues();

    const container = document.getElementById('selectedProducts');

    if (selectedProducts.length === 0) {
        container.innerHTML = '<div class="empty-state">No products selected</div>';
        return;
    }

    container.innerHTML = selectedProducts.map((product, index) => {
        const imgSrc = product.image ? '../product_images/' + product.image : '';
        
        // Build size options with selected value
        let sizeOptions = '<option value="">Select size</option>';
        if (product.hasVariants) {
            sizeOptions += product.sizes.map(s => 
                `<option value="${s}" ${s === product.selectedSize ? 'selected' : ''}>${s}</option>`
            ).join('');
        }

        return `
        <div class="selected-product-item" data-index="${index}">
            ${imgSrc ? `<img src="${imgSrc}" class="product-image">` : 
            `<div class="product-image-placeholder"><i class="mdi mdi-package-variant"></i></div>`}
            
            <div class="product-details">
                <div class="product-title-row">
                    <div class="product-name">${product.name}</div>
                    <button type="button" class="remove-btn" onclick="removeProduct(${index})">
                        <i class="mdi mdi-delete"></i>
                    </button>
                </div>

                <div class="product-controls">
                    <div class="control-group">
                        <label class="control-label">Weight</label>
                        ${product.hasVariants ? `
                            <select class="control-select"
                                name="products[${product.counter}][product_size]"
                                onchange="updateProductPrice(${index})"
                                required>
                                ${sizeOptions}
                            </select>
                        ` : `
                            <input type="hidden" name="products[${product.counter}][product_size]" value="default">
                            <div class="meta-badge">No variants</div>
                        `}
                    </div>

                    <div class="control-group">
                        <label class="control-label">Quantity</label>
                        <input type="number" class="control-select"
                            name="products[${product.counter}][product_quantity]"
                            min="1" value="${product.quantity}"
                            onchange="updateProductPrice(${index})"
                            required>
                    </div>
                </div>

                <input type="hidden" name="products[${product.counter}][product_id]" value="${product.id}">
                <input type="hidden" name="products[${product.counter}][total_price]" class="product-total" value="0">

                <div class="price-display">
                    <div>
                        Quantity:
                        <span class="qty-display-${index}">1</span>
                        × ৳<span class="unit-price-${index}">0</span>
                    </div>
                    <div class="price-amount">
                        ৳<span class="total-price-${index}">0</span>
                    </div>
                </div>
            </div>
        </div>`;
    }).join('');
}

// ================== PRICE CALCULATIONS ==================
function calculateSingleProduct(index) {
    const product = selectedProducts[index];
    const container = document.querySelector(`[data-index="${index}"]`);
    if (!container) return;

    const qtyInput = container.querySelector('input[name*="product_quantity"]');
    const qty = parseInt(qtyInput?.value) || 1;

    let unitPrice = 0;

    if (product.hasVariants) {
        const sizeSelect = container.querySelector('select[name*="product_size"]');
        const size = sizeSelect?.value;

        if (!size || !product.sizeData[size]) {
            // Size not selected yet
            container.querySelector(`.qty-display-${index}`).textContent = qty;
            container.querySelector(`.unit-price-${index}`).textContent = '0';
            container.querySelector(`.total-price-${index}`).textContent = '0';
            container.querySelector('.product-total').value = 0;
            return;
        }
        unitPrice = parseInt(product.sizeData[size].price) || 0;
    } else {
        unitPrice = parseInt(product.product_price) || 0;
    }

    const total = unitPrice * qty;

    container.querySelector(`.qty-display-${index}`).textContent = qty;
    container.querySelector(`.unit-price-${index}`).textContent = unitPrice;
    container.querySelector(`.total-price-${index}`).textContent = total;
    container.querySelector('.product-total').value = total;
}

function calculateAllProducts() {
    selectedProducts.forEach((_, index) => {
        calculateSingleProduct(index);
    });
}

function updateProductPrice(index) {
    // Save the current selection to the product object
    const product = selectedProducts[index];
    const container = document.querySelector(`[data-index="${index}"]`);
    
    if (product.hasVariants) {
        const sizeSelect = container.querySelector('select[name*="product_size"]');
        product.selectedSize = sizeSelect?.value || '';
    }
    
    const qtyInput = container.querySelector('input[name*="product_quantity"]');
    product.quantity = parseInt(qtyInput?.value) || 1;
    
    calculateSingleProduct(index);
    updateTotals();
}

// ================== TOTALS ==================
function updateTotals() {
    let subtotal = 0;
    document.querySelectorAll('.product-total').forEach(input => {
        subtotal += parseFloat(input.value) || 0;
    });

    const discount = parseFloat(document.getElementById('discountAmount').value) || 0;
    const total = Math.max(subtotal - discount, 0);

    document.getElementById('subtotalDisplay').textContent = `৳${subtotal.toFixed(2)}`;
    document.getElementById('discountDisplay').textContent = discount.toFixed(2);
    document.getElementById('totalDisplay').textContent = `৳${total.toFixed(2)}`;
}

// ================== REMOVE PRODUCT ==================
function removeProduct(index) {
    selectedProducts.splice(index, 1);
    renderSelectedProducts();
    calculateAllProducts();
    updateTotals();
}

// ================== FORM VALIDATION ==================
document.getElementById('orderForm').addEventListener('submit', function(e) {
    // Check if any products are selected
    if (selectedProducts.length === 0) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'No Products',
            text: 'Please add at least one product to create an order.',
            confirmButtonColor: '#6366f1'
        });
        return;
    }

    // Validate all products have required fields
    let isValid = true;
    selectedProducts.forEach((product, index) => {
        const container = document.querySelector(`[data-index="${index}"]`);
        if (product.hasVariants) {
            const sizeSelect = container.querySelector('select[name*="product_size"]');
            if (!sizeSelect.value) {
                isValid = false;
                sizeSelect.focus();
            }
        }
    });

    if (!isValid) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Missing Information',
            text: 'Please select size for all products with variants.',
            confirmButtonColor: '#6366f1'
        });
    }
});

// ================== EVENT LISTENERS ==================
document.getElementById('discountAmount').addEventListener('input', updateTotals);

// Initialize location selectors if values are pre-selected
document.addEventListener('DOMContentLoaded', function() {
    // If division is already selected, update districts
    const divisionSelect = document.getElementById('division_id');
    if (divisionSelect.value) {
        updateDistricts();
        
        // If district is already selected, update thanas
        const districtSelect = document.getElementById('district_id');
        if (districtSelect.value) {
            updateThanas();
        }
    }
});
</script>


<?php require 'footer.php'; ?>