<?php
session_start();
require_once './config.php';

// Custom JSON error handler
set_exception_handler(function ($exception) {
    echo json_encode([
        "success" => false,
        "message" => $exception->getMessage()
    ]);
    exit();
});

header("Content-Type: application/json");

$action = $_GET['action'] ?? '';

if (!$action) {
    echo json_encode([
        "success" => false,
        "message" => "No action specified!"
    ]);
    exit();
}

////////////////////////////////////////////////////////////////////////////////
// 1. ADD NEW REVIEW (Always creates new, never updates)
////////////////////////////////////////////////////////////////////////////////

 if ($action === 'add-review') {
    // Required fields
    $required = ['product_id', 'user_id', 'ratings', 'review_text'];
    
    foreach ($required as $field) {
        if (empty($_POST[$field] ?? '')) {
            echo json_encode([
                "success" => false,
                "message" => "Missing required field: $field"
            ]);
            exit();
        }
    }

    $product_id = intval($_POST['product_id']);
    $user_id = intval($_POST['user_id']);
    $ratings = intval($_POST['ratings']);
    $review_text = trim($_POST['review_text']);

    if ($ratings < 1 || $ratings > 5) {
        echo json_encode([
            "success" => false,
            "message" => "Rating must be 1, 2, 3, 4, or 5"
        ]);
        exit();
    }

    // ALWAYS INSERT NEW REVIEW (never update existing)
    $stmt = $conn->prepare("INSERT INTO customer_reviews (product_id, user_id, review_text, ratings, created_at) VALUES (?,?,?,?,NOW())");
    $stmt->bind_param("iisi", $product_id, $user_id, $review_text, $ratings);
    
    if ($stmt->execute()) {
        $review_id = $stmt->insert_id;
        
        echo json_encode([
            "success" => true,
            "message" => "Review added successfully",
            "review_id" => $review_id,
            "data" => [
                "product_id" => $product_id,
                "user_id" => $user_id,
                "ratings" => $ratings,
                "review_text" => $review_text
            ]
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Database error: " . $stmt->error
        ]);
    }

    $stmt->close();
    exit();
}

////////////////////////////////////////////////////////////////////////////////
// 2. UPDATE EXISTING REVIEW (Separate action)
////////////////////////////////////////////////////////////////////////////////

 if ($action === 'update-review') {
    // Required fields
    $required = ['review_id', 'ratings', 'review_text'];
    
    foreach ($required as $field) {
        if (empty($_POST[$field] ?? '')) {
            echo json_encode([
                "success" => false,
                "message" => "Missing required field: $field"
            ]);
            exit();
        }
    }

    $review_id = intval($_POST['review_id']);
    $ratings = intval($_POST['ratings']);
    $review_text = trim($_POST['review_text']);
    $user_id = intval($_POST['user_id'] ?? 0); // Optional: verify ownership

    if ($ratings < 1 || $ratings > 5) {
        echo json_encode([
            "success" => false,
            "message" => "Rating must be 1, 2, 3, 4, or 5"
        ]);
        exit();
    }

    // Check if review exists and belongs to user (optional security)
    if ($user_id > 0) {
        $check = $conn->prepare("SELECT id FROM customer_reviews WHERE id=? AND user_id=?");
        $check->bind_param("ii", $review_id, $user_id);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();
        
        if (!$exists) {
            echo json_encode([
                "success" => false,
                "message" => "You can only update your own reviews"
            ]);
            exit();
        }
    }

    // Update the specific review
    $stmt = $conn->prepare("UPDATE customer_reviews SET review_text=?, ratings=?, created_at=NOW() WHERE id=?");
    $stmt->bind_param("sii", $review_text, $ratings, $review_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Review updated successfully",
            "review_id" => $review_id,
            "data" => [
                "review_id" => $review_id,
                "ratings" => $ratings,
                "review_text" => $review_text
            ]
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Database error: " . $stmt->error
        ]);
    }

    $stmt->close();
    exit();
}

