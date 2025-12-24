<?php
$current_page = basename($_SERVER['PHP_SELF']); // Get the current page name
$page_title = 'Pathao API'; // Set the page title
?>
<?php require 'header.php'; ?>

<?php

$msg = '';
$type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $conn->real_escape_string($_POST['client_id']);
    $client_secret = $conn->real_escape_string($_POST['client_secret']);
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);
    $grant_type = $conn->real_escape_string($_POST['grant_type']);
    $store_id = $conn->real_escape_string($_POST['store_id']);

    $check = $conn->query("SELECT id FROM pathao_acc_info LIMIT 1");
    if ($check->num_rows > 0) {
        $row = $check->fetch_assoc();
        $id = $row['id'];
        $conn->query("UPDATE pathao_acc_info SET client_id='$client_id', client_secret='$client_secret', username='$username', password='$password', grant_type='$grant_type', store_id='$store_id' WHERE id=$id");
        $msg = "Pathao API info updated successfully!";
        $type = "success";
    } else {
        $conn->query("INSERT INTO pathao_acc_info (client_id, client_secret, username, password, grant_type, store_id) VALUES ('$client_id', '$client_secret', '$username', '$password', '$grant_type', '$store_id') LIMIT 1");
        $msg = "Pathao API info inserted successfully!";
        $type = "success";
    }
}

$result = $conn->query("SELECT * FROM pathao_acc_info LIMIT 1");
$info = $result->fetch_assoc();
?>

<!--------------------------->
<!-- START MAIN AREA -->
<!--------------------------->
<div class="content-wrapper">
    <div class="row">
        <div class="card col-md-6 mx-auto p-4" style="border-radius: 0;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="text-center mb-0">Pathao API Info</h1>
                <a href="courier.php" class="btn btn-dark">
                    <span class="mdi mdi-arrow-left"></span> Back
                </a>
            </div>
            <div class="card-body">
                <form method="post" autocomplete="off">
                    <div class="form-group">
                        <label for="client_id">Client ID:</label>
                        <input class="form-control" id="client_id" type="text" name="client_id" value="<?php echo htmlspecialchars($info['client_id'] ?? ''); ?>" placeholder="Enter Client ID" required>
                    </div>
                    <div class="form-group">
                        <label for="client_secret">Client Secret:</label>
                        <input class="form-control" id="client_secret" type="text" name="client_secret" value="<?php echo htmlspecialchars($info['client_secret'] ?? ''); ?>" placeholder="Enter Client Secret" required>
                    </div>
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input class="form-control" id="username" type="text" name="username" value="<?php echo htmlspecialchars($info['username'] ?? ''); ?>" placeholder="Enter Username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <div class="input-group">
                            <input class="form-control" id="password" type="password" name="password" value="<?php echo htmlspecialchars($info['password'] ?? ''); ?>" placeholder="Enter Password" required>
                            <div class="input-group-append">
                                <button class="btn " type="button" id="togglePassword">
                                    <span class="mdi mdi-eye" id="eyeIcon"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="grant_type">Grant Type:</label>
                        <input class="form-control" id="grant_type" type="text" name="grant_type" value="<?php echo htmlspecialchars($info['grant_type'] ?? 'password'); ?>" placeholder="Enter Grant Type" required>
                    </div>
                    <div class="form-group">
                        <label for="store_id">Store ID:</label>
                        <input class="form-control" id="store_id" type="text" name="store_id" value="<?php echo htmlspecialchars($info['store_id'] ?? ''); ?>" placeholder="Enter Store ID" required>
                    </div>
                    <button type="submit" class="btn btn-gradient-primary mt-3">Save</button>
                </form>
            </div>
        </div>
    </div>
</div>
<!--------------------------->
<!-- END MAIN AREA -->
<!--------------------------->

<script>
// Password toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    
    if (togglePassword && passwordInput && eyeIcon) {
        togglePassword.addEventListener('click', function() {
            // Toggle the type attribute
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle the eye icon
            if (type === 'password') {
                eyeIcon.classList.remove('mdi-eye-off');
                eyeIcon.classList.add('mdi-eye');
            } else {
                eyeIcon.classList.remove('mdi-eye');
                eyeIcon.classList.add('mdi-eye-off');
            }
        });
    }
});
</script>

<?php if (!empty($msg)): ?>
<script>
    Swal.fire({
        icon: '<?php echo $type; ?>',
        title: '<?php echo $msg; ?>',
        showConfirmButton: false,
        timer: 2000
    });
</script>
<?php endif; ?>

<style>
/* Optional: Add some custom styling for the password toggle */
#togglePassword {
    border: 1px solid #ced4da;
    border-left: 0;
    background-color: #f8f9fa;
    transition: all 0.3s ease;
}



/* Ensure the eye icon is properly sized */
#eyeIcon {
    font-size: 18px;
    color: #6c757d;
}
</style>

<?php require 'footer.php'; ?>