<?php
require 'header.php';

if (!isset($_GET['id'])) {
    // Redirect if no ID provided
    echo "<script>window.location.href='all-reviews.php';</script>";
    exit();
}

$review_id = intval($_GET['id']);
$success_message = '';
$error_message = '';

// Fetch the review from DB
$stmt = $conn->prepare("SELECT cr.*, u.user_fName, u.user_lName, p.product_title 
                        FROM customer_reviews cr
                        LEFT JOIN user_info u ON cr.user_id = u.user_id
                        LEFT JOIN product_info p ON cr.product_id = p.product_id
                        WHERE cr.id = ?");
$stmt->bind_param("i", $review_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Review not found
    echo "<script>window.location.href='all-reviews.php';</script>";
    exit();
}

$review = $result->fetch_assoc();
$stmt->close();

// Fetch products for dropdown
$products_result = $conn->query("SELECT product_id, product_title FROM product_info ORDER BY product_title ASC");
$products = [];
if ($products_result) {
    while ($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = intval($_POST['product_id']);
    $review_text = trim($_POST['review_text']);
    $rating = intval($_POST['rating']);

    // Validate inputs
    if ($product_id <= 0 || empty($review_text) || $rating < 1 || $rating > 5) {
        $error_message = "Please fill in all fields correctly.";
    } else {
        $update_stmt = $conn->prepare("UPDATE customer_reviews SET product_id = ?, review_text = ?, ratings = ?, updated_at = NOW() WHERE id = ?");
        $update_stmt->bind_param("isii", $product_id, $review_text, $rating, $review_id);

        if ($update_stmt->execute()) {
            $_SESSION['success_message'] = "Review updated successfully!";
            $update_stmt->close();
            echo "<script>window.location.href='all-reviews.php';</script>";
            exit();
        } else {
            $error_message = "Error updating review.";
        }

        $update_stmt->close();
    }
}
?>

<div class="content-wrapper">
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="all-reviews.php">All Reviews</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Edit Review</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-edit"></i> Edit Review</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                        <?php endif; ?>
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="product_id">Product</label>
                                <select name="product_id" id="product_id" class="form-control" required>
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['product_id']; ?>"
                                            <?php echo ($review['product_id'] == $product['product_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($product['product_title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="review_text">Review Text</label>
                                <textarea name="review_text" id="review_text" rows="5" class="form-control" required><?php echo htmlspecialchars($review['review_text']); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="rating">Rating</label>
                                <select name="rating" id="rating" class="form-control" required>
                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($review['ratings'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?> Star<?php echo ($i > 1) ? 's' : ''; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Update Review</button>
                            <a href="all-reviews.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Cancel</a>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>
