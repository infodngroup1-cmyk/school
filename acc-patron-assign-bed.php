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

$holderRole = strtolower(trim((string)($_SESSION['holder_role'] ?? '')));
if ($holderRole !== 'patron') {
    header('Location: account-holder-login.php');
    exit;
}

$holder_id    = (int) ($_SESSION['holder_id'] ?? 0);
$school_id    = (int) ($_SESSION['holder_school_id'] ?? 0);
$school_name  = (string)($_SESSION['holder_school'] ?? 'School');
$school_admin = (string)($_SESSION['holder_name'] ?? 'Patron');
$school_logo  = (string)($_SESSION['holder_logo'] ?? 'logo.png');
$holderPhoto  = (string)($_SESSION['holder_photo'] ?? '');

$initials = '';
foreach (explode(" ", trim($school_admin)) as $part) {
    if ($part !== "") {
        $initials .= strtoupper($part[0]);
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === "") $initials = "P";
$short_school = function_exists('mb_strimwidth') ? mb_strimwidth($school_name, 0, 24, '…') : substr($school_name, 0, 24);

/*
|--------------------------------------------------------------------------
| ENSURE DORMITORY & ANNOUNCEMENT TABLES EXIST
|--------------------------------------------------------------------------
*/
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitories (id INT AUTO_INCREMENT PRIMARY KEY, school_id INT NOT NULL, name VARCHAR(100) NOT NULL, gender ENUM('male','female') NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitory_rooms (id INT AUTO_INCREMENT PRIMARY KEY, dormitory_id INT NOT NULL, room_number VARCHAR(50) NOT NULL, capacity INT DEFAULT 4, created_by_role VARCHAR(20) DEFAULT NULL, created_by_id INT DEFAULT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitory_beds (id INT AUTO_INCREMENT PRIMARY KEY, room_id INT NOT NULL, bed_number VARCHAR(50) NOT NULL, student_id INT DEFAULT NULL, status ENUM('empty','occupied') DEFAULT 'empty', created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_announcements (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    school_id     INT NOT NULL,
    sender_type   ENUM('system','school') NOT NULL DEFAULT 'system',
    sender_id     INT DEFAULT NULL,
    sender_name   VARCHAR(150) NOT NULL DEFAULT 'System',
    title         VARCHAR(200) NOT NULL,
    body          TEXT NOT NULL,
    priority      ENUM('normal','high','urgent') NOT NULL DEFAULT 'normal',
    audience      ENUM('all','teachers','parents','students','accounts') NOT NULL DEFAULT 'all',
    scope_type    ENUM('all','level','class','individual') NOT NULL DEFAULT 'all',
    scope_level   VARCHAR(20) DEFAULT NULL,
    scope_class   INT DEFAULT NULL,
    total_recipients INT NOT NULL DEFAULT 0,
    is_read       TINYINT(1) NOT NULL DEFAULT 0,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sa_school   (school_id),
    KEY idx_sa_sender   (sender_type),
    KEY idx_sa_created  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_announcement_recipients (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    announcement_id   INT NOT NULL,
    school_id         INT NOT NULL,
    recipient_type    ENUM('teacher','parent','student','account') NOT NULL,
    recipient_id      INT NOT NULL,
    recipient_name    VARCHAR(150) DEFAULT NULL,
    is_read           TINYINT(1) NOT NULL DEFAULT 0,
    read_at           DATETIME DEFAULT NULL,
    delivered_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sar_ann     (announcement_id),
    KEY idx_sar_school  (school_id),
    KEY idx_sar_type    (recipient_type),
    KEY idx_sar_rec     (recipient_type, recipient_id),
    KEY idx_sar_read    (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$roomCols = [];
$colRes = @mysqli_query($conn, "SHOW COLUMNS FROM dormitory_rooms");
if ($colRes) {
    while ($cRow = mysqli_fetch_assoc($colRes)) {
        $roomCols[strtolower($cRow['Field'])] = true;
    }
}
if (!isset($roomCols['created_by_role'])) {
    @mysqli_query($conn, "ALTER TABLE dormitory_rooms ADD COLUMN created_by_role VARCHAR(20) DEFAULT NULL AFTER capacity");
}
if (!isset($roomCols['created_by_id'])) {
    @mysqli_query($conn, "ALTER TABLE dormitory_rooms ADD COLUMN created_by_id INT DEFAULT NULL AFTER created_by_role");
}

/*
|--------------------------------------------------------------------------
| DYNAMIC STUDENTS SCHEMA DETECTION (MALE STUDENTS ONLY)
|--------------------------------------------------------------------------
*/
$sCols = [];
$rCols = @mysqli_query($conn, "SHOW COLUMNS FROM students");
if ($rCols) {
    while ($x = mysqli_fetch_assoc($rCols)) {
        $sCols[strtolower($x['Field'])] = $x['Field'];
    }
}
$col_sex      = isset($sCols['sex']) ? $sCols['sex'] : (isset($sCols['gender']) ? $sCols['gender'] : 'sex');
$col_code     = isset($sCols['student_code']) ? $sCols['student_code'] : (isset($sCols['code']) ? $sCols['code'] : null);
$col_class_id = isset($sCols['class_id']) ? $sCols['class_id'] : null;

$name_parts = [];
foreach (['first_name', 'middle_name', 'last_name'] as $c) {
    if (isset($sCols[$c])) {
        $name_parts[] = "COALESCE(s.`{$sCols[$c]}`,'')";
    }
}
$name_expr = isset($sCols['full_name'])
    ? "s.`{$sCols['full_name']}`"
    : (isset($sCols['name'])
        ? "s.`{$sCols['name']}`"
        : (count($name_parts) > 0 ? "TRIM(CONCAT_WS(' ', " . implode(", ", $name_parts) . "))" : "CONCAT('Student #', s.id)"));

$class_select = $col_class_id ? "s.`$col_class_id` AS class_id" : "0 AS class_id";
$class_join   = $col_class_id ? "LEFT JOIN classes c ON c.id = s.`$col_class_id`" : "LEFT JOIN classes c ON 1=0";

$students_list = [];
$stuSql = "SELECT s.id, $name_expr AS sname, " . ($col_code ? "s.`$col_code`" : "''") . " AS scode, $class_select, COALESCE(c.class_name, 'Unassigned Class') AS class_name
           FROM students s
           $class_join
           WHERE s.school_id = ? AND LOWER(TRIM(COALESCE(s.`$col_sex`, ''))) = 'male'
           ORDER BY sname ASC";
$stuStmt = mysqli_prepare($conn, $stuSql);
if ($stuStmt) {
    mysqli_stmt_bind_param($stuStmt, "i", $school_id);
    mysqli_stmt_execute($stuStmt);
    $stuRes = mysqli_stmt_get_result($stuStmt);
    while ($row = mysqli_fetch_assoc($stuRes)) {
        $row['id'] = (int)$row['id'];
        $row['class_id'] = (int)$row['class_id'];
        $students_list[] = $row;
    }
    mysqli_stmt_close($stuStmt);
}

$studentById = [];
foreach ($students_list as $st) {
    $studentById[$st['id']] = $st;
}

/*
|--------------------------------------------------------------------------
| FETCH PATRON'S BOYS ROOMS ONLY
|--------------------------------------------------------------------------
*/
$dorm_gender = 'male';
$creator_role = 'patron';
$rooms_list = [];

$roomsSql = "SELECT r.id, r.room_number, r.capacity, d.name AS dorm_name,
                    COUNT(b.id) AS total_beds,
                    SUM(CASE WHEN b.status = 'occupied' AND b.student_id IS NOT NULL THEN 1 ELSE 0 END) AS occupied_beds
             FROM dormitory_rooms r
             JOIN dormitories d ON d.id = r.dormitory_id
             LEFT JOIN dormitory_beds b ON b.room_id = r.id
             WHERE d.school_id = ? AND d.gender = ? AND LOWER(TRIM(COALESCE(r.created_by_role, ''))) = ?
             GROUP BY r.id
             ORDER BY d.name ASC, r.room_number ASC";
$rStmt = mysqli_prepare($conn, $roomsSql);
if ($rStmt) {
    mysqli_stmt_bind_param($rStmt, "iss", $school_id, $dorm_gender, $creator_role);
    mysqli_stmt_execute($rStmt);
    $rRes = mysqli_stmt_get_result($rStmt);
    while ($row = mysqli_fetch_assoc($rRes)) {
        $row['id'] = (int)$row['id'];
        $row['total_beds'] = (int)$row['total_beds'];
        $row['occupied_beds'] = (int)$row['occupied_beds'];
        $rooms_list[] = $row;
    }
    mysqli_stmt_close($rStmt);
}

$selected_room_id = isset($_REQUEST['room_id']) ? (int)$_REQUEST['room_id'] : 0;
if ($selected_room_id <= 0 && !empty($rooms_list)) {
    $selected_room_id = (int)$rooms_list[0]['id'];
}

$current_room = null;
$next_room_id = 0;
foreach ($rooms_list as $idx => $rm) {
    if ($rm['id'] === $selected_room_id) {
        $current_room = $rm;
        if (isset($rooms_list[$idx + 1])) {
            $next_room_id = (int)$rooms_list[$idx + 1]['id'];
        } elseif (!empty($rooms_list) && count($rooms_list) > 1) {
            $next_room_id = (int)$rooms_list[0]['id'];
        }
        break;
    }
}
if (!$current_room && !empty($rooms_list)) {
    $current_room = $rooms_list[0];
    $selected_room_id = (int)$current_room['id'];
    if (isset($rooms_list[1])) {
        $next_room_id = (int)$rooms_list[1]['id'];
    }
}

$message = "";
$message_type = "";
$unassigned_overflow_students = [];

function applyOrderedAssignments(mysqli $conn, int $room_id, array $orderedStudentIds): array
{
    $beds = [];
    $q = mysqli_prepare($conn, "SELECT id, bed_number, student_id FROM dormitory_beds WHERE room_id = ? ORDER BY CAST(bed_number AS UNSIGNED) ASC, bed_number ASC, id ASC");
    if (!$q) return [];
    mysqli_stmt_bind_param($q, "i", $room_id);
    mysqli_stmt_execute($q);
    $res = mysqli_stmt_get_result($q);
    while ($b = mysqli_fetch_assoc($res)) {
        $beds[] = [
            'id'         => (int)$b['id'],
            'bed_number' => (string)$b['bed_number'],
            'prev_sid'   => (int)($b['student_id'] ?? 0),
        ];
    }
    mysqli_stmt_close($q);

    $cleanIds = [];
    $seen = [];
    foreach ($orderedStudentIds as $sid) {
        $sid = (int)$sid;
        if ($sid > 0 && !isset($seen[$sid])) {
            $seen[$sid] = true;
            $cleanIds[] = $sid;
        }
    }

    $newlyAssigned = [];
    foreach ($beds as $idx => $bed) {
        $bedId = $bed['id'];
        $prevSid = $bed['prev_sid'];
        if (isset($cleanIds[$idx])) {
            $assignSid = $cleanIds[$idx];
            $u = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = ?, status = 'occupied' WHERE id = ? AND room_id = ?");
            if ($u) {
                mysqli_stmt_bind_param($u, "iii", $assignSid, $bedId, $room_id);
                mysqli_stmt_execute($u);
                mysqli_stmt_close($u);
            }
            if ($prevSid !== $assignSid) {
                $newlyAssigned[] = [
                    'student_id' => $assignSid,
                    'bed_number' => $bed['bed_number'],
                ];
            }
        } else {
            $u = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = NULL, status = 'empty' WHERE id = ? AND room_id = ?");
            if ($u) {
                mysqli_stmt_bind_param($u, "ii", $bedId, $room_id);
                mysqli_stmt_execute($u);
                mysqli_stmt_close($u);
            }
        }
    }

    return $newlyAssigned;
}

function notifyAssignedStudents(
    mysqli $conn,
    int $school_id,
    int $sender_id,
    string $sender_name,
    string $dorm_name,
    string $room_number,
    array $newlyAssigned,
    array $studentById
): int {
    if (empty($newlyAssigned)) return 0;

    $insAnn = mysqli_prepare($conn, "
        INSERT INTO school_announcements
            (school_id, sender_type, sender_id, sender_name, title, body, priority,
             audience, scope_type, scope_level, scope_class, total_recipients)
        VALUES (?, 'school', ?, ?, ?, ?, 'normal', 'students', 'individual', NULL, NULL, 1)
    ");
    $insRec = mysqli_prepare($conn, "
        INSERT INTO school_announcement_recipients
            (announcement_id, school_id, recipient_type, recipient_id, recipient_name)
        VALUES (?, ?, 'student', ?, ?)
    ");
    if (!$insAnn || !$insRec) {
        if ($insAnn) mysqli_stmt_close($insAnn);
        if ($insRec) mysqli_stmt_close($insRec);
        return 0;
    }

    $sentCount = 0;
    foreach ($newlyAssigned as $item) {
        $sid = (int)$item['student_id'];
        if (!isset($studentById[$sid])) continue;
        $st = $studentById[$sid];
        $stuName = (string)$st['sname'];
        $bedNum = (string)$item['bed_number'];

        $title = "Dormitory Room Assigned: Room " . $room_number . " (Bed " . $bedNum . ")";
        $body = "Hello " . $stuName . ", you have been assigned to " . $dorm_name
              . ", Room " . $room_number . ", Bed " . $bedNum . ".";

        mysqli_stmt_bind_param($insAnn, "iisss", $school_id, $sender_id, $sender_name, $title, $body);
        if (mysqli_stmt_execute($insAnn)) {
            $annId = (int)mysqli_insert_id($conn);
            mysqli_stmt_bind_param($insRec, "iiis", $annId, $school_id, $sid, $stuName);
            if (mysqli_stmt_execute($insRec)) {
                $sentCount++;
            }
        }
    }

    mysqli_stmt_close($insAnn);
    mysqli_stmt_close($insRec);
    return $sentCount;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $current_room) {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'reset_room') {
        mysqli_begin_transaction($conn);
        try {
            applyOrderedAssignments($conn, $selected_room_id, []);
            mysqli_commit($conn);
            $message = "All bed assignments in Room " . $current_room['room_number'] . " have been reset.";
            $message_type = "success";
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $message = "Could not reset room assignments.";
            $message_type = "error";
        }
    } elseif ($action === 'remove_student') {
        $remove_sid = (int)($_POST['remove_student_id'] ?? 0);
        $raw_list = isset($_POST['bed_students']) && is_array($_POST['bed_students']) ? $_POST['bed_students'] : [];
        $remaining = [];
        foreach ($raw_list as $val) {
            $sid = (int)$val;
            if ($sid > 0 && $sid !== $remove_sid) {
                $remaining[] = $sid;
            }
        }
        mysqli_begin_transaction($conn);
        try {
            applyOrderedAssignments($conn, $selected_room_id, $remaining);
            mysqli_commit($conn);
            $message = "Student removed and remaining bed assignments shifted forward.";
            $message_type = "success";
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $message = "Could not remove student.";
            $message_type = "error";
        }
    } elseif ($action === 'save_assignments') {
        $raw_list = isset($_POST['bed_students']) && is_array($_POST['bed_students']) ? $_POST['bed_students'] : [];
        $overflow_raw = isset($_POST['overflow_student_ids']) && is_array($_POST['overflow_student_ids']) ? $_POST['overflow_student_ids'] : [];

        $bedsCount = 0;
        $cStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM dormitory_beds WHERE room_id = ?");
        if ($cStmt) {
            mysqli_stmt_bind_param($cStmt, "i", $selected_room_id);
            mysqli_stmt_execute($cStmt);
            $cRes = mysqli_stmt_get_result($cStmt);
            if ($cRow = mysqli_fetch_assoc($cRes)) $bedsCount = (int)$cRow['cnt'];
            mysqli_stmt_close($cStmt);
        }

        $ordered = [];
        $assignedSet = [];
        foreach ($raw_list as $val) {
            $sid = (int)$val;
            if ($sid > 0 && isset($studentById[$sid]) && !isset($assignedSet[$sid])) {
                if (count($ordered) < $bedsCount) {
                    $ordered[] = $sid;
                    $assignedSet[$sid] = true;
                } else {
                    $unassigned_overflow_students[] = $studentById[$sid];
                }
            }
        }

        foreach ($overflow_raw as $ovVal) {
            $ovId = (int)$ovVal;
            if ($ovId > 0 && isset($studentById[$ovId]) && !isset($assignedSet[$ovId])) {
                $unassigned_overflow_students[] = $studentById[$ovId];
            }
        }

        mysqli_begin_transaction($conn);
        try {
            $newlyAssigned = applyOrderedAssignments($conn, $selected_room_id, $ordered);
            $notifiedCount = notifyAssignedStudents(
                $conn,
                $school_id,
                $holder_id,
                $school_admin . " (Patron)",
                (string)$current_room['dorm_name'],
                (string)$current_room['room_number'],
                $newlyAssigned,
                $studentById
            );
            mysqli_commit($conn);

            $message = "Bed assignments saved for Room " . $current_room['room_number']
                     . " (" . count($ordered) . " / " . $bedsCount . " beds occupied).";
            if ($notifiedCount > 0) {
                $message .= " Room announcement sent to " . $notifiedCount . " student" . ($notifiedCount === 1 ? "" : "s") . ".";
            }
            $message_type = "success";
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $message = "Could not save bed assignments.";
            $message_type = "error";
        }
    }

    $rooms_list = [];
    $rStmt2 = mysqli_prepare($conn, $roomsSql);
    if ($rStmt2) {
        mysqli_stmt_bind_param($rStmt2, "iss", $school_id, $dorm_gender, $creator_role);
        mysqli_stmt_execute($rStmt2);
        $rRes2 = mysqli_stmt_get_result($rStmt2);
        while ($row = mysqli_fetch_assoc($rRes2)) {
            $row['id'] = (int)$row['id'];
            $row['total_beds'] = (int)$row['total_beds'];
            $row['occupied_beds'] = (int)$row['occupied_beds'];
            $rooms_list[] = $row;
        }
        mysqli_stmt_close($rStmt2);
    }
    foreach ($rooms_list as $idx => $rm) {
        if ($rm['id'] === $selected_room_id) {
            $current_room = $rm;
            $next_room_id = isset($rooms_list[$idx + 1]) ? (int)$rooms_list[$idx + 1]['id'] : (!empty($rooms_list) && count($rooms_list) > 1 ? (int)$rooms_list[0]['id'] : 0);
            break;
        }
    }
}

/*
|--------------------------------------------------------------------------
| FETCH BEDS FOR SELECTED ROOM & IDENTIFY ALREADY-ASSIGNED STUDENTS IN SCHOOL
|--------------------------------------------------------------------------
*/
$room_beds = [];
$current_room_student_ids = [];
if ($current_room) {
    $bSql = "SELECT b.id AS bed_id, b.bed_number, b.student_id, b.status
             FROM dormitory_beds b
             WHERE b.room_id = ?
             ORDER BY CAST(b.bed_number AS UNSIGNED) ASC, b.bed_number ASC, b.id ASC";
    $bStmt = mysqli_prepare($conn, $bSql);
    if ($bStmt) {
        mysqli_stmt_bind_param($bStmt, "i", $selected_room_id);
        mysqli_stmt_execute($bStmt);
        $bRes = mysqli_stmt_get_result($bStmt);
        while ($bRow = mysqli_fetch_assoc($bRes)) {
            $sid = (int)($bRow['student_id'] ?? 0);
            $stuInfo = ($sid > 0 && isset($studentById[$sid])) ? $studentById[$sid] : null;
            if ($stuInfo) {
                $current_room_student_ids[$sid] = true;
            }
            $room_beds[] = [
                'bed_id'       => (int)$bRow['bed_id'],
                'bed_number'   => (string)$bRow['bed_number'],
                'student_id'   => $stuInfo ? $sid : 0,
                'student_name' => $stuInfo ? $stuInfo['sname'] : '',
                'student_code' => $stuInfo ? $stuInfo['scode'] : '',
                'class_name'   => $stuInfo ? $stuInfo['class_name'] : '',
            ];
        }
        mysqli_stmt_close($bStmt);
    }
}

$occupied_in_other_rooms = [];
$occSql = "SELECT DISTINCT b.student_id
           FROM dormitory_beds b
           JOIN dormitory_rooms r ON r.id = b.room_id
           JOIN dormitories d ON d.id = r.dormitory_id
           WHERE d.school_id = ? AND d.gender = ? AND b.status = 'occupied' AND b.student_id IS NOT NULL AND b.room_id <> ?";
$occStmt = mysqli_prepare($conn, $occSql);
if ($occStmt) {
    mysqli_stmt_bind_param($occStmt, "isi", $school_id, $dorm_gender, $selected_room_id);
    mysqli_stmt_execute($occStmt);
    $occRes = mysqli_stmt_get_result($occStmt);
    while ($oRow = mysqli_fetch_assoc($occRes)) {
        $oid = (int)$oRow['student_id'];
        if ($oid > 0) $occupied_in_other_rooms[$oid] = true;
    }
    mysqli_stmt_close($occStmt);
}

$available_students_list = [];
foreach ($students_list as $st) {
    $sid = (int)$st['id'];
    if (!isset($occupied_in_other_rooms[$sid]) && !isset($current_room_student_ids[$sid])) {
        $available_students_list[] = $st;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Students to Beds (Patron) | EducBridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe;
            --success:#10b981; --success-light:rgba(16,185,129,0.12);
            --warning:#f59e0b; --warning-light:rgba(245,158,11,0.14);
            --danger:#ef4444; --danger-light:rgba(239,68,68,0.12);
            --bg-alt:#f1f5f9;
            --sidebar-bg:#fff; --sidebar-active:rgba(37,99,235,0.10); --sidebar-hover:rgba(15,23,42,0.04);
            --sidebar-text:#475569; --sidebar-text-active:#0f172a; --sidebar-border:#e2e8f0; --sidebar-title:#94a3b8;
            --bg-body:#f8fafc; --bg-card:#fff; --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b;
            --border-color:#e2e8f0; --shadow-sm:0 1px 3px rgba(0,0,0,0.06); --shadow-md:0 4px 12px rgba(0,0,0,0.07);
        }
        [data-theme="dark"]{
            --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f;
            --success:#34d399; --warning:#fbbf24; --danger:#f87171;
            --bg-alt:#0f172a;
            --sidebar-bg:#0f172a; --sidebar-active:rgba(59,130,246,0.18); --sidebar-hover:rgba(255,255,255,0.04);
            --sidebar-text:#cbd5e1; --sidebar-text-active:#fff; --sidebar-border:rgba(255,255,255,0.08); --sidebar-title:#94a3b8;
            --bg-body:#0b1120; --bg-card:#1e293b; --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-muted:#94a3b8;
            --border-color:#334155; --shadow-sm:0 1px 3px rgba(0,0,0,0.3); --shadow-md:0 4px 12px rgba(0,0,0,0.4);
        }
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);}
        .layout{display:flex;min-height:100vh;}
        .sidebar{width:260px;background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;transition:transform .25s ease;}
        .sidebar-header{padding:20px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px;}
        .sidebar-header img{width:40px;height:40px;object-fit:contain;border-radius:50%;border:1.5px solid var(--sidebar-border);padding:2px;background:#fff;}
        .sidebar-brand{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;line-height:1.2;}
        .sidebar-brand span{color:var(--primary);}
        .sidebar-brand small{display:block;font-size:11px;color:var(--text-muted);text-transform:uppercase;margin-top:2px;}
        .sidebar-nav{flex:1;padding:16px 12px;overflow-y:auto;}
        .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:10px 14px 6px;}
        .nav-item{display:flex;align-items:center;gap:11px;padding:10px 14px;border-radius:10px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;margin-bottom:4px;position:relative;transition:all 0.2s;}
        .nav-item:hover{background:var(--sidebar-hover);}
        .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active);}
        .nav-item.active i{color:var(--primary);}
        .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--primary);border-radius:0 4px 4px 0;}
        .sidebar-profile{border-top:1px solid var(--sidebar-border);padding:14px 16px;display:flex;align-items:center;gap:10px;}
        .mini-avatar{width:40px;height:40px;border-radius:50%;object-fit:cover;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0;border:1.5px solid var(--sidebar-border);}
        .sidebar-profile-info{flex:1;min-width:0;}
        .sidebar-profile-info .p-name{font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .sidebar-profile-info .p-role{font-size:11.5px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .logout-btn{width:34px;height:34px;border-radius:8px;background:var(--danger-light);color:var(--danger);display:flex;align-items:center;justify-content:center;text-decoration:none;}
        .main{flex:1;margin-left:260px;min-width:0;display:flex;flex-direction:column;}
        .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:12px;position:sticky;top:0;z-index:50;}
        .topbar-left{display:flex;align-items:center;gap:12px;}
        .hamburger{display:none;width:38px;height:38px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;}
        .page-title{font-family:'Poppins',sans-serif;font-size:19px;font-weight:700;}
        .page-subtitle{font-size:12.5px;color:var(--text-muted);}
        .theme-btn{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;}
        .content{padding:28px;flex:1;}

        .card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:24px;box-shadow:var(--shadow-sm);margin-bottom:22px;}
        .top-controls{display:grid;grid-template-columns:1.2fr 1fr auto;gap:16px;align-items:end;}
        @media(max-width:850px){.top-controls{grid-template-columns:1fr;}}
        .field label{display:block;font-size:13px;font-weight:600;color:var(--text-secondary);margin-bottom:6px;}
        .field select, .field input{width:100%;padding:11px 14px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-primary);font-family:inherit;font-size:14px;outline:none;}
        .field select:focus, .field input:focus{border-color:var(--primary);}
        .field select:disabled{opacity:0.55;cursor:not-allowed;}

        .status-strip{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;padding:14px 18px;background:var(--bg-alt);border:1px solid var(--border-color);border-radius:12px;margin-bottom:20px;}
        .pill-group{display:flex;flex-wrap:wrap;gap:10px;}
        .pill{padding:6px 12px;border-radius:50px;font-size:12.5px;font-weight:700;}
        .pill.blue{background:var(--primary-light);color:var(--primary);}
        .pill.green{background:var(--success-light);color:var(--success);}
        .pill.amber{background:var(--warning-light);color:#b45309;}
        [data-theme="dark"] .pill.amber{color:var(--warning);}

        .beds-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:16px;}
        .bed-box{border:1.5px solid var(--border-color);border-radius:14px;padding:16px;background:var(--bg-body);display:flex;flex-direction:column;gap:10px;transition:all 0.2s;}
        .bed-box.occupied{border-color:rgba(16,185,129,0.45);background:var(--bg-card);}
        .bed-top{display:flex;align-items:center;justify-content:space-between;gap:8px;}
        .bed-num{font-family:'Poppins',sans-serif;font-weight:700;font-size:15px;display:flex;align-items:center;gap:8px;}
        .bed-badge{font-size:11px;font-weight:700;text-transform:uppercase;padding:3px 9px;border-radius:50px;}
        .bed-badge.empty{background:var(--bg-alt);color:var(--text-muted);border:1px solid var(--border-color);}
        .bed-badge.occupied{background:var(--success-light);color:var(--success);}

        .assigned-chip{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-radius:10px;background:var(--success-light);border:1px solid rgba(16,185,129,0.35);}
        .assigned-chip .st-name{font-weight:700;font-size:13.5px;color:var(--text-primary);}
        .assigned-chip .st-meta{font-size:11.5px;color:var(--text-muted);}
        .btn-remove{border:none;background:var(--danger-light);color:var(--danger);padding:6px 10px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:4px;}
        .btn-remove:hover{background:var(--danger);color:#fff;}

        .picker-wrap{position:relative;}
        .picker-results{position:absolute;top:104%;left:0;right:0;background:var(--bg-card);border:1px solid var(--border-color);border-radius:10px;box-shadow:var(--shadow-md);max-height:190px;overflow-y:auto;z-index:40;display:none;}
        .picker-results.show{display:block;}
        .picker-item{padding:9px 12px;cursor:pointer;border-bottom:1px solid var(--border-color);font-size:13px;}
        .picker-item:last-child{border-bottom:none;}
        .picker-item:hover{background:var(--primary-light);color:var(--primary);}
        .picker-item small{display:block;color:var(--text-muted);font-size:11px;}

        .action-bar{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-top:22px;padding-top:18px;border-top:1px solid var(--border-color);}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 18px;border-radius:10px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;border:none;transition:all 0.2s;}
        .btn-primary{background:var(--primary);color:#fff;}
        .btn-primary:hover{background:var(--primary-dark);}
        .btn-success{background:var(--success);color:#fff;}
        .btn-success:hover{filter:brightness(0.95);}
        .btn-danger-outline{background:var(--danger-light);color:var(--danger);border:1px solid rgba(239,68,68,0.3);}
        .btn-danger-outline:hover{background:var(--danger);color:#fff;}
        .btn-outline{background:var(--bg-card);color:var(--text-secondary);border:1.5px solid var(--border-color);}
        .btn-outline:hover{border-color:var(--primary);color:var(--primary);}

        .alert{padding:14px 18px;border-radius:12px;font-size:14px;font-weight:500;margin-bottom:18px;display:flex;align-items:center;gap:10px;}
        .alert.success{background:var(--success-light);color:var(--success);border:1px solid rgba(16,185,129,0.3);}
        .alert.error{background:var(--danger-light);color:var(--danger);border:1px solid rgba(239,68,68,0.3);}

        .overflow-box{background:var(--warning-light);border:1.5px solid var(--warning);border-radius:14px;padding:18px 20px;margin-bottom:22px;}
        .overflow-box h4{font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;margin-bottom:8px;display:flex;align-items:center;gap:8px;}
        .overflow-list{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 14px;}
        .overflow-tag{background:var(--bg-card);border:1px solid var(--border-color);padding:6px 12px;border-radius:8px;font-size:12.5px;font-weight:600;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}}
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?= htmlspecialchars($school_logo ?: 'logo.png'); ?>" alt="Logo">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($short_school); ?></small></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Patron Menu</div>
            <a href="acc-patron-dashboard.php" class="nav-item"><i class="fas fa-bed"></i> Dashboard</a>
            <a href="acc-patron-attendance.php" class="nav-item"><i class="fas fa-user-check"></i> Attendance</a>
            <a href="acc-patron-checkin.php" class="nav-item"><i class="fas fa-sign-in-alt"></i> Check In</a>
            <a href="acc-patron-dormitory.php" class="nav-item active"><i class="fas fa-building"></i> Dormitory Management</a>
            <a href="acc-patron-activities.php" class="nav-item"><i class="fas fa-running"></i> School Activities</a>
            <a href="acc-patron-events.php" class="nav-item"><i class="fas fa-calendar-alt"></i> Events</a>
            <a href="acc-patron-announcements.php" class="nav-item"><i class="fas fa-bullhorn"></i> Announcements</a>
        </nav>
        <div class="sidebar-profile">
            <?php if ($holderPhoto !== ''): ?><img src="<?= htmlspecialchars($holderPhoto); ?>" alt="Avatar" class="mini-avatar"><?php else: ?><div class="mini-avatar"><?= htmlspecialchars($initials); ?></div><?php endif; ?>
            <div class="sidebar-profile-info"><div class="p-name"><?= htmlspecialchars($school_admin); ?></div><div class="p-role">Patron</div></div>
            <a href="acc-patron-assign-bed.php?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Assign Students to Beds</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?> &bull; Patron Side (Boys Only)</div>
                </div>
            </div>
            <button class="theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
        </header>

        <main class="content">
            <?php if ($message !== ""): ?>
                <div class="alert <?= htmlspecialchars($message_type); ?>">
                    <i class="fas <?= $message_type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($unassigned_overflow_students)): ?>
                <div class="overflow-box">
                    <h4><i class="fas fa-exclamation-triangle"></i> Unassigned Students (Room Reached Capacity)</h4>
                    <p style="font-size:13.5px;color:var(--text-secondary);">The following students could not fit into this room because all beds were filled:</p>
                    <div class="overflow-list">
                        <?php foreach ($unassigned_overflow_students as $ov): ?>
                            <span class="overflow-tag">
                                <?= htmlspecialchars($ov['sname']); ?>
                                <?php if ($ov['scode'] !== ''): ?> (<?= htmlspecialchars($ov['scode']); ?>)<?php endif; ?>
                                &bull; <?= htmlspecialchars($ov['class_name']); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($next_room_id > 0): ?>
                        <a href="acc-patron-assign-bed.php?room_id=<?= (int)$next_room_id; ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-right"></i> Go to Next Room
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($rooms_list)): ?>
                <div class="card" style="text-align:center;padding:48px 20px;">
                    <i class="fas fa-door-closed" style="font-size:40px;color:var(--text-muted);margin-bottom:12px;"></i>
                    <h3 style="font-family:'Poppins',sans-serif;margin-bottom:8px;">No Patron Boys Rooms Found</h3>
                    <p style="color:var(--text-muted);margin-bottom:18px;">Register a boys dormitory room on the Patron side first.</p>
                    <a href="acc-patron-add-room.php" class="btn btn-primary"><i class="fas fa-plus"></i> Register Room</a>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="top-controls">
                        <div class="field">
                            <label><i class="fas fa-door-open"></i> 1. Select Room (Patron Boys Rooms)</label>
                            <select id="roomSelect" onchange="onRoomChange(this.value)">
                                <?php foreach ($rooms_list as $rm): ?>
                                    <option value="<?= (int)$rm['id']; ?>" <?= ((int)$rm['id'] === $selected_room_id) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($rm['room_number']); ?> (<?= htmlspecialchars($rm['dorm_name']); ?> &mdash; <?= (int)$rm['occupied_beds']; ?>/<?= (int)$rm['total_beds']; ?> beds)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field">
                            <label><i class="fas fa-users"></i> 2. Fill by Class (Remaining Unassigned Boys)</label>
                            <select id="classFillSelect" onchange="fillByClass(this.value)">
                                <option value="">-- Select a class with unassigned boys --</option>
                            </select>
                            <small id="classFillHint" style="display:block;margin-top:5px;font-size:11.5px;color:var(--text-muted);"></small>
                        </div>

                        <div>
                            <a href="acc-patron-dormitory.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Rooms</a>
                        </div>
                    </div>
                </div>

                <form method="POST" action="acc-patron-assign-bed.php?room_id=<?= (int)$selected_room_id; ?>" id="assignForm">
                    <input type="hidden" name="action" value="save_assignments" id="formActionInput">
                    <input type="hidden" name="room_id" value="<?= (int)$selected_room_id; ?>">
                    <div id="overflowHiddenContainer"></div>

                    <div class="card">
                        <div class="status-strip">
                            <div>
                                <strong style="font-family:'Poppins',sans-serif;font-size:16px;">Room <?= htmlspecialchars($current_room['room_number']); ?></strong>
                                <span style="color:var(--text-muted);font-size:13px;"> &bull; <?= htmlspecialchars($current_room['dorm_name']); ?></span>
                            </div>
                            <div class="pill-group">
                                <span class="pill blue" id="totalBedsPill">Total Beds: <?= count($room_beds); ?></span>
                                <span class="pill green" id="assignedCountPill">Assigned: 0</span>
                                <span class="pill amber" id="remainingBedsPill">Empty Remaining: <?= count($room_beds); ?></span>
                            </div>
                        </div>

                        <div class="beds-grid" id="bedsGrid">
                            <?php foreach ($room_beds as $index => $bed): 
                                $isOcc = ($bed['student_id'] > 0);
                            ?>
                                <div class="bed-box <?= $isOcc ? 'occupied' : ''; ?>" data-bed-index="<?= (int)$index; ?>">
                                    <div class="bed-top">
                                        <div class="bed-num">
                                            <i class="fas fa-bed" style="color:var(--primary);"></i>
                                            Bed <?= htmlspecialchars($bed['bed_number']); ?>
                                        </div>
                                        <span class="bed-badge <?= $isOcc ? 'occupied' : 'empty'; ?>">
                                            <?= $isOcc ? 'Assigned' : 'Empty'; ?>
                                        </span>
                                    </div>

                                    <input type="hidden" name="bed_students[<?= (int)$index; ?>]" class="bed-student-id" value="<?= (int)$bed['student_id']; ?>">

                                    <div class="assigned-slot">
                                        <?php if ($isOcc): ?>
                                            <div class="assigned-chip">
                                                <div>
                                                    <div class="st-name"><?= htmlspecialchars($bed['student_name']); ?></div>
                                                    <div class="st-meta">
                                                        <?= $bed['student_code'] !== '' ? htmlspecialchars($bed['student_code']) . ' &bull; ' : ''; ?>
                                                        <?= htmlspecialchars($bed['class_name']); ?>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn-remove" onclick="removeStudentFromBed(<?= (int)$index; ?>)" title="Remove student">
                                                    <i class="fas fa-user-minus"></i> Remove
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="picker-wrap">
                                        <input type="text"
                                               class="bed-search-input"
                                               placeholder="Search unassigned student name, code, or class..."
                                               autocomplete="off"
                                               oninput="filterBedDropdown(this, <?= (int)$index; ?>)"
                                               onfocus="filterBedDropdown(this, <?= (int)$index; ?>)">
                                        <div class="picker-results"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="action-bar">
                            <button type="button" class="btn btn-danger-outline" onclick="resetRoomAssignments()">
                                <i class="fas fa-rotate-left"></i> Reset Room
                            </button>

                            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                <?php if ($next_room_id > 0): ?>
                                    <a href="acc-patron-assign-bed.php?room_id=<?= (int)$next_room_id; ?>" class="btn btn-outline">
                                        <i class="fas fa-forward"></i> Next Room
                                    </a>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Save &amp; Notify Students
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
    const html = document.documentElement, toggle = document.getElementById('themeToggle');
    html.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light');
    toggle.addEventListener('click', () => {
        const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        html.setAttribute('data-theme', next);
        localStorage.setItem('educbridge-theme', next);
        toggle.querySelector('i').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    });
    if (html.getAttribute('data-theme') === 'dark') toggle.querySelector('i').className = 'fas fa-sun';
    const ham = document.getElementById('hamburger'), sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });

    const ALL_STUDENTS = <?= json_encode($students_list, JSON_UNESCAPED_UNICODE); ?>;
    const AVAILABLE_UNASSIGNED_STUDENTS = <?= json_encode($available_students_list, JSON_UNESCAPED_UNICODE); ?>;
    const STUDENT_MAP = {};
    ALL_STUDENTS.forEach(s => { STUDENT_MAP[Number(s.id)] = s; });

    function onRoomChange(roomId) {
        window.location.href = 'acc-patron-assign-bed.php?room_id=' + encodeURIComponent(roomId);
    }

    function getBedCards() {
        return Array.from(document.querySelectorAll('#bedsGrid .bed-box'));
    }

    function getAssignedIdsOrdered() {
        const ids = [];
        getBedCards().forEach(card => {
            const val = Number(card.querySelector('.bed-student-id').value || 0);
            if (val > 0 && !ids.includes(val)) ids.push(val);
        });
        return ids;
    }

    function getCurrentlySelectedUnassignedStudents() {
        const inCurrentRoom = new Set(getAssignedIdsOrdered());
        return AVAILABLE_UNASSIGNED_STUDENTS.filter(s => !inCurrentRoom.has(Number(s.id)));
    }

    function renderOrderedBeds(orderedIds) {
        const cards = getBedCards();
        const total = cards.length;
        const cleanIds = orderedIds.slice(0, total);

        cards.forEach((card, idx) => {
            const hiddenInput = card.querySelector('.bed-student-id');
            const slot = card.querySelector('.assigned-slot');
            const badge = card.querySelector('.bed-badge');
            const sid = cleanIds[idx] ? Number(cleanIds[idx]) : 0;
            const st = sid > 0 ? STUDENT_MAP[sid] : null;

            hiddenInput.value = st ? String(st.id) : '0';
            if (st) {
                card.classList.add('occupied');
                badge.className = 'bed-badge occupied';
                badge.textContent = 'Assigned';
                const codePart = st.scode ? `${escapeHtml(st.scode)} &bull; ` : '';
                slot.innerHTML = `
                    <div class="assigned-chip">
                        <div>
                            <div class="st-name">${escapeHtml(st.sname)}</div>
                            <div class="st-meta">${codePart}${escapeHtml(st.class_name || '')}</div>
                        </div>
                        <button type="button" class="btn-remove" onclick="removeStudentFromBed(${idx})" title="Remove student">
                            <i class="fas fa-user-minus"></i> Remove
                        </button>
                    </div>
                `;
            } else {
                card.classList.remove('occupied');
                badge.className = 'bed-badge empty';
                badge.textContent = 'Empty';
                slot.innerHTML = '';
            }
        });

        populateClassesDropdown();
        refreshSummaryAndClassLock();
    }

    function refreshSummaryAndClassLock() {
        const cards = getBedCards();
        const total = cards.length;
        const assigned = getAssignedIdsOrdered().length;
        const remaining = Math.max(0, total - assigned);
        const remainingUnassignedStudents = getCurrentlySelectedUnassignedStudents().length;

        document.getElementById('totalBedsPill').textContent = 'Total Beds: ' + total;
        document.getElementById('assignedCountPill').textContent = 'Assigned: ' + assigned;
        document.getElementById('remainingBedsPill').textContent = 'Empty Remaining: ' + remaining;

        const classSelect = document.getElementById('classFillSelect');
        const hint = document.getElementById('classFillHint');
        if (total > 0 && remaining === 0) {
            classSelect.disabled = true;
            classSelect.value = '';
            hint.textContent = 'Room is completely full. Remove a student or reset room to select another class.';
            hint.style.color = 'var(--danger)';
        } else if (remainingUnassignedStudents === 0) {
            classSelect.disabled = true;
            classSelect.value = '';
            hint.textContent = 'All male students in this school have already been assigned beds.';
            hint.style.color = 'var(--success)';
        } else {
            classSelect.disabled = false;
            hint.textContent = remaining + ' empty bed(s) in room • ' + remainingUnassignedStudents + ' unassigned boy(s) available.';
            hint.style.color = 'var(--text-muted)';
        }
    }

    function populateClassesDropdown() {
        const select = document.getElementById('classFillSelect');
        if (!select) return;
        const remainingStudents = getCurrentlySelectedUnassignedStudents();
        const counts = {};
        remainingStudents.forEach(s => {
            const cname = s.class_name || 'Unassigned Class';
            counts[cname] = (counts[cname] || 0) + 1;
        });

        select.innerHTML = '';
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        const sortedClasses = Object.keys(counts).sort((a, b) => a.localeCompare(b));
        defaultOpt.textContent = sortedClasses.length === 0
            ? '-- No unassigned boys remaining --'
            : '-- Select a class to fill beds --';
        select.appendChild(defaultOpt);

        sortedClasses.forEach(cname => {
            const opt = document.createElement('option');
            opt.value = cname;
            opt.textContent = `${cname} (${counts[cname]} remaining)`;
            select.appendChild(opt);
        });
    }

    function fillByClass(className) {
        if (!className) return;
        const cards = getBedCards();
        const totalBeds = cards.length;
        const currentOrdered = getAssignedIdsOrdered();

        const emptySlots = Math.max(0, totalBeds - currentOrdered.length);
        if (emptySlots === 0) {
            refreshSummaryAndClassLock();
            return;
        }

        const classStudents = getCurrentlySelectedUnassignedStudents()
            .filter(s => (s.class_name || 'Unassigned Class') === className);
        const toAssign = classStudents.slice(0, emptySlots).map(s => Number(s.id));
        const overflow = classStudents.slice(emptySlots).map(s => Number(s.id));

        const overflowContainer = document.getElementById('overflowHiddenContainer');
        overflowContainer.innerHTML = '';
        overflow.forEach(ovId => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'overflow_student_ids[]';
            inp.value = String(ovId);
            overflowContainer.appendChild(inp);
        });

        renderOrderedBeds(currentOrdered.concat(toAssign));
        document.getElementById('classFillSelect').value = '';
    }

    function removeStudentFromBed(bedIndex) {
        const cards = getBedCards();
        if (!cards[bedIndex]) return;
        const targetId = Number(cards[bedIndex].querySelector('.bed-student-id').value || 0);
        const nextOrdered = getAssignedIdsOrdered().filter(id => id !== targetId);
        renderOrderedBeds(nextOrdered);
    }

    function resetRoomAssignments() {
        if (!confirm('Reset all bed assignments in this room?')) return;
        document.getElementById('formActionInput').value = 'reset_room';
        document.getElementById('assignForm').submit();
    }

    function filterBedDropdown(inputEl, bedIndex) {
        const query = inputEl.value.trim().toLowerCase();
        const resultsBox = inputEl.parentElement.querySelector('.picker-results');
        const currentPool = getCurrentlySelectedUnassignedStudents();

        const matches = currentPool.filter(s => {
            if (!query) return true;
            const hay = `${s.sname} ${s.scode || ''} ${s.class_name || ''}`.toLowerCase();
            return hay.includes(query);
        }).slice(0, 25);

        if (matches.length === 0) {
            resultsBox.innerHTML = '<div class="picker-item"><small>No unassigned students available</small></div>';
            resultsBox.classList.add('show');
            return;
        }

        resultsBox.innerHTML = matches.map(s => `
            <div class="picker-item" onclick="assignSingleStudent(${bedIndex}, ${Number(s.id)})">
                <strong>${escapeHtml(s.sname)}</strong>
                <small>${s.scode ? escapeHtml(s.scode) + ' &bull; ' : ''}${escapeHtml(s.class_name || '')}</small>
            </div>
        `).join('');
        resultsBox.classList.add('show');
    }

    function assignSingleStudent(bedIndex, studentId) {
        const cards = getBedCards();
        const ordered = getAssignedIdsOrdered().filter(id => id !== Number(studentId));
        const currentAtSlot = Number(cards[bedIndex].querySelector('.bed-student-id').value || 0);

        const nextOrdered = [];
        let inserted = false;
        for (let i = 0; i < cards.length; i++) {
            if (i === bedIndex) {
                nextOrdered.push(Number(studentId));
                inserted = true;
            } else {
                const existing = Number(cards[i].querySelector('.bed-student-id').value || 0);
                if (existing > 0 && existing !== Number(studentId) && !(existing === currentAtSlot && i === bedIndex)) {
                    nextOrdered.push(existing);
                }
            }
        }
        if (!inserted) nextOrdered.push(Number(studentId));

        const compacted = nextOrdered.filter(id => id > 0);
        renderOrderedBeds(compacted);
        cards[bedIndex].querySelector('.bed-search-input').value = '';
        cards[bedIndex].querySelector('.picker-results').classList.remove('show');
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.picker-wrap')) {
            document.querySelectorAll('.picker-results').forEach(box => box.classList.remove('show'));
        }
    });

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    populateClassesDropdown();
    refreshSummaryAndClassLock();
</script>
</body>
</html>