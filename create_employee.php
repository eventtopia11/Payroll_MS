<?php
require_once 'includes/config.php';

// Employee details
$username = 'employee1';
$password = 'employee123';
$first_name = 'John';
$last_name = 'Doe';
$email = 'john.doe@example.com';
$phone = '1234567890';
$hire_date = date('Y-m-d');
$job_title = 'Software Developer';
$department = 'IT';
$basic_salary = 50000.00;

// Start transaction
$conn->begin_transaction();

try {
    // Create user account
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, password, role_id) VALUES (?, ?, 2)");
    $stmt->bind_param("ss", $username, $password_hash);
    $stmt->execute();
    $user_id = $conn->insert_id;
    
    // Create employee record
    $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, email, phone_number, hire_date, job_title, department, basic_salary, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssdi", $first_name, $last_name, $email, $phone, $hire_date, $job_title, $department, $basic_salary, $user_id);
    $stmt->execute();
    $employee_id = $conn->insert_id;
    
    // Update user with employee_id
    $stmt = $conn->prepare("UPDATE users SET employee_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $employee_id, $user_id);
    $stmt->execute();
    
    // Commit transaction
    $conn->commit();
    
    echo "Test employee account created successfully!\n";
    echo "\nEmployee login credentials:\n";
    echo "Username: " . $username . "\n";
    echo "Password: " . $password . "\n";
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    echo "Error creating employee account: " . $e->getMessage() . "\n";
}

$conn->close();
?> 