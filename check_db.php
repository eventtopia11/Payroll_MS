<?php
require_once 'includes/config.php';

echo "Checking database connection and setup...\n\n";

// Check if we can connect
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . "\n");
}
echo "Database connection successful!\n";

// Check if tables exist
$tables = ['roles', 'users'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    echo "\nChecking table '$table': " . ($result->num_rows > 0 ? "EXISTS" : "MISSING") . "\n";
    
    if ($result->num_rows > 0) {
        // Show table structure
        echo "Table structure:\n";
        $structure = $conn->query("DESCRIBE $table");
        while ($row = $structure->fetch_assoc()) {
            echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
        
        // Show table contents
        echo "\nTable contents:\n";
        $contents = $conn->query("SELECT * FROM $table");
        while ($row = $contents->fetch_assoc()) {
            echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
        }
    }
}

$conn->close();
?> 