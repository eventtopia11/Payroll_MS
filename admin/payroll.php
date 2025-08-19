<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

$active_page = 'payroll'; // highlights the current page in sidebar
require_once '../includes/header.php';
require_once 'includes/sidebar.php';

// Handle payroll generation
$generate_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_payroll'])) {
    $employee_id = (int)$_POST['employee_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    // Fetch employee salary and components
    $stmt = $conn->prepare("SELECT basic_salary FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $emp_result = $stmt->get_result();

    if ($emp_result->num_rows === 0) {
        $generate_error = "Employee not found.";
    } else {
        $emp = $emp_result->fetch_assoc();
        $basic_salary = $emp['basic_salary'];

        // Calculate allowances
        $stmt = $conn->prepare("SELECT amount FROM salary_components WHERE employee_id = ? AND type = 'allowance'");
        $stmt->bind_param("i", $employee_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $total_allowances = 0;
        while ($row = $res->fetch_assoc()) {
            $total_allowances += $row['amount'];
        }

        // Calculate deductions
        $stmt = $conn->prepare("SELECT amount FROM salary_components WHERE employee_id = ? AND type = 'deduction'");
        $stmt->bind_param("i", $employee_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $total_deductions = 0;
        while ($row = $res->fetch_assoc()) {
            $total_deductions += $row['amount'];
        }

        // Calculate net salary
        $net_salary = $basic_salary + $total_allowances - $total_deductions;

        // Insert into payroll
        $stmt = $conn->prepare("INSERT INTO payroll (employee_id, basic_salary, total_allowances, total_deductions, net_salary, pay_period_start, pay_period_end, generated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("idddsss", $employee_id, $basic_salary, $total_allowances, $total_deductions, $net_salary, $start_date, $end_date);

        if (!$stmt->execute()) {
            $generate_error = "Error generating payroll: " . $stmt->error;
        }
    }
}

// Fetch all payrolls
$payrolls = [];
$sql = "SELECT p.*, e.first_name, e.last_name FROM payroll p JOIN employees e ON p.employee_id = e.id ORDER BY p.id DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $payrolls[] = $row;
    }
}
?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4 pt-4">
    <h2 class="mb-4">Generate Payroll</h2>

    <?php if ($generate_error): ?>
        <div class="alert alert-danger"><?php echo $generate_error; ?></div>
    <?php endif; ?>

    <form method="post" class="row g-3 mb-5">
        <div class="col-md-4">
            <label for="employee_id" class="form-label">Employee ID</label>
            <input type="number" name="employee_id" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label for="start_date" class="form-label">Start Date</label>
            <input type="date" name="start_date" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label for="end_date" class="form-label">End Date</label>
            <input type="date" name="end_date" class="form-control" required>
        </div>
        <div class="col-12">
            <button type="submit" name="generate_payroll" class="btn btn-primary">Generate</button>
        </div>
    </form>

    <h3>Recent Payrolls</h3>
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Employee ID</th>
                <th>Name</th>
                <th>Period</th>
                <th>Basic Salary</th>
                <th>Allowances</th>
                <th>Deductions</th>
                <th>Net Salary</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($payrolls)): ?>
            <?php foreach ($payrolls as $pay): ?>
                <tr>
                    <td><?php echo $pay['employee_id']; ?></td>
                    <td><?php echo htmlspecialchars($pay['first_name'] . ' ' . $pay['last_name']); ?></td>
                    <td><?php echo $pay['pay_period_start'] . ' to ' . $pay['pay_period_end']; ?></td>
                    <td>$<?php echo number_format($pay['basic_salary'], 2); ?></td>
                    <td>$<?php echo number_format($pay['total_allowances'], 2); ?></td>
                    <td>-$<?php echo number_format($pay['total_deductions'], 2); ?></td>
                    <td><strong>$<?php echo number_format($pay['net_salary'], 2); ?></strong></td>
                    <td>Generated</td>
                    <td>
                        <a href="payslip.php?id=<?php echo $pay['id']; ?>" class="btn btn-sm btn-primary">View</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="9" class="text-center">No payroll records found</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</main>

<?php require_once '../includes/footer.php'; ?>
