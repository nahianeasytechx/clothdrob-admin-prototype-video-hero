<?php
require 'database/dbConnection.php';

$product_id = intval($_GET['product_id']);
$size = isset($_GET['size']) ? $_GET['size'] : '';

$response = [
    'sizes' => [],
    'price' => 0,
    'stock' => 0,
    'size_data' => []
];

// Get all sizes with their stock and prices
$size_query = $conn->prepare("SELECT size, available_stock, selling_price FROM product_size_list WHERE product_id = ? ORDER BY size");
$size_query->bind_param("i", $product_id);
$size_query->execute();
$size_result = $size_query->get_result();

while ($row = $size_result->fetch_assoc()) {
    $response['sizes'][] = $row['size'];
    $response['size_data'][$row['size']] = [
        'stock' => intval($row['available_stock']),
        'price' => intval($row['selling_price'])
    ];
}
$size_query->close();

// If a specific size is requested, return its price and stock
if (!empty($size) && isset($response['size_data'][$size])) {
    $response['price'] = $response['size_data'][$size]['price'];
    $response['stock'] = $response['size_data'][$size]['stock'];
} else {
    // Return default product price if no size specified
    $price_query = $conn->prepare("SELECT product_price FROM product_info WHERE product_id = ?");
    $price_query->bind_param("i", $product_id);
    $price_query->execute();
    $price_result = $price_query->get_result();
    if ($price_row = $price_result->fetch_assoc()) {
        $response['price'] = intval($price_row['product_price']);
    }
    $price_query->close();
}

header('Content-Type: application/json');
echo json_encode($response);
?>