<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'View Bank Information';
?>
<?php require 'header.php'; ?>

<?php
// Handle AJAX delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    header('Content-Type: application/json');
    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM bank_information WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

// Handle AJAX update request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
    header('Content-Type: application/json');
    $update_id = intval($_POST['update_id']);
    $bank_name = $_POST['bank_name'] ?? '';
    $branch_name = $_POST['branch_name'] ?? '';
    $account_no = intval($_POST['account_no']);
    $acc_holder_name = $_POST['acc_holder_name'] ?? '';
    $routing_no = intval($_POST['routing_no']);
    
    $stmt = $conn->prepare("UPDATE bank_information SET bank_name = ?, branch_name = ?, account_no = ?, acc_holder_name = ?, routing_no = ? WHERE id = ?");
    $stmt->bind_param("ssisii", $bank_name, $branch_name, $account_no, $acc_holder_name, $routing_no, $update_id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

// Fetch all bank information
$result = $conn->query("SELECT * FROM bank_information ORDER BY id DESC");
?>

<style>
    .bank-list-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #ffffff;
    }

    .list-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .list-header h2 {
        font-size: 1.5rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .btn-add-new {
        padding: 0.3rem 1.5rem;
        background: #000;
        color: #fff;
        border: none;
        font-size: 0.9rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: background 0.2s ease;
        height: 50px;
    }

    .btn-add-new:hover {
        background: #333;
        color: #fff;
    }

    .table-section {
        background: #fff;
        border: 1px solid #e0e0e0;
    }

    .custom-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .custom-table thead {
        background: #000;
        color: #fff;
    }

    .custom-table thead th {
        padding: 1rem 0.75rem;
        text-align: left;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-size: 0.8rem;
        border-bottom: 2px solid #000;
    }

    .custom-table tbody td {
        padding: 1rem 0.75rem;
        border-bottom: 1px solid #e0e0e0;
        vertical-align: middle;
    }

    .custom-table tbody tr:hover {
        background: #f8f8f8;
    }

    .custom-table tbody tr:last-child td {
        border-bottom: none;
    }

    .view-mode {
        display: inline;
        color: #333;
    }

    .edit-mode {
        display: none;
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #ccc;
        font-size: 0.85rem;
    }

    .edit-mode:focus {
        outline: none;
        border-color: #000;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .btn-action {
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
        font-weight: 600;
        border: none;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-edit {
        background: #2196F3;
        color: #fff;
    }

    .btn-edit:hover {
        background: #1976D2;
    }

    .btn-save {
        background: #4CAF50;
        color: #fff;
        display: none;
    }

    .btn-save:hover {
        background: #388E3C;
    }

    .btn-cancel {
        background: #fff;
        color: #000;
        border: 2px solid #000;
        display: none;
    }

    .btn-cancel:hover {
        background: #000;
        color: #fff;
    }

    .btn-delete {
        background: #f44336;
        color: #fff;
    }

    .btn-delete:hover {
        background: #d32f2f;
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #666;
        font-size: 1rem;
    }

.empty-state i {
    margin-top: 16px;
    font-size: 2rem;
    margin-bottom: 1rem;
    display: block;
    color: #ccc;
}

    .alert {
        padding: 0.75rem 1rem;
        margin-bottom: 1.5rem;
        border: 2px solid;
        font-size: 0.9rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .alert-success {
        background: #fff;
        color: #000;
        border-color: #000;
    }

    .alert-danger {
        background: #fff;
        color: #f44336;
        border-color: #f44336;
    }

    @media (max-width: 768px) {
        .bank-list-container {
            padding: 1rem;
        }

        .list-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .btn-add-new {
            width: 100%;
            justify-content: center;
        }

        .custom-table {
            font-size: 0.8rem;
        }

        .custom-table thead th,
        .custom-table tbody td {
            padding: 0.75rem 0.5rem;
        }

        .action-buttons {
            flex-direction: column;
        }

        .btn-action {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 992px) {
        .table-section {
            overflow-x: auto;
        }

        .custom-table {
            min-width: 800px;
        }
    }
</style>

<!--------------------------->
<!-- START MAIN AREA -->
<!--------------------------->
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-bank"></i>
            </span> Bank Information 
        </h3>
    </div>
    
    <div class="bank-list-container">
        <div class="list-header">
            <h2>All Bank Accounts</h2>
            <a href="add-bank-info.php" class="btn-add-new">
                <i class="mdi mdi-plus-circle"></i> Add New Bank
            </a>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success">
                <i class="mdi mdi-check-circle"></i> <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="mdi mdi-alert-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="table-section">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Bank Name</th>
                        <th>Branch Name</th>
                        <th>Account Number</th>
                        <th>Account Holder</th>
                        <th>Routing Number</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
                            <tr id="row-<?php echo $row['id']; ?>">
                                <td><?php echo $i++; ?></td>
                                <td>
                                    <span class="view-mode" id="bank_name_view_<?php echo $row['id']; ?>">
                                        <?php echo htmlspecialchars($row['bank_name']); ?>
                                    </span>
                                    <input type="text" class="edit-mode" 
                                           id="bank_name_edit_<?php echo $row['id']; ?>" 
                                           value="<?php echo htmlspecialchars($row['bank_name']); ?>">
                                </td>
                                <td>
                                    <span class="view-mode" id="branch_name_view_<?php echo $row['id']; ?>">
                                        <?php echo htmlspecialchars($row['branch_name']); ?>
                                    </span>
                                    <input type="text" class="edit-mode" 
                                           id="branch_name_edit_<?php echo $row['id']; ?>" 
                                           value="<?php echo htmlspecialchars($row['branch_name']); ?>">
                                </td>
                                <td>
                                    <span class="view-mode" id="account_no_view_<?php echo $row['id']; ?>">
                                        <?php echo htmlspecialchars($row['account_no']); ?>
                                    </span>
                                    <input type="number" class="edit-mode" 
                                           id="account_no_edit_<?php echo $row['id']; ?>" 
                                           value="<?php echo htmlspecialchars($row['account_no']); ?>">
                                </td>
                                <td>
                                    <span class="view-mode" id="acc_holder_name_view_<?php echo $row['id']; ?>">
                                        <?php echo htmlspecialchars($row['acc_holder_name']); ?>
                                    </span>
                                    <input type="text" class="edit-mode" 
                                           id="acc_holder_name_edit_<?php echo $row['id']; ?>" 
                                           value="<?php echo htmlspecialchars($row['acc_holder_name']); ?>">
                                </td>
                                <td>
                                    <span class="view-mode" id="routing_no_view_<?php echo $row['id']; ?>">
                                        <?php echo htmlspecialchars($row['routing_no']); ?>
                                    </span>
                                    <input type="number" class="edit-mode" 
                                           id="routing_no_edit_<?php echo $row['id']; ?>" 
                                           value="<?php echo htmlspecialchars($row['routing_no']); ?>">
                                </td>
                                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit edit-btn" data-id="<?php echo $row['id']; ?>">
                                            <i class="mdi mdi-pencil"></i> Edit
                                        </button>
                                        <button class="btn-action btn-save save-btn" data-id="<?php echo $row['id']; ?>">
                                            <i class="mdi mdi-content-save"></i> Save
                                        </button>
                                        <button class="btn-action btn-cancel cancel-btn" data-id="<?php echo $row['id']; ?>">
                                            <i class="mdi mdi-close"></i> Cancel
                                        </button>
                                        <button class="btn-action btn-delete delete-btn" data-id="<?php echo $row['id']; ?>">
                                            <i class="mdi mdi-delete"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="mdi mdi-bank-off"></i>
                                    <p>No bank information found.</p>
                                    <a href="add-bank-info.php" class="btn-add-new" >
                                        <i class="mdi mdi-plus-circle"></i> Add Your First Bank
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!--------------------------->
<!-- END MAIN AREA -->
<!--------------------------->

<script>
// Edit button functionality
document.querySelectorAll('.edit-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var bankId = this.getAttribute('data-id');
        var row = document.getElementById('row-' + bankId);

        row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'none');
        row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'block');

        row.querySelector('.edit-btn').style.display = 'none';
        row.querySelector('.save-btn').style.display = 'inline-flex';
        row.querySelector('.cancel-btn').style.display = 'inline-flex';
        row.querySelector('.delete-btn').style.display = 'none';
    });
});

