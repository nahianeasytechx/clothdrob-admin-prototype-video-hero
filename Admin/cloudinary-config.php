<?php
// Cloudinary Configuration - Manual cURL Implementation
define('CLOUDINARY_CLOUD_NAME', 'drkgkhlo2');
define('CLOUDINARY_API_KEY', '177722283228323');
define('CLOUDINARY_API_SECRET', 'HHnvEt97hsKxfU9vgkFDiqpiMhs');
define('CLOUDINARY_UPLOAD_PRESET', 'website_slider'); // Create this in Cloudinary Dashboard
define('CLOUDINARY_BASE_URL', 'https://res.cloudinary.com/' . CLOUDINARY_CLOUD_NAME);

/**
 * Upload file to Cloudinary using direct HTTP API (No SDK required)
 */
function uploadToCloudinary($filePath, $resourceType = 'auto', $options = []) {
    $cloudName = CLOUDINARY_CLOUD_NAME;
    $apiKey = CLOUDINARY_API_KEY;
    $apiSecret = CLOUDINARY_API_SECRET;
    $uploadPreset = CLOUDINARY_UPLOAD_PRESET;
    
    // API endpoint
    $url = "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/upload";
    
    // Prepare POST data
    $postData = [
        'file' => new CURLFile($filePath),
        'upload_preset' => $uploadPreset,
        'api_key' => $apiKey,
        'timestamp' => time(),
    ];
    
    // Add optional parameters
    foreach ($options as $key => $value) {
        $postData[$key] = $value;
    }
    
    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120); // 2 minute timeout for large files
    
    // Execute and get response
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['success' => false, 'error' => "cURL Error: $error"];
    }
    
    curl_close($ch);
    
    // Parse response
    $result = json_decode($response, true);
    
    if ($httpCode == 200 && isset($result['secure_url'])) {
        return [
            'success' => true,
            'public_id' => $result['public_id'],
            'url' => $result['secure_url'],
            'format' => $result['format'],
            'resource_type' => $result['resource_type'],
            'duration' => $result['duration'] ?? null,
            'width' => $result['width'] ?? null,
            'height' => $result['height'] ?? null
        ];
    } else {
        return [
            'success' => false,
            'error' => $result['error']['message'] ?? 'Unknown error',
            'http_code' => $httpCode
        ];
    }
}

/**
 * Delete file from Cloudinary
 */
function deleteFromCloudinary($publicId, $resourceType = 'image') {
    $cloudName = CLOUDINARY_CLOUD_NAME;
    $apiKey = CLOUDINARY_API_KEY;
    $apiSecret = CLOUDINARY_API_SECRET;
    
    // Generate signature for deletion
    $timestamp = time();
    $stringToSign = "public_id={$publicId}&timestamp={$timestamp}" . $apiSecret;
    $signature = sha1($stringToSign);
    
    // API endpoint for deletion
    $url = "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/destroy";
    
    // Prepare POST data
    $postData = [
        'public_id' => $publicId,
        'api_key' => $apiKey,
        'timestamp' => $timestamp,
        'signature' => $signature,
    ];
    
    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}
?>