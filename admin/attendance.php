<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

$rootPath = dirname(__DIR__);

require_once $rootPath . '/admin/db_connect.php';
require_once $rootPath . '/includes/header.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
if ($_SESSION['role'] !== 'Admin') {
    header("Location: ../employee/dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'];
    $status = $_POST['status'];
    $date = $_POST['date'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];

    $stmt = $conn->prepare("INSERT INTO attendance (employee_id, attendance_date, status, check_in, check_out)
                            VALUES (?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE status=?, check_in=?, check_out=?");

    $stmt->bind_param("isssssss", $employee_id, $date, $status, $check_in, $check_out, $status, $check_in, $check_out);

    if ($stmt->execute()) {
        $message = "Attendance saved successfully.";
    } else {
        $message = "Error: " . $stmt->error;
    }
    $stmt->close();
}

$employees = $conn->query("SELECT id, first_name, last_name FROM employees ORDER BY first_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Mark Attendance - PayrollMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        /* Reset and basics */
        body, html {
            margin: 0; padding: 0; font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
            height: 100vh;
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        /* Sidebar */
        .sidebar {
            width: 220px;
            background: #222;
            color: #fff;
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            padding-top: 60px;
            box-sizing: border-box;
            overflow-y: auto;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar ul li {
            margin: 0;
        }
        .sidebar ul li a {
            display: block;
            padding: 15px 20px;
            color: #ddd;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.3s, color 0.3s;
        }
        .sidebar ul li a:hover,
        .sidebar ul li a.active {
            background: #444;
            color: #fff;
        }
        .sidebar ul li a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Main content */
        main.main-content {
            margin-left: 220px; /* Width of sidebar */
            padding: 30px;
            flex-grow: 1;
            background: #f4f6f9;
        }
        .container {
            max-width: 600px;
            background: #fff;
            padding: 25px 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgb(0 0 0 / 0.1);
        }
        h2 {
            margin-bottom: 20px;
            font-weight: 600;
            color: #333;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #555;
        }
        input[type="date"],
        input[type="time"],
        select {
            width: 100%;
            padding: 8px 10px;
            font-size: 15px;
            border-radius: 4px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input[type="date"]:focus,
        input[type="time"]:focus,
        select:focus {
            border-color: #007bff;
            outline: none;
        }
        button.btn-primary {
            background-color: #007bff;
            border: none;
            color: #fff;
            padding: 10px 18px;
            font-size: 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        button.btn-primary:hover {
            background-color: #0069d9;
        }
        .alert {
            padding: 12px 20px;
            background: #d1ecf1;
            color: #0c5460;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #bee5eb;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <ul>
                <nav class="sidebar">
    <ul>
        <li><a href="/Payroll MS/admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
        <li><a href="/Payroll MS/admin/employees.php"><i class="fas fa-users"></i> Employees</a></li>
        <li><a href="/Payroll MS/admin/attendance.php" class="active"><i class="fas fa-calendar-check"></i> Attendance</a></li>
        <li><a href="/Payroll MS/admin/payroll.php"><i class="fas fa-money-check-alt"></i> Payroll</a></li>
        <li><a href="/Payroll MS/admin/leaves.php"><i class="fas fa-file-alt"></i> Leaves</a></li>
        <li><a href="/Payroll MS/admin/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</nav>

            </ul>
        </nav>

        <!-- Main content -->
        <main class="main-content">
            <div class="container">
                <h2>Mark Attendance</h2>

                <?php if (isset($message)): ?>
                    <div class="alert"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <form method="post" action="">
                    <div class="form-group">
                        <label for="employee_id">Employee</label>
                        <select name="employee_id" id="employee_id" class="form-control" required>
                            <option value="">Select Employee</option>
                            <?php while ($emp = $employees->fetch_assoc()): ?>
                                <option value="<?= (int)$emp['id'] ?>">
                                    <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="date">Date</label>
                        <input type="date" id="date" name="date" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control" required>
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                            <option value="Leave">Leave</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="check_in">Check-In Time</label>
                        <input type="time" id="check_in" name="check_in" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="check_out">Check-Out Time</label>
                        <input type="time" id="check_out" name="check_out" class="form-control">
                    </div>

                    <button type="submit" class="btn-primary">Save Attendance</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
