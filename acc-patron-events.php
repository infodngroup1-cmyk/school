<?php
session_start();
require_once __DIR__ . '/db.php';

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

// Resolve school_id reliably from session or account_holders table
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
| ENSURE TABLES & COLUMNS EXIST (strictly scoped by school_id)
|--------------------------------------------------------------------------
*/
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_events (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        school_id INT UNSIGNED NOT NULL,
        class_id INT UNSIGNED DEFAULT NULL,
        created_by_teacher_id INT UNSIGNED DEFAULT NULL,
        created_by_holder_id INT UNSIGNED DEFAULT NULL,
        event_name VARCHAR(255) NOT NULL,
        location VARCHAR(255) DEFAULT NULL,
        description TEXT DEFAULT NULL,
        event_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME DEFAULT NULL,
        notify_minutes INT NOT NULL DEFAULT 0,
        notified_at DATETIME DEFAULT NULL,
        share_with_teachers TINYINT(1) NOT NULL DEFAULT 1,
        share_with_account_holders TINYINT(1) NOT NULL DEFAULT 0,
        account_holder_ids TEXT DEFAULT NULL,
        as_announcement TINYINT(1) NOT NULL DEFAULT 0,
        announcement_id INT UNSIGNED DEFAULT NULL,
        announcement_audience ENUM('teachers','all','students_parents','class_students') DEFAULT 'all',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_school_date (school_id, event_date, start_time),
        INDEX idx_school_holder (school_id, created_by_holder_id, event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

foreach ([
    "created_by_holder_id INT UNSIGNED DEFAULT NULL AFTER created_by_teacher_id",
    "share_with_account_holders TINYINT(1) NOT NULL DEFAULT 0 AFTER share_with_teachers",
    "account_holder_ids TEXT DEFAULT NULL AFTER share_with_account_holders"
] as $alter_col) {
    $col_name = strtok($alter_col, ' ');
    $chk = @mysqli_query($conn, "SHOW COLUMNS FROM school_events LIKE '" . mysqli_real_escape_string($conn, $col_name) . "'");
    if ($chk && mysqli_num_rows($chk) === 0) {
        @mysqli_query($conn, "ALTER TABLE school_events ADD COLUMN {$alter_col}");
    }
}

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_announcements (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        school_id INT(11) NOT NULL,
        sender_type ENUM('system','school') NOT NULL DEFAULT 'school',
        sender_id INT(11) DEFAULT NULL,
        sender_name VARCHAR(150) NOT NULL DEFAULT 'System',
        audience ENUM('teachers','all','students_parents','class_students') NOT NULL DEFAULT 'all',
        channel ENUM('email','phone','both') NOT NULL DEFAULT 'email',
        scope_type ENUM('all','level','class','individual') NOT NULL DEFAULT 'all',
        scope_level VARCHAR(20) DEFAULT NULL,
        scope_class INT(11) DEFAULT NULL,
        total_recipients INT(11) NOT NULL DEFAULT 0,
        title VARCHAR(200) NOT NULL,
        body TEXT NOT NULL,
        priority ENUM('normal','high','urgent') NOT NULL DEFAULT 'normal',
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_timestamp(),
        INDEX idx_school_ann (school_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_announcement_recipients (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        announcement_id INT(11) NOT NULL,
        school_id INT(11) NOT NULL,
        recipient_type ENUM('teacher','parent','student','account') NOT NULL,
        recipient_id INT(11) NOT NULL,
        recipient_name VARCHAR(150) DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        read_at DATETIME DEFAULT NULL,
        delivered_at DATETIME DEFAULT current_timestamp(),
        INDEX idx_school_rec (school_id, recipient_type, recipient_id),
        INDEX idx_ann_id (announcement_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
");

function redirect_patron_events(array $params = []): void {
    $qs = $params ? ('?' . http_build_query($params)) : '';
    header('Location: acc-patron-events.php' . $qs);
    exit;
}

function fmt_time_12($t): string {
    if (empty($t)) return '';
    $ts = strtotime((string)$t);
    return $ts ? date('g:i A', $ts) : (string)$t;
}

function fmt_notify_label($mins): string {
    $m = (int)$mins;
    if ($m === 0) return 'At start time';
    if ($m === 1440) return '1 day before';
    if ($m >= 60 && $m % 60 === 0) return ($m / 60) . ' hr before';
    return $m . ' min before';
}

function is_event_sent_to_holder(array $ev, int $holderId): bool {
    if ((int)($ev['created_by_holder_id'] ?? 0) === $holderId) {
        return true;
    }
    if (empty($ev['created_by_holder_id']) && empty($ev['created_by_teacher_id'])) {
        return true;
    }
    if ((int)($ev['share_with_account_holders'] ?? 0) !== 1) {
        return false;
    }
    $raw = trim((string)($ev['account_holder_ids'] ?? ''));
    if ($raw === '' || $raw === '[]' || strtolower($raw) === 'null') {
        return true;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || count($decoded) === 0) {
        return true;
    }
    foreach ($decoded as $idVal) {
        if ((int)$idVal === $holderId) {
            return true;
        }
    }
    return false;
}

function resolve_patron_recipients(mysqli $conn, int $schoolId, string $audience): array {
    $recipients = [];

    if ($audience === 'teachers' || $audience === 'all') {
        $t_chk = @mysqli_query($conn, "SHOW TABLES LIKE 'teachers'");
        if ($t_chk && mysqli_num_rows($t_chk) > 0) {
            $cols = [];
            $c_res = @mysqli_query($conn, "SHOW COLUMNS FROM teachers");
            if ($c_res) {
                while ($cr = mysqli_fetch_assoc($c_res)) {
                    $cols[] = $cr['Field'];
                }
            }
            if (in_array('school_id', $cols, true)) {
                $has_first = in_array('first_name', $cols, true);
                $has_last  = in_array('last_name', $cols, true);
                $has_full  = in_array('full_name', $cols, true);
                $has_name  = in_array('name', $cols, true);

                if ($has_first && $has_last) {
                    $expr = "TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,'')))";
                } elseif ($has_full) {
                    $expr = "full_name";
                } elseif ($has_name) {
                    $expr = "name";
                } else {
                    $expr = "CONCAT('Teacher #', id)";
                }

                $stmt = mysqli_prepare($conn, "SELECT id, {$expr} AS rname FROM teachers WHERE school_id = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $schoolId);
                    mysqli_stmt_execute($stmt);
                    $res = mysqli_stmt_get_result($stmt);
                    while ($row = mysqli_fetch_assoc($res)) {
                        $recipients[] = [
                            'type' => 'teacher',
                            'id'   => (int)$row['id'],
                            'name' => ($row['rname'] !== '' ? $row['rname'] : ('Teacher #' . $row['id']))
                        ];
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    if ($audience === 'students_parents' || $audience === 'all') {
        $s_chk = @mysqli_query($conn, "SHOW TABLES LIKE 'students'");
        if ($s_chk && mysqli_num_rows($s_chk) > 0) {
            $stmt = mysqli_prepare($conn, "
                SELECT id, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS rname
                FROM students
                WHERE school_id = ?
            ");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $schoolId);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($res)) {
                    $recipients[] = [
                        'type' => 'student',
                        'id'   => (int)$row['id'],
                        'name' => ($row['rname'] !== '' ? $row['rname'] : ('Student #' . $row['id']))
                    ];
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    return $recipients;
}

$message = '';
$messageType = '';

/*
|--------------------------------------------------------------------------
| HANDLE POST: CREATE / EDIT / DELETE OWN EVENT / MARK NOTIFIED
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_event') {
        $eventId        = (int)($_POST['event_id'] ?? 0);
        $eventName      = trim((string)($_POST['event_name'] ?? ''));
        $location       = trim((string)($_POST['location'] ?? ''));
        $description    = trim((string)($_POST['description'] ?? ''));
        $eventDate      = trim((string)($_POST['event_date'] ?? ''));
        $startTimeRaw   = trim((string)($_POST['start_time'] ?? ''));
        $endTimeRaw     = trim((string)($_POST['end_time'] ?? ''));
        $notifyMinutes  = (int)($_POST['notify_minutes'] ?? 10);
        $shareTeachers  = !empty($_POST['share_with_teachers']) ? 1 : 0;
        $asAnnouncement = !empty($_POST['as_announcement']) ? 1 : 0;
        $annAudience    = trim((string)($_POST['announcement_audience'] ?? 'all'));

        $allowedNotify = [0, 5, 10, 15, 30, 60, 1440];
        if (!in_array($notifyMinutes, $allowedNotify, true)) {
            $notifyMinutes = 10;
        }
        if (!in_array($annAudience, ['teachers', 'all', 'students_parents'], true)) {
            $annAudience = 'all';
        }
        if ($asAnnouncement && $annAudience === 'teachers') {
            $shareTeachers = 1;
        }

        $errors = [];
        if ($schoolId <= 0) {
            $errors[] = 'School context could not be verified.';
        }
        if ($eventName === '') {
            $errors[] = 'Event name is required.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
            $errors[] = 'Please provide a valid event date.';
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTimeRaw)) {
            $errors[] = 'Please provide a valid start time.';
        }

        $startTime = strlen($startTimeRaw) === 5 ? ($startTimeRaw . ':00') : $startTimeRaw;
        $endTime   = null;
        if ($endTimeRaw !== '') {
            if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $endTimeRaw)) {
                $errors[] = 'Please provide a valid end time or leave it blank.';
            } else {
                $endTime = strlen($endTimeRaw) === 5 ? ($endTimeRaw . ':00') : $endTimeRaw;
            }
        }

        if (empty($errors)) {
            $locationVal    = $location !== '' ? $location : null;
            $descriptionVal = $description !== '' ? $description : null;

            mysqli_begin_transaction($conn);
            try {
                $annId = null;

                if ($asAnnouncement) {
                    $recipients = resolve_patron_recipients($conn, $schoolId, $annAudience);
                    $totalRec   = count($recipients);

                    $timeLine  = fmt_time_12($startTime) . ($endTime ? (' – ' . fmt_time_12($endTime)) : '');
                    $annBody   = $description !== '' ? $description : "Scheduled event on {$eventDate}";
                    $annBody  .= "\n\n📅 Date: {$eventDate}";
                    $annBody  .= "\n⏰ Time: {$timeLine}";
                    if ($location !== '') {
                        $annBody .= "\n📍 Location: {$location}";
                    }

                    $senderLbl = $holderName . ' (Patron)';

                    $insA = mysqli_prepare($conn, "
                        INSERT INTO school_announcements
                            (school_id, sender_type, sender_id, sender_name, audience, total_recipients, title, body, priority)
                        VALUES (?, 'school', ?, ?, ?, ?, ?, ?, 'normal')
                    ");
                    if (!$insA) {
                        throw new Exception('Failed to prepare announcement insert.');
                    }
                    mysqli_stmt_bind_param(
                        $insA,
                        "iississ",
                        $schoolId,
                        $holderId,
                        $senderLbl,
                        $annAudience,
                        $totalRec,
                        $eventName,
                        $annBody
                    );
                    if (!mysqli_stmt_execute($insA)) {
                        throw new Exception('Failed to publish announcement.');
                    }
                    $annId = (int)mysqli_insert_id($conn);
                    mysqli_stmt_close($insA);

                    if ($totalRec > 0) {
                        $insR = mysqli_prepare($conn, "
                            INSERT INTO school_announcement_recipients
                                (announcement_id, school_id, recipient_type, recipient_id, recipient_name)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        if ($insR) {
                            foreach ($recipients as $rec) {
                                $rtype = $rec['type'];
                                $rid   = (int)$rec['id'];
                                $rname = $rec['name'];
                                mysqli_stmt_bind_param($insR, "iisis", $annId, $schoolId, $rtype, $rid, $rname);
                                mysqli_stmt_execute($insR);
                            }
                            mysqli_stmt_close($insR);
                        }
                    }
                }

                if ($eventId > 0) {
                    $stmt = mysqli_prepare($conn, "
                        UPDATE school_events
                        SET event_name = ?,
                            location = ?,
                            description = ?,
                            event_date = ?,
                            start_time = ?,
                            end_time = ?,
                            notify_minutes = ?,
                            notified_at = NULL,
                            share_with_teachers = ?,
                            as_announcement = ?,
                            announcement_id = COALESCE(?, announcement_id),
                            announcement_audience = ?
                        WHERE id = ? AND school_id = ? AND created_by_holder_id = ?
                    ");
                    if (!$stmt) {
                        throw new Exception('Failed to prepare event update.');
                    }
                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssiiiisiii",
                        $eventName,
                        $locationVal,
                        $descriptionVal,
                        $eventDate,
                        $startTime,
                        $endTime,
                        $notifyMinutes,
                        $shareTeachers,
                        $asAnnouncement,
                        $annId,
                        $annAudience,
                        $eventId,
                        $schoolId,
                        $holderId
                    );
                    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) === 0) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('You can only edit events you created. Sent or admin events cannot be edited.');
                    }
                    mysqli_stmt_close($stmt);
                    mysqli_commit($conn);
                    redirect_patron_events(['saved' => '1', 'updated' => '1', 'announced' => $asAnnouncement ? '1' : '0']);
                } else {
                    $stmt = mysqli_prepare($conn, "
                        INSERT INTO school_events
                            (school_id, created_by_holder_id, event_name, location, description,
                             event_date, start_time, end_time, notify_minutes, share_with_teachers,
                             as_announcement, announcement_id, announcement_audience)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if (!$stmt) {
                        throw new Exception('Failed to prepare event creation.');
                    }
                    mysqli_stmt_bind_param(
                        $stmt,
                        "iissssssiiiis",
                        $schoolId,
                        $holderId,
                        $eventName,
                        $locationVal,
                        $descriptionVal,
                        $eventDate,
                        $startTime,
                        $endTime,
                        $notifyMinutes,
                        $shareTeachers,
                        $asAnnouncement,
                        $annId,
                        $annAudience
                    );
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Failed to create event.');
                    }
                    mysqli_stmt_close($stmt);
                    mysqli_commit($conn);
                    redirect_patron_events(['saved' => '1', 'announced' => $asAnnouncement ? '1' : '0']);
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = $e->getMessage();
                $messageType = 'error';
            }
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    } elseif ($action === 'delete_event') {
        $deleteId = (int)($_POST['event_id'] ?? 0);
        if ($deleteId > 0 && $schoolId > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM school_events WHERE id = ? AND school_id = ? AND created_by_holder_id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iii", $deleteId, $schoolId, $holderId);
                mysqli_stmt_execute($stmt);
                $deleted = mysqli_stmt_affected_rows($stmt) > 0;
                mysqli_stmt_close($stmt);
                redirect_patron_events([$deleted ? 'deleted' : 'error_own' => '1']);
            }
        }
    } elseif ($action === 'mark_notified') {
        $nid = (int)($_POST['event_id'] ?? 0);
        if ($nid > 0 && $schoolId > 0) {
            $stmt = mysqli_prepare($conn, "
                UPDATE school_events
                SET notified_at = NOW()
                WHERE id = ? AND school_id = ? AND notified_at IS NULL
            ");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ii", $nid, $schoolId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGES
|--------------------------------------------------------------------------
*/
if (($_GET['saved'] ?? '') === '1') {
    $baseMsg = (($_GET['updated'] ?? '') === '1') ? 'Your event has been updated.' : 'New event created successfully.';
    if (($_GET['announced'] ?? '') === '1') {
        $baseMsg .= ' Also published as a school announcement.';
    }
    $message = $baseMsg;
    $messageType = 'success';
} elseif (($_GET['deleted'] ?? '') === '1') {
    $message = 'Event deleted.';
    $messageType = 'success';
} elseif (($_GET['error_own'] ?? '') === '1') {
    $message = 'You can only delete events created by you.';
    $messageType = 'error';
}

/*
|--------------------------------------------------------------------------
| FETCH EVENTS SENT TO PATRON & CREATED BY PATRON (scoped by school_id)
|--------------------------------------------------------------------------
*/
$q      = trim((string)($_GET['q'] ?? ''));
$filter = trim((string)($_GET['filter'] ?? 'all_relevant'));

$allSchoolRows    = [];
$myUpcomingEvents = [];
$sentToMeEvents   = [];
$filteredEvents   = [];
$notifyWatchList  = [];

$myUpcomingCount = 0;
$sentToMeCount   = 0;
$todayCount      = 0;
$dueReminderCount = 0;

if ($schoolId > 0) {
    $sEv = mysqli_prepare($conn, "
        SELECT id, school_id, created_by_holder_id, created_by_teacher_id,
               event_name, location, description, event_date, start_time, end_time,
               notify_minutes, notified_at, share_with_teachers,
               share_with_account_holders, account_holder_ids,
               as_announcement, announcement_audience, created_at
        FROM school_events
        WHERE school_id = ?
        ORDER BY event_date ASC, start_time ASC, id ASC
    ");
    if ($sEv) {
        mysqli_stmt_bind_param($sEv, "i", $schoolId);
        mysqli_stmt_execute($sEv);
        $rEv = mysqli_stmt_get_result($sEv);
        $nowTs = time();
        $todayStr = date('Y-m-d', $nowTs);

        while ($row = mysqli_fetch_assoc($rEv)) {
            $isMine   = ((int)($row['created_by_holder_id'] ?? 0) === $holderId);
            $isSentMe = is_event_sent_to_holder($row, $holderId);

            if (!$isMine && !$isSentMe) {
                continue;
            }

            $row['is_mine'] = $isMine;
            $allSchoolRows[] = $row;

            $endCompareTs = strtotime($row['event_date'] . ' ' . (!empty($row['end_time']) ? $row['end_time'] : $row['start_time']));
            $startTs      = strtotime($row['event_date'] . ' ' . $row['start_time']);
            $endTs        = !empty($row['end_time']) ? strtotime($row['event_date'] . ' ' . $row['end_time']) : null;
            $pastEnd      = ($endTs !== null && $endTs !== false && $nowTs >= $endTs);

            if ($row['event_date'] === $todayStr) {
                $todayCount++;
            }

            if ($isMine && $endCompareTs !== false && $endCompareTs >= $nowTs) {
                $myUpcomingEvents[] = $row;
            }

            if ($isSentMe && !$isMine) {
                $sentToMeEvents[] = $row;
            }

            if ($row['event_date'] >= date('Y-m-d', strtotime('-1 day'))) {
                $triggerTs = $startTs - ((int)$row['notify_minutes'] * 60);
                $tenMinTs  = $startTs - (10 * 60);
                $isDue = (!$pastEnd && $startTs && (($nowTs >= $triggerTs && $nowTs <= $startTs + 3600) || ($nowTs >= $tenMinTs && $nowTs <= $startTs + 3600)));
                if (!$pastEnd && empty($row['notified_at']) && $startTs && $nowTs <= $startTs + 3600) {
                    $dueReminderCount++;
                }
                $row['due_now'] = $isDue;
                $notifyWatchList[] = $row;
            }
        }
        mysqli_stmt_close($sEv);
    }

    $myUpcomingCount = count($myUpcomingEvents);
    $sentToMeCount   = count($sentToMeEvents);

    foreach ($allSchoolRows as $row) {
        $endCompareTs = strtotime($row['event_date'] . ' ' . (!empty($row['end_time']) ? $row['end_time'] : $row['start_time']));
        $isMine = !empty($row['is_mine']);
        $isSentOnly = is_event_sent_to_holder($row, $holderId) && !$isMine;

        if ($filter === 'my_upcoming') {
            if (!($isMine && $endCompareTs !== false && $endCompareTs >= time())) continue;
        } elseif ($filter === 'sent_to_me') {
            if (!$isSentOnly) continue;
        } elseif ($filter === 'today') {
            if ($row['event_date'] !== date('Y-m-d')) continue;
        } else {
            $filter = 'all_relevant';
        }

        if ($q !== '') {
            $hay = strtolower(($row['event_name'] ?? '') . ' ' . ($row['location'] ?? '') . ' ' . ($row['description'] ?? ''));
            if (strpos($hay, strtolower($q)) === false) continue;
        }
        $filteredEvents[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events | Patron Portal — Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;--purple:#7c3aed;--purple-light:rgba(124,58,237,0.12);--success:#10b981;--success-light:rgba(16,185,129,0.12);--warning:#f59e0b;--warning-light:rgba(245,158,11,0.14);--danger:#ef4444;--danger-light:rgba(239,68,68,0.12);--sidebar-bg:#fff;--sidebar-hover:#f1f5f9;--sidebar-active:rgba(37,99,235,0.10);--sidebar-text:#475569;--sidebar-text-active:#0f172a;--sidebar-border:#e2e8f0;--sidebar-title:#94a3b8;--bg-body:#f8fafc;--bg-card:#fff;--bg-alt:#f1f5f9;--text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;--border-color:#e2e8f0;--shadow-sm:0 1px 3px rgba(0,0,0,0.06);--shadow-md:0 4px 12px rgba(0,0,0,0.07);--shadow-lg:0 20px 45px rgba(0,0,0,0.14);}
        [data-theme="dark"]{--primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;--purple:#a78bfa;--purple-light:rgba(167,139,250,0.16);--success:#34d399;--success-light:rgba(52,211,153,0.15);--warning:#fbbf24;--warning-light:rgba(251,191,36,0.18);--danger:#f87171;--danger-light:rgba(239,68,68,0.16);--sidebar-bg:#0f172a;--sidebar-hover:rgba(255,255,255,0.05);--sidebar-active:rgba(59,130,246,0.18);--sidebar-text:#cbd5e1;--sidebar-text-active:#fff;--sidebar-border:rgba(255,255,255,0.08);--sidebar-title:#94a3b8;--bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#0f172a;--text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;--border-color:#334155;--shadow-sm:0 1px 3px rgba(0,0,0,0.3);--shadow-md:0 4px 12px rgba(0,0,0,0.4);--shadow-lg:0 20px 45px rgba(0,0,0,0.55);}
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
        .icon-btn{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;position:relative;}
        .icon-btn:hover{border-color:var(--primary);color:var(--primary);}
        .rem-dot{position:absolute;top:7px;right:8px;width:8px;height:8px;border-radius:50%;background:var(--warning);display:none;}
        .rem-dot.active{display:block;}
        .content{padding:28px;flex:1;}

        /* REMINDER BANNER & DUE STRIP */
        .live-alarm-banner{display:none;cursor:pointer;background:linear-gradient(135deg,rgba(245,158,11,0.18),rgba(37,99,235,0.16));border:2px solid var(--warning);border-radius:16px;padding:16px 20px;margin-bottom:20px;box-shadow:0 0 26px rgba(245,158,11,0.35);align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;animation:bannerPulse 1.8s ease-in-out infinite;}
        .live-alarm-banner.show{display:flex;}
        @keyframes bannerPulse{0%,100%{box-shadow:0 0 18px rgba(245,158,11,0.25);}50%{box-shadow:0 0 32px rgba(245,158,11,0.55);}}
        .live-alarm-left{display:flex;align-items:center;gap:14px;}
        .live-alarm-icon{width:44px;height:44px;border-radius:12px;background:var(--warning);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
        .live-alarm-title{font-weight:700;font-size:15px;}
        .live-alarm-meta{font-size:13px;color:var(--text-secondary);margin-top:2px;}

        .reminder-strip{background:var(--bg-card);border:1px solid var(--border-color);border-left:4px solid var(--warning);border-radius:14px;padding:14px 18px;margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;box-shadow:var(--shadow-sm);}
        .reminder-strip strong{font-size:14px;display:block;margin-bottom:2px;}
        .reminder-strip span{font-size:12.5px;color:var(--text-muted);}

        .alert{padding:13px 16px;border-radius:12px;margin-bottom:18px;font-size:14px;display:flex;align-items:center;gap:10px;}
        .alert-success{background:var(--success-light);color:#059669;border:1px solid rgba(16,185,129,0.28);}
        [data-theme="dark"] .alert-success{color:var(--success);}
        .alert-error{background:var(--danger-light);color:#dc2626;border:1px solid rgba(239,68,68,0.28);}
        [data-theme="dark"] .alert-error{color:var(--danger);}

        .page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px;flex-wrap:wrap;}
        .page-head h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px;}
        .page-head h1 i{color:var(--primary);}
        .page-head .sub{font-size:13.5px;color:var(--text-muted);margin-top:4px;}

        .btn{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:10px;font-size:14px;font-weight:600;text-decoration:none;cursor:pointer;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);font-family:'Inter',sans-serif;transition:.2s;}
        .btn:hover{border-color:var(--primary);color:var(--primary);}
        .btn.primary{background:var(--primary);color:#fff;border-color:var(--primary);box-shadow:0 6px 18px rgba(37,99,235,0.28);}
        .btn.primary:hover{background:var(--primary-dark);color:#fff;}
        .btn.sm{padding:7px 12px;font-size:12.5px;border-radius:8px;}
        .btn.danger-outline{color:var(--danger);border-color:rgba(239,68,68,0.3);}
        .btn.danger-outline:hover{background:var(--danger);color:#fff;border-color:var(--danger);}

        .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:14px;margin-bottom:22px;}
        .stat-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:16px 18px;display:flex;align-items:center;gap:14px;box-shadow:var(--shadow-sm);}
        .stat-ic{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;flex-shrink:0;}
        .stat-ic.blue{background:linear-gradient(135deg,#2563eb,#3b82f6);}
        .stat-ic.purple{background:linear-gradient(135deg,#7c3aed,#a78bfa);}
        .stat-ic.green{background:linear-gradient(135deg,#10b981,#34d399);}
        .stat-ic.amber{background:linear-gradient(135deg,#f59e0b,#fbbf24);}
        .stat-num{font-family:'Poppins',sans-serif;font-size:21px;font-weight:700;line-height:1.1;}
        .stat-lbl{font-size:12.5px;color:var(--text-muted);margin-top:2px;}

        .section-block{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:22px;box-shadow:var(--shadow-sm);margin-bottom:24px;}
        .section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap;}
        .section-head h2{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;display:flex;align-items:center;gap:9px;}
        .section-head h2 i{color:var(--primary);}
        .section-head p{font-size:13px;color:var(--text-muted);}

        .toolbar{background:var(--bg-alt);border:1px solid var(--border-color);border-radius:12px;padding:12px 14px;margin-bottom:18px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;}
        .filter-pills{display:flex;gap:8px;flex-wrap:wrap;}
        .pill-link{padding:7px 13px;border-radius:50px;font-size:12.5px;font-weight:600;text-decoration:none;color:var(--text-secondary);background:var(--bg-card);border:1px solid var(--border-color);}
        .pill-link:hover{color:var(--primary);border-color:var(--primary);}
        .pill-link.active{background:var(--primary);color:#fff;border-color:var(--primary);}
        .search-box{display:flex;gap:8px;align-items:center;flex:1 1 230px;max-width:340px;}
        .search-input-wrap{position:relative;flex:1;}
        .search-input-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;}
        .search-input-wrap input{width:100%;padding:8px 12px 8px 34px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-card);color:var(--text-primary);font-size:13px;outline:none;font-family:inherit;}

        .events-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:16px;}
        .event-card{background:var(--bg-body);border:1px solid var(--border-color);border-radius:14px;padding:18px;display:flex;flex-direction:column;justify-content:space-between;gap:12px;transition:.25s ease;position:relative;}
        .event-card:hover{border-color:var(--primary);box-shadow:var(--shadow-md);}

        .event-card.time-reached{
            cursor:pointer;
            border:2px solid var(--warning);
            background:linear-gradient(145deg, rgba(245,158,11,0.15), rgba(37,99,235,0.09));
            box-shadow:0 0 0 4px rgba(245,158,11,0.24), 0 10px 28px rgba(245,158,11,0.38);
            animation:cardGlow 1.6s ease-in-out infinite;
        }
        @keyframes cardGlow{
            0%,100%{box-shadow:0 0 0 3px rgba(245,158,11,0.22), 0 8px 22px rgba(245,158,11,0.32);}
            50%{box-shadow:0 0 0 6px rgba(245,158,11,0.38), 0 12px 34px rgba(245,158,11,0.58);}
        }
        .reached-pill{
            display:none;
            align-items:center;
            gap:5px;
            font-size:11px;
            font-weight:800;
            padding:3px 9px;
            border-radius:50px;
            background:var(--warning);
            color:#0f172a;
            text-transform:uppercase;
            letter-spacing:.3px;
        }
        .event-card.time-reached .reached-pill{display:inline-flex;}

        .countdown-box{
            margin-top:10px;
            padding:8px 11px;
            border-radius:10px;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            font-size:12px;
            font-weight:600;
            color:var(--text-secondary);
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:8px;
        }
        .countdown-val{
            font-family:'Poppins',sans-serif;
            font-weight:700;
            color:var(--primary);
        }
        .event-card.time-reached .countdown-val{
            color:#b45309;
        }
        [data-theme="dark"] .event-card.time-reached .countdown-val{
            color:var(--warning);
        }

        .event-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;}
        .event-date-badge{background:var(--primary-light);color:var(--primary-dark);border-radius:12px;padding:8px 11px;text-align:center;min-width:60px;flex-shrink:0;}
        [data-theme="dark"] .event-date-badge{color:#93c5fd;}
        .event-date-badge .m{font-size:10.5px;font-weight:700;text-transform:uppercase;}
        .event-date-badge .d{font-family:'Poppins',sans-serif;font-size:19px;font-weight:700;line-height:1.1;}
        .event-date-badge .y{font-size:10.5px;opacity:.85;}
        .event-title{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;line-height:1.3;}
        .event-meta{display:flex;flex-direction:column;gap:5px;margin-top:8px;font-size:12.5px;color:var(--text-secondary);}
        .event-meta span{display:flex;align-items:center;gap:7px;}
        .event-meta i{width:14px;color:var(--primary);}
        .event-desc{font-size:13px;color:var(--text-secondary);line-height:1.5;background:var(--bg-card);padding:10px 12px;border-radius:10px;border:1px solid var(--border-color);white-space:pre-line;}
        .event-badges{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;align-items:center;}
        .chip{font-size:11px;font-weight:700;padding:3px 9px;border-radius:50px;display:inline-flex;align-items:center;gap:5px;}
        .chip.admin{background:var(--purple-light);color:var(--purple);}
        .chip.mine{background:var(--primary-light);color:var(--primary-dark);}
        [data-theme="dark"] .chip.mine{color:#93c5fd;}
        .chip.ann{background:var(--success-light);color:#059669;}
        [data-theme="dark"] .chip.ann{color:var(--success);}
        .event-footer{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:10px;border-top:1px solid var(--border-color);flex-wrap:wrap;}
        .notify-tag{font-size:11.5px;font-weight:600;padding:4px 10px;border-radius:50px;background:var(--warning-light);color:#b45309;display:inline-flex;align-items:center;gap:5px;}
        [data-theme="dark"] .notify-tag{color:var(--warning);}
        .notify-tag.done{background:var(--success-light);color:#059669;}
        [data-theme="dark"] .notify-tag.done{color:var(--success);}
        .event-actions{display:flex;gap:6px;}

        .empty-box{background:var(--bg-body);border:1px dashed var(--border-color);border-radius:14px;padding:36px 20px;text-align:center;color:var(--text-muted);}
        .empty-box i{font-size:34px;opacity:.45;margin-bottom:8px;display:block;color:var(--primary);}

        /* MODAL */
        .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:200;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(2px);}
        .modal-backdrop.show{display:flex;}
        .modal-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:20px;max-width:540px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:var(--shadow-lg);}
        .modal-head{padding:18px 22px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;}
        .modal-head h2{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;}
        .modal-close{width:34px;height:34px;border-radius:8px;border:1px solid var(--border-color);background:var(--bg-alt);color:var(--text-secondary);cursor:pointer;font-size:15px;}
        .modal-body{padding:20px 22px;display:flex;flex-direction:column;gap:14px;}
        .form-group{display:flex;flex-direction:column;gap:6px;}
        .form-group label{font-size:13px;font-weight:600;}
        .form-group input,.form-group textarea,.form-group select{width:100%;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-family:'Inter',sans-serif;font-size:14px;outline:none;}
        .form-group input:focus,.form-group textarea:focus,.form-group select:focus{border-color:var(--primary);background:var(--bg-card);}
        .form-row-2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
        .share-box{background:var(--bg-alt);border:1px solid var(--border-color);border-radius:12px;padding:12px 14px;display:flex;flex-direction:column;gap:10px;}
        .check-row{display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-size:13.5px;}
        .check-row input[type="checkbox"]{width:18px;height:18px;margin-top:2px;accent-color:var(--primary);cursor:pointer;}
        .check-hint{font-size:12px;color:var(--text-muted);display:block;margin-top:2px;}
        .ann-aud-wrap{display:none;padding-top:8px;border-top:1px dashed var(--border-color);}
        .ann-aud-wrap.show{display:block;}
        .modal-foot{padding:14px 22px;border-top:1px solid var(--border-color);display:flex;justify-content:flex-end;gap:10px;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}}
        @media(max-width:640px){.content{padding:20px 16px;}.topbar{padding:12px 16px;}.form-row-2{grid-template-columns:1fr;}}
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
            <a href="acc-patron-dashboard.php" class="nav-item active"><i class="fas fa-bed"></i> Dashboard</a>
            <a href="acc-patron-attendance.php" class="nav-item"><i class="fas fa-user-check"></i> Attendance</a>
            <a href="acc-patron-checkin.php" class="nav-item"><i class="fas fa-sign-in-alt"></i> Check In</a>
            <a href="acc-patron-dormitory.php" class="nav-item"><i class="fas fa-building"></i> Dormitory Management</a>
            <a href="acc-patron-activities.php" class="nav-item"><i class="fas fa-running"></i> School Activities</a>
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
            <a href="acc-patron-events.php?logout=1" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle menu"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Events &amp; Reminders</div>
                    <div class="page-subtitle"><?= htmlspecialchars($schoolName); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button type="button" class="icon-btn" id="enableNotifyBtn" title="Enable browser reminders &amp; check due events">
                    <i class="fas fa-bell"></i>
                    <span class="rem-dot <?= $dueReminderCount > 0 ? 'active' : ''; ?>" id="remDot"></span>
                </button>
                <button type="button" class="icon-btn" id="themeToggle" title="Toggle theme"><i class="fas fa-moon"></i></button>
            </div>
        </header>

        <main class="content">
            <!-- Live Reminder Trigger Banner -->
            <div class="live-alarm-banner" id="liveAlarmBanner" role="alert" title="Click to stop & never notify in a special way again">
                <div class="live-alarm-left">
                    <div class="live-alarm-icon"><i class="fas fa-bell"></i></div>
                    <div>
                        <div class="live-alarm-title" id="alarmEventTitle">Event Reminder</div>
                        <div class="live-alarm-meta" id="alarmEventMeta"></div>
                    </div>
                </div>
                <button type="button" class="btn sm primary" id="dismissAlarmBtn">Stop &amp; Dismiss</button>
            </div>

            <!-- Active Reminder Watcher Status -->
            <div class="reminder-strip">
                <div>
                    <strong><i class="fas fa-bell" style="color:var(--warning);margin-right:6px;"></i> Real-Time Countdown &amp; Reminder Watcher Active</strong>
                    <span>Shows live countdowns and triggers reminders until end time is reached or dismissed. Dismissing an event stops special notifications for it permanently; once end time is reached, notifications stop automatically.</span>
                </div>
                <button type="button" class="btn sm" id="testReminderBtn"><i class="fas fa-volume-up"></i> Check Reminders Now</button>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($messageType); ?>">
                    <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <div>
                    <h1><i class="fas fa-calendar-alt"></i> Events</h1>
                    <div class="sub">Manage events you created, view events sent to you in <strong><?= htmlspecialchars($schoolName); ?></strong>, and track live countdowns. Only events you created can be edited.</div>
                </div>
                <button type="button" class="btn primary" onclick="openEventModal()">
                    <i class="fas fa-plus"></i> Create Event
                </button>
            </div>

            <div class="stats-row">
                <div class="stat-box">
                    <div class="stat-ic blue"><i class="fas fa-calendar-check"></i></div>
                    <div>
                        <div class="stat-num"><?= $myUpcomingCount; ?></div>
                        <div class="stat-lbl">My Upcoming Events</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic purple"><i class="fas fa-inbox"></i></div>
                    <div>
                        <div class="stat-num"><?= $sentToMeCount; ?></div>
                        <div class="stat-lbl">Sent to Patron</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic green"><i class="fas fa-calendar-day"></i></div>
                    <div>
                        <div class="stat-num"><?= $todayCount; ?></div>
                        <div class="stat-lbl">Today's Events</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic amber"><i class="fas fa-bell"></i></div>
                    <div>
                        <div class="stat-num" id="pendingReminderNum"><?= $dueReminderCount; ?></div>
                        <div class="stat-lbl">Pending Reminders</div>
                    </div>
                </div>
            </div>

            <!-- SECTION A: UPCOMING EVENTS CREATED BY PATRON -->
            <section class="section-block">
                <div class="section-head">
                    <div>
                        <h2><i class="fas fa-calendar-plus"></i> Upcoming Events You Created</h2>
                        <p>Events created by <strong><?= htmlspecialchars($holderName); ?></strong> — you can edit or delete only these events.</p>
                    </div>
                    <button type="button" class="btn sm primary" onclick="openEventModal()"><i class="fas fa-plus"></i> Add Upcoming Event</button>
                </div>

                <?php if (!empty($myUpcomingEvents)): ?>
                    <div class="events-grid">
                        <?php foreach ($myUpcomingEvents as $ev):
                            $tsDate   = strtotime($ev['event_date']);
                            $timeStr  = fmt_time_12($ev['start_time']) . (!empty($ev['end_time']) ? (' – ' . fmt_time_12($ev['end_time'])) : '');
                            $notified = !empty($ev['notified_at']);
                        ?>
                            <div class="event-card"
                                 data-event-id="<?= (int)$ev['id']; ?>"
                                 data-event-date="<?= htmlspecialchars($ev['event_date']); ?>"
                                 data-start-time="<?= htmlspecialchars($ev['start_time']); ?>"
                                 data-end-time="<?= htmlspecialchars($ev['end_time'] ?? ''); ?>"
                                 data-notify-minutes="<?= (int)$ev['notify_minutes']; ?>">
                                <div>
                                    <div class="event-top">
                                        <div style="flex:1;min-width:0;">
                                            <div class="event-title"><?= htmlspecialchars($ev['event_name']); ?></div>
                                            <div class="event-meta">
                                                <span><i class="fas fa-clock"></i> <?= htmlspecialchars(date('D, M j, Y', $tsDate ?: time())); ?> · <?= htmlspecialchars($timeStr); ?></span>
                                                <?php if (!empty($ev['location'])): ?>
                                                    <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($ev['location']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="event-date-badge">
                                            <div class="m"><?= htmlspecialchars($tsDate ? date('M', $tsDate) : ''); ?></div>
                                            <div class="d"><?= htmlspecialchars($tsDate ? date('d', $tsDate) : ''); ?></div>
                                            <div class="y"><?= htmlspecialchars($tsDate ? date('Y', $tsDate) : ''); ?></div>
                                        </div>
                                    </div>
                                    <?php if (!empty($ev['description'])): ?>
                                        <div class="event-desc" style="margin-top:10px;"><?= htmlspecialchars($ev['description']); ?></div>
                                    <?php endif; ?>
                                    <div class="countdown-box">
                                        <span><i class="fas fa-hourglass-half"></i> Remaining Time</span>
                                        <span class="countdown-val" data-countdown-for="<?= (int)$ev['id']; ?>">Calculating…</span>
                                    </div>
                                    <div class="event-badges">
                                        <span class="chip mine"><i class="fas fa-user"></i> Created by You</span>
                                        <span class="reached-pill"><i class="fas fa-bolt"></i> Time Reached (Click to Stop)</span>
                                        <?php if ((int)($ev['as_announcement'] ?? 0) === 1): ?>
                                            <span class="chip ann"><i class="fas fa-bullhorn"></i> Announced</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="event-footer">
                                    <span class="notify-tag <?= $notified ? 'done' : ''; ?>">
                                        <i class="fas <?= $notified ? 'fa-check-circle' : 'fa-bell'; ?>"></i>
                                        <?= $notified ? 'Reminded' : htmlspecialchars(fmt_notify_label($ev['notify_minutes'])); ?>
                                    </span>
                                    <div class="event-actions">
                                        <button type="button" class="btn sm" onclick='editEventModal(<?= json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                            <i class="fas fa-pen"></i> Edit
                                        </button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this event?');">
                                            <input type="hidden" name="action" value="delete_event">
                                            <input type="hidden" name="event_id" value="<?= (int)$ev['id']; ?>">
                                            <button type="submit" class="btn sm danger-outline"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-box">
                        <i class="fas fa-calendar-plus"></i>
                        <h3>No upcoming events created by you yet</h3>
                        <p>Click <strong>Create Event</strong> above to schedule an upcoming event and set a reminder.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- SECTION B: EVENTS SENT TO PATRON (READ-ONLY) -->
            <section class="section-block">
                <div class="section-head">
                    <div>
                        <h2><i class="fas fa-inbox"></i> Events Sent to Patron</h2>
                        <p>Events shared with you or created by administration in <strong><?= htmlspecialchars($schoolName); ?></strong> (view &amp; countdown/reminder only — cannot be edited).</p>
                    </div>
                </div>

                <?php if (!empty($sentToMeEvents)): ?>
                    <div class="events-grid">
                        <?php foreach ($sentToMeEvents as $ev):
                            $tsDate   = strtotime($ev['event_date']);
                            $timeStr  = fmt_time_12($ev['start_time']) . (!empty($ev['end_time']) ? (' – ' . fmt_time_12($ev['end_time'])) : '');
                            $notified = !empty($ev['notified_at']);
                            $isAdmin  = empty($ev['created_by_holder_id']) && empty($ev['created_by_teacher_id']);
                        ?>
                            <div class="event-card"
                                 data-event-id="<?= (int)$ev['id']; ?>"
                                 data-event-date="<?= htmlspecialchars($ev['event_date']); ?>"
                                 data-start-time="<?= htmlspecialchars($ev['start_time']); ?>"
                                 data-end-time="<?= htmlspecialchars($ev['end_time'] ?? ''); ?>"
                                 data-notify-minutes="<?= (int)$ev['notify_minutes']; ?>">
                                <div>
                                    <div class="event-top">
                                        <div style="flex:1;min-width:0;">
                                            <div class="event-title"><?= htmlspecialchars($ev['event_name']); ?></div>
                                            <div class="event-meta">
                                                <span><i class="fas fa-clock"></i> <?= htmlspecialchars(date('D, M j, Y', $tsDate ?: time())); ?> · <?= htmlspecialchars($timeStr); ?></span>
                                                <?php if (!empty($ev['location'])): ?>
                                                    <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($ev['location']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="event-date-badge">
                                            <div class="m"><?= htmlspecialchars($tsDate ? date('M', $tsDate) : ''); ?></div>
                                            <div class="d"><?= htmlspecialchars($tsDate ? date('d', $tsDate) : ''); ?></div>
                                            <div class="y"><?= htmlspecialchars($tsDate ? date('Y', $tsDate) : ''); ?></div>
                                        </div>
                                    </div>
                                    <?php if (!empty($ev['description'])): ?>
                                        <div class="event-desc" style="margin-top:10px;"><?= htmlspecialchars($ev['description']); ?></div>
                                    <?php endif; ?>
                                    <div class="countdown-box">
                                        <span><i class="fas fa-hourglass-half"></i> Remaining Time</span>
                                        <span class="countdown-val" data-countdown-for="<?= (int)$ev['id']; ?>">Calculating…</span>
                                    </div>
                                    <div class="event-badges">
                                        <span class="chip admin"><i class="fas <?= $isAdmin ? 'fa-user-shield' : 'fa-share-alt'; ?>"></i> <?= $isAdmin ? 'Sent by School Admin' : 'Sent to You'; ?></span>
                                        <span class="reached-pill"><i class="fas fa-bolt"></i> Time Reached (Click to Stop)</span>
                                    </div>
                                </div>
                                <div class="event-footer">
                                    <span class="notify-tag <?= $notified ? 'done' : ''; ?>">
                                        <i class="fas <?= $notified ? 'fa-check-circle' : 'fa-bell'; ?>"></i>
                                        <?= $notified ? 'Reminded' : htmlspecialchars(fmt_notify_label($ev['notify_minutes'])); ?>
                                    </span>
                                    <span style="font-size:11.5px;color:var(--text-muted);"><i class="fas fa-lock"></i> Read-Only</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-box">
                        <i class="fas fa-inbox"></i>
                        <h3>No events sent to Patron yet</h3>
                        <p>Events shared with you in <strong><?= htmlspecialchars($schoolName); ?></strong> will appear here.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- SECTION C: FILTERED FEED -->
            <section class="section-block">
                <div class="section-head">
                    <div>
                        <h2><i class="fas fa-list"></i> Events Feed</h2>
                        <p>Browse all events available to you in <strong><?= htmlspecialchars($schoolName); ?></strong>.</p>
                    </div>
                </div>

                <div class="toolbar">
                    <div class="filter-pills">
                        <a href="?filter=all_relevant<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'all_relevant' ? 'active' : ''; ?>">All Relevant</a>
                        <a href="?filter=my_upcoming<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'my_upcoming' ? 'active' : ''; ?>">My Upcoming</a>
                        <a href="?filter=sent_to_me<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'sent_to_me' ? 'active' : ''; ?>">Sent to Me</a>
                        <a href="?filter=today<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'today' ? 'active' : ''; ?>">Today</a>
                    </div>
                    <form method="GET" class="search-box">
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
                        <div class="search-input-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" name="q" value="<?= htmlspecialchars($q); ?>" placeholder="Search event or location...">
                        </div>
                        <button type="submit" class="btn sm primary">Filter</button>
                    </form>
                </div>

                <?php if (!empty($filteredEvents)): ?>
                    <div class="events-grid">
                        <?php foreach ($filteredEvents as $ev):
                            $tsDate  = strtotime($ev['event_date']);
                            $timeStr = fmt_time_12($ev['start_time']) . (!empty($ev['end_time']) ? (' – ' . fmt_time_12($ev['end_time'])) : '');
                            $isMine  = !empty($ev['is_mine']);
                        ?>
                            <div class="event-card"
                                 data-event-id="<?= (int)$ev['id']; ?>"
                                 data-event-date="<?= htmlspecialchars($ev['event_date']); ?>"
                                 data-start-time="<?= htmlspecialchars($ev['start_time']); ?>"
                                 data-end-time="<?= htmlspecialchars($ev['end_time'] ?? ''); ?>"
                                 data-notify-minutes="<?= (int)$ev['notify_minutes']; ?>">
                                <div>
                                    <div class="event-top">
                                        <div style="flex:1;min-width:0;">
                                            <div class="event-title"><?= htmlspecialchars($ev['event_name']); ?></div>
                                            <div class="event-meta">
                                                <span><i class="fas fa-clock"></i> <?= htmlspecialchars(date('D, M j, Y', $tsDate ?: time())); ?> · <?= htmlspecialchars($timeStr); ?></span>
                                                <?php if (!empty($ev['location'])): ?>
                                                    <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($ev['location']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="event-date-badge">
                                            <div class="m"><?= htmlspecialchars($tsDate ? date('M', $tsDate) : ''); ?></div>
                                            <div class="d"><?= htmlspecialchars($tsDate ? date('d', $tsDate) : ''); ?></div>
                                            <div class="y"><?= htmlspecialchars($tsDate ? date('Y', $tsDate) : ''); ?></div>
                                        </div>
                                    </div>
                                    <div class="countdown-box">
                                        <span><i class="fas fa-hourglass-half"></i> Remaining Time</span>
                                        <span class="countdown-val" data-countdown-for="<?= (int)$ev['id']; ?>">Calculating…</span>
                                    </div>
                                    <div class="event-badges">
                                        <span class="chip <?= $isMine ? 'mine' : 'admin'; ?>">
                                            <i class="fas <?= $isMine ? 'fa-user' : 'fa-inbox'; ?>"></i>
                                            <?= $isMine ? 'Created by You' : 'Sent to You'; ?>
                                        </span>
                                        <span class="reached-pill"><i class="fas fa-bolt"></i> Time Reached (Click to Stop)</span>
                                    </div>
                                </div>
                                <div class="event-footer">
                                    <span class="notify-tag <?= !empty($ev['notified_at']) ? 'done' : ''; ?>">
                                        <i class="fas fa-bell"></i> <?= !empty($ev['notified_at']) ? 'Reminded' : htmlspecialchars(fmt_notify_label($ev['notify_minutes'])); ?>
                                    </span>
                                    <?php if ($isMine): ?>
                                        <div class="event-actions">
                                            <button type="button" class="btn sm" onclick='editEventModal(<?= json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                                <i class="fas fa-pen"></i> Edit
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-box">
                        <i class="fas fa-filter"></i>
                        <h3>No matching events in this filter</h3>
                        <p>Try clearing your search or switching filter tabs above.</p>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<!-- CREATE / EDIT PATRON EVENT MODAL -->
<div class="modal-backdrop" id="eventModal">
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="eventModalTitle">Create Event</h2>
            <button type="button" class="modal-close" onclick="closeEventModal()" aria-label="Close">&times;</button>
        </div>
        <form method="POST" id="eventForm">
            <input type="hidden" name="action" value="save_event">
            <input type="hidden" name="event_id" id="ev_id" value="0">

            <div class="modal-body">
                <div class="form-group">
                    <label for="ev_name">Event Name *</label>
                    <input type="text" name="event_name" id="ev_name" required placeholder="e.g. Boys Dormitory Inspection & Roll Call">
                </div>

                <div class="form-group">
                    <label for="ev_location">Location</label>
                    <input type="text" name="location" id="ev_location" placeholder="e.g. Boys Hostel / Dining Hall">
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="ev_date">Date *</label>
                        <input type="date" name="event_date" id="ev_date" required value="<?= date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="ev_notify">Reminder Lead Time</label>
                        <select name="notify_minutes" id="ev_notify">
                            <option value="0">At start time</option>
                            <option value="5">5 minutes before</option>
                            <option value="10" selected>10 minutes before</option>
                            <option value="15">15 minutes before</option>
                            <option value="30">30 minutes before</option>
                            <option value="60">1 hour before</option>
                            <option value="1440">1 day before</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="ev_start">Start Time *</label>
                        <input type="time" name="start_time" id="ev_start" required value="18:00">
                    </div>
                    <div class="form-group">
                        <label for="ev_end">End Time (Optional)</label>
                        <input type="time" name="end_time" id="ev_end">
                    </div>
                </div>

                <div class="form-group">
                    <label for="ev_desc">Description / Notes</label>
                    <textarea name="description" id="ev_desc" rows="3" placeholder="Details, instructions, or notes..."></textarea>
                </div>

                <div class="share-box">
                    <label class="check-row">
                        <input type="checkbox" name="share_with_teachers" id="ev_share_teachers" value="1" checked>
                        <span>
                            <strong>Visible to Teachers in <?= htmlspecialchars($shortSchool); ?></strong>
                            <span class="check-hint">Includes this event in school events for <?= htmlspecialchars($shortSchool); ?>.</span>
                        </span>
                    </label>

                    <label class="check-row">
                        <input type="checkbox" name="as_announcement" id="ev_as_ann" value="1">
                        <span>
                            <strong>Also publish as School Announcement</strong>
                            <span class="check-hint">Creates a school announcement for recipients in <?= htmlspecialchars($shortSchool); ?>.</span>
                        </span>
                    </label>

                    <div class="ann-aud-wrap" id="annAudWrap">
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="ev_ann_aud">Announcement Audience (This School Only)</label>
                            <select name="announcement_audience" id="ev_ann_aud">
                                <option value="all">Everyone in <?= htmlspecialchars($shortSchool); ?></option>
                                <option value="teachers">Teachers in <?= htmlspecialchars($shortSchool); ?> Only</option>
                                <option value="students_parents">Students in <?= htmlspecialchars($shortSchool); ?></option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn" onclick="closeEventModal()">Cancel</button>
                <button type="submit" class="btn primary"><i class="fas fa-check"></i> Save Event</button>
            </div>
        </form>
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

    const eventModal = document.getElementById('eventModal');
    const asAnnChk   = document.getElementById('ev_as_ann');
    const annAudWrap = document.getElementById('annAudWrap');
    asAnnChk.addEventListener('change', () => annAudWrap.classList.toggle('show', asAnnChk.checked));

    function openEventModal() {
        document.getElementById('eventModalTitle').textContent = 'Create Event';
        document.getElementById('ev_id').value = '0';
        document.getElementById('ev_name').value = '';
        document.getElementById('ev_location').value = '';
        document.getElementById('ev_date').value = '<?= date('Y-m-d'); ?>';
        document.getElementById('ev_start').value = '18:00';
        document.getElementById('ev_end').value = '';
        document.getElementById('ev_notify').value = '10';
        document.getElementById('ev_desc').value = '';
        document.getElementById('ev_share_teachers').checked = true;
        asAnnChk.checked = false;
        document.getElementById('ev_ann_aud').value = 'all';
        annAudWrap.classList.remove('show');
        eventModal.classList.add('show');
    }

    function editEventModal(ev) {
        if (!ev || !ev.is_mine) {
            alert('Only events created by you can be edited. Sent or admin events are read-only.');
            return;
        }
        document.getElementById('eventModalTitle').textContent = 'Edit Your Event';
        document.getElementById('ev_id').value = ev.id;
        document.getElementById('ev_name').value = ev.event_name || '';
        document.getElementById('ev_location').value = ev.location || '';
        document.getElementById('ev_date').value = ev.event_date || '';
        document.getElementById('ev_start').value = (ev.start_time || '').slice(0, 5);
        document.getElementById('ev_end').value = ev.end_time ? ev.end_time.slice(0, 5) : '';
        document.getElementById('ev_notify').value = String(ev.notify_minutes ?? 10);
        document.getElementById('ev_desc').value = ev.description || '';
        document.getElementById('ev_share_teachers').checked = Number(ev.share_with_teachers ?? 1) === 1;
        asAnnChk.checked = Number(ev.as_announcement ?? 0) === 1;
        document.getElementById('ev_ann_aud').value = ev.announcement_audience || 'all';
        annAudWrap.classList.toggle('show', asAnnChk.checked);
        eventModal.classList.add('show');
    }

    function closeEventModal() { eventModal.classList.remove('show'); }
    eventModal.addEventListener('click', (e) => { if (e.target === eventModal) closeEventModal(); });

    /* REAL-TIME COUNTDOWN, END-TIME STOP, PERMANENT DISMISS & CLICK-TO-STOP */
    (function () {
        const watchEvents = <?= json_encode($notifyWatchList ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const storageKey = 'educbridge-patron-dismissed-<?= (int)$schoolId; ?>-<?= (int)$holderId; ?>';

        const triggeredIds = new Set();
        const stoppedIds = new Set();
        let activeBannerEventId = null;

        try {
            const savedDismissed = JSON.parse(localStorage.getItem(storageKey) || '[]');
            if (Array.isArray(savedDismissed)) {
                savedDismissed.forEach(function (id) {
                    const num = Number(id);
                    if (num > 0) {
                        stoppedIds.add(num);
                        triggeredIds.add(num);
                    }
                });
            }
        } catch (e) {}

        function persistDismissed() {
            try {
                const arr = Array.from(stoppedIds);
                localStorage.setItem(storageKey, JSON.stringify(arr));
            } catch (e) {}
        }

        const banner = document.getElementById('liveAlarmBanner');
        const titleEl = document.getElementById('alarmEventTitle');
        const metaEl = document.getElementById('alarmEventMeta');
        const dismissBtn = document.getElementById('dismissAlarmBtn');
        const notifyBtn = document.getElementById('enableNotifyBtn');
        const testBtn = document.getElementById('testReminderBtn');
        const remDot = document.getElementById('remDot');
        const pendingNumEl = document.getElementById('pendingReminderNum');

        if (notifyBtn && 'Notification' in window) {
            notifyBtn.addEventListener('click', function () {
                if (Notification.permission === 'default') {
                    Notification.requestPermission();
                } else if (Notification.permission === 'granted') {
                    new Notification('Educ Bridge Patron Reminders', { body: 'Event reminders are active.' });
                }
            });
        }

        function playTone() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(740, ctx.currentTime);
                gain.gain.setValueAtTime(0.14, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.4);
            } catch (e) {}
        }

        function parseDateTime(dateStr, timeStr) {
            if (!dateStr || !timeStr) return null;
            const d = String(dateStr).split('-').map(Number);
            const t = String(timeStr).split(':').map(Number);
            if (d.length < 3 || t.length < 2) return null;
            return new Date(d[0], (d[1] || 1) - 1, d[2] || 1, t[0] || 0, t[1] || 0, t[2] || 0);
        }

        function hasEndTimeReached(ev, nowDate) {
            if (!ev || !ev.end_time) return false;
            const endDt = parseDateTime(ev.event_date, ev.end_time);
            return endDt && nowDate >= endDt;
        }

        function formatRemaining(diffMs, ended) {
            if (ended) return 'Ended (No More Reminders)';
            if (diffMs <= 0) return 'Started / Time Reached';
            const totalSecs = Math.floor(diffMs / 1000);
            const days = Math.floor(totalSecs / 86400);
            const hours = Math.floor((totalSecs % 86400) / 3600);
            const mins = Math.floor((totalSecs % 3600) / 60);
            const secs = totalSecs % 60;
            const pad = n => String(n).padStart(2, '0');
            if (days > 0) return days + 'd ' + pad(hours) + 'h ' + pad(mins) + 'm ' + pad(secs) + 's';
            return pad(hours) + ':' + pad(mins) + ':' + pad(secs);
        }

        function updateCountdowns() {
            const now = new Date();
            document.querySelectorAll('.countdown-val[data-countdown-for]').forEach(function (el) {
                const id = Number(el.getAttribute('data-countdown-for'));
                const ev = watchEvents.find(item => Number(item.id) === id);
                if (!ev) return;
                const ended = hasEndTimeReached(ev, now);
                if (ended) {
                    unhighlightEventCard(id);
                    if (activeBannerEventId === id) {
                        banner.classList.remove('show');
                        activeBannerEventId = null;
                    }
                }
                const startDt = parseDateTime(ev.event_date, ev.start_time);
                el.textContent = formatRemaining(startDt ? (startDt.getTime() - now.getTime()) : 0, ended);
            });
            updateReminderIndicators();
        }

        function unhighlightEventCard(eventId) {
            document.querySelectorAll('.event-card[data-event-id="' + String(eventId) + '"]').forEach(function (card) {
                card.classList.remove('time-reached');
            });
        }

        function highlightEventCard(eventId) {
            const id = Number(eventId);
            if (stoppedIds.has(id)) return;
            const ev = watchEvents.find(item => Number(item.id) === id);
            if (ev && hasEndTimeReached(ev, new Date())) {
                unhighlightEventCard(id);
                return;
            }
            document.querySelectorAll('.event-card[data-event-id="' + String(id) + '"]').forEach(function (card) {
                card.classList.add('time-reached');
            });
        }

        function updateReminderIndicators() {
            const now = new Date();
            const remaining = watchEvents.filter(function (ev) {
                const id = Number(ev.id);
                return !stoppedIds.has(id) && !ev.notified_at && !hasEndTimeReached(ev, now);
            }).length;
            if (pendingNumEl) pendingNumEl.textContent = String(remaining);
            if (remDot) remDot.classList.toggle('active', remaining > 0);
        }

        function stopNotificationForEvent(eventId) {
            const id = Number(eventId);
            if (id > 0) {
                stoppedIds.add(id);
                triggeredIds.add(id);
                persistDismissed();
                unhighlightEventCard(id);

                const item = watchEvents.find(e => Number(e.id) === id);
                if (item && !item.notified_at) {
                    item.notified_at = new Date().toISOString();
                    const fd = new URLSearchParams();
                    fd.append('action', 'mark_notified');
                    fd.append('event_id', String(id));
                    fetch('acc-patron-events.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: fd.toString()
                    }).catch(function () {});
                }
            }

            if (!id || activeBannerEventId === id) {
                banner.classList.remove('show');
                activeBannerEventId = null;
            }
            updateReminderIndicators();
        }

        function triggerReminder(ev, reasonText, markOnServer) {
            const id = Number(ev.id);
            const now = new Date();
            if (stoppedIds.has(id) || hasEndTimeReached(ev, now)) {
                unhighlightEventCard(id);
                return;
            }

            highlightEventCard(id);

            if (triggeredIds.has(id)) return;
            triggeredIds.add(id);
            activeBannerEventId = id;

            const srcLabel = ev.created_by_holder_id ? 'Your Event' : 'Sent Event';
            const locTxt = ev.location ? (' · ' + ev.location) : '';
            const timeTxt = (ev.start_time || '').slice(0, 5) + (ev.end_time ? (' – ' + ev.end_time.slice(0, 5)) : '');

            titleEl.textContent = reasonText + ' — ' + srcLabel + ': ' + ev.event_name;
            metaEl.textContent = ev.event_date + ' at ' + timeTxt + locTxt + ' (Click Stop & Dismiss so it never special-notifies again)';
            banner.classList.add('show');
            playTone();

            if ('Notification' in window && Notification.permission === 'granted') {
                const n = new Notification(reasonText + ': ' + ev.event_name, {
                    body: ev.event_date + ' · ' + timeTxt + locTxt
                });
                n.onclick = function () {
                    window.focus();
                    stopNotificationForEvent(id);
                    n.close();
                };
            }

            if (markOnServer && id > 0 && !ev.notified_at) {
                ev.notified_at = new Date().toISOString();
                updateReminderIndicators();
                const fd = new URLSearchParams();
                fd.append('action', 'mark_notified');
                fd.append('event_id', String(id));
                fetch('acc-patron-events.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: fd.toString()
                }).catch(function () {});
            }
        }

        function checkReminders(showNextUpcomingIfNoneDue) {
            const now = new Date();
            let foundDue = false;

            for (const ev of watchEvents) {
                const id = Number(ev.id);
                if (stoppedIds.has(id) || hasEndTimeReached(ev, now)) {
                    unhighlightEventCard(id);
                    if (activeBannerEventId === id) {
                        banner.classList.remove('show');
                        activeBannerEventId = null;
                    }
                    continue;
                }

                const startDt = parseDateTime(ev.event_date, ev.start_time);
                if (!startDt) continue;

                const leadMins = Number(ev.notify_minutes) || 0;
                const triggerDt = new Date(startDt.getTime() - (leadMins * 60000));
                const tenMinBeforeDt = new Date(startDt.getTime() - (10 * 60000));
                const endDt = ev.end_time ? parseDateTime(ev.event_date, ev.end_time) : null;
                const maxWindowDt = endDt ? new Date(Math.min(endDt.getTime(), startDt.getTime() + (60 * 60000))) : new Date(startDt.getTime() + (60 * 60000));

                const reachedCustomReminder = now >= triggerDt && now <= maxWindowDt;
                const reachedWithinTenMin = now >= tenMinBeforeDt && now <= maxWindowDt;
                const reachedExactTime = now >= startDt && now <= maxWindowDt;

                if (reachedCustomReminder || reachedWithinTenMin || reachedExactTime) {
                    let reason = 'Reminder Time Reached';
                    if (reachedExactTime) {
                        reason = 'Event Start Time Reached';
                    } else if (leadMins === 10 || (now >= tenMinBeforeDt && now < startDt)) {
                        reason = 'Within 10 Minutes of Event';
                    } else if (leadMins > 0) {
                        reason = leadMins + ' Min Reminder Reached';
                    }

                    triggerReminder(ev, reason, !ev.notified_at);
                    foundDue = true;
                }
            }

            if (!foundDue && showNextUpcomingIfNoneDue) {
                const upcoming = watchEvents.find(e => {
                    if (hasEndTimeReached(e, now)) return false;
                    const s = parseDateTime(e.event_date, e.start_time);
                    return s && s >= now;
                });
                activeBannerEventId = null;
                if (upcoming) {
                    const tTxt = (upcoming.start_time || '').slice(0, 5);
                    titleEl.textContent = 'Next Upcoming Event: ' + upcoming.event_name;
                    metaEl.textContent = 'Scheduled for ' + upcoming.event_date + ' at ' + tTxt + ' (Reminder set: ' + (upcoming.notify_minutes || 0) + ' min before)';
                    banner.classList.add('show');
                } else {
                    titleEl.textContent = 'No Due Reminders Right Now';
                    metaEl.textContent = 'All scheduled reminders are up to date.';
                    banner.classList.add('show');
                }
            }
        }

        banner.addEventListener('click', function () {
            stopNotificationForEvent(activeBannerEventId);
        });

        dismissBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            stopNotificationForEvent(activeBannerEventId);
        });

        document.addEventListener('click', function (e) {
            if (e.target.closest('button, a, form')) return;
            const card = e.target.closest('.event-card.time-reached');
            if (card && card.dataset.eventId) {
                stopNotificationForEvent(Number(card.dataset.eventId));
            }
        });

        if (testBtn) {
            testBtn.addEventListener('click', () => checkReminders(true));
        }

        updateCountdowns();
        checkReminders(false);
        setInterval(updateCountdowns, 1000);
        setInterval(() => checkReminders(false), 5000);
    })();
</script>
</body>
</html>