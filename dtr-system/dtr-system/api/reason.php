<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isEmployeeLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$recordId = $_POST['record_id'] ?? null;
$entryType = $_POST['entry_type'] ?? null;  // am_in, am_out, pm_in, pm_out
$reason = trim($_POST['reason'] ?? '');

if (!$recordId || !$entryType || $reason === '') {
    echo json_encode(['success' => false, 'message' => 'Record ID, entry type, and reason are required']);
    exit();
}

// Validate entry_type
$validTypes = ['am_in', 'am_out', 'pm_in', 'pm_out'];
if (!in_array($entryType, $validTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid entry type']);
    exit();
}

try {
    // Fetch record and verify ownership
    $stmt = $conn->prepare("SELECT * FROM time_record WHERE record_id = ?");
    $stmt->execute([$recordId]);
    $rec = $stmt->fetch();

    if (!$rec) {
        echo json_encode(['success' => false, 'message' => 'Record not found']);
        exit();
    }

    if ($rec['employee_id'] != $_SESSION['employee_id']) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }

    // Map entry_type to column names
    $reasonCol = $entryType . '_reason';
    $timestampCol = $entryType . '_reason_timestamp';
    $statusCol = $entryType . '_reason_status';

    // Update reason, timestamp, and approval status for the specific entry
    $sql = "UPDATE time_record SET {$reasonCol} = ?, {$timestampCol} = NOW(), {$statusCol} = 'pending' WHERE record_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$reason, $recordId]);

    echo json_encode(['success' => true, 'message' => 'Reason submitted for ' . $entryType]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

