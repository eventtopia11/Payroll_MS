<?php
// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Load configuration (database + session)
require_once '../includes/config.php';

// Load layout header (includes <head>, opening <body>)
require_once '../includes/header.php';

// Redirect if user is not logged in or not an Employee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

// Check DB connection
if (!isset($conn) || !$conn) {
    die("Error: Database connection not established.");
}

// Get employee ID for current user
$user_id = $_SESSION['user_id'];
$stmt_emp = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt_emp->bind_param("i", $user_id);
$stmt_emp->execute();
$result_emp = $stmt_emp->get_result();

if ($result_emp->num_rows === 0) {
    die("Error: Employee record not found.");
}

$employee_id = $result_emp->fetch_assoc()['id'];

// Get payroll history
$stmt_payroll = $conn->prepare("
    SELECT id, pay_period_start, pay_period_end, net_salary, status 
    FROM payroll 
    WHERE employee_id = ? 
    ORDER BY pay_period_start DESC
");
$stmt_payroll->bind_param("i", $employee_id);
$stmt_payroll->execute();
$payrolls = $stmt_payroll->get_result();

// For sidebar highlighting
$active_page = 'payslips';
require_once 'includes/sidebar.php';
?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">My Payslip History</h1>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="thead-dark">
                <tr>
                    <th>Pay Period</th>
                    <th>Net Salary</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($payrolls->num_rows > 0): ?>
                    <?php while($payroll = $payrolls->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date("F Y", strtotime($payroll['pay_period_start'])); ?></td>
                            <td><strong>$<?php echo number_format($payroll['net_salary'], 2); ?></strong></td>
                            <td>
                                <span class="badge 
                                    <?php 
                                        echo $payroll['status'] === 'Approved' ? 'badge-success' : 
                                            ($payroll['status'] === 'Pending' ? 'badge-warning' : 'badge-secondary'); 
                                    ?>">
                                    <?php echo htmlspecialchars($payroll['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="view_payslip.php?id=<?php echo $payroll['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="download_payslip.php?id=<?php echo $payroll['id']; ?>" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-download"></i> PDF
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">No payslip history found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?>
