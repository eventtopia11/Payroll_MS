<?php
require_once 'includes/config.php';

// The password we want to use
$password = 'admin123';
$username = 'admin';

// Generate hash
$hash = password_hash($password, PASSWORD_DEFAULT);

// Update the password in database
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->bind_param("ss", $hash, $username);
$result = $stmt->execute();

if ($result) {
    echo "Admin password has been reset successfully!\n";
    echo "Username: admin\n";
    echo "Password: admin123\n";
} else {
    echo "Failed to reset password: " . $conn->error . "\n";
}

$stmt->close();
$conn->close();
?> 