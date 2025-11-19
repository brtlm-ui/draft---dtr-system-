<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireEmployeeLogin();

// Get employee info
$stmt = $conn->prepare("SELECT * FROM employee WHERE employee_id = ?");
$stmt->execute([$_SESSION['employee_id']]);
$employee = $stmt->fetch();

// Get filter parameters
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // First day of current month
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t'); // Last day of current month

// Get time records with official time
$stmt = $conn->prepare("
    SELECT tr.*, ot.am_time_in, ot.am_time_out, ot.pm_time_in, ot.pm_time_out, ot.grace_period_minutes
    FROM time_record tr
    LEFT JOIN official_time ot ON tr.employee_id = ot.employee_id AND ot.day_of_week = DAYNAME(tr.work_date)
    WHERE tr.employee_id = ? 
    AND DATE(tr.work_date) BETWEEN ? AND ?
    ORDER BY tr.work_date DESC
");
$stmt->execute([$_SESSION['employee_id'], $startDate, $endDate]);
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Time Records - DTR System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <!-- Navbar -->
   <?php require_once '../includes/header.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>My Time Records</h2>
            <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>

        <!-- Filter Card -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo $startDate; ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo $endDate; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Records Table -->
        <div class="card">
            <div class="card-body">
                <?php if (count($records) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>AM In</th>
                                    <th>AM In Status</th>
                                    <th>AM Out</th>
                                    <th>AM Out Status</th>
                                    <th>PM In</th>
                                    <th>PM In Status</th>
                                    <th>PM Out</th>
                                    <th>PM Out Status</th>
                                    <th>Total Hours</th>
                                    <th>Edited</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($records as $record): ?>
                                    <?php
                                    $amHours = getTotalHours($record['clock_in_am'], $record['clock_out_am']);
                                    $pmHours = getTotalHours($record['clock_in_pm'], $record['clock_out_pm']);
                                    $totalHours = $amHours + $pmHours;
                                    ?>
                                    <tr>
                                        <td><?php echo formatDate($record['work_date'], 'M d, Y'); ?></td>
                                        <td><?php echo formatTime($record['clock_in_am']); ?></td>
                                        <td>
                                            <?php if ($record['am_in_status']): ?>
                                                <span class="badge" style="<?php echo getBadgeStyle($record['am_in_status']); ?>">
                                                    <?php echo $record['am_in_status']; ?>
                                                </span>
                                                <div class="small text-muted">
                                                    <?php
                                                        if ($record['am_in_diff_minutes'] !== null) {
                                                            $mins = abs($record['am_in_diff_minutes']);
                                                            if ($record['am_in_status'] === 'LATE') {
                                                                echo "LATE by " . $mins . " mins";
                                                            } else {
                                                                echo "On time";
                                                            }
                                                        }
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatTime($record['clock_out_am']); ?></td>
                                        <td>
                                            <?php if ($record['am_out_status']): ?>
                                                <span class="badge" style="<?php echo getBadgeStyle($record['am_out_status']); ?>">
                                                    <?php echo $record['am_out_status']; ?>
                                                </span>
                                                <div class="small text-muted">
                                                    <?php
                                                        if ($record['am_out_diff_minutes'] !== null) {
                                                            $mins = abs($record['am_out_diff_minutes']);
                                                            if ($record['am_out_status'] === 'EARLY LEAVE') {
                                                                echo "Early by " . $mins . " mins";
                                                            } elseif ($record['am_out_status'] === 'OVERTIME') {
                                                                echo "Overtime - " . $mins . " mins";
                                                            } else {
                                                                echo "On time";
                                                            }
                                                        }
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatTime($record['clock_in_pm']); ?></td>
                                        <td>
                                            <?php if ($record['pm_in_status']): ?>
                                                <span class="badge" style="<?php echo getBadgeStyle($record['pm_in_status']); ?>">
                                                    <?php echo $record['pm_in_status']; ?>
                                                </span>
                                                <div class="small text-muted">
                                                    <?php
                                                        if ($record['pm_in_diff_minutes'] !== null) {
                                                            $mins = abs($record['pm_in_diff_minutes']);
                                                            if ($record['pm_in_status'] === 'LATE') {
                                                                echo "LATE by " . $mins . " mins";
                                                            } else {
                                                                echo "On time";
                                                            }
                                                        }
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatTime($record['clock_out_pm']); ?></td>
                                        <td>
                                            <?php if ($record['pm_out_status']): ?>
                                                <span class="badge" style="<?php echo getBadgeStyle($record['pm_out_status']); ?>">
                                                    <?php echo $record['pm_out_status']; ?>
                                                </span>
                                                <div class="small text-muted">
                                                    <?php
                                                        if ($record['pm_out_diff_minutes'] !== null) {
                                                            $mins = abs($record['pm_out_diff_minutes']);
                                                            if ($record['pm_out_status'] === 'EARLY LEAVE') {
                                                                echo "Early by " . $mins . " mins";
                                                            } elseif ($record['pm_out_status'] === 'OVERTIME') {
                                                                echo "Overtime - " . $mins . " mins";
                                                            } else {
                                                                echo "On time";
                                                            }
                                                        }
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo number_format($totalHours, 2); ?> hrs</td>
                                        <td>
                                            <?php if ($record['is_edited']): ?>
                                                <span class="badge bg-info" title="<?php echo htmlspecialchars($record['admin_notes']); ?>">
                                                    Edited
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary -->
                    <div class="mt-4 p-3 bg-light rounded">
                        <h5>Summary</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <strong>Total Records:</strong> <?php echo count($records); ?> days
                            </div>
                            <div class="col-md-4">
                                <strong>Total Hours:</strong> 
                                <?php 
                                $totalAllHours = 0;
                                foreach ($records as $record) {
                                    $totalAllHours += getTotalHours($record['clock_in_am'], $record['clock_out_am']);
                                    $totalAllHours += getTotalHours($record['clock_in_pm'], $record['clock_out_pm']);
                                }
                                echo number_format($totalAllHours, 2);
                                ?> hours
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        No time records found for the selected date range.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>