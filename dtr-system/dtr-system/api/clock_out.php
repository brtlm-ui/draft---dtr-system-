<?php
session_start();
require_once '../config/timezone.php';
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

$input = json_decode(file_get_contents('php://input'), true);
$period = $input['period'] ?? '';
$employeeId = $_SESSION['employee_id'];

if (empty($period)) {
    echo json_encode(['success' => false, 'message' => 'Period not specified']);
    exit();
}

try {
    // Get today's record
    $todayRecord = getTodayRecord($conn, $employeeId);

    if (!$todayRecord) {
        echo json_encode(['success' => false, 'message' => 'No clock-in record found for today']);
        exit();
    }

    $currentDateTime = date('Y-m-d H:i:s');
    $dayOfWeek = getDayOfWeek($currentDateTime);
    $officialTime = getOfficialTime($conn, $employeeId, $dayOfWeek);

    if ($period === 'am') {
        // Clock out AM
        if ($todayRecord['clock_out_am']) {
            echo json_encode(['success' => false, 'message' => 'Already clocked out for AM']);
            exit();
        }

        // Calculate AM OUT status (check for early leave)
        $officialAMOut = date('Y-m-d') . ' ' . $officialTime['am_time_out'];
        $amOutStatus = calculateClockOutStatus($currentDateTime, $officialAMOut, $officialTime['grace_period_minutes']);

        // Compute minute difference and human readable text
        $amDiffMins = getMinutesDifference($currentDateTime, $officialAMOut);
        $amDiffText = differenceText($currentDateTime, $officialAMOut, $amOutStatus);

        // Save AM clock out, its status and diff minutes
        $stmt = $conn->prepare("UPDATE time_record SET clock_out_am = ?, am_out_status = ?, am_out_diff_minutes = ? WHERE record_id = ?");
        $stmt->execute([$currentDateTime, $amOutStatus, $amDiffMins, $todayRecord['record_id']]);

        echo json_encode([
            'success' => true,
            'message' => 'AM clock out successful',
            'time' => formatTime($currentDateTime),
            'status' => $amOutStatus,
            'difference_minutes' => is_null($amDiffMins) ? null : (int) $amDiffMins,
            'difference_text' => $amDiffText
        ]);

    } elseif ($period === 'pm_in') {
        // Clock in PM
        if (!$todayRecord['clock_out_am']) {
            echo json_encode(['success' => false, 'message' => 'Please clock out AM first']);
            exit();
        }

        if ($todayRecord['clock_in_pm']) {
            echo json_encode(['success' => false, 'message' => 'Already clocked in for PM']);
            exit();
        }

        // Calculate PM IN status
        $officialPMIn = date('Y-m-d') . ' ' . $officialTime['pm_time_in'];
        $pmInStatus = calculateStatus($currentDateTime, $officialPMIn, $officialTime['grace_period_minutes']);

        $pmInDiffMins = getMinutesDifference($currentDateTime, $officialPMIn);
        $pmInDiffText = differenceText($currentDateTime, $officialPMIn, $pmInStatus);

        // Save PM in and diff
        $stmt = $conn->prepare("UPDATE time_record SET clock_in_pm = ?, pm_in_status = ?, pm_in_diff_minutes = ? WHERE record_id = ?");
        $stmt->execute([$currentDateTime, $pmInStatus, $pmInDiffMins, $todayRecord['record_id']]);

        echo json_encode([
            'success' => true,
            'message' => 'PM clock in successful',
            'time' => formatTime($currentDateTime),
            'status' => $pmInStatus,
            'difference_minutes' => is_null($pmInDiffMins) ? null : (int) $pmInDiffMins,
            'difference_text' => $pmInDiffText
        ]);

    } elseif ($period === 'pm') {
        // Clock out PM
        if (!$todayRecord['clock_in_pm']) {
            echo json_encode(['success' => false, 'message' => 'Please clock in PM first']);
            exit();
        }

        if ($todayRecord['clock_out_pm']) {
            echo json_encode(['success' => false, 'message' => 'Already clocked out for PM']);
            exit();
        }

        // Calculate PM OUT status (check for overtime or early leave)
        $officialPMOut = date('Y-m-d') . ' ' . $officialTime['pm_time_out'];
        $pmOutStatus = calculateClockOutStatus($currentDateTime, $officialPMOut, $officialTime['grace_period_minutes']);

        $pmOutDiffMins = getMinutesDifference($currentDateTime, $officialPMOut);
        $pmOutDiffText = differenceText($currentDateTime, $officialPMOut, $pmOutStatus);

        // Save PM out, status and diff
        $stmt = $conn->prepare("UPDATE time_record SET clock_out_pm = ?, pm_out_status = ?, pm_out_diff_minutes = ? WHERE record_id = ?");
        $stmt->execute([$currentDateTime, $pmOutStatus, $pmOutDiffMins, $todayRecord['record_id']]);

        echo json_encode([
            'success' => true,
            'message' => 'PM clock out successful',
            'time' => formatTime($currentDateTime),
            'status' => $pmOutStatus,
            'difference_minutes' => is_null($pmOutDiffMins) ? null : (int) $pmOutDiffMins,
            'difference_text' => $pmOutDiffText
        ]);

    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid period']);
    }

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>