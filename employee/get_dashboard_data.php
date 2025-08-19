<?php
require_once '../includes/config.php';

// Security check: ensure user is logged in and is an Employee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

// Fetch employee details
$stmt = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    http_response_code(404);
    echo json_encode(['error' => 'Employee not found']);
    exit();
}

$employee_id = $employee['id'];
$month = date('m');
$year = date('Y');

// Present days this month
$query = "SELECT COUNT(*) as total FROM attendance 
          WHERE employee_id = ? AND MONTH(attendance_date) = ? 
          AND YEAR(attendance_date) = ? AND status = 'Present'";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $employee_id, $month, $year);
$stmt->execute();
$present_days = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Leave days this month
$query = "SELECT COUNT(*) as total FROM attendance 
          WHERE employee_id = ? AND MONTH(attendance_date) = ? 
          AND YEAR(attendance_date) = ? AND status = 'Leave'";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $employee_id, $month, $year);
$stmt->execute();
$leave_days = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Recent leave requests
$query = "SELECT l.*, lt.name as leave_type 
          FROM leaves l
          JOIN leave_types lt ON l.leave_type_id = lt.id
          WHERE l.employee_id = ? 
          ORDER BY l.applied_on DESC 
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();

$recent_leaves = [];
while ($leave = $result->fetch_assoc()) {
    $recent_leaves[] = [
        'leave_type' => $leave['leave_type'],
        'status' => $leave['status'],
        'start_date' => $leave['start_date'],
        'end_date' => $leave['end_date']
    ];
}
$stmt->close();

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'present_days' => $present_days,
    'leave_days' => $leave_days,
    'recent_leaves' => $recent_leaves
]); 