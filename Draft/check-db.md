<?php
$conn = @mysqli_connect('localhost', 'root', '', 'medi_connect');
if ($conn) {
    echo "Database connection OK\n";
    $result = mysqli_query($conn, "SHOW TABLES");
    if ($result) {
        echo "Tables found: " . mysqli_num_rows($result) . "\n";
    }
    mysqli_close($conn);
} else {
    echo "Database connection FAILED: " . mysqli_connect_error() . "\n";
}
?>
