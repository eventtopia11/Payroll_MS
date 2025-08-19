<?php
require_once '../includes/config.php';

// --- Security Check ---
// Allow access if user is an Admin OR if the user is an employee viewing their own payslip.
$payroll_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($payroll_id <= 0) { die("Invalid payslip ID."); }

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); // Not logged in
    exit();
}

// Fetch basic payroll info to get employee_id
$stmt = $conn->prepare("SELECT employee_id FROM payroll WHERE id = ?");
$stmt->bind_param("i", $payroll_id);
$stmt->execute();
$result = $stmt->get_result();
if($result->num_rows == 0) { die("Payslip not found."); }
$payslip_employee_id = $result->fetch_assoc()['employee_id'];

// If logged-in user is an Employee, they must match the payslip's employee_id
if ($_SESSION['role_name'] == 'Employee') {
    $stmt_emp_check = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
    $stmt_emp_check->bind_param("i", $_SESSION['user_id']);
    $stmt_emp_check->execute();
    $current_employee_id = $stmt_emp_check->get_result()->fetch_assoc()['id'];
    if ($payslip_employee_id != $current_employee_id) {
        die("Access Denied. You are not authorized to view this payslip.");
    }
}
// Admins can view any payslip, so no further checks needed for them.


// --- Fetch All Data for Payslip ---
$sql = "SELECT p.*, e.first_name, e.last_name, e.job_title, e.department, e.hire_date 
        FROM payroll p JOIN employees e ON p.employee_id = e.id 
        WHERE p.id = ?";
$stmt_main = $conn->prepare($sql);
$stmt_main->bind_param("i", $payroll_id);
$stmt_main->execute();
$payslip = $stmt_main->get_result()->fetch_assoc();

// Fetch components
$allowances = [];
$deductions = [];
$stmt_comp = $conn->prepare("SELECT component_name, type, amount FROM salary_components WHERE employee_id = ?");
$stmt_comp->bind_param("i", $payslip['employee_id']);
$stmt_comp->execute();
$components = $stmt_comp->get_result();
while ($comp = $components->fetch_assoc()) {
    if ($comp['type'] == 'allowance') $allowances[] = $comp;
    else $deductions[] = $comp;
}

// Fetch attendance summary
$att_summary = ['Present' => 0, 'Absent' => 0, 'Leave' => 0];
$stmt_att = $conn->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? GROUP BY status");
$stmt_att->bind_param("iss", $payslip['employee_id'], $payslip['pay_period_start'], $payslip['pay_period_end']);
$stmt_att->execute();
$att_result = $stmt_att->get_result();
while($row = $att_result->fetch_assoc()){
    $att_summary[$row['status']] = $row['count'];
}
$days_in_month = date('t', strtotime($payslip['pay_period_start']));
$per_day_salary = $payslip['basic_salary'] / $days_in_month;
$absence_deduction_amount = $per_day_salary * $att_summary['Absent'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payslip for <?php echo date("F Y", strtotime($payslip['pay_period_start'])); ?></title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { background-color: #eee; }
        .payslip-container { max-width: 800px; margin: 30px auto; background: #fff; padding: 30px; border: 1px solid #ddd; }
        .payslip-header { text-align: center; margin-bottom: 20px; }
        .payslip-header h2 { margin: 0; }
        .payslip-section-title { background-color: #f2f2f2; padding: 5px; font-weight: bold; margin-top: 20px; }
        .summary-table td { font-weight: bold; }
        @media print {
            body { background-color: #fff; }
            .payslip-container { margin: 0; padding: 0; border: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="payslip-container">
        <div class="payslip-header">
            <h2>Your Company Name</h2>
            <p>123 Business Rd, Business City, 12345</p>
            <h4>Payslip for <?php echo date("F Y", strtotime($payslip['pay_period_start'])); ?></h4>
        </div>

        <hr>
        
        <div class="row">
            <div class="col-md-6">
                <strong>Employee:</strong> <?php echo htmlspecialchars($payslip['first_name'] . ' ' . $payslip['last_name']); ?><br>
                <strong>Title:</strong> <?php echo htmlspecialchars($payslip['job_title']); ?><br>
                <strong>Department:</strong> <?php echo htmlspecialchars($payslip['department']); ?>
            </div>
            <div class="col-md-6 text-md-right">
                <strong>Payslip #:</strong> <?php echo $payslip['id']; ?><br>
                <strong>Pay Period:</strong> <?php echo htmlspecialchars($payslip['pay_period_start']) . ' to ' . htmlspecialchars($payslip['pay_period_end']); ?><br>
                <strong>Generated On:</strong> <?php echo date("Y-m-d", strtotime($payslip['generated_at'])); ?>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="payslip-section-title">Earnings</div>
                <table class="table table-sm">
                    <tr><td>Basic Salary</td><td class="text-right">$<?php echo number_format($payslip['basic_salary'], 2); ?></td></tr>
                    <?php foreach($allowances as $item): ?>
                    <tr><td><?php echo htmlspecialchars($item['component_name']); ?></td><td class="text-right">$<?php echo number_format($item['amount'], 2); ?></td></tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <div class="col-md-6">
                <div class="payslip-section-title">Deductions</div>
                 <table class="table table-sm">
                    <?php foreach($deductions as $item): ?>
                    <tr><td><?php echo htmlspecialchars($item['component_name']); ?></td><td class="text-right">-$<?php echo number_format($item['amount'], 2); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if ($absence_deduction_amount > 0): ?>
                    <tr><td>Deduction for Absence</td><td class="text-right">-$<?php echo number_format($absence_deduction_amount, 2); ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-6 offset-md-6">
                <table class="table table-sm summary-table">
                    <tr>
                        <td>Gross Earnings:</td>
                        <td class="text-right">$<?php echo number_format($payslip['basic_salary'] + $payslip['total_allowances'], 2); ?></td>
                    </tr>
                     <tr>
                        <td>Total Deductions:</td>
                        <td class="text-right">-$<?php echo number_format($payslip['total_deductions'], 2); ?></td>
                    </tr>
                    <tr class="bg-light">
                        <td>Net Salary:</td>
                        <td class="text-right">$<?php echo number_format($payslip['net_salary'], 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-6">
                 <div class="payslip-section-title">Attendance Summary</div>
                 <table class="table table-sm">
                    <tr>
                        <td>Present: <strong><?php echo $att_summary['Present']; ?></strong> days</td>
                        <td>Absent: <strong><?php echo $att_summary['Absent']; ?></strong> days</td>
                        <td>On Leave: <strong><?php echo $att_summary['Leave']; ?></strong> days</td>
                    </tr>
                 </table>
            </div>
        </div>

        <div class="text-center mt-4 no-print">
            <button class="btn btn-primary" onclick="window.print();">Print Payslip</button>
            <a href="payroll_view.php?start_date=<?php echo $payslip['pay_period_start']; ?>" class="btn btn-secondary">Back</a>
        </div>
    </div>
</body>
</html> 