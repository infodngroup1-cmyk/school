<?php
session_start();
require_once 'db.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: account-holder-login.php');
    exit;
}

if (empty($_SESSION['holder_id']) || empty($_SESSION['holder_verified'])) {
    header('Location: account-holder-login.php');
    exit;
}

$holderRoleLower = strtolower(trim((string)($_SESSION['holder_role'] ?? '')));
if ($holderRoleLower !== 'patron') {
    header('Location: account-holder-login.php');
    exit;
}

$holderId    = (int)$_SESSION['holder_id'];
$holderName  = (string)($_SESSION['holder_name'] ?? 'Account Holder');
$holderRole  = (string)($_SESSION['holder_role'] ?? 'Patron');
$holderCode  = (string)($_SESSION['holder_code'] ?? '');
$holderPhone = (string)($_SESSION['holder_phone'] ?? '');
$holderEmail = (string)($_SESSION['holder_email'] ?? '');
$holderPhoto = (string)($_SESSION['holder_photo'] ?? '');
$schoolName  = (string)($_SESSION['holder_school'] ?? 'School');
$schoolLogo  = (string)($_SESSION['holder_logo'] ?? 'logo.png');
$shortSchool = function_exists('mb_strimwidth') ? mb_strimwidth($schoolName, 0, 24, '…') : substr($schoolName, 0, 24);

$schoolId = (int)($_SESSION['holder_school_id'] ?? 0);
if ($schoolId <= 0) {
    $s_acc = mysqli_prepare($conn, "SELECT school_id FROM account_holders WHERE id = ? LIMIT 1");
    if ($s_acc) {
        mysqli_stmt_bind_param($s_acc, "i", $holderId);
        mysqli_stmt_execute($s_acc);
        $r_acc = mysqli_stmt_get_result($s_acc);
        if ($row_acc = mysqli_fetch_assoc($r_acc)) {
            $schoolId = (int)$row_acc['school_id'];
            $_SESSION['holder_school_id'] = $schoolId;
        }
        mysqli_stmt_close($s_acc);
    }
}

