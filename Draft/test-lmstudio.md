<?php
// Test LM Studio Integration
include 'includes/lmstudio-config.php';
include 'includes/lmstudio-functions.php';

echo "<h1>LM Studio Integration Test</h1>";

// Test 1: Check if LM Studio is available
echo "<h2>Test 1: LM Studio Availability</h2>";
if (is_lmstudio_available()) {
    echo "<p style='color: green;'>✓ LM Studio is running and accessible at " . LMSTUDIO_HOST . "</p>";
} else {
    echo "<p style='color: red;'>✗ LM Studio is not accessible. Please start LM Studio and ensure the server is running.</p>";
}

// Test 2: Get available models
echo "<h2>Test 2: Available Models</h2>";
echo "<p>Configured model: <strong>" . htmlspecialchars(LMSTUDIO_MODEL) . "</strong></p>";
$models = get_lmstudio_models();
if (!empty($models)) {
    echo "<p>Available models:</p><ul>";
    foreach ($models as $model) {
        echo "<li>" . htmlspecialchars($model['id']) . "</li>";
    }
    echo "</ul>";
    echo "<p>Configured model availability: <strong>" . (is_lmstudio_model_available() ? 'Available' : 'Not available') . "</strong></p>";
} else {
    echo "<p style='color: orange;'>No models found or unable to retrieve model list.</p>";
}

// Test 3: Test chat function (text-only)
echo "<h2>Test 3: Text Chat Test</h2>";
$messages = [
    ['role' => 'user', 'content' => 'Hello, can you analyze medical images?']
];
$result = lmstudio_chat($messages);
if (isset($result['error'])) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($result['error']) . "</p>";
} else {
    echo "<p style='color: green;'>✓ Chat successful!</p>";
    echo "<p><strong>Response:</strong> " . htmlspecialchars($result['content']) . "</p>";
}

// Test 4: Check if we have any test images
echo "<h2>Test 4: Test Images Available</h2>";
$testImages = [
    'uploads/imaging/test-lung-xray.jpg',
    'uploads/imaging/lung_xray_sample.png',
    'uploads/medical_images/sample_xray.jpg'
];

$foundImage = false;
foreach ($testImages as $imagePath) {
    $fullPath = __DIR__ . '/' . $imagePath;
    if (file_exists($fullPath)) {
        echo "<p style='color: green;'>✓ Found test image: " . htmlspecialchars($imagePath) . "</p>";
        $foundImage = true;

        // Test 5: Try to analyze the image
        echo "<h2>Test 5: Image Analysis Test</h2>";
        $analysis = lmstudio_analyze_image($fullPath);
        if (isset($analysis['error'])) {
            echo "<p style='color: red;'>Error analyzing image: " . htmlspecialchars($analysis['error']) . "</p>";
        } else {
            echo "<p style='color: green;'>✓ Image analysis successful!</p>";
            echo "<p><strong>Analysis:</strong></p><div style='border:1px solid #ccc; padding:10px;'>" . nl2br(htmlspecialchars($analysis['content'])) . "</div>";
        }
        break;
    }
}

if (!$foundImage) {
    echo "<p style='color: orange;'>No test images found. Upload a medical image to test image analysis.</p>";
}

echo "<hr><p><a href='index.php'>← Back to Home</a></p>";
?>