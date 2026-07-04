<?php
include 'includes/config.php';
$hash = password_hash('123456', PASSWORD_DEFAULT);
mysqli_query($conn, "UPDATE users SET user_password = '$hash' WHERE email = 'fatima.moussawe@gmail.com'");
echo "Done! Password updated to 123456";
?>