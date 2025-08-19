<?php
session_start();
require_once '../includes/config.php';

// Security check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../admin/dashboard.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get employee ID
$stmt_emp = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt_emp->bind_param("i", $user_id);
$stmt_emp->execute();
$result_emp = $stmt_emp->get_result();

if ($result_emp->num_rows === 0) {
    die("Error: Could not find employee record for this user.");
}

$employee_id = $result_emp->fetch_assoc()['id'];

// Fetch leaves for employee
$stmt_leaves = $conn->prepare("SELECT id, leave_type, start_date, end_date, reason, status, applied_on FROM leaves WHERE employee_id = ? ORDER BY applied_on DESC");
$stmt_leaves->bind_param("i", $employee_id);
$stmt_leaves->execute();
$leaves = $stmt_leaves->get_result();

function get_status_badge($status) {
    switch ($status) {
        case 'Approved': return 'badge-success';
        case 'Rejected': return 'badge-danger';
        case 'Pending': default: return 'badge-warning';
    }
}

function get_leave_icon($leave_type) {
    switch ($leave_type) {
        case 'Annual Leave': return '<i class="fas fa-umbrella-beach text-primary"></i>';
        case 'Sick Leave': return '<i class="fas fa-notes-medical text-danger"></i>';
        case 'Unpaid Leave': return '<i class="fas fa-wallet text-secondary"></i>';
        case 'Emergency Leave': return '<i class="fas fa-exclamation-triangle text-warning"></i>';
        default: return '<i class="fas fa-calendar-alt"></i>';
    }
}

$active_page = 'leave_status';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    .card-hover:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 20px rgba(0,0,0,0.15);
        transition: all 0.3s ease;
    }
    .badge-status {
        font-weight: 600;
        font-size: 0.9rem;
        padding: 0.4em 0.75em;
        border-radius: 1rem;
    }
    .leave-icon {
        font-size: 1.4rem;
        margin-right: 8px;
    }
</style>

<main class="main-content px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="page-title mb-0">My Leave Requests</h1>
        <a href="leave_apply.php" class="btn btn-primary shadow-sm">
            <i class="fas fa-plus-circle"></i> Apply for Leave
        </a>
    </div>

    <?php if ($leaves->num_rows === 0): ?>
        <div class="alert alert-info shadow-sm">
            <i class="fas fa-info-circle"></i> You have not submitted any leave requests yet.
        </div>
    <?php else: ?>
        <div class="row">
            <?php while ($leave = $leaves->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card shadow-sm card-hover h-100">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title d-flex align-items-center mb-2">
                                <span class="leave-icon"><?php echo get_leave_icon($leave['leave_type']); ?></span>
                                <?php echo htmlspecialchars($leave['leave_type']); ?>
                                <span class="badge badge-status <?php echo get_status_badge($leave['status']); ?> ml-auto text-white">
                                    <?php echo htmlspecialchars($leave['status']); ?>
                                </span>
                            </h5>

                            <h6 class="card-subtitle mb-3 text-muted small">
                                Applied on: <?php echo date('F j, Y', strtotime($leave['applied_on'])); ?>
                            </h6>

                            <p class="card-text mb-2">
                                <strong>Duration:</strong><br>
                                <i class="fas fa-calendar-alt"></i> 
                                <?php echo htmlspecialchars(date('M j, Y', strtotime($leave['start_date']))); ?> 
                                &mdash; 
                                <?php echo htmlspecialchars(date('M j, Y', strtotime($leave['end_date']))); ?>
                            </p>

                            <p class="card-text mt-auto">
                                <strong>Reason:</strong><br>
                                <?php echo nl2br(htmlspecialchars($leave['reason'])); ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once 'includes/footer.php'; ?>
