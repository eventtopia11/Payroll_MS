<?php
require_once 'includes/config.php';

echo "Adding last_login column to users table...\n";

// Add last_login column
$sql = "ALTER TABLE users 
        ADD COLUMN last_login TIMESTAMP NULL DEFAULT NULL";

if ($conn->query($sql)) {
    echo "Successfully added last_login column\n";
} else {
    echo "Error adding last_login column: " . $conn->error . "\n";
}

$conn->close();
?> 