<?php
require_once '../includes/config.php';

// Security check: ensure user is logged in and is an Employee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

// Fetch employee details
$stmt = $conn->prepare("SELECT * FROM employees WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch attendance statistics
$month = date('m');
$year = date('Y');
$employee_id = $employee['id'];

// Present days this month
$query = "SELECT COUNT(*) as total FROM attendance 
          WHERE employee_id = ? AND MONTH(attendance_date) = ? 
          AND YEAR(attendance_date) = ? AND status = 'Present'";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $employee_id, $month, $year);
$stmt->execute();
$present_days = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Leave days this month
$query = "SELECT COUNT(*) as total FROM attendance 
          WHERE employee_id = ? AND MONTH(attendance_date) = ? 
          AND YEAR(attendance_date) = ? AND status = 'Leave'";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $employee_id, $month, $year);
$stmt->execute();
$leave_days = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Recent leave requests
$query = "SELECT * FROM leaves 
          WHERE employee_id = ? 
          ORDER BY applied_on DESC 
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$recent_leaves = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - PayrollMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../public/css/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="sidebar-logo">
                    <i class="fas fa-briefcase"></i>
                    <span>PayrollMS</span>
                </a>
            </div>
            <nav class="sidebar-nav">
                <div class="sidebar-nav-item">
                    <a href="dashboard.php" class="sidebar-nav-link active">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="sidebar-nav-item">
                    <a href="my_attendance.php" class="sidebar-nav-link">
                        <i class="fas fa-clock"></i>
                        <span>My Attendance</span>
                    </a>
                </div>
                <div class="sidebar-nav-item">
                    <a href="leave_apply.php" class="sidebar-nav-link">
                        <i class="fas fa-calendar"></i>
                        <span>Apply Leave</span>
                    </a>
                </div>
                <div class="sidebar-nav-item">
                    <a href="leave_status.php" class="sidebar-nav-link">
                        <i class="fas fa-list"></i>
                        <span>Leave Status</span>
                    </a>
                </div>
                <div class="sidebar-nav-item">
                    <a href="payslips.php" class="sidebar-nav-link">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Payslips</span>
                    </a>
                </div>
                <div class="sidebar-nav-item">
                    <a href="../logout.php" class="sidebar-nav-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">My Dashboard</h1>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></span>
                </div>
            </div>

            <!-- Employee Info Card -->
            <div class="employee-info-card stat-card">
                <div class="stat-card-header">
                    <h3 class="stat-card-title">Employee Information</h3>
                    <div class="stat-card-icon">
                        <i class="fas fa-id-card"></i>
                    </div>
                </div>
                <div class="employee-details">
                    <p><strong>Employee ID:</strong> <?php echo htmlspecialchars($employee['id'] ?? ''); ?></p>
                    <p><strong>Department:</strong> <?php echo htmlspecialchars($employee['department'] ?? 'Not Assigned'); ?></p>
                    <p><strong>Job Title:</strong> <?php echo htmlspecialchars($employee['job_title'] ?? 'Not Assigned'); ?></p>
                    <p><strong>Join Date:</strong> <?php echo $employee['hire_date'] ? date('M d, Y', strtotime($employee['hire_date'])) : 'Not Set'; ?></p>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="dashboard-stats">
                <div class="stat-card stat-card-primary">
                    <div class="stat-card-header">
                        <h3 class="stat-card-title">Present Days</h3>
                        <div class="stat-card-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <h2 class="stat-card-value"><?php echo $present_days; ?></h2>
                    <p class="stat-card-description">Days present this month</p>
                </div>

                <div class="stat-card stat-card-warning">
                    <div class="stat-card-header">
                        <h3 class="stat-card-title">Leave Days</h3>
                        <div class="stat-card-icon">
                            <i class="fas fa-calendar-minus"></i>
                        </div>
                    </div>
                    <h2 class="stat-card-value"><?php echo $leave_days; ?></h2>
                    <p class="stat-card-description">Leave days taken this month</p>
                </div>

                <div class="stat-card stat-card-success">
                    <div class="stat-card-header">
                        <h3 class="stat-card-title">Basic Salary</h3>
                        <div class="stat-card-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <h2 class="stat-card-value">$<?php echo number_format($employee['basic_salary'], 2); ?></h2>
                    <p class="stat-card-description">Your base salary</p>
                </div>
            </div>

            <!-- Recent Leave Requests -->
            <div class="recent-activity">
                <div class="activity-header">
                    <h2 class="activity-title">Recent Leave Requests</h2>
                    <a href="leave_apply.php" class="btn btn-primary">Apply Leave</a>
                </div>
                <ul class="activity-list">
                    <?php while ($leave = $recent_leaves->fetch_assoc()): ?>
                        <li class="activity-item">
                            <div class="activity-icon" style="background: <?php 
                                echo $leave['status'] === 'Pending' ? 'rgba(245, 158, 11, 0.1)' : 
                                    ($leave['status'] === 'Approved' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)'); 
                                ?>; color: <?php 
                                echo $leave['status'] === 'Pending' ? '#f59e0b' : 
                                    ($leave['status'] === 'Approved' ? '#10b981' : '#ef4444'); 
                                ?>;">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div class="activity-content">
                                <p class="activity-text">
                                    <?php echo htmlspecialchars($leave['leave_type']); ?> Leave
                                    <span class="badge" style="background: <?php 
                                        echo $leave['status'] === 'Pending' ? '#f59e0b' : 
                                            ($leave['status'] === 'Approved' ? '#10b981' : '#ef4444'); 
                                    ?>">
                                        <?php echo htmlspecialchars($leave['status']); ?>
                                    </span>
                                </p>
                                <p class="activity-time">
                                    From <?php echo date('M d, Y', strtotime($leave['start_date'])); ?> 
                                    to <?php echo date('M d, Y', strtotime($leave['end_date'])); ?>
                                </p>
                            </div>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle sidebar navigation active state
            const currentPath = window.location.pathname;
            const navLinks = document.querySelectorAll('.sidebar-nav-link');
            
            navLinks.forEach(link => {
                // Add active class to current page
                if (link.getAttribute('href') === currentPath.split('/').pop()) {
                    link.classList.add('active');
                }

                // Add click animation effect
                link.addEventListener('click', function(e) {
                    // Remove active class from all links
                    navLinks.forEach(l => l.classList.remove('active'));
                    // Add active class to clicked link
                    this.classList.add('active');
                    
                    // Add ripple effect
                    const ripple = document.createElement('div');
                    ripple.classList.add('ripple');
                    this.appendChild(ripple);
                    
                    // Remove ripple after animation
                    setTimeout(() => {
                        ripple.remove();
                    }, 1000);
                });
            });

            // Handle Apply Leave button
            const applyLeaveBtn = document.querySelector('.btn-primary');
            if (applyLeaveBtn) {
                applyLeaveBtn.addEventListener('click', function(e) {
                    // Add click animation
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 200);

                    // Optional: Add loading state
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Redirecting...';
                    
                    // Redirect after a short delay
                    setTimeout(() => {
                        window.location.href = 'leave_apply.php';
                    }, 500);
                });
            }

            // Handle logout confirmation
            const logoutLink = document.querySelector('a[href="../logout.php"]');
            if (logoutLink) {
                logoutLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    if (confirm('Are you sure you want to logout?')) {
                        // Add loading state
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging out...';
                        
                        // Redirect to logout
                        setTimeout(() => {
                            window.location.href = '../logout.php';
                        }, 500);
                    }
                });
            }

            // Add hover effects for stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 8px 16px rgba(0,0,0,0.1)';
                });

                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
                });
            });

            // Refresh dashboard data periodically (every 5 minutes)
            function refreshDashboardData() {
                fetch('get_dashboard_data.php')
                    .then(response => response.json())
                    .then(data => {
                        // Update present days
                        document.querySelector('.stat-card-primary .stat-card-value').textContent = data.present_days;
                        
                        // Update leave days
                        document.querySelector('.stat-card-warning .stat-card-value').textContent = data.leave_days;
                        
                        // Update recent leave requests
                        if (data.recent_leaves) {
                            updateRecentLeaves(data.recent_leaves);
                        }
                    })
                    .catch(error => console.error('Error refreshing dashboard:', error));
            }

            // Update recent leaves list
            function updateRecentLeaves(leaves) {
                const activityList = document.querySelector('.activity-list');
                if (!activityList) return;

                leaves.forEach(leave => {
                    const statusColor = leave.status === 'Pending' ? '#f59e0b' : 
                                      (leave.status === 'Approved' ? '#10b981' : '#ef4444');
                    const statusBg = leave.status === 'Pending' ? 'rgba(245, 158, 11, 0.1)' : 
                                   (leave.status === 'Approved' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)');
                    
                    const leaveItem = document.createElement('li');
                    leaveItem.className = 'activity-item';
                    leaveItem.innerHTML = `
                        <div class="activity-icon" style="background: ${statusBg}; color: ${statusColor};">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <div class="activity-content">
                            <p class="activity-text">
                                ${leave.leave_type} Leave
                                <span class="badge" style="background: ${statusColor}">
                                    ${leave.status}
                                </span>
                            </p>
                            <p class="activity-time">
                                From ${new Date(leave.start_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })} 
                                to ${new Date(leave.end_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}
                            </p>
                        </div>
                    `;
                    activityList.appendChild(leaveItem);
                });
            }

            // Set up periodic refresh (every 5 minutes)
            setInterval(refreshDashboardData, 300000);
        });
    </script>

    <style>
        /* Add ripple effect styles */
        .ripple {
            position: absolute;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            pointer-events: none;
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
        }

        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Smooth transitions for interactions */
        .stat-card {
            transition: all 0.3s ease;
        }

        .btn-primary {
            transition: transform 0.2s ease;
        }

        .sidebar-nav-link {
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
        }
    </style>
</body>
</html> 