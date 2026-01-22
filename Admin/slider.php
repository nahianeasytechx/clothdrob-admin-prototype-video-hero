<?php
// ENABLE ERROR REPORTING
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Set higher limits for video uploads
set_time_limit(0);
ini_set('max_execution_time', 0);
ini_set('max_input_time', 600);
ini_set('memory_limit', '512M');
ini_set('post_max_size', '200M');
ini_set('upload_max_filesize', '200M');

// Start output buffering
ob_start();
$current_page = basename($_SERVER['PHP_SELF']);
$page_title = 'Slider';

require 'header.php';
require_once './cloudinary-config.php';

// Enhanced image compression
function compressImage($source, $destination, $quality = 85) {
  if (!file_exists($source)) {
    return false;
  }

  $imgInfo = getimagesize($source);
  if (!$imgInfo) return false;

  $mime = $imgInfo['mime'];
  $image = null;

  try {
    switch ($mime) {
      case 'image/jpeg':
        $image = imagecreatefromjpeg($source);
        break;
      case 'image/png':
        $image = imagecreatefrompng($source);
        imagesavealpha($image, true);
        $quality = round(9 - ($quality * 9 / 100));
        break;
      case 'image/webp':
        $image = imagecreatefromwebp($source);
        imagesavealpha($image, true);
        break;
      case 'image/gif':
        return copy($source, $destination);
      default:
        return false;
    }

    if (!$image) return false;

    switch ($mime) {
      case 'image/jpeg':
        imagejpeg($image, $destination, $quality);
        break;
      case 'image/png':
        imagepng($image, $destination, $quality);
        break;
      case 'image/webp':
        imagewebp($image, $destination, $quality);
        break;
    }

    if (is_resource($image) || $image instanceof GdImage) {
      $image = null;
    }
    return true;
  } catch (Exception $e) {
    error_log("Image compression error: " . $e->getMessage());
    return false;
  }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Get text fields in the correct order: subtext, title, subtitle
  $slider_subtext = isset($_POST['slider_subtext']) ? trim($_POST['slider_subtext']) : '';
  $slider_title = isset($_POST['slider_title']) ? trim($_POST['slider_title']) : '';
  $slider_subtitle = isset($_POST['slider_subtitle']) ? trim($_POST['slider_subtitle']) : '';

  if (isset($_FILES['slider_media']) && $_FILES['slider_media']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['slider_media']['tmp_name'];
    $fileName = $_FILES['slider_media']['name'];
    $fileSize = $_FILES['slider_media']['size'];
    $fileType = $_FILES['slider_media']['type'];
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));

    $mediaType = 'image';
    $allowedVideoExtensions = ['mp4', 'mov', 'avi', 'wmv', 'flv', 'webm', 'mkv'];
    $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (in_array($fileExtension, $allowedVideoExtensions)) {
      $mediaType = 'video';
      $allowedExtensions = $allowedVideoExtensions;
    } else {
      $allowedExtensions = $allowedImageExtensions;
    }

    if (in_array($fileExtension, $allowedExtensions)) {
      // Image upload
      if ($mediaType === 'image') {
        $uploadFileDir = '../img/';
        if (!is_dir($uploadFileDir)) {
          mkdir($uploadFileDir, 0755, true);
        }

        $uniqueName = time() . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
        $dest_path = $uploadFileDir . $uniqueName;
        $compressed_path = $uploadFileDir . 'compressed_' . $uniqueName;

        if (move_uploaded_file($fileTmpPath, $dest_path)) {
          if (compressImage($dest_path, $compressed_path, 75)) {
            if (file_exists($dest_path)) {
              unlink($dest_path);
            }

            $query = "INSERT INTO slider (slider_img, media_type, slider_subtext, slider_title, slider_subtitle) VALUES (?, 'image', ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssss", $compressed_path, $slider_subtext, $slider_title, $slider_subtitle);

            if (mysqli_stmt_execute($stmt)) {
              $suc_message = "Image uploaded and compressed successfully.";
            } else {
              $err_message = "Database error: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
          } else {
            $query = "INSERT INTO slider (slider_img, media_type, slider_subtext, slider_title, slider_subtitle) VALUES (?, 'image', ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssss", $dest_path, $slider_subtext, $slider_title, $slider_subtitle);

            if (mysqli_stmt_execute($stmt)) {
              $suc_message = "Image uploaded successfully.";
            }
            mysqli_stmt_close($stmt);
          }
        } else {
          $err_message = "Failed to move uploaded file.";
        }
      }
      // Video upload
      else if ($mediaType === 'video') {
        $fileSizeMB = round($fileSize / 1024 / 1024, 2);
        $publicId = 'slider_vid_' . time() . '_' . uniqid();
        
        error_log("=== VIDEO UPLOAD START ===");
        error_log("File: " . $fileName . " (" . $fileSizeMB . "MB)");
        
        $uploadResult = uploadToCloudinary($fileTmpPath, 'video', [
            'tags' => 'website_slider',
            'public_id' => $publicId
        ]);
        
        error_log("Upload Result: " . print_r($uploadResult, true));
        
        if ($uploadResult['success']) {
            $videoUrl = $uploadResult['url'];
            
            $thumbnailUrl = $videoUrl;
            $thumbnailUrl = str_replace('/upload/', '/upload/w_600,h_400,c_fill/', $thumbnailUrl);
            $thumbnailUrl = preg_replace('/\.(mp4|mov|avi|webm|mkv|flv)$/i', '.jpg', $thumbnailUrl);
            
            if (empty($thumbnailUrl) || !filter_var($thumbnailUrl, FILTER_VALIDATE_URL)) {
                $thumbnailUrl = 'https://via.placeholder.com/600x400/2196F3/ffffff?text=Video+Thumbnail';
            }
            
            $query = "INSERT INTO slider (slider_img, media_type, cloudinary_id, cloudinary_url, slider_subtext, slider_title, slider_subtitle) 
                      VALUES (?, 'video', ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            
            mysqli_stmt_bind_param($stmt, "ssssss", $thumbnailUrl, $uploadResult['public_id'], $videoUrl, $slider_subtext, $slider_title, $slider_subtitle);

            if (mysqli_stmt_execute($stmt)) {
                $suc_message = "✅ Video uploaded successfully! (" . $fileSizeMB . "MB)";
            } else {
                $err_message = "Database error: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        } else {
            $err_message = "❌ Upload failed: " . htmlspecialchars($uploadResult['error'] ?? 'Unknown error');
        }
        
        error_log("=== VIDEO UPLOAD END ===");
      }
    } else {
      $err_message = "Invalid file type. Allowed: Images (" . implode(", ", $allowedImageExtensions) .
        ") and Videos (" . implode(", ", $allowedVideoExtensions) . ")";
    }
  } else {
    $uploadError = $_FILES['slider_media']['error'] ?? 'No file';
    $errorMessages = [
      UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
      UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
      UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
      UPLOAD_ERR_NO_FILE => 'No file was uploaded',
      UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
      UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
      UPLOAD_ERR_EXTENSION => 'PHP extension stopped the file upload'
    ];
    $err_message = "Upload error: " . ($errorMessages[$uploadError] ?? 'Unknown error');
  }
}