$initials = '';
foreach (explode(' ', trim($holderName)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper($part[0]);
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === '') $initials = 'P';

/*
|--------------------------------------------------------------------------
| ENSURE TABLES EXIST (strictly scoped by school_id & holder_id)
|--------------------------------------------------------------------------
*/
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS patron_scheduled_activities (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        school_id INT UNSIGNED NOT NULL,
        holder_id INT UNSIGNED NOT NULL,
        activity_name VARCHAR(255) NOT NULL,
        day_name VARCHAR(16) NOT NULL,
        activity_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME DEFAULT NULL,
        location VARCHAR(255) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        is_done TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_patron_date (school_id, holder_id, activity_date, start_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS patron_activity_stages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        activity_id INT UNSIGNED NOT NULL,
        school_id INT UNSIGNED NOT NULL,
        holder_id INT UNSIGNED NOT NULL,
        stage_label VARCHAR(120) NOT NULL,
        stage_activity VARCHAR(255) NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        participant VARCHAR(255) DEFAULT NULL,
        location VARCHAR(255) DEFAULT NULL,
        sort_order INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_stage_activity (activity_id, school_id, holder_id, sort_order, start_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS patron_weekly_schedule (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        school_id INT UNSIGNED NOT NULL,
        holder_id INT UNSIGNED NOT NULL,
        day_of_week VARCHAR(120) NOT NULL,
        activity_name VARCHAR(255) NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        location VARCHAR(255) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_patron_weekly (school_id, holder_id, start_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$colInfo = @mysqli_query($conn, "SHOW COLUMNS FROM patron_weekly_schedule LIKE 'day_of_week'");
if ($colInfo && ($cRow = mysqli_fetch_assoc($colInfo))) {
    if (stripos((string)$cRow['Type'], 'enum(') === 0) {
        @mysqli_query($conn, "ALTER TABLE patron_weekly_schedule MODIFY COLUMN day_of_week VARCHAR(120) NOT NULL");
    }
}

$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$dayShortMap = [
    'Monday'    => 'Mon',
    'Tuesday'   => 'Tue',
    'Wednesday' => 'Wed',
    'Thursday'  => 'Thu',
    'Friday'    => 'Fri',
    'Saturday'  => 'Sat',
    'Sunday'    => 'Sun',
];

function redirect_patron_activities(array $params = []): void {
    $qs = $params ? ('?' . http_build_query($params)) : '';
    header('Location: acc-patron-activities.php' . $qs);
    exit;
}

function fmt_12h($t): string {
    if (empty($t)) return '';
    $ts = strtotime((string)$t);
    return $ts ? date('g:i A', $ts) : (string)$t;
}

function normalize_time_input(string $raw): ?string {
    $raw = trim($raw);
    if ($raw === '') return null;
    if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $raw, $m)) {
        return null;
    }
    $h = (int)$m[1];
    $i = (int)$m[2];
    $s = isset($m[3]) ? (int)$m[3] : 0;
    if ($h < 0 || $h > 23 || $i < 0 || $i > 59 || $s < 0 || $s > 59) {
        return null;
    }
    return sprintf('%02d:%02d:%02d', $h, $i, $s);
}

function normalize_selected_days($rawDays, array $daysOfWeek): array {
    $inputList = is_array($rawDays) ? $rawDays : explode(',', (string)$rawDays);
    $picked = [];
    foreach ($inputList as $d) {
        $clean = trim((string)$d);
        if (in_array($clean, $daysOfWeek, true) && !in_array($clean, $picked, true)) {
            $picked[] = $clean;
        }
    }
    usort($picked, function ($a, $b) use ($daysOfWeek) {
        return array_search($a, $daysOfWeek, true) <=> array_search($b, $daysOfWeek, true);
    });
    return $picked;
}

function format_days_label(array $selectedDays, array $daysOfWeek, array $dayShortMap): string {
    $norm = normalize_selected_days($selectedDays, $daysOfWeek);
    if (empty($norm)) return '';
    if (count($norm) === 1) return $norm[0];

    $indices = array_map(fn($d) => array_search($d, $daysOfWeek, true), $norm);
    $isContiguous = true;
    for ($i = 1; $i < count($indices); $i++) {
        if ($indices[$i] !== $indices[$i - 1] + 1) {
            $isContiguous = false;
            break;
        }
    }

    if ($isContiguous && count($norm) >= 3) {
        $firstShort = $dayShortMap[$norm[0]] ?? $norm[0];
        $lastShort  = $dayShortMap[$norm[count($norm) - 1]] ?? $norm[count($norm) - 1];
        return $firstShort . ' – ' . $lastShort;
    }

    return implode(', ', array_map(fn($d) => $dayShortMap[$d] ?? $d, $norm));
}

function upsert_activity_stage(
    mysqli $conn,
    int $stageId,
    int $activityId,
    int $schoolId,
    int $holderId,
    string $stageLabel,
    string $stageActivity,
    string $startTime,
    string $endTime,
    ?string $participant,
    ?string $location,
    int $sortOrder
): void {
    if ($stageId > 0) {
        $stmt = mysqli_prepare($conn, "
            UPDATE patron_activity_stages
            SET stage_label = ?,
                stage_activity = ?,
                start_time = ?,
                end_time = ?,
                participant = ?,
                location = ?,
                sort_order = ?
            WHERE id = ? AND activity_id = ? AND school_id = ? AND holder_id = ?
        ");
        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "ssssssiiiii",
                $stageLabel,
                $stageActivity,
                $startTime,
                $endTime,
                $participant,
                $location,
                $sortOrder,
                $stageId,
                $activityId,
                $schoolId,
                $holderId
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } else {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO patron_activity_stages
                (activity_id, school_id, holder_id, stage_label, stage_activity, start_time, end_time, participant, location, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "iiissssssi",
                $activityId,
                $schoolId,
                $holderId,
                $stageLabel,
                $stageActivity,
                $startTime,
                $endTime,
                $participant,
                $location,
                $sortOrder
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

$message = '';
$messageType = '';

/*
|--------------------------------------------------------------------------
| HANDLE POST ACTIONS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_dated_activity') {
        $actId     = (int)($_POST['activity_id'] ?? 0);
        $actName   = trim((string)($_POST['activity_name'] ?? ''));
        $actDate   = trim((string)($_POST['activity_date'] ?? ''));
        $dayInput  = trim((string)($_POST['day_name'] ?? ''));
        $startRaw  = (string)($_POST['start_time'] ?? '');
        $endRaw    = (string)($_POST['end_time'] ?? '');
        $notes     = trim((string)($_POST['notes'] ?? ''));

        $stageIds          = $_POST['stage_id'] ?? [];
        $stageLabels       = $_POST['stage_label'] ?? [];
        $stageActivities   = $_POST['stage_activity'] ?? [];
        $stageStartRaws    = $_POST['stage_start_time'] ?? [];
        $stageEndRaws      = $_POST['stage_end_time'] ?? [];
        $stageParticipants = $_POST['stage_participant'] ?? [];
        $stageLocations    = $_POST['stage_location'] ?? [];

        $startTime = normalize_time_input($startRaw);
        $endTime   = normalize_time_input($endRaw);

        $parsedStages = [];
        $maxStageRows = max(
            count((array)$stageLabels),
            count((array)$stageActivities),
            count((array)$stageStartRaws),
            count((array)$stageEndRaws)
        );

        $errors = [];
        if ($schoolId <= 0) $errors[] = 'School context could not be verified.';
        if ($actName === '') $errors[] = 'School activity name is required.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $actDate)) {
            $errors[] = 'Please select a valid date.';
        }
        if ($startTime === null) {
            $errors[] = 'Please select a valid start time.';
        }
        if ($endRaw !== '' && $endTime === null) {
            $errors[] = 'Please select a valid end time or leave it blank.';
        }
        if ($startTime !== null && $endTime !== null && strtotime($endTime) < strtotime($startTime)) {
            $errors[] = 'End time cannot be earlier than start time.';
        }

        for ($i = 0; $i < $maxStageRows; $i++) {
            $sId    = (int)($stageIds[$i] ?? 0);
            $sLabel = trim((string)($stageLabels[$i] ?? ''));
            $sAct   = trim((string)($stageActivities[$i] ?? ''));
            $sStart = normalize_time_input((string)($stageStartRaws[$i] ?? ''));
            $sEnd   = normalize_time_input((string)($stageEndRaws[$i] ?? ''));
            $sPart  = trim((string)($stageParticipants[$i] ?? ''));
            $sLoc   = trim((string)($stageLocations[$i] ?? ''));

            $hasAny = ($sLabel !== '' || $sAct !== '' || $sStart !== null || $sEnd !== null || $sPart !== '' || $sLoc !== '');
            if (!$hasAny) continue;

            if ($sLabel === '') $sLabel = 'Stage ' . (count($parsedStages) + 1);
            if ($sAct === '') {
                $errors[] = "Stage '{$sLabel}' requires an activity description.";
                continue;
            }
            if ($sStart === null || $sEnd === null) {
                $errors[] = "Stage '{$sLabel}' requires both start time and end time.";
                continue;
            }
            if (strtotime($sEnd) < strtotime($sStart)) {
                $errors[] = "Stage '{$sLabel}' end time cannot be earlier than start time.";
                continue;
            }

            $parsedStages[] = [
                'id'          => $sId,
                'label'       => $sLabel,
                'activity'    => $sAct,
                'start_time'  => $sStart,
                'end_time'    => $sEnd,
                'participant' => $sPart !== '' ? $sPart : null,
                'location'    => $sLoc !== '' ? $sLoc : null,
                'sort_order'  => count($parsedStages) + 1,
            ];
        }

        $computedDay = preg_match('/^\d{4}-\d{2}-\d{2}$/', $actDate) ? date('l', strtotime($actDate)) : '';
        $dayName = in_array($dayInput, $daysOfWeek, true) ? $dayInput : $computedDay;
        if (!in_array($dayName, $daysOfWeek, true)) {
            $dayName = date('l');
        }

        if (empty($errors)) {
            $notesVal = $notes !== '' ? $notes : null;
            $savedActId = $actId;

            if ($actId > 0) {
                $stmt = mysqli_prepare($conn, "
                    UPDATE patron_scheduled_activities
                    SET activity_name = ?,
                        day_name = ?,
                        activity_date = ?,
                        start_time = ?,
                        end_time = ?,
                        notes = ?
                    WHERE id = ? AND school_id = ? AND holder_id = ?
                ");
                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssiii",
                        $actName,
                        $dayName,
                        $actDate,
                        $startTime,
                        $endTime,
                        $notesVal,
                        $actId,
                        $schoolId,
                        $holderId
                    );
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } else {
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO patron_scheduled_activities
                        (school_id, holder_id, activity_name, day_name, activity_date, start_time, end_time, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "iissssss",
                        $schoolId,
                        $holderId,
                        $actName,
                        $dayName,
                        $actDate,
                        $startTime,
                        $endTime,
                        $notesVal
                    );
                    mysqli_stmt_execute($stmt);
                    $savedActId = (int)mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);
                }
            }

            if ($savedActId > 0) {
                $delSt = mysqli_prepare($conn, "DELETE FROM patron_activity_stages WHERE activity_id = ? AND school_id = ? AND holder_id = ?");
                if ($delSt) {
                    mysqli_stmt_bind_param($delSt, "iii", $savedActId, $schoolId, $holderId);
                    mysqli_stmt_execute($delSt);
                    mysqli_stmt_close($delSt);
                }
                foreach ($parsedStages as $stRow) {
                    upsert_activity_stage(
                        $conn,
                        0,
                        $savedActId,
                        $schoolId,
                        $holderId,
                        $stRow['label'],
                        $stRow['activity'],
                        $stRow['start_time'],
                        $stRow['end_time'],
                        $stRow['participant'],
                        $stRow['location'],
                        $stRow['sort_order']
                    );
                }
            }

            redirect_patron_activities(['saved_dated' => '1', 'updated' => $actId > 0 ? '1' : '0']);
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    } elseif ($action === 'add_single_stage') {
        $parentActId  = (int)($_POST['parent_activity_id'] ?? 0);
        $stageId      = (int)($_POST['edit_stage_id'] ?? 0);
        $stageLabel   = trim((string)($_POST['single_stage_label'] ?? ''));
        $stageAct     = trim((string)($_POST['single_stage_activity'] ?? ''));
        $sStartRaw    = (string)($_POST['single_stage_start'] ?? '');
        $sEndRaw      = (string)($_POST['single_stage_end'] ?? '');
        $participant  = trim((string)($_POST['single_stage_participant'] ?? ''));
        $location     = trim((string)($_POST['single_stage_location'] ?? ''));

        $sStart = normalize_time_input($sStartRaw);
        $sEnd   = normalize_time_input($sEndRaw);

        $errors = [];
        if ($schoolId <= 0 || $parentActId <= 0) $errors[] = 'Invalid school activity selected.';
        if ($stageLabel === '') $errors[] = 'Stage name/number is required.';
        if ($stageAct === '') $errors[] = 'Stage activity is required.';
        if ($sStart === null || $sEnd === null) {
            $errors[] = 'Both stage start time and end time are required.';
        } elseif (strtotime($sEnd) < strtotime($sStart)) {
            $errors[] = 'Stage end time cannot be earlier than start time.';
        }

        if (empty($errors)) {
            $sortOrder = 1;
            if ($stageId <= 0) {
                $cntStmt = mysqli_prepare($conn, "SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_ord FROM patron_activity_stages WHERE activity_id = ? AND school_id = ? AND holder_id = ?");
                if ($cntStmt) {
                    mysqli_stmt_bind_param($cntStmt, "iii", $parentActId, $schoolId, $holderId);
                    mysqli_stmt_execute($cntStmt);
                    $cRes = mysqli_stmt_get_result($cntStmt);
                    if ($cRow = mysqli_fetch_assoc($cRes)) {
                        $sortOrder = (int)$cRow['next_ord'];
                    }
                    mysqli_stmt_close($cntStmt);
                }
            }

            upsert_activity_stage(
                $conn,
                $stageId,
                $parentActId,
                $schoolId,
                $holderId,
                $stageLabel,
                $stageAct,
                $sStart,
                $sEnd,
                $participant !== '' ? $participant : null,
                $location !== '' ? $location : null,
                $sortOrder
            );
            redirect_patron_activities(['saved_stage' => '1', 'updated' => $stageId > 0 ? '1' : '0']);
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    } elseif ($action === 'delete_stage') {
        $delStageId = (int)($_POST['stage_id'] ?? 0);
        if ($delStageId > 0 && $schoolId > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM patron_activity_stages WHERE id = ? AND school_id = ? AND holder_id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iii", $delStageId, $schoolId, $holderId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        redirect_patron_activities(['deleted_stage' => '1']);
    } elseif ($action === 'delete_dated_activity') {
        $delId = (int)($_POST['activity_id'] ?? 0);
        if ($delId > 0 && $schoolId > 0) {
            $delSt = mysqli_prepare($conn, "DELETE FROM patron_activity_stages WHERE activity_id = ? AND school_id = ? AND holder_id = ?");
            if ($delSt) {
                mysqli_stmt_bind_param($delSt, "iii", $delId, $schoolId, $holderId);
                mysqli_stmt_execute($delSt);
                mysqli_stmt_close($delSt);
            }
            $stmt = mysqli_prepare($conn, "DELETE FROM patron_scheduled_activities WHERE id = ? AND school_id = ? AND holder_id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iii", $delId, $schoolId, $holderId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        redirect_patron_activities(['deleted_dated' => '1']);
    } elseif ($action === 'save_weekly_slot') {
        $slotId        = (int)($_POST['slot_id'] ?? 0);
        $rawDays       = $_POST['day_of_week'] ?? [];
        $selectedDays  = normalize_selected_days($rawDays, $daysOfWeek);
        $actName       = trim((string)($_POST['weekly_activity_name'] ?? ''));
        $startRaw      = (string)($_POST['weekly_start_time'] ?? '');
        $endRaw        = (string)($_POST['weekly_end_time'] ?? '');
        $notes         = trim((string)($_POST['weekly_notes'] ?? ''));

        $startTime = normalize_time_input($startRaw);
        $endTime   = normalize_time_input($endRaw);

        $errors = [];
        if ($schoolId <= 0) $errors[] = 'School context could not be verified.';
        if (empty($selectedDays)) {
            $errors[] = 'Please select at least one day for the weekly schedule activity.';
        }
        if ($actName === '') {
            $errors[] = 'Activity name is required.';
        }
        if ($startTime === null || $endTime === null) {
            $errors[] = 'Both start time and end time are required for weekly schedule activities.';
        } elseif (strtotime($endTime) <= strtotime($startTime)) {
            $errors[] = 'End time must be after start time.';
        }

        if (empty($errors)) {
            $daysStored = implode(',', $selectedDays);
            $notesVal   = $notes !== '' ? $notes : null;

            if ($slotId > 0) {
                $stmt = mysqli_prepare($conn, "
                    UPDATE patron_weekly_schedule
                    SET day_of_week = ?,
                        activity_name = ?,
                        start_time = ?,
                        end_time = ?,
                        notes = ?
                    WHERE id = ? AND school_id = ? AND holder_id = ?
                ");
                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssssiii",
                        $daysStored,
                        $actName,
                        $startTime,
                        $endTime,
                        $notesVal,
                        $slotId,
                        $schoolId,
                        $holderId
                    );
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                redirect_patron_activities(['saved_weekly' => '1', 'updated' => '1']);
            } else {
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO patron_weekly_schedule
                        (school_id, holder_id, day_of_week, activity_name, start_time, end_time, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "iisssss",
                        $schoolId,
                        $holderId,
                        $daysStored,
                        $actName,
                        $startTime,
                        $endTime,
                        $notesVal
                    );
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                redirect_patron_activities(['saved_weekly' => '1']);
            }
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    } elseif ($action === 'delete_weekly_slot') {
        $delId = (int)($_POST['slot_id'] ?? 0);
        if ($delId > 0 && $schoolId > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM patron_weekly_schedule WHERE id = ? AND school_id = ? AND holder_id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iii", $delId, $schoolId, $holderId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        redirect_patron_activities(['deleted_weekly' => '1']);
    }
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGES
|--------------------------------------------------------------------------
*/
if (($_GET['saved_dated'] ?? '') === '1') {
    $message = (($_GET['updated'] ?? '') === '1')
        ? 'School activity and stages updated.'
        : 'School activity saved! Countdown to start time is now active.';
    $messageType = 'success';
} elseif (($_GET['deleted_dated'] ?? '') === '1') {
    $message = 'School activity removed.';
    $messageType = 'success';
} elseif (($_GET['saved_stage'] ?? '') === '1') {
    $message = (($_GET['updated'] ?? '') === '1')
        ? 'Activity stage updated.'
        : 'New stage added to school activity.';
    $messageType = 'success';
} elseif (($_GET['deleted_stage'] ?? '') === '1') {
    $message = 'Activity stage removed.';
    $messageType = 'success';
} elseif (($_GET['saved_weekly'] ?? '') === '1') {
    $message = (($_GET['updated'] ?? '') === '1')
        ? 'Weekly schedule activity updated.'
        : 'Weekly schedule activity saved! You will be notified when its time is reached.';
    $messageType = 'success';
} elseif (($_GET['deleted_weekly'] ?? '') === '1') {
    $message = 'Weekly schedule activity removed.';
    $messageType = 'success';
}

/*
|--------------------------------------------------------------------------
| FETCH DATED ACTIVITIES, STAGES & WEEKLY SCHEDULE (scoped to school_id & holder_id)
|--------------------------------------------------------------------------
*/
$datedActivities = [];
$stagesByActId   = [];
$weeklySlots     = [];

$todayStr       = date('Y-m-d');
$todayDayName   = date('l');
$currentTimeStr = date('H:i:s');

$dayIndexToday  = array_search($todayDayName, $daysOfWeek, true);
if ($dayIndexToday === false) $dayIndexToday = 0;
$weekStartTs    = strtotime("-{$dayIndexToday} days", strtotime($todayStr));
$weekDayDates   = [];
foreach ($daysOfWeek as $idx => $dName) {
    $weekDayDates[$dName] = date('Y-m-d', strtotime("+{$idx} days", $weekStartTs));
}

if ($schoolId > 0) {
    $sStages = mysqli_prepare($conn, "
        SELECT id, activity_id, stage_label, stage_activity, start_time, end_time, participant, location, sort_order
        FROM patron_activity_stages
        WHERE school_id = ? AND holder_id = ?
        ORDER BY start_time ASC, end_time ASC, id ASC
    ");
    if ($sStages) {
        mysqli_stmt_bind_param($sStages, "ii", $schoolId, $holderId);
        mysqli_stmt_execute($sStages);
        $rStages = mysqli_stmt_get_result($sStages);
        while ($stRow = mysqli_fetch_assoc($rStages)) {
            $aid = (int)$stRow['activity_id'];
            $stagesByActId[$aid][] = $stRow;
        }
        mysqli_stmt_close($sStages);
    }

    $sDated = mysqli_prepare($conn, "
        SELECT id, activity_name, day_name, activity_date, start_time, end_time, location, notes, is_done, created_at
        FROM patron_scheduled_activities
        WHERE school_id = ? AND holder_id = ?
        ORDER BY activity_date ASC, start_time ASC, end_time ASC, id ASC
    ");
    if ($sDated) {
        mysqli_stmt_bind_param($sDated, "ii", $schoolId, $holderId);
        mysqli_stmt_execute($sDated);
        $rDated = mysqli_stmt_get_result($sDated);
        while ($row = mysqli_fetch_assoc($rDated)) {
            $actIdInt = (int)$row['id'];
            $row['stages'] = $stagesByActId[$actIdInt] ?? [];
            $datedActivities[] = $row;
        }
        mysqli_stmt_close($sDated);
    }

    $sWk = mysqli_prepare($conn, "
        SELECT id, day_of_week, activity_name, start_time, end_time, location, notes, created_at
        FROM patron_weekly_schedule
        WHERE school_id = ? AND holder_id = ?
        ORDER BY start_time ASC, end_time ASC, id ASC
    ");
    if ($sWk) {
        mysqli_stmt_bind_param($sWk, "ii", $schoolId, $holderId);
        mysqli_stmt_execute($sWk);
        $rWk = mysqli_stmt_get_result($sWk);
        while ($row = mysqli_fetch_assoc($rWk)) {
            $selectedDays = normalize_selected_days($row['day_of_week'] ?? '', $daysOfWeek);
            if (empty($selectedDays)) {
                $selectedDays = [$todayDayName];
            }

            $dayIndices = array_map(fn($d) => (int)array_search($d, $daysOfWeek, true), $selectedDays);
            $earliestDayIdx = !empty($dayIndices) ? min($dayIndices) : 0;
            $slotDates = array_map(fn($d) => $weekDayDates[$d] ?? $todayStr, $selectedDays);

            $hasActiveNow = false;
            $hasUpcoming  = false;
            foreach ($selectedDays as $d) {
                $dDate = $weekDayDates[$d] ?? $todayStr;
                if ($dDate === $todayStr && $currentTimeStr >= $row['start_time'] && $currentTimeStr <= $row['end_time']) {
                    $hasActiveNow = true;
                } elseif ($dDate > $todayStr || ($dDate === $todayStr && $currentTimeStr < $row['start_time'])) {
                    $hasUpcoming = true;
                }
            }

            if ($hasActiveNow) {
                $status = 'active';
            } elseif ($hasUpcoming) {
                $status = 'upcoming';
            } else {
                $status = 'done';
            }

            $row['days_array']       = $selectedDays;
            $row['earliest_day_idx'] = $earliestDayIdx;
            $row['days_label']       = format_days_label($selectedDays, $daysOfWeek, $dayShortMap);
            $row['days_full_label']  = implode(', ', $selectedDays);
            $row['slot_dates']       = $slotDates;
            $row['week_status']      = $status;

            $weeklySlots[] = $row;
        }
        mysqli_stmt_close($sWk);
    }

    // Sort weekly schedule items by day of week (Mon -> Sun), then by hour (start_time -> end_time)
    usort($weeklySlots, function ($a, $b) {
        $dayCmp = ((int)($a['earliest_day_idx'] ?? 0)) <=> ((int)($b['earliest_day_idx'] ?? 0));
        if ($dayCmp !== 0) return $dayCmp;
        $startCmp = strcmp((string)($a['start_time'] ?? ''), (string)($b['start_time'] ?? ''));
        if ($startCmp !== 0) return $startCmp;
        $endCmp = strcmp((string)($a['end_time'] ?? ''), (string)($b['end_time'] ?? ''));
        if ($endCmp !== 0) return $endCmp;
        return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
    });
}

$totalDatedCount   = count($datedActivities);
$totalWeeklyCount  = count($weeklySlots);
$doneWeeklyCount   = count(array_filter($weeklySlots, fn($x) => ($x['week_status'] ?? '') === 'done'));
$activeWeeklyCount = count(array_filter($weeklySlots, fn($x) => ($x['week_status'] ?? '') === 'active'));
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Activities &amp; Weekly Schedule | Patron Portal — Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;
            --purple:#7c3aed;--purple-light:rgba(124,58,237,0.12);
            --success:#10b981;--success-dark:#047857;--success-light:rgba(16,185,129,0.14);--active-bg:rgba(16,185,129,0.16);
            --warning:#f59e0b;--warning-light:rgba(245,158,11,0.14);
            --danger:#ef4444;--danger-light:rgba(239,68,68,0.12);
            --sidebar-bg:#fff;--sidebar-hover:#f1f5f9;--sidebar-active:rgba(37,99,235,0.10);
            --sidebar-text:#475569;--sidebar-text-active:#0f172a;--sidebar-border:#e2e8f0;--sidebar-title:#94a3b8;
            --bg-body:#f8fafc;--bg-card:#fff;--bg-alt:#f1f5f9;
            --text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;
            --border-color:#e2e8f0;--shadow-sm:0 1px 3px rgba(0,0,0,0.06);--shadow-md:0 4px 12px rgba(0,0,0,0.07);
        }
        [data-theme="dark"]{
            --primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;
            --purple:#a78bfa;--purple-light:rgba(167,139,250,0.16);
            --success:#34d399;--success-dark:#10b981;--success-light:rgba(52,211,153,0.16);--active-bg:rgba(16,185,129,0.22);
            --warning:#fbbf24;--warning-light:rgba(251,191,36,0.18);
            --danger:#f87171;--danger-light:rgba(239,68,68,0.16);
            --sidebar-bg:#0f172a;--sidebar-hover:rgba(255,255,255,0.05);--sidebar-active:rgba(59,130,246,0.18);
            --sidebar-text:#cbd5e1;--sidebar-text-active:#fff;--sidebar-border:rgba(255,255,255,0.08);--sidebar-title:#94a3b8;
            --bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#0f172a;
            --text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;
            --border-color:#334155;--shadow-sm:0 1px 3px rgba(0,0,0,0.3);--shadow-md:0 4px 12px rgba(0,0,0,0.4);
        }
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);overflow-x:hidden;}
        .layout{display:flex;min-height:100vh;}
        .sidebar{width:260px;background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;transition:transform .25s ease;}
        .sidebar-header{padding:20px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px;}
        .sidebar-header img{width:40px;height:40px;object-fit:contain;border-radius:50%;border:1.5px solid var(--sidebar-border);padding:2px;background:#fff;}
        .sidebar-brand{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;line-height:1.2;}
        .sidebar-brand span{color:var(--primary);}
        .sidebar-brand small{display:block;font-size:11px;color:var(--text-muted);text-transform:uppercase;margin-top:2px;}
        .sidebar-nav{flex:1;padding:16px 12px;overflow-y:auto;}
        .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:10px 14px 6px;}
        .nav-item{display:flex;align-items:center;gap:11px;padding:10px 14px;border-radius:10px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;margin-bottom:4px;position:relative;transition:background .2s;}
        .nav-item:hover{background:var(--sidebar-hover);}
        .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active);font-weight:600;}
        .nav-item.active i{color:var(--primary);}
        .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--primary);border-radius:0 4px 4px 0;}
        .sidebar-profile{border-top:1px solid var(--sidebar-border);padding:14px 16px;display:flex;align-items:center;gap:10px;}
        .mini-avatar{width:40px;height:40px;border-radius:50%;object-fit:cover;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0;border:1.5px solid var(--sidebar-border);}
        .sidebar-profile-info{flex:1;min-width:0;}
        .sidebar-profile-info .p-name{font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .sidebar-profile-info .p-role{font-size:11.5px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .logout-btn{width:34px;height:34px;border-radius:8px;background:var(--danger-light);color:var(--danger);display:flex;align-items:center;justify-content:center;text-decoration:none;}
        .logout-btn:hover{background:var(--danger);color:#fff;}
        .main{flex:1;margin-left:260px;min-width:0;display:flex;flex-direction:column;}
        .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:12px;position:sticky;top:0;z-index:50;}
        .topbar-left{display:flex;align-items:center;gap:12px;}
        .hamburger{display:none;width:38px;height:38px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;}
        .page-title{font-family:'Poppins',sans-serif;font-size:19px;font-weight:700;}
        .page-subtitle{font-size:12.5px;color:var(--text-muted);}
        .topbar-actions{display:flex;align-items:center;gap:10px;}
        .icon-btn{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;}
        .icon-btn:hover{border-color:var(--primary);color:var(--primary);}
        .content{padding:28px;flex:1;}

        /* CONTINUOUS ALERT BANNER */
        .activity-alarm-banner{
            display:none;
            background:linear-gradient(135deg, rgba(16,185,129,0.22), rgba(245,158,11,0.22));
            border:2px solid #10b981;
            border-radius:16px;
            padding:16px 20px;
            margin-bottom:20px;
            align-items:center;
            justify-content:space-between;
            gap:14px;
            flex-wrap:wrap;
            animation:alarmFlash 1.4s ease-in-out infinite;
        }
        .activity-alarm-banner.show{display:flex;}
        @keyframes alarmFlash{
            0%,100%{box-shadow:0 0 0 0 rgba(16,185,129,0.45);}
            50%{box-shadow:0 0 0 7px rgba(16,185,129,0.12);}
        }
        .alarm-left{display:flex;align-items:center;gap:14px;}
        .alarm-ic{width:44px;height:44px;border-radius:12px;background:#10b981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
        .alarm-title{font-weight:700;font-size:15px;}
        .alarm-sub{font-size:13px;color:var(--text-secondary);margin-top:2px;}

        .alert{padding:13px 16px;border-radius:12px;margin-bottom:18px;font-size:14px;display:flex;align-items:center;gap:10px;}
        .alert-success{background:var(--success-light);color:#047857;border:1px solid rgba(16,185,129,0.3);}
        [data-theme="dark"] .alert-success{color:var(--success);}
        .alert-error{background:var(--danger-light);color:#dc2626;border:1px solid rgba(239,68,68,0.3);}
        [data-theme="dark"] .alert-error{color:var(--danger);}

        .page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px;flex-wrap:wrap;}
        .page-head h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px;}
        .page-head h1 i{color:var(--primary);}
        .page-head .sub{font-size:13.5px;color:var(--text-muted);margin-top:4px;}

        .btn{display:inline-flex;align-items:center;gap:7px;padding:9px 15px;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);font-family:'Inter',sans-serif;transition:.2s;}
        .btn:hover{border-color:var(--primary);color:var(--primary);}
        .btn.primary{background:var(--primary);color:#fff;border-color:var(--primary);}
        .btn.primary:hover{background:var(--primary-dark);color:#fff;}
        .btn.success{background:#10b981;color:#fff;border-color:#10b981;}
        .btn.success:hover{background:#059669;color:#fff;}
        .btn.sm{padding:6px 10px;font-size:12px;border-radius:8px;}
        .btn.danger-outline{color:var(--danger);border-color:rgba(239,68,68,0.3);}
        .btn.danger-outline:hover{background:var(--danger);color:#fff;border-color:var(--danger);}

        .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:14px;margin-bottom:22px;}
        .stat-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:15px 17px;display:flex;align-items:center;gap:13px;box-shadow:var(--shadow-sm);}
        .stat-ic{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:17px;color:#fff;flex-shrink:0;}
        .stat-ic.blue{background:linear-gradient(135deg,#2563eb,#3b82f6);}
        .stat-ic.green{background:linear-gradient(135deg,#10b981,#34d399);}
        .stat-ic.purple{background:linear-gradient(135deg,#7c3aed,#a78bfa);}
        .stat-ic.amber{background:linear-gradient(135deg,#f59e0b,#fbbf24);}
        .stat-num{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;line-height:1.1;}
        .stat-lbl{font-size:12px;color:var(--text-muted);margin-top:2px;}

        /* TWO VERTICAL PARTS: LEFT = WEEKLY SCHEDULE | RIGHT = SCHOOL ACTIVITIES */
        .two-col-vertical{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:22px;
            align-items:start;
        }
        .section-block{
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:16px;
            padding:20px;
            box-shadow:var(--shadow-sm);
            min-width:0;
            overflow:visible;
        }
        .section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap;}
        .section-head h2{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;display:flex;align-items:center;gap:9px;}
        .section-head h2 i{color:var(--primary);}
        .section-head p{font-size:12.5px;color:var(--text-muted);margin-top:3px;}

        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px;margin-bottom:12px;}
        .form-group{display:flex;flex-direction:column;gap:5px;}
        .form-group.full{grid-column:1 / -1;}
        .form-group label{font-size:12px;font-weight:600;}
        .form-group input,.form-group select,.form-group textarea{width:100%;padding:9px 11px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-family:'Inter',sans-serif;font-size:13px;outline:none;}
        .form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--primary);background:var(--bg-card);}

        .days-picker{display:flex;flex-wrap:wrap;gap:6px;}
        .day-chip{
            display:inline-flex;align-items:center;gap:5px;padding:6px 10px;border-radius:8px;
            border:1.5px solid var(--border-color);background:var(--bg-alt);font-size:12px;font-weight:600;cursor:pointer;user-select:none;
        }
        .day-chip input{accent-color:var(--primary);cursor:pointer;margin:0;}

        /* STAGE BUILDER INSIDE SCHOOL ACTIVITY FORM */
        .stage-builder-box{
            background:var(--bg-alt);
            border:1.5px dashed var(--border-color);
            border-radius:12px;
            padding:12px;
            margin-bottom:12px;
        }
        .stage-builder-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;flex-wrap:wrap;}
        .stage-builder-title{font-size:12.5px;font-weight:700;color:var(--primary);}
        .stage-row-card{
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:10px;
            padding:10px;
            margin-bottom:8px;
        }
        .stage-row-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;}
        .stage-row-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;font-size:12px;font-weight:700;}

        /* WEEKLY SCHEDULE CARDS */
        .slot-list{display:flex;flex-direction:column;gap:11px;margin-top:16px;}
        .slot-card{
            background:var(--bg-body);
            border:1.5px solid var(--border-color);
            border-radius:12px;
            padding:13px 14px;
            display:flex;
            flex-direction:column;
            gap:6px;
            transition:.2s;
            position:relative;
        }
        /* GREEN WHEN TIME REACHED / BEING DONE NOW */
        .slot-card.being-done{
            background:#10b981 !important;
            border-color:#059669 !important;
            color:#ffffff !important;
            box-shadow:0 6px 18px rgba(16,185,129,0.35);
        }
        .slot-card.being-done .slot-time,
        .slot-card.being-done .slot-days,
        .slot-card.being-done .slot-note,
        .slot-card.being-done .slot-title{color:#ffffff !important;}
        .slot-card.being-done .dots-trigger{
            background:rgba(255,255,255,0.22);
            border-color:rgba(255,255,255,0.45);
            color:#ffffff;
        }

        .slot-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;}
        .slot-top-right{display:flex;align-items:center;gap:6px;flex-shrink:0;}
        .slot-title{font-weight:700;font-size:14px;line-height:1.3;}
        .slot-days{font-size:12px;font-weight:700;color:var(--primary);}
        .slot-time{font-size:12px;font-weight:600;color:var(--text-secondary);}
        .slot-note{font-size:12px;color:var(--text-muted);font-style:italic;}

        .status-tag{display:inline-flex;align-items:center;gap:4px;font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:50px;text-transform:uppercase;letter-spacing:.3px;flex-shrink:0;}
        .status-tag.done{background:var(--success-light);color:#047857;}
        [data-theme="dark"] .status-tag.done{color:#34d399;}
        .status-tag.active{background:rgba(255,255,255,0.25);color:#ffffff;}

        /* THREE-DOTS MENU (NO SCROLL NEEDED) */
        .dots-wrap{position:relative;display:inline-block;}
        .dots-trigger{
            width:30px;height:30px;border-radius:8px;
            border:1.5px solid var(--border-color);
            background:var(--bg-card);color:var(--text-primary);
            display:inline-flex;align-items:center;justify-content:center;
            cursor:pointer;font-size:13px;
        }
        .dots-trigger:hover{border-color:var(--primary);color:var(--primary);}
        .dots-menu{
            display:none;
            position:fixed;
            min-width:155px;
            background:var(--bg-card);
            border:1.5px solid var(--border-color);
            border-radius:10px;
            box-shadow:0 12px 28px rgba(15,23,42,0.22);
            padding:5px;
            z-index:999;
        }
        .dots-menu.open{display:block;}
        .dots-menu-item{
            width:100%;
            background:transparent;
            border:none;
            border-radius:7px;
            padding:8px 10px;
            font-family:'Inter',sans-serif;
            font-size:12.5px;
            font-weight:600;
            color:var(--text-primary);
            display:flex;align-items:center;gap:8px;
            cursor:pointer;text-align:left;
        }
        .dots-menu-item:hover{background:var(--bg-alt);color:var(--primary);}
        .dots-menu-item.danger{color:var(--danger);}
        .dots-menu-item.danger:hover{background:var(--danger-light);color:var(--danger);}

        /* SCHOOL ACTIVITIES & STAGES DISPLAY */
        .dated-list{display:flex;flex-direction:column;gap:12px;margin-top:16px;}
        .dated-card{background:var(--bg-body);border:1.5px solid var(--border-color);border-radius:12px;padding:14px;display:flex;flex-direction:column;gap:9px;transition:.2s;}
        .dated-card.is-doing{background:var(--active-bg);border-color:#10b981;}
        .dated-head-row{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;}
        .dated-title{font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;}
        .dated-meta{font-size:12px;color:var(--text-secondary);display:flex;flex-wrap:wrap;gap:10px;}
        .dated-meta span{display:inline-flex;align-items:center;gap:5px;}
        .dated-meta i{color:var(--primary);}
        .countdown-pill{
            padding:8px 11px;border-radius:9px;background:var(--bg-card);border:1px solid var(--border-color);
            display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;
        }
        .countdown-clock{font-family:'Poppins',sans-serif;font-weight:700;color:var(--primary);}
        .dated-card.is-doing .countdown-clock{color:#047857;}
        [data-theme="dark"] .dated-card.is-doing .countdown-clock{color:#34d399;}

        .stages-table-wrap{overflow:visible;border:1px solid var(--border-color);border-radius:10px;background:var(--bg-card);}
        .stages-table{width:100%;border-collapse:collapse;font-size:12px;}
        .stages-table th,.stages-table td{padding:7px 9px;border-bottom:1px solid var(--border-color);text-align:left;vertical-align:top;}
        .stages-table th{background:var(--bg-alt);font-weight:700;font-size:11.5px;}
        .stages-table tr:last-child td{border-bottom:none;}

        .quick-stage-panel{
            display:none;
            background:var(--bg-alt);
            border:1.5px solid var(--primary-light);
            border-radius:10px;
            padding:11px;
            margin-top:4px;
        }
        .quick-stage-panel.open{display:block;}
        .quick-stage-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:8px;}

        .empty-msg{font-size:12.5px;color:var(--text-muted);text-align:center;padding:18px 10px;border:1px dashed var(--border-color);border-radius:10px;margin-top:14px;}

        /* MODAL FOR PRINTING SINGLE SCHOOL ACTIVITY ("School Name - Activity Name (Date)") */
        .activity-print-modal{
            display:none;
            position:fixed;
            inset:0;
            background:rgba(15,23,42,0.65);
            z-index:200;
            align-items:center;
            justify-content:center;
            padding:18px;
        }
        .activity-print-modal.open{display:flex;}
        .activity-print-sheet{
            background:#ffffff;
            color:#0f172a;
            width:100%;
            max-width:740px;
            max-height:88vh;
            overflow-y:auto;
            border-radius:14px;
            padding:24px;
            box-shadow:0 20px 45px rgba(0,0,0,0.28);
        }
        .sheet-title-line{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin-bottom:6px;border-bottom:2px solid #0f172a;padding-bottom:8px;}
        .sheet-sub{font-size:13px;color:#334155;margin-bottom:14px;}
        .sheet-table{width:100%;border-collapse:collapse;font-size:12.5px;margin-top:10px;}
        .sheet-table th,.sheet-table td{border:1px solid #cbd5e1;padding:8px 10px;text-align:left;}
        .sheet-table th{background:#f1f5f9;}
        .sheet-actions{display:flex;gap:8px;justify-content:flex-end;margin-top:16px;}

        /* PRINT MODES */
        .weekly-print-head{display:none;}
        body.printing-weekly .sidebar,
        body.printing-weekly .topbar,
        body.printing-weekly .activity-alarm-banner,
        body.printing-weekly .alert,
        body.printing-weekly .page-head,
        body.printing-weekly .stats-row,
        body.printing-weekly #schoolActivitiesCol,
        body.printing-weekly #weeklySlotForm,
        body.printing-weekly .section-head p,
        body.printing-weekly .section-head .no-print,
        body.printing-weekly .dots-wrap,
        body.printing-weekly .dots-menu,
        body.printing-weekly .activity-print-modal{display:none !important;}

        body.printing-weekly .main{margin-left:0 !important;}
        body.printing-weekly{background:#fff !important;color:#000 !important;}
        body.printing-weekly .two-col-vertical{display:block !important;}
        body.printing-weekly #weeklyScheduleCol{
            width:100% !important;
            border:none !important;
            box-shadow:none !important;
            padding:0 !important;
            font-style:italic !important;
        }
        body.printing-weekly .weekly-print-head{
            display:block !important;
            font-style:italic !important;
            margin-bottom:14px;
            border-bottom:1.5px solid #000;
            padding-bottom:8px;
        }
        body.printing-weekly .weekly-print-head h2,
        body.printing-weekly .weekly-print-head p{font-style:italic !important;margin:0 0 3px 0;}
        body.printing-weekly .slot-card,
        body.printing-weekly .slot-card *{font-style:italic !important;}
        body.printing-weekly .slot-card.being-done{
            background:#10b981 !important;
            color:#ffffff !important;
            -webkit-print-color-adjust:exact;
            print-color-adjust:exact;
        }

        body.printing-activity .layout,
        body.printing-activity .activity-alarm-banner,
        body.printing-activity .alert,
        body.printing-activity .dots-menu{display:none !important;}
        body.printing-activity .activity-print-modal{
            display:block !important;
            position:static !important;
            background:#fff !important;
            padding:0 !important;
        }
        body.printing-activity .activity-print-sheet{
            box-shadow:none !important;
            max-width:100% !important;
            max-height:none !important;
            padding:0 !important;
        }
        body.printing-activity .sheet-actions{display:none !important;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:1050px){.two-col-vertical{grid-template-columns:1fr;}}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}}
        @media(max-width:640px){.content{padding:20px 16px;}.topbar{padding:12px 16px;}.form-grid,.stage-row-grid,.quick-stage-grid{grid-template-columns:1fr;}}
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?= htmlspecialchars($schoolLogo ?: 'logo.png'); ?>" alt="<?= htmlspecialchars($schoolName); ?>">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($shortSchool); ?></small></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Patron Menu</div>
            <a href="acc-patron-dashboard.php" class="nav-item"><i class="fas fa-bed"></i> Dashboard</a>
            <a href="acc-patron-attendance.php" class="nav-item"><i class="fas fa-user-check"></i> Attendance</a>
            <a href="acc-patron-checkin.php" class="nav-item"><i class="fas fa-sign-in-alt"></i> Check In</a>
            <a href="acc-patron-activities.php" class="nav-item active"><i class="fas fa-running"></i> School Activities</a>
            <a href="acc-patron-events.php" class="nav-item"><i class="fas fa-calendar-alt"></i> Events</a>
            <a href="acc-patron-announcements.php" class="nav-item"><i class="fas fa-bullhorn"></i> Announcements</a>
        </nav>
        <div class="sidebar-profile">
            <?php if ($holderPhoto !== ''): ?>
                <img src="<?= htmlspecialchars($holderPhoto); ?>" alt="<?= htmlspecialchars($holderName); ?>" class="mini-avatar">
            <?php else: ?>
                <div class="mini-avatar"><?= htmlspecialchars($initials); ?></div>
            <?php endif; ?>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($holderName); ?></div>
                <div class="p-role"><?= htmlspecialchars($holderRole); ?></div>
            </div>
            <a href="acc-patron-activities.php?logout=1" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle menu"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Weekly Schedule &amp; School Activities</div>
                    <div class="page-subtitle"><?= htmlspecialchars($schoolName); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button type="button" class="icon-btn" id="enableNotifyBtn" title="Enable browser notifications"><i class="fas fa-bell"></i></button>
                <button type="button" class="icon-btn" id="themeToggle" title="Toggle theme"><i class="fas fa-moon"></i></button>
            </div>
        </header>

        <main class="content">
            <!-- CONTINUOUS ALERT BANNER WHEN WEEKLY ACTIVITY TIME IS REACHED -->
            <div class="activity-alarm-banner" id="activityAlarmBanner" role="alert">
                <div class="alarm-left">
                    <div class="alarm-ic"><i class="fas fa-bell"></i></div>
                    <div>
                        <div class="alarm-title" id="alarmActTitle">Activity Time Reached</div>
                        <div class="alarm-sub" id="alarmActMeta">Notifying continuously until you stop the alert.</div>
                    </div>
                </div>
                <button type="button" class="btn sm success" id="silenceAlarmBtn"><i class="fas fa-bell-slash"></i> Stop Alert</button>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($messageType); ?>">
                    <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <div>
                    <h1><i class="fas fa-columns"></i> Weekly Schedule &amp; School Activities</h1>
                    <div class="sub"><?= htmlspecialchars($schoolName); ?> — <?= htmlspecialchars($holderName); ?></div>
                </div>
                <button type="button" class="btn success" onclick="printWeeklySchedule()">
                    <i class="fas fa-print"></i> Print Weekly Schedule
                </button>
            </div>

            <div class="stats-row">
                <div class="stat-box">
                    <div class="stat-ic blue"><i class="fas fa-calendar-week"></i></div>
                    <div>
                        <div class="stat-num"><?= $totalWeeklyCount; ?></div>
                        <div class="stat-lbl">Weekly Schedule Items</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic green"><i class="fas fa-play-circle"></i></div>
                    <div>
                        <div class="stat-num" id="liveActiveCount"><?= $activeWeeklyCount; ?></div>
                        <div class="stat-lbl">Being Done Now</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic purple"><i class="fas fa-check-double"></i></div>
                    <div>
                        <div class="stat-num" id="liveDoneCount"><?= $doneWeeklyCount; ?></div>
                        <div class="stat-lbl">Done This Week</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic amber"><i class="fas fa-hourglass-half"></i></div>
                    <div>
                        <div class="stat-num"><?= $totalDatedCount; ?></div>
                        <div class="stat-lbl">School Activities</div>
                    </div>
                </div>
            </div>

            <!-- TWO VERTICAL PARTS: LEFT = WEEKLY SCHEDULE | RIGHT = SCHOOL ACTIVITIES -->
            <div class="two-col-vertical">
                <!-- LEFT PART: WEEKLY SCHEDULE -->
                <section class="section-block" id="weeklyScheduleCol">
                    <div class="weekly-print-head">
                        <h2><?= htmlspecialchars($schoolName); ?></h2>
                        <p><?= htmlspecialchars($holderName); ?> (<?= htmlspecialchars($holderRole); ?>)</p>
                    </div>

                    <div class="section-head">
                        <div>
                            <h2 id="weeklyFormHeading"><i class="fas fa-calendar-week"></i> Weekly Schedule</h2>
                            <p>Select day(s), activity, start &amp; end time, and optional note.</p>
                        </div>
                        <div class="no-print" style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button type="button" class="btn sm" id="cancelWeeklyEditBtn" style="display:none;" onclick="resetWeeklyForm()">Cancel</button>
                            <button type="button" class="btn sm success" onclick="printWeeklySchedule()"><i class="fas fa-print"></i> Print</button>
                        </div>
                    </div>

                    <form method="POST" id="weeklySlotForm" class="no-print">
                        <input type="hidden" name="action" value="save_weekly_slot">
                        <input type="hidden" name="slot_id" id="weekly_id" value="0">

                        <div class="form-group full" style="margin-bottom:10px;">
                            <label>Day(s) *</label>
                            <div class="days-picker" id="weeklyDaysPicker">
                                <?php foreach ($daysOfWeek as $d): ?>
                                    <label class="day-chip">
                                        <input type="checkbox" name="day_of_week[]" value="<?= $d; ?>" <?= $d === $todayDayName ? 'checked' : ''; ?>>
                                        <span><?= substr($d, 0, 3); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="weekly_name">Activity *</label>
                                <input type="text" name="weekly_activity_name" id="weekly_name" required placeholder="e.g. Evening Prep / Roll Call / Inspection">
                            </div>
                            <div class="form-group">
                                <label for="weekly_start">Start Time *</label>
                                <input type="time" name="weekly_start_time" id="weekly_start" required value="20:00">
                            </div>
                            <div class="form-group">
                                <label for="weekly_end">End Time *</label>
                                <input type="time" name="weekly_end_time" id="weekly_end" required value="21:00">
                            </div>
                            <div class="form-group full">
                                <label for="weekly_notes">Note (Optional)</label>
                                <input type="text" name="weekly_notes" id="weekly_notes" placeholder="Optional note...">
                            </div>
                        </div>

                        <button type="submit" class="btn primary" id="weeklySubmitBtn">
                            <i class="fas fa-plus-circle"></i> Save Weekly Schedule
                        </button>
                    </form>

                    <?php if (!empty($weeklySlots)): ?>
                        <div class="slot-list" id="weeklySlotList">
                            <?php foreach ($weeklySlots as $sl):
                                $st = $sl['week_status'] ?? 'upcoming';
                            ?>
                                <div class="slot-card <?= $st === 'active' ? 'being-done' : ''; ?>"
                                     data-slot-id="<?= (int)$sl['id']; ?>"
                                     data-days="<?= htmlspecialchars(implode(',', $sl['days_array'])); ?>"
                                     data-slot-dates="<?= htmlspecialchars(implode(',', $sl['slot_dates'])); ?>"
                                     data-start="<?= htmlspecialchars($sl['start_time']); ?>"
                                     data-end="<?= htmlspecialchars($sl['end_time']); ?>">
                                    <div class="slot-top">
                                        <div>
                                            <div class="slot-days">
                                                <i class="fas fa-calendar-day"></i> <?= htmlspecialchars($sl['days_label']); ?>
                                                <?php if ($sl['days_label'] !== $sl['days_full_label']): ?>
                                                    <span style="font-weight:500;opacity:.85;">(<?= htmlspecialchars($sl['days_full_label']); ?>)</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="slot-title"><?= htmlspecialchars($sl['activity_name']); ?></div>
                                        </div>
                                        <div class="slot-top-right">
                                            <span data-slot-badge="<?= (int)$sl['id']; ?>">
                                                <?php if ($st === 'done'): ?>
                                                    <span class="status-tag done"><i class="fas fa-check"></i> Done</span>
                                                <?php elseif ($st === 'active'): ?>
                                                    <span class="status-tag active"><i class="fas fa-circle"></i> Being Done Now</span>
                                                <?php endif; ?>
                                            </span>
                                            <div class="dots-wrap">
                                                <button type="button" class="dots-trigger" title="Actions" onclick="toggleDotsMenu(event, 'weekly-menu-<?= (int)$sl['id']; ?>')">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <div class="dots-menu" id="weekly-menu-<?= (int)$sl['id']; ?>">
                                                    <button type="button" class="dots-menu-item" onclick='closeAllDotsMenus(); editWeeklySlot(<?= json_encode($sl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                                        <i class="fas fa-pen"></i> Edit
                                                    </button>
                                                    <form method="POST" onsubmit="return confirm('Remove this weekly schedule activity?');">
                                                        <input type="hidden" name="action" value="delete_weekly_slot">
                                                        <input type="hidden" name="slot_id" value="<?= (int)$sl['id']; ?>">
                                                        <button type="submit" class="dots-menu-item danger">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="slot-time">
                                        <i class="fas fa-clock"></i> <?= htmlspecialchars(fmt_12h($sl['start_time'])); ?> – <?= htmlspecialchars(fmt_12h($sl['end_time'])); ?>
                                    </div>
                                    <?php if (!empty($sl['notes'])): ?>
                                        <div class="slot-note"><i class="fas fa-sticky-note"></i> <?= htmlspecialchars($sl['notes']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-msg">No weekly schedule items yet.</div>
                    <?php endif; ?>
                </section>

                <!-- RIGHT PART: SCHOOL ACTIVITIES (WITH COUNTDOWN + MULTI-STAGE SUPPORT + PRINT) -->
                <section class="section-block" id="schoolActivitiesCol">
                    <div class="section-head">
                        <div>
                            <h2 id="datedFormHeading"><i class="fas fa-running"></i> School Activities</h2>
                            <p>Select day, date &amp; time for live countdown, or add stages (e.g. school concert).</p>
                        </div>
                        <button type="button" class="btn sm" id="cancelDatedEditBtn" style="display:none;" onclick="resetDatedForm()">Cancel</button>
                    </div>

                    <form method="POST" id="datedActivityForm">
                        <input type="hidden" name="action" value="save_dated_activity">
                        <input type="hidden" name="activity_id" id="dated_id" value="0">

                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="dated_name">School Activity *</label>
                                <input type="text" name="activity_name" id="dated_name" required placeholder="e.g. School Concert / Dormitory Inspection">
                            </div>
                            <div class="form-group">
                                <label for="dated_day">Day *</label>
                                <select name="day_name" id="dated_day" required>
                                    <?php foreach ($daysOfWeek as $d): ?>
                                        <option value="<?= $d; ?>" <?= $d === $todayDayName ? 'selected' : ''; ?>><?= $d; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="dated_date">Date *</label>
                                <input type="date" name="activity_date" id="dated_date" required value="<?= htmlspecialchars($todayStr); ?>">
                            </div>
                            <div class="form-group">
                                <label for="dated_start">Start Time *</label>
                                <input type="time" name="start_time" id="dated_start" required value="16:00">
                            </div>
                            <div class="form-group">
                                <label for="dated_end">End Time (Optional)</label>
                                <input type="time" name="end_time" id="dated_end">
                            </div>
                            <div class="form-group full">
                                <label for="dated_notes">Note (Optional)</label>
                                <input type="text" name="notes" id="dated_notes" placeholder="Optional note...">
                            </div>
                        </div>

                        <div class="stage-builder-box">
                            <div class="stage-builder-top">
                                <span class="stage-builder-title"><i class="fas fa-layer-group"></i> Stages (Stage | Activity | Start &amp; End Time | Participant (Optional) | Location)</span>
                                <button type="button" class="btn sm" onclick="addStageBuilderRow()">
                                    <i class="fas fa-plus"></i> Add Stage
                                </button>
                            </div>
                            <div id="stageBuilderRows"></div>
                        </div>

                        <button type="submit" class="btn primary" id="datedSubmitBtn">
                            <i class="fas fa-hourglass-start"></i> Save Activity
                        </button>
                    </form>

                    <?php if (!empty($datedActivities)): ?>
                        <div class="dated-list" id="datedActivitiesList">
                            <?php foreach ($datedActivities as $act):
                                $actTs     = strtotime($act['activity_date']);
                                $actStages = $act['stages'] ?? [];
                            ?>
                                <div class="dated-card"
                                     data-dated-id="<?= (int)$act['id']; ?>"
                                     data-date="<?= htmlspecialchars($act['activity_date']); ?>"
                                     data-start="<?= htmlspecialchars($act['start_time']); ?>"
                                     data-end="<?= htmlspecialchars($act['end_time'] ?? ''); ?>">
                                    <div class="dated-head-row">
                                        <div>
                                            <div class="dated-title"><?= htmlspecialchars($act['activity_name']); ?></div>
                                            <div class="dated-meta" style="margin-top:4px;">
                                                <span><i class="fas fa-calendar-day"></i> <?= htmlspecialchars($act['day_name']); ?>, <?= htmlspecialchars($actTs ? date('M j, Y', $actTs) : $act['activity_date']); ?></span>
                                                <span>
                                                    <i class="fas fa-clock"></i>
                                                    <?= htmlspecialchars(fmt_12h($act['start_time'])); ?>
                                                    <?= !empty($act['end_time']) ? (' – ' . htmlspecialchars(fmt_12h($act['end_time']))) : ''; ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="dots-wrap">
                                            <button type="button" class="dots-trigger" title="Activity Actions" onclick="toggleDotsMenu(event, 'dated-menu-<?= (int)$act['id']; ?>')">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="dots-menu" id="dated-menu-<?= (int)$act['id']; ?>">
                                                <button type="button" class="dots-menu-item" onclick="closeAllDotsMenus(); toggleQuickStage(<?= (int)$act['id']; ?>)">
                                                    <i class="fas fa-plus"></i> Add Stage
                                                </button>
                                                <button type="button" class="dots-menu-item" onclick='closeAllDotsMenus(); openActivityPrintModal(<?= json_encode($act, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                                    <i class="fas fa-print"></i> Print
                                                </button>
                                                <button type="button" class="dots-menu-item" onclick='closeAllDotsMenus(); editDatedActivity(<?= json_encode($act, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                                    <i class="fas fa-pen"></i> Edit
                                                </button>
                                                <form method="POST" onsubmit="return confirm('Delete this school activity and all its stages?');">
                                                    <input type="hidden" name="action" value="delete_dated_activity">
                                                    <input type="hidden" name="activity_id" value="<?= (int)$act['id']; ?>">
                                                    <button type="submit" class="dots-menu-item danger">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if (!empty($act['notes'])): ?>
                                        <div class="slot-note"><i class="fas fa-sticky-note"></i> <?= htmlspecialchars($act['notes']); ?></div>
                                    <?php endif; ?>

                                    <div class="countdown-pill">
                                        <span><i class="fas fa-stopwatch"></i> Time Remaining</span>
                                        <span class="countdown-clock" data-countdown-dated="<?= (int)$act['id']; ?>">Calculating…</span>
                                    </div>

                                    <?php if (!empty($actStages)): ?>
                                        <div class="stages-table-wrap">
                                            <table class="stages-table">
                                                <thead>
                                                    <tr>
                                                        <th>Stage</th>
                                                        <th>Activity</th>
                                                        <th>Time</th>
                                                        <th>Participant</th>
                                                        <th>Location</th>
                                                        <th style="text-align:right;">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($actStages as $stRow): ?>
                                                        <tr>
                                                            <td><strong><?= htmlspecialchars($stRow['stage_label']); ?></strong></td>
                                                            <td><?= htmlspecialchars($stRow['stage_activity']); ?></td>
                                                            <td><?= htmlspecialchars(fmt_12h($stRow['start_time'])); ?> – <?= htmlspecialchars(fmt_12h($stRow['end_time'])); ?></td>
                                                            <td><?= !empty($stRow['participant']) ? htmlspecialchars($stRow['participant']) : '—'; ?></td>
                                                            <td><?= !empty($stRow['location']) ? htmlspecialchars($stRow['location']) : '—'; ?></td>
                                                            <td style="text-align:right;">
                                                                <div class="dots-wrap">
                                                                    <button type="button" class="dots-trigger" title="Stage Actions" onclick="toggleDotsMenu(event, 'stage-menu-<?= (int)$stRow['id']; ?>')">
                                                                        <i class="fas fa-ellipsis-v"></i>
                                                                    </button>
                                                                    <div class="dots-menu" id="stage-menu-<?= (int)$stRow['id']; ?>">
                                                                        <button type="button" class="dots-menu-item" onclick='closeAllDotsMenus(); openQuickStageEditor(<?= (int)$act['id']; ?>, <?= json_encode($stRow, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                                                            <i class="fas fa-pen"></i> Edit
                                                                        </button>
                                                                        <form method="POST" onsubmit="return confirm('Delete this stage?');">
                                                                            <input type="hidden" name="action" value="delete_stage">
                                                                            <input type="hidden" name="stage_id" value="<?= (int)$stRow['id']; ?>">
                                                                            <button type="submit" class="dots-menu-item danger">
                                                                                <i class="fas fa-trash"></i> Delete
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>

                                    <div class="quick-stage-panel" id="quickStagePanel-<?= (int)$act['id']; ?>">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="add_single_stage">
                                            <input type="hidden" name="parent_activity_id" value="<?= (int)$act['id']; ?>">
                                            <input type="hidden" name="edit_stage_id" class="qs-edit-id" value="0">
                                            <div class="quick-stage-grid">
                                                <div class="form-group">
                                                    <label>Stage *</label>
                                                    <input type="text" name="single_stage_label" class="qs-label" required placeholder="e.g. Stage One">
                                                </div>
                                                <div class="form-group">
                                                    <label>Activity *</label>
                                                    <input type="text" name="single_stage_activity" class="qs-activity" required placeholder="e.g. Opening Choir">
                                                </div>
                                                <div class="form-group">
                                                    <label>Start Time *</label>
                                                    <input type="time" name="single_stage_start" class="qs-start" required value="09:00">
                                                </div>
                                                <div class="form-group">
                                                    <label>End Time *</label>
                                                    <input type="time" name="single_stage_end" class="qs-end" required value="09:45">
                                                </div>
                                                <div class="form-group">
                                                    <label>Participant (Optional)</label>
                                                    <input type="text" name="single_stage_participant" class="qs-participant" placeholder="Optional">
                                                </div>
                                                <div class="form-group">
                                                    <label>Location</label>
                                                    <input type="text" name="single_stage_location" class="qs-location" placeholder="e.g. Main Hall">
                                                </div>
                                            </div>
                                            <div style="display:flex;gap:6px;justify-content:flex-end;">
                                                <button type="button" class="btn sm" onclick="toggleQuickStage(<?= (int)$act['id']; ?>)">Close</button>
                                                <button type="submit" class="btn sm primary"><i class="fas fa-check"></i> Save Stage</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-msg">No school activities added yet.</div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
</div>

<!-- PRINTABLE SINGLE ACTIVITY MODAL ("School Name - Activity Name (Date)") -->
<div class="activity-print-modal" id="activityPrintModal" onclick="if(event.target===this) closeActivityPrintModal();">
    <div class="activity-print-sheet" id="activityPrintSheet">
        <div class="sheet-title-line" id="printSheetHeading">School - Activity (Date)</div>
        <div class="sheet-sub" id="printSheetMeta"></div>
        <div id="printSheetStagesContainer"></div>
        <div class="sheet-actions">
            <button type="button" class="btn sm" onclick="closeActivityPrintModal()">Close</button>
            <button type="button" class="btn sm success" onclick="triggerSingleActivityPrint()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
</div>

<script>
    const html = document.documentElement;
    const themeToggle = document.getElementById('themeToggle');
    const savedTheme = localStorage.getItem('educbridge-theme') || 'light';
    html.setAttribute('data-theme', savedTheme);
    themeToggle.querySelector('i').className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    themeToggle.addEventListener('click', () => {
        const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        html.setAttribute('data-theme', next);
        localStorage.setItem('educbridge-theme', next);
        themeToggle.querySelector('i').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    });

    const ham = document.getElementById('hamburger');
    const sb  = document.getElementById('sidebar');
    const ov  = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });

    const notifyBtn = document.getElementById('enableNotifyBtn');
    if (notifyBtn && 'Notification' in window) {
        notifyBtn.addEventListener('click', () => {
            if (Notification.permission === 'default') Notification.requestPermission();
        });
    }

    // Three-dots dropdown positioning so it never clips or requires scrolling
    function closeAllDotsMenus() {
        document.querySelectorAll('.dots-menu.open').forEach(m => m.classList.remove('open'));
    }

    function toggleDotsMenu(ev, menuId) {
        ev.stopPropagation();
        const menu = document.getElementById(menuId);
        if (!menu) return;
        const alreadyOpen = menu.classList.contains('open');
        closeAllDotsMenus();
        if (alreadyOpen) return;

        const rect = ev.currentTarget.getBoundingClientRect();
        menu.classList.add('open');
        const menuW = menu.offsetWidth || 160;
        const menuH = menu.offsetHeight || 120;

        let left = rect.right - menuW;
        if (left < 10) left = 10;
        if (left + menuW > window.innerWidth - 10) left = window.innerWidth - menuW - 10;

        let top = rect.bottom + 6;
        if (top + menuH > window.innerHeight - 10) {
            top = Math.max(10, rect.top - menuH - 6);
        }

        menu.style.left = left + 'px';
        menu.style.top  = top + 'px';
    }

    document.addEventListener('click', () => closeAllDotsMenus());
    window.addEventListener('scroll', () => closeAllDotsMenus(), true);
    window.addEventListener('resize', () => closeAllDotsMenus());

    const datedDateInput = document.getElementById('dated_date');
    const datedDaySelect = document.getElementById('dated_day');
    const jsDays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    if (datedDateInput && datedDaySelect) {
        datedDateInput.addEventListener('change', () => {
            const parts = String(datedDateInput.value || '').split('-').map(Number);
            if (parts.length === 3) {
                const dt = new Date(parts[0], parts[1] - 1, parts[2]);
                if (!isNaN(dt.getTime())) {
                    datedDaySelect.value = jsDays[dt.getDay()];
                }
            }
        });
    }

    function printWeeklySchedule() {
        closeAllDotsMenus();
        document.body.classList.remove('printing-activity');
        document.body.classList.add('printing-weekly');
        window.print();
        setTimeout(() => document.body.classList.remove('printing-weekly'), 300);
    }

    const SCHOOL_NAME_JS = <?= json_encode($schoolName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    function format12hJs(t) {
        if (!t) return '';
        const parts = String(t).split(':');
        let h = parseInt(parts[0] || '0', 10);
        const m = String(parts[1] || '00').padStart(2, '0');
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12;
        if (h === 0) h = 12;
        return h + ':' + m + ' ' + ampm;
    }

    function openActivityPrintModal(act) {
        const heading = SCHOOL_NAME_JS + ' - ' + (act.activity_name || 'Activity') + ' (' + (act.activity_date || '') + ')';
        document.getElementById('printSheetHeading').textContent = heading;
        let metaText = 'Day: ' + (act.day_name || '') + ' | Date: ' + (act.activity_date || '') + ' | Time: ' + format12hJs(act.start_time);
        if (act.end_time) metaText += ' – ' + format12hJs(act.end_time);
        if (act.notes) metaText += ' | Note: ' + act.notes;
        document.getElementById('printSheetMeta').textContent = metaText;

        const stages = Array.isArray(act.stages) ? act.stages.slice() : [];
        stages.sort((a, b) => {
            const sCmp = String(a.start_time || '').localeCompare(String(b.start_time || ''));
            if (sCmp !== 0) return sCmp;
            return String(a.end_time || '').localeCompare(String(b.end_time || ''));
        });

        const container = document.getElementById('printSheetStagesContainer');
        if (stages.length > 0) {
            let rowsHtml = stages.map(s => {
                const partTxt = s.participant ? String(s.participant).replace(/</g, '&lt;') : '—';
                const locTxt  = s.location ? String(s.location).replace(/</g, '&lt;') : '—';
                return '<tr>'
                    + '<td><strong>' + String(s.stage_label || '').replace(/</g, '&lt;') + '</strong></td>'
                    + '<td>' + String(s.stage_activity || '').replace(/</g, '&lt;') + '</td>'
                    + '<td>' + format12hJs(s.start_time) + ' – ' + format12hJs(s.end_time) + '</td>'
                    + '<td>' + partTxt + '</td>'
                    + '<td>' + locTxt + '</td>'
                    + '</tr>';
            }).join('');
            container.innerHTML = '<table class="sheet-table"><thead><tr><th>Stage</th><th>Activity</th><th>Start & End Time</th><th>Participant</th><th>Location</th></tr></thead><tbody>' + rowsHtml + '</tbody></table>';
        } else {
            container.innerHTML = '<p style="font-size:13px;color:#475569;">No stages recorded for this school activity.</p>';
        }

        document.getElementById('activityPrintModal').classList.add('open');
    }

    function closeActivityPrintModal() {
        document.getElementById('activityPrintModal').classList.remove('open');
    }

    function triggerSingleActivityPrint() {
        document.body.classList.remove('printing-weekly');
        document.body.classList.add('printing-activity');
        window.print();
        setTimeout(() => document.body.classList.remove('printing-activity'), 300);
    }

    function addStageBuilderRow(prefill = {}) {
        const container = document.getElementById('stageBuilderRows');
        const idx = container.children.length + 1;
        const div = document.createElement('div');
        div.className = 'stage-row-card';
        const sLabel = prefill.stage_label || ('Stage ' + idx);
        const sAct   = prefill.stage_activity || '';
        const sStart = (prefill.start_time || '10:00').slice(0, 5);
        const sEnd   = (prefill.end_time || '10:30').slice(0, 5);
        const sPart  = prefill.participant || '';
        const sLoc   = prefill.location || '';

        div.innerHTML =
            '<div class="stage-row-head">'
            + '<span>Stage Row #' + idx + '</span>'
            + '<button type="button" class="btn sm danger-outline" onclick="this.closest(\'.stage-row-card\').remove()"><i class="fas fa-times"></i></button>'
            + '</div>'
            + '<div class="stage-row-grid">'
            + '<div class="form-group"><label>Stage</label><input type="text" name="stage_label[]" value="' + String(sLabel).replace(/"/g, '&quot;') + '" placeholder="e.g. Stage 1"></div>'
            + '<div class="form-group"><label>Activity</label><input type="text" name="stage_activity[]" value="' + String(sAct).replace(/"/g, '&quot;') + '" placeholder="e.g. Drama / Speech"></div>'
            + '<div class="form-group"><label>Start Time</label><input type="time" name="stage_start_time[]" value="' + sStart + '"></div>'
            + '<div class="form-group"><label>End Time</label><input type="time" name="stage_end_time[]" value="' + sEnd + '"></div>'
            + '<div class="form-group"><label>Participant (Optional)</label><input type="text" name="stage_participant[]" value="' + String(sPart).replace(/"/g, '&quot;') + '" placeholder="Optional"></div>'
            + '<div class="form-group"><label>Location</label><input type="text" name="stage_location[]" value="' + String(sLoc).replace(/"/g, '&quot;') + '" placeholder="e.g. School Hall"></div>'
            + '</div>';
        container.appendChild(div);
    }

    function toggleQuickStage(actId) {
        const panel = document.getElementById('quickStagePanel-' + actId);
        if (!panel) return;
        const willOpen = !panel.classList.contains('open');
        panel.classList.toggle('open', willOpen);
        if (willOpen) {
            panel.querySelector('.qs-edit-id').value = '0';
        }
    }

    function openQuickStageEditor(actId, stRow) {
        const panel = document.getElementById('quickStagePanel-' + actId);
        if (!panel) return;
        panel.classList.add('open');
        panel.querySelector('.qs-edit-id').value = stRow.id || 0;
        panel.querySelector('.qs-label').value = stRow.stage_label || '';
        panel.querySelector('.qs-activity').value = stRow.stage_activity || '';
        panel.querySelector('.qs-start').value = (stRow.start_time || '09:00').slice(0, 5);
        panel.querySelector('.qs-end').value = (stRow.end_time || '09:30').slice(0, 5);
        panel.querySelector('.qs-participant').value = stRow.participant || '';
        panel.querySelector('.qs-location').value = stRow.location || '';
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function setCheckedDays(daysArr) {
        const set = new Set(Array.isArray(daysArr) ? daysArr : []);
        document.querySelectorAll('#weeklyDaysPicker input[type="checkbox"]').forEach(cb => {
            cb.checked = set.has(cb.value);
        });
    }

    function editWeeklySlot(sl) {
        document.getElementById('weeklyFormHeading').innerHTML = '<i class="fas fa-pen"></i> Edit Weekly Schedule';
        document.getElementById('weekly_id').value = sl.id;
        setCheckedDays(sl.days_array || String(sl.day_of_week || '').split(','));
        document.getElementById('weekly_name').value = sl.activity_name || '';
        document.getElementById('weekly_start').value = (sl.start_time || '').slice(0, 5);
        document.getElementById('weekly_end').value = (sl.end_time || '').slice(0, 5);
        document.getElementById('weekly_notes').value = sl.notes || '';
        document.getElementById('weeklySubmitBtn').innerHTML = '<i class="fas fa-check"></i> Update Weekly Schedule';
        document.getElementById('cancelWeeklyEditBtn').style.display = 'inline-flex';
        document.getElementById('weeklyScheduleCol').scrollIntoView({ behavior: 'smooth' });
    }

    function resetWeeklyForm() {
        document.getElementById('weeklyFormHeading').innerHTML = '<i class="fas fa-calendar-week"></i> Weekly Schedule';
        document.getElementById('weekly_id').value = '0';
        document.getElementById('weeklySlotForm').reset();
        setCheckedDays(['<?= htmlspecialchars($todayDayName); ?>']);
        document.getElementById('weeklySubmitBtn').innerHTML = '<i class="fas fa-plus-circle"></i> Save Weekly Schedule';
        document.getElementById('cancelWeeklyEditBtn').style.display = 'none';
    }

    function editDatedActivity(act) {
        document.getElementById('datedFormHeading').innerHTML = '<i class="fas fa-pen"></i> Edit School Activity';
        document.getElementById('dated_id').value = act.id;
        document.getElementById('dated_name').value = act.activity_name || '';
        document.getElementById('dated_day').value = act.day_name || '<?= htmlspecialchars($todayDayName); ?>';
        document.getElementById('dated_date').value = act.activity_date || '';
        document.getElementById('dated_start').value = (act.start_time || '').slice(0, 5);
        document.getElementById('dated_end').value = act.end_time ? act.end_time.slice(0, 5) : '';
        document.getElementById('dated_notes').value = act.notes || '';

        const stageBox = document.getElementById('stageBuilderRows');
        stageBox.innerHTML = '';
        if (Array.isArray(act.stages) && act.stages.length > 0) {
            act.stages.forEach(s => addStageBuilderRow(s));
        }

        document.getElementById('datedSubmitBtn').innerHTML = '<i class="fas fa-check"></i> Update Activity';
        document.getElementById('cancelDatedEditBtn').style.display = 'inline-flex';
        document.getElementById('schoolActivitiesCol').scrollIntoView({ behavior: 'smooth' });
    }

    function resetDatedForm() {
        document.getElementById('datedFormHeading').innerHTML = '<i class="fas fa-running"></i> School Activities';
        document.getElementById('dated_id').value = '0';
        document.getElementById('datedActivityForm').reset();
        document.getElementById('stageBuilderRows').innerHTML = '';
        document.getElementById('dated_day').value = '<?= htmlspecialchars($todayDayName); ?>';
        document.getElementById('dated_date').value = '<?= htmlspecialchars($todayStr); ?>';
        document.getElementById('datedSubmitBtn').innerHTML = '<i class="fas fa-hourglass-start"></i> Save Activity';
        document.getElementById('cancelDatedEditBtn').style.display = 'none';
    }

    (function () {
        const datedList  = <?= json_encode($datedActivities ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const weeklyList = <?= json_encode($weeklySlots ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const dayNames   = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        const silencedAlertKeys = new Set();
        let currentAlertKey = null;
        let lastBeepTs = 0;

        const alarmBanner = document.getElementById('activityAlarmBanner');
        const alarmTitle  = document.getElementById('alarmActTitle');
        const alarmMeta   = document.getElementById('alarmActMeta');
        const silenceBtn  = document.getElementById('silenceAlarmBtn');

        function parseTimeParts(timeStr) {
            const p = String(timeStr || '00:00:00').split(':').map(Number);
            return {
                h: isNaN(p[0]) ? 0 : p[0],
                m: isNaN(p[1]) ? 0 : p[1],
                s: isNaN(p[2]) ? 0 : p[2]
            };
        }

        function parseDateTime(dateStr, timeStr) {
            if (!dateStr || !timeStr) return null;
            const d = String(dateStr).split('-').map(Number);
            const t = parseTimeParts(timeStr);
            if (d.length < 3) return null;
            return new Date(d[0], (d[1] || 1) - 1, d[2] || 1, t.h, t.m, t.s);
        }

        function secondsOfDay(timeStr) {
            const t = parseTimeParts(timeStr);
            return t.h * 3600 + t.m * 60 + t.s;
        }

        function formatCountdown(ms) {
            if (ms <= 0) return 'Time Reached';
            const totalSecs = Math.floor(ms / 1000);
            const days = Math.floor(totalSecs / 86400);
            const hrs  = Math.floor((totalSecs % 86400) / 3600);
            const mins = Math.floor((totalSecs % 3600) / 60);
            const secs = totalSecs % 60;
            const pad  = n => String(n).padStart(2, '0');
            if (days > 0) return days + 'd ' + pad(hrs) + 'h ' + pad(mins) + 'm ' + pad(secs) + 's';
            return pad(hrs) + ':' + pad(mins) + ':' + pad(secs);
        }

        function playAlertBeep() {
            const nowMs = Date.now();
            if (nowMs - lastBeepTs < 9000) return;
            lastBeepTs = nowMs;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                gain.gain.setValueAtTime(0.14, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.35);
            } catch (e) {}
        }

        function tickAll() {
            const now = new Date();
            const todayIso = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
            const todayDay = dayNames[now.getDay()];
            const nowSecOfDay = now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds();

            datedList.forEach(act => {
                const clockEl = document.querySelector('[data-countdown-dated="' + String(act.id) + '"]');
                const cardEl  = document.querySelector('.dated-card[data-dated-id="' + String(act.id) + '"]');
                if (!clockEl) return;

                const startDt = parseDateTime(act.activity_date, act.start_time);
                const endDt   = act.end_time ? parseDateTime(act.activity_date, act.end_time) : null;

                if (endDt && now >= endDt) {
                    clockEl.textContent = 'Completed';
                    if (cardEl) cardEl.classList.remove('is-doing');
                } else if (startDt && now >= startDt) {
                    clockEl.textContent = 'Being Done Now';
                    if (cardEl) cardEl.classList.add('is-doing');
                } else if (startDt) {
                    clockEl.textContent = formatCountdown(startDt.getTime() - now.getTime());
                    if (cardEl) cardEl.classList.remove('is-doing');
                }
            });

            let activeCount = 0;
            let doneCount   = 0;
            let alertCandidate = null;

            weeklyList.forEach(sl => {
                const slotEl  = document.querySelector('.slot-card[data-slot-id="' + String(sl.id) + '"]');
                const badgeEl = document.querySelector('[data-slot-badge="' + String(sl.id) + '"]');
                const daysArr = Array.isArray(sl.days_array) ? sl.days_array : String(sl.day_of_week || '').split(',');
                const datesArr = Array.isArray(sl.slot_dates) ? sl.slot_dates : [];

                const startSec = secondsOfDay(sl.start_time);
                const endSec   = secondsOfDay(sl.end_time);

                let isActiveToday = false;
                let hasUpcoming   = false;

                daysArr.forEach((dName, idx) => {
                    const cleanDay = String(dName || '').trim();
                    const dDate = datesArr[idx] || todayIso;

                    if (cleanDay === todayDay || dDate === todayIso) {
                        if (nowSecOfDay >= startSec && nowSecOfDay <= endSec) {
                            isActiveToday = true;
                        } else if (nowSecOfDay < startSec) {
                            hasUpcoming = true;
                        }
                    } else if (dDate > todayIso) {
                        hasUpcoming = true;
                    }
                });

                let state = 'done';
                if (isActiveToday) {
                    state = 'active';
                    activeCount++;
                    const alertKey = todayIso + '-slot-' + String(sl.id);
                    if (!silencedAlertKeys.has(alertKey) && !alertCandidate) {
                        alertCandidate = { key: alertKey, slot: sl, day: todayDay };
                    }
                } else if (hasUpcoming) {
                    state = 'upcoming';
                } else {
                    doneCount++;
                }

                if (slotEl) {
                    slotEl.classList.toggle('being-done', state === 'active');
                }
                if (badgeEl) {
                    if (state === 'done') {
                        badgeEl.innerHTML = '<span class="status-tag done"><i class="fas fa-check"></i> Done</span>';
                    } else if (state === 'active') {
                        badgeEl.innerHTML = '<span class="status-tag active"><i class="fas fa-circle"></i> Being Done Now</span>';
                    } else {
                        badgeEl.innerHTML = '';
                    }
                }
            });

            const liveActEl  = document.getElementById('liveActiveCount');
            const liveDoneEl = document.getElementById('liveDoneCount');
            if (liveActEl) liveActEl.textContent = String(activeCount);
            if (liveDoneEl) liveDoneEl.textContent = String(doneCount);

            if (alertCandidate) {
                currentAlertKey = alertCandidate.key;
                alarmTitle.textContent = 'Activity Time Reached: ' + alertCandidate.slot.activity_name;
                alarmMeta.textContent  = alertCandidate.day + ' (' + format12hJs(alertCandidate.slot.start_time) + ' – ' + format12hJs(alertCandidate.slot.end_time) + ') — Highlighted in green.';
                alarmBanner.classList.add('show');
                playAlertBeep();
                if ('Notification' in window && Notification.permission === 'granted' && (Date.now() - lastBeepTs < 1000)) {
                    new Notification('Activity Time Reached: ' + alertCandidate.slot.activity_name, {
                        body: alertCandidate.day + ' · ' + format12hJs(alertCandidate.slot.start_time) + ' – ' + format12hJs(alertCandidate.slot.end_time)
                    });
                }
            } else {
                currentAlertKey = null;
                alarmBanner.classList.remove('show');
            }
        }

        if (silenceBtn) {
            silenceBtn.addEventListener('click', () => {
                if (currentAlertKey) {
                    silencedAlertKeys.add(currentAlertKey);
                }
                alarmBanner.classList.remove('show');
            });
        }

        tickAll();
        setInterval(tickAll, 1000);
    })();
</script>
</body>
</html>