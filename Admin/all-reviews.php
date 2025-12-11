<?php
require 'header.php';
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'All Customer Reviews';

// Pagination variables
$limit = 20; // Number of records per page
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Search and filter variables
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$rating_filter = isset($_GET['rating']) ? intval($_GET['rating']) : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build WHERE clause for filters
$where_clause = "WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $where_clause .= " AND (cr.review_text LIKE ? OR u.user_fName LIKE ? OR u.user_lName LIKE ? OR p.product_title LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $types .= 'ssss';
}

if ($product_id > 0) {
    $where_clause .= " AND cr.product_id = ?";
    $params[] = $product_id;
    $types .= 'i';
}

if ($rating_filter > 0 && $rating_filter <= 5) {
    $where_clause .= " AND cr.ratings = ?";
    $params[] = $rating_filter;
    $types .= 'i';
}

if (!empty($date_from)) {
    $where_clause .= " AND DATE(cr.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $where_clause .= " AND DATE(cr.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Fetch total count for pagination
$count_query = "SELECT COUNT(*) as total FROM customer_reviews cr 
                LEFT JOIN user_info u ON cr.user_id = u.user_id
                LEFT JOIN product_info p ON cr.product_id = p.product_id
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

// Fetch reviews with pagination
$query = "SELECT cr.*, 
                 u.user_fName, 
                 u.user_lName, 
                 u.user_email,
                 p.product_title,
                 p.product_img1
          FROM customer_reviews cr 
          LEFT JOIN user_info u ON cr.user_id = u.user_id
          LEFT JOIN product_info p ON cr.product_id = p.product_id
          $where_clause
          ORDER BY cr.created_at DESC
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reviews_result = $stmt->get_result();
$reviews = [];
while ($row = $reviews_result->fetch_assoc()) {
    $reviews[] = $row;
}
$stmt->close();

// Fetch products for filter dropdown
$products_query = "SELECT product_id, product_title FROM product_info ORDER BY product_title ASC";
$products_result = $conn->query($products_query);
$products = [];
if ($products_result) {
    while ($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_stmt = $conn->prepare("DELETE FROM customer_reviews WHERE id = ?");
    $delete_stmt->bind_param("i", $delete_id);

    if ($delete_stmt->execute()) {
        $_SESSION['success_message'] = "Review deleted successfully!";
        echo "<script>window.location.href='all-reviews.php';</script>";
        exit();
    } else {
        $_SESSION['error_message'] = "Error deleting review.";
    }
    $delete_stmt->close();
}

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
        grid-template-columns: 2fr 1.5fr 1fr 1fr 1fr auto;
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

    .reviews-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
        min-width: 1200px;
    }

    .reviews-table thead {
        background: #000;
        color: #fff;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .reviews-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-right: 1px solid #333;
    }

    .reviews-table thead th:last-child {
        border-right: none;
    }

    .reviews-table tbody tr {
        border-bottom: 1px solid #e0e0e0;
        transition: background 0.2s ease;
    }

    .reviews-table tbody tr:hover {
        background: #f8f8f8;
    }

    .reviews-table tbody td {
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

    .product-cell {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .product-img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border: 2px solid #000;
    }

    .no-image {
        width: 60px;
        height: 60px;
        background: #f8f8f8;
        border: 2px solid #ccc;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #999;
        font-size: 1.5rem;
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

    .review-text {
        line-height: 1.6;
        color: #333;
        max-height: 100px;
        overflow-y: auto;
    }

    .rating-display {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
    }

    .stars {
        display: flex;
        gap: 0.25rem;
        font-size: 1rem;
    }

    .star-filled {
        color: #ffc107;
    }

    .star-empty {
        color: #ddd;
    }

    .rating-badge {
        background: #000;
        color: #fff;
        padding: 0.25rem 0.6rem;
        font-size: 0.8rem;
        font-weight: 600;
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
    .btn-view {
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

    .btn-edit {
        background: #ffc107;
        color: #000;
    }

    .btn-edit:hover {
        background: #e0a800;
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

    .btn-view {
        background: #000;
        color: #fff;
    }

    .btn-view:hover {
        background: #333;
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
                <i class="mdi mdi-comment-text"></i>
            </span> Reviews
        </h3>
    </div>

    <div class="colors-container">
        <div class="colors-header">
            <h1>Customer Reviews</h1>
            <a href="add-review.php" class="btn-add">
                <span class="mdi mdi-plus-circle"></span> Add Review
            </a>
        </div>

        <div class="list-section">
            <!-- Search & Sort Filters -->
            <div class="search-filters">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Search</label>
                            <input type="text" name="search" class="filter-input"
                                placeholder="Search reviews..."
                                value="<?php echo htmlspecialchars($search); ?>">
                        </div>

                        <div class="filter-group">
                            <label>Product</label>
                            <select name="product_id" class="filter-select">
                                <option value="">All Products</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['product_id']; ?>"
                                        <?php echo ($product_id == $product['product_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($product['product_title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Rating</label>
                            <select name="rating" class="filter-select">
                                <option value="">All</option>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <option value="<?php echo $i; ?>"
                                        <?php echo ($rating_filter == $i) ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> Star<?php echo ($i > 1) ? 's' : ''; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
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
                <span class="mdi mdi-comment-text"></span>
                Total Reviews: <?php echo $total_rows; ?> | Page <?php echo $page; ?> of <?php echo $total_pages; ?>
            </div>

            <div class="table-container">
                <table class="reviews-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th style="width: 180px;">Customer</th>
                            <th style="width: 220px;">Product</th>
                            <th>Review</th>
                            <th style="width: 100px;">Rating</th>
                            <th style="width: 120px;">Date</th>
                            <th style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($reviews) > 0): ?>
                            <?php foreach ($reviews as $review): ?>
                                <tr>
                                    <td><?php echo $review['id']; ?></td>
                                    <td>
                                        <div class="customer-info">
                                            <strong><?php echo htmlspecialchars($review['user_fName'] . ' ' . $review['user_lName']); ?></strong>
                                            <small><?php echo htmlspecialchars($review['user_email']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="product-cell">
                                            <?php if (!empty($review['product_img1'])): ?>
                                                <img src="../uploads/products/<?php echo htmlspecialchars($review['product_img1']); ?>"
                                                    alt="<?php echo htmlspecialchars($review['product_title']); ?>"
                                                    class="product-img">
                                            <?php else: ?>
                                                <div class="no-image">
                                                    <span class="mdi mdi-image"></span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="product-info">
                                                <strong><?php echo htmlspecialchars($review['product_title']); ?></strong>
                                                <small>ID: <?php echo $review['product_id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="review-text">
                                            <?php
                                            $review_text = htmlspecialchars($review['review_text']);
                                            echo strlen($review_text) > 150 ? substr($review_text, 0, 150) . '...' : $review_text;
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="rating-display">
                                            <div class="stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?php if ($i <= $review['ratings']): ?>
                                                        <span class="mdi mdi-star star-filled"></span>
                                                    <?php else: ?>
                                                        <span class="mdi mdi-star-outline star-empty"></span>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="rating-badge"><?php echo $review['ratings']; ?>/5</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="date-info">
                                            <strong><?php
                                                    $date = new DateTime($review['created_at']);
                                                    echo $date->format('M d, Y');
                                                    ?></strong>
                                            <small><?php echo $date->format('h:i A'); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-review.php?id=<?php echo $review['id']; ?>" class="btn-edit">
                                                <span class="mdi mdi-pencil"></span> Edit
                                            </a>
                                            <a href="all-reviews.php?delete_id=<?php echo $review['id']; ?>"
                                                class="btn-delete"
                                                onclick="return confirm('Are you sure you want to delete this review?');">
                                                <span class="mdi mdi-delete"></span> Delete
                                            </a>
                                            <a href="view-review.php?id=<?php echo $review['id']; ?>" class="btn-view">
                                                <span class="mdi mdi-eye"></span> View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <i class="mdi mdi-comment-outline"></i>
                                    <p>No reviews found</p>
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
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                &laquo;
                            </a>
                        </li>

                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);

                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                &raquo;
                            </a>
                        </li>
                    </ul>
                    <div class="pagination-info">
                        Showing <?php echo min($limit, $total_rows - $offset); ?> of <?php echo $total_rows; ?> reviews
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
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
    });
</script>

<?php require 'footer.php'; ?>