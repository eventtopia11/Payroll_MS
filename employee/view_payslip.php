<?php
require_once '../includes/config.php';
require_once '../includes/header.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Redirect if not logged in or not an employee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

$payslip_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($payslip_id <= 0) {
    die("Invalid payslip ID.");
}

$user_id = $_SESSION['user_id'];
$stmt_emp = $conn->prepare("SELECT id, first_name, last_name FROM employees WHERE user_id = ?");
$stmt_emp->bind_param("i", $user_id);
$stmt_emp->execute();
$emp_result = $stmt_emp->get_result();
if ($emp_result->num_rows === 0) {
    die("Employee record not found.");
}
$employee_data = $emp_result->fetch_assoc();
$employee_id = $employee_data['id'];

// Set session username for header
$_SESSION['username'] = $employee_data['first_name'] . ' ' . $employee_data['last_name'];

$stmt = $conn->prepare("
    SELECT p.*, e.first_name, e.last_name, e.id AS emp_id, e.department, e.job_title
    FROM payroll p
    JOIN employees e ON p.employee_id = e.id
    WHERE p.id = ? AND p.employee_id = ?
");
$stmt->bind_param("ii", $payslip_id, $employee_id);
$stmt->execute();
$payslip_result = $stmt->get_result();
$payslip = $payslip_result->fetch_assoc();

if (!$payslip) {
    header("Location: payslips.php");
    exit();
}

$active_page = 'payslips';
require_once 'includes/sidebar.php';
?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
    <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Payslip Details</h1>
        <a href="download_payslip.php?id=<?php echo $payslip_id; ?>" class="btn btn-primary">
            <i class="fas fa-download"></i> Download PDF
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h4 class="mb-0">Pay Period: <?php echo date('F Y', strtotime($payslip['pay_period_start'])); ?></h4>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <h5>Employee Info</h5>
                    <table class="table table-sm">
                        <tr><th>ID:</th><td><?php echo htmlspecialchars($payslip['emp_id']); ?></td></tr>
                        <tr><th>Name:</th><td><?php echo htmlspecialchars($payslip['first_name'] . ' ' . $payslip['last_name']); ?></td></tr>
                        <tr><th>Department:</th><td><?php echo htmlspecialchars($payslip['department']); ?></td></tr>
                        <tr><th>Position:</th><td><?php echo htmlspecialchars($payslip['job_title']); ?></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5>Pay Period</h5>
                    <table class="table table-sm">
                        <tr><th>Start:</th><td><?php echo date('d M Y', strtotime($payslip['pay_period_start'])); ?></td></tr>
                        <tr><th>End:</th><td><?php echo date('d M Y', strtotime($payslip['pay_period_end'])); ?></td></tr>
                        <tr><th>Paid On:</th>
                            <td>
                                <?php
                                echo isset($payslip['payment_date']) && $payslip['payment_date']
                                    ? date('d M Y', strtotime($payslip['payment_date']))
                                    : 'Not Paid';
                                ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <h5>Earnings</h5>
                    <table class="table table-bordered">
                        <tr><th>Basic:</th><td class="text-right">$<?php echo number_format($payslip['basic_salary'] ?? 0, 2); ?></td></tr>
                        <tr><th>Overtime:</th><td class="text-right">$<?php echo number_format($payslip['overtime_pay'] ?? 0, 2); ?></td></tr>
                        <tr><th>Bonus:</th><td class="text-right">$<?php echo number_format($payslip['bonus'] ?? 0, 2); ?></td></tr>
                        <tr><th>Allowances:</th><td class="text-right">$<?php echo number_format($payslip['allowances'] ?? 0, 2); ?></td></tr>
                        <tr class="table-success"><th>Gross:</th><td class="text-right"><strong>$<?php echo number_format($payslip['gross_salary'] ?? 0, 2); ?></strong></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5>Deductions</h5>
                    <table class="table table-bordered">
                        <tr><th>Tax:</th><td class="text-right">$<?php echo number_format($payslip['tax'] ?? 0, 2); ?></td></tr>
                        <tr><th>Insurance:</th><td class="text-right">$<?php echo number_format($payslip['insurance'] ?? 0, 2); ?></td></tr>
                        <tr><th>Other:</th><td class="text-right">$<?php echo number_format($payslip['other_deductions'] ?? 0, 2); ?></td></tr>
                        <tr class="table-danger"><th>Total:</th><td class="text-right"><strong>$<?php echo number_format($payslip['total_deductions'] ?? 0, 2); ?></strong></td></tr>
                    </table>
                </div>
            </div>

            <div class="mt-4">
                <table class="table table-bordered">
                    <tr class="table-primary">
                        <th class="h4">Net Salary</th>
                        <td class="text-right h4"><strong>$<?php echo number_format($payslip['net_salary'] ?? 0, 2); ?></strong></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?>
