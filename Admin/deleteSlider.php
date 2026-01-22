<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

include('database/dbConnection.php');
require_once 'cloudinary-config.php'; // Include Cloudinary config

// Get the slider ID from the query string
if (isset($_GET['si'])) {
    $slider_id = mysqli_real_escape_string($conn, $_GET['si']);

    // First, fetch the slider item to check if it's a video with Cloudinary ID
    $fetch_sql = "SELECT * FROM slider WHERE slider_id='$slider_id'";
    $fetch_result = mysqli_query($conn, $fetch_sql);
    
    if ($fetch_result && mysqli_num_rows($fetch_result) > 0) {
        $row = mysqli_fetch_assoc($fetch_result);
        $media_type = $row['media_type'] ?? 'image';
        $cloudinary_id = $row['cloudinary_id'] ?? null;
        $slider_img = $row['slider_img'] ?? null;
        
        // Delete from Cloudinary if it's a video with cloudinary_id
        if ($media_type === 'video' && !empty($cloudinary_id)) {
            $deleteResult = deleteFromCloudinary($cloudinary_id, 'video');
            
            if (isset($deleteResult['result']) && $deleteResult['result'] == 'ok') {
                // Successfully deleted from Cloudinary
                error_log(" Video deleted from Cloudinary: " . $cloudinary_id);
            } else {
                // Log error but continue with database deletion
                error_log(" Cloudinary deletion failed: " . print_r($deleteResult, true));
            }
        }
        
        // Delete local image file if exists
        if ($media_type === 'image' && !empty($slider_img) && file_exists($slider_img)) {
            // Delete compressed image
            if (unlink($slider_img)) {
                error_log(" Local image deleted: " . $slider_img);
            }
            
            // Also delete uncompressed version if exists
            $uncompressed_path = str_replace('compressed_', '', $slider_img);
            if (file_exists($uncompressed_path) && $uncompressed_path !== $slider_img) {
                unlink($uncompressed_path);
            }
        }
        
        // Now delete from database
        $delete_sql = "DELETE FROM slider WHERE slider_id='$slider_id'";
        $delete_result = mysqli_query($conn, $delete_sql);

        if ($delete_result) {
            // Redirect to the slider list page with a success message
            header("Location: slider.php?suc_msg=Slider Successfully Deleted!");
        } else {
            // Redirect with an error message
            header("Location: slider.php?unsuc_msg=Failed to Delete Slider from Database");
        }
    } else {
        // Redirect if slider not found
        header("Location: slider.php?unsuc_msg=Slider not found");
    }
} else {
    // Redirect if no slider ID is provided
    header("Location: slider.php?unsuc_msg=Invalid Slider ID");
}

exit();
?>