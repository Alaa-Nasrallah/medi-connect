<?php
/**
 * Fix duplicate explain_lab_result function in ai-functions.php
 * This script removes the OLD function and saves the fixed file
 */

$file = file_get_contents(__DIR__ . '/includes/ai-functions.php');

// Find both function definitions
$first_sig = 'function explain_lab_result($test_name, $result, $normal_range) {';
$first_start = strpos($file, $first_sig);

$second_sig = 'function explain_lab_result($test_name, $result, $normal_range, $image_path';
$second_start = strpos($file, $second_sig);

echo "First function at offset: $first_start\n";
echo "Second function at offset: $second_start\n";

if ($first_start !== false && $second_start !== false) {
    // Find the END of the first function - the closing brace BEFORE the second function starts
    $before_second = substr($file, 0, $second_start);
    $first_end = strrpos($before_second, '}') + 1;
    
    echo "First function ends at offset: $first_end\n";
    
    // Remove the first function
    $to_remove = substr($file, $first_start, $first_end - $first_start);
    echo "Removing " . strlen($to_remove) . " bytes\n";
    
    $new_content = substr($file, 0, $first_start) . substr($file, $first_end);
    
    // Find remaining functions
    $remaining = substr_count($new_content, 'function explain_lab_result');
    echo "Remaining function definitions: $remaining\n";
    
    if ($remaining === 1) {
        file_put_contents(__DIR__ . '/includes/ai-functions.php', $new_content);
        echo "\n✓ Fix applied! File saved.\n";
    } else {
        echo "\n✗ Warning: Still $remaining functions. Not saving.\n";
    }
} else {
    echo "Could not find both functions to fix.\n";
}
