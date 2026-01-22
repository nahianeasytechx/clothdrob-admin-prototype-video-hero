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
    echo json_encode([
        "success" => false,
        "message" => "No action specified!"
    ]);
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
// Handle the 'get_user_coins' action
//////////////////////////////////////////////////////////////////////////////////////

if ($action == 'get_user_coins') {

    $query = "SELECT id, user_id, available_coins FROM users_available_coin ORDER BY id DESC";
    $result = $conn->query($query);

    if ($result) {
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'id' => $row['id'],
                'user_id' => $row['user_id'],
                'available_coins' => $row['available_coins']
            ];
        }

        echo json_encode([
            "success" => true,
            "message" => "User coins data fetched successfully.",
            "data" => $data,
            "total" => count($data)
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to fetch user coins data: " . $conn->error
        ]);
    }
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
// Handle the 'get_user_coin_by_id' action
//////////////////////////////////////////////////////////////////////////////////////
 
if ($action == 'get_user_coin_by_id') {

    $coin_id = intval($_GET['id'] ?? 0);
    if ($coin_id == 0) {
        echo json_encode(["success" => false, "message" => "Coin ID is required!"]);
        exit();
    }

    $query = "SELECT id, user_id, available_coins FROM users_available_coin WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $coin_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode([
            "success" => true,
            "message" => "User coin data fetched successfully.",
       
                'id' => $row['id'],
                'user_id' => $row['user_id'],
                'available_coins' => $row['available_coins']
            
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "User coin data not found!"
        ]);
    }
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
// Handle the 'get_user_coin_by_user_id' action
//////////////////////////////////////////////////////////////////////////////////////
if ($action == 'get_user_coin_by_user_id') {

    $user_id = intval($_GET['user_id'] ?? 0);
    if ($user_id == 0) {
        echo json_encode(["success" => false, "message" => "User ID is required!"]);
        exit();
    }

    $query = "SELECT id, user_id, available_coins FROM users_available_coin WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode([
            "success" => true,
            "message" => "User coin data fetched successfully.",
      
                'id' => $row['id'],
                'user_id' => $row['user_id'],
                'available_coins' => $row['available_coins']
            
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "No coin data found for this user!"
        ]);
    }
    exit();
}

//////////////////////////////////////////////////////////////////////////////////////
// Handle wrong/invalid action
//////////////////////////////////////////////////////////////////////////////////////
echo json_encode([
    "success" => false,
    "message" => "Invalid action specified!"
]);
exit();
?>
