<?php
/**
 * Calculate attendance status (LATE, ON TIME, OVERTIME, etc.)
 */
function calculateStatus($clockTime, $officialTime, $gracePeriodMinutes = 15) {
    if (!$clockTime || !$officialTime) {
        return 'ABSENT';
    }
    
    $clock = new DateTime($clockTime);
    $official = new DateTime($officialTime);
    $graceTime = clone $official;
    $graceTime->modify("+{$gracePeriodMinutes} minutes");
    
    // For clock in - check if late
    if ($clock > $graceTime) {
        return 'LATE';
    }
    
    return 'ON TIME';
}

/**
 * Calculate overtime status
 */
function calculateOvertimeStatus($clockOutTime, $officialTimeOut) {
    if (!$clockOutTime || !$officialTimeOut) {
        return 'ON TIME';
    }
    
    $clockOut = new DateTime($clockOutTime);
    $officialOut = new DateTime($officialTimeOut);
    
    // If clocked out after official time, it's overtime
    if ($clockOut > $officialOut) {
        return 'OVERTIME';
    }
    
    return 'ON TIME';
}

/**
 * Mask name for privacy (e.g., "Edward" becomes "Edw***")
 */
function maskName($name) {
    if (strlen($name) <= 3) {
        return $name;
    }
    
    $visible = substr($name, 0, 3);
    $masked = str_repeat('*', strlen($name) - 3);
    
    return $visible . $masked;
}

/**
 * Format datetime to readable time
 */
function formatTime($datetime, $format = 'h:i A') {
    if (!$datetime) {
        return '--';
    }
    
    $date = new DateTime($datetime);
    // Don't convert timezone - times are already stored in app timezone (Asia/Manila)
    return $date->format($format);
}

/**
 * Format datetime to readable date
 */
function formatDate($datetime, $format = 'F d, Y') {
    if (!$datetime) {
        return '--';
    }
    
    $date = new DateTime($datetime);
    return $date->format($format);
}

/**
 * Calculate total hours between two times
 */
function getTotalHours($clockIn, $clockOut) {
    if (!$clockIn || !$clockOut) {
        return 0;
    }
    
    $start = new DateTime($clockIn);
    $end = new DateTime($clockOut);
    $interval = $start->diff($end);
    
    $hours = $interval->h + ($interval->days * 24);
    $minutes = $interval->i;
    
    return round($hours + ($minutes / 60), 2);
}

/**
 * Get day of week from date
 */
function getDayOfWeek($date) {
    $datetime = new DateTime($date);
    return $datetime->format('l'); // Returns full day name (e.g., "Monday")
}

/**
 * Check if employee has already clocked in today
 */
