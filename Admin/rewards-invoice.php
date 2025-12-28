<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Reward Order Invoice';
require 'header.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    die("Invalid order ID");
}

// Fetch order details
$query = "SELECT 
    ro.*,
    rp.title as product_title,
    rp.description as product_description,
    rp.price_in_coins,
    rp.img as product_image,
    CONCAT(ui.user_fName, ' ', ui.user_lName) as user_name,
    ui.user_email,
    ui.user_phone,
    uac.available_coins,
    a.admin_username as processed_by
FROM reward_orders ro
JOIN reward_products rp ON ro.product_id = rp.id
JOIN user_info ui ON ro.user_id = ui.user_id
LEFT JOIN users_available_coin uac ON ro.user_id = uac.user_id
LEFT JOIN admin_info a ON ro.processed_by = a.admin_id
WHERE ro.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Order not found");
}

$order = $result->fetch_assoc();
?>

<style>
    @media print {
        body * {
            visibility: hidden;
        }
        .invoice-container, .invoice-container * {
            visibility: visible;
        }
        .invoice-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .no-print {
            display: none !important;
        }
    }
    
    .invoice-container {
        max-width: 800px;
        margin: 2rem auto;
        padding: 2rem;
        background: #fff;
        border: 1px solid #e0e0e0;
        box-shadow: 0 0 20px rgba(0,0,0,0.1);
    }
    
    .invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }
    
    .company-info h1 {
        font-size: 1.5rem;
        font-weight: 600;
        color: #000;
        margin: 0 0 0.5rem 0;
    }
    
    .company-info p {
        margin: 0.25rem 0;
        color: #666;
        font-size: 0.9rem;
    }
    
    .invoice-info h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: #000;
        margin: 0 0 1rem 0;
        text-align: right;
    }
    
    .invoice-details {
        margin-bottom: 2rem;
    }
    
    .details-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .detail-section {
        background: #f8f8f8;
        padding: 1.5rem;
        border-radius: 8px;
    }
    
    .detail-section h3 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #000;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #ddd;
    }
    
    .detail-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }
    
    .detail-label {
        font-weight: 600;
        color: #666;
    }
    
    .detail-value {
        font-weight: 500;
        color: #000;
        text-align: right;
    }
    
    .product-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 2rem;
    }
    
    .product-table th {
        background: #000;
        color: #fff;
        padding: 1rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .product-table td {
        padding: 1rem;
        border-bottom: 1px solid #e0e0e0;
        vertical-align: top;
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
    
    .coin-price {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1rem;
        font-weight: 700;
        color: #000;
    }
    
    .coin-icon {
        color: #FFD700;
        font-size: 1.2rem;
    }
    
    .total-section {
        background: #f8f8f8;
        padding: 1.5rem;
        border-radius: 8px;
        margin-top: 2rem;
    }
    
    .total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 1rem;
        margin-bottom: 0.75rem;
    }
    
    .total-label {
        font-weight: 600;
        color: #000;
    }
    
    .total-value {
        font-weight: 700;
        color: #000;
        font-size: 1.2rem;
    }
    
    .grand-total {
        font-size: 1.3rem;
        padding-top: 1rem;
        border-top: 2px solid #000;
    }
    
    .footer-notes {
        margin-top: 2rem;
        padding-top: 1rem;
        border-top: 1px solid #e0e0e0;
        color: #666;
        font-size: 0.85rem;
    }
    
    .status-badge {
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 4px;
        text-transform: uppercase;
        display: inline-block;
    }
    
    .status-<?php echo $order['status']; ?> {
        <?php 
        switch($order['status']) {
            case 'pending': echo 'background: #FFF3E0; color: #F57C00;'; break;
            case 'processing': echo 'background: #E3F2FD; color: #1976D2;'; break;
            case 'shipped': echo 'background: #E8F5E9; color: #388E3C;'; break;
            case 'completed': echo 'background: #E8F5E9; color: #2E7D32;'; break;
            case 'cancelled': echo 'background: #FFEBEE; color: #D32F2F;'; break;
            default: echo 'background: #f8f8f8; color: #666;';
        }
        ?>
    }
    
    .print-actions {
        text-align: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .btn-print {
        padding: 0.75rem 2rem;
        background: #000;
        color: #fff;
        border: none;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .btn-print:hover {
        background: #333;
    }
</style>

<div class="content-wrapper">
    <div class="print-actions no-print">
        <button class="btn-print" onclick="window.print()">
            <i class="mdi mdi-printer"></i> Print Invoice
        </button>
        <button class="btn-print" onclick="window.history.back()" style="background: #666; margin-left: 1rem;">
            <i class="mdi mdi-arrow-left"></i> Go Back
        </button>
    </div>

    <div class="invoice-container">
        <div class="invoice-header">
            <div class="company-info">
                <h1>Your Company Name</h1>
                <p>123 Street Address, City, Country</p>
                <p>Phone: +123 456 7890 | Email: info@company.com</p>
                <p>Website: www.company.com</p>
            </div>
            <div class="invoice-info">
                <h2>REWARD ORDER INVOICE</h2>
                <div class="detail-row">
                    <span class="detail-label">Invoice #:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Date:</span>
                    <span class="detail-value"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
                </div>
            </div>
        </div>

        <div class="details-grid">
            <div class="detail-section">
                <h3>Customer Information</h3>
                <div class="detail-row">
                    <span class="detail-label">Name:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['user_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['user_email']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Phone:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['user_phone']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Available Coins:</span>
                    <span class="detail-value">
                        <i class="mdi mdi-coin"></i> 
                        <?php echo number_format($order['available_coins'] ?: 0); ?>
                    </span>
                </div>
            </div>

            <div class="detail-section">
                <h3>Order Information</h3>
                <div class="detail-row">
                    <span class="detail-label">Order Status:</span>
                    <span class="detail-value">
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Order Date:</span>
                    <span class="detail-value"><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Last Updated:</span>
                    <span class="detail-value"><?php echo date('F j, Y g:i A', strtotime($order['updated_at'])); ?></span>
                </div>
                <?php if ($order['processed_by']): ?>
                <div class="detail-row">
                    <span class="detail-label">Processed By:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['processed_by']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="detail-section">
            <h3>Shipping Information</h3>
            <div class="detail-row">
                <span class="detail-label">Shipping Address:</span>
                <span class="detail-value"><?php echo htmlspecialchars($order['shipping_address'] ?: 'Not specified'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Contact Phone:</span>
                <span class="detail-value"><?php echo htmlspecialchars($order['phone'] ?: $order['user_phone']); ?></span>
            </div>
        </div>

        <table class="product-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="product-info">
                            <img src="<?php echo htmlspecialchars($order['product_image'] ?: 'uploads/placeholder.jpg'); ?>" 
                                 class="product-image" 
                                 alt="<?php echo htmlspecialchars($order['product_title']); ?>">
                            <div class="product-details">
                                <strong><?php echo htmlspecialchars($order['product_title']); ?></strong>
                                <small><?php echo htmlspecialchars(substr($order['product_description'] ?: 'No description', 0, 100)); ?>...</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="coin-price">
                            <i class="mdi mdi-coin coin-icon"></i>
                            <?php echo number_format($order['price_in_coins']); ?>
                        </div>
                    </td>
                    <td>
                        <strong><?php echo $order['quantity']; ?></strong>
                    </td>
                    <td>
                        <div class="coin-price">
                            <i class="mdi mdi-coin coin-icon"></i>
                            <?php echo number_format($order['total_coins']); ?>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="total-section">
            <div class="total-row">
                <span class="total-label">Subtotal:</span>
                <span class="total-value coin-price">
                    <i class="mdi mdi-coin coin-icon"></i>
                    <?php echo number_format($order['total_coins']); ?> coins
                </span>
            </div>
            <div class="total-row grand-total">
                <span class="total-label">Total Amount:</span>
                <span class="total-value coin-price">
                    <i class="mdi mdi-coin coin-icon"></i>
                    <?php echo number_format($order['total_coins']); ?> coins
                </span>
            </div>
        </div>

        <?php if ($order['admin_note']): ?>
        <div class="detail-section">
            <h3>Admin Notes</h3>
            <p><?php echo htmlspecialchars($order['admin_note']); ?></p>
        </div>
        <?php endif; ?>

        <div class="footer-notes">
            <p><strong>Terms & Conditions:</strong></p>
            <p>1. This is a reward order invoice. Coins have been deducted from customer's account.</p>
            <p>2. Products will be shipped within 3-5 business days after order confirmation.</p>
            <p>3. For any queries, contact support at support@company.com</p>
            <p style="margin-top: 1rem; text-align: center;">
                Thank you for your business!
            </p>
        </div>
    </div>
</div>

<script>
// Auto print option (optional)
window.onload = function() {
    // Uncomment below line to auto-print when page loads
    // window.print();
};
</script>

<?php require 'footer.php'; ?>