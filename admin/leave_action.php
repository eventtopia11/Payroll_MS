<?php
require_once '../includes/config.php'; // For DB connection and session start

// Security check: ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role_name'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

$leave_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';
$allowed_actions = ['Approve', 'Reject'];

if ($leave_id > 0 && in_array($action, $allowed_actions)) {
    
    // Begin transaction
    $conn->begin_transaction();

    try {
        // Step 1: Update the leave status
        $new_status = ($action == 'Approve') ? 'Approved' : 'Rejected';
        $stmt_update = $conn->prepare("UPDATE leaves SET status = ? WHERE id = ? AND status = 'Pending'");
        $stmt_update->bind_param("si", $new_status, $leave_id);
        $stmt_update->execute();
        $affected_rows = $stmt_update->affected_rows;
        $stmt_update->close();

        if ($affected_rows == 0) {
            throw new Exception("Leave request could not be updated. It might have been already processed.");
        }

        // Step 2: If approved, update attendance records
        if ($new_status == 'Approved') {
            // Get leave details
            $stmt_leave_details = $conn->prepare("SELECT employee_id, start_date, end_date FROM leaves WHERE id = ?");
            $stmt_leave_details->bind_param("i", $leave_id);
            $stmt_leave_details->execute();
            $leave_details_result = $stmt_leave_details->get_result();
            if ($leave_details = $leave_details_result->fetch_assoc()) {
                $employee_id = $leave_details['employee_id'];
                $start_date = new DateTime($leave_details['start_date']);
                $end_date = new DateTime($leave_details['end_date']);
                $end_date->modify('+1 day'); // Include the end date in the loop

                $interval = new DateInterval('P1D');
                $date_range = new DatePeriod($start_date, $interval, $end_date);
                
                // Prepare statement for inserting/updating attendance
                $stmt_attendance = $conn->prepare("
                    INSERT INTO attendance (employee_id, attendance_date, status) 
                    VALUES (?, ?, 'Leave') 
                    ON DUPLICATE KEY UPDATE status = 'Leave'
                ");

                foreach ($date_range as $date) {
                    $current_date_str = $date->format("Y-m-d");
                    $stmt_attendance->bind_param("is", $employee_id, $current_date_str);
                    $stmt_attendance->execute();
                }
                $stmt_attendance->close();
            }
            $stmt_leave_details->close();
        }

        // If all good, commit the transaction
        $conn->commit();
        $_SESSION['message'] = "Leave request has been successfully " . strtolower($new_status) . ".";

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = "An error occurred: " . $e->getMessage();
    }

} else {
    $_SESSION['message'] = "Invalid action or leave request ID.";
}

// Redirect back to the leave requests list
header("Location: leave_requests.php");
exit();
?> 