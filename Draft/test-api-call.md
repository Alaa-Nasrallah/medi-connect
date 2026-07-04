<?php
/**
 * Test script to directly call the AI API and show raw response
 * Open this in your browser: http://localhost/medi-connect/test-api-call.php
 */

// Simulate a POST request to ai-api.php like the frontend does
$postData = [
    'message' => 'hello',
    'user_id' => 1,
    'chat_type' => 'patient'
];

$baseUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['PHP_SELF']);
$url = rtrim($baseUrl, '/') . '/includes/ai-api.php';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($postData),
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HEADER => true
]);

$response = curl_exec($ch);
$err = curl_error($ch);
$info = curl_getinfo($ch);
curl_close($ch);

header('Content-Type: text/plain');
echo "=== AI API TEST ===\n\n";
echo "URL: $url\n";

if ($err) {
    echo "cURL ERROR: $err\n";
} else {
    echo "HTTP Status: {$info['http_code']}\n";
    echo "Response length: " . strlen($response) . " bytes\n\n";
    echo "--- RAW RESPONSE ---\n";
    echo $response;
    echo "\n--- END RESPONSE ---\n\n";
    
    // Try to parse JSON
    $parts = explode("\r\n\r\n", $response, 2);
    $body = isset($parts[1]) ? $parts[1] : $response;
    $json = json_decode($body, true);
    
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "JSON Parse: SUCCESS\n";
        echo "success=" . ($json['success'] ? 'true' : 'false') . "\n";
        echo "error=" . ($json['error'] ?? 'none') . "\n";
        echo "response=" . substr($json['response'] ?? '', 0, 200) . "\n";
    } else {
        echo "JSON Parse: FAILED - " . json_last_error_msg() . "\n";
        echo "First 500 chars of body:\n" . substr($body, 0, 500) . "\n";
    }
}

