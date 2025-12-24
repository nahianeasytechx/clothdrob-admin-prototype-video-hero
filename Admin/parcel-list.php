<?php
$current_page = basename($_SERVER['PHP_SELF']); // Get the current page name
$page_title = 'Parcel List'; // Set the page title
?>
<?php require 'header.php'; ?>

<?php
// Define track_parcel function if not already defined
if (!function_exists('track_parcel')) {
    function track_parcel($tracking_code) {
        // This function should be defined in your helper files
        // For now, we'll return a placeholder
        if (empty($tracking_code)) {
            return 'No Tracking Code';
        }
        return 'Tracked - ' . substr($tracking_code, 0, 8) . '...';
    }
}

// Handle delete
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    $delete_sql = "DELETE FROM parcel_info WHERE parcel_id=?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Parcel deleted successfully!";
        echo "<script>window.location.href='parcel-list.php';</script>";
        exit();
    } else {
        $_SESSION['error_message'] = "Failed to delete parcel!";
    }
    $stmt->close();
}

// Search and filter functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with filters
$where_clause = "WHERE o.order_status != 'Pending' AND o.order_visibility = 'Show'";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (p.invoice_no LIKE ? OR p.tracking_code LIKE ? OR o.user_phone LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= 'sss';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(p.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(p.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Pagination variables
$limit = 20;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT p.parcel_id) as total 
                FROM parcel_info p
                JOIN order_info o ON p.invoice_no = o.invoice_no
                $where_clause";
                
$stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$count_result = $stmt->get_result();
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);
$stmt->close();

// Fetch parcels with pagination
$query = "SELECT p.*, 
                 o.user_phone,
                 o.city_address,
                 o.order_date,
                 o.order_status,
                 COUNT(DISTINCT o.order_no) as total_items,
                 SUM(o.total_price) as total_amount
          FROM parcel_info p
          JOIN order_info o ON p.invoice_no = o.invoice_no
          $where_clause
          GROUP BY p.parcel_id
          ORDER BY p.parcel_id DESC
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$parcels = [];
while ($row = $result->fetch_assoc()) {
    $parcels[] = $row;
}
$stmt->close();

// Display success/error messages from session
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>

<style>
    .colors-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #ffffff;
    }

    .colors-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .colors-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .btn-add {
        padding: 0.75rem 1.5rem;
        font-size: 0.9rem;
        font-weight: 600;
        background: #000;
        color: #fff;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-decoration: none;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-add:hover {
        background: #333;
        color: #fff;
    }

    .list-section {
        background: #fff;
        border: 1px solid #e0e0e0;
    }

    .list-header {
        background: #f8f8f8;
        padding: 1.5rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .list-header h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .search-filters {
        background: #f8f8f8;
        padding: 1.5rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .filter-row {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr auto;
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
    }

    .filter-input:focus,
    .filter-select:focus {
        outline: none;
        border-color: #000;
    }

    .btn-search,
    .btn-reset {
        padding: 0.65rem 1.25rem;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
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
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-reset:hover {
        background: #000;
        color: #fff;
    }

    .alert {
        padding: 0.75rem 1rem;
        margin: 1.5rem;
        border: 2px solid;
        font-size: 0.9rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .alert-success {
        background: #fff;
        color: #000;
        border-color: #000;
    }

    .alert-danger {
        background: #fff;
        color: #f44336;
        border-color: #f44336;
    }

    .table-info {
        padding: 1rem 1.5rem;
        background: #f8f8f8;
        border-bottom: 1px solid #e0e0e0;
        font-size: 0.9rem;
        font-weight: 600;
        color: #000;
    }

    .table-container {
        overflow-x: auto;
        max-height: 600px;
        overflow-y: auto;
    }

    .parcels-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
        min-width: 1200px;
    }

    .parcels-table thead {
        background: #000;
        color: #fff;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .parcels-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-right: 1px solid #333;
    }

    .parcels-table thead th:last-child {
        border-right: none;
    }

    .parcels-table tbody tr {
        border-bottom: 1px solid #e0e0e0;
        transition: background 0.2s ease;
    }

    .parcels-table tbody tr:hover {
        background: #f8f8f8;
    }

    .parcels-table tbody td {
        padding: 1rem 0.75rem;
        vertical-align: middle;
        color: #333;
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

    .tracking-code {
        font-family: monospace;
        font-size: 0.9rem;
        background: #f8f8f8;
        padding: 0.25rem 0.5rem;
        border: 1px solid #e0e0e0;
        display: inline-block;
    }

    .city-info {
        text-align: center;
    }

    .city-info strong {
        display: block;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.25rem;
    }

    .stats-info {
        text-align: center;
    }

    .stats-info strong {
        display: block;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.25rem;
    }

    .stats-info small {
        color: #666;
        font-size: 0.85rem;
    }

    .amount-info {
        text-align: right;
    }

    .amount-info strong {
        display: block;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.25rem;
    }

    .amount-info small {
        color: #666;
        font-size: 0.85rem;
    }

    .tracking-status {
        text-align: center;
    }

    .tracking-status span {
        display: inline-block;
        padding: 0.4rem 1rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-radius: 0;
        background: #000;
        color: #fff;
    }

    .order-status {
        text-align: center;
    }

    .order-status-badge {
        padding: 0.4rem 1rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-radius: 0;
        display: inline-block;
    }

    .status-processing {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }

    .status-shipped {
        background: #cce5ff;
        color: #004085;
        border: 1px solid #b8daff;
    }

    .status-completed {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .status-canceled {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .status-pending {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }

    .date-info {
        text-align: center;
    }

    .date-info strong {
        display: block;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.25rem;
    }

    .date-info small {
        color: #666;
        font-size: 0.85rem;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
    }

    .btn-edit,
    .btn-delete,
    .btn-track {
        padding: 0.45rem 1rem;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .btn-track {
        background: #000;
        color: #fff;
    }

    .btn-track:hover {
        background: #333;
    }

    .btn-delete {
        background: #fff;
        color: #000;
        border: 2px solid #000;
    }

    .btn-delete:hover {
        background: #000;
        color: #fff;
    }

    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: #999;
    }

    .empty-state i {
        font-size: 2.5rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .pagination-wrapper {
        padding: 1.5rem;
        background: #f8f8f8;
        border-top: 1px solid #e0e0e0;
    }

    .pagination {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }

    .page-item {
        list-style: none;
    }

    .page-link {
        padding: 0.5rem 0.75rem;
        background: #fff;
        border: 1px solid #ccc;
        color: #000;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s ease;
    }

    .page-link:hover {
        background: #000;
        color: #fff;
        border-color: #000;
    }

    .page-item.active .page-link {
        background: #000;
        color: #fff;
        border-color: #000;
    }

    .page-item.disabled .page-link {
        background: #f8f8f8;
        color: #ccc;
        cursor: not-allowed;
        border-color: #e0e0e0;
    }

    .pagination-info {
        text-align: center;
        color: #666;
        font-size: 0.9rem;
    }

    @media (max-width: 1024px) {
        .filter-row {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 768px) {
        .colors-container {
            padding: 1rem;
        }

        .colors-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }

        .filter-row {
            grid-template-columns: 1fr;
        }

        .action-buttons {
            flex-direction: column;
        }
    }
</style>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-package-variant"></i>
            </span> Parcel List
        </h3>
    </div>

    <div class="colors-container">
        <div class="colors-header">
            <h1>Parcel Management</h1>

        </div>

        <div class="list-section">
            <!-- Search & Sort Filters -->
            <div class="search-filters">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Search</label>
                            <input type="text" name="search" class="filter-input"
                                placeholder="Search invoice, tracking or phone..."
                                value="<?php echo htmlspecialchars($search); ?>">
                        </div>

                        <div class="filter-group">
                            <label>From Date</label>
                            <input type="date" name="date_from" class="filter-input"
                                value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>

                        <div class="filter-group">
                            <label>To Date</label>
                            <input type="date" name="date_to" class="filter-input"
                                value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>

                        <div style="display: flex; gap: 0.5rem; align-items: end;">
                            <button type="submit" class="btn-search">
                                <span class="mdi mdi-magnify"></span> Search
                            </button>
                            <a href="<?php echo basename($_SERVER['PHP_SELF']); ?>" class="btn-reset">
                                <span class="mdi mdi-refresh"></span> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <span class="mdi mdi-check-circle"></span> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <span class="mdi mdi-alert-circle"></span> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div class="table-info">
                <span class="mdi mdi-package-variant"></span>
                Total Parcels: <?php echo $total_rows; ?> | Page <?php echo $page; ?> of <?php echo $total_pages; ?>
            </div>

            <div class="table-container">
                <table class="parcels-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th style="width: 120px;">Invoice No</th>
                            <th style="width: 200px;">Tracking Code</th>
                            <th style="width: 200px;">Customer Phone</th>
                            <th style="width: 100px;">City</th>
                            <th style="width: 100px;">Items</th>
                            <th style="width: 120px;">Amount</th>
                            <th style="width: 120px;">Order Status</th>
                            <th style="width: 150px;">Parcel Status</th>
                            <th style="width: 120px;">Order Date</th>
                            <th style="width: 150px;">Created At</th>
                            <th style="width: 300px; text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($parcels) > 0): ?>
                            <?php $sl = $offset + 1; ?>
                            <?php foreach ($parcels as $parcel): ?>
                                <?php 
                                // Get tracking status using the same function from dashboard
                                $tracking_status = track_parcel($parcel['tracking_code']);
                                
                                // Format dates
                                $order_date = date('M d, Y', strtotime($parcel['order_date']));
                                $created_at = date('M d, Y H:i', strtotime($parcel['created_at']));
                                
                                // Get order status class
                                $order_status_class = 'status-pending';
                                $order_status_display = $parcel['order_status'];
                                
                                switch(strtolower($parcel['order_status'])) {
                                    case 'processing': 
                                        $order_status_class = 'status-processing';
                                        break;
                                    case 'shipped': 
                                        $order_status_class = 'status-shipped';
                                        break;
                                    case 'completed': 
                                        $order_status_class = 'status-completed';
                                        break;
                                    case 'canceled': 
                                        $order_status_class = 'status-canceled';
                                        break;
                                    default: 
                                        $order_status_class = 'status-pending';
                                }
                                ?>
                                <tr>
                                    <td><?php echo $sl++; ?></td>
                                    <td>
                                        <div class="customer-info">
                                            <strong><?php echo htmlspecialchars($parcel['invoice_no']); ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($parcel['tracking_code'])): ?>
                                            <div class="tracking-code"><?php echo htmlspecialchars($parcel['tracking_code']); ?></div>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="customer-info">
                                            <strong><?php echo htmlspecialchars($parcel['user_phone']); ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="city-info">
                                            <strong><?php echo htmlspecialchars($parcel['city_address']); ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stats-info">
                                            <strong><?php echo $parcel['total_items']; ?></strong>
                                            <small>items</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="amount-info">
                                            <strong>৳<?php echo number_format($parcel['total_amount'], 2); ?></strong>
                                        </div>
                                    </td>
                                    <td class="order-status">
                                        <span class="order-status-badge <?php echo $order_status_class; ?>">
                                            <?php echo htmlspecialchars($order_status_display); ?>
                                        </span>
                                    </td>
                                    <td class="tracking-status">
                                        <span class="text-primary"><?php echo htmlspecialchars($tracking_status); ?></span>
                                    </td>
                                    <td>
                                        <div class="date-info">
                                            <strong><?php echo $order_date; ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="date-info">
                                            <strong><?php echo $created_at; ?></strong>
                                        </div>
                                    </td>
<td>
    <div class="action-buttons">
        <?php if (!empty($parcel['tracking_code'])): ?>
            <a href='order_details.php?invoice_no=<?php echo $parcel['invoice_no']; ?>' 
               class="btn-track">
                 Details
            </a>
        <?php endif; ?>
        
        <a href="parcel-list.php?delete_id=<?php echo $parcel['parcel_id']; ?>" 
           class="btn-delete" 
           onclick="return confirmDelete()">
            <span class="mdi mdi-delete"></span> Delete
        </a>
    </div>
</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="12" class="empty-state">
                                    <i class="mdi mdi-package-variant-closed"></i>
                                    <p>No parcels found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-wrapper">
                    <ul class="pagination">
                        <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $page - 1;
                                echo http_build_query($query_params);
                            ?>">
                                &laquo;
                            </a>
                        </li>

                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);

                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php 
                                    $query_params = $_GET;
                                    $query_params['page'] = $i;
                                    echo http_build_query($query_params);
                                ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $page + 1;
                                echo http_build_query($query_params);
                            ?>">
                                &raquo;
                            </a>
                        </li>
                    </ul>
                    <div class="pagination-info">
                        Showing <?php echo min($limit, $total_rows - $offset); ?> of <?php echo $total_rows; ?> parcels
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!--------------------------->
<!-- END MAIN AREA -->
<!--------------------------->

<script>
// Track parcel
function trackParcel(trackingCode) {
    Swal.fire({
        title: 'Tracking Parcel',
        html: 'Tracking code: <strong>' + trackingCode + '</strong><br><br>Loading tracking info...',
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'View Details',
        cancelButtonText: 'Close'
    }).then((result) => {
        if (result.isConfirmed) {
            // Open tracking in new tab based on tracking code format
            if (trackingCode.startsWith('PTH')) {
                window.open('https://pathao.com/track/' + trackingCode, '_blank');
            } else if (trackingCode.startsWith('STF')) {
                window.open('https://steadfast.com.bd/track/' + trackingCode, '_blank');
            } else {
                // Default generic tracking
                window.open('https://tracking.com/search?q=' + trackingCode, '_blank');
            }
        }
    });
}

// Delete confirmation
function confirmDelete() {
    return Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        return result.isConfirmed;
    });
}

// Date range validation
document.addEventListener('DOMContentLoaded', function() {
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
});
</script>

<?php require 'footer.php'; ?>