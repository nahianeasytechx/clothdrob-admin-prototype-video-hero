<?php
$current_page = basename($_SERVER['PHP_SELF']); // Get the current page name
$page_title = 'Add Bank Information'; // Set the page title
?>
<?php require 'header.php'; ?>

<?php
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bank_name = $_POST['bank_name'];
    $branch_name = $_POST['branch_name'];
    $account_no = $_POST['account_no'];
    $acc_holder_name = $_POST['acc_holder_name'];
    $routing_no = $_POST['routing_no'];

    $sql = "INSERT INTO bank_information (bank_name, branch_name, account_no, acc_holder_name, routing_no) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssisi", $bank_name, $branch_name, $account_no, $acc_holder_name, $routing_no);

    if ($stmt->execute()) {
        $success_message = "Bank information added successfully!";
    } else {
        $error_message = "Error adding bank information: " . $stmt->error;
    }
    $stmt->close();
}
?>

<style>
    .bank-container {
        max-width: 100%;
        margin: 0 auto;
        padding: 2rem;
        background: #ffffff;
    }

    .bank-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .bank-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .form-section {
        background: #f8f8f8;
        padding: 2rem;
        border: 1px solid #e0e0e0;
        max-width: 800px;
        margin: 0 auto;
    }

    .form-section h2 {
        font-size: 1.25rem;
        font-weight: 600;
        color: #000;
        margin: 0 0 1.5rem 0;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: #000;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-input,
    .form-select,
    .form-textarea {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.95rem;
        background: #fff;
        transition: border-color 0.2s ease;
    }

    .form-input:focus,
    .form-select:focus,
    .form-textarea:focus {
        outline: none;
        border-color: #000;
    }

    .text-danger {
        color: #f44336;
    }

    .form-actions {
        display: flex;
        gap: 0.75rem;
        margin-top: 2rem;
    }

    .btn-submit,
    .btn-reset,
    .btn-back {
        padding: 0.75rem 1.5rem;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-submit {
        background: #000;
        color: #fff;
        flex: 1;
    }

    .btn-submit:hover {
        background: #333;
    }

    .btn-reset {
        background: #fff;
        color: #000;
        border: 2px solid #000;
    }

    .btn-reset:hover {
        background: #000;
        color: #fff;
    }

    .btn-back {
        background: #fff;
        color: #666;
        border: 2px solid #ccc;
    }

    .btn-back:hover {
        background: #f8f8f8;
        border-color: #000;
        color: #000;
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
        .bank-container {
            padding: 1rem;
        }

        .form-section {
            padding: 1.5rem;
        }

        .form-actions {
            flex-direction: column;
        }

        .btn-submit,
        .btn-reset,
        .btn-back {
            width: 100%;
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
            </span>Add Bank Information
        </h3>
    </div>

    <div class="">
        <div class="form-section">
            <h2>Add Bank Information</h2>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <span class="mdi mdi-check-circle"></span> <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <span class="mdi mdi-alert-circle"></span> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="bank_name">Bank Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-input" id="bank_name" name="bank_name" 
                           placeholder="Enter bank name" required>
                </div>

                <div class="form-group">
                    <label for="branch_name">Branch Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-input" id="branch_name" name="branch_name" 
                           placeholder="Enter branch name" required>
                </div>

                <div class="form-group">
                    <label for="account_no">Account Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-input" id="account_no" name="account_no" 
                           placeholder="Enter account number" required>
                </div>

                <div class="form-group">
                    <label for="acc_holder_name">Account Holder Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-input" id="acc_holder_name" name="acc_holder_name" 
                           placeholder="Enter account holder name" required>
                </div>

                <div class="form-group">
                    <label for="routing_no">Routing Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-input" id="routing_no" name="routing_no" 
                           placeholder="Enter routing number" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">
                        <span class="mdi mdi-check-circle"></span> Add Bank Information
                    </button>
                    <button type="reset" class="btn-reset">
                        <span class="mdi mdi-refresh"></span> Reset
                    </button>

                </div>
            </form>
        </div>
    </div>
</div>
<!--------------------------->
<!-- END MAIN AREA -->
<!--------------------------->

<?php require 'footer.php'; ?>