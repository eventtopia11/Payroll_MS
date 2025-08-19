<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: employee/dashboard.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PayrollMS - Payroll Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <div class="landing-container">
        <nav class="nav-container">
            <a href="index.php" class="logo">
                <i class="fas fa-briefcase"></i>
                PayrollMS
            </a>
            <div class="nav-buttons">
                <a href="login.php" class="btn btn-login">Employee Login</a>
                <a href="admin/login.php" class="btn btn-admin">Admin Login</a>
            </div>
        </nav>

        <div class="hero-section">
            <h1>Welcome to PayrollMS</h1>
            <p>A comprehensive payroll management system designed to streamline your organization's payroll process.</p>
            <div class="hero-buttons">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-user"></i>
                    Employee Portal
                </a>
                <a href="admin/login.php" class="btn btn-secondary">
                    <i class="fas fa-user-shield"></i>
                    Admin Portal
                </a>
            </div>
        </div>

        <div class="features-section">
            <h2>Key Features</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-calculator"></i>
                    <h3>Payroll Management</h3>
                    <p>Automated salary calculations and payslip generation</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-clock"></i>
                    <h3>Attendance Tracking</h3>
                    <p>Efficient attendance and leave management</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-chart-bar"></i>
                    <h3>Reports & Analytics</h3>
                    <p>Comprehensive reporting and data analysis</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Secure Access</h3>
                    <p>Role-based access control and data security</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add smooth scroll animation for buttons
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 200);
            });
        });

        // Add hover effects for feature cards
        document.querySelectorAll('.feature-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html> 