// Fetch all slider items
$query = "SELECT slider_id, slider_img, media_type, cloudinary_url, cloudinary_id, slider_subtext, slider_title, slider_subtitle FROM slider ORDER BY slider_id DESC";
$result = mysqli_query($conn, $query);
$sliderItems = [];
if ($result) {
  while ($row = mysqli_fetch_assoc($result)) {
    $sliderItems[] = $row;
  }
}

?>

<style>
  #success-box {
    margin: auto;
    text-align: center;
    font-size: 18px;
    padding: 20px;
    color: #0A3622;
    background: #D1E7DD;
    border-radius: 8px;
    margin-bottom: 20px;
  }

  #unsuccess-box {
    margin: auto;
    text-align: center;
    font-size: 18px;
    padding: 20px;
    color: #842029;
    background: #F8D7DA;
    border-radius: 8px;
    margin-bottom: 20px;
  }

  .slider-item {
    margin-bottom: 30px;
    padding: 15px;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #f9f9f9;
  }

  .slider-item img {
    width: 100%;
    max-height: 400px;
    object-fit: cover;
    border-radius: 4px;
  }

  .slider-item video {
    width: 100%;
    max-height: 400px;
    border-radius: 4px;
    background: #000;
  }

  .slider-text-content {
    margin-top: 15px;
    padding: 15px;
    background: white;
    border-radius: 6px;
    border-left: 4px solid #2196F3;
  }

  .slider-text-content .subtext {
    margin: 0 0 10px 0;
    color: #666;
    font-size: 14px;
    font-style: italic;
  }

  .slider-text-content h3 {
    margin: 0 0 8px 0;
    color: #333;
    font-size: 20px;
    font-weight: 600;
  }

  .slider-text-content h5 {
    margin: 0;
    color: #777;
    font-size: 16px;
    font-weight: 500;
  }

  .text-muted-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #999;
    margin-bottom: 3px;
    display: block;
  }

  .media-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 10px;
    text-transform: uppercase;
  }

  .badge-image {
    background: #4CAF50;
    color: white;
  }

  .badge-video {
    background: #2196F3;
    color: white;
  }

  .upload-option {
    cursor: pointer;
    border: 2px dashed #ddd;
    padding: 25px;
    text-align: center;
    border-radius: 10px;
    transition: all 0.3s ease;
    margin-bottom: 20px;
    background: #fafafa;
  }

  .upload-option:hover {
    border-color: #666;
    background: #f0f0f0;
  }

  .upload-option.active {
    border-color: #2196F3;
    background: #e8f4fe;
    box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.1);
  }

  .media-preview {
    max-height: 250px;
    margin: 15px 0;
    border-radius: 6px;
    display: none;
    border: 1px solid #ddd;
    width: 100%;
    object-fit: contain;
  }

  .file-info {
    font-size: 13px;
    color: #666;
    margin-top: 8px;
    padding: 5px;
    background: #f5f5f5;
    border-radius: 4px;
  }

  .video-preview-container {
    position: relative;
    margin: 15px 0;
  }

  .video-preview-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 48px;
    border-radius: 6px;
    cursor: pointer;
    z-index: 2;
  }

  .video-wrapper {
    position: relative;
  }

  .custum-file-upload {
    cursor: pointer !important;
    display: block;
    border: 2px dashed #ccc;
    padding: 30px;
    text-align: center;
    border-radius: 8px;
    background: #fafafa;
    transition: all 0.3s ease;
  }

  .custum-file-upload:hover {
    border-color: #2196F3;
    background: #f0f8ff;
  }

  .custum-file-upload .icon {
    margin-bottom: 15px;
  }

  .custum-file-upload .icon svg {
    width: 60px;
    height: 60px;
    color: #2196F3;
  }

  .custum-file-upload .text {
    font-size: 16px;
    color: #333;
  }

  .form-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
  }

  .form-section-title {
    font-size: 14px;
    font-weight: 600;
    color: #495057;
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 2px solid #dee2e6;
  }
