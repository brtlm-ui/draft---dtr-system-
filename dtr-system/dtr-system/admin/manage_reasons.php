<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../config/timezone.php';

if (!isAdminLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

// Get filter parameters
$filterStatus = $_GET['status'] ?? 'pending'; // pending, approved, rejected, all
$filterDate = $_GET['date'] ?? date('Y-m-d');
$filterEmployee = $_GET['employee_id'] ?? '';

// Fetch records based on filters
try {
    $whereConditions = [];
    $params = [];

    // Filter by date
    if ($filterDate !== 'all') {
        $whereConditions[] = "DATE(work_date) = ?";
        $params[] = $filterDate;
    }

    // Filter by employee
    if ($filterEmployee !== '' && $filterEmployee !== 'all') {
        $whereConditions[] = "tr.employee_id = ?";
        $params[] = $filterEmployee;
    }

    // Check if any reason exists and has status
    $reasonStatusConditions = [];
    if ($filterStatus !== 'all') {
        // Build condition to check reasons with specific status
        $reasonStatusConditions[] = "(am_in_reason_status = ? OR am_out_reason_status = ? OR pm_in_reason_status = ? OR pm_out_reason_status = ?)";
        $params = array_merge($params, [$filterStatus, $filterStatus, $filterStatus, $filterStatus]);
    }

    // Build query
    $sql = "SELECT tr.*, e.first_name, e.last_name, e.employee_id 
            FROM time_record tr 
            JOIN employee e ON tr.employee_id = e.employee_id 
            WHERE 1";

    if (count($whereConditions) > 0) {
        $sql .= " AND " . implode(" AND ", $whereConditions);
    }

    if (count($reasonStatusConditions) > 0) {
        $sql .= " AND " . implode(" AND ", $reasonStatusConditions);
    }

    $sql .= " ORDER BY tr.work_date DESC LIMIT 100";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();

    // Get all employees for filter dropdown
    $empStmt = $conn->query("SELECT employee_id, CONCAT(first_name, ' ', last_name) as name FROM employee ORDER BY first_name");
    $employees = $empStmt->fetchAll();

} catch (PDOException $e) {
    $error = $e->getMessage();
}

// Helper function to get reason for an entry
function getReasonInfo($record, $entryType) {
    $reasonCol = $entryType . '_reason';
    $statusCol = $entryType . '_reason_status';
    $timestampCol = $entryType . '_reason_timestamp';

    return [
        'reason' => $record[$reasonCol] ?? '',
        'status' => $record[$statusCol] ?? 'pending',
        'timestamp' => $record[$timestampCol] ?? ''
    ];
}

// Helper to get badge color for reason status
function getReasonStatusBadge($status) {
    $colors = [
        'pending' => '#FBB040',    // orange/yellow
        'approved' => '#10B981',   // green
        'rejected' => '#DC2626'    // red
    ];
    $color = $colors[$status] ?? '#6B7280';
    return "background-color: {$color}; color: white;";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reasons - DTR System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .reason-modal-content { max-height: 400px; overflow-y: auto; }
        .badge-reason { font-size: 0.85rem; padding: 0.4rem 0.6rem; }
        .reason-text { font-size: 0.9rem; max-width: 200px; }
    </style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<div class="container-fluid mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2>Manage Employee Reasons</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="status" class="form-label">Filter by Status:</label>
                    <select id="status" name="status" class="form-select">
                        <option value="pending" <?php echo $filterStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $filterStatus === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $filterStatus === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>All</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="date" class="form-label">Filter by Date:</label>
                    <input type="date" id="date" name="date" class="form-control" value="<?php echo $filterDate; ?>">
                </div>
                <div class="col-md-3">
                    <label for="employee_id" class="form-label">Filter by Employee:</label>
                    <select id="employee_id" name="employee_id" class="form-select">
                        <option value="">All Employees</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['employee_id']; ?>" <?php echo $filterEmployee == $emp['employee_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($emp['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Reasons Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Entry</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No reasons found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $rec): ?>
                            <?php
                            $entries = [
                                ['type' => 'am_in', 'label' => 'AM In'],
                                ['type' => 'am_out', 'label' => 'AM Out'],
                                ['type' => 'pm_in', 'label' => 'PM In'],
                                ['type' => 'pm_out', 'label' => 'PM Out']
                            ];
                            ?>
                            <?php foreach ($entries as $entry): ?>
                                <?php
                                $info = getReasonInfo($rec, $entry['type']);
                                if (!empty($info['reason'])): ?>
                                    <tr>
                                        <td><?php echo formatDate($rec['work_date']); ?></td>
                                        <td><?php echo htmlspecialchars($rec['first_name'] . ' ' . $rec['last_name']); ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $entry['label']; ?></span>
                                        </td>
                                        <td>
                                            <small class="reason-text"><?php echo htmlspecialchars(substr($info['reason'], 0, 50)); ?></small>
                                            <?php if (strlen($info['reason']) > 50): ?>
                                                <br><small class="text-muted">...</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-reason" style="<?php echo getReasonStatusBadge($info['status']); ?>">
                                                <?php echo ucfirst($info['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small>
                                                <?php echo !empty($info['timestamp']) ? formatDate($info['timestamp']) : '—'; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-success" onclick="approveReason(<?php echo $rec['record_id']; ?>, '<?php echo $entry['type']; ?>')">
                                                    ✓
                                                </button>
                                                <button class="btn btn-outline-danger" onclick="rejectReason(<?php echo $rec['record_id']; ?>, '<?php echo $entry['type']; ?>')">
                                                    ✗
                                                </button>
                                                <button class="btn btn-outline-primary" onclick="viewReason(<?php echo $rec['record_id']; ?>, '<?php echo $entry['type']; ?>', '<?php echo htmlspecialchars(addslashes($info['reason'])); ?>')">
                                                    View
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- View Reason Modal -->
<div class="modal fade" id="viewReasonModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Full Reason</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="reasonText" class="reason-modal-content"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const viewReasonModal = new bootstrap.Modal(document.getElementById('viewReasonModal'));

function viewReason(recordId, entryType, reason) {
    document.getElementById('reasonText').textContent = reason;
    viewReasonModal.show();
}

function approveReason(recordId, entryType) {
    if (!confirm('Approve this reason?')) return;
    
    fetch('../api/approve_reason.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            record_id: recordId,
            entry_type: entryType,
            approval_status: 'approved'
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Reason approved');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(err => alert('Error: ' + err));
}

function rejectReason(recordId, entryType) {
    const notes = prompt('Reason for rejection (optional):');
    if (notes === null) return;
    
    fetch('../api/approve_reason.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            record_id: recordId,
            entry_type: entryType,
            approval_status: 'rejected',
            admin_notes: notes
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Reason rejected');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(err => alert('Error: ' + err));
}
</script>
</body>
</html>
