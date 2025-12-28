<?php
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Add Reward Product';

// Handle form submission BEFORE including header.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reward_product'])) {
    // Start session and connect to database for POST handling
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    include('database/dbConnection.php');
    
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price_in_coins = intval($_POST['price_in_coins']);
    $available_stock = intval($_POST['available_stock']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    
    // Handle image uploads
    $upload_dir = 'uploads/reward_products/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $images = ['img', 'img2', 'img3', 'img4'];
    $uploaded_images = [];
    
    foreach ($images as $img_field) {
        if (isset($_FILES[$img_field]) && $_FILES[$img_field]['error'] === 0) {
            $file_ext = pathinfo($_FILES[$img_field]['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES[$img_field]['tmp_name'], $file_path)) {
                $uploaded_images[$img_field] = $file_path;
            }
        } else {
            $uploaded_images[$img_field] = null;
        }
    }
    
    // Insert into database
    $insert_query = "INSERT INTO reward_products (title, description, img, img2, img3, img4, price_in_coins, available_stock, slug) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param('ssssssiis', 
        $title, 
        $description, 
        $uploaded_images['img'],
        $uploaded_images['img2'],
        $uploaded_images['img3'],
        $uploaded_images['img4'],
        $price_in_coins,
        $available_stock,
        $slug
    );
    
    if ($stmt->execute()) {
        $_SESSION['message'] = 'Reward product added successfully!';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Failed to add reward product';
        $_SESSION['message_type'] = 'error';
    }
    
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Include header for display (GET requests)
require 'header.php';
?>

<style>
    .reward-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 2rem;
        background: #fff;
    }

    .reward-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #000;
    }

    .reward-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #000;
        margin: 0;
    }

    .form-section {
        background: #f8f8f8;
        padding: 2rem;
        margin-bottom: 2rem;
        border: 1px solid #e0e0e0;
    }

    .form-section-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #000;
        margin-bottom: 1.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }

    .form-grid.full {
        grid-template-columns: 1fr;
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

    .form-group label span {
        color: #d32f2f;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ccc;
        font-size: 0.9rem;
        box-sizing: border-box;
    }

    .form-control:focus {
        outline: none;
        border-color: #000;
    }

    textarea.form-control {
        min-height: 120px;
        resize: vertical;
    }

    .image-upload-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1rem;
    }

    .image-upload-box {
        border: 2px dashed #ccc;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        position: relative;
        background: #fff;
    }

    .image-upload-box:hover {
        border-color: #000;
        background: #f8f8f8;
    }

    .image-upload-box input[type="file"] {
        display: none;
    }

    .image-preview {
        width: 100%;
        height: 120px;
        object-fit: cover;
        display: none;
        margin-bottom: 0.5rem;
    }

    .upload-icon {
        font-size: 2rem;
        color: #999;
        margin-bottom: 0.5rem;
    }

    .upload-text {
        font-size: 0.8rem;
        color: #666;
    }

    .btn-container {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 2rem;
    }

    .btn {
        padding: 0.75rem 2rem;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border: none;
    }

    .btn-submit {
        background: #000;
        color: #fff;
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

    .info-box {
        background: #e3f2fd;
        border-left: 4px solid #1976d2;
        padding: 1rem;
        margin-bottom: 2rem;
    }

    .info-box p {
        margin: 0;
        color: #1976d2;
        font-size: 0.9rem;
    }
</style>

<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-gift"></i>
            </span> Add Reward Product
        </h3>
        <nav aria-label="breadcrumb">
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="all-reward-products.php">All Reward Products</a></li>
                <li class="breadcrumb-item active" aria-current="page">Add Reward Product</li>
            </ul>
        </nav>
    </div>

    <div class="reward-container">
        <div class="info-box">
            <p><i class="mdi mdi-information"></i> Add products that users can redeem using their collected coins. These products will be available in the rewards catalog.</p>
        </div>

        <form method="POST" enctype="multipart/form-data" id="rewardForm">
            <!-- Basic Information -->
            <div class="form-section">
                <div class="form-section-title">Basic Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Product Title <span>*</span></label>
                        <input type="text" name="title" class="form-control" required 
                               placeholder="Enter product title">
                    </div>
                    <div class="form-group">
                        <label>Price in Coins <span>*</span></label>
                        <input type="number" name="price_in_coins" class="form-control" 
                               min="1" required placeholder="Enter coin price">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Available Stock <span>*</span></label>
                        <input type="number" name="available_stock" class="form-control" 
                               min="0" required placeholder="Enter stock quantity">
                    </div>
                </div>
                <div class="form-grid full">
                    <div class="form-group">
                        <label>Product Description</label>
                        <textarea name="description" class="form-control" 
                                  placeholder="Enter product description"></textarea>
                    </div>
                </div>
            </div>

            <!-- Product Images -->
            <div class="form-section">
                <div class="form-section-title">Product Images</div>
                <div class="image-upload-grid">
                    <?php for($i = 1; $i <= 4; $i++): ?>
                        <div class="image-upload-box" onclick="document.getElementById('img<?php echo $i; ?>').click()">
                            <input type="file" id="img<?php echo $i; ?>" 
                                   name="<?php echo $i == 1 ? 'img' : 'img' . $i; ?>" 
                                   accept="image/*" 
                                   onchange="previewImage(this, 'preview<?php echo $i; ?>')">
                            <img id="preview<?php echo $i; ?>" class="image-preview">
                            <div class="upload-icon">
                                <i class="mdi mdi-cloud-upload"></i>
                            </div>
                            <div class="upload-text">
                                Image <?php echo $i; ?><br>
                                <small>Click to upload</small>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="btn-container">
                <button type="reset" class="btn btn-reset">
                    <i class="mdi mdi-refresh"></i> Reset
                </button>
                <button type="submit" name="add_reward_product" class="btn btn-submit">
                    <i class="mdi mdi-check"></i> Add Reward Product
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Image preview function
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    const uploadIcon = input.parentElement.querySelector('.upload-icon');
    const uploadText = input.parentElement.querySelector('.upload-text');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            uploadIcon.style.display = 'none';
            uploadText.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Show SweetAlert message
<?php if (isset($_SESSION['message'])): ?>
window.onload = function() {
    Swal.fire({
        icon: '<?php echo $_SESSION['message_type']; ?>',
        title: '<?php echo $_SESSION['message_type'] === 'success' ? 'Success' : 'Error'; ?>',
        text: '<?php echo $_SESSION['message']; ?>',
        confirmButtonText: 'OK'
    }).then(() => {
        <?php if ($_SESSION['message_type'] === 'success'): ?>
        window.location.href = 'all-reward-products.php';
        <?php endif; ?>
    });
};
<?php 
    unset($_SESSION['message'], $_SESSION['message_type']); 
endif; 
?>
</script>

<?php require 'footer.php'; ?>