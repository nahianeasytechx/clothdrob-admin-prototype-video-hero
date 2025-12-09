<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Add Review - Admin';

require 'header.php';

$success_message = '';
$error_message = '';

// Check if admin is logged in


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
        // Get user details
        $stmt = $conn->prepare("SELECT user_fName, user_lName FROM user_info WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user_result = $stmt->get_result();
        
        if ($user_result->num_rows > 0) {
            $user = $user_result->fetch_assoc();
            $user_name = $user['user_fName'] . ' ' . $user['user_lName'];
            
            // Insert review into customer_reviews table
            $stmt = $conn->prepare("INSERT INTO customer_reviews (product_id, user_id, review_text, ratings, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("iisi", $product_id, $user_id, $review_text, $ratings);
            
            if ($stmt->execute()) {
                $success_message = "Review has been added successfully!";
                // Clear form data
                $product_id = 0;
                $user_id = 0;
                $review_text = '';
                $ratings = 0;
            } else {
                $error_message = "Error adding review. Please try again.";
            }
            $stmt->close();
        } else {
            $error_message = "User not found.";
        }
    }
}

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
?>

<!--------------------------->
<!-- START MAIN AREA -->
<!--------------------------->
<div class="content-wrapper">
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="reviews.php">Reviews</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Add Review</li>
                    </ol>
                </nav>
            </div>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-comment-medical"></i> Add Customer Review</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="product_id">Select Product <span class="text-danger">*</span></label>
                                <select class="form-control select2" id="product_id" name="product_id" required>
                                    <option value="">-- Select Product --</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['product_id']; ?>" 
                                            <?php echo (isset($_POST['product_id']) && $_POST['product_id'] == $product['product_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($product['product_title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="user_id">Select Customer <span class="text-danger">*</span></label>
                                <select class="form-control select2" id="user_id" name="user_id" required>
                                    <option value="">-- Select Customer --</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['user_id']; ?>" 
                                            <?php echo (isset($_POST['user_id']) && $_POST['user_id'] == $user['user_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['user_fName'] . ' ' . $user['user_lName'] . ' (' . $user['user_email'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
<div class="form-group">
    <label for="ratings">Rating <span class="text-danger">*</span></label>
    <select class="form-control rating-dropdown" id="ratings" name="ratings" required>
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
                <?php echo (isset($_POST['ratings']) && $_POST['ratings'] == $value) ? 'selected' : ''; ?>
                data-stars="<?php echo $value; ?>">
                <?php echo $label; ?>
            </option>
        <?php endforeach; ?>
    </select>
    <small class="form-text text-muted">Select rating from 1 (worst) to 5 (best) stars</small>
</div>
                            
                            <div class="form-group">
                                <label for="review_text">Review Text <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="review_text" name="review_text" rows="5" 
                                          required placeholder="Enter the customer's review text..." 
                                          style="resize: vertical;"><?php echo isset($_POST['review_text']) ? htmlspecialchars($_POST['review_text']) : ''; ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Submit Review
                                </button>
                                <button type="reset" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-redo"></i> Reset
                                </button>
                                <a href="customer-reviews.php" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-arrow-left"></i> Back to Reviews
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                

            </div>
        </div>
    </div>
</div>

<style>
.star-rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-start;
    font-size: 1.5rem;
    gap: 5px;
}

.star-rating input[type="radio"] {
    display: none;
}

.star-rating label {
    cursor: pointer;
    color: #ddd;
    transition: color 0.2s, transform 0.2s;
}

.star-rating label:hover {
    transform: scale(1.2);
}

.star-rating input[type="radio"]:checked ~ label,
.star-rating label:hover,
.star-rating label:hover ~ label {
    color: #ffc107;
}

.star-rating input[type="radio"]:checked + label {
    color: #ffc107;
}

.select2-container--default .select2-selection--single {
    height: calc(2.25rem + 2px) !important;
    border: 1px solid #ced4da !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: calc(2.25rem + 2px) !important;
}

.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: calc(2.25rem + 2px) !important;
}

.card {
    border-radius: 10px;
    border: none;
}

.card-header {
    border-radius: 10px 10px 0 0 !important;
}
</style>

<script>
$(document).ready(function() {
    // Initialize Select2
    if ($.fn.select2) {
        $('.select2').select2({
            theme: 'bootstrap4',
            placeholder: 'Select an option',
            allowClear: true
        });
    }
    
    // Star rating interaction
    $('.star-rating input').on('change', function() {
        var rating = $(this).val();
        console.log('Rating selected:', rating);
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        var product_id = $('#product_id').val();
        var user_id = $('#user_id').val();
        var ratings = $('input[name="ratings"]:checked').val();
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

<!--------------------------->
<!-- END MAIN AREA -->
<!--------------------------->

<?php require 'footer.php'; ?>