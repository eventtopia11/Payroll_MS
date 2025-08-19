<?php
require_once '../includes/header.php';

// Security check for admin
if ($_SESSION['role_name'] !== 'Admin') {
    header("Location: ../employee/dashboard.php");
    exit();
}

$error_message = '';
$success_message = '';
$employee_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($employee_id <= 0) {
    header("Location: employees.php");
    exit();
}

// Handle form submission for updating
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Employee details
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone_number = $_POST['phone_number'];
    $hire_date = $_POST['hire_date'];
    $job_title = $_POST['job_title'];
    $department = $_POST['department'];
    $basic_salary = $_POST['basic_salary'];

    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($hire_date)) {
        $error_message = "Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("UPDATE employees SET first_name = ?, last_name = ?, email = ?, phone_number = ?, hire_date = ?, job_title = ?, department = ?, basic_salary = ? WHERE id = ?");
        $stmt->bind_param("sssssssdi", $first_name, $last_name, $email, $phone_number, $hire_date, $job_title, $department, $basic_salary, $employee_id);
        
        if ($stmt->execute()) {
            $success_message = "Employee details updated successfully! Redirecting...";
            header("refresh:2;url=employees.php");
        } else {
            $error_message = "Error updating employee: " . $conn->error;
        }
    }
}

// Fetch the current employee's data to populate the form
$stmt = $conn->prepare("SELECT first_name, last_name, email, phone_number, hire_date, job_title, department, basic_salary FROM employees WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 1) {
    $employee = $result->fetch_assoc();
} else {
    // If no employee found, redirect
    header("Location: employees.php");
    exit();
}

$active_page = 'employees';
require_once 'includes/sidebar.php';
?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Edit Employee</h1>
    </div>

    <?php if(!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if(!empty($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <form action="employee_edit.php?id=<?php echo $employee_id; ?>" method="POST">
        <div class="card">
            <div class="card-header">Employee Details</div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="first_name">First Name*</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="last_name">Last Name*</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email">Email*</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($employee['email']); ?>" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="phone_number">Phone Number</label>
                        <input type="text" class="form-control" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($employee['phone_number']); ?>">
                    </div>
                </div>
                 <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="hire_date">Hire Date*</label>
                        <input type="date" class="form-control" id="hire_date" name="hire_date" value="<?php echo htmlspecialchars($employee['hire_date']); ?>" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="job_title">Job Title</label>
                        <input type="text" class="form-control" id="job_title" name="job_title" value="<?php echo htmlspecialchars($employee['job_title']); ?>">
                    </div>
                </div>
                 <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="department">Department</label>
                        <input type="text" class="form-control" id="department" name="department" value="<?php echo htmlspecialchars($employee['department']); ?>">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="basic_salary">Basic Salary*</label>
                        <input type="number" step="0.01" class="form-control" id="basic_salary" name="basic_salary" value="<?php echo htmlspecialchars($employee['basic_salary']); ?>" required>
                    </div>
                </div>
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary mt-3">Update Employee</button>
        <a href="employees.php" class="btn btn-secondary mt-3">Cancel</a>
    </form>
</main>

<?php
require_once '../includes/footer.php';
?> 