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
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .table {
        min-width: 1200px;
        margin-bottom: 0;
    }

    .table th {
        background-color: #343a40;
        color: white;
        border: none;
        padding: 15px 10px;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 13px;
        letter-spacing: 0.5px;
    }

    .table td {
        padding: 15px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #dee2e6;
    }

    .table-striped tbody tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, 0.02);
    }

    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.08);
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        transition: all 0.2s ease;
    }

    .btn-action {
        padding: 8px 12px;
        font-size: 14px;
        border-radius: 4px;
        min-width: 70px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }

    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .btn-action i {
        font-size: 14px;
    }

    .review-text {
        line-height: 1.5;
        font-size: 14px;
        max-height: 120px;
        overflow-y: auto;
        padding-right: 10px;
    }

    .review-text::-webkit-scrollbar {
        width: 5px;
    }

    .review-text::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
    }

    .review-text::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 3px;
    }

    .review-text::-webkit-scrollbar-thumb:hover {
        background: #555;
    }

    .customer-info,
    .product-info,
    .date-info {
        line-height: 1.4;
    }

    .star-rating-small {
        display: inline-flex;
        gap: 2px;
    }

    .badge {
        font-weight: 500;
        padding: 4px 8px;
    }

    .no-image {
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .empty-state {
        padding: 40px 20px;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .btn-action {
            padding: 6px 10px;
            font-size: 12px;
            min-width: 60px;
        }

        .btn-action i {
            font-size: 12px;
        }

        .table td,
        .table th {
            padding: 10px 8px;
        }
    }
</style>
<!--------------------------->
<!-- START MAIN AREA -->
<!--------------------------->
<div class="content-wrapper">
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">All Reviews</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-comments"></i> Customer Reviews</h4>
                        <a href="add-review.php" class="btn btn-light btn-sm">
                            <i class="fas fa-plus"></i> Add New Review
                        </a>
                    </div>
                    <div class="card-body">
                        <!-- Search and Filter Form -->
                        <form method="GET" action="" class="mb-4">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="search">Search</label>
                                        <input type="text" class="form-control" id="search" name="search"
                                            value="<?php echo htmlspecialchars($search); ?>"
                                            placeholder="Search reviews...">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="product_id">Product</label>
                                        <select class="form-control" id="product_id" name="product_id">
                                            <option value="">All Products</option>
                                            <?php foreach ($products as $product): ?>
                                                <option value="<?php echo $product['product_id']; ?>"
                                                    <?php echo ($product_id == $product['product_id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($product['product_title']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="rating">Rating</label>
                                        <select class="form-control" id="rating" name="rating">
                                            <option value="">All Ratings</option>
                                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                                <option value="<?php echo $i; ?>"
                                                    <?php echo ($rating_filter == $i) ? 'selected' : ''; ?>>
                                                    <?php echo $i; ?> Star<?php echo ($i > 1) ? 's' : ''; ?>
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="date_from">From Date</label>
                                        <input type="date" class="form-control" id="date_from" name="date_from"
                                            value="<?php echo htmlspecialchars($date_from); ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="date_to">To Date</label>
                                        <input type="date" class="form-control" id="date_to" name="date_to"
                                            value="<?php echo htmlspecialchars($date_to); ?>">
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <button type="submit" class="btn btn-primary btn-block">
                                            <i class="fas fa-filter"></i> Filter
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>

                        <!-- Reviews Statistics -->
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <div class="row text-center">
                                            <div class="col-md-3">
                                                <h5 class="text-primary"><?php echo $total_rows; ?></h5>
                                                <p class="text-muted mb-0">Total Reviews</p>
                                            </div>
                                            <div class="col-md-3">
                                                <h5 class="text-success"><?php echo $limit; ?></h5>
                                                <p class="text-muted mb-0">Per Page</p>
                                            </div>
                                            <div class="col-md-3">
                                                <h5 class="text-info"><?php echo $page; ?></h5>
                                                <p class="text-muted mb-0">Current Page</p>
                                            </div>
                                            <div class="col-md-3">
                                                <h5 class="text-warning"><?php echo $total_pages; ?></h5>
                                                <p class="text-muted mb-0">Total Pages</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Reviews Table -->
                        <!-- Reviews Table -->
                        <div class="table-responsive" style="overflow-x: auto;">
                            <table class="table table-bordered table-hover table-striped" style="min-width: 1200px;">
                                <thead class="thead-dark">
                                    <tr>
                                        <th width="60" class="text-center">ID</th>
                                        <th width="200">Customer</th>
                                        <th width="250">Product</th>
                                        <th width="300">Review</th>
                                        <th width="120" class="text-center">Rating</th>
                                        <th width="120" class="text-center">Date</th>
                                        <th width="120" class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($reviews) > 0): ?>
                                        <?php foreach ($reviews as $review): ?>
                                            <tr>
                                                <td class="text-center"><?php echo $review['id']; ?></td>
                                                <td>
                                                    <div class="customer-info">
                                                        <strong class="d-block"><?php echo htmlspecialchars($review['user_fName'] . ' ' . $review['user_lName']); ?></strong>
                                                        <small class="text-muted"><?php echo htmlspecialchars($review['user_email']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if (!empty($review['product_img1'])): ?>
                                                            <img src="../uploads/products/<?php echo htmlspecialchars($review['product_img1']); ?>"
                                                                alt="<?php echo htmlspecialchars($review['product_title']); ?>"
                                                                class="img-thumbnail mr-3" style="width: 60px; height: 60px; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="no-image mr-3 d-flex align-items-center justify-content-center"
                                                                style="width: 60px; height: 60px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px;">
                                                                <i class="fas fa-image text-muted"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="product-info">
                                                            <strong class="d-block"><?php echo htmlspecialchars($review['product_title']); ?></strong>
                                                            <small class="text-muted">ID: <?php echo $review['product_id']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="review-text" style="max-height: 120px; overflow-y: auto; padding-right: 10px;">
                                                        <?php
                                                        $review_text = htmlspecialchars($review['review_text']);
                                                        if (strlen($review_text) > 200) {
                                                            echo nl2br(substr($review_text, 0, 200) . '...');
                                                            echo '<small class="text-primary d-block mt-1">Read more</small>';
                                                        } else {
                                                            echo nl2br($review_text);
                                                        }
                                                        ?>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex flex-column align-items-center">
                                                        <div class="star-rating-small mb-1">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <?php if ($i <= $review['ratings']): ?>
                                                                    <i class="fas fa-star text-warning" style="font-size: 16px;"></i>
                                                                <?php else: ?>
                                                                    <i class="far fa-star text-muted" style="font-size: 16px;"></i>
                                                                <?php endif; ?>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <div>
                                                            <span class="badge badge-pill badge-info" style="font-size: 12px;">
                                                                <?php echo $review['ratings']; ?>/5
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <div class="date-info">
                                                        <div class="font-weight-bold"><?php
                                                                                        $date = new DateTime($review['created_at']);
                                                                                        echo $date->format('M d, Y');
                                                                                        ?></div>
                                                        <div class="text-muted small"><?php echo $date->format('h:i A'); ?></div>
                                                    </div>
                                                </td>
<td class="text-center">
    <div class="btn-group" role="group" style="gap: 5px;">
        <a href="edit-review.php?id=<?php echo $review['id']; ?>"
            class="btn btn-warning btn-action" title="Edit Review">
            <i class="fas fa-edit mr-1"></i> Edit
        </a>
<a href="all-reviews.php?delete_id=<?php echo $review['id']; ?>"
   class="btn btn-danger btn-action"
   onclick="return confirm('Are you sure you want to delete this review?');">
    <i class="fas fa-trash mr-1"></i> Delete
</a>

        <a href="view-review.php?id=<?php echo $review['id']; ?>"
            class="btn btn-info btn-action" title="View Details">
            <i class="fas fa-eye mr-1"></i> View
        </a>
    </div>
</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <div class="empty-state">
                                                    <i class="fas fa-comment-slash fa-4x text-muted mb-4"></i>
                                                    <h4 class="text-muted">No reviews found</h4>
                                                    <p class="text-muted mb-4">
                                                        <?php echo !empty($search) || $product_id > 0 || $rating_filter > 0 ?
                                                            'Try changing your filters or search terms' :
                                                            'Start by adding some customer reviews'; ?>
                                                    </p>
                                                    <?php if (empty($search) && $product_id == 0 && $rating_filter == 0): ?>
                                                        <a href="add-review.php" class="btn btn-primary btn-lg">
                                                            <i class="fas fa-plus mr-2"></i> Add First Review
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="all-review.php" class="btn btn-outline-secondary">
                                                            <i class="fas fa-times mr-2"></i> Clear Filters
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?<?php
                                                                    echo http_build_query(array_merge($_GET, ['page' => $page - 1]));
                                                                    ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>

                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);

                                    for ($i = $start_page; $i <= $end_page; $i++):
                                    ?>
                                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php
                                                                        echo http_build_query(array_merge($_GET, ['page' => $i]));
                                                                        ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?<?php
                                                                    echo http_build_query(array_merge($_GET, ['page' => $page + 1]));
                                                                    ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                            <p class="text-center text-muted">
                                Showing <?php echo min($limit, $total_rows - $offset); ?> of <?php echo $total_rows; ?> reviews
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .star-rating-small {
        font-size: 14px;
    }

    .table th {
        background-color: #f8f9fa;
        border-top: none;
    }

    .img-thumbnail {
        object-fit: cover;
    }

    .btn-group-sm>.btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
        line-height: 1.5;
    }

    .table-hover tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
    }

    .card-header {
        border-bottom: 1px solid rgba(0, 0, 0, 0.125);
    }

    .breadcrumb {
        background-color: transparent;
        padding: 0;
        margin-bottom: 1rem;
    }

    .card-body .btn {
        width: 100%;
        padding: 15px;
        margin-bottom: 0px;
    }
</style>

<script>
    // Clear filters
    document.addEventListener('DOMContentLoaded', function() {
        // Add clear filter button functionality
        const form = document.querySelector('form[method="GET"]');
        if (form && (<?php echo !empty($search) || $product_id > 0 || $rating_filter > 0 || !empty($date_from) || !empty($date_to) ? 'true' : 'false'; ?>)) {
            const clearBtn = document.createElement('div');
            clearBtn.className = 'col-md-12 mt-2';
            clearBtn.innerHTML = '<button type="button" class="btn btn-outline-secondary" onclick="window.location.href=\'all-review.php\'"><i class="fas fa-times"></i> Clear All Filters</button>';
            form.querySelector('.row').appendChild(clearBtn);
        }

        // Initialize tooltips
        if (typeof $().tooltip === 'function') {
            $('[title]').tooltip();
        }

        // Date range validation
        const dateFrom = document.getElementById('date_from');
        const dateTo = document.getElementById('date_to');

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

<!--------------------------->
<!-- END MAIN AREA -->
<!--------------------------->

<?php require 'footer.php'; ?>