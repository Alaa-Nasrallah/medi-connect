<?php
$path = $argv[1] ?? '';
if ($path === '' || !is_file($path)) {
    fwrite(STDERR, "Usage: php strip-bom.php <file>\n");
    exit(1);
}
$content = file_get_contents($path);
if (str_starts_with($content, "\xEF\xBB\xBF")) {
    file_put_contents($path, substr($content, 3));
    echo "BOM removed from {$path}\n";
} else {
    echo "No BOM in {$path}\n";
}
