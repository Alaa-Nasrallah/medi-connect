<?php
include 'includes/config.php';

$result = mysqli_query($conn, "SELECT user_id, user_password FROM users");

while($user = mysqli_fetch_assoc($result)) {
    $hashed = password_hash($user['user_password'], PASSWORD_DEFAULT);
    $id = $user['user_id'];
    mysqli_query($conn, "UPDATE users SET user_password = '$hashed' WHERE user_id = $id");
}

echo "✅ Done! All passwords updated.";
?>