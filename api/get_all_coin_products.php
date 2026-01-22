<?php
session_start();
require_once './config.php';

// Set a custom error handler to return JSON for errors
set_exception_handler(function ($exception) {
    $response = array(
        "success" => false,
        "message" => $exception->getMessage()
    );
    echo json_encode($response);
    exit();
});

// Set header to JSON
header('Content-Type: application/json');

// Receive the action type
$action = $_GET['action'] ?? '';

if ($action == '') {
    echo json_encode([
        "success" => false,
        "message" => "No action specified!"
    ]);
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
/////////////////////////// Handle the 'get_product_coins' action ////////////////////
//////////////////////////////////////////////////////////////////////////////////////
  
if ($action == 'get_product_coins') {
    $query = "SELECT 
        pc.id,
        pc.product_id,
        pc.receiveable_coins,
        p.product_slug
    FROM product_coins pc
    LEFT JOIN product_info p ON pc.product_id = p.product_id
    ORDER BY pc.id DESC";

    $result = $conn->query($query);

    if ($result) {
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'id' => $row['id'],
                'product_id' => $row['product_id'],
                'product_slug' => $row['product_slug'],
                'receiveable_coins' => $row['receiveable_coins']
            ];
        }

        $response = [
            "success" => true,
            "message" => "Product coins data fetched successfully.",
            "data" => $data,
            "total" => count($data)
        ];
    } else {
        $response = [
            "success" => false,
            "message" => "Failed to fetch product coins data: " . $conn->error
        ];
    }

    echo json_encode($response);
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
//////////////////////// Handle the 'get_product_coin_by_id' action //////////////////
//////////////////////////////////////////////////////////////////////////////////////
 
if ($action == 'get_product_coin_by_id') {
    $coin_id = intval($_GET['id'] ?? 0);
    if ($coin_id === 0) {
        echo json_encode([
            "success" => false,
            "message" => "Coin ID is required!"
        ]);
        exit();
    }

    $query = "SELECT 
        pc.id,
        pc.product_id,
        pc.receiveable_coins,
        p.product_slug
    FROM product_coins pc
    LEFT JOIN product_info p ON pc.product_id = p.product_id
    WHERE pc.id = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $coin_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $response = [
            "success" => true,
            "message" => "Product coin data fetched successfully.",
            "data" => [
                'id' => $row['id'],
                'product_id' => $row['product_id'],
                'product_slug' => $row['product_slug'],
                'receiveable_coins' => $row['receiveable_coins']
            ]
        ];
    } else {
        $response = [
            "success" => false,
            "message" => "Product coin not found!"
        ];
    }

    echo json_encode($response);
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
//////////////////// Handle the 'get_product_coin_by_product_id' action /////////////
//////////////////////////////////////////////////////////////////////////////////////
if ($action == 'get_product_coin_by_product_id') {
    $product_id = intval($_GET['product_id'] ?? 0);
    if ($product_id === 0) {
        echo json_encode([
            "success" => false,
            "message" => "Product ID is required!"
        ]);
        exit();
    }

    $query = "SELECT 
        pc.id,
        pc.product_id,
        pc.receiveable_coins,
        p.product_slug
    FROM product_coins pc
    LEFT JOIN product_info p ON pc.product_id = p.product_id
    WHERE pc.product_id = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $response = [
            "success" => true,
            "message" => "Product coin data fetched successfully.",
            "data" => [
                'id' => $row['id'],
                'product_id' => $row['product_id'],
                'product_slug' => $row['product_slug'],
                'receiveable_coins' => $row['receiveable_coins']
            ]
        ];
    } else {
        $response = [
            "success" => false,
            "message" => "No coin data found for this product!"
        ];
    }

    echo json_encode($response);
    exit();
}

// Handle invalid action
echo json_encode([
    "success" => false,
    "message" => "Invalid action specified!"
]);
exit();
?>