</style>

<div class="content-wrapper">
  <div class="page-header">
    <h3 class="page-title">
      <span class="page-title-icon bg-gradient-primary text-white me-2">
        <i class="mdi mdi-play-box-multiple"></i>
      </span> Slider Manager
    </h3>
  </div>
  <br>

  <?php if (isset($suc_message)): ?>
    <div id="success-box">
      <i class="mdi mdi-check-circle"></i> <?php echo $suc_message; ?>
    </div>
  <?php endif; ?>

  <?php if (isset($err_message)): ?>
    <div id="unsuccess-box">
      <i class="mdi mdi-alert-circle"></i> <?php echo $err_message; ?>
    </div>
  <?php endif; ?>

  <div class="row">
    <div class="col-md-7">
      <h1>Existing Slider Items</h1>

      <div class="card p-3 rounded-0">
        <div class="slider-images">
          <?php
          if (!empty($sliderItems)) {
            foreach ($sliderItems as $index => $row) {
              echo '<div class="slider-item">';

              $badgeClass = ($row['media_type'] === 'video') ? 'badge-video' : 'badge-image';
              $badgeText = ($row['media_type'] === 'video') ? 'Video' : 'Image';
              echo '<span class="media-badge ' . $badgeClass . '">' . $badgeText . '</span>';

              echo '<h5>Item #' . $row['slider_id'] . '</h5>';

              if ($row['media_type'] === 'video' && !empty($row['cloudinary_url'])) {
                echo '<div class="video-wrapper">';
                echo '<div class="video-preview-container">';

                echo '<video controls class="slider-video" preload="metadata" style="width:100%;max-height:300px;" ';
                echo 'poster="' . htmlspecialchars($row['slider_img']) . '">';

                $videoUrl = $row['cloudinary_url'];
                if (strpos($videoUrl, '.mp4') !== false) {
                  echo '<source src="' . htmlspecialchars($videoUrl) . '" type="video/mp4">';
                } else if (strpos($videoUrl, '.webm') !== false) {
                  echo '<source src="' . htmlspecialchars($videoUrl) . '" type="video/webm">';
                } else {
                  echo '<source src="' . htmlspecialchars($videoUrl) . '" type="video/mp4">';
                }

                echo 'Your browser does not support the video tag.';
                echo '</video>';

                echo '<div class="video-preview-overlay" onclick="playVideo(this)">';
                echo '<i class="mdi mdi-play-circle"></i>';
                echo '</div>';
                echo '</div>';

                echo '<div class="file-info"><i class="mdi mdi-cloud-upload"></i> Cloudinary Video</div>';
                echo '</div>';
              } else {
                echo '<img src="' . htmlspecialchars($row['slider_img']) . '" alt="Slider Image" class="slider-img">';
                echo '<div class="file-info"><i class="mdi mdi-harddisk"></i> Local Image</div>';
              }

              // Display text content if available - ORDER: Subtext, Title, Subtitle
              if (!empty($row['slider_subtext']) || !empty($row['slider_title']) || !empty($row['slider_subtitle'])) {
                echo '<div class="slider-text-content">';
                
                if (!empty($row['slider_subtext'])) {
                  echo '<span class="text-muted-label">Subtext</span>';
                  echo '<p class="subtext">' . nl2br(htmlspecialchars($row['slider_subtext'])) . '</p>';
                }
                
                if (!empty($row['slider_title'])) {
                  echo '<span class="text-muted-label">Title</span>';
                  echo '<h3>' . htmlspecialchars($row['slider_title']) . '</h3>';
                }
                
                if (!empty($row['slider_subtitle'])) {
                  echo '<span class="text-muted-label">Subtitle</span>';
                  echo '<h5>' . htmlspecialchars($row['slider_subtitle']) . '</h5>';
                }
                
                echo '</div>';
              }

              echo '<br><button onclick="confirmDelete(' . $row['slider_id'] . ')" class="btn btn-danger btn-sm">';
              echo '<i class="mdi mdi-delete"></i> Delete</button>';
              echo '</div>';

              if ($index < count($sliderItems) - 1) {
                echo '<hr>';
              }
            }
          } else {
            echo '<div class="text-center py-4">';
            echo '<i class="mdi mdi-image-off" style="font-size: 48px; color: #ccc;"></i>';
            echo '<h4 class="mt-3">No slider items found</h4>';
            echo '<p class="text-muted">Upload your first image or video using the form on the right</p>';
            echo '</div>';
          }
          ?>
        </div>
      </div>
    </div>

    <div class="col-md-5">
      <form action="" method="POST" enctype="multipart/form-data" id="uploadForm">
        <div class="row">
          <h1>Add New Media</h1>

          <div class="mb-4">
            <label class="form-label">Select Media Type:</label>
            <div class="row">
              <div class="col-md-6">
                <div class="upload-option active" id="imageOption">
                  <i class="mdi mdi-image" style="font-size: 48px; color: #4CAF50;"></i>
                  <div class="mt-2"><strong>Upload Image</strong></div>
                  <small class="text-muted">JPG, PNG, GIF, WebP</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="upload-option" id="videoOption">
                  <i class="mdi mdi-video" style="font-size: 48px; color: #2196F3;"></i>
                  <div class="mt-2"><strong>Upload Video</strong></div>
                  <small class="text-muted">MP4, MOV, AVI, WebM (≤200MB)</small>
                </div>
              </div>
            </div>
            <input type="hidden" name="selected_media_type" id="selectedMediaType" value="image">
          </div>

          <div id="uploadArea">
            <label class="custum-file-upload" for="fileInput">
              <div class="icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M10 1C9.73478 1 9.48043 1.10536 9.29289 1.29289L3.29289 7.29289C3.10536 7.48043 3 7.73478 3 8V20C3 21.6569 4.34315 23 6 23H7C7.55228 23 8 22.5523 8 22C8 21.4477 7.55228 21 7 21H6C5.44772 21 5 20.5523 5 20V9H10C10.5523 9 11 8.55228 11 8V3H18C18.5523 3 19 3.44772 19 4V9C19 9.55228 19.4477 10 20 10C20.5523 10 21 9.55228 21 9V4C21 2.34315 19.6569 1 18 1H10ZM9 7H6.41421L9 4.41421V7ZM14 15.5C14 14.1193 15.1193 13 16.5 13C17.8807 13 19 14.1193 19 15.5V16V17H20C21.1046 17 22 17.8954 22 19C22 20.1046 21.1046 21 20 21H13C11.8954 21 11 20.1046 11 19C11 17.8954 11.8954 17 13 17H14V16V15.5ZM16.5 11C14.142 11 12.2076 12.8136 12.0156 15.122C10.2825 15.5606 9 17.1305 9 19C9 21.2091 10.7909 23 13 23H20C22.2091 23 24 21.2091 24 19C24 17.1305 22.7175 15.5606 20.9844 15.122C20.7924 12.8136 18.858 11 16.5 11Z" />
                </svg>
              </div>
              <div class="text">
                <span id="uploadText" style="font-weight: 600;">Click to upload image</span>
                <div id="fileInfo" class="text-muted mt-1" style="font-size: 12px;">
                  Maximum size: Images 10MB | Videos 200MB
                </div>
              </div>
            </label>
            <input type="file" id="fileInput" name="slider_media" accept="image/*" required style="display: none;">

            <img id="imagePreview" class="media-preview" alt="Image Preview">
            <video id="videoPreview" class="media-preview" controls preload="metadata"></video>

            <div id="uploadProgress" class="progress mt-3" style="display: none;">
              <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated"
                role="progressbar" style="width: 0%">0%</div>
            </div>
          </div>

          <!-- Text Content Section - ORDER: Subtext, Title, Subtitle -->
          <div class="form-section mt-3">
            <div class="form-section-title">
              <i class="mdi mdi-text"></i> Slider Text Content (Optional)
            </div>
            
            <div class="mb-3">
              <label for="slider_subtext" class="form-label">
                <i class="mdi mdi-text-box-outline"></i> Subtext
              </label>
              <input type="text" class="form-control" id="slider_subtext" name="slider_subtext" 
                     placeholder="Enter subtext (appears first)" maxlength="200">
              <small class="text-muted">Small text that appears above the title</small>
            </div>

            <div class="mb-3">
              <label for="slider_title" class="form-label">
                <i class="mdi mdi-format-title"></i> Title
              </label>
              <input type="text" class="form-control" id="slider_title" name="slider_title" 
                     placeholder="Enter main title" maxlength="200">
              <small class="text-muted">Main heading for this slide</small>
            </div>

            <div class="mb-3">
              <label for="slider_subtitle" class="form-label">
                <i class="mdi mdi-format-header-3"></i> Subtitle
              </label>
              <input type="text" class="form-control" id="slider_subtitle" name="slider_subtitle" 
                     placeholder="Enter subtitle" maxlength="200">
              <small class="text-muted">Secondary heading that appears below title</small>
            </div>
          </div>

        </div>
        <br>
        <button type="submit" class="btn btn-dark btn-lg w-100" id="submitBtn">
          <i class="mdi mdi-upload"></i> Upload Media
        </button>

        <div class="alert alert-info mt-3">
          <small>
            <i class="mdi mdi-information"></i>
            <strong>Note:</strong> Images are stored locally, videos are uploaded to Cloudinary. Text fields are optional.
          </small>
        </div>
      </form>
    </div>
  </div>
  <br>
