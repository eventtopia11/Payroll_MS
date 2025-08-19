<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Start session
session_start();

// Use absolute path for includes
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/admin/db_connect.php'; // Adjusted path
require_once BASE_PATH . '/includes/header.php';

// Debug connection
if (!$conn) {
    die("Database connection failed: " . $conn->connect_error);
}

// Security check: ensure user is an Employee
if (!isset($_SESSION['role'])){
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'Employee') {
    header("Location: ../dashboard.php");
    exit();
}

// Get employee_id using session user_id
$user_id = $_SESSION['user_id'];
$stmt_emp = $conn->prepare("SELECT id, first_name, last_name FROM employees WHERE user_id = ?");
$stmt_emp->bind_param("i", $user_id);
$stmt_emp->execute();
$employee = $stmt_emp->get_result()->fetch_assoc();

if (!$employee) {
    die("No employee record found for user ID: $user_id");
}

$employee_id = $employee['id'];
$employee_name = htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']);

// Get current or selected month
$current_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$first_day = date('Y-m-01', strtotime($current_month));
$last_day = date('Y-m-t', strtotime($current_month));

// Fetch attendance for the month
$sql = "SELECT attendance_date, status, check_in, check_out 
        FROM attendance 
        WHERE employee_id = ? 
        AND attendance_date BETWEEN ? AND ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $employee_id, $first_day, $last_day);
$stmt->execute();
$result = $stmt->get_result();

$attendance_data = [];
while ($row = $result->fetch_assoc()) {
    $attendance_data[$row['attendance_date']] = $row;
}

// Count stats
$present = $absent = $leave = 0;
foreach ($attendance_data as $record) {
    switch ($record['status']) {
        case 'Present': $present++; break;
        case 'Absent': $absent++; break;
        case 'Leave': $leave++; break;
    }
}
$total_days = $present + $absent + $leave;
$attendance_rate = ($total_days > 0) ? round(($present / $total_days) * 100) : 0;

// Status badge class
function get_status_badge($status) {
    $classes = [
        'Present' => 'badge-present',
        'Absent' => 'badge-absent',
        'Leave' => 'badge-leave'
    ];
    return $classes[$status] ?? 'badge-secondary';
}

