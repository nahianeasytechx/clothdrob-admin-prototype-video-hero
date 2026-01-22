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
//////////////////////////// Handle the 'get-sliders' action ///////////////////////////
////////////////////////////////////////////////////////////////////////////////////
if ($action == 'get-sliders') {

    // Query the sliders table for all records with all fields
    $sql = "SELECT 
                slider_id,
                slider_img,
                media_type,
                cloudinary_url,
                cloudinary_id,
                slider_subtext,
                slider_title,
                slider_subtitle
            FROM slider 
            ORDER BY slider_id DESC";
    
    $result = mysqli_query($conn, $sql);

    if (!$result || mysqli_num_rows($result) === 0) {
        echo json_encode([]); // return empty array if no sliders
        exit();
    }

    // Fetch all records
    $sliders = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sliderItem = [
            "id" => (int)$row['slider_id'],
            "media_type" => $row['media_type'], // 'image' or 'video'
            "subtext" => $row['slider_subtext'] ?? '',
            "title" => $row['slider_title'] ?? '',
            "subtitle" => $row['slider_subtitle'] ?? ''
        ];

        // Handle image type
        if ($row['media_type'] === 'image') {
            $sliderItem['img'] = $site_link . 'api/' . $row['slider_img'];
            $sliderItem['url'] = $site_link . 'api/' . $row['slider_img'];
        } 
        // Handle video type
        else if ($row['media_type'] === 'video') {
            // For videos, use cloudinary URL if available
            if (!empty($row['cloudinary_url'])) {
                $sliderItem['video_url'] = $row['cloudinary_url'];
                $sliderItem['url'] = $row['cloudinary_url'];
                
                // Generate thumbnail URL from cloudinary or use stored thumbnail
                if (!empty($row['slider_img'])) {
                    $sliderItem['thumbnail'] = $site_link . 'api/' . $row['slider_img'];
                } else {
                    // Generate cloudinary thumbnail URL
                    $thumbnailUrl = str_replace('/upload/', '/upload/w_600,h_400,c_fill/', $row['cloudinary_url']);
                    $thumbnailUrl = preg_replace('/\.(mp4|mov|avi|webm|mkv|flv)$/i', '.jpg', $thumbnailUrl);
                    $sliderItem['thumbnail'] = $thumbnailUrl;
                }
                
                $sliderItem['cloudinary_id'] = $row['cloudinary_id'] ?? '';
            } else {
                // Fallback if video URL not found
                $sliderItem['video_url'] = '';
                $sliderItem['url'] = '';
                $sliderItem['thumbnail'] = '';
            }
        }

        $sliders[] = $sliderItem;
    }

    // Output the array with proper headers
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($sliders, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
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

