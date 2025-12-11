<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Edit Review - Admin';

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
    echo "<script>alert('Review not found!'); window.location.href='all-reviews.php';</script>";
    exit();
}

$review = $result->fetch_assoc();
$stmt->close();

// Fetch products for dropdown
$products = [];
$product_query = "SELECT product_id, product_title FROM product_info ORDER BY product_title ASC";
$product_result = $conn->query($product_query);
if ($product_result) {
    while ($row = $product_result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Fetch users for dropdown
$users = [];
$user_query = "SELECT user_id, user_fName, user_lName, user_email FROM user_info ORDER BY user_fName ASC";
$user_result = $conn->query($user_query);
if ($user_result) {
    while ($row = $user_result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = intval($_POST['product_id']);
    $user_id = intval($_POST['user_id']);
    $review_text = trim($_POST['review_text']);
    $ratings = intval($_POST['ratings']);
    
    // Validation
    if ($product_id <= 0) {
        $error_message = "Please select a valid product.";
    } elseif ($user_id <= 0) {
        $error_message = "Please select a valid user.";
    } elseif (empty($review_text)) {
        $error_message = "Please enter review text.";
    } elseif ($ratings < 1 || $ratings > 5) {
        $error_message = "Please select a rating between 1 and 5.";
    } else {
        // Update review WITHOUT updated_at column
        $stmt = $conn->prepare("UPDATE customer_reviews SET product_id = ?, user_id = ?, review_text = ?, ratings = ? WHERE id = ?");
        $stmt->bind_param("iisii", $product_id, $user_id, $review_text, $ratings, $review_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Review updated successfully!";
            $stmt->close();
            echo "<script>window.location.href='all-reviews.php';</script>";
            exit();
        } else {
            $error_message = "Error updating review: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<style>
    .review-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #ffffff;
    }

    .review-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .review-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .form-section {
        background: #f8f8f8;
        padding: 2rem;
        border: 1px solid #e0e0e0;
        max-width: 800px;
        margin: 0 auto;
    }

    .form-section h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: #000;
        margin: 0 0 1.5rem 0;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-input,
    .form-select,
    .form-textarea {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.95rem;
        background: #fff;
        transition: border-color 0.2s ease;
    }

    .form-input:focus,
    .form-select:focus,
    .form-textarea:focus {
        outline: none;
        border-color: #000;
    }

    .form-textarea {
        resize: vertical;
        min-height: 120px;
        font-family: inherit;
    }

    .form-hint {
        font-size: 0.8rem;
        color: #666;
        margin-top: 0.5rem;
    }

    .text-danger {
        color: #f44336;
    }

    .form-actions {
        display: flex;
        gap: 0.75rem;
        margin-top: 2rem;
    }

    .btn-submit,
    .btn-reset,
    .btn-back {
        padding: 0.75rem 1.5rem;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-submit {
        background: #000;
        color: #fff;
        flex: 1;
    }

    .btn-submit:hover {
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

    .btn-back {
        background: #fff;
        color: #666;
        border: 2px solid #ccc;
    }

    .btn-back:hover {
        background: #f8f8f8;
        border-color: #000;
        color: #000;
    }

    .alert {
        padding: 0.75rem 1rem;
        margin-bottom: 1.5rem;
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

    .rating-dropdown {
        font-size: 0.95rem;
    }

    .rating-dropdown option {
        padding: 0.5rem;
    }

    /* Select2 Override to match style */
    .select2-container--default .select2-selection--single {
        height: calc(2.5rem + 2px) !important;
        border: 1px solid #ccc !important;
        background: #fff !important;
    }

    .select2-container--default .select2-selection--single:focus {
        border-color: #000 !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: calc(2.5rem + 2px) !important;
        padding-left: 0.75rem !important;
        font-size: 0.95rem !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: calc(2.5rem + 2px) !important;
    }

    @media (max-width: 768px) {
        .review-container {
            padding: 1rem;
        }

        .form-section {
            padding: 1.5rem;
        }

        .form-actions {
            flex-direction: column;
        }

        .btn-submit,
        .btn-reset,
        .btn-back {
            width: 100%;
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

    <div class="">
        <div class="form-section">
            <h2>Edit Review</h2>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <span class="mdi mdi-check-circle"></span> <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <span class="mdi mdi-alert-circle"></span> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="product_id">Select Product <span class="text-danger">*</span></label>
                    <select class="form-select select2" id="product_id" name="product_id" required>
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['product_id']; ?>" 
                                <?php echo (isset($_POST['product_id']) ? ($_POST['product_id'] == $product['product_id']) : ($review['product_id'] == $product['product_id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($product['product_title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="user_id">Select Customer <span class="text-danger">*</span></label>
                    <select class="form-select select2" id="user_id" name="user_id" required>
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['user_id']; ?>" 
                                <?php echo (isset($_POST['user_id']) ? ($_POST['user_id'] == $user['user_id']) : ($review['user_id'] == $user['user_id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['user_fName'] . ' ' . $user['user_lName'] . ' (' . $user['user_email'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="ratings">Rating <span class="text-danger">*</span></label>
                    <select class="form-select rating-dropdown" id="ratings" name="ratings" required>
                        <option value="">-- Select Rating --</option>
                        <?php 
                        $rating_options = [
                            1 => '★☆☆☆☆ - Poor (1 Star)',
                            2 => '★★☆☆☆ - Fair (2 Stars)',
                            3 => '★★★☆☆ - Good (3 Stars)',
                            4 => '★★★★☆ - Very Good (4 Stars)',
                            5 => '★★★★★ - Excellent (5 Stars)'
                        ];
                        foreach ($rating_options as $value => $label): ?>
                            <option value="<?php echo $value; ?>" 
                                <?php echo (isset($_POST['ratings']) ? ($_POST['ratings'] == $value) : ($review['ratings'] == $value)) ? 'selected' : ''; ?>
                                data-stars="<?php echo $value; ?>">
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-hint">Select rating from 1 (worst) to 5 (best) stars</small>
                </div>
                
                <div class="form-group">
                    <label for="review_text">Review Text <span class="text-danger">*</span></label>
                    <textarea class="form-textarea" id="review_text" name="review_text" rows="5" 
                              required placeholder="Enter the customer's review text..."><?php echo isset($_POST['review_text']) ? htmlspecialchars($_POST['review_text']) : htmlspecialchars($review['review_text']); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <span class="mdi mdi-check-circle"></span> Update Review
                    </button>
                    <a href="all-reviews.php" class="btn-back">
                        <span class="mdi mdi-arrow-left"></span> Back to Reviews
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Select2 if available
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: 'Select an option',
            allowClear: true
        });
    }
    
    // Form validation
    $('form').on('submit', function(e) {
        var product_id = $('#product_id').val();
        var user_id = $('#user_id').val();
        var ratings = $('#ratings').val();
        var review_text = $('#review_text').val().trim();
        
        if (!product_id) {
            e.preventDefault();
            alert('Please select a product.');
            $('#product_id').focus();
            return false;
        }
        
        if (!user_id) {
            e.preventDefault();
            alert('Please select a customer.');
            $('#user_id').focus();
            return false;
        }
        
        if (!ratings) {
            e.preventDefault();
            alert('Please select a rating.');
            $('#ratings').focus();
            return false;
        }
        
        if (!review_text) {
            e.preventDefault();
            alert('Please enter review text.');
            $('#review_text').focus();
            return false;
        }
        
        return true;
    });
});
</script>

<?php require 'footer.php'; ?>