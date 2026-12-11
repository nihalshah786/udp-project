<?php

require_once "config/database.php";

$email = "admin@technova.com";
$password = "admin123";

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("
    UPDATE users
    SET password = ?, role = 'admin'
    WHERE email = ?
");

$stmt->bind_param("ss", $hashed_password, $email);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo "<h2>Admin account updated successfully!</h2>";
        echo "<p>Email: admin@technova.com</p>";
        echo "<p>Password: admin123</p>";
    } else {
        echo "User not found. Check the email in the users table.";
    }

} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();

?>