function hasClockInToday($conn, $employeeId) {
    $today = date('Y-m-d');
    
    $stmt = $conn->prepare("
        SELECT record_id 
        FROM time_record 
        WHERE employee_id = ? 
        AND DATE(clock_in_am) = ?
    ");
    
    $stmt->execute([$employeeId, $today]);
    return $stmt->fetch() !== false;
}

/**
 * Get today's time record for employee
 */
function getTodayRecord($conn, $employeeId) {
    $today = date('Y-m-d');
    
    $stmt = $conn->prepare("
        SELECT * 
        FROM time_record 
        WHERE employee_id = ? 
        AND DATE(COALESCE(clock_in_am, clock_in_pm, created_at)) = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    
    $stmt->execute([$employeeId, $today]);
    return $stmt->fetch();
}

/**
 * Get official time for employee on specific day
 */
function getOfficialTime($conn, $employeeId, $dayOfWeek) {
    $stmt = $conn->prepare("
        SELECT * 
        FROM official_time 
        WHERE employee_id = ? 
        AND day_of_week = ? 
        AND is_active = 1
    ");
    
    $stmt->execute([$employeeId, $dayOfWeek]);
    return $stmt->fetch();
}

/**
 * Sanitize input
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Generate alert message HTML
 */
function alertMessage($message, $type = 'info') {
    $alertClass = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    
    $class = $alertClass[$type] ?? 'alert-info';
    
    return "<div class='alert {$class} alert-dismissible fade show' role='alert'>
                {$message}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

/**
 * Calculate clock OUT status (for early leave, overtime, on time)
 */
function calculateClockOutStatus($clockTime, $officialTime, $gracePeriodMinutes = 15) {
    if (!$clockTime || !$officialTime) {
        return 'ON TIME';
    }
    
    $clock = new DateTime($clockTime);
    $official = new DateTime($officialTime);
    $graceTime = clone $official;
    $graceTime->modify("+{$gracePeriodMinutes} minutes");
    
    // If clocked out before official time = EARLY LEAVE
    if ($clock < $official) {
        return 'EARLY LEAVE';
    }
    
    // If clocked out after grace time = OVERTIME
    if ($clock > $graceTime) {
        return 'OVERTIME';
    }
    
    // Otherwise ON TIME
    return 'ON TIME';
}

/**
 * Get difference in minutes between two datetimes (timeA - timeB)
 * Returns integer minutes (positive or negative)
 */
function getMinutesDifference($timeA, $timeB) {
    if (!$timeA || !$timeB) return null;
    $a = new DateTime($timeA);
    $b = new DateTime($timeB);
    $diff = $a->getTimestamp() - $b->getTimestamp();
    return (int) round($diff / 60);
}

/**
 * Human readable difference text for a clock entry
 * type: 'in' or 'out' (for semantics)
 */
function differenceText($clockTime, $officialTime, $status) {
    if (!$clockTime || !$officialTime || !$status) return '';
    $minutes = abs(getMinutesDifference($clockTime, $officialTime));

    if ($status === 'LATE') {
        return "LATE by {$minutes} mins";
    }
    if ($status === 'EARLY LEAVE') {
        return "EARLY LEAVE - {$minutes} mins undertime";
    }
    if ($status === 'OVERTIME') {
        return "OVERTIME - {$minutes} mins";
    }
    return 'ON TIME';
}

/**
 * Return inline CSS style for badge background based on status.
 * Uses the color palette requested by the user.
 */
function getBadgeStyle($status) {
    $map = [
        'LATE' => '#DC2626',        // red
        'EARLY LEAVE' => '#F97316', // orange
        'ON TIME' => '#10B981',     // green
        'OVERTIME' => '#3B82F6'     // blue
    ];

    $color = $map[$status] ?? '#6B7280'; // gray fallback
    return "background-color: {$color}; color: #ffffff;";
}

/**
 * KPI helper functions
 * Each function accepts a PDO connection plus a date range and optional employee filter.
 */

/**
 * On-time rate (percentage) across clock-in entries in range
 */
function kpi_on_time_rate($conn, $startDate, $endDate, $employeeId = null) {
    $params = [$startDate, $endDate];
    $employeeFilter = '';
    if ($employeeId) { $employeeFilter = ' AND tr.employee_id = ?'; $params[] = $employeeId; }

    $sql = "SELECT 
        SUM(CASE WHEN tr.am_in_status = 'ON TIME' THEN 1 ELSE 0 END) AS am_on_time,
        SUM(CASE WHEN tr.pm_in_status = 'ON TIME' THEN 1 ELSE 0 END) AS pm_on_time,
        SUM(CASE WHEN tr.clock_in_am IS NOT NULL THEN 1 ELSE 0 END) AS am_total,
        SUM(CASE WHEN tr.clock_in_pm IS NOT NULL THEN 1 ELSE 0 END) AS pm_total
        FROM time_record tr
        WHERE DATE(tr.work_date) BETWEEN ? AND ?" . $employeeFilter;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    $onTime = ($row['am_on_time'] ?? 0) + ($row['pm_on_time'] ?? 0);
    $total = ($row['am_total'] ?? 0) + ($row['pm_total'] ?? 0);
    $pct = $total > 0 ? round(($onTime / $total) * 100, 2) : null;

    return ['numerator' => (int)$onTime, 'denominator' => (int)$total, 'pct' => $pct];
}

/**
 * Average daily hours per record (across records in range)
 */
function kpi_average_daily_hours($conn, $startDate, $endDate, $employeeId = null) {
    $params = [$startDate, $endDate];
    $employeeFilter = '';
    if ($employeeId) { $employeeFilter = ' AND tr.employee_id = ?'; $params[] = $employeeId; }

    $sql = "SELECT AVG((
        COALESCE(TIMESTAMPDIFF(MINUTE, tr.clock_in_am, tr.clock_out_am),0) +
        COALESCE(TIMESTAMPDIFF(MINUTE, tr.clock_in_pm, tr.clock_out_pm),0)
    )/60) AS avg_hours
    FROM time_record tr
    WHERE DATE(tr.work_date) BETWEEN ? AND ?" . $employeeFilter;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return ['avg_hours' => $row && $row['avg_hours'] !== null ? round((float)$row['avg_hours'], 2) : null];
}

/**
 * Total overtime hours (sum of positive overtime diffs stored in pm_out_diff_minutes and am_out_diff_minutes)
 */
function kpi_total_overtime_hours($conn, $startDate, $endDate, $employeeId = null) {
    $params = [$startDate, $endDate];
    $employeeFilter = '';
    if ($employeeId) { $employeeFilter = ' AND employee_id = ?'; $params[] = $employeeId; }

    $sql = "SELECT 
        SUM(CASE WHEN pm_out_diff_minutes > 0 AND pm_out_status = 'OVERTIME' THEN pm_out_diff_minutes ELSE 0 END) AS pm_ot,
        SUM(CASE WHEN am_out_diff_minutes > 0 AND am_out_status = 'OVERTIME' THEN am_out_diff_minutes ELSE 0 END) AS am_ot
        FROM time_record
        WHERE DATE(work_date) BETWEEN ? AND ?" . $employeeFilter;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    $minutes = ($row['pm_ot'] ?? 0) + ($row['am_ot'] ?? 0);
    return ['overtime_hours' => round($minutes / 60, 2), 'overtime_minutes' => (int)$minutes];
}

/**
 * Average lateness in minutes for LATE entries
 */
function kpi_average_lateness($conn, $startDate, $endDate, $employeeId = null) {
    $params = [$startDate, $endDate];
    $employeeFilter = '';
    if ($employeeId) { $employeeFilter = ' AND employee_id = ?'; $params[] = $employeeId; }

    $sql = "SELECT 
        AVG(CASE WHEN am_in_status = 'LATE' THEN am_in_diff_minutes END) AS avg_am_late,
        AVG(CASE WHEN pm_in_status = 'LATE' THEN pm_in_diff_minutes END) AS avg_pm_late
        FROM time_record
        WHERE DATE(work_date) BETWEEN ? AND ?" . $employeeFilter;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    $am = $row && $row['avg_am_late'] !== null ? round((float)$row['avg_am_late'],2) : null;
    $pm = $row && $row['avg_pm_late'] !== null ? round((float)$row['avg_pm_late'],2) : null;

    if ($am !== null && $pm !== null) {
        $combined = round(($am + $pm) / 2, 2);
    } else {
        $combined = $am ?? $pm ?? null;
    }

    return ['avg_late_minutes' => $combined, 'avg_am_late' => $am, 'avg_pm_late' => $pm];
}

/**
 * Count late incidents
 */
function kpi_late_incidents_count($conn, $startDate, $endDate, $employeeId = null) {
    $params = [$startDate, $endDate];
    $employeeFilter = '';
    if ($employeeId) { $employeeFilter = ' AND employee_id = ?'; $params[] = $employeeId; }

    $sql = "SELECT 
        SUM(CASE WHEN am_in_status = 'LATE' THEN 1 ELSE 0 END) AS am_late,
        SUM(CASE WHEN pm_in_status = 'LATE' THEN 1 ELSE 0 END) AS pm_late
        FROM time_record
        WHERE DATE(work_date) BETWEEN ? AND ?" . $employeeFilter;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    $count = ($row['am_late'] ?? 0) + ($row['pm_late'] ?? 0);
    return ['late_incidents' => (int)$count];
}

/**
 * Pending reasons count
 */
function kpi_pending_reasons_count($conn, $startDate, $endDate, $employeeId = null) {
    $params = [$startDate, $endDate];
    $employeeFilter = '';
    if ($employeeId) { $employeeFilter = ' AND employee_id = ?'; $params[] = $employeeId; }

    $sql = "SELECT COUNT(*) as cnt FROM time_record WHERE DATE(work_date) BETWEEN ? AND ? AND (
        am_in_reason_status = 'pending' OR am_out_reason_status = 'pending' OR pm_in_reason_status = 'pending' OR pm_out_reason_status = 'pending')" . $employeeFilter;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();

    return ['pending_reasons' => (int)($row['cnt'] ?? 0)];
}

?>