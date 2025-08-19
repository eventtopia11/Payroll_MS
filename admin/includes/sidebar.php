<?php
if (!isset($active_page)) {
    $active_page = '';
}
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <a href="dashboard.php" class="sidebar-logo">
            <i class="fas fa-briefcase"></i>
            <span>PayrollMS</span>
        </a>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-nav-item">
            <a href="dashboard.php" class="sidebar-nav-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
        </div>
        <div class="sidebar-nav-item">
            <a href="employees.php" class="sidebar-nav-link <?php echo $active_page === 'employees' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Employees</span>
            </a>
        </div>
        <div class="sidebar-nav-item">
            <a href="attendance.php" class="sidebar-nav-link <?php echo $active_page === 'attendance' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i>
                <span>Attendance</span>
            </a>
        </div>
        <div class="sidebar-nav-item">
            <a href="leave_requests.php" class="sidebar-nav-link <?php echo $active_page === 'leaves' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Leave Requests</span>
            </a>
        </div>
        <div class="sidebar-nav-item">
            <a href="payroll.php" class="sidebar-nav-link <?php echo $active_page === 'payroll' ? 'active' : ''; ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Payroll</span>
            </a>
        </div>
        <div class="sidebar-nav-item">
            <a href="reports.php" class="sidebar-nav-link <?php echo $active_page === 'reports' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        </div>
        <div class="sidebar-nav-item">
            <a href="settings.php" class="sidebar-nav-link <?php echo $active_page === 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
        </div>
        <div class="sidebar-nav-item mt-auto">
            <a href="../logout.php" class="sidebar-nav-link text-danger" id="logout-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle logout confirmation
    const logoutLink = document.getElementById('logout-link');
    if (logoutLink) {
        logoutLink.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = this.href;
            }
        });
    }
});
</script> 