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

<div class="content-wrapper">
    <div class="container-fluid mt-4">

        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card shadow">
                    <div class="card-header bg-info text-white">
                        <h4 class="mb-0"><i class="fas fa-eye"></i> Review Details</h4>
                    </div>
                    <div class="card-body">

                        <div class="mb-3">
                            <h5>Customer</h5>
                            <p><strong><?php echo htmlspecialchars($review['user_fName'] . ' ' . $review['user_lName']); ?></strong></p>
                            <p><?php echo htmlspecialchars($review['user_email']); ?></p>
                        </div>



                        <div class="mb-3">
                            <h5>Review Text</h5>
                            <p style="white-space:pre-line;"><?php echo htmlspecialchars($review['review_text']); ?></p>
                        </div>

                        <div class="mb-3">
                            <h5>Rating</h5>
                            <div class="d-flex align-items-center gap-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php if ($i <= $review['ratings']): ?>
                                        <i class="fas fa-star text-warning"></i>
                                    <?php else: ?>
                                        <i class="far fa-star text-muted"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <span class="badge badge-info"><?php echo $review['ratings']; ?>/5</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h5>Created At</h5>
                            <p>
                                <?php 
                                $created = new DateTime($review['created_at']); 
                                echo $created->format('M d, Y h:i A'); 
                                ?>
                            </p>
                        </div>

                        <?php if (!empty($review['updated_at'])): ?>
                            <div class="mb-3">
                                <h5>Last Updated</h5>
                                <p>
                                    <?php 
                                    $updated = new DateTime($review['updated_at']); 
                                    echo $updated->format('M d, Y h:i A'); 
                                    ?>
                                </p>
                            </div>
                        <?php endif; ?>

                        <a href="all-reviews.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to All Reviews</a>
                        <a href="edit-review.php?id=<?php echo $review['id']; ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit Review</a>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>
