<?php
/**
 * KPI and Report Validation Test Script
 * Run this via CLI or browser to validate KPI queries and report data
 * Usage: php tests/validate_kpis.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$startDate = date('Y-m-d', strtotime('-30 days'));
$endDate = date('Y-m-d');

echo "=== DTR System KPI & Report Validation ===\n";
echo "Test Date Range: $startDate to $endDate\n";
echo str_repeat('=', 50) . "\n\n";

// Test 1: On-Time Rate
echo "[TEST 1] On-Time Rate\n";
try {
    $result = kpi_on_time_rate($conn, $startDate, $endDate);
    echo "Status: OK\n";
    echo "  On-Time Entries: " . $result['numerator'] . "\n";
    echo "  Total Entries: " . $result['denominator'] . "\n";
    echo "  Percentage: " . ($result['pct'] !== null ? $result['pct'] . '%' : 'N/A') . "\n";
} catch (Exception $e) {
    echo "Status: FAIL - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 2: Average Daily Hours
echo "[TEST 2] Average Daily Hours\n";
try {
    $result = kpi_average_daily_hours($conn, $startDate, $endDate);
    echo "Status: OK\n";
    echo "  Average Hours: " . ($result['avg_hours'] !== null ? $result['avg_hours'] : 'N/A') . " hrs\n";
} catch (Exception $e) {
    echo "Status: FAIL - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 3: Total Overtime
echo "[TEST 3] Total Overtime Hours\n";
try {
    $result = kpi_total_overtime_hours($conn, $startDate, $endDate);
    echo "Status: OK\n";
    echo "  Overtime Hours: " . $result['overtime_hours'] . " hrs\n";
    echo "  Overtime Minutes: " . $result['overtime_minutes'] . " mins\n";
} catch (Exception $e) {
    echo "Status: FAIL - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 4: Average Lateness
echo "[TEST 4] Average Lateness\n";
try {
    $result = kpi_average_lateness($conn, $startDate, $endDate);
    echo "Status: OK\n";
    echo "  Average Lateness: " . ($result['avg_late_minutes'] !== null ? $result['avg_late_minutes'] . ' mins' : 'N/A') . "\n";
} catch (Exception $e) {
    echo "Status: FAIL - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 5: Late Incidents Count
echo "[TEST 5] Late Incidents Count\n";
try {
    $result = kpi_late_incidents_count($conn, $startDate, $endDate);
    echo "Status: OK\n";
    echo "  Total Late Incidents: " . $result['late_incidents'] . "\n";
} catch (Exception $e) {
    echo "Status: FAIL - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 6: Pending Reasons Count
echo "[TEST 6] Pending Reasons Count\n";
try {
    $result = kpi_pending_reasons_count($conn, $startDate, $endDate);
    echo "Status: OK\n";
    echo "  Pending Reasons: " . $result['pending_reasons'] . "\n";
} catch (Exception $e) {
    echo "Status: FAIL - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 7: Database Connection
echo "[TEST 7] Database Connection\n";
try {
    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM time_record");
    $row = $stmt->fetch();
    echo "Status: OK\n";
    echo "  Total Records in DB: " . $row['cnt'] . "\n";
} catch (Exception $e) {
    echo "Status: FAIL - " . $e->getMessage() . "\n";
}
echo "\n";

// Test 8: Required Helper Functions
echo "[TEST 8] Helper Functions Availability\n";
$helpers = [
    'calculateStatus',
    'calculateClockOutStatus',
    'getTotalHours',
    'formatTime',
    'formatDate',
    'kpi_on_time_rate',
    'kpi_average_daily_hours',
    'kpi_total_overtime_hours',
    'kpi_average_lateness',
    'kpi_late_incidents_count',
    'kpi_pending_reasons_count'
];
$missing = [];
foreach ($helpers as $fn) {
    if (!function_exists($fn)) $missing[] = $fn;
}
if (empty($missing)) {
    echo "Status: OK\n";
    echo "  All " . count($helpers) . " helper functions available\n";
} else {
    echo "Status: FAIL\n";
    echo "  Missing functions: " . implode(', ', $missing) . "\n";
}
echo "\n";

echo str_repeat('=', 50) . "\n";
echo "Validation Complete!\n";
echo "\nNext Steps:\n";
echo "1. Verify all tests show OK status\n";
echo "2. Run SQL migrations: docs/MIGRATE.sql and docs/views.sql\n";
echo "3. Access admin dashboards:\n";
echo "   - KPIs: /admin/kpi_dashboard.php\n";
echo "   - Reports: /admin/reports.php\n";
echo "   - Manage Reasons: /admin/manage_reasons.php\n";
echo "4. Test printables: /print/record.php?id=1, /print/monthly_timesheet.php?employee_id=E001&year=2025&month=11\n";
?>
