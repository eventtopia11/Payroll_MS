<?php
require_once '../includes/header.php';

// Security check for admin
if ($_SESSION['role_name'] !== 'Admin') {
    header("Location: ../employee/dashboard.php");
    exit();
}

$error_message = '';
$success_message = '';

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
    
    // User account details
    $username = $_POST['username'];
    $password = $_POST['password'];

    // --- Validation (simplified for brevity) ---
    if (empty($first_name) || empty($last_name) || empty($email) || empty($hire_date) || empty($username) || empty($password)) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Use a transaction to ensure both inserts succeed or fail together
        $conn->begin_transaction();
        
        try {
            // 1. Insert into employees table
            $stmt_employee = $conn->prepare("INSERT INTO employees (first_name, last_name, email, phone_number, hire_date, job_title, department, basic_salary) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_employee->bind_param("sssssssd", $first_name, $last_name, $email, $phone_number, $hire_date, $job_title, $department, $basic_salary);
            $stmt_employee->execute();
            $employee_id = $conn->insert_id;

            // 2. Hash password and insert into users table
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $employee_role_id = 2; // 'Employee' role
            $stmt_user = $conn->prepare("INSERT INTO users (username, password, role_id, employee_id) VALUES (?, ?, ?, ?)");
            $stmt_user->bind_param("ssii", $username, $hashed_password, $employee_role_id, $employee_id);
            $stmt_user->execute();
            $user_id = $conn->insert_id;

            // 3. Update the employee record with the new user_id
            $stmt_update_employee = $conn->prepare("UPDATE employees SET user_id = ? WHERE id = ?");
            $stmt_update_employee->bind_param("ii", $user_id, $employee_id);
            $stmt_update_employee->execute();

            // If all queries were successful, commit the transaction
            $conn->commit();
            
            $success_message = "Employee and user account created successfully! Redirecting...";
            header("refresh:2;url=employees.php");

        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            $error_message = "Error creating employee: " . $exception->getMessage();
        }
    }
}
$active_page = 'employees';
require_once 'includes/sidebar.php';
?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Add New Employee</h1>
    </div>

    <?php if(!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if(!empty($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <form action="employee_add.php" method="POST">
        <div class="card">
            <div class="card-header">Employee Details</div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="first_name">First Name*</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="last_name">Last Name*</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email">Email*</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="phone_number">Phone Number</label>
                        <input type="text" class="form-control" id="phone_number" name="phone_number">
                    </div>
                </div>
                 <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="hire_date">Hire Date*</label>
                        <input type="date" class="form-control" id="hire_date" name="hire_date" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="job_title">Job Title</label>
                        <input type="text" class="form-control" id="job_title" name="job_title">
                    </div>
                </div>
                 <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="department">Department</label>
                        <input type="text" class="form-control" id="department" name="department">
                    </div>
                    <div class="form-group col-md-6">
                        <label for="basic_salary">Basic Salary*</label>
                        <input type="number" step="0.01" class="form-control" id="basic_salary" name="basic_salary" required>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">Login Account Details</div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="username">Username*</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="password">Password*</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary mt-3">Create Employee</button>
        <a href="employees.php" class="btn btn-secondary mt-3">Cancel</a>
    </form>
</main>

<?php
require_once '../includes/footer.php';
?> 