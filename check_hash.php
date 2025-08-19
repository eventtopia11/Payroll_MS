<?php
require_once 'includes/config.php';

// The password we want to use
$password = 'admin123';

// Generate hash
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: " . $password . "\n";
echo "Generated Hash: " . $hash . "\n";

// Get current hash from database
$stmt = $conn->prepare("SELECT password FROM users WHERE username = 'admin'");
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

echo "Database Hash: " . $user['password'] . "\n";

// Verify the current database hash
echo "Verification with current hash: " . (password_verify($password, $user['password']) ? "Success" : "Failed") . "\n";

?> 