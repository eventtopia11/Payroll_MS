<?php
session_start();

$active_page = 'reports';
require_once '../includes/config.php';

// Security check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Get statistics for dashboard
$stats = [];

// Total Employees
$result = $conn->query("SELECT COUNT(*) as total FROM employees WHERE status = 'active'");
$stats['total_employees'] = $result->fetch_assoc()['total'];

// Total Departments
$result = $conn->query("SELECT COUNT(DISTINCT department) as total FROM employees WHERE department IS NOT NULL");
$stats['total_departments'] = $result->fetch_assoc()['total'];

// Average Salary
$result = $conn->query("SELECT AVG(basic_salary) as avg FROM employees WHERE status = 'active'");
$stats['avg_salary'] = $result->fetch_assoc()['avg'];

// Attendance Rate (This Month)
$month = date('m');
$year = date('Y');
$result = $conn->query("
    SELECT 
        COUNT(CASE WHEN status = 'Present' THEN 1 END) * 100.0 / COUNT(*) as rate
    FROM attendance 
    WHERE MONTH(attendance_date) = $month 
    AND YEAR(attendance_date) = $year
");
$stats['attendance_rate'] = $result->fetch_assoc()['rate'];

// Department Distribution
$dept_query = "
    SELECT department, COUNT(*) as count 
    FROM employees 
    WHERE department IS NOT NULL AND status = 'active'
    GROUP BY department
";
$dept_result = $conn->query($dept_query);
$departments = [];
while ($row = $dept_result->fetch_assoc()) {
    $departments[$row['department']] = $row['count'];
}

// Salary Distribution
$salary_query = "
    SELECT 
        CASE 
            WHEN basic_salary < 30000 THEN 'Below $30k'
            WHEN basic_salary BETWEEN 30000 AND 50000 THEN '$30k-$50k'
            WHEN basic_salary BETWEEN 50001 AND 80000 THEN '$50k-$80k'
            ELSE 'Above $80k'
        END as salary_range,
        COUNT(*) as count
    FROM employees
    WHERE status = 'active'
    GROUP BY salary_range
    ORDER BY 
        CASE salary_range
            WHEN 'Below $30k' THEN 1
            WHEN '$30k-$50k' THEN 2
            WHEN '$50k-$80k' THEN 3
            WHEN 'Above $80k' THEN 4
        END
";
$salary_result = $conn->query($salary_query);
$salary_ranges = [];
while ($row = $salary_result->fetch_assoc()) {
    $salary_ranges[$row['salary_range']] = $row['count'];
}

require_once __DIR__ . '/../includes/header.php';
require_once 'includes/sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Reports & Analytics</h1>
        <div class="page-actions">
            <button class="btn btn-primary" onclick="exportReport()">
                <i class="fas fa-download"></i> Export Report
            </button>
        </div>
    </div>

    <!-- Overview Statistics -->
    <div class="dashboard-stats">
        <div class="stat-card stat-card-primary">
            <div class="stat-card-header">
                <h3 class="stat-card-title">Total Employees</h3>
                <div class="stat-card-icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <h2 class="stat-card-value"><?php echo number_format($stats['total_employees']); ?></h2>
            <p class="stat-card-description">Active employees</p>
        </div>

        <div class="stat-card stat-card-success">
            <div class="stat-card-header">
                <h3 class="stat-card-title">Departments</h3>
                <div class="stat-card-icon">
                    <i class="fas fa-building"></i>
                </div>
            </div>
            <h2 class="stat-card-value"><?php echo number_format($stats['total_departments']); ?></h2>
            <p class="stat-card-description">Active departments</p>
        </div>

        <div class="stat-card stat-card-info">
            <div class="stat-card-header">
                <h3 class="stat-card-title">Average Salary</h3>
                <div class="stat-card-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
            <h2 class="stat-card-value">$<?php echo number_format($stats['avg_salary'], 2); ?></h2>
            <p class="stat-card-description">Per employee</p>
        </div>

        <div class="stat-card stat-card-warning">
            <div class="stat-card-header">
                <h3 class="stat-card-title">Attendance Rate</h3>
                <div class="stat-card-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
            <h2 class="stat-card-value">
    <?php 
        echo isset($stats['attendance_rate']) && is_numeric($stats['attendance_rate']) 
            ? number_format($stats['attendance_rate'], 1) . '%' 
            : '0.0%'; 
    ?>
</h2>

            <p class="stat-card-description">This month</p>
        </div>
    </div>

    <div class="row">
        <!-- Department Distribution -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3>Department Distribution</h3>
                </div>
                <div class="card-body">
                    <canvas id="departmentChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Salary Distribution -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3>Salary Distribution</h3>
                </div>
                <div class="card-body">
                    <canvas id="salaryChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Report Generator -->
    <div class="card mt-4">
        <div class="card-header">
            <h3>Generate Custom Report</h3>
        </div>
        <div class="card-body">
            <form id="reportForm" class="form">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="reportType">Report Type</label>
                            <select class="form-control" id="reportType" required>
                                <option value="">Select Report Type</option>
                                <option value="attendance">Attendance Report</option>
                                <option value="payroll">Payroll Report</option>
                                <option value="leave">Leave Report</option>
                                <option value="employee">Employee Report</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="startDate">Start Date</label>
                            <input type="date" class="form-control" id="startDate" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="endDate">End Date</label>
                            <input type="date" class="form-control" id="endDate" required>
                        </div>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-file-alt"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Department Chart
const deptCtx = document.getElementById('departmentChart').getContext('2d');
new Chart(deptCtx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_keys($departments)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_values($departments)); ?>,
            backgroundColor: [
                '#4f46e5', '#818cf8', '#10b981', '#f59e0b', '#ef4444',
                '#3b82f6', '#ec4899', '#8b5cf6', '#14b8a6', '#f97316'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'right'
            }
        }
    }
});

// Salary Chart
const salaryCtx = document.getElementById('salaryChart').getContext('2d');
new Chart(salaryCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_keys($salary_ranges)); ?>,
        datasets: [{
            label: 'Number of Employees',
            data: <?php echo json_encode(array_values($salary_ranges)); ?>,
            backgroundColor: '#4f46e5'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Handle report generation
document.getElementById('reportForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const reportType = document.getElementById('reportType').value;
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    
    // Show loading state
    const button = this.querySelector('button[type="submit"]');
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    button.disabled = true;

    // Generate report
    fetch('generate_report.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            type: reportType,
            startDate: startDate,
            endDate: endDate
        })
    })
    .then(response => response.blob())
    .then(blob => {
        // Create download link
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = ${reportType}_report_${startDate}_${endDate}.pdf;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        
        // Reset button
        button.innerHTML = originalText;
        button.disabled = false;
    })
    .catch(error => {
        console.error('Error generating report:', error);
        alert('Error generating report. Please try again.');
        button.innerHTML = originalText;
        button.disabled = false;
    });
});

// Export full report
function exportReport() {
    window.location.href = 'export_report.php';
}
</script>

<?php require_once '../includes/footer.php'; ?>