// Cancel button functionality
document.querySelectorAll('.cancel-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var bankId = this.getAttribute('data-id');
        var row = document.getElementById('row-' + bankId);

        row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'inline');
        row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'none');

        row.querySelector('.edit-btn').style.display = 'inline-flex';
        row.querySelector('.save-btn').style.display = 'none';
        row.querySelector('.cancel-btn').style.display = 'none';
        row.querySelector('.delete-btn').style.display = 'inline-flex';
    });
});

// Save button functionality
document.querySelectorAll('.save-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var bankId = this.getAttribute('data-id');
        var row = document.getElementById('row-' + bankId);

        var bankName = document.getElementById('bank_name_edit_' + bankId).value;
        var branchName = document.getElementById('branch_name_edit_' + bankId).value;
        var accountNo = document.getElementById('account_no_edit_' + bankId).value;
        var accHolderName = document.getElementById('acc_holder_name_edit_' + bankId).value;
        var routingNo = document.getElementById('routing_no_edit_' + bankId).value;

        // Send update request correctly
        fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `update_id=${bankId}&bank_name=${encodeURIComponent(bankName)}&branch_name=${encodeURIComponent(branchName)}&account_no=${encodeURIComponent(accountNo)}&acc_holder_name=${encodeURIComponent(accHolderName)}&routing_no=${encodeURIComponent(routingNo)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update visible text
                document.getElementById('bank_name_view_' + bankId).textContent = bankName;
                document.getElementById('branch_name_view_' + bankId).textContent = branchName;
                document.getElementById('account_no_view_' + bankId).textContent = accountNo;
                document.getElementById('acc_holder_name_view_' + bankId).textContent = accHolderName;
                document.getElementById('routing_no_view_' + bankId).textContent = routingNo;

                row.querySelectorAll('.view-mode').forEach(el => el.style.display = 'inline');
                row.querySelectorAll('.edit-mode').forEach(el => el.style.display = 'none');

                row.querySelector('.edit-btn').style.display = 'inline-flex';
                row.querySelector('.save-btn').style.display = 'none';
                row.querySelector('.cancel-btn').style.display = 'none';
                row.querySelector('.delete-btn').style.display = 'inline-flex';

                Swal.fire('Error!', 'An error occurred while updating.', 'error');
      
            } else {
                Swal.fire('Error!', 'Failed to update bank information.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
             Swal.fire('Updated!', 'Bank information has been updated.', 'success');
          
              setTimeout(() => {
        location.reload();
    }, 1300);
            });  
            
    });
    
});

// Delete button functionality
document.querySelectorAll('.delete-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var bankId = this.getAttribute('data-id');

        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'delete_id=' + bankId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('row-' + bankId).remove();
                        Swal.fire('Deleted!', 'Bank information has been deleted.', 'success');
                    }else {
                Swal.fire('Error!', 'Failed to update bank information.', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
             Swal.fire('Updated!', 'Bank information has been updated.', 'success');
          
              setTimeout(() => {
        location.reload();
    }, 1300);
            });  
            }
        });
    });
});
</script>

<?php require 'footer.php'; ?>