</div>

<script>
  let currentMediaType = 'image';

  // Get elements
  const imageOption = document.getElementById('imageOption');
  const videoOption = document.getElementById('videoOption');
  const fileInput = document.getElementById('fileInput');
  const uploadText = document.getElementById('uploadText');
  const fileInfo = document.getElementById('fileInfo');
  const imagePreview = document.getElementById('imagePreview');
  const videoPreview = document.getElementById('videoPreview');
  const selectedMediaType = document.getElementById('selectedMediaType');

  // Select media type
  function selectMediaType(type) {
    currentMediaType = type;
    selectedMediaType.value = type;

    // Update UI
    imageOption.classList.remove('active');
    videoOption.classList.remove('active');
    
    if (type === 'image') {
      imageOption.classList.add('active');
      uploadText.textContent = 'Click to upload image';
      fileInput.setAttribute('accept', 'image/*');
    } else {
      videoOption.classList.add('active');
      uploadText.textContent = 'Click to upload video';
      fileInput.setAttribute('accept', 'video/*');
    }

    // Clear previews and file input
    clearPreviews();
    fileInput.value = '';
    fileInfo.innerHTML = 'Maximum size: Images 10MB | Videos 200MB';
  }

  // Clear previews
  function clearPreviews() {
    imagePreview.style.display = 'none';
    imagePreview.src = '';
    
    videoPreview.style.display = 'none';
    if (videoPreview.src && videoPreview.src.startsWith('blob:')) {
      URL.revokeObjectURL(videoPreview.src);
    }
    videoPreview.src = '';
  }

  // Preview media
  function previewMedia(file) {
    if (!file) return;

    const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);
    fileInfo.innerHTML = `Selected: <strong>${file.name}</strong> (${fileSizeMB} MB)<br>Type: ${file.type}`;

    clearPreviews();

    if (file.type.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = function(e) {
        imagePreview.src = e.target.result;
        imagePreview.style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else if (file.type.startsWith('video/')) {
      const objectUrl = URL.createObjectURL(file);
      videoPreview.src = objectUrl;
      videoPreview.style.display = 'block';
      
      videoPreview.onloadeddata = function() {
        URL.revokeObjectURL(objectUrl);
      };
    }

    const submitBtn = document.getElementById('submitBtn');
    if (file.size > 50 * 1024 * 1024) {
      submitBtn.innerHTML = '<i class="mdi mdi-cloud-upload"></i> Upload Large File (Please wait...)';
      submitBtn.classList.add('btn-warning');
    } else {
      submitBtn.innerHTML = '<i class="mdi mdi-upload"></i> Upload Media';
      submitBtn.classList.remove('btn-warning');
    }
  }

  // Play video
  function playVideo(overlayElement) {
    const video = overlayElement.closest('.video-preview-container').querySelector('video');
    video.play();
    overlayElement.style.display = 'none';
  }

  // Confirm delete
  function confirmDelete(slider_id) {
    Swal.fire({
      title: 'Are you sure?',
      text: "This action cannot be undone!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete it!',
      cancelButtonText: 'Cancel',
      reverseButtons: true
    }).then((result) => {
      if (result.isConfirmed) {
        Swal.fire({
          title: 'Deleting...',
          text: 'Please wait',
          allowOutsideClick: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });
        window.location.href = `deleteSlider.php?si=${slider_id}`;
      }
    });
  }

  // Event listeners
  imageOption.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    selectMediaType('image');
  });

  videoOption.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    selectMediaType('video');
  });

  fileInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
      previewMedia(file);
    }
  });

  // Form submission
  document.getElementById('uploadForm').addEventListener('submit', function(e) {
    const file = fileInput.files[0];

    if (file) {
      const submitBtn = document.getElementById('submitBtn');
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Uploading...';

      if (file.size > 10 * 1024 * 1024) {
        const progressDiv = document.getElementById('uploadProgress');
        const progressBar = document.getElementById('progressBar');
        progressDiv.style.display = 'block';

        let progress = 0;
        const interval = setInterval(() => {
          progress += 5;
          progressBar.style.width = progress + '%';
          progressBar.textContent = progress + '%';

          if (progress >= 95) {
            clearInterval(interval);
          }
        }, 200);
      }
    }
  });

  // Initialize
  selectMediaType('image');
</script>

<?php require 'footer.php'; ?>