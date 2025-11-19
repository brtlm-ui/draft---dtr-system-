<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Only admins can approve reasons
if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin access required']);
    exit();
}

$recordId = $_POST['record_id'] ?? null;
$entryType = $_POST['entry_type'] ?? null;  // am_in, am_out, pm_in, pm_out
$approvalStatus = $_POST['approval_status'] ?? null;  // approved, rejected
$adminNotes = trim($_POST['admin_notes'] ?? '');

if (!$recordId || !$entryType || !$approvalStatus) {
    echo json_encode(['success' => false, 'message' => 'Record ID, entry type, and approval status are required']);
    exit();
}

// Validate entry_type
$validTypes = ['am_in', 'am_out', 'pm_in', 'pm_out'];
if (!in_array($entryType, $validTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid entry type']);
    exit();
}

// Validate approval_status
$validStatuses = ['pending', 'approved', 'rejected'];
if (!in_array($approvalStatus, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid approval status']);
    exit();
}

try {
    // Fetch record
    $stmt = $conn->prepare("SELECT * FROM time_record WHERE record_id = ?");
    $stmt->execute([$recordId]);
    $record = $stmt->fetch();

    if (!$record) {
        echo json_encode(['success' => false, 'message' => 'Record not found']);
        exit();
    }

    // Map entry_type to column names
    $statusCol = $entryType . '_reason_status';

    // Update approval status
    $sql = "UPDATE time_record SET {$statusCol} = ? WHERE record_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$approvalStatus, $recordId]);

    // Log admin action if needed (optional enhancement)
    // INSERT into admin_logs table for audit trail

    echo json_encode([
        'success' => true,
        'message' => "Reason marked as {$approvalStatus}",
        'status' => $approvalStatus
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
