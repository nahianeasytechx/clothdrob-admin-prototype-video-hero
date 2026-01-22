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

// Check if the 'action' parameter is set in the URL
if ($action == '') {
    $response = array(
        "success" => false,
        "message" => "No action specified!"
    );
    echo json_encode($response);
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
///////////////////// Handle the 'create_reward_order' action ///////////////////////
////////////////////////////////////////////////////////////////////////////////////
 
//////////////////////////////////////////////////////////////////////////////////////
///////////////////// Handle the 'create_reward_order' action ///////////////////////
////////////////////////////////////////////////////////////////////////////////////

if ($action == 'create_reward_order') {

    // Get POST data from JSON
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate required fields
    if (!isset($input['order_no'], $input['user_id'], $input['reward_product_id'], $input['quantity'])) {
        echo json_encode([
            "success" => false,
            "message" => "Order number, user ID, reward product ID, and quantity are required!"
        ]);
        exit();
    }

    $order_no = $input['order_no']; // Manual order number
    $user_id = intval($input['user_id']);
    $reward_product_id = intval($input['reward_product_id']);
    $quantity = intval($input['quantity']);
    $shipping_address = $input['shipping_address'] ?? '';
    $city = $input['city'];
    $order_note = $input['order_note'];

    if (empty($order_no)) {
        echo json_encode([
            "success" => false,
            "message" => "Order number cannot be empty!"
        ]);
        exit();
    }

    if ($quantity <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Quantity must be greater than 0!"
        ]);
        exit();
    }

    $conn->begin_transaction();

    try {
        // 1. Get reward product details
        $product_query = "SELECT title, price_in_coins, available_stock FROM reward_products WHERE id = ?";
        $stmt = $conn->prepare($product_query);
        $stmt->bind_param('i', $reward_product_id);
        $stmt->execute();
        $product_result = $stmt->get_result();

        if ($product_result->num_rows == 0) {
            throw new Exception("Reward product not found!");
        }

        $product = $product_result->fetch_assoc();
        $price_in_coins = $product['price_in_coins'];
        $available_stock = $product['available_stock'];

        if ($available_stock < $quantity) {
            throw new Exception("Insufficient stock! Only $available_stock items available.");
        }

        $total_coins_needed = $price_in_coins * $quantity;

        // 2. Get user's available coins
        $user_coins_query = "SELECT id, available_coins FROM users_available_coin WHERE user_id = ?";
        $stmt = $conn->prepare($user_coins_query);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $user_coins_result = $stmt->get_result();

        if ($user_coins_result->num_rows == 0) {
            throw new Exception("User has no coin balance!");
        }

        $user_coins = $user_coins_result->fetch_assoc();
        $available_coins = $user_coins['available_coins'];
        $user_coin_id = $user_coins['id'];

        if ($available_coins < $total_coins_needed) {
            throw new Exception("Insufficient coins! You need $total_coins_needed but only have $available_coins.");
        }

        // 3. Insert order into reward_orders table
        $insert_order = "INSERT INTO reward_orders 
            (order_no, user_id, reward_product_id, city, shipping_address, quantity, total_price_in_coins, order_status, order_note) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', ?)";
        $stmt = $conn->prepare($insert_order);
        $stmt->bind_param('siissiis',
            $order_no,
            $user_id,
            $reward_product_id,
            $city,
            $shipping_address,
            $quantity,
            $total_coins_needed,
            $order_note
        );

        if (!$stmt->execute()) {
            throw new Exception("Failed to create order!");
        }

        // 4. Reduce product stock
        $new_stock = $available_stock - $quantity;
        $update_stock = "UPDATE reward_products SET available_stock = ? WHERE id = ?";
        $stmt = $conn->prepare($update_stock);
        $stmt->bind_param('ii', $new_stock, $reward_product_id);
        $stmt->execute();

        // 5. Reduce user's coin balance
        $new_coin_balance = $available_coins - $total_coins_needed;
        $update_coins = "UPDATE users_available_coin SET available_coins = ? WHERE id = ?";
        $stmt = $conn->prepare($update_coins);
        $stmt->bind_param('ii', $new_coin_balance, $user_coin_id);
        $stmt->execute();

        $conn->commit();

        echo json_encode([
            "success" => true,
            "message" => "Order placed successfully!"
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode([
            "success" => false,
            "message" => $e->getMessage()
        ]);
    }

    exit();
}




////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////// END ///////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////

//////////////////////////////////////////////////////////////////////////////////////
////////////////////// Handle the 'get_reward_orders' action ////////////////////////
////////////////////////////////////////////////////////////////////////////////////
 
if ($action == 'get_reward_orders') {

    // Query to fetch all reward orders with user information and product title
    $query = "SELECT 
        ro.id,
        ro.order_no,
        ro.user_id,
        ro.reward_product_id,
        rp.title AS product_title,
        ro.quantity,
        ro.total_price_in_coins,
        ro.shipping_address,
        ro.city,
        ro.order_note,
        ro.order_status,
        ro.order_date AS created_at,
        CONCAT(u.user_fName, ' ', u.user_lName) AS user_full_name,
        u.user_email,
        u.user_phone AS user_phone_default
    FROM reward_orders ro
    LEFT JOIN user_info u ON ro.user_id = u.user_id
    LEFT JOIN reward_products rp ON ro.reward_product_id = rp.id
    ORDER BY ro.order_date DESC";

    $result = $conn->query($query);

    if ($result) {
        $data = array();

        while ($row = $result->fetch_assoc()) {
            $data[] = array(
                'id' => $row['id'],
                'order_no' => $row['order_no'],
                'user_id' => $row['user_id'],
                'user_full_name' => $row['user_full_name'],
                'user_email' => $row['user_email'],
                'user_phone' => $row['user_phone_default'],
                'reward_product_id' => $row['reward_product_id'],
                'product_title' => $row['product_title'],
                'quantity' => $row['quantity'],
                'total_price_in_coins' => $row['total_price_in_coins'],
                'shipping_address' => $row['shipping_address'],
                'city' => $row['city'],
                'order_note' => $row['order_note'],
                'order_status' => $row['order_status'],
                'created_at' => $row['created_at']
            );
        }

        $response = array(
            "success" => true,
            "message" => "Reward orders fetched successfully.",
            "data" => $data,
            "total" => count($data)
        );
    } else {
        $response = array(
            "success" => false,
            "message" => "Failed to fetch reward orders: " . $conn->error
        );
    }

    echo json_encode($response);
    exit();
}

////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////// END ///////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////

//////////////////////////////////////////////////////////////////////////////////////
/////////////////// Handle the 'get_user_reward_orders' action //////////////////////
////////////////////////////////////////////////////////////////////////////////////
  
if ($action == 'get_user_reward_orders') {
    
    // Get the user ID from the request
    $user_id = $_GET['user_id'] ?? 0;
    
    if ($user_id == 0) {
        $response = array(
            "success" => false,
            "message" => "User ID is required!"
        );
        echo json_encode($response);
        exit();
    }
    
    $user_id = intval($user_id);
    
    // Query to fetch reward orders for a specific user
    $query = "SELECT 
        ro.id,
        ro.user_id,
        ro.reward_product_id,
        ro.product_title,
        ro.quantity,
        ro.price_per_item,
        ro.total_coins,
        ro.shipping_address,
        ro.phone,
        ro.notes,
        ro.order_status,
        ro.created_at,
        rp.img AS product_image
    FROM reward_orders ro
    LEFT JOIN reward_products rp ON ro.reward_product_id = rp.id
    WHERE ro.user_id = ?
    ORDER BY ro.created_at DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        $data = array();
        
        while ($row = $result->fetch_assoc()) {
            $data[] = array(
                'id' => $row['id'],
                'user_id' => $row['user_id'],
                'reward_product_id' => $row['reward_product_id'],
                'product_title' => $row['product_title'],
                'product_image' => $row['product_image'],
                'quantity' => $row['quantity'],
                'price_per_item' => $row['price_per_item'],
                'total_coins' => $row['total_coins'],
                'shipping_address' => $row['shipping_address'],
                'phone' => $row['phone'],
                'notes' => $row['notes'],
                'order_status' => $row['order_status'],
                'created_at' => $row['created_at']
            );
        }
        
        $response = array(
            "success" => true,
            "message" => "User reward orders fetched successfully.",
            "data" => $data,
            "total" => count($data)
        );
    } else {
        $response = array(
            "success" => false,
            "message" => "Failed to fetch user reward orders: " . $conn->error
        );
    }

    echo json_encode($response);
    exit();
}
////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////// END ///////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////

// Handle wrong/invalid action
else {
    $response = array(
        "success" => false,
        "message" => "Invalid action specified!"
    );
    echo json_encode($response);
    exit();
}

?>