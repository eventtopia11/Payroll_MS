<?php
require_once '../includes/config.php'; // For DB connection and session start

// Security check: ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Admin') {
    // Redirect to login or a 'not authorized' page
    header("Location: ../index.php");
    exit();
}

$employee_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($employee_id > 0) {
    // We should also delete the associated user account to keep the database clean.
    // First, get the user_id associated with the employee
    $stmt_get_user = $conn->prepare("SELECT user_id FROM employees WHERE id = ?");
    $stmt_get_user->bind_param("i", $employee_id);
    $stmt_get_user->execute();
    $result = $stmt_get_user->get_result();
    $user_id = null;
    if ($result->num_rows === 1) {
        $user_id = $result->fetch_assoc()['user_id'];
    }
    $stmt_get_user->close();

    // Use a transaction to ensure both deletions are successful
    $conn->begin_transaction();
    try {
        // Delete the employee. ON DELETE CASCADE will handle related data in
        // attendance, leaves, payroll, and salary_components tables.
        $stmt_employee = $conn->prepare("DELETE FROM employees WHERE id = ?");
        $stmt_employee->bind_param("i", $employee_id);
        $stmt_employee->execute();
        $stmt_employee->close();

        // If a user was associated, delete them too.
        if ($user_id) {
            // Note: The foreign key from users to employees is ON DELETE SET NULL.
            // So we must manually delete the user record.
            $stmt_user = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt_user->bind_param("i", $user_id);
            $stmt_user->execute();
            $stmt_user->close();
        }

        $conn->commit();
        // Set a success message in session to display on the employees page
        $_SESSION['success_message'] = "Employee deleted successfully.";

    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        // Set an error message
        $_SESSION['error_message'] = "Error deleting employee: " . $exception->getMessage();
    }
    
} else {
    $_SESSION['error_message'] = "Invalid employee ID.";
}

// Redirect back to the employees list
header("Location: employees.php");
exit();
?> 