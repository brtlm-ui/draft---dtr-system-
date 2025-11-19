<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/functions.php';

// Allow admin or the employee themselves to print
$recordId = $_GET['id'] ?? null;
if (!$recordId) { echo 'Record ID required'; exit; }

$stmt = $conn->prepare("SELECT tr.*, e.first_name, e.last_name, e.employee_id as emp_id, e.position
    FROM time_record tr JOIN employee e ON tr.employee_id = e.employee_id WHERE tr.record_id = ?");
$stmt->execute([$recordId]);
$rec = $stmt->fetch();
if (!$rec) { echo 'Record not found'; exit; }

// Basic permission: allow if admin or same employee
$allow = false;
if (isAdminLoggedIn()) $allow = true;
if (isset($_SESSION['employee_id']) && $_SESSION['employee_id'] == $rec['employee_id']) $allow = true;
if (!$allow) { echo 'Unauthorized'; exit; }

?><!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Printable Record - <?php echo htmlspecialchars($rec['first_name'].' '.$rec['last_name']); ?></title>
  <link rel="stylesheet" href="../assets/css/print.css">
</head>
<body>
<div class="container-print">
    <div class="header">
        <img src="../assets/images/logo.png" alt="Company" class="company-logo" onerror="this.style.display='none'">
        <h2>Daily Time Record</h2>
        <div><?php echo htmlspecialchars($rec['first_name'].' '.$rec['last_name']); ?> — <?php echo htmlspecialchars($rec['emp_id']); ?></div>
        <div class="small">Date: <?php echo htmlspecialchars(date('F d, Y', strtotime($rec['work_date']))); ?></div>
    </div>

    <table class="table-print">
        <thead>
            <tr>
                <th>Period</th>
                <th>Time</th>
                <th>Status</th>
                <th>Difference</th>
                <th>Reason</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>AM In</td>
                <td><?php echo formatTime($rec['clock_in_am']); ?></td>
                <td><?php echo $rec['am_in_status']; ?></td>
                <td><?php echo $rec['am_in_diff_minutes'] !== null ? $rec['am_in_diff_minutes'].' mins' : '--'; ?></td>
                <td><?php echo htmlspecialchars($rec['am_in_reason']); ?></td>
            </tr>
            <tr>
                <td>AM Out</td>
                <td><?php echo formatTime($rec['clock_out_am']); ?></td>
                <td><?php echo $rec['am_out_status']; ?></td>
                <td><?php echo $rec['am_out_diff_minutes'] !== null ? $rec['am_out_diff_minutes'].' mins' : '--'; ?></td>
                <td><?php echo htmlspecialchars($rec['am_out_reason']); ?></td>
            </tr>
            <tr>
                <td>PM In</td>
                <td><?php echo formatTime($rec['clock_in_pm']); ?></td>
                <td><?php echo $rec['pm_in_status']; ?></td>
                <td><?php echo $rec['pm_in_diff_minutes'] !== null ? $rec['pm_in_diff_minutes'].' mins' : '--'; ?></td>
                <td><?php echo htmlspecialchars($rec['pm_in_reason']); ?></td>
            </tr>
            <tr>
                <td>PM Out</td>
                <td><?php echo formatTime($rec['clock_out_pm']); ?></td>
                <td><?php echo $rec['pm_out_status']; ?></td>
                <td><?php echo $rec['pm_out_diff_minutes'] !== null ? $rec['pm_out_diff_minutes'].' mins' : '--'; ?></td>
                <td><?php echo htmlspecialchars($rec['pm_out_reason']); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="signature">
        <div class="box">
            _______________________<br>
            Employee Signature
        </div>
        <div class="box">
            _______________________<br>
            Supervisor Signature
        </div>
    </div>

    <div class="no-print" style="margin-top:20px; text-align:center;">
        <button onclick="window.print()" class="btn btn-primary">Print</button>
    </div>
</div>
</body>
</html>