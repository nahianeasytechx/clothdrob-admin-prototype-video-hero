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
/////////////////////// Handle the 'get_reward_products' action /////////////////////
////////////////////////////////////////////////////////////////////////////////////

if ($action == 'get_reward_products') {

    // Query to fetch all reward products
    $query = "SELECT 
        id,
        title,
        description,
        img,
        img2,
        img3,
        img4,
        price_in_coins,
        available_stock,
        slug,
        created_at
    FROM reward_products
    ORDER BY created_at DESC";

    $result = $conn->query($query);

    if ($result) {
        $data = array();
        while ($row = $result->fetch_assoc()) {
            $data[] = array(
                'id' => $row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'img'  => !empty($row['img'])  ? $site_link . 'Admin/' . $row['img']  : null,
                'img2' => !empty($row['img2']) ? $site_link . 'Admin/' . $row['img2'] : null,
                'img3' => !empty($row['img3']) ? $site_link . 'Admin/' . $row['img3'] : null,
                'img4' => !empty($row['img4']) ? $site_link . 'Admin/' . $row['img4'] : null,
                'price_in_coins' => $row['price_in_coins'],
                'available_stock' => $row['available_stock'],
                'in_stock' => $row['available_stock'] > 0,
                'slug' => $row['slug'],
                'created_at' => $row['created_at']
            );
        }


        $response = array(
            "success" => true,
            "message" => "Reward products fetched successfully.",
            "data" => $data,
            "total" => count($data)
        );
    } else {
        $response = array(
            "success" => false,
            "message" => "Failed to fetch reward products: " . $conn->error
        );
    }

    echo json_encode($response);
    exit();
}
////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////// END ///////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////

//////////////////////////////////////////////////////////////////////////////////////
//////////////////// Handle the 'get_reward_product_by_id' action ///////////////////
////////////////////////////////////////////////////////////////////////////////////

if ($action == 'get_reward_product_by_id') {

    // Get the product ID from the request
    $product_id = $_GET['id'] ?? 0;

    if ($product_id == 0) {
        $response = array(
            "success" => false,
            "message" => "Product ID is required!"
        );
        echo json_encode($response);
        exit();
    }

    $product_id = intval($product_id);

    // Query to fetch specific reward product
    $query = "SELECT 
        id,
        title,
        description,
        img,
        img2,
        img3,
        img4,
        price_in_coins,
        available_stock,
        slug,
        created_at
    FROM reward_products
    WHERE id = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        $response = array(
            "success" => true,
            "message" => "Reward product fetched successfully.",
            "data" => array(
                'id' => $row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'img' => $row['img'],
                'img2' => $row['img2'],
                'img3' => $row['img3'],
                'img4' => $row['img4'],
                'price_in_coins' => $row['price_in_coins'],
                'available_stock' => $row['available_stock'],
                'in_stock' => $row['available_stock'] > 0,
                'slug' => $row['slug'],
                'created_at' => $row['created_at']
            )
        );
    } else {
        $response = array(
            "success" => false,
            "message" => "Reward product not found!"
        );
    }

    echo json_encode($response);
    exit();
}
////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////// END ///////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////

//////////////////////////////////////////////////////////////////////////////////////
///////////////// Handle the 'get_reward_products_in_stock' action //////////////////
////////////////////////////////////////////////////////////////////////////////////

if ($action == 'get_reward_products_in_stock') {

    // Query to fetch only products that are in stock
    $query = "SELECT 
        id,
        title,
        description,
        img,
        img2,
        img3,
        img4,
        price_in_coins,
        available_stock,
        slug,
        created_at
    FROM reward_products
    WHERE available_stock > 0
    ORDER BY created_at DESC";

    $result = $conn->query($query);

    if ($result) {
        $data = array();

        while ($row = $result->fetch_assoc()) {
            $data[] = array(
                'id' => $row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'img' => $row['img'],
                'img2' => $row['img2'],
                'img3' => $row['img3'],
                'img4' => $row['img4'],
                'price_in_coins' => $row['price_in_coins'],
                'available_stock' => $row['available_stock'],
                'slug' => $row['slug'],
                'created_at' => $row['created_at']
            );
        }

        $response = array(
            "success" => true,
            "message" => "In-stock reward products fetched successfully.",
            "data" => $data,
            "total" => count($data)
        );
    } else {
        $response = array(
            "success" => false,
            "message" => "Failed to fetch reward products: " . $conn->error
        );
    }

    echo json_encode($response);
    exit();
}
////////////////////////////////////////////////////////////////////////////////////
/////////////////////////////////////// END ///////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////

//////////////////////////////////////////////////////////////////////////////////////
/////////////////// Handle the 'get_reward_product_by_slug' action //////////////////
////////////////////////////////////////////////////////////////////////////////////

if ($action == 'get_reward_product_by_slug') {

    // Get the product slug from the request
    $slug = $_GET['slug'] ?? '';

    if ($slug == '') {
        $response = array(
            "success" => false,
            "message" => "Product slug is required!"
        );
        echo json_encode($response);
        exit();
    }

    // Query to fetch reward product by slug
    $query = "SELECT 
        id,
        title,
        description,
        img,
        img2,
        img3,
        img4,
        price_in_coins,
        available_stock,
        slug,
        created_at
    FROM reward_products
    WHERE slug = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        $response = array(
            "success" => true,
            "message" => "Reward product fetched successfully.",
            "data" => array(
                'id' => $row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'img' => $row['img'],
                'img2' => $row['img2'],
                'img3' => $row['img3'],
                'img4' => $row['img4'],
                'price_in_coins' => $row['price_in_coins'],
                'available_stock' => $row['available_stock'],
                'in_stock' => $row['available_stock'] > 0,
                'slug' => $row['slug'],
                'created_at' => $row['created_at']
            )
        );
    } else {
        $response = array(
            "success" => false,
            "message" => "Reward product not found!"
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