$active_page = 'attendance';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - PayrollMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e73df;
            --primary-light: rgba(78, 115, 223, 0.1);
            --success: #1cc88a;
            --info: #36b9cc;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --gray-100: #f8f9fc;
            --gray-200: #e3e6f0;
            --gray-600: #858796;
            --gray-800: #5a5c69;
        }
        
        body {
            background-color: var(--gray-100);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        .main-content {
            padding: 2rem;
        }
        
        .stat-card {
            border-radius: 0.5rem;
            border-left: 0.25rem solid;
            transition: all 0.3s;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            background: white;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card.present { border-left-color: var(--success); }
        .stat-card.absent { border-left-color: var(--danger); }
        .stat-card.leave { border-left-color: var(--warning); }
        .stat-card.rate { border-left-color: var(--info); }
        
        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
        }
        
        .calendar-day {
            height: 100px;
            padding: 0.5rem;
            border: 1px solid var(--gray-200);
        }
        
        .weekend {
            background-color: var(--gray-100);
        }
        
        .today {
            background-color: var(--primary-light);
            border: 1px solid var(--primary);
        }
        
        .badge-present { background-color: var(--success); }
        .badge-absent { background-color: var(--danger); }
        .badge-leave { background-color: var(--warning); color: #1a1a1a; }
        
        .time-entry {
            font-size: 0.75rem;
            color: var(--gray-600);
        }
        
        .progress {
            height: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
                    <h1 class="h2">
                        <i class="fas fa-calendar-alt text-primary me-2"></i>
                        My Attendance
                    </h1>
                    <div class="btn-group">
                        <a href="?month=<?= date('Y-m', strtotime($current_month . ' -1 month')) ?>" 
                           class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-chevron-left me-1"></i> Previous
                        </a>
                        <a href="?month=<?= date('Y-m') ?>" 
                           class="btn btn-sm <?= ($current_month === date('Y-m')) ? 'btn-primary' : 'btn-outline-secondary' ?>">
                            Current
                        </a>
                        <a href="?month=<?= date('Y-m', strtotime($current_month . ' +1 month')) ?>" 
                           class="btn btn-sm btn-outline-secondary">
                            Next <i class="fas fa-chevron-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4 g-4">
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card present h-100 p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Present Days</p>
                                    <h3 class="mb-0"><?= $present ?></h3>
                                    <small class="text-success">
                                        <?= round($present/date('t')*100) ?>% of month
                                    </small>
                                </div>
                                <i class="fas fa-check-circle text-success fa-2x opacity-25"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card absent h-100 p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Absent Days</p>
                                    <h3 class="mb-0"><?= $absent ?></h3>
                                    <small class="text-danger">
                                        <?= round($absent/date('t')*100) ?>% of month
                                    </small>
                                </div>
                                <i class="fas fa-times-circle text-danger fa-2x opacity-25"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card leave h-100 p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Leave Days</p>
                                    <h3 class="mb-0"><?= $leave ?></h3>
                                    <small class="text-warning">
                                        <?= round($leave/date('t')*100) ?>% of month
                                    </small>
                                </div>
                                <i class="fas fa-paper-plane text-warning fa-2x opacity-25"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card rate h-100 p-3">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="text-muted mb-1">Attendance Rate</p>
                                    <h3 class="mb-0"><?= $attendance_rate ?>%</h3>
                                    <div class="progress mt-2">
                                        <div class="progress-bar" style="width: <?= $attendance_rate ?>%"></div>
                                    </div>
                                </div>
                                <i class="fas fa-chart-line text-info fa-2x opacity-25"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Calendar -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            <?= date('F Y', strtotime($current_month)) ?>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day): ?>
                                            <th class="text-center small text-uppercase"><?= $day ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $current = new DateTime($first_day);
                                    echo "<tr>";
                                    
                                    // Empty cells before first day
                                    for ($i = 0; $i < $current->format('w'); $i++) {
                                        echo "<td class='calendar-day'></td>";
                                    }
                                    
                                    while ($current <= new DateTime($last_day)) {
                                        $date = $current->format('Y-m-d');
                                        $day_num = $current->format('j');
                                        $is_weekend = in_array($current->format('w'), [0, 6]);
                                        $is_today = ($date == date('Y-m-d')) ? 'today' : '';
                                        
                                        echo "<td class='calendar-day $is_weekend $is_today'>";
                                        echo "<div class='d-flex justify-content-between align-items-start'>";
                                        echo "<span class='fw-bold'>$day_num</span>";
                                        
                                        if (isset($attendance_data[$date])) {
                                            $att = $attendance_data[$date];
                                            echo "<span class='badge " . get_status_badge($att['status']) . "'>";
                                            echo substr($att['status'], 0, 1);
                                            echo "</span>";
                                        } else {
                                            echo "<span class='badge bg-secondary'>-</span>";
                                        }
                                        
                                        echo "</div>";
                                        
                                        if (isset($attendance_data[$date])) {
                                            $att = $attendance_data[$date];
                                            if ($att['status'] === 'Present') {
                                                echo "<div class='time-entry mt-1'>";
                                                echo "<small><i class='fas fa-sign-in-alt'></i> ";
                                                echo $att['check_in'] ? date('h:i A', strtotime($att['check_in'])) : 'N/A';
                                                echo "</small></div>";
                                                
                                                echo "<div class='time-entry'>";
                                                echo "<small><i class='fas fa-sign-out-alt'></i> ";
                                                echo $att['check_out'] ? date('h:i A', strtotime($att['check_out'])) : 'N/A';
                                                echo "</small></div>";
                                            }
                                        }
                                        
                                        echo "</td>";
                                        
                                        if ($current->format('w') == 6) {
                                            echo "</tr><tr>";
                                        }
                                        
                                        $current->modify('+1 day');
                                    }
                                    
                                    // Empty cells after last day
                                    $end_w = (new DateTime($last_day))->format('w');
                                    if ($end_w < 6) {
                                        for ($i = $end_w + 1; $i <= 6; $i++) {
                                            echo "<td class='calendar-day'></td>";
                                        }
                                    }
                                    
                                    echo "</tr>";
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Legend -->
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <div class="d-flex align-items-center">
                        <span class="badge badge-present me-2">P</span>
                        <small>Present</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="badge badge-absent me-2">A</span>
                        <small>Absent</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="badge badge-leave me-2">L</span>
                        <small>Leave</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="badge bg-secondary me-2">-</span>
                        <small>No Record</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="badge me-2" style="background-color: var(--primary-light); border: 1px solid var(--primary);"></span>
                        <small>Today</small>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple animation for stats cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.transform = 'translateY(0)';
                    card.style.opacity = '1';
                }, index * 100);
            });
        });
    </script>
</body>
</html>