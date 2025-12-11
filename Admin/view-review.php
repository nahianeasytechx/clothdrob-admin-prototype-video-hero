<?php
require 'header.php';

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='all-reviews.php';</script>";
    exit();
}

$review_id = intval($_GET['id']);

// Fetch review details
$stmt = $conn->prepare("
    SELECT cr.*, 
           u.user_fName, u.user_lName, u.user_email, 
           p.product_title, p.product_img1 
    FROM customer_reviews cr
    LEFT JOIN user_info u ON cr.user_id = u.user_id
    LEFT JOIN product_info p ON cr.product_id = p.product_id
    WHERE cr.id = ?
");
$stmt->bind_param("i", $review_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>window.location.href='all-reviews.php';</script>";
    exit();
}

$review = $result->fetch_assoc();
$stmt->close();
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

    .customer-info-box {
        background: #fff;
        padding: 1rem;
        border: 1px solid #ccc;
        font-size: 0.95rem;
    }

    .customer-name {
        font-weight: 600;
        color: #000;
        margin-bottom: 0.5rem;
    }

    .customer-email {
        color: #666;
    }

    .review-text-box {
        background: #fff;
        padding: 1rem;
        border: 1px solid #ccc;
        font-size: 0.95rem;
        line-height: 1.8;
        white-space: pre-line;
        min-height: 120px;
    }

    .rating-display {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1.5rem;
        background: #fff;
        padding: 0.75rem;
        border: 1px solid #ccc;
    }

    .rating-display .star {
        color: #ffc107;
    }

    .rating-display .star-empty {
        color: #ddd;
    }

    .rating-badge {
        background: #000;
        color: #fff;
        padding: 0.35rem 0.75rem;
        font-size: 0.85rem;
        font-weight: 600;
        margin-left: 0.5rem;
    }

    .timestamp-value {
        font-family: monospace;
        color: #666;
        font-size: 0.95rem;
        background: #fff;
        padding: 0.75rem;
        border: 1px solid #ccc;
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

    .text-danger {
        color: #f44336;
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
            <h2>Review Details</h2>

            <div class="form-group">
                <label>Customer</label>
                <div class="customer-info-box">
                    <div class="customer-name"><?php echo htmlspecialchars($review['user_fName'] . ' ' . $review['user_lName']); ?></div>
                    <div class="customer-email"><?php echo htmlspecialchars($review['user_email']); ?></div>
                </div>
            </div>

            <div class="form-group">
                <label>Product</label>
                <div class="form-input" style="background: #f8f8f8; cursor: default;">
                    <?php echo htmlspecialchars($review['product_title']); ?>
                </div>
            </div>

            <div class="form-group">
                <label>Review Text</label>
                <div class="review-text-box">
                    <?php echo htmlspecialchars($review['review_text']); ?>
                </div>
            </div>

            <div class="form-group">
                <label>Rating</label>
                <div class="rating-display">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <?php if ($i <= $review['ratings']): ?>
                            <span class="mdi mdi-star star"></span>
                        <?php else: ?>
                            <span class="mdi mdi-star-outline star-empty"></span>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <span class="rating-badge"><?php echo $review['ratings']; ?>/5</span>
                </div>
            </div>

            <div class="form-group">
                <label>Created At</label>
                <div class="timestamp-value">
                    <?php 
                    $created = new DateTime($review['created_at']); 
                    echo $created->format('M d, Y h:i A'); 
                    ?>
                </div>
            </div>

            <?php if (!empty($review['updated_at'])): ?>
                <div class="form-group">
                    <label>Last Updated</label>
                    <div class="timestamp-value">
                        <?php 
                        $updated = new DateTime($review['updated_at']); 
                        echo $updated->format('M d, Y h:i A'); 
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <a href="edit-review.php?id=<?php echo $review['id']; ?>" class="btn-submit">
                    <span class="mdi mdi-pencil"></span> Edit Review
                </a>
                <a href="all-reviews.php" class="btn-reset">
                    <span class="mdi mdi-arrow-left"></span> Back
                </a>
            </div>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>