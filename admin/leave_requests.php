<?php
$active_page = 'leaves';
require_once '../includes/config.php';

// Security check for admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Handle status filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'Pending';
$allowed_statuses = ['Pending', 'Approved', 'Rejected', 'All'];
if (!in_array($status_filter, $allowed_statuses)) {
    $status_filter = 'Pending';
}

// Fetch leave requests with employee details
$sql = "SELECT l.*, e.first_name, e.last_name, e.id as emp_id 
        FROM leaves l 
        JOIN employees e ON l.employee_id = e.id";

if ($status_filter !== 'All') {
    $sql .= " WHERE l.status = ? ORDER BY l.applied_on DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $status_filter);
} else {
    $sql .= " ORDER BY l.applied_on DESC";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$leaves = $stmt->get_result();

require_once '../includes/header.php';
require_once 'includes/sidebar.php';

// Function to get a Bootstrap class based on status
function get_status_badge($status) {
    switch ($status) {
        case 'Approved': return 'badge-success';
        case 'Rejected': return 'badge-danger';
        case 'Pending': return 'badge-warning';
        default: return 'badge-secondary';
    }
}

// Function to calculate leave duration
function calculate_leave_duration($start_date, $end_date) {
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $interval = $start->diff($end);
    return $interval->days + 1; // Including both start and end dates
}
?>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Leave Requests</h1>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php 
            echo $_SESSION['message'];
            unset($_SESSION['message']);
            ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- Status Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="btn-group" role="group" aria-label="Leave status filter">
                <?php foreach($allowed_statuses as $status): ?>
                    <a href="?status=<?php echo $status; ?>" 
                       class="btn <?php echo ($status_filter == $status) ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        <?php if ($status === 'Pending'): ?>
                            <i class="fas fa-clock"></i>
                        <?php elseif ($status === 'Approved'): ?>
                            <i class="fas fa-check"></i>
                        <?php elseif ($status === 'Rejected'): ?>
                            <i class="fas fa-times"></i>
                        <?php else: ?>
                            <i class="fas fa-list"></i>
                        <?php endif; ?>
                        <?php echo $status; ?>
                        <?php if ($status === 'Pending'): ?>
                            <?php 
                            $pending_count = 0;
                            foreach ($leaves as $leave) {
                                if ($leave['status'] === 'Pending') $pending_count++;
                            }
                            $leaves->data_seek(0); // Reset result pointer
                            if ($pending_count > 0): 
                            ?>
                                <span class="badge badge-light ml-1"><?php echo $pending_count; ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Leave Requests Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Leave Type</th>
                            <th>Duration</th>
                            <th>Dates</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($leaves->num_rows > 0): ?>
                            <?php while($leave = $leaves->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($leave['emp_id']); ?></td>
                                    <td><?php echo htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($leave['leave_type']); ?></td>
                                    <td><?php echo calculate_leave_duration($leave['start_date'], $leave['end_date']); ?> days</td>
                                    <td>
                                        <div><?php echo date('M d, Y', strtotime($leave['start_date'])); ?></div>
                                        <div class="text-muted">to</div>
                                        <div><?php echo date('M d, Y', strtotime($leave['end_date'])); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($leave['reason']); ?></td>
                                    <td>
                                        <span class="badge <?php echo get_status_badge($leave['status']); ?>">
                                            <?php echo htmlspecialchars($leave['status']); ?>
                                        </span>
                                        <?php if ($leave['status'] !== 'Pending'): ?>
                                            <div class="text-muted small">
                                                <?php echo date('M d, Y', strtotime($leave['updated_at'] ?? $leave['applied_on'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($leave['status'] === 'Pending'): ?>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" 
                                                        class="btn btn-success" 
                                                        onclick="approveLeave(<?php echo $leave['id']; ?>)"
                                                        title="Approve Leave">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-danger" 
                                                        onclick="rejectLeave(<?php echo $leave['id']; ?>)"
                                                        title="Reject Leave">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No leave requests found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
function approveLeave(id) {
    if (confirm('Are you sure you want to approve this leave request?')) {
        window.location.href = `leave_action.php?id=${id}&action=approve`;
    }
}

function rejectLeave(id) {
    if (confirm('Are you sure you want to reject this leave request?')) {
        window.location.href = `leave_action.php?id=${id}&action=reject`;
    }
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.classList.remove('show');
            setTimeout(() => alert.remove(), 150);
        }, 5000);
    });
});
</script>

<?php require_once '../includes/footer.php'; ?> 