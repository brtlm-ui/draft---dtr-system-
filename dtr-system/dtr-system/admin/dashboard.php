<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdminLogin();

// --- KPI defaults & retrieval ---
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-29 days', strtotime($endDate)));
$employeeId = $_GET['employee_id'] ?? null;

$onTime = kpi_on_time_rate($conn, $startDate, $endDate, $employeeId);
$avgHours = kpi_average_daily_hours($conn, $startDate, $endDate, $employeeId);
$overtime = kpi_total_overtime_hours($conn, $startDate, $endDate, $employeeId);
$avgLateness = kpi_average_lateness($conn, $startDate, $endDate, $employeeId);
$lateCount = kpi_late_incidents_count($conn, $startDate, $endDate, $employeeId);
$pendingReasonsKpi = kpi_pending_reasons_count($conn, $startDate, $endDate, $employeeId);

// Employees for filter
$empStmt = $conn->query("SELECT employee_id, CONCAT(first_name, ' ', last_name) as name FROM employee WHERE is_active = 1 ORDER BY first_name");
$employees = $empStmt->fetchAll();

// Get statistics (legacy)
$stmt = $conn->query("SELECT COUNT(*) as total FROM employee WHERE is_active = 1");
$totalEmployees = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM time_record WHERE DATE(created_at) = CURDATE()");
$todayRecords = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM time_record");
$totalRecords = $stmt->fetch()['total'];

