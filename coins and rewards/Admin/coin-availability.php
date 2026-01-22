<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'User Coins Management';

// Handle form submissions BEFORE including header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Start session and include database connection for POST handling
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include('database/dbConnection.php');
    
    if ($_POST['action'] === 'add_coins') {
        $user_id = intval($_POST['user_id']);
        $available_coins = intval($_POST['available_coins']);
        
        // Check if coin balance already exists
        $check_query = "SELECT id FROM users_available_coin WHERE user_id = ?";
        $stmt = $conn->prepare($check_query);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['message'] = 'Coin balance already exists for this user';
            $_SESSION['message_type'] = 'error';
        } else {
            $insert_query = "INSERT INTO users_available_coin (user_id, available_coins) VALUES (?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param('ii', $user_id, $available_coins);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = 'Coin balance added successfully';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Failed to add coin balance';
                $_SESSION['message_type'] = 'error';
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    
    if ($_POST['action'] === 'update_coins') {
        $coin_id = intval($_POST['coin_id']);
        $available_coins = intval($_POST['available_coins']);
        
        $update_query = "UPDATE users_available_coin SET available_coins = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param('ii', $available_coins, $coin_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Coin balance updated successfully';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Failed to update coin balance';
            $_SESSION['message_type'] = 'error';
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    
    if ($_POST['action'] === 'delete_coins') {
        $coin_id = intval($_POST['coin_id']);
        
        $delete_query = "DELETE FROM users_available_coin WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param('i', $coin_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Coin balance deleted successfully';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Failed to delete coin balance';
            $_SESSION['message_type'] = 'error';
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Now include the header
require 'header.php';

// Fetch all users with their coin balance
$query = "SELECT 
    u.user_id,
    CONCAT(u.user_fName, ' ', u.user_lName) AS user_full_name,
    u.user_email,
    u.user_phone,
    uac.id AS coin_id,
    uac.available_coins,
    uac.created_at AS coin_created_at
FROM user_info u
LEFT JOIN users_available_coin uac 
    ON u.user_id = uac.user_id
ORDER BY u.user_id DESC";

$result = $conn->query($query);
$users = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
?>

<style>
    .coins-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #ffffff;
    }

    .coins-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .coins-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
    }

    .search-box {
        margin-bottom: 2rem;
        display: flex;
        gap: 1rem;
    }

    .search-input {
        flex: 1;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
    }

    .search-input:focus {
        outline: none;
        border-color: #000;
    }

    .table-container {
        background: #fff;
        border: 1px solid #e0e0e0;
        overflow-x: auto;
    }

    .coins-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .coins-table thead {
        background: #000;
        color: #fff;
    }

    .coins-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .coins-table tbody tr {
        border-bottom: 1px solid #e0e0e0;
    }

    .coins-table tbody tr:hover {
        background: #f8f8f8;
    }

    .coins-table tbody td {
        padding: 1rem 0.75rem;
        vertical-align: middle;
    }

    .user-info strong {
        display: block;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.25rem;
    }

    .user-info small {
        color: #666;
        font-size: 0.85rem;
        display: block;
    }

    .coin-badge {
        display: inline-block;
        padding: 0.5rem 1rem;
        background: #FFD700;
        color: #000;
        font-weight: 700;
        border-radius: 4px;
        font-size: 1rem;
    }

    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        border-radius: 4px;
        text-transform: uppercase;
    }

    .status-active {
        background: #E8F5E9;
        color: #388E3C;
    }

    .status-inactive {
        background: #FFEBEE;
        color: #D32F2F;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .btn-action {
        padding: 0.5rem 0.75rem;
        border: none;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }

    .btn-edit {
        background: #E3F2FD;
        color: #1976D2;
    }

    .btn-edit:hover {
        background: #BBDEFB;
    }

    .btn-delete {
        background: #FFEBEE;
        color: #D32F2F;
    }

    .btn-delete:hover {
        background: #FFCDD2;
    }

    .btn-assign {
        background: #FFD700;
        color: #000;
    }

    .btn-assign:hover {
        background: #FFC107;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }

    .modal-content {
        background-color: #fff;
        margin: 5% auto;
        padding: 0;
        border: 1px solid #888;
        width: 90%;
        max-width: 600px;
    }

    .modal-header {
        padding: 1.5rem;
        background: #000;
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h2 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
    }

    .close {
        color: #fff;
        font-size: 1.75rem;
        font-weight: bold;
        cursor: pointer;
        background: none;
        border: none;
    }

    .close:hover {
        opacity: 0.7;
    }

    .modal-body {
        padding: 2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #000;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
    }

    .form-control:focus {
        outline: none;
        border-color: #000;
    }

    .form-control:disabled {
        background: #f8f8f8;
        color: #666;
    }

    .modal-footer {
        padding: 1.5rem;
        background: #f8f8f8;
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
    }

    .btn-cancel {
        padding: 0.65rem 1.5rem;
        background: #fff;
        color: #000;
        border: 2px solid #000;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-cancel:hover {
        background: #000;
        color: #fff;
    }

    .btn-submit {
        padding: 0.65rem 1.5rem;
        background: #000;
        color: #fff;
        border: none;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-submit:hover {
        background: #333;
    }
</style>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-wallet"></i>
            </span> User Coins Management
        </h3>
    </div>

    <div class="coins-container">
        <div class="coins-header">
            <h1>User Coin Balance</h1>
        </div>

        <div class="search-box">
            <input type="text" id="searchInput" class="search-input" 
                   placeholder="Search by name, email, or phone...">
        </div>

        <div class="table-container">
            <table class="coins-table" id="usersTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Contact</th>
                        <th>Available Coins</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php foreach ($users as $index => $user): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="user-info">
                                        <strong><?php echo htmlspecialchars($user['user_full_name']); ?></strong>
                                        <small>ID: <?php echo $user['user_id']; ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <small><?php echo htmlspecialchars($user['user_email']); ?></small>
                                        <small><?php echo htmlspecialchars($user['user_phone']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['coin_id']): ?>
                                        <span class="coin-badge">
                                            <i class="mdi mdi-coin"></i> <?php echo number_format($user['available_coins']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #999;">Not Set</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($user['coin_id']): ?>
                                            <button class="btn-action btn-edit" 
                                                    onclick="openEditModal(<?php echo $user['coin_id']; ?>, '<?php echo htmlspecialchars($user['user_full_name']); ?>', <?php echo $user['available_coins']; ?>)">
                                                <i class="mdi mdi-pencil"></i> Edit
                                            </button>
                                            <button class="btn-action btn-delete" 
                                                    onclick="deleteCoins(<?php echo $user['coin_id']; ?>)">
                                                <i class="mdi mdi-delete"></i> Delete
                                            </button>
                                        <?php else: ?>
                                            <button class="btn-action btn-assign" 
                                                    onclick="openAddModal(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars($user['user_full_name']); ?>')">
                                                <i class="mdi mdi-plus"></i> Assign Coins
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 3rem; color: #999;">
                                <i class="mdi mdi-account-off" style="font-size: 2.5rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                                <p>No users found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Coins Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Assign Coin Balance</h2>
            <button class="close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="modal-body">
                <input type="hidden" id="add_user_id" name="user_id">
                <div class="form-group">
                    <label>User</label>
                    <input type="text" id="add_user_name" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label>Available Coins *</label>
                    <input type="number" name="available_coins" class="form-control" 
                           min="0" required placeholder="Enter coin amount">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-submit">Assign Coins</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Coins Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Coin Balance</h2>
            <button class="close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <div class="modal-body">
                <input type="hidden" id="edit_coin_id" name="coin_id">
                <div class="form-group">
                    <label>User</label>
                    <input type="text" id="edit_user_name" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label>Available Coins *</label>
                    <input type="number" id="edit_available_coins" name="available_coins" 
                           class="form-control" min="0" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-submit">Update Coins</button>
            </div>
        </form>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchValue = this.value.toLowerCase();
    const table = document.getElementById('usersTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let row of rows) {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchValue) ? '' : 'none';
    }
});

function openAddModal(userId, userName) {
    document.getElementById('add_user_id').value = userId;
    document.getElementById('add_user_name').value = userName;
    document.getElementById('addModal').style.display = 'block';
}

function openEditModal(coinId, userName, availableCoins) {
    document.getElementById('edit_coin_id').value = coinId;
    document.getElementById('edit_user_name').value = userName;
    document.getElementById('edit_available_coins').value = availableCoins;
    document.getElementById('editModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Show SweetAlert message on page load if session message exists
<?php if (isset($_SESSION['message'])): ?>
window.onload = function() {
    Swal.fire({
        icon: '<?php echo $_SESSION['message_type']; ?>',
        title: '<?php echo $_SESSION['message_type'] === 'success' ? 'Success' : 'Error'; ?>',
        text: '<?php echo $_SESSION['message']; ?>',
        confirmButtonText: 'OK'
    });
    
    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
};
<?php endif; ?>

// Handle Add Form
document.getElementById('addForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Create a form and submit it
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    form.style.display = 'none';
    
    const userIdInput = document.createElement('input');
    userIdInput.type = 'hidden';
    userIdInput.name = 'user_id';
    userIdInput.value = document.getElementById('add_user_id').value;
    
    const coinsInput = document.createElement('input');
    coinsInput.type = 'hidden';
    coinsInput.name = 'available_coins';
    coinsInput.value = this.querySelector('[name="available_coins"]').value;
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'add_coins';
    
    form.appendChild(userIdInput);
    form.appendChild(coinsInput);
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
});

// Handle Edit Form
document.getElementById('editForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // Create a form and submit it
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    form.style.display = 'none';
    
    const coinIdInput = document.createElement('input');
    coinIdInput.type = 'hidden';
    coinIdInput.name = 'coin_id';
    coinIdInput.value = document.getElementById('edit_coin_id').value;
    
    const coinsInput = document.createElement('input');
    coinsInput.type = 'hidden';
    coinsInput.name = 'available_coins';
    coinsInput.value = document.getElementById('edit_available_coins').value;
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'update_coins';
    
    form.appendChild(coinIdInput);
    form.appendChild(coinsInput);
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
});

// Handle Delete with SweetAlert confirmation
function deleteCoins(coinId) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This will delete the coin balance for this user!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            form.style.display = 'none';
            
            const coinIdInput = document.createElement('input');
            coinIdInput.type = 'hidden';
            coinIdInput.name = 'coin_id';
            coinIdInput.value = coinId;
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete_coins';
            
            form.appendChild(coinIdInput);
            form.appendChild(actionInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    });
}
</script>

<?php require 'footer.php'; ?>