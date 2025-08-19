<?php
session_start();
require_once '../includes/config.php';

// Security check: ensure user is an Employee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get employee ID
$stmt_emp = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt_emp->bind_param("i", $user_id);
$stmt_emp->execute();
$result_emp = $stmt_emp->get_result();
if ($result_emp->num_rows === 0) {
    die("Error: Employee not found.");
}
$employee_id = $result_emp->fetch_assoc()['id'];

// Get payslip ID from URL
$payslip_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch payslip details
$stmt = $conn->prepare("
    SELECT p.*, e.first_name, e.last_name, e.id AS emp_id, e.department, e.job_title
    FROM payroll p
    JOIN employees e ON p.employee_id = e.id
    WHERE p.id = ? AND p.employee_id = ?
");
$stmt->bind_param("ii", $payslip_id, $employee_id);
$stmt->execute();
$payslip = $stmt->get_result()->fetch_assoc();

if (!$payslip) {
    die("Error: Payslip not found or unauthorized.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payslip - <?= date('F Y', strtotime($payslip['pay_period_start'])) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        h1, h2 { text-align: center; }
        table { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        td, th { padding: 8px; border: 1px solid #ddd; }
        .section-title { margin-top: 30px; font-size: 18px; font-weight: bold; }
        .right { text-align: right; }
        .print-btn { margin-bottom: 20px; }
    </style>
</head>
<body>

<button onclick="window.print()" class="print-btn">🖨️ Print Payslip</button>

<h1>Payroll Management System</h1>
<h2>Payslip - <?= date('F Y', strtotime($payslip['pay_period_start'])) ?></h2>

<div class="section-title">Employee Information</div>
<table>
    <tr><th>Employee ID</th><td><?= htmlspecialchars($payslip['emp_id']) ?></td></tr>
    <tr><th>Name</th><td><?= htmlspecialchars($payslip['first_name'] . ' ' . $payslip['last_name']) ?></td></tr>
    <tr><th>Department</th><td><?= htmlspecialchars($payslip['department']) ?></td></tr>
    <tr><th>Position</th><td><?= htmlspecialchars($payslip['job_title']) ?></td></tr>
</table>

<div class="section-title">Pay Period</div>
<table>
    <tr><th>Start</th><td><?= date('d M Y', strtotime($payslip['pay_period_start'])) ?></td></tr>
    <tr><th>End</th><td><?= date('d M Y', strtotime($payslip['pay_period_end'])) ?></td></tr>
    <tr><th>Payment Date</th><td><?= !empty($payslip['payment_date']) ? date('d M Y', strtotime($payslip['payment_date'])) : 'N/A' ?></td></tr>
</table>

<div class="section-title">Earnings</div>
<table>
    <tr><th>Basic Salary</th><td class="right">$<?= number_format((float)($payslip['basic_salary']), 2) ?></td></tr>
    <tr><th>Overtime</th><td class="right">$<?= number_format((float)($payslip['overtime_pay'] ?? 0), 2) ?></td></tr>
    <tr><th>Bonus</th><td class="right">$<?= number_format((float)($payslip['bonus'] ?? 0), 2) ?></td></tr>
    <tr><th>Allowances</th><td class="right">$<?= number_format((float)($payslip['allowances'] ?? 0), 2) ?></td></tr>
    <tr><th><strong>Gross Salary</strong></th><td class="right"><strong>$<?= number_format((float)($payslip['gross_salary'] ?? 0), 2) ?></strong></td></tr>
</table>

<div class="section-title">Deductions</div>
<table>
    <tr><th>Tax</th><td class="right">$<?= number_format((float)($payslip['tax'] ?? 0), 2) ?></td></tr>
    <tr><th>Insurance</th><td class="right">$<?= number_format((float)($payslip['insurance'] ?? 0), 2) ?></td></tr>
    <tr><th>Other Deductions</th><td class="right">$<?= number_format((float)($payslip['other_deductions'] ?? 0), 2) ?></td></tr>
    <tr><th><strong>Total Deductions</strong></th><td class="right"><strong>$<?= number_format((float)($payslip['total_deductions'] ?? 0), 2) ?></strong></td></tr>
</table>

<div class="section-title">Net Salary</div>
<table>
    <tr><th><strong>Net Salary</strong></th><td class="right"><strong>$<?= number_format((float)($payslip['net_salary'] ?? 0), 2) ?></strong></td></tr>
</table>

</body>
</html>
