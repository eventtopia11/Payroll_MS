<?php
session_start();
require_once '../includes/config.php';

$success_message = '';
$error_message = '';

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Handle POST form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (password_verify($current_password, $user['password'])) {
            if ($new_password === $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                $stmt->execute();
                $success_message = "Password updated successfully.";
            } else {
                $error_message = "New passwords do not match.";
            }
        } else {
            $error_message = "Current password is incorrect.";
        }
    }

    if (isset($_POST['update_company'])) {
        $settings = [
            'company_name' => $_POST['company_name'],
            'company_address' => $_POST['company_address'],
            'company_phone' => $_POST['company_phone'],
            'company_email' => $_POST['company_email'],
            'tax_rate' => $_POST['tax_rate'],
            'leave_days' => $_POST['leave_days']
        ];

        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->bind_param("sss", $key, $value, $value);
            $stmt->execute();
        }

        $success_message = "Company settings updated successfully.";
    }
}

// Fetch current settings
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PayrollMS | System Settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar-desktop {
            width: 250px;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            background: #343a40;
            color: #fff;
            padding-top: 20px;
        }
        .sidebar-desktop a {
            color: #fff;
            display: block;
            padding: 15px 20px;
            text-decoration: none;
        }
        .sidebar-desktop a:hover,
        .sidebar-desktop a.active {
            background-color: #495057;
        }
        .content {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }
        @media (max-width: 767.98px) {
            .sidebar-desktop {
                display: none;
            }
            .content {
                margin-left: 0;
                padding-top: 80px;
            }
        }
    </style>
</head>
<body>

<!-- Mobile Navbar
<nav class="navbar navbar-dark bg-dark d-md-none fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">PayrollMS</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
            <span class="navbar-toggler-icon"></span>
        </button>
    </div>
</nav> -->

<!-- Offcanvas Sidebar -->
<div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title">PayrollMS</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="list-group list-group-flush">
            <a href="#" class="list-group-item bg-dark text-white"><i class="fas fa-home me-2"></i>Dashboard</a>
            <a href="#" class="list-group-item bg-dark text-white"><i class="fas fa-users me-2"></i>Employees</a>
            <a href="#" class="list-group-item bg-dark text-white"><i class="fas fa-calendar-check me-2"></i>Attendance</a>
            <a href="#" class="list-group-item bg-dark text-white"><i class="fas fa-plane me-2"></i>Leave</a>
            <a href="#" class="list-group-item bg-dark text-white"><i class="fas fa-money-check-alt me-2"></i>Payroll</a>
            <a href="#" class="list-group-item bg-dark text-white"><i class="fas fa-cog me-2"></i>Settings</a>
            <a href="#" class="list-group-item bg-dark text-white"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
        </div>
    </div>
</div>

<!-- Desktop Sidebar -->
<div class="sidebar-desktop d-none d-md-block">
    <h4 class="text-center mb-4">PayrollMS</h4>
    <a href="dashboard.php"><i class="fas fa-home me-2"></i>Dashboard</a>
    <a href="employees.php"><i class="fas fa-users me-2"></i>Employees</a>
    <a href="attendance.php"><i class="fas fa-calendar-check me-2"></i>Attendance</a>
    <a href="leave_requests.php"><i class="fas fa-plane me-2"></i>Leave</a>
    <a href="payroll.php"><i class="fas fa-money-check-alt me-2"></i>Payroll</a>
    <!-- <a href="reports.php"><i class="fas fa-chart-line me-2"></i>Reports</a> -->
    <a href="settings.php" class="active"><i class="fas fa-cog me-2"></i>Settings</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
</div>


<!-- Main Content -->
<div class="content">
    <h2>System Settings</h2>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="row">
        <!-- Company Settings -->
        <div class="col-md-6">
            <form method="POST" class="card mb-4">
                <div class="card-header"><strong>Company Info</strong></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="company_name" class="form-label">Name</label>
                        <input type="text" name="company_name" class="form-control" required value="<?php echo htmlspecialchars($settings['company_name'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <input type="text" name="company_address" class="form-control" value="<?php echo htmlspecialchars($settings['company_address'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="company_phone" class="form-control" value="<?php echo htmlspecialchars($settings['company_phone'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="company_email" class="form-control" value="<?php echo htmlspecialchars($settings['company_email'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tax Rate (%)</label>
                        <input type="number" step="0.01" name="tax_rate" class="form-control" value="<?php echo htmlspecialchars($settings['tax_rate'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Leave Days</label>
                        <input type="number" name="leave_days" class="form-control" value="<?php echo htmlspecialchars($settings['leave_days'] ?? ''); ?>">
                    </div>
                    <button name="update_company" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
                </div>
            </form>
        </div>

        <!-- Password Change & System Info -->
        <div class="col-md-6">
            <form method="POST" class="card mb-4" id="passwordForm">
                <div class="card-header"><strong>Change Password</strong></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                    </div>
                    <button name="update_password" class="btn btn-warning"><i class="fas fa-key"></i> Change Password</button>
                </div>
            </form>

            <div class="card">
                <div class="card-header"><strong>System Info</strong></div>
                <div class="card-body">
                    <ul class="list-group">
                        <li class="list-group-item"><strong>PHP:</strong> <?php echo phpversion(); ?></li>
                        <li class="list-group-item"><strong>MySQL:</strong> <?php echo $conn->server_info; ?></li>
                        <li class="list-group-item"><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE']; ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    if (newPass !== confirmPass) {
        e.preventDefault();
        alert('Passwords do not match!');
    } else if (newPass.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long.');
    }
});
</script>
</body>
</html>
