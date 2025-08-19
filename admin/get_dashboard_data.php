<?php
require_once '../includes/config.php';

// Security check: ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

$data = [];

// Total Employees
$query = "SELECT COUNT(*) as total FROM employees WHERE status = 'active'";
$result = $conn->query($query);
$data['total_employees'] = $result->fetch_assoc()['total'];

// Total Departments
$query = "SELECT COUNT(DISTINCT department) as total FROM employees WHERE department IS NOT NULL";
$result = $conn->query($query);
$data['total_departments'] = $result->fetch_assoc()['total'];

// Employees on Leave Today
$query = "SELECT COUNT(*) as total FROM attendance 
          WHERE status = 'Leave' AND attendance_date = CURDATE()";
$result = $conn->query($query);
$data['employees_on_leave'] = $result->fetch_assoc()['total'];

// Pending Leave Requests
$query = "SELECT COUNT(*) as total FROM leaves WHERE status = 'Pending'";
$result = $conn->query($query);
$data['pending_leaves'] = $result->fetch_assoc()['total'];

// Monthly Payroll Summary
$current_month = date('m');
$current_year = date('Y');
$query = "SELECT 
            COUNT(*) as total_processed,
            SUM(net_salary) as total_payout
          FROM payroll
          WHERE MONTH(pay_date) = ? AND YEAR(pay_date) = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $current_month, $current_year);
$stmt->execute();
$data['payroll_summary'] = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Return JSON response
header('Content-Type: application/json');
echo json_encode($data); 