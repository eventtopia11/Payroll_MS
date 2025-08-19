<?php
// Show all PHP errors (for debugging)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
session_start();

// DEBUG: Uncomment to see session data (remove after confirming login works)
// echo '<pre>Session: ' . print_r($_SESSION, true) . '</pre>'; exit();

// Admin check - adjust session key as per your login logic
if (!isset($_SESSION['role_name']) || $_SESSION['role_name'] !== 'Admin') {
    header("Location: ../employee/dashboard.php");
    exit();
}

// Database connection and headers
require_once __DIR__ . '/../includes/db_connect.php';

// Check database connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

require_once __DIR__ . '/../includes/header.php';

// Set active page for sidebar highlighting
$active_page = 'employees';

// Sidebar (make sure this file exists)
require_once __DIR__ . '/includes/sidebar.php';

// Fetch employees with error handling
$sql = "SELECT id, first_name, last_name, email, phone_number, hire_date, job_title FROM employees ORDER BY first_name, last_name";
$result = $conn->query($sql);
if (!$result) {
    die("SQL Error: " . $conn->error);
}
?>

<!-- Main Content -->
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Manage Employees</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="employee_add.php" class="btn btn-sm btn-success">Add New Employee</a>
        </div>
    </div>

    <!-- Flash Messages -->
    <?php if (!empty($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); ?></div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error_message'])): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_message']); ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <!-- Employee Table -->
    <div class="table-responsive">
        <table class="table table-striped table-sm">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Hire Date</th>
                    <th>Job Title</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['id']); ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['hire_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['job_title']); ?></td>
                            <td>
                                <a href="employee_edit.php?id=<?php echo urlencode($row['id']); ?>" class="btn btn-sm btn-primary">Edit</a>
                                <a href="employee_salary.php?id=<?php echo urlencode($row['id']); ?>" class="btn btn-sm btn-info">Salary</a>
                                <a href="employee_delete.php?id=<?php echo urlencode($row['id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this employee?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No employees found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Footer -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