// Get pending reasons count
$stmt = $conn->query("
    SELECT COUNT(*) as total FROM time_record 
    WHERE (am_in_reason_status = 'pending' OR am_out_reason_status = 'pending' OR 
           pm_in_reason_status = 'pending' OR pm_out_reason_status = 'pending')
");
$pendingReasons = $stmt->fetch()['total'];

// Get recent records
$stmt = $conn->query("
    SELECT tr.*, e.first_name, e.last_name, e.employee_id as emp_id
    FROM time_record tr
    JOIN employee e ON tr.employee_id = e.employee_id
    ORDER BY tr.created_at DESC
    LIMIT 10
");
$recentRecords = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - DTR System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
    <!-- Navbar -->
    <?php
// Include header
require_once '../includes/header.php';
?>

    <div class="container-fluid mt-4">
        <div class="row">
            <?php require_once '../includes/sidebar.php'; ?>
            <!-- Main Content -->
            <div class="col-md-9">
                <div class="row">
                    <div class="col-12">
                        <h2 class="mb-4">Admin Dashboard</h2>
                    </div>
                </div>
                <!-- KPI Cards & Filters -->
                <div class="row mb-3">
                    <div class="col-12 d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">Key Performance Indicators</h4>
                        <form method="GET" class="row g-2 align-items-center">
                            <div class="col-auto">
                                <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>" class="form-control form-control-sm">
                            </div>
                            <div class="col-auto">
                                <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>" class="form-control form-control-sm">
                            </div>
                            <div class="col-auto">
                                <select name="employee_id" class="form-select form-select-sm">
                                    <option value="">All Employees</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?php echo $emp['employee_id']; ?>" <?php echo $employeeId == $emp['employee_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($emp['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-auto">
                                <button class="btn btn-primary btn-sm">Refresh</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="card p-3">
                            <h6>On-time Rate</h6>
                            <h4><?php echo $onTime['pct'] !== null ? $onTime['pct'] . '%' : '—'; ?></h4>
                            <small><?php echo $onTime['numerator']; ?> of <?php echo $onTime['denominator']; ?> entries</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-3">
                            <h6>Avg Daily Hours</h6>
                            <h4><?php echo $avgHours['avg_hours'] !== null ? $avgHours['avg_hours'] . ' hrs' : '—'; ?></h4>
                            <small>Average per record</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-3">
                            <h6>Total Overtime</h6>
                            <h4><?php echo $overtime['overtime_hours']; ?> hrs</h4>
                            <small><?php echo $overtime['overtime_minutes']; ?> minutes</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card p-3">
                            <h6>Pending Reasons</h6>
                            <h4><?php echo $pendingReasonsKpi['pending_reasons']; ?></h4>
                            <small><a href="manage_reasons.php">Manage Reasons</a></small>
                        </div>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-6">
                        <div class="card p-3">
                            <h6>Average Lateness (mins)</h6>
                            <h4><?php echo $avgLateness['avg_late_minutes'] !== null ? $avgLateness['avg_late_minutes'] . ' mins' : '—'; ?></h4>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card p-3">
                            <h6>Late Incidents</h6>
                            <h4><?php echo $lateCount['late_incidents']; ?></h4>
                        </div>
                    </div>
                </div>

                <!-- Trend Chart -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">On-time Rate (Daily)</h6>
                                <small class="text-muted">Last 30 days</small>
                            </div>
                            <div style="height:260px;">
                                <canvas id="onTimeChart" height="220"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Recent Records -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Recent Time Records</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                       <thead class="table-light">
    <tr>
        <th>Employee ID</th>
        <th>Name</th>
        <th>Date</th>
        <th>AM In</th>
        <th>AM In Status</th>
        <th>AM Out</th>
        <th>AM Out Status</th>
        <th>PM In</th>
        <th>PM In Status</th>
        <th>PM Out</th>
        <th>PM Out Status</th>
        <th>Actions</th>
    </tr>
</thead>
<tbody>
    <?php foreach ($recentRecords as $record): ?>
        <tr>
            <td><?php echo htmlspecialchars($record['emp_id']); ?></td>
            <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
            <td><?php echo formatDate($record['created_at'], 'M d, Y'); ?></td>
            <td><?php echo formatTime($record['clock_in_am']); ?></td>
            <td>
                <?php if ($record['am_in_status']): ?>
                    <span class="badge" style="<?php echo getBadgeStyle($record['am_in_status']); ?>">
                        <?php echo $record['am_in_status']; ?>
                    </span>
                    <div class="small text-muted">
                        <?php if ($record['clock_in_am']) {
                            $officialAMIn = date('Y-m-d', strtotime($record['clock_in_am'])) . ' ' . (isset($record['am_time_in']) ? $record['am_time_in'] : '00:00:00');
                            echo differenceText($record['clock_in_am'], $officialAMIn, $record['am_in_status']);
                        } ?>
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
                        <?php if ($record['clock_out_am']) {
                            $officialAMOut = date('Y-m-d', strtotime($record['clock_out_am'])) . ' ' . (isset($record['am_time_out']) ? $record['am_time_out'] : '00:00:00');
                            echo differenceText($record['clock_out_am'], $officialAMOut, $record['am_out_status']);
                        } ?>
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
                        <?php if ($record['clock_in_pm']) {
                            $officialPMIn = date('Y-m-d', strtotime($record['clock_in_pm'])) . ' ' . (isset($record['pm_time_in']) ? $record['pm_time_in'] : '00:00:00');
                            echo differenceText($record['clock_in_pm'], $officialPMIn, $record['pm_in_status']);
                        } ?>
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
                        <?php if ($record['clock_out_pm']) {
                            $officialPMOut = date('Y-m-d', strtotime($record['clock_out_pm'])) . ' ' . (isset($record['pm_time_out']) ? $record['pm_time_out'] : '00:00:00');
                            echo differenceText($record['clock_out_pm'], $officialPMOut, $record['pm_out_status']);
                        } ?>
                    </div>
                <?php endif; ?>
            </td>
            <td>
                <a href="edit_record.php?id=<?php echo $record['record_id']; ?>" 
                   class="btn btn-sm btn-warning">Edit</a>
            </td>
        </tr>
    <?php endforeach; ?>
</tbody>
                                    </table>
                                </div>
                                <div class="text-end">
                                    <a href="view_all_records.php" class="btn btn-primary">View All Records →</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Icons CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
    const start = '<?php echo $startDate; ?>';
    const end = '<?php echo $endDate; ?>';
    const employee = '<?php echo $employeeId; ?>';
    const url = new URL('../api/kpi_timeseries.php', window.location.origin + window.location.pathname);
    url.searchParams.set('metric','on_time_rate');
    url.searchParams.set('start_date', start);
    url.searchParams.set('end_date', end);
    if (employee) url.searchParams.set('employee_id', employee);

    fetch(url.toString())
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                console.error('KPI timeseries error', data.message);
                return;
            }
            const labels = data.labels || [];
            const values = data.values || [];
            const ctx = document.getElementById('onTimeChart');
            if (!ctx) return;
            new Chart(ctx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'On-time Rate (%)',
                        data: values,
                        spanGaps: true,
                        borderColor: 'rgba(59,130,246,1)',
                        backgroundColor: 'rgba(59,130,246,0.08)',
                        tension: 0.25,
                        pointRadius: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, max: 100 }, x: {} }
                }
            });
        })
        .catch(err => console.error('KPI timeseries fetch error', err));
})();
</script>
</body>
</html>