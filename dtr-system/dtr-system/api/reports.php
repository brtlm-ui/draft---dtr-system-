<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Only admin can access reports (use session helpers)
if (!isAdminLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? 'preview_daily';
$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$employeeId = $_GET['employee_id'] ?? null;
$format = $_GET['format'] ?? 'json';

try {
    // Base filters
    $params = [$startDate, $endDate];
    $employeeFilter = '';
    if ($employeeId) { $employeeFilter = ' AND tr.employee_id = ?'; $params[] = $employeeId; }

    $selectCols = "tr.record_id, tr.employee_id, e.first_name, e.last_name, tr.work_date,
        tr.clock_in_am, tr.am_in_status, tr.am_in_diff_minutes, tr.am_in_reason, tr.am_in_reason_status,
        tr.clock_out_am, tr.am_out_status, tr.am_out_diff_minutes, tr.am_out_reason, tr.am_out_reason_status,
        tr.clock_in_pm, tr.pm_in_status, tr.pm_in_diff_minutes, tr.pm_in_reason, tr.pm_in_reason_status,
        tr.clock_out_pm, tr.pm_out_status, tr.pm_out_diff_minutes, tr.pm_out_reason, tr.pm_out_reason_status";

    $sql = "SELECT {$selectCols} FROM time_record tr JOIN employee e ON tr.employee_id = e.employee_id
            WHERE DATE(tr.work_date) BETWEEN ? AND ?" . $employeeFilter . " ORDER BY tr.work_date DESC";

    // Preview: return first 200 rows JSON
    if ($action === 'preview_daily') {
        $stmt = $conn->prepare($sql . ' LIMIT 200');
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'count' => count($rows), 'rows' => $rows]);
        exit();
    }

    // Export CSV
    if ($action === 'export_daily') {
        // Stream CSV
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="daily_attendance_' . $startDate . '_to_' . $endDate . '.csv"');
        $output = fopen('php://output', 'w');
        // header row
        $headers = ['record_id','employee_id','name','work_date',
            'clock_in_am','am_in_status','am_in_diff_minutes','am_in_reason','am_in_reason_status',
            'clock_out_am','am_out_status','am_out_diff_minutes','am_out_reason','am_out_reason_status',
            'clock_in_pm','pm_in_status','pm_in_diff_minutes','pm_in_reason','pm_in_reason_status',
            'clock_out_pm','pm_out_status','pm_out_diff_minutes','pm_out_reason','pm_out_reason_status'];
        fputcsv($output, $headers);

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $name = $row['first_name'] . ' ' . $row['last_name'];
            $line = [
                $row['record_id'], $row['employee_id'], $name, $row['work_date'],
                $row['clock_in_am'], $row['am_in_status'], $row['am_in_diff_minutes'], $row['am_in_reason'], $row['am_in_reason_status'],
                $row['clock_out_am'], $row['am_out_status'], $row['am_out_diff_minutes'], $row['am_out_reason'], $row['am_out_reason_status'],
                $row['clock_in_pm'], $row['pm_in_status'], $row['pm_in_diff_minutes'], $row['pm_in_reason'], $row['pm_in_reason_status'],
                $row['clock_out_pm'], $row['pm_out_status'], $row['pm_out_diff_minutes'], $row['pm_out_reason'], $row['pm_out_reason_status']
            ];
            fputcsv($output, $line);
        }
        fclose($output);
        exit();
    }

    // Other report actions can be added (monthly_timesheet, exceptions, overtime, reason_audit)
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unknown action']);

} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
