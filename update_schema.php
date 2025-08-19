<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';

echo "Starting schema update...<br>";

// Add leave balance columns to employees table
$sql = "ALTER TABLE employees 
        ADD COLUMN annual_leave_balance INT DEFAULT 20,
        ADD COLUMN sick_leave_balance INT DEFAULT 14,
        ADD COLUMN unpaid_leave_balance INT DEFAULT 60";

try {
    if ($conn->query($sql)) {
        echo "Successfully added leave balance columns<br>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    
    // Check if columns exist
    $check_sql = "DESCRIBE employees";
    $result = $conn->query($check_sql);
    echo "Current columns in employees table:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . "<br>";
    }
}

echo "Schema update completed.<br>";
?> 