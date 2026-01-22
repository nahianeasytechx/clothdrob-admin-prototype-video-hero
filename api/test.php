<?php
$page_title = 'API Test Dashboard';

// Function to make API calls
function callAPI($url, $method = 'GET', $data = null) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'response' => $response,
        'http_code' => $httpCode,
        'data' => json_decode($response, true)
    ];
}

// Base URL for APIs (adjust according to your setup)
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/';

// Handle test requests
$test_result = null;
$test_name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_action'])) {
    $action = $_POST['test_action'];
    
    switch($action) {
        case 'get_product_coins':
            $test_name = 'Get All Product Coins';
            $test_result = callAPI($base_url . 'product_coins_api.php?action=get_product_coins');
            break;
            
        case 'get_product_coin_by_id':
            $test_name = 'Get Product Coin by ID';
            $id = intval($_POST['pc_id']);
            $test_result = callAPI($base_url . "product_coins_api.php?action=get_product_coin_by_id&id={$id}");
            break;
            
        case 'get_user_coins':
            $test_name = 'Get All User Coins';
            $test_result = callAPI($base_url . 'user_coins_api.php?action=get_user_coins');
            break;
            
        case 'get_user_coin_by_user_id':
            $test_name = 'Get User Coin by User ID';
            $user_id = intval($_POST['uc_user_id']);
            $test_result = callAPI($base_url . "user_coins_api.php?action=get_user_coin_by_user_id&user_id={$user_id}");
            break;
            
        case 'process_order_coins':
            $test_name = 'Process Order Coins';
            $data = [
                'user_id' => intval($_POST['order_user_id']),
                'product_ids' => array_map('intval', explode(',', $_POST['order_products']))
            ];
            $test_result = callAPI($base_url . 'user_coins_api.php?action=process_order_coins', 'POST', $data);
            break;
            
        case 'get_reward_products':
            $test_name = 'Get All Reward Products';
            $test_result = callAPI($base_url . 'reward_products_api.php?action=get_reward_products');
            break;
            
        case 'get_reward_products_in_stock':
            $test_name = 'Get In-Stock Reward Products';
            $test_result = callAPI($base_url . 'reward_products_api.php?action=get_reward_products_in_stock');
            break;
            
        case 'get_reward_product_by_id':
            $test_name = 'Get Reward Product by ID';
            $id = intval($_POST['rp_id']);
            $test_result = callAPI($base_url . "reward_products_api.php?action=get_reward_product_by_id&id={$id}");
            break;
            
        case 'create_reward_order':
            $test_name = 'Create Reward Order';
            $data = [
                'user_id' => intval($_POST['ro_user_id']),
                'reward_product_id' => intval($_POST['ro_product_id']),
                'quantity' => intval($_POST['ro_quantity']),
                'shipping_address' => $_POST['ro_address'],
                'phone' => $_POST['ro_phone'],
                'notes' => $_POST['ro_notes']
            ];
            $test_result = callAPI($base_url . 'reward_orders_api.php?action=create_reward_order', 'POST', $data);
            break;
            
        case 'get_reward_orders':
            $test_name = 'Get All Reward Orders';
            $test_result = callAPI($base_url . 'reward_orders_api.php?action=get_reward_orders');
            break;
            
        case 'get_user_reward_orders':
            $test_name = 'Get User Reward Orders';
            $user_id = intval($_POST['ro_user_orders_id']);
            $test_result = callAPI($base_url . "reward_orders_api.php?action=get_user_reward_orders&user_id={$user_id}");
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 2rem;
            text-align: center;
        }

        .header h1 {
            color: #667eea;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .header p {
            color: #666;
            font-size: 1.1rem;
        }

        .api-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .api-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .api-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            font-size: 1.3rem;
            font-weight: bold;
        }

        .api-body {
            padding: 1.5rem;
        }

        .test-group {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
        }

        .test-group:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .test-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }

        .test-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .input-group {
            margin-bottom: 0.75rem;
        }

        .input-group label {
            display: block;
            font-size: 0.85rem;
            color: #555;
            margin-bottom: 0.25rem;
            font-weight: 500;
        }

        .input-group input,
        .input-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.9rem;
        }

        .input-group textarea {
            min-height: 60px;
            resize: vertical;
        }

        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: transform 0.2s;
            width: 100%;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        button:active {
            transform: translateY(0);
        }

        .response-box {
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #667eea;
            max-height: 400px;
            overflow-y: auto;
        }

        .response-box pre {
            margin: 0;
            font-size: 0.85rem;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        .success {
            border-left-color: #28a745;
        }

        .error {
            border-left-color: #dc3545;
        }

        .result-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .result-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .result-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #667eea;
        }

        .result-header h2 {
            color: #667eea;
            margin: 0;
        }

        .close-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .close-btn:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 API Test Dashboard</h1>
            <p>Test all APIs with dummy data (PHP Version)</p>
        </div>

        <div class="api-grid">
            <!-- Product Coins API -->
            <div class="api-section">
                <div class="api-header">💰 Product Coins API</div>
                <div class="api-body">
                    <div class="test-group">
                        <div class="test-title">Get All Product Coins</div>
                        <div class="test-description">Fetch all products with their coin values</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_product_coins">
                            <button type="submit">Test API</button>
                        </form>
                    </div>

                    <div class="test-group">
                        <div class="test-title">Get Product Coin by ID</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_product_coin_by_id">
                            <div class="input-group">
                                <label>Coin ID:</label>
                                <input type="number" name="pc_id" value="1" required>
                            </div>
                            <button type="submit">Test API</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- User Coins API -->
            <div class="api-section">
                <div class="api-header">👤 User Coins API</div>
                <div class="api-body">
                    <div class="test-group">
                        <div class="test-title">Get All User Coins</div>
                        <div class="test-description">Fetch all users with their coin balances</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_user_coins">
                            <button type="submit">Test API</button>
                        </form>
                    </div>

                    <div class="test-group">
                        <div class="test-title">Get User Coin by User ID</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_user_coin_by_user_id">
                            <div class="input-group">
                                <label>User ID:</label>
                                <input type="number" name="uc_user_id" value="1" required>
                            </div>
                            <button type="submit">Test API</button>
                        </form>
                    </div>

                    <div class="test-group">
                        <div class="test-title">Process Order Coins</div>
                        <div class="test-description">Add coins to user after order placement</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="process_order_coins">
                            <div class="input-group">
                                <label>User ID:</label>
                                <input type="number" name="order_user_id" value="1" required>
                            </div>
                            <div class="input-group">
                                <label>Product IDs (comma separated):</label>
                                <input type="text" name="order_products" value="1,2,3" required>
                            </div>
                            <button type="submit">Test API</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Reward Products API -->
            <div class="api-section">
                <div class="api-header">🎁 Reward Products API</div>
                <div class="api-body">
                    <div class="test-group">
                        <div class="test-title">Get All Reward Products</div>
                        <div class="test-description">Fetch all reward products catalog</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_reward_products">
                            <button type="submit">Test API</button>
                        </form>
                    </div>

                    <div class="test-group">
                        <div class="test-title">Get In-Stock Products</div>
                        <div class="test-description">Fetch only available reward products</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_reward_products_in_stock">
                            <button type="submit">Test API</button>
                        </form>
                    </div>

                    <div class="test-group">
                        <div class="test-title">Get Reward Product by ID</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_reward_product_by_id">
                            <div class="input-group">
                                <label>Product ID:</label>
                                <input type="number" name="rp_id" value="1" required>
                            </div>
                            <button type="submit">Test API</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Reward Orders API -->
            <div class="api-section">
                <div class="api-header">🛒 Reward Orders API</div>
                <div class="api-body">
                    <div class="test-group">
                        <div class="test-title">Create Reward Order</div>
                        <div class="test-description">Place a reward order (reduces stock & coins)</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="create_reward_order">
                            <div class="input-group">
                                <label>User ID:</label>
                                <input type="number" name="ro_user_id" value="1" required>
                            </div>
                            <div class="input-group">
                                <label>Reward Product ID:</label>
                                <input type="number" name="ro_product_id" value="1" required>
                            </div>
                            <div class="input-group">
                                <label>Quantity:</label>
                                <input type="number" name="ro_quantity" value="1" min="1" required>
                            </div>
                            <div class="input-group">
                                <label>Shipping Address:</label>
                                <input type="text" name="ro_address" value="123 Test Street, Test City" required>
                            </div>
                            <div class="input-group">
                                <label>Phone:</label>
                                <input type="text" name="ro_phone" value="1234567890" required>
                            </div>
                            <div class="input-group">
                                <label>Notes (optional):</label>
                                <textarea name="ro_notes">Please deliver between 9 AM - 5 PM</textarea>
                            </div>
                            <button type="submit">Place Order</button>
                        </form>
                    </div>

                    <div class="test-group">
                        <div class="test-title">Get All Reward Orders</div>
                        <div class="test-description">Fetch all reward orders</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_reward_orders">
                            <button type="submit">Test API</button>
                        </form>
                    </div>

                    <div class="test-group">
                        <div class="test-title">Get User Reward Orders</div>
                        <form method="POST">
                            <input type="hidden" name="test_action" value="get_user_reward_orders">
                            <div class="input-group">
                                <label>User ID:</label>
                                <input type="number" name="ro_user_orders_id" value="1" required>
                            </div>
                            <button type="submit">Test API</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($test_result): ?>
    <div class="result-modal" onclick="this.style.display='none'">
        <div class="result-content" onclick="event.stopPropagation()">
            <div class="result-header">
                <h2><?php echo htmlspecialchars($test_name); ?></h2>
                <button class="close-btn" onclick="document.querySelector('.result-modal').style.display='none'">Close</button>
            </div>
            <div class="response-box <?php echo $test_result['data']['success'] ? 'success' : 'error'; ?>">
                <pre><?php echo json_encode($test_result['data'], JSON_PRETTY_PRINT); ?></pre>
            </div>
        </div>
    </div>
    <?php endif; ?>
</body>
</html>