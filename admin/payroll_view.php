<?php
$active_page = 'payroll';
require_once '../includes/header.php';
require_once 'includes/sidebar.php';

if ($_SESSION['role_name'] !== 'Admin') {
    header("Location: ../employee/dashboard.php");
    exit();
}

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
if (empty($start_date)) {
    header("Location: payroll.php");
    exit();
}

// Fetch payroll details for the selected period
$sql = "SELECT p.id as payroll_id, e.first_name, e.last_name, p.basic_salary, p.total_allowances, p.total_deductions, p.net_salary, p.status 
        FROM payroll p
        JOIN employees e ON p.employee_id = e.id
        WHERE p.pay_period_start = ?
        ORDER BY e.first_name, e.last_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $start_date);
$stmt->execute();
$payroll_details = $stmt->get_result();

?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Payroll Details for <?php echo date("F Y", strtotime($start_date)); ?></h1>
        <a href="payroll.php" class="btn btn-secondary">Back to Payroll Runs</a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead class="thead-light">
                <tr>
                    <th>Employee</th>
                    <th>Basic Salary</th>
                    <th>Total Allowances</th>
                    <th>Total Deductions</th>
                    <th>Net Salary</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($payroll_details->num_rows > 0): ?>
                    <?php while($row = $payroll_details->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td>$<?php echo number_format($row['basic_salary'], 2); ?></td>
                            <td>$<?php echo number_format($row['total_allowances'], 2); ?></td>
                            <td>$<?php echo number_format($row['total_deductions'], 2); ?></td>
                            <td><strong>$<?php echo number_format($row['net_salary'], 2); ?></strong></td>
                            <td><span class="badge badge-info"><?php echo htmlspecialchars($row['status']); ?></span></td>
                            <td>
                                <a href="payslip.php?id=<?php echo $row['payroll_id']; ?>" class="btn btn-primary btn-sm" target="_blank">View Payslip</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No payroll details found for this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php
require_once '../includes/footer.php';
?> 