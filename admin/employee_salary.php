<?php
$active_page = 'employees';
require_once '../includes/header.php';
require_once 'includes/sidebar.php';

// Security check and get employee ID
if ($_SESSION['role_name'] !== 'Admin') {
    header("Location: ../employee/dashboard.php");
    exit();
}
$employee_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($employee_id <= 0) {
    header("Location: employees.php");
    exit();
}

$message = '';

// Handle adding a new salary component
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_component'])) {
    $component_name = $_POST['component_name'];
    $type = $_POST['type'];
    $amount = $_POST['amount'];

    if (!empty($component_name) && !empty($type) && is_numeric($amount)) {
        $stmt = $conn->prepare("INSERT INTO salary_components (employee_id, component_name, type, amount) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $employee_id, $component_name, $type, $amount);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">Component added successfully.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error adding component.</div>';
        }
    } else {
        $message = '<div class="alert alert-warning">Please fill all fields correctly.</div>';
    }
}

// Handle deleting a component
if (isset($_GET['delete'])) {
    $component_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM salary_components WHERE id = ? AND employee_id = ?");
    $stmt->bind_param("ii", $component_id, $employee_id);
    if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Component deleted successfully.</div>';
    } else {
        $message = '<div class="alert alert-danger">Error deleting component.</div>';
    }
}


// Fetch employee details
$stmt_emp = $conn->prepare("SELECT first_name, last_name, basic_salary FROM employees WHERE id = ?");
$stmt_emp->bind_param("i", $employee_id);
$stmt_emp->execute();
$employee_result = $stmt_emp->get_result();
if ($employee_result->num_rows == 0) {
    header("Location: employees.php");
    exit();
}
$employee = $employee_result->fetch_assoc();

// Fetch salary components
$stmt_comp = $conn->prepare("SELECT id, component_name, type, amount FROM salary_components WHERE employee_id = ?");
$stmt_comp->bind_param("i", $employee_id);
$stmt_comp->execute();
$components_result = $stmt_comp->get_result();
$allowances = [];
$deductions = [];
while ($row = $components_result->fetch_assoc()) {
    if ($row['type'] == 'allowance') {
        $allowances[] = $row;
    } else {
        $deductions[] = $row;
    }
}
?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Manage Salary for <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></h1>
        <a href="employees.php" class="btn btn-secondary">Back to Employees</a>
    </div>

    <?php echo $message; ?>

    <div class="row">
        <!-- Basic Salary Display -->
        <div class="col-md-12 mb-3">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Basic Salary</h5>
                    <h3>$<?php echo number_format($employee['basic_salary'], 2); ?></h3>
                    <small class="text-muted">To change the basic salary, please use the "Edit" employee option.</small>
                </div>
            </div>
        </div>

        <!-- Add Component Form -->
        <div class="col-md-12 mb-3">
            <div class="card">
                <div class="card-header">Add New Salary Component</div>
                <div class="card-body">
                    <form method="POST" action="employee_salary.php?id=<?php echo $employee_id; ?>">
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-5">
                                <label for="component_name">Component Name</label>
                                <input type="text" class="form-control" name="component_name" placeholder="e.g., House Rent Allowance" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="type">Type</label>
                                <select name="type" class="form-control" required>
                                    <option value="allowance">Allowance</option>
                                    <option value="deduction">Deduction</option>
                                </select>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="amount">Amount</label>
                                <input type="number" step="0.01" class="form-control" name="amount" required>
                            </div>
                            <div class="form-group col-md-2">
                                <button type="submit" name="add_component" class="btn btn-primary btn-block">Add</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Allowances List -->
        <div class="col-md-6">
            <h3>Allowances</h3>
            <table class="table table-bordered">
                <thead class="thead-light"><tr><th>Name</th><th>Amount</th><th>Action</th></tr></thead>
                <tbody>
                    <?php if(empty($allowances)): ?>
                        <tr><td colspan="3" class="text-center">No allowances found.</td></tr>
                    <?php else: ?>
                        <?php foreach($allowances as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['component_name']); ?></td>
                                <td>$<?php echo number_format($item['amount'], 2); ?></td>
                                <td><a href="?id=<?php echo $employee_id; ?>&delete=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?');">Delete</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <!-- Deductions List -->
        <div class="col-md-6">
            <h3>Deductions</h3>
            <table class="table table-bordered">
                <thead class="thead-light"><tr><th>Name</th><th>Amount</th><th>Action</th></tr></thead>
                <tbody>
                     <?php if(empty($deductions)): ?>
                        <tr><td colspan="3" class="text-center">No deductions found.</td></tr>
                    <?php else: ?>
                        <?php foreach($deductions as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['component_name']); ?></td>
                                <td>$<?php echo number_format($item['amount'], 2); ?></td>
                                <td><a href="?id=<?php echo $employee_id; ?>&delete=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?');">Delete</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php
require_once '../includes/footer.php';
?> 