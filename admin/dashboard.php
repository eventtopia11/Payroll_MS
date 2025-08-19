<?php
require_once '../includes/config.php';

// Security check: ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Fetch dashboard statistics
$stats = [];

// Total Employees
$query = "SELECT COUNT(*) as total FROM employees WHERE status = 'active'";
$result = $conn->query($query);
$stats['total_employees'] = $result->fetch_assoc()['total'];

// Total Departments
$query = "SELECT COUNT(DISTINCT department) as total FROM employees WHERE department IS NOT NULL";
$result = $conn->query($query);
$stats['total_departments'] = $result->fetch_assoc()['total'];

// Employees on Leave Today
$query = "SELECT COUNT(*) as total FROM attendance
           WHERE status = 'Leave' AND attendance_date = CURDATE()";
$result = $conn->query($query);
$stats['employees_on_leave'] = $result->fetch_assoc()['total'];

// Pending Leave Requests
$query = "SELECT COUNT(*) as total FROM leaves WHERE status = 'Pending'";
$result = $conn->query($query);
$stats['pending_leaves'] = $result->fetch_assoc()['total'];

// Recent Activities
$query = "SELECT l.*, e.first_name, e.last_name, lt.name as leave_type
          FROM leaves l
          JOIN employees e ON l.employee_id = e.id
          JOIN leave_types lt ON l.leave_type_id = lt.id
          WHERE l.status = 'Pending'
          ORDER BY l.applied_on DESC
          LIMIT 5";
$recent_leaves = $conn->query($query);

// Monthly Payroll Summary
$current_month = date('m');
$current_year = date('Y');
$query = "SELECT
            COUNT(*) as total_processed,
            COALESCE(SUM(net_salary), 0) as total_payout
          FROM payroll
          WHERE MONTH(generated_at) = ? AND YEAR(generated_at) = ? AND status = 'Paid'";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $current_month, $current_year);
$stmt->execute();
$payroll_summary = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PayrollMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Admin Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="dashboard-stats">
                <div class="stat-card stat-card-primary">
                    <div class="stat-card-header">
                        <h3 class="stat-card-title">Total Employees</h3>
                        <div class="stat-card-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <h2 class="stat-card-value"><?php echo $stats['total_employees']; ?></h2>
                    <p class="stat-card-description">Active employees</p>
                </div>

                <div class="stat-card stat-card-success">
                    <div class="stat-card-header">
                        <h3 class="stat-card-title">Departments</h3>
                        <div class="stat-card-icon">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <h2 class="stat-card-value"><?php echo $stats['total_departments']; ?></h2>
                    <p class="stat-card-description">Active departments</p>
                </div>

                <div class="stat-card stat-card-warning">
                    <div class="stat-card-header">
                        <h3 class="stat-card-title">On Leave</h3>
                        <div class="stat-card-icon">
                            <i class="fas fa-user-clock"></i>
                        </div>
                    </div>
                    <h2 class="stat-card-value"><?php echo $stats['employees_on_leave']; ?></h2>
                    <p class="stat-card-description">Employees on leave today</p>
                </div>

                <div class="stat-card stat-card-info">
                    <div class="stat-card-header">
                        <h3 class="stat-card-title">Monthly Payroll</h3>
                        <div class="stat-card-icon">
                            <i class="fas fa-money-check-alt"></i>
                        </div>
                    </div>
                    <h2 class="stat-card-value">$<?php echo number_format($payroll_summary['total_payout'], 2); ?></h2>
                    <p class="stat-card-description"><?php echo $payroll_summary['total_processed']; ?> payrolls processed</p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-buttons">
                    <a href="employee_add.php" class="action-btn">
                        <i class="fas fa-user-plus"></i>
                        Add Employee
                    </a>
                    <a href="payroll.php" class="action-btn">
                        <i class="fas fa-money-check"></i>
                        Process Payroll
                    </a>
                    <a href="leave_requests.php" class="action-btn">
                        <i class="fas fa-tasks"></i>
                        Manage Leaves
                    </a>
                </div>
            </div>

            <!-- Recent Leave Requests -->
            <div class="recent-activity">
                <div class="activity-header">
                    <h2>Recent Leave Requests</h2>
                    <a href="leave_requests.php" class="btn btn-primary">View All</a>
                </div>
                <div class="activity-list">
                    <?php if ($recent_leaves && $recent_leaves->num_rows > 0): ?>
                        <?php while ($leave = $recent_leaves->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-calendar"></i>
                                </div>
                                <div class="activity-content">
                                    <p class="activity-text">
                                        <?php echo htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']); ?>
                                        requested <?php echo htmlspecialchars($leave['leave_type']); ?> leave
                                    </p>
                                    <p class="activity-time">
                                        From <?php echo date('M d, Y', strtotime($leave['start_date'])); ?>
                                        to <?php echo date('M d, Y', strtotime($leave['end_date'])); ?>
                                    </p>
                                </div>
                                <div class="activity-actions">
                                    <a href="leave_action.php?id=<?php echo $leave['id']; ?>&action=approve"
                                        class="btn btn-success btn-sm">Approve</a>
                                    <a href="leave_action.php?id=<?php echo $leave['id']; ?>&action=reject"
                                        class="btn btn-danger btn-sm">Reject</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-data">No pending leave requests</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Add smooth scroll animation for buttons
        document.querySelectorAll('.btn, .action-btn').forEach(button => {
            button.addEventListener('click', function() {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 100);
            });
        });
    </script>
</body>
</html>