////////////////////////////////////////////////////////////////////////////////
// 3. GET REVIEWS
////////////////////////////////////////////////////////////////////////////////
 
 if ($action === 'get-review') {
    $product_id = $_POST['product_id'] ?? $_GET['product_id'] ?? '';
    
    if (!$product_id) {
        echo json_encode([
            "success" => false,
            "message" => "Product ID missing"
        ]);
        exit();
    }
    
    $product_id = intval($product_id);
    $user_id = $_POST['user_id'] ?? $_GET['user_id'] ?? null;
    
    if ($user_id) {
        // Get specific user's reviews (they can have multiple)
        $sql = "SELECT cr.*, u.user_fName, u.user_lName 
                FROM customer_reviews cr
                LEFT JOIN user_info u ON cr.user_id = u.user_id
                WHERE cr.product_id = ? AND cr.user_id = ?
                ORDER BY cr.created_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $product_id, intval($user_id));
    } else {
        // Get ALL reviews for this product
        $sql = "SELECT cr.*, u.user_fName, u.user_lName 
                FROM customer_reviews cr
                LEFT JOIN user_info u ON cr.user_id = u.user_id
                WHERE cr.product_id = ?
                ORDER BY cr.created_at DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $reviews = [];
    while ($row = $result->fetch_assoc()) {
        $reviews[] = [
            "id" => $row['id'],
            "user_id" => $row['user_id'],
            "user_name" => !empty($row['user_fName']) ? $row['user_fName'] . ' ' . $row['user_lName'] : 'Anonymous User',
            "review_text" => $row['review_text'],
            "ratings" => $row['ratings'],
            "created_at" => date('M d, Y', strtotime($row['created_at']))
        ];
    }
    $stmt->close();

    $avg_sql = "SELECT 
                AVG(ratings) as avg_rating, 
                COUNT(*) as total_reviews
                FROM customer_reviews 
                WHERE product_id = ?";
    
    $avg_stmt = $conn->prepare($avg_sql);
    $avg_stmt->bind_param("i", $product_id);
    $avg_stmt->execute();
    $avg_data = $avg_stmt->get_result()->fetch_assoc();
    $avg_stmt->close();

    echo json_encode([
        "success" => true,
        "message" => "Reviews fetched successfully",
        "data" => [
            "product_id" => $product_id,
            "average_rating" => round($avg_data['avg_rating'] ?? 0, 1),
            "total_reviews" => intval($avg_data['total_reviews'] ?? 0),
            "reviews" => $reviews
        ]
    ]);
    exit();
}

////////////////////////////////////////////////////////////////////////////////
// 4. DELETE REVIEW
////////////////////////////////////////////////////////////////////////////////

 if ($action === 'delete-review') {
    $review_id = $_POST['review_id'] ?? $_GET['review_id'] ?? '';
    $user_id = $_POST['user_id'] ?? $_GET['user_id'] ?? ''; // For ownership verification
    
    if (!$review_id || !$user_id) {
        echo json_encode([
            "success" => false,
            "message" => "Review ID and User ID are required"
        ]);
        exit();
    }
    
    $review_id = intval($review_id);
    $user_id = intval($user_id);
    
    // Verify ownership
    $check = $conn->prepare("SELECT id FROM customer_reviews WHERE id=? AND user_id=?");
    $check->bind_param("ii", $review_id, $user_id);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;
    $check->close();
    
    if (!$exists) {
        echo json_encode([
            "success" => false,
            "message" => "You can only delete your own reviews"
        ]);
        exit();
    }
    
    $stmt = $conn->prepare("DELETE FROM customer_reviews WHERE id=?");
    $stmt->bind_param("i", $review_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Review deleted successfully"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Database error: " . $stmt->error
        ]);
    }
    
    $stmt->close();
    exit();
}

////////////////////////////////////////////////////////////////////////////////
// 5. COUNT REVIEWS
////////////////////////////////////////////////////////////////////////////////
 
 if ($action === 'count-review') {
    $product_id = $_POST['product_id'] ?? $_GET['product_id'] ?? '';
    
    if (!$product_id) {
        echo json_encode([
            "success" => false,
            "message" => "Product ID missing"
        ]);
        exit();
    }
    
    $product_id = intval($product_id);
    
    $stmt = $conn->prepare("SELECT COUNT(*) as total, AVG(ratings) as avg_rating FROM customer_reviews WHERE product_id=?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode([
        "success" => true,
        "message" => "Review count fetched",
        "product_id" => $product_id,
        "total_reviews" => intval($result['total'] ?? 0),
        "average_rating" => round($result['avg_rating'] ?? 0, 1)
    ]);
    exit();
}

////////////////////////////////////////////////////////////////////////////////
// INVALID ACTION
////////////////////////////////////////////////////////////////////////////////
echo json_encode([
    "success" => false,
    "message" => "Invalid action. Available: add-review, update-review, get-review, delete-review, count-review"
]);
exit();