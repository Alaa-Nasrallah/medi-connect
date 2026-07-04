<?php
/**
 * Imaging Analysis Diagnostic Script
 * ==============================
 * Check which imaging records have images vs text-only
 */

$conn = @mysqli_connect('localhost', 'root', '', 'medi_connect');
if (!$conn) { 
    echo "DB Connection Failed"; 
    exit; 
}

echo "=== AI Imaging Analysis Diagnostic ===\n\n";

// Get all imaging results with analysis
$result = mysqli_query($conn, "SELECT * FROM imaging_results ORDER BY imaging_id");

$withImage = 0;
$withoutImage = 0;
$imageNotOnDisk = 0;

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $imaging_id = $row['imaging_id'];
        $imaging_type = $row['imaging_type'];
        $image_path = $row['image_path'] ?? '';
        $report_text = $row['report_text'] ?? '';
        
        echo "-----------------------------------\n";
        echo "ID: $imaging_id | Type: $imaging_type\n";
        
        if (!empty($image_path)) {
            // Check if image file exists on disk
            $fullPath = __DIR__ . '/' . $image_path;
            if (file_exists($fullPath)) {
                echo "Image: $image_path (EXISTS on disk)\n";
                $withImage++;
            } else {
                echo "Image: $image_path (FILE NOT FOUND on disk!)\n";
                $imageNotOnDisk++;
                $withoutImage++;
            }
        } else {
            echo "Image: NONE (text-only record)\n";
            $withoutImage++;
        }
        
        if (!empty($report_text)) {
            $textPreview = substr($report_text, 0, 80) . (strlen($report_text) > 80 ? '...' : '');
            echo "Text: $textPreview\n";
        }
    }
} else {
    echo "No results or table doesn't exist\n";
}

echo "\n=== Summary ===\n";
echo "Total records: " . ($withImage + $withoutImage) . "\n";
echo "With images (on disk): $withImage\n";
echo "Image path in DB but file not found: $imageNotOnDisk\n";
echo "Text-only (no image): $withoutImage\n";

mysqli_close($conn);
?>
