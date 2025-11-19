<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$employeeId = $_GET['employee_id'] ?? null;
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');

if (!$employeeId) { echo 'employee_id is required'; exit; }

// Basic permission: admin or same employee
$allow = false;
if (isAdminLoggedIn()) $allow = true;
if (isset($_SESSION['employee_id']) && $_SESSION['employee_id'] == $employeeId) $allow = true;
if (!$allow) { echo 'Unauthorized'; exit; }

$startDate = date('Y-m-d', strtotime("{$year}-{$month}-01"));
$endDate = date('Y-m-t', strtotime($startDate));

$stmt = $conn->prepare("SELECT tr.*, e.first_name, e.last_name FROM time_record tr JOIN employee e ON tr.employee_id = e.employee_id WHERE tr.employee_id = ? AND DATE(tr.work_date) BETWEEN ? AND ? ORDER BY tr.work_date ASC");
$stmt->execute([$employeeId, $startDate, $endDate]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build day map
$daysInMonth = date('t', strtotime($startDate));
$map = [];
foreach ($rows as $r) $map[date('j', strtotime($r['work_date']))] = $r;

$stmtEmp = $conn->prepare("SELECT employee_id, CONCAT(first_name,' ',last_name) as name FROM employee WHERE employee_id = ?");
$stmtEmp->execute([$employeeId]);
$emp = $stmtEmp->fetch();

?><!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Monthly Timesheet - <?php echo htmlspecialchars($emp['name'] ?? ''); ?></title>
  <link rel="stylesheet" href="/dtr-system/assets/css/print.css">
</head>
<body>
<div class="container-print">
    <div class="header">
        <img src="/dtr-system/assets/images/logo.png" alt="Company" class="company-logo" onerror="this.style.display='none'">
        <h2>Monthly Timesheet</h2>
        <div><?php echo htmlspecialchars($emp['name'] ?? ''); ?> — <?php echo htmlspecialchars($employeeId); ?></div>
        <div class="small">Period: <?php echo date('F Y', strtotime($startDate)); ?></div>
    </div>

    <table class="table-print">
        <thead>
            <tr>
                <th>Date</th>
                <th>AM In</th>
                <th>AM Out</th>
                <th>PM In</th>
                <th>PM Out</th>
                <th>Total Hours</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totalHours = 0;
            for ($d = 1; $d <= $daysInMonth; $d++):
                $day = sprintf('%02d', $d);
                $fullDate = date('Y-m-d', strtotime("{$year}-{$month}-{$day}"));
                $r = $map[$d] ?? null;
                $amHours = $r ? getTotalHours($r['clock_in_am'], $r['clock_out_am']) : 0;
                $pmHours = $r ? getTotalHours($r['clock_in_pm'], $r['clock_out_pm']) : 0;
                $dayTotal = $amHours + $pmHours;
                $totalHours += $dayTotal;
            ?>
                <tr>
                    <td><?php echo date('M d, Y', strtotime($fullDate)); ?></td>
                    <td><?php echo $r ? formatTime($r['clock_in_am']) : '--'; ?></td>
                    <td><?php echo $r ? formatTime($r['clock_out_am']) : '--'; ?></td>
                    <td><?php echo $r ? formatTime($r['clock_in_pm']) : '--'; ?></td>
                    <td><?php echo $r ? formatTime($r['clock_out_pm']) : '--'; ?></td>
                    <td><?php echo number_format($dayTotal,2); ?></td>
                    <td><?php echo $r ? htmlspecialchars(($r['am_in_status']!='ON TIME' ? $r['am_in_status'].' ' : '').($r['pm_in_status']!='ON TIME' ? $r['pm_in_status'] : '')) : ''; ?></td>
                </tr>
            <?php endfor; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5">Monthly Total</th>
                <th><?php echo number_format($totalHours,2); ?></th>
                <th></th>
            </tr>
        </tfoot>
    </table>

    <div class="signature">
        <div class="box">_______________________<br>Employee Signature</div>
        <div class="box">_______________________<br>Supervisor Signature</div>
    </div>

</div>
</body>
</html>