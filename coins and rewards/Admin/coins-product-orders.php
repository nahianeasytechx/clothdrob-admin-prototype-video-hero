<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Reward Orders Management';

// Handle form submissions BEFORE including header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Start session and include database connection for POST handling
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include('database/dbConnection.php');
    
    if ($_POST['action'] === 'update_order_status') {
        $order_id = intval($_POST['order_id']);
        $status = trim($_POST['status']);
        $order_note = isset($_POST['order_note']) ? trim($_POST['order_note']) : '';

        // Update order status
        $stmt = $conn->prepare("UPDATE reward_orders SET order_status = ?, order_note = ?, order_date = NOW() WHERE id = ?");
        $stmt->bind_param('ssi', $status, $order_note, $order_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            // If order is completed, deduct coins from user
            if ($status === 'Completed') {
                $order_query = "SELECT rp.price_in_coins, ro.user_id 
                                FROM reward_orders ro 
                                JOIN reward_products rp ON ro.reward_product_id = rp.id 
                                WHERE ro.id = ?";
                $order_stmt = $conn->prepare($order_query);
                $order_stmt->bind_param('i', $order_id);
                $order_stmt->execute();
                $order_result = $order_stmt->get_result();
                $order_data = $order_result->fetch_assoc();

                if ($order_data) {
                    $update_coins = "UPDATE users_available_coin 
                                     SET available_coins = available_coins - ? 
                                     WHERE user_id = ?";
                    $coins_stmt = $conn->prepare($update_coins);
                    $coins_stmt->bind_param('ii', $order_data['price_in_coins'], $order_data['user_id']);
                    $coins_stmt->execute();
                }
            }

            $_SESSION['message'] = 'Order status updated successfully';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Failed to update order status: ' . $conn->error;
            $_SESSION['message_type'] = 'error';
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Include header.php which has session_start and DB connection
require 'header.php';

// Filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_filter = isset($_GET['date']) ? $_GET['date'] : 'all';

// Fetch reward orders
$query = "SELECT 
    ro.id as order_id,
    ro.order_no,
    rp.title as product_title,
    rp.price_in_coins,
    rp.img as product_image,
    CONCAT(ui.user_fName, ' ', ui.user_lName) as user_name,
    ui.user_email,
    ui.user_phone,
    ro.quantity,
    ro.total_price_in_coins as total_coins,
    ro.order_status as status,
    ro.shipping_address,
    ro.order_date as created_at,
    ro.order_date as updated_at,
    ro.order_note
FROM reward_orders ro
JOIN reward_products rp ON ro.reward_product_id = rp.id
JOIN user_info ui ON ro.user_id = ui.user_id
WHERE 1=1";

$params = [];
$types = '';

// Status filter
if ($status_filter !== 'all') {
    $query .= " AND ro.order_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

// Date filter
if ($date_filter === 'today') {
    $query .= " AND DATE(ro.order_date) = CURDATE()";
} elseif ($date_filter === 'week') {
    $query .= " AND ro.order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'month') {
    $query .= " AND ro.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$query .= " ORDER BY ro.order_date DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
$total_orders = $total_pending = $total_completed = $total_cancelled = 0;

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
    $total_orders++;
    switch ($row['status']) {
        case 'Pending': $total_pending++; break;
        case 'Completed': $total_completed++; break;
        case 'Canceled': $total_cancelled++; break;
    }
}
?>

<style>
    .orders-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #fff;
    }

    .orders-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .orders-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
    }

    .stats-cards {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: #fff;
        border: 1px solid #e0e0e0;
        padding: 1.5rem;
        border-radius: 8px;
        text-align: center;
    }

    .stat-card h3 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
    }

    .stat-card .number {
        font-size: 2rem;
        font-weight: 700;
        color: #000;
    }

    .stat-card.total .number { color: #2196F3; }
    .stat-card.pending .number { color: #FF9800; }
    .stat-card.completed .number { color: #4CAF50; }
    .stat-card.cancelled .number { color: #F44336; }

    .filters-bar {
        display: flex;
        gap: 1rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        padding: 1rem;
        background: #f8f8f8;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .filter-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #000;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        min-width: 70px;
    }

    .filter-select {
        padding: 0.5rem;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 0.85rem;
        min-width: 150px;
    }

    .filter-select:focus {
        outline: none;
        border-color: #000;
    }

    .table-container {
        background: #fff;
        border: 1px solid #e0e0e0;
        overflow-x: auto;
    }

    .orders-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .orders-table thead {
        background: #000;
        color: #fff;
    }

    .orders-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .orders-table tbody tr {
        border-bottom: 1px solid #e0e0e0;
    }

    .orders-table tbody tr:hover {
        background: #f8f8f8;
    }

    .orders-table tbody td {
        padding: 1rem 0.75rem;
        vertical-align: middle;
    }

    .order-info {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .order-number {
        font-weight: 600;
        color: #000;
        font-size: 0.9rem;
    }

    .order-date {
        font-size: 0.8rem;
        color: #666;
    }

    .product-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .product-image {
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
        font-size: 0.9rem;
    }

    .product-details small {
        color: #666;
        font-size: 0.8rem;
    }

    .user-info strong {
        display: block;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.25rem;
        font-size: 0.9rem;
    }

    .user-info small {
        color: #666;
        font-size: 0.8rem;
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

    .status-badge {
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 4px;
        text-transform: uppercase;
        display: inline-block;
    }

    .status-pending {
        background: #FFF3E0;
        color: #F57C00;
    }

    .status-processing {
        background: #E3F2FD;
        color: #1976D2;
    }

    .status-shipped {
        background: #E8F5E9;
        color: #388E3C;
    }

    .status-completed {
        background: #E8F5E9;
        color: #2E7D32;
    }

    .status-canceled {
        background: #FFEBEE;
        color: #D32F2F;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 0.5rem 0.75rem;
        border: none;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        border-radius: 4px;
        transition: all 0.3s ease;
    }

    .btn-view {
        background: #E3F2FD;
        color: #1976D2;
    }

    .btn-view:hover {
        background: #BBDEFB;
    }

    .btn-process {
        background: #FFF3E0;
        color: #F57C00;
    }

    .btn-process:hover {
        background: #FFE0B2;
    }

    .btn-invoice {
        background: #E8F5E9;
        color: #2E7D32;
    }

    .btn-invoice:hover {
        background: #C8E6C9;
    }

    .btn-note {
        background: #F3E5F5;
        color: #7B1FA2;
        padding: 0.4rem 0.75rem;
        border: none;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
    }

    .btn-note:hover {
        background: #E1BEE7;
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
        max-width: 800px;
        max-height: 90vh;
        overflow-y: auto;
        border-radius: 8px;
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
        border-radius: 8px 8px 0 0;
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
        padding: 0;
        line-height: 1;
    }

    .close:hover {
        opacity: 0.7;
    }

    .modal-body {
        padding: 2rem;
    }

    .order-details-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .detail-section {
        margin-bottom: 1.5rem;
    }

    .detail-section h3 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #000;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.75rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #e0e0e0;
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

    .form-control, .form-select {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
        box-sizing: border-box;
        border-radius: 4px;
    }

    .form-control:focus, .form-select:focus {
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
        border-radius: 0 0 8px 8px;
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
        border-radius: 4px;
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
        border-radius: 4px;
    }

    .btn-submit:hover {
        background: #333;
    }

    .no-orders {
        text-align: center;
        padding: 4rem 2rem;
        color: #999;
    }

    .no-orders i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .no-orders p {
        font-size: 1.1rem;
        margin-bottom: 1.5rem;
    }

    .order-details-container {
        display: none;
        background: #f8f8f8;
        padding: 1.5rem;
        margin: 1rem 0;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }

    .quick-update-form {
        display: flex;
        gap: 0.5rem;
        align-items: center;
    }

    .quick-update-select {
        padding: 0.4rem;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 0.8rem;
        min-width: 120px;
    }

    .btn-update {
    background: #000;
    color: #fff;
    padding: 0.4rem 0.75rem;
    border: none;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;

    }

    .btn-update:hover {
        background: #333;
    }

    /* Note Modal Specific Styles */
    .note-content {
        background: #f8f8f8;
        padding: 1.5rem;
        border-radius: 4px;
        border-left: 4px solid #7B1FA2;
        margin-bottom: 1.5rem;
        white-space: pre-wrap;
        word-wrap: break-word;
        max-height: 300px;
        overflow-y: auto;
    }

    .no-note {
        color: #999;
        font-style: italic;
        text-align: center;
        padding: 2rem;
        background: #f8f8f8;
        border-radius: 4px;
        border: 1px dashed #ccc;
    }
</style>

<!-- Note Modal -->
<div id="noteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Order Notes</h2>
            <button class="close" onclick="closeNoteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="noteDisplay" class="note-content"></div>
            <form method="POST" id="noteForm">
                <input type="hidden" name="order_id" id="modalOrderId">
                <input type="hidden" name="action" value="update_order_status">
                <div class="form-group">
                    <label for="modalStatus">Order Status</label>
                    <select name="status" id="modalStatus" class="form-select">
                        <option value="Pending">Pending</option>
                        <option value="Processing">Processing</option>
                        <option value="Shipped">Shipped</option>
                        <option value="Completed">Completed</option>
                        <option value="Canceled">Canceled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="modalOrderNote">Add/Update Note</label>
                    <textarea name="order_note" id="modalOrderNote" class="form-control" placeholder="Enter order notes..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeNoteModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-cart"></i>
            </span> Reward Orders Management
        </h3>
        <nav aria-label="breadcrumb">
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Reward Orders</li>
            </ul>
        </nav>
    </div>

    <div class="orders-container">
        <!-- Show success/error messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type'] === 'success' ? 'success' : 'danger'; ?> 
                alert-dismissible fade show" role="alert" style="margin-bottom: 2rem;">
                <?php echo $_SESSION['message']; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <div class="orders-header">
            <h1>Reward Orders Dashboard</h1>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-cards">
            <div class="stat-card total">
                <h3>Total Orders</h3>
                <div class="number"><?php echo $total_orders; ?></div>
            </div>
            <div class="stat-card pending">
                <h3>Pending</h3>
                <div class="number"><?php echo $total_pending; ?></div>
            </div>
            <div class="stat-card completed">
                <h3>Completed</h3>
                <div class="number"><?php echo $total_completed; ?></div>
            </div>
            <div class="stat-card cancelled">
                <h3>Canceled</h3>
                <div class="number"><?php echo $total_cancelled; ?></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-bar">
            <form method="GET" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                <div class="filter-group">
                    <span class="filter-label">Status:</span>
                    <select class="filter-select" name="status" onchange="this.form.submit()">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Orders</option>
                        <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Processing" <?php echo $status_filter === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="Shipped" <?php echo $status_filter === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Canceled" <?php echo $status_filter === 'Canceled' ? 'selected' : ''; ?>>Canceled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <span class="filter-label">Date:</span>
                    <select class="filter-select" name="date" onchange="this.form.submit()">
                        <option value="all" <?php echo $date_filter === 'all' ? 'selected' : ''; ?>>All Time</option>
                        <option value="today" <?php echo $date_filter === 'today' ? 'selected' : ''; ?>>Today</option>
                        <option value="week" <?php echo $date_filter === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                        <option value="month" <?php echo $date_filter === 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <?php if (count($orders) > 0): ?>
            <div class="table-container">
                <table class="orders-table" id="ordersTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Order #</th>
                            <th>Product</th>
                            <th>Customer</th>
                            <th>Quantity</th>
                            <th>Total Coins</th>
                            <th>Status</th>
                            <th>Order Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $index => $order): ?>
                            <tr id="order-row-<?php echo $order['order_id']; ?>">
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="order-info">
                                        <span class="order-number"><?php echo htmlspecialchars($order['order_no']); ?></span>
                                        <span class="order-date"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="product-info">
                                        <?php if ($order['product_image']): ?>
                                            <img src="<?php echo htmlspecialchars($order['product_image']); ?>" 
                                                 class="product-image" 
                                                 alt="<?php echo htmlspecialchars($order['product_title']); ?>">
                                        <?php endif; ?>
                                        <div class="product-details">
                                            <strong><?php echo htmlspecialchars($order['product_title']); ?></strong>
                                            <small>Price: 
                                                <span class="coin-price">
                                                    <i class="mdi mdi-coin coin-icon"></i>
                                                    <?php echo number_format($order['price_in_coins']); ?>
                                                </span>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <strong><?php echo htmlspecialchars($order['user_name']); ?></strong>
                                        <small><?php echo htmlspecialchars($order['user_email']); ?></small>
                                        <small><?php echo htmlspecialchars($order['user_phone']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <strong style="font-size: 1.1rem;"><?php echo $order['quantity']; ?></strong>
                                </td>
                                <td>
                                    <div class="coin-price">
                                        <i class="mdi mdi-coin coin-icon"></i>
                                        <?php echo number_format($order['total_coins']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $status_class = 'status-' . strtolower($order['status']);
                                    echo '<span class="status-badge ' . $status_class . '">' . $order['status'] . '</span>';
                                    ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="quick-update-form">
                                        <form method="POST" style="display: flex; gap: 0.5rem; align-items: center;">
                                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                            <input type="hidden" name="action" value="update_order_status">
                                            
                                            <select name="status" class="quick-update-select">
                                                <option value="Pending" <?php echo $order['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="Processing" <?php echo $order['status'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                                <option value="Shipped" <?php echo $order['status'] == 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                                                <option value="Completed" <?php echo $order['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="Canceled" <?php echo $order['status'] == 'Canceled' ? 'selected' : ''; ?>>Canceled</option>
                                            </select>
                                            
                                            <button type="button" class="btn-note" onclick="openNoteModal(<?php echo $order['order_id']; ?>, '<?php echo addslashes($order['order_note']); ?>', '<?php echo $order['status']; ?>')">
                                                <i class="mdi mdi-note-text"></i> Note
                                            </button>
                                            
                                            <button type="submit" class="btn-update">
                                                <i class="mdi mdi-check"></i> Update
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <!-- Order Details Row -->
                            <tr id="order-details-<?php echo $order['order_id']; ?>" style="display: none;">
                                <td colspan="9">
                                    <div class="order-details-container">
                                        <div class="order-details-grid">
                                            <div class="detail-section">
                                                <h3>Order Information</h3>
                                                <div class="detail-row">
                                                    <span class="detail-label">Order Number:</span>
                                                    <span class="detail-value"><?php echo htmlspecialchars($order['order_no']); ?></span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Order Date:</span>
                                                    <span class="detail-value"><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Status:</span>
                                                    <span class="detail-value">
                                                        <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                                            <?php echo $order['status']; ?>
                                                        </span>
                                                    </span>
                                                </div>
                                            </div>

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
                                            </div>

                                            <div class="detail-section">
                                                <h3>Product Information</h3>
                                                <div class="detail-row">
                                                    <span class="detail-label">Product:</span>
                                                    <span class="detail-value"><?php echo htmlspecialchars($order['product_title']); ?></span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Unit Price:</span>
                                                    <span class="detail-value coin-price">
                                                        <i class="mdi mdi-coin coin-icon"></i>
                                                        <?php echo number_format($order['price_in_coins']); ?> coins
                                                    </span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Quantity:</span>
                                                    <span class="detail-value"><?php echo $order['quantity']; ?></span>
                                                </div>
                                                <div class="detail-row">
                                                    <span class="detail-label">Total:</span>
                                                    <span class="detail-value coin-price">
                                                        <i class="mdi mdi-coin coin-icon"></i>
                                                        <?php echo number_format($order['total_coins']); ?> coins
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="detail-section">
                                                <h3>Shipping Information</h3>
                                                <div class="detail-row">
                                                    <span class="detail-label">Shipping Address:</span>
                                                    <span class="detail-value"><?php echo htmlspecialchars($order['shipping_address'] ?: 'Not specified'); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if ($order['order_note']): ?>
                                        <div class="detail-section">
                                            <h3>Order Notes</h3>
                                            <div style="background: #fff; padding: 1rem; border-radius: 4px; border-left: 4px solid #2196F3;">
                                                <?php echo htmlspecialchars($order['order_note']); ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <i class="mdi mdi-cart-off"></i>
                <p>No reward orders found</p>
                <p style="color: #666; font-size: 0.9rem;">When users redeem reward products, orders will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Note Modal Functions
function openNoteModal(orderId, note, status) {
    const modal = document.getElementById('noteModal');
    const noteDisplay = document.getElementById('noteDisplay');
    const orderIdInput = document.getElementById('modalOrderId');
    const statusSelect = document.getElementById('modalStatus');
    const noteTextarea = document.getElementById('modalOrderNote');
    
    // Set current values
    orderIdInput.value = orderId;
    statusSelect.value = status;
    noteTextarea.value = note;
    
    // Display current note
    if (note && note.trim() !== '') {
        noteDisplay.innerHTML = '<strong>Current Note:</strong><br>' + note.replace(/\n/g, '<br>');
        noteDisplay.style.display = 'block';
    } else {
        noteDisplay.innerHTML = '<div class="no-note">No notes yet</div>';
    }
    
    // Show modal
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeNoteModal() {
    const modal = document.getElementById('noteModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('noteModal');
    if (event.target == modal) {
        closeNoteModal();
    }
}

// Toggle order details visibility
function toggleOrderDetails(orderId) {
    const detailsRow = document.getElementById('order-details-' + orderId);
    const isVisible = detailsRow.style.display === 'table-row';
    
    // Hide all other details
    document.querySelectorAll('[id^="order-details-"]').forEach(row => {
        row.style.display = 'none';
    });
    
    // Toggle current details
    detailsRow.style.display = isVisible ? 'none' : 'table-row';
    
    // Scroll to details
    if (!isVisible) {
        detailsRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

// Add click event to order rows to toggle details
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.orders-table tbody tr[id^="order-row-"]').forEach(row => {
        row.addEventListener('click', function(e) {
            // Don't trigger if clicking on form elements or note button
            if (!e.target.closest('form') && !e.target.closest('button') && 
                !e.target.closest('select') && !e.target.closest('.btn-note')) {
                const orderId = this.id.replace('order-row-', '');
                toggleOrderDetails(orderId);
            }
        });
    });
});

// Show SweetAlert message if needed
<?php if (isset($_SESSION['swal_message'])): ?>
window.onload = function() {
    Swal.fire({
        icon: '<?php echo $_SESSION['swal_type'] ?? 'info'; ?>',
        title: '<?php echo $_SESSION['swal_title'] ?? ''; ?>',
        text: '<?php echo $_SESSION['swal_message']; ?>',
        confirmButtonText: 'OK'
    });
    <?php 
    unset($_SESSION['swal_message'], $_SESSION['swal_type'], $_SESSION['swal_title']);
    ?>
};
<?php endif; ?>
</script>

<?php require 'footer.php'; ?>