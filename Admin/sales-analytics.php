<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Sales Analytics Report';
require 'header.php';
// Load JSON data
$divisions = json_decode(file_get_contents('js/division.json'), true)['data'];
$districts = json_decode(file_get_contents('js/district.json'), true)['data'];
$thanas = json_decode(file_get_contents('js/thana.json'), true)['data'];

// Create maps for quick lookup
$district_map = [];
foreach ($districts as $district) {
    $district_map[$district['id']] = $district;
}

$thana_map = [];
foreach ($thanas as $thana) {
    $thana_map[$thana['id']] = $thana;
}

// Filter variables
$division_id = isset($_GET['division_id']) ? intval($_GET['division_id']) : 0;
$district_id = isset($_GET['district_id']) ? intval($_GET['district_id']) : 0;
$thana_id = isset($_GET['thana_id']) ? intval($_GET['thana_id']) : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$payment_method = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

// Use user_division_id, user_district_id, user_thana_id directly
if ($division_id > 0) {
    $where_clause .= " AND o.user_division_id = ?";
    $params[] = $division_id;
    $types .= 'i';
}

if ($district_id > 0) {
    $where_clause .= " AND o.user_district_id = ?";
    $params[] = $district_id;
    $types .= 'i';
}

if ($thana_id > 0) {
    $where_clause .= " AND o.user_thana_id = ?";
    $params[] = $thana_id;
    $types .= 'i';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(o.order_date) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(o.order_date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if (!empty($payment_method)) {
    $where_clause .= " AND o.payment_method = ?";
    $params[] = $payment_method;
    $types .= 's';
}

// Get filtered districts based on division
$filtered_districts = [];
if ($division_id > 0) {
    $filtered_districts = array_filter($districts, function($d) use ($division_id) {
        return $d['division_id'] == $division_id;
    });
}

// Get filtered thanas based on district
$filtered_thanas = [];
if ($district_id > 0) {
    $filtered_thanas = array_filter($thanas, function($t) use ($district_id) {
        return $t['district_id'] == $district_id;
    });
}

// Get payment methods for filter
$payment_methods_query = "SELECT DISTINCT payment_method FROM order_info WHERE payment_method != '' ORDER BY payment_method";
$payment_methods_result = $conn->query($payment_methods_query);
$payment_methods = [];
if ($payment_methods_result) {
    while ($row = $payment_methods_result->fetch_assoc()) {
        $payment_methods[] = $row['payment_method'];
    }
}

// Summary Statistics Query
$summary_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(o.total_price) as total_revenue,
    SUM(o.product_quantity) as total_quantity,
    AVG(o.total_price) as avg_order_value
    FROM order_info o
    $where_clause";

// Debug: Show the SQL query being executed (only if debug mode is enabled)
if (isset($_GET['debug'])) {
    $debug_sql = $summary_query;
    if (!empty($params)) {
        // Replace placeholders with actual values for debugging
        foreach ($params as $param) {
            $debug_sql = preg_replace('/\?/', "'" . $conn->real_escape_string($param) . "'", $debug_sql, 1);
        }
    }
    error_log("Sales Analytics SQL: $debug_sql");
}

// Execute summary query
$stmt = $conn->prepare($summary_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$summary_result = $stmt->get_result();
$summary = $summary_result->fetch_assoc();
$stmt->close();

// Revenue by Month (for chart)
$revenue_by_month_query = "SELECT 
    DATE_FORMAT(o.order_date, '%Y-%m') as month,
    SUM(o.total_price) as revenue
    FROM order_info o
    $where_clause
    GROUP BY DATE_FORMAT(o.order_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12";

$stmt = $conn->prepare($revenue_by_month_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$revenue_by_month_result = $stmt->get_result();
$revenue_by_month = [];
$revenue_labels = [];
$revenue_data = [];
while ($row = $revenue_by_month_result->fetch_assoc()) {
    $revenue_by_month[] = $row;
    $revenue_labels[] = date('M Y', strtotime($row['month'] . '-01'));
    $revenue_data[] = $row['revenue'];
}
$revenue_labels = array_reverse($revenue_labels);
$revenue_data = array_reverse($revenue_data);
$stmt->close();

// Top Products
$top_products_query = "SELECT 
    o.product_id,
    o.product_title,
    SUM(o.product_quantity) as total_quantity,
    SUM(o.total_price) as total_revenue
    FROM order_info o
    $where_clause
    GROUP BY o.product_id, o.product_title
    ORDER BY total_revenue DESC
    LIMIT 10";

$stmt = $conn->prepare($top_products_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$top_products_result = $stmt->get_result();
$top_products = [];
while ($row = $top_products_result->fetch_assoc()) {
    $top_products[] = $row;
}
$stmt->close();

// Top Districts
$top_districts_query = "SELECT 
    o.user_district_id,
    COUNT(*) as total_orders,
    SUM(o.total_price) as total_revenue
    FROM order_info o
    $where_clause
    GROUP BY o.user_district_id
    ORDER BY total_revenue DESC
    LIMIT 10";

$stmt = $conn->prepare($top_districts_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$top_districts_result = $stmt->get_result();
$top_districts = [];
while ($row = $top_districts_result->fetch_assoc()) {
    $district_id_val = $row['user_district_id'];
    $top_districts[] = [
        'user_district_id' => $district_id_val,
        'district_name' => isset($district_map[$district_id_val]) ? $district_map[$district_id_val]['name'] : 'Unknown',
        'total_orders' => $row['total_orders'],
        'total_revenue' => $row['total_revenue']
    ];
}
$stmt->close();

// Orders by Status
$orders_by_status_query = "SELECT 
    o.order_status,
    COUNT(*) as order_count,
    SUM(o.total_price) as total_revenue
    FROM order_info o
    $where_clause
    GROUP BY o.order_status
    ORDER BY order_count DESC";

$stmt = $conn->prepare($orders_by_status_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orders_by_status_result = $stmt->get_result();
$orders_by_status = [];
$status_labels = [];
$status_data = [];
while ($row = $orders_by_status_result->fetch_assoc()) {
    $orders_by_status[] = $row;
    $status_labels[] = $row['order_status'];
    $status_data[] = $row['order_count'];
}
$stmt->close();

// Recent Orders for table
$recent_orders_query = "SELECT o.* FROM order_info o $where_clause ORDER BY o.order_date DESC LIMIT 10";

$stmt = $conn->prepare($recent_orders_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$recent_orders_result = $stmt->get_result();
$recent_orders = [];
while ($row = $recent_orders_result->fetch_assoc()) {
    $row['district_name'] = isset($district_map[$row['user_district_id']]) ? $district_map[$row['user_district_id']]['name'] : 'Unknown';
    $row['thana_name'] = isset($thana_map[$row['user_thana_id']]) ? $thana_map[$row['user_thana_id']]['name'] : 'Unknown';
    
    // Get division name
    $division_name = 'Unknown';
    if ($row['user_division_id'] > 0) {
        foreach ($divisions as $div) {
            if ($div['id'] == $row['user_division_id']) {
                $division_name = $div['name'];
                break;
            }
        }
    }
    $row['division_name'] = $division_name;
    
    $recent_orders[] = $row;
}
$stmt->close();

// Debug: Let's check what we're getting
if (isset($_GET['debug'])) {
    error_log("Division ID filter: $division_id");
    error_log("District ID filter: $district_id");
    error_log("Thana ID filter: $thana_id");
    error_log("Total orders found: " . ($summary['total_orders'] ?? 0));
    error_log("Where clause: $where_clause");
    error_log("Params: " . json_encode($params));
}
?>

<style>
    .sales-report-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #ffffff;
    }

    .sales-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .sales-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .sales-subtitle {
        color: #666;
        margin-top: 0.5rem;
        font-size: 0.9rem;
    }

    .search-filters {
        background: #f8f8f8;
        padding: 1.5rem;
        border: 1px solid #e0e0e0;
        margin-bottom: 2rem;
    }

    .filter-row {
        display: grid;
        grid-template-columns: repeat(5, 1fr) auto;
        gap: 1rem;
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .filter-group label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #000;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .filter-input,
    .filter-select {
        padding: 0.65rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
        background: #fff;
        width: 100%;
    }

    .filter-input:focus,
    .filter-select:focus {
        outline: none;
        border-color: #000;
    }

    .btn-search,
    .btn-reset,
    .btn-export {
        padding: 0.65rem 1.25rem;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-search {
        background: #000;
        color: #fff;
    }

    .btn-search:hover {
        background: #333;
    }

    .btn-reset {
        background: #fff;
        color: #000;
        border: 2px solid #000;
    }

    .btn-reset:hover {
        background: #000;
        color: #fff;
    }

    .btn-export {
        background: #4CAF50;
        color: #fff;
    }

    .btn-export:hover {
        background: #45a049;
    }

    .summary-cards {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .summary-card {
        background: #fff;
        border: 1px solid #e0e0e0;
        padding: 1.5rem;
        text-align: center;
    }

    .summary-card h3 {
        font-size: 0.9rem;
        font-weight: 600;
        color: #666;
        text-transform: uppercase;
        margin: 0 0 1rem 0;
        letter-spacing: 0.5px;
    }

    .summary-value {
        font-size: 2rem;
        font-weight: 700;
        color: #000;
        margin: 0;
        line-height: 1;
    }

    .summary-label {
        font-size: 0.8rem;
        color: #666;
        margin-top: 0.5rem;
    }

    .chart-section {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .chart-card {
        background: #fff;
        border: 1px solid #e0e0e0;
        padding: 1.5rem;
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .chart-header h3 {
        font-size: 1rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
    }

    .table-section {
        background: #fff;
        border: 1px solid #e0e0e0;
        margin-bottom: 2rem;
    }

    .table-header {
        background: #f8f8f8;
        padding: 1.5rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .table-header h3 {
        font-size: 1rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .table-container {
        overflow-x: auto;
        max-height: 400px;
        overflow-y: auto;
    }

    .sales-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
        min-width: 1000px;
    }

    .sales-table thead {
        background: #000;
        color: #fff;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .sales-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-right: 1px solid #333;
    }

    .sales-table thead th:last-child {
        border-right: none;
    }

    .sales-table tbody tr {
        border-bottom: 1px solid #e0e0e0;
        transition: background 0.2s ease;
    }

    .sales-table tbody tr:hover {
        background: #f8f8f8;
    }

    .sales-table tbody td {
        padding: 1rem 0.75rem;
        vertical-align: middle;
        color: #333;
    }

    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-pending {
        background: #FFE5B4;
        color: #E67E22;
    }

    .status-processing {
        background: #E3F2FD;
        color: #1976D2;
    }

    .status-completed {
        background: #E8F5E9;
        color: #388E3C;
    }

    .status-cancelled {
        background: #FFEBEE;
        color: #D32F2F;
    }

    .customer-info strong {
        font-weight: 600;
        color: #000;
        display: block;
        margin-bottom: 0.25rem;
    }

    .customer-info small {
        color: #666;
        font-size: 0.85rem;
    }

    .product-info strong {
        font-weight: 600;
        color: #000;
        display: block;
        margin-bottom: 0.25rem;
    }

    .product-info small {
        color: #666;
        font-size: 0.85rem;
    }

    .no-data {
        text-align: center;
        padding: 3rem;
        color: #999;
    }

    .no-data i {
        font-size: 2.5rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .filter-buttons {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .debug-info {
        background: #f8f8f8;
        border: 1px solid #e0e0e0;
        padding: 1rem;
        margin-bottom: 1rem;
        font-family: monospace;
        font-size: 0.9rem;
        color: #666;
    }

    @media (max-width: 1200px) {
        .summary-cards {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .chart-section {
            grid-template-columns: 1fr;
        }
        
        .filter-row {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .sales-report-container {
            padding: 1rem;
        }
        
        .filter-row {
            grid-template-columns: 1fr;
        }
        
        .filter-buttons {
            flex-direction: column;
        }
        
        .summary-cards {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-chart-bar"></i>
            </span> Sales Analytics
        </h3>
    </div>

    <div class="sales-report-container">
        <div class="sales-header">
            <h1>Sales Report & Analytics</h1>
            <div class="sales-subtitle">
                <span class="mdi mdi-calendar"></span>
                <?php 
                    if (!empty($date_from) && !empty($date_to)) {
                        echo "Period: " . date('M d, Y', strtotime($date_from)) . " - " . date('M d, Y', strtotime($date_to));
                    } else {
                        echo "All Time Data";
                    }
                ?>
            </div>
        </div>

        <!-- Debug Info -->
        <?php if (isset($_GET['debug'])): ?>
        <div class="debug-info">
            <strong>Debug Information:</strong><br>
            Division ID: <?php echo $division_id; ?><br>
            District ID: <?php echo $district_id; ?><br>
            Thana ID: <?php echo $thana_id; ?><br>
            Total Orders: <?php echo $summary['total_orders'] ?? 0; ?><br>
            SQL Query: <?php echo htmlspecialchars($summary_query); ?><br>
            Where Clause: <?php echo htmlspecialchars($where_clause); ?><br>
            Params: <?php echo json_encode($params); ?><br>
            Types: <?php echo $types; ?>
        </div>
        <?php endif; ?>

        <!-- Search & Filters -->
        <div class="search-filters">
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Division</label>
                        <select name="division_id" id="division_id" class="filter-select" onchange="updateDistricts()">
                            <option value="">All Divisions</option>
                            <?php foreach ($divisions as $division): ?>
                                <option value="<?php echo $division['id']; ?>"
                                    <?php echo ($division_id == $division['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($division['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>District</label>
                        <select name="district_id" id="district_id" class="filter-select" onchange="updateThanas()">
                            <option value="">All Districts</option>
                            <?php foreach ($filtered_districts as $district): ?>
                                <option value="<?php echo $district['id']; ?>"
                                    <?php echo ($district_id == $district['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($district['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Thana</label>
                        <select name="thana_id" id="thana_id" class="filter-select">
                            <option value="">All Thanas</option>
                            <?php foreach ($filtered_thanas as $thana): ?>
                                <option value="<?php echo $thana['id']; ?>"
                                    <?php echo ($thana_id == $thana['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($thana['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Payment Method</label>
                        <select name="payment_method" class="filter-select">
                            <option value="">All Methods</option>
                            <?php foreach ($payment_methods as $method): ?>
                                <option value="<?php echo htmlspecialchars($method); ?>"
                                    <?php echo ($payment_method == $method) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($method); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Date From</label>
                        <input type="date" name="date_from" class="filter-input"
                            value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>

                    <div class="filter-group">
                        <label>Date To</label>
                        <input type="date" name="date_to" class="filter-input"
                            value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                </div>

                <div class="filter-buttons">
                    <button type="submit" class="btn-search">
                        <span class="mdi mdi-filter"></span> Apply Filters
                    </button>
                    <a href="<?php echo basename($_SERVER['PHP_SELF']); ?>" class="btn-reset">
                        <span class="mdi mdi-refresh"></span> Reset
                    </a>
                    <!-- <button type="button" class="btn-export" onclick="exportReport()">
                        <span class="mdi mdi-file-export"></span> Export Report
                    </button> -->

                    <!-- Sales Debug button commented -->
                    <!-- <?php if (!isset($_GET['debug'])): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['debug' => 1])); ?>" class="btn-reset">
                        <span class="mdi mdi-bug"></span> Debug
                    </a>
                    <?php else: ?>
                    <a href="?<?php 
                        $debug_params = $_GET;
                        unset($debug_params['debug']);
                        echo http_build_query($debug_params); 
                    ?>" class="btn-reset">
                        <span class="mdi mdi-eye-off"></span> Hide Debug
                    </a>
                    <?php endif; ?> -->
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card">
                <h3>Total Orders</h3>
                <p class="summary-value"><?php echo number_format($summary['total_orders'] ?? 0); ?></p>
                <div class="summary-label">Total Orders Placed</div>
            </div>
            <div class="summary-card">
                <h3>Total Revenue</h3>
                <p class="summary-value">৳<?php echo number_format($summary['total_revenue'] ?? 0); ?></p>
                <div class="summary-label">Total Sales Amount</div>
            </div>
            <div class="summary-card">
                <h3>Total Quantity</h3>
                <p class="summary-value"><?php echo number_format($summary['total_quantity'] ?? 0); ?></p>
                <div class="summary-label">Total Items Sold</div>
            </div>
            <div class="summary-card">
                <h3>Avg. Order Value</h3>
                <p class="summary-value">৳<?php echo number_format($summary['avg_order_value'] ?? 0, 2); ?></p>
                <div class="summary-label">Average per Order</div>
            </div>
        </div>

        <!-- Show message if no data found -->
        <?php if (($summary['total_orders'] ?? 0) == 0): ?>
        <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 1rem; margin-bottom: 2rem; color: #856404;">
            <strong><span class="mdi mdi-alert"></span> No orders found with the current filters.</strong>
            <p style="margin: 0.5rem 0 0 0;">Try adjusting your filters.</p>
        </div>
        <?php endif; ?>

        <!-- Charts Section (only show if we have data) -->
        <?php if (($summary['total_orders'] ?? 0) > 0): ?>
        <div class="chart-section">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Revenue Trend</h3>
                    <span class="mdi mdi-chart-line"></span>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3>Orders by Status</h3>
                    <span class="mdi mdi-chart-pie"></span>
                </div>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Products Table -->
        <div class="table-section">
            <div class="table-header">
                <h3>Top 10 Products by Revenue</h3>
            </div>
            <div class="table-container">
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Revenue</th>
                            <th>Avg. Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($top_products) > 0): ?>
                            <?php foreach ($top_products as $index => $product): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <div class="product-info">
                                            <strong><?php echo htmlspecialchars($product['product_title']); ?></strong>
                                            <small>ID: <?php echo $product['product_id']; ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo number_format($product['total_quantity']); ?></td>
                                    <td><strong>৳<?php echo number_format($product['total_revenue']); ?></strong></td>
                                    <td>৳<?php echo number_format($product['total_revenue'] / $product['total_quantity'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="no-data">
                                    <i class="mdi mdi-package-variant"></i>
                                    <p>No product data found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Districts Table -->
        <div class="table-section">
            <div class="table-header">
                <h3>Top 10 Districts by Revenue</h3>
            </div>
            <div class="table-container">
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>District</th>
                            <th>Orders</th>
                            <th>Revenue</th>
                            <th>Avg. Order Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($top_districts) > 0): ?>
                            <?php foreach ($top_districts as $index => $district): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <div class="product-info">
                                            <strong><?php echo htmlspecialchars($district['district_name']); ?></strong>
                                            <small>ID: <?php echo $district['user_district_id']; ?></small>
                                        </div>
                                    </td>
                                    <td><?php echo number_format($district['total_orders']); ?></td>
                                    <td><strong>৳<?php echo number_format($district['total_revenue']); ?></strong></td>
                                    <td>৳<?php echo number_format($district['total_revenue'] / $district['total_orders'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="no-data">
                                    <i class="mdi mdi-map-marker"></i>
                                    <p>No district data found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Orders Table -->
        <div class="table-section">
            <div class="table-header">
                <h3>Recent Orders</h3>
            </div>
            <div class="table-container">
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Location</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_orders) > 0): ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td><?php echo $order['order_no']; ?></td>
                                    <td>
                                        <div class="customer-info">
                                            <strong><?php echo htmlspecialchars($order['user_full_name']); ?></strong>
                                            <small><?php echo htmlspecialchars($order['user_phone']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="product-info">
                                            <strong><?php echo htmlspecialchars($order['product_title']); ?></strong>
                                            <small>Qty: <?php echo $order['product_quantity']; ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="product-info">
                                            <small>Division: <?php echo htmlspecialchars($order['division_name']); ?></small>
                                            <small>District: <?php echo htmlspecialchars($order['district_name']); ?></small>
                                            <small>Thana: <?php echo htmlspecialchars($order['thana_name']); ?></small>
                                        </div>
                                    </td>
                                    <td><strong>৳<?php echo number_format($order['total_price']); ?></strong></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch(strtolower($order['order_status'])) {
                                            case 'pending': $status_class = 'status-pending'; break;
                                            case 'processing': $status_class = 'status-processing'; break;
                                            case 'completed': $status_class = 'status-completed'; break;
                                            case 'cancelled': $status_class = 'status-cancelled'; break;
                                            default: $status_class = 'status-pending';
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $date = new DateTime($order['order_date']);
                                        echo $date->format('M d, Y h:i A');
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="no-data">
                                    <i class="mdi mdi-shopping"></i>
                                    <p>No orders found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Create maps for JavaScript
const divisions = <?php echo json_encode($divisions); ?>;
const districts = <?php echo json_encode($districts); ?>;
const thanas = <?php echo json_encode($thanas); ?>;

document.addEventListener('DOMContentLoaded', function() {
    // Date range validation
    const dateFrom = document.querySelector('input[name="date_from"]');
    const dateTo = document.querySelector('input[name="date_to"]');

    if (dateFrom && dateTo) {
        dateFrom.addEventListener('change', function() {
            dateTo.min = this.value;
        });

        dateTo.addEventListener('change', function() {
            if (dateFrom.value && this.value < dateFrom.value) {
                alert('End date cannot be before start date');
                this.value = '';
            }
        });
    }

    // Update districts when division changes
    const divisionSelect = document.getElementById('division_id');
    if (divisionSelect) {
        divisionSelect.addEventListener('change', updateDistricts);
    }
    
    // Update thanas when district changes
    const districtSelect = document.getElementById('district_id');
    if (districtSelect) {
        districtSelect.addEventListener('change', updateThanas);
    }

    // Initialize Revenue Chart (only if we have data)
    <?php if (($summary['total_orders'] ?? 0) > 0 && !empty($revenue_data)): ?>
    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        const revenueChart = new Chart(revenueCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($revenue_labels); ?>,
                datasets: [{
                    label: 'Revenue (৳)',
                    data: <?php echo json_encode($revenue_data); ?>,
                    borderColor: '#000',
                    backgroundColor: 'rgba(0, 0, 0, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '৳' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>

    // Initialize Status Chart (only if we have data)
    <?php if (($summary['total_orders'] ?? 0) > 0 && !empty($status_data)): ?>
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        const statusColors = {
            'Pending': '#FFE5B4',
            'Processing': '#E3F2FD',
            'Completed': '#E8F5E9',
            'Cancelled': '#FFEBEE',
            'Shipped': '#FFF3E0',
            'Delivered': '#E8F5E9'
        };
        
        const statusChartData = {
            labels: <?php echo json_encode($status_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($status_data); ?>,
                backgroundColor: <?php echo json_encode($status_labels); ?>.map(label => statusColors[label] || '#CCCCCC'),
                borderWidth: 1,
                borderColor: '#fff'
            }]
        };
        
        const statusChart = new Chart(statusCtx.getContext('2d'), {
            type: 'doughnut',
            data: statusChartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.parsed;
                                return label;
                            }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
});

function updateDistricts() {
    const divisionId = document.getElementById('division_id').value;
    const districtSelect = document.getElementById('district_id');
    
    if (!districtSelect) return;
    
    // Filter districts based on selected division
    const filteredDistricts = districts.filter(district => district.division_id == divisionId);
    
    // Update district select options
    districtSelect.innerHTML = '<option value="">All Districts</option>';
    filteredDistricts.forEach(district => {
        districtSelect.innerHTML += `<option value="${district.id}">${district.name}</option>`;
    });
    
    // Clear thana selection
    updateThanas();
}

function updateThanas() {
    const districtId = document.getElementById('district_id').value;
    const thanaSelect = document.getElementById('thana_id');
    
    if (!thanaSelect) return;
    
    // Filter thanas based on selected district
    const filteredThanas = thanas.filter(thana => thana.district_id == districtId);
    
    // Update thana select options
    thanaSelect.innerHTML = '<option value="">All Thanas</option>';
    filteredThanas.forEach(thana => {
        thanaSelect.innerHTML += `<option value="${thana.id}">${thana.name}</option>`;
    });
}

function exportReport() {
    // Get current filter values
    const form = document.querySelector('form');
    const formData = new FormData(form);
    const params = new URLSearchParams(formData).toString();
    
    // Open export page in new tab
    window.open(`export-sales.php?${params}`, '_blank');
}
</script>

<?php require 'footer.php'; ?>