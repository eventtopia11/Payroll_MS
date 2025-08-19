<?php
$active_page = 'leave_apply';
require_once '../includes/config.php';

// Initialize error and success messages
$error_message = '';
$success_message = '';

// Security check: ensure user is logged in and is an Employee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

// Get employee_id and leave balances
$user_id = $_SESSION['user_id'];
try {
    // First, get the employee ID
    $stmt_emp = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
    $stmt_emp->bind_param("i", $user_id);
    $stmt_emp->execute();
    $result = $stmt_emp->get_result();
    
    if ($result->num_rows === 0) {
        die("Error: Employee record not found.");
    }
    
    $employee = $result->fetch_assoc();
    $employee_id = $employee['id'];
    
    // Now try to get leave balances
    try {
        $stmt_balance = $conn->prepare("SELECT annual_leave_balance, sick_leave_balance, unpaid_leave_balance FROM employees WHERE id = ?");
        $stmt_balance->bind_param("i", $employee_id);
        $stmt_balance->execute();
        $leave_balance = $stmt_balance->get_result()->fetch_assoc();
        
        // If columns don't exist, set default values
        if (!$leave_balance) {
            $leave_balance = [
                'annual_leave_balance' => 20,
                'sick_leave_balance' => 14,
                'unpaid_leave_balance' => 60
            ];
            
            // Try to add the columns and set default values
            $conn->query("ALTER TABLE employees 
                         ADD COLUMN annual_leave_balance INT DEFAULT 20,
                         ADD COLUMN sick_leave_balance INT DEFAULT 14,
                         ADD COLUMN unpaid_leave_balance INT DEFAULT 60");
                         
            // Update the current employee's leave balance
            $conn->query("UPDATE employees 
                         SET annual_leave_balance = 20,
                             sick_leave_balance = 14,
                             unpaid_leave_balance = 60
                         WHERE id = $employee_id");
        }
    } catch (Exception $e) {
        // If there's an error, use default values
        $leave_balance = [
            'annual_leave_balance' => 20,
            'sick_leave_balance' => 14,
            'unpaid_leave_balance' => 60
        ];
    }
} catch (Exception $e) {
    die("Error: Unable to fetch employee data. " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $leave_type = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'];

    // Basic validation
    if (empty($leave_type) || empty($start_date) || empty($end_date) || empty($reason)) {
        $error_message = "Please fill in all required fields.";
    } elseif (strtotime($end_date) < strtotime($start_date)) {
        $error_message = "End date cannot be before the start date.";
    } else {
        // Calculate number of days
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $interval = $start->diff($end);
        $days = $interval->days + 1; // Including both start and end dates

        // Check leave balance
        $balance_column = '';
        switch($leave_type) {
            case 'Annual Leave':
                $balance_column = 'annual_leave_balance';
                break;
            case 'Sick Leave':
                $balance_column = 'sick_leave_balance';
                break;
            case 'Unpaid Leave':
                $balance_column = 'unpaid_leave_balance';
                break;
            case 'Emergency Leave':
                $balance_column = 'annual_leave_balance';
                break;
        }

        if ($balance_column && $days > $leave_balance[$balance_column]) {
            $error_message = "Insufficient leave balance. You have {$leave_balance[$balance_column]} days remaining.";
        } else {
            try {
                // Begin transaction
                $conn->begin_transaction();

                // Insert leave request
                $stmt = $conn->prepare("INSERT INTO leaves (employee_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
                $stmt->bind_param("issss", $employee_id, $leave_type, $start_date, $end_date, $reason);
                $stmt->execute();

                // Update leave balance
                if ($balance_column) {
                    $update_sql = "UPDATE employees SET $balance_column = $balance_column - ? WHERE id = ?";
                    $stmt = $conn->prepare($update_sql);
                    $stmt->bind_param("ii", $days, $employee_id);
                    $stmt->execute();
                }

                // Commit transaction
                $conn->commit();
                $success_message = "Leave request submitted successfully. You will be redirected shortly.";
                header("refresh:2;url=leave_status.php");
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $error_message = "Error submitting leave request: " . $e->getMessage();
            }
        }
    }
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Apply for Leave</h1>
    </div>

    <?php if(!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if(!empty($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <!-- Leave Balance Display -->
    <div class="dashboard-stats">
        <div class="stat-card stat-card-primary">
            <div class="stat-card-header">
                <h3 class="stat-card-title">Annual Leave Balance</h3>
                <div class="stat-card-icon">
                    <i class="fas fa-calendar"></i>
                </div>
            </div>
            <h2 class="stat-card-value"><?php echo $leave_balance['annual_leave_balance']; ?></h2>
            <p class="stat-card-description">Days remaining</p>
        </div>

        <div class="stat-card stat-card-warning">
            <div class="stat-card-header">
                <h3 class="stat-card-title">Sick Leave Balance</h3>
                <div class="stat-card-icon">
                    <i class="fas fa-thermometer"></i>
                </div>
            </div>
            <h2 class="stat-card-value"><?php echo $leave_balance['sick_leave_balance']; ?></h2>
            <p class="stat-card-description">Days remaining</p>
        </div>

        <div class="stat-card stat-card-info">
            <div class="stat-card-header">
                <h3 class="stat-card-title">Unpaid Leave Balance</h3>
                <div class="stat-card-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <h2 class="stat-card-value"><?php echo $leave_balance['unpaid_leave_balance']; ?></h2>
            <p class="stat-card-description">Days remaining</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="leave_apply.php" method="POST" id="leaveForm">
                <div class="form-group">
                    <label for="leave_type">Leave Type*</label>
                    <select class="form-control" id="leave_type" name="leave_type" required>
                        <option value="">Select Leave Type</option>
                        <option value="Annual Leave">Annual Leave</option>
                        <option value="Sick Leave">Sick Leave</option>
                        <option value="Unpaid Leave">Unpaid Leave</option>
                        <option value="Emergency Leave">Emergency Leave</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="start_date">Start Date*</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="end_date">End Date*</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="reason">Reason*</label>
                    <textarea class="form-control" id="reason" name="reason" rows="4" required></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Request
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const form = document.getElementById('leaveForm');
    const leaveType = document.getElementById('leave_type');

    // Set minimum date for start date and end date
    const today = new Date().toISOString().split('T')[0];
    startDate.setAttribute('min', today);
    endDate.setAttribute('min', today);

    // Update end date minimum when start date changes
    startDate.addEventListener('change', function() {
        endDate.setAttribute('min', this.value);
        if (endDate.value && endDate.value < this.value) {
            endDate.value = this.value;
        }
    });

    // Form validation
    form.addEventListener('submit', function(e) {
        const start = new Date(startDate.value);
        const end = new Date(endDate.value);
        
        if (end < start) {
            e.preventDefault();
            alert('End date cannot be before start date');
            return false;
        }

        if (!leaveType.value) {
            e.preventDefault();
            alert('Please select a leave type');
            return false;
        }
    });
});
</script>

<?php
require_once 'includes/footer.php';
?> 