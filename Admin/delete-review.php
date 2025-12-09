<?php
require 'header.php';

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='all-reviews.php';</script>";
    exit();
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM customer_reviews WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['success_message'] = "Review deleted!";
} else {
    $_SESSION['error_message'] = "Delete failed!";
}

echo "<script>window.location.href='all-review.php';</script>";
exit();
