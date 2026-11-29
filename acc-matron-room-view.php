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
if ($holderRole !== 'matron') {
    header('Location: account-holder-login.php');
    exit;
}

$holder_id    = (int) ($_SESSION['holder_id'] ?? 0);
$school_id    = (int) ($_SESSION['holder_school_id'] ?? 0);
$school_name  = (string)($_SESSION['holder_school'] ?? 'School');
$school_admin = (string)($_SESSION['holder_name'] ?? 'Matron');
$school_logo  = (string)($_SESSION['holder_logo'] ?? 'logo.png');
$holderPhoto  = (string)($_SESSION['holder_photo'] ?? '');

$initials = '';
foreach (explode(" ", trim($school_admin)) as $part) {
    if ($part !== "") {
        $initials .= strtoupper($part[0]);
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === "") $initials = "M";
$short_school = function_exists('mb_strimwidth') ? mb_strimwidth($school_name, 0, 24, '…') : substr($school_name, 0, 24);

@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitories (id INT AUTO_INCREMENT PRIMARY KEY, school_id INT NOT NULL, name VARCHAR(100) NOT NULL, gender ENUM('male','female') NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitory_rooms (id INT AUTO_INCREMENT PRIMARY KEY, dormitory_id INT NOT NULL, room_number VARCHAR(50) NOT NULL, capacity INT DEFAULT 4, representative_id INT DEFAULT NULL, created_by_role VARCHAR(20) DEFAULT NULL, created_by_id INT DEFAULT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitory_beds (id INT AUTO_INCREMENT PRIMARY KEY, room_id INT NOT NULL, bed_number VARCHAR(50) NOT NULL, student_id INT DEFAULT NULL, status ENUM('empty','occupied') DEFAULT 'empty', created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$roomCols = [];
$colRes = @mysqli_query($conn, "SHOW COLUMNS FROM dormitory_rooms");
if ($colRes) {
    while ($cRow = mysqli_fetch_assoc($colRes)) {
        $roomCols[strtolower($cRow['Field'])] = true;
    }
}
if (!isset($roomCols['representative_id'])) {
    @mysqli_query($conn, "ALTER TABLE dormitory_rooms ADD COLUMN representative_id INT DEFAULT NULL AFTER capacity");
}
if (!isset($roomCols['created_by_role'])) {
    @mysqli_query($conn, "ALTER TABLE dormitory_rooms ADD COLUMN created_by_role VARCHAR(20) DEFAULT NULL AFTER representative_id");
}
if (!isset($roomCols['created_by_id'])) {
    @mysqli_query($conn, "ALTER TABLE dormitory_rooms ADD COLUMN created_by_id INT DEFAULT NULL AFTER created_by_role");
}

/*
|--------------------------------------------------------------------------
| DYNAMIC FEMALE STUDENTS SCHEMA DETECTION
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
           WHERE s.school_id = ? AND LOWER(TRIM(COALESCE(s.`$col_sex`, ''))) = 'female'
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
| FETCH MATRON'S GIRLS ROOMS & CURRENT ROOM
|--------------------------------------------------------------------------
*/
$dorm_gender = 'female';
$creator_role = 'matron';
$room_id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : (isset($_REQUEST['room_id']) ? (int)$_REQUEST['room_id'] : 0);

$all_matron_rooms = [];
$roomsSql = "SELECT r.id, r.room_number, r.capacity, r.representative_id, d.name AS dorm_name
             FROM dormitory_rooms r
             JOIN dormitories d ON d.id = r.dormitory_id
             WHERE d.school_id = ? AND d.gender = ? AND LOWER(TRIM(COALESCE(r.created_by_role, ''))) = ?
             ORDER BY d.name ASC, r.room_number ASC";
$rmStmt = mysqli_prepare($conn, $roomsSql);
if ($rmStmt) {
    mysqli_stmt_bind_param($rmStmt, "iss", $school_id, $dorm_gender, $creator_role);
    mysqli_stmt_execute($rmStmt);
    $rmRes = mysqli_stmt_get_result($rmStmt);
    while ($rRow = mysqli_fetch_assoc($rmRes)) {
        $rRow['id'] = (int)$rRow['id'];
        $rRow['representative_id'] = (int)($rRow['representative_id'] ?? 0);
        $all_matron_rooms[] = $rRow;
    }
    mysqli_stmt_close($rmStmt);
}

if ($room_id <= 0 && !empty($all_matron_rooms)) {
    $room_id = (int)$all_matron_rooms[0]['id'];
}

$room_info = null;
$current_room_index = -1;
foreach ($all_matron_rooms as $idx => $mr) {
    if ((int)$mr['id'] === $room_id) {
        $room_info = $mr;
        $current_room_index = $idx;
        break;
    }
}

$next_room = null;
if ($current_room_index >= 0 && count($all_matron_rooms) > 1) {
    $next_room = $all_matron_rooms[($current_room_index + 1) % count($all_matron_rooms)];
}

$message = "";
$message_type = "";

/*
|--------------------------------------------------------------------------
| HANDLE POST ACTIONS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $room_info) {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'reset_room') {
        $rst = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = NULL, status = 'empty' WHERE room_id = ?");
        if ($rst) {
            mysqli_stmt_bind_param($rst, "i", $room_id);
            mysqli_stmt_execute($rst);
            mysqli_stmt_close($rst);
        }
        $message = "All bed assignments in Room " . $room_info['room_number'] . " have been reset to empty.";
        $message_type = "success";
    } elseif ($action === 'shift_student') {
        $source_bed_id = (int)($_POST['source_bed_id'] ?? 0);
        $target_room_id = (int)($_POST['target_room_id'] ?? 0);
        $target_bed_id = (int)($_POST['target_bed_id'] ?? 0);
        $conflict_choice = (string)($_POST['conflict_choice'] ?? 'swap'); // 'swap' or 'unassign'

        $validTargetRoom = false;
        foreach ($all_matron_rooms as $mr) {
            if ((int)$mr['id'] === $target_room_id) {
                $validTargetRoom = true;
                break;
            }
        }

        if (!$validTargetRoom || $source_bed_id <= 0 || $target_bed_id <= 0) {
            $message = "Please select a valid target room and target bed.";
            $message_type = "error";
        } elseif ($target_room_id === $room_id && $target_bed_id === $source_bed_id) {
            $message = "Student is already in that bed.";
            $message_type = "error";
        } else {
            $srcStudentId = 0;
            $sFetch = mysqli_prepare($conn, "SELECT student_id FROM dormitory_beds WHERE id = ? AND room_id = ? LIMIT 1");
            if ($sFetch) {
                mysqli_stmt_bind_param($sFetch, "ii", $source_bed_id, $room_id);
                mysqli_stmt_execute($sFetch);
                $sRes = mysqli_stmt_get_result($sFetch);
                if ($sRow = mysqli_fetch_assoc($sRes)) {
                    $srcStudentId = (int)($sRow['student_id'] ?? 0);
                }
                mysqli_stmt_close($sFetch);
            }

            $destStudentId = 0;
            $dFetch = mysqli_prepare($conn, "SELECT student_id FROM dormitory_beds WHERE id = ? AND room_id = ? LIMIT 1");
            if ($dFetch) {
                mysqli_stmt_bind_param($dFetch, "ii", $target_bed_id, $target_room_id);
                mysqli_stmt_execute($dFetch);
                $dRes = mysqli_stmt_get_result($dFetch);
                if ($dRow = mysqli_fetch_assoc($dRes)) {
                    $destStudentId = (int)($dRow['student_id'] ?? 0);
                }
                mysqli_stmt_close($dFetch);
            }

            if ($srcStudentId <= 0) {
                $message = "Source bed has no assigned student to shift.";
                $message_type = "error";
            } else {
                // Place shifting student into target bed
                $uDest = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = ?, status = 'occupied' WHERE id = ? AND room_id = ?");
                if ($uDest) {
                    mysqli_stmt_bind_param($uDest, "iii", $srcStudentId, $target_bed_id, $target_room_id);
                    mysqli_stmt_execute($uDest);
                    mysqli_stmt_close($uDest);
                }

                if ($destStudentId > 0 && $conflict_choice === 'swap') {
                    $uSrc = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = ?, status = 'occupied' WHERE id = ? AND room_id = ?");
                    if ($uSrc) {
                        mysqli_stmt_bind_param($uSrc, "iii", $destStudentId, $source_bed_id, $room_id);
                        mysqli_stmt_execute($uSrc);
                        mysqli_stmt_close($uSrc);
                    }
                    $message = "Students shifted and swapped beds.";
                } else {
                    // Either target bed was empty OR user chose to leave displaced/source bed unassigned
                    $uSrc = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = NULL, status = 'empty' WHERE id = ? AND room_id = ?");
                    if ($uSrc) {
                        mysqli_stmt_bind_param($uSrc, "ii", $source_bed_id, $room_id);
                        mysqli_stmt_execute($uSrc);
                        mysqli_stmt_close($uSrc);
                    }
                    $message = ($destStudentId > 0)
                        ? "Student shifted; previous occupant left unassigned."
                        : "Student shifted to selected bed.";
                }
                $message_type = "success";
            }
        }
    } elseif ($action === 'save_room') {
        $new_rep_id = (int)($_POST['representative_id'] ?? 0);
        $repToSave = ($new_rep_id > 0 && isset($studentById[$new_rep_id])) ? $new_rep_id : null;

        $uRep = mysqli_prepare($conn, "UPDATE dormitory_rooms SET representative_id = ? WHERE id = ?");
        if ($uRep) {
            mysqli_stmt_bind_param($uRep, "ii", $repToSave, $room_id);
            mysqli_stmt_execute($uRep);
            mysqli_stmt_close($uRep);
        }
        $room_info['representative_id'] = (int)($repToSave ?? 0);

        $submittedBeds = isset($_POST['bed_student']) && is_array($_POST['bed_student']) ? $_POST['bed_student'] : [];
        foreach ($submittedBeds as $bedIdRaw => $stuIdRaw) {
            $bId = (int)$bedIdRaw;
            $sId = (int)$stuIdRaw;
            if ($bId <= 0) continue;

            if ($sId > 0 && isset($studentById[$sId])) {
                $uB = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = ?, status = 'occupied' WHERE id = ? AND room_id = ?");
                if ($uB) {
                    mysqli_stmt_bind_param($uB, "iii", $sId, $bId, $room_id);
                    mysqli_stmt_execute($uB);
                    mysqli_stmt_close($uB);
                }
            } else {
                $uB = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = NULL, status = 'empty' WHERE id = ? AND room_id = ?");
                if ($uB) {
                    mysqli_stmt_bind_param($uB, "ii", $bId, $room_id);
                    mysqli_stmt_execute($uB);
                    mysqli_stmt_close($uB);
                }
            }
        }

        $message = "Room representative and bed assignments saved.";
        $message_type = "success";
    }
}

/*
|--------------------------------------------------------------------------
| BUILD GLOBAL STUDENT ASSIGNMENT MAP & UNASSIGNED COUNT
|--------------------------------------------------------------------------
*/
$studentAssignmentMap = []; // student_id => ['room_id' => ..., 'room_label' => ..., 'bed_number' => ...]
$allAssignSql = "SELECT b.student_id, b.bed_number, r.id AS room_id, r.room_number, d.name AS dorm_name
                 FROM dormitory_beds b
                 JOIN dormitory_rooms r ON r.id = b.room_id
                 JOIN dormitories d ON d.id = r.dormitory_id
                 WHERE d.school_id = ? AND d.gender = ? AND b.student_id IS NOT NULL AND b.student_id > 0";
$aStmt = mysqli_prepare($conn, $allAssignSql);
if ($aStmt) {
    mysqli_stmt_bind_param($aStmt, "is", $school_id, $dorm_gender);
    mysqli_stmt_execute($aStmt);
    $aRes = mysqli_stmt_get_result($aStmt);
    while ($aRow = mysqli_fetch_assoc($aRes)) {
        $sid = (int)$aRow['student_id'];
        $studentAssignmentMap[$sid] = [
            'room_id'    => (int)$aRow['room_id'],
            'room_label' => 'Room ' . (string)$aRow['room_number'] . ' (' . (string)$aRow['dorm_name'] . ')',
            'bed_number' => (string)$aRow['bed_number']
        ];
    }
    mysqli_stmt_close($aStmt);
}

$unassigned_students_count = 0;
foreach ($students_list as $st) {
    if (!isset($studentAssignmentMap[(int)$st['id']])) {
        $unassigned_students_count++;
    }
}

/*
|--------------------------------------------------------------------------
| FETCH CURRENT ROOM BEDS
|--------------------------------------------------------------------------
*/
$beds_list = [];
if ($room_info) {
    $bSql = "SELECT b.id AS bed_id, b.bed_number, b.student_id, b.status
             FROM dormitory_beds b
             WHERE b.room_id = ?
             ORDER BY CAST(b.bed_number AS UNSIGNED) ASC, b.bed_number ASC, b.id ASC";
    $bStmt = mysqli_prepare($conn, $bSql);
    if ($bStmt) {
        mysqli_stmt_bind_param($bStmt, "i", $room_id);
        mysqli_stmt_execute($bStmt);
        $bRes = mysqli_stmt_get_result($bStmt);
        while ($bRow = mysqli_fetch_assoc($bRes)) {
            $sid = (int)($bRow['student_id'] ?? 0);
            $st = ($sid > 0 && isset($studentById[$sid])) ? $studentById[$sid] : null;
            $beds_list[] = [
                'bed_id'       => (int)$bRow['bed_id'],
                'bed_number'   => (string)$bRow['bed_number'],
                'student_id'   => $st ? $sid : 0,
                'student_name' => $st ? $st['sname'] : '',
                'student_code' => $st ? $st['scode'] : '',
                'class_name'   => $st ? $st['class_name'] : '',
            ];
        }
        mysqli_stmt_close($bStmt);
    }
}

/*
|--------------------------------------------------------------------------
| BUILD ALL ROOMS + BEDS FOR SHIFT MODAL
|--------------------------------------------------------------------------
*/
$shift_rooms_payload = [];
foreach ($all_matron_rooms as $mr) {
    $mrId = (int)$mr['id'];
    $bArr = [];
    $qB = mysqli_prepare($conn, "SELECT id, bed_number, student_id FROM dormitory_beds WHERE room_id = ? ORDER BY CAST(bed_number AS UNSIGNED) ASC, id ASC");
    if ($qB) {
        mysqli_stmt_bind_param($qB, "i", $mrId);
        mysqli_stmt_execute($qB);
        $rB = mysqli_stmt_get_result($qB);
        while ($rowB = mysqli_fetch_assoc($rB)) {
            $sidB = (int)($rowB['student_id'] ?? 0);
            $stObj = ($sidB > 0 && isset($studentById[$sidB])) ? $studentById[$sidB] : null;
            $bArr[] = [
                'bed_id'       => (int)$rowB['id'],
                'bed_number'   => (string)$rowB['bed_number'],
                'student_id'   => $stObj ? $sidB : 0,
                'student_name' => $stObj ? $stObj['sname'] : ''
            ];
        }
        mysqli_stmt_close($qB);
    }
    $shift_rooms_payload[] = [
        'room_id'     => $mrId,
        'room_number' => (string)$mr['room_number'],
        'dorm_name'   => (string)$mr['dorm_name'],
        'beds'        => $bArr
    ];
}

$rep_id_current = $room_info ? (int)$room_info['representative_id'] : 0;
$rep_info_current = ($rep_id_current > 0 && isset($studentById[$rep_id_current])) ? $studentById[$rep_id_current] : null;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room &amp; Beds List (Matron) | EducBridge</title>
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

        .card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:22px;box-shadow:var(--shadow-sm);margin-bottom:20px;}
        .room-top-bar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:14px;padding-bottom:16px;border-bottom:1px solid var(--border-color);margin-bottom:18px;}
        .room-heading h2{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
        .room-heading p{color:var(--text-muted);font-size:13px;margin-top:4px;}
        .unassigned-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:50px;background:var(--warning-light);color:#b45309;font-size:12px;font-weight:700;}
        [data-theme="dark"] .unassigned-pill{color:var(--warning);}

        .toolbar-row{display:grid;grid-template-columns:1.2fr 1fr;gap:16px;align-items:start;}
        @media(max-width:850px){.toolbar-row{grid-template-columns:1fr;}}
        .panel-box{background:var(--bg-alt);border:1px solid var(--border-color);border-radius:12px;padding:15px;}
        .panel-box label{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:var(--text-muted);margin-bottom:8px;}

        .search-wrap{position:relative;}
        .search-input{width:100%;padding:10px 12px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-primary);font-family:inherit;font-size:13.5px;outline:none;}
        .search-input:focus{border-color:var(--primary);}
        .dropdown-list{position:absolute;top:105%;left:0;right:0;background:var(--bg-card);border:1px solid var(--border-color);border-radius:10px;box-shadow:var(--shadow-md);max-height:190px;overflow-y:auto;z-index:45;display:none;}
        .dropdown-list.open{display:block;}
        .dropdown-opt{padding:9px 12px;cursor:pointer;border-bottom:1px solid var(--border-color);font-size:13px;}
        .dropdown-opt:last-child{border-bottom:none;}
        .dropdown-opt:hover{background:var(--primary-light);color:var(--primary);}
        .dropdown-opt small{display:block;color:var(--text-muted);font-size:11px;}

        .rep-current{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:10px;background:var(--bg-card);border:1px solid var(--border-color);margin-top:10px;}

        /* SHORT LIST WITH SCROLL + PAGINATION (20 PER PAGE) */
        .list-scroll-box{max-height:620px;overflow-y:auto;border:1px solid var(--border-color);border-radius:14px;}
        table.bed-table{width:100%;border-collapse:collapse;min-width:740px;}
        table.bed-table th{background:var(--bg-alt);color:var(--text-secondary);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;padding:12px 14px;text-align:left;border-bottom:1px solid var(--border-color);position:sticky;top:0;z-index:10;}
        table.bed-table td{padding:11px 14px;border-bottom:1px solid var(--border-color);vertical-align:middle;font-size:13px;}
        table.bed-table tr:last-child td{border-bottom:none;}
        table.bed-table tr.row-occupied{background:rgba(16,185,129,0.03);}

        .pagination-bar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding:12px 16px;background:var(--bg-alt);border-top:1px solid var(--border-color);font-size:13px;}

        .badge{display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:50px;font-size:11px;font-weight:700;}
        .badge.occupied{background:var(--success-light);color:var(--success);}
        .badge.empty{background:var(--bg-alt);color:var(--text-muted);border:1px solid var(--border-color);}

        .btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 15px;border-radius:9px;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;border:none;transition:all 0.2s;}
        .btn-sm{padding:6px 10px;font-size:12px;border-radius:8px;}
        .btn-primary{background:var(--primary);color:#fff;}
        .btn-primary:hover{background:var(--primary-dark);}
        .btn-success{background:var(--success);color:#fff;}
        .btn-success.pulse-save{box-shadow:0 0 0 3px rgba(245,158,11,0.55);animation:pulseBtn 1.2s infinite;}
        @keyframes pulseBtn{0%,100%{transform:scale(1);}50%{transform:scale(1.02);}}
        .btn-outline{background:var(--bg-card);color:var(--text-secondary);border:1.5px solid var(--border-color);}
        .btn-outline:hover{border-color:var(--primary);color:var(--primary);}
        .btn-danger-soft{background:var(--danger-light);color:var(--danger);}
        .btn-danger-soft:hover{background:var(--danger);color:#fff;}
        .btn-warning-soft{background:var(--warning-light);color:#b45309;}
        [data-theme="dark"] .btn-warning-soft{color:var(--warning);}

        .save-prompt-banner{display:none;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border-radius:12px;background:var(--warning-light);border:1.5px solid var(--warning);margin-bottom:16px;font-size:13.5px;font-weight:600;}
        .save-prompt-banner.visible{display:flex;}

        .alert{padding:14px 18px;border-radius:12px;font-size:14px;font-weight:500;margin-bottom:18px;display:flex;align-items:center;gap:10px;}
        .alert.success{background:var(--success-light);color:var(--success);border:1px solid rgba(16,185,129,0.3);}
        .alert.error{background:var(--danger-light);color:var(--danger);border:1px solid rgba(239,68,68,0.3);}

        .bottom-bar{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-top:18px;}

        .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:250;align-items:center;justify-content:center;padding:16px;}
        .modal-backdrop.open{display:flex;}
        .modal-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:24px;width:100%;max-width:480px;box-shadow:var(--shadow-md);}
        .modal-card h3{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin-bottom:8px;}
        .modal-field{margin-bottom:14px;}
        .modal-field label{display:block;font-size:13px;font-weight:600;margin-bottom:6px;color:var(--text-secondary);}
        .modal-field select{width:100%;padding:10px 12px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-primary);font-size:13.5px;}
        .conflict-box{background:var(--warning-light);border:1px solid var(--warning);border-radius:10px;padding:12px;margin-bottom:14px;font-size:12.5px;display:none;}
        .conflict-box.show{display:block;}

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
            <div class="nav-section-title">Matron Menu</div>
            <a href="acc-matron-dashboard.php" class="nav-item"><i class="fas fa-house-user"></i> Dashboard</a>
            <a href="acc-matron-attendance.php" class="nav-item"><i class="fas fa-user-check"></i> Attendance</a>
            <a href="acc-matron-checkin.php" class="nav-item"><i class="fas fa-sign-in-alt"></i> Check In</a>
            <a href="acc-matron-dormitory.php" class="nav-item active"><i class="fas fa-building"></i> Dormitory Management</a>
            <a href="acc-matron-activities.php" class="nav-item"><i class="fas fa-running"></i> School Activities</a>
            <a href="acc-matron-events.php" class="nav-item"><i class="fas fa-calendar-alt"></i> Events</a>
            <a href="acc-matron-announcements.php" class="nav-item"><i class="fas fa-bullhorn"></i> Announcements</a>
        </nav>
        <div class="sidebar-profile">
            <?php if ($holderPhoto !== ''): ?><img src="<?= htmlspecialchars($holderPhoto); ?>" alt="Avatar" class="mini-avatar"><?php else: ?><div class="mini-avatar"><?= htmlspecialchars($initials); ?></div><?php endif; ?>
            <div class="sidebar-profile-info"><div class="p-name"><?= htmlspecialchars($school_admin); ?></div><div class="p-role">Matron</div></div>
            <a href="acc-matron-room-view.php?id=<?= (int)$room_id; ?>&logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Room &amp; Beds List</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?> &bull; Matron Side (Girls Only)</div>
                </div>
            </div>
            <button class="theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
        </header>

        <main class="content">
            <?php if ($message !== ""): ?>
                <div class="alert <?= htmlspecialchars($message_type); ?>">
                    <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$room_info): ?>
                <div class="card" style="text-align:center;padding:48px 20px;">
                    <i class="fas fa-door-closed" style="font-size:40px;color:var(--text-muted);margin-bottom:12px;"></i>
                    <h3 style="font-family:'Poppins',sans-serif;margin-bottom:8px;">Room Not Found or Not on Matron Side</h3>
                    <p style="color:var(--text-muted);margin-bottom:18px;">You can only inspect girls dormitory rooms created on the Matron side.</p>
                    <a href="acc-matron-dormitory.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to Dormitory</a>
                </div>
            <?php else: ?>
                <form method="POST" action="acc-matron-room-view.php?id=<?= (int)$room_id; ?>" id="roomSaveForm">
                    <input type="hidden" name="action" value="save_room" id="mainActionInput">
                    <input type="hidden" name="representative_id" id="repHiddenId" value="<?= (int)$rep_id_current; ?>">

                    <div class="card">
                        <div class="room-top-bar">
                            <div class="room-heading">
                                <h2>
                                    <i class="fas fa-door-open" style="color:var(--primary);"></i> Room <?= htmlspecialchars($room_info['room_number']); ?>
                                    <span class="unassigned-pill" id="unassignedCounterBadge">
                                        <i class="fas fa-user-clock"></i> <span id="unassignedCountNum"><?= (int)$unassigned_students_count; ?></span> Unassigned Girls to Assign
                                    </span>
                                </h2>
                                <p><?= htmlspecialchars($room_info['dorm_name']); ?> &bull; Girls (Matron) &bull; <?= count($beds_list); ?> Beds Total (20 per page)</p>
                            </div>
                            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                <a href="acc-matron-dormitory.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Rooms</a>
                                <?php if ($next_room): ?>
                                    <a href="acc-matron-room-view.php?id=<?= (int)$next_room['id']; ?>" class="btn btn-primary">
                                        Next Room (<?= htmlspecialchars($next_room['room_number']); ?>) <i class="fas fa-arrow-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="toolbar-row">
                            <div class="panel-box">
                                <label><i class="fas fa-magnifying-glass"></i> Search Student &amp; Where Assigned</label>
                                <input type="text" id="listSearchInput" class="search-input" placeholder="Search by student name, code, class, or room/bed..." oninput="currentPage=1;renderBedTable();">
                                <div style="font-size:11.5px;color:var(--text-muted);margin-top:8px;">
                                    Showing 20 students/beds per page in short list view.
                                </div>
                            </div>

                            <div class="panel-box">
                                <label><i class="fas fa-user-tie"></i> Room Representative</label>
                                <div class="search-wrap">
                                    <input type="text" id="repSearchInput" class="search-input" placeholder="Search girl to set as representative..." autocomplete="off" oninput="filterRepOptions()" onfocus="filterRepOptions()">
                                    <div class="dropdown-list" id="repDropdown"></div>
                                </div>
                                <div class="rep-current">
                                    <div>
                                        <strong id="repNameText"><?= $rep_info_current ? htmlspecialchars($rep_info_current['sname']) : 'No Representative Assigned'; ?></strong>
                                        <div style="font-size:11.5px;color:var(--text-muted);" id="repMetaText">
                                            <?= $rep_info_current ? htmlspecialchars(($rep_info_current['scode'] ? $rep_info_current['scode'] . ' • ' : '') . $rep_info_current['class_name']) : 'None'; ?>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-danger-soft" onclick="clearRepresentative()">
                                        <i class="fas fa-times"></i> Clear
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="save-prompt-banner" id="savePromptBanner">
                        <span><i class="fas fa-floppy-disk"></i> Changes made — click <strong>Save</strong> to save your room updates.</span>
                        <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save"></i> Save</button>
                    </div>

                    <!-- HIDDEN INPUTS CONTAINER FOR ALL BEDS ACROSS ALL PAGES -->
                    <div id="hiddenBedInputsContainer"></div>

                    <div class="card" style="padding:0;overflow:hidden;">
                        <div class="list-scroll-box">
                            <table class="bed-table">
                                <thead>
                                    <tr>
                                        <th style="width:95px;">Bed</th>
                                        <th style="width:105px;">Status</th>
                                        <th>Student &amp; Assignment</th>
                                        <th style="width:230px;">Assign Student</th>
                                        <th style="width:190px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="bedListBody"></tbody>
                            </table>
                        </div>
                        <div class="pagination-bar">
                            <div id="paginationSummary" style="color:var(--text-muted);font-weight:600;"></div>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <button type="button" class="btn btn-sm btn-outline" id="prevPageBtn" onclick="changePage(-1)">
                                    <i class="fas fa-chevron-left"></i> Prev Page
                                </button>
                                <span id="pageIndicator" style="font-weight:700;padding:0 6px;">Page 1</span>
                                <button type="button" class="btn btn-sm btn-outline" id="nextPageBtn" onclick="changePage(1)">
                                    Next Page <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="bottom-bar">
                        <button type="button" class="btn btn-danger-soft" onclick="resetRoomNow()">
                            <i class="fas fa-rotate-left"></i> Reset
                        </button>
                        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                            <span id="footerSaveHint" style="font-size:12.5px;color:var(--text-muted);display:none;">Unsaved changes ready to save:</span>
                            <button type="submit" class="btn btn-success" id="saveBottomBtn">
                                <i class="fas fa-save"></i> Save
                            </button>
                        </div>
                    </div>
                </form>

                <!-- SHIFT MODAL -->
                <div class="modal-backdrop" id="shiftModal">
                    <div class="modal-card">
                        <h3><i class="fas fa-right-left" style="color:var(--primary);"></i> Shift Student</h3>
                        <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px;" id="shiftStudentSummary"></p>

                        <form method="POST" action="acc-matron-room-view.php?id=<?= (int)$room_id; ?>" id="shiftForm">
                            <input type="hidden" name="action" value="shift_student">
                            <input type="hidden" name="source_bed_id" id="shiftSourceBedId" value="0">

                            <div class="modal-field">
                                <label>Destination Room</label>
                                <select name="target_room_id" id="shiftTargetRoomSelect" onchange="populateShiftBeds();checkBedConflict();" required></select>
                            </div>

                            <div class="modal-field">
                                <label>Destination Bed</label>
                                <select name="target_bed_id" id="shiftTargetBedSelect" onchange="checkBedConflict();" required></select>
                            </div>

                            <div class="conflict-box" id="conflictNoticeBox">
                                <div style="font-weight:700;margin-bottom:6px;"><i class="fas fa-triangle-exclamation"></i> Target Bed Is Occupied</div>
                                <div id="conflictOccupantText" style="margin-bottom:8px;"></div>
                                <label style="display:block;font-weight:600;margin-bottom:4px;">Choose how to resolve:</label>
                                <select name="conflict_choice" id="conflictChoiceSelect" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);">
                                    <option value="swap">Shift &amp; exchange places with each other</option>
                                    <option value="unassign">Shift here and leave the other student unassigned</option>
                                </select>
                            </div>

                            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
                                <button type="button" class="btn btn-outline" onclick="closeShiftModal()">Cancel</button>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Confirm Shift</button>
                            </div>
                        </form>
                    </div>
                </div>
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

    const CURRENT_ROOM_ID = <?= (int)$room_id; ?>;
    const CURRENT_ROOM_LABEL = <?= json_encode($room_info ? ('Room ' . $room_info['room_number']) : '', JSON_UNESCAPED_UNICODE); ?>;
    const ALL_STUDENTS = <?= json_encode($students_list, JSON_UNESCAPED_UNICODE); ?>;
    const STUDENT_MAP = {};
    ALL_STUDENTS.forEach(s => { STUDENT_MAP[Number(s.id)] = s; });

    const BASE_ASSIGNMENTS = <?= json_encode($studentAssignmentMap, JSON_UNESCAPED_UNICODE); ?>;
    let BEDS_STATE = <?= json_encode($beds_list, JSON_UNESCAPED_UNICODE); ?>;
    const SHIFT_ROOMS = <?= json_encode($shift_rooms_payload, JSON_UNESCAPED_UNICODE); ?>;

    const PAGE_SIZE = 20;
    let currentPage = 1;
    let hasChanges = false;
    let isSubmitting = false;

    function markChanged() {
        hasChanges = true;
        const banner = document.getElementById('savePromptBanner');
        const saveBtn = document.getElementById('saveBottomBtn');
        const hint = document.getElementById('footerSaveHint');
        if (banner) banner.classList.add('visible');
        if (saveBtn) saveBtn.classList.add('pulse-save');
        if (hint) hint.style.display = 'inline';
    }

    window.addEventListener('beforeunload', (e) => {
        if (hasChanges && !isSubmitting) {
            e.preventDefault();
            e.returnValue = 'You have unsaved changes. Click Save to keep them.';
            return e.returnValue;
        }
    });

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (link && hasChanges && !isSubmitting) {
            const href = link.getAttribute('href') || '';
            if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                if (!confirm('You have unsaved changes. Leave without saving?')) {
                    e.preventDefault();
                }
            }
        }
        if (!e.target.closest('.search-wrap')) {
            document.querySelectorAll('.dropdown-list').forEach(d => d.classList.remove('open'));
        }
    });

    const mainForm = document.getElementById('roomSaveForm');
    if (mainForm) {
        mainForm.addEventListener('submit', () => {
            syncHiddenInputs();
            isSubmitting = true;
            hasChanges = false;
        });
    }

    function syncHiddenInputs() {
        const cont = document.getElementById('hiddenBedInputsContainer');
        if (!cont) return;
        cont.innerHTML = BEDS_STATE.map(b =>
            `<input type="hidden" name="bed_student[${Number(b.bed_id)}]" value="${Number(b.student_id || 0)}">`
        ).join('');
    }

    function getStudentAssignmentText(stuId) {
        const idNum = Number(stuId || 0);
        if (idNum <= 0) return '';
        const inHere = BEDS_STATE.find(b => Number(b.student_id) === idNum);
        if (inHere) return `${CURRENT_ROOM_LABEL} • Bed ${inHere.bed_number}`;
        if (BASE_ASSIGNMENTS[idNum]) {
            return `${BASE_ASSIGNMENTS[idNum].room_label} • Bed ${BASE_ASSIGNMENTS[idNum].bed_number}`;
        }
        return 'Unassigned';
    }

    function refreshUnassignedCounter() {
        const assignedSet = new Set();
        Object.keys(BASE_ASSIGNMENTS).forEach(k => {
            const sid = Number(k);
            const stillInCurrent = BEDS_STATE.some(b => Number(b.student_id) === sid);
            const removedFromCurrent = !stillInCurrent && Number(BASE_ASSIGNMENTS[sid].room_id) === CURRENT_ROOM_ID;
            if (!removedFromCurrent) assignedSet.add(sid);
        });
        BEDS_STATE.forEach(b => {
            if (Number(b.student_id) > 0) assignedSet.add(Number(b.student_id));
        });
        const unass = Math.max(0, ALL_STUDENTS.length - assignedSet.size);
        const el = document.getElementById('unassignedCountNum');
        if (el) el.textContent = String(unass);
    }

    function renderBedTable() {
        syncHiddenInputs();
        refreshUnassignedCounter();

        const q = (document.getElementById('listSearchInput')?.value || '').trim().toLowerCase();
        const filtered = BEDS_STATE.filter(b => {
            if (!q) return true;
            const st = Number(b.student_id) > 0 ? STUDENT_MAP[Number(b.student_id)] : null;
            const assignLoc = st ? getStudentAssignmentText(st.id) : 'unassigned empty';
            const hay = `bed ${b.bed_number} ${b.student_name || ''} ${b.student_code || ''} ${b.class_name || ''} ${assignLoc}`.toLowerCase();
            return hay.includes(q);
        });

        const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * PAGE_SIZE;
        const pageItems = filtered.slice(startIdx, startIdx + PAGE_SIZE);

        const tbody = document.getElementById('bedListBody');
        if (!tbody) return;

        if (pageItems.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;padding:24px;color:var(--text-muted);">No matching beds or students found.</td></tr>`;
        } else {
            tbody.innerHTML = pageItems.map(b => {
                const sid = Number(b.student_id || 0);
                const occ = sid > 0 && STUDENT_MAP[sid];
                const st = occ ? STUDENT_MAP[sid] : null;
                const locText = st ? getStudentAssignmentText(st.id) : '';

                return `
                    <tr class="${st ? 'row-occupied' : ''}">
                        <td><strong><i class="fas fa-bed" style="color:var(--primary);"></i> Bed ${escapeHtml(b.bed_number)}</strong></td>
                        <td><span class="badge ${st ? 'occupied' : 'empty'}">${st ? 'Assigned' : 'Empty'}</span></td>
                        <td>
                            ${st
                                ? `<div><strong>${escapeHtml(st.sname)}</strong></div>
                                   <div style="font-size:11.5px;color:var(--text-muted);">${st.scode ? escapeHtml(st.scode) + ' &bull; ' : ''}${escapeHtml(st.class_name || '')} &bull; <span style="color:var(--primary);font-weight:600;">${escapeHtml(locText)}</span></div>`
                                : `<span style="color:var(--text-muted);font-style:italic;">Unassigned / Bed Empty</span>`
                            }
                        </td>
                        <td>
                            <div class="search-wrap">
                                <input type="text" class="search-input" style="padding:7px 10px;font-size:12.5px;" placeholder="Search girl to assign..." autocomplete="off"
                                       oninput="filterBedStudentOptions(this, ${Number(b.bed_id)})"
                                       onfocus="filterBedStudentOptions(this, ${Number(b.bed_id)})">
                                <div class="dropdown-list"></div>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                ${st ? `
                                    <button type="button" class="btn btn-sm btn-warning-soft" onclick="openShiftModal(${Number(b.bed_id)})">
                                        <i class="fas fa-right-left"></i> Shift
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger-soft" onclick="removeBedStudent(${Number(b.bed_id)})">
                                        <i class="fas fa-user-minus"></i> Remove
                                    </button>
                                ` : `<span style="font-size:12px;color:var(--text-muted);">No student</span>`}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const shownStart = filtered.length === 0 ? 0 : startIdx + 1;
        const shownEnd = Math.min(filtered.length, startIdx + PAGE_SIZE);
        document.getElementById('paginationSummary').textContent = `Showing ${shownStart}-${shownEnd} of ${filtered.length} (Max 20 per page)`;
        document.getElementById('pageIndicator').textContent = `Page ${currentPage} / ${totalPages}`;
        document.getElementById('prevPageBtn').disabled = (currentPage <= 1);
        document.getElementById('nextPageBtn').disabled = (currentPage >= totalPages);
    }

    function changePage(delta) {
        currentPage += delta;
        renderBedTable();
    }

    function filterRepOptions() {
        const q = (document.getElementById('repSearchInput').value || '').trim().toLowerCase();
        const dd = document.getElementById('repDropdown');
        const matches = ALL_STUDENTS.filter(s => {
            if (!q) return true;
            return `${s.sname} ${s.scode || ''} ${s.class_name || ''}`.toLowerCase().includes(q);
        }).slice(0, 25);

        dd.innerHTML = matches.length
            ? matches.map(s => `<div class="dropdown-opt" onclick="setRepresentative(${Number(s.id)})"><strong>${escapeHtml(s.sname)}</strong><small>${s.scode ? escapeHtml(s.scode) + ' • ' : ''}${escapeHtml(s.class_name || '')}</small></div>`).join('')
            : '<div class="dropdown-opt"><small>No matching students</small></div>';
        dd.classList.add('open');
    }

    function setRepresentative(stuId) {
        const st = STUDENT_MAP[Number(stuId)];
        if (!st) return;
        document.getElementById('repHiddenId').value = String(st.id);
        document.getElementById('repNameText').textContent = st.sname;
        document.getElementById('repMetaText').innerHTML = `${st.scode ? escapeHtml(st.scode) + ' &bull; ' : ''}${escapeHtml(st.class_name || '')}`;
        document.getElementById('repSearchInput').value = '';
        document.getElementById('repDropdown').classList.remove('open');
        markChanged();
    }

    function clearRepresentative() {
        document.getElementById('repHiddenId').value = '0';
        document.getElementById('repNameText').textContent = 'No Representative Assigned';
        document.getElementById('repMetaText').textContent = 'None';
        markChanged();
    }

    function filterBedStudentOptions(inputEl, bedId) {
        const q = (inputEl.value || '').trim().toLowerCase();
        const dd = inputEl.parentElement.querySelector('.dropdown-list');
        const currentBed = BEDS_STATE.find(b => Number(b.bed_id) === Number(bedId));
        const currentHere = currentBed ? Number(currentBed.student_id || 0) : 0;

        const assignedHere = new Set();
        BEDS_STATE.forEach(b => {
            const sid = Number(b.student_id || 0);
            if (sid > 0 && sid !== currentHere) assignedHere.add(sid);
        });

        const matches = ALL_STUDENTS.filter(s => {
            if (assignedHere.has(Number(s.id))) return false;
            if (!q) return true;
            return `${s.sname} ${s.scode || ''} ${s.class_name || ''}`.toLowerCase().includes(q);
        }).slice(0, 25);

        dd.innerHTML = matches.length
            ? matches.map(s => {
                const loc = getStudentAssignmentText(s.id) || 'Unassigned';
                return `<div class="dropdown-opt" onclick="assignToBed(${bedId}, ${Number(s.id)})"><strong>${escapeHtml(s.sname)}</strong><small>${escapeHtml(loc)}</small></div>`;
            }).join('')
            : '<div class="dropdown-opt"><small>No available students</small></div>';
        dd.classList.add('open');
    }

    function assignToBed(bedId, stuId) {
        const bed = BEDS_STATE.find(b => Number(b.bed_id) === Number(bedId));
        const st = STUDENT_MAP[Number(stuId)];
        if (!bed || !st) return;
        bed.student_id = Number(st.id);
        bed.student_name = st.sname;
        bed.student_code = st.scode || '';
        bed.class_name = st.class_name || '';
        markChanged();
        renderBedTable();
    }

    function removeBedStudent(bedId) {
        const bed = BEDS_STATE.find(b => Number(b.bed_id) === Number(bedId));
        if (!bed) return;
        bed.student_id = 0;
        bed.student_name = '';
        bed.student_code = '';
        bed.class_name = '';
        markChanged();
        renderBedTable();
    }

    function resetRoomNow() {
        if (!confirm('Reset all bed assignments in this room to empty?')) return;
        isSubmitting = true;
        hasChanges = false;
        document.getElementById('mainActionInput').value = 'reset_room';
        document.getElementById('roomSaveForm').submit();
    }

    function openShiftModal(sourceBedId) {
        const srcBed = BEDS_STATE.find(b => Number(b.bed_id) === Number(sourceBedId));
        if (!srcBed || Number(srcBed.student_id) <= 0) return;

        const st = STUDENT_MAP[Number(srcBed.student_id)];
        const stuLabel = st ? st.sname : ('Student #' + srcBed.student_id);

        document.getElementById('shiftSourceBedId').value = String(sourceBedId);
        document.getElementById('shiftStudentSummary').innerHTML =
            `Shifting <strong>${escapeHtml(stuLabel)}</strong> (currently in ${escapeHtml(CURRENT_ROOM_LABEL)}, Bed ${escapeHtml(srcBed.bed_number)}).`;

        const roomSel = document.getElementById('shiftTargetRoomSelect');
        roomSel.innerHTML = SHIFT_ROOMS.map(r =>
            `<option value="${Number(r.room_id)}">Room ${escapeHtml(r.room_number)} (${escapeHtml(r.dorm_name)})${Number(r.room_id) === CURRENT_ROOM_ID ? ' — Current Room' : ''}</option>`
        ).join('');
        roomSel.value = String(CURRENT_ROOM_ID);

        populateShiftBeds();
        checkBedConflict();
        document.getElementById('shiftModal').classList.add('open');
    }

    function closeShiftModal() {
        document.getElementById('shiftModal').classList.remove('open');
    }

    function populateShiftBeds() {
        const targetRoomId = Number(document.getElementById('shiftTargetRoomSelect').value || 0);
        const srcBedId = Number(document.getElementById('shiftSourceBedId').value || 0);
        const bedSel = document.getElementById('shiftTargetBedSelect');

        let bedsSource = [];
        if (targetRoomId === CURRENT_ROOM_ID) {
            bedsSource = BEDS_STATE.map(b => ({
                bed_id: Number(b.bed_id),
                bed_number: String(b.bed_number),
                student_id: Number(b.student_id || 0),
                student_name: (Number(b.student_id || 0) > 0 && STUDENT_MAP[Number(b.student_id)]) ? STUDENT_MAP[Number(b.student_id)].sname : ''
            }));
        } else {
            const rmObj = SHIFT_ROOMS.find(r => Number(r.room_id) === targetRoomId);
            bedsSource = rmObj ? rmObj.beds : [];
        }

        bedSel.innerHTML = bedsSource
            .filter(b => !(targetRoomId === CURRENT_ROOM_ID && Number(b.bed_id) === srcBedId))
            .map(b => {
                const occText = Number(b.student_id) > 0 ? ` — Occupied by ${b.student_name}` : ' — Empty';
                return `<option value="${Number(b.bed_id)}" data-occ-name="${escapeHtml(b.student_name || '')}" data-occ-id="${Number(b.student_id || 0)}">Bed ${escapeHtml(b.bed_number)}${escapeHtml(occText)}</option>`;
            }).join('');
    }

    function checkBedConflict() {
        const bedSel = document.getElementById('shiftTargetBedSelect');
        const box = document.getElementById('conflictNoticeBox');
        const txt = document.getElementById('conflictOccupantText');
        const opt = bedSel.options[bedSel.selectedIndex];
        const occId = opt ? Number(opt.getAttribute('data-occ-id') || 0) : 0;
        const occName = opt ? (opt.getAttribute('data-occ-name') || 'another student') : '';

        if (occId > 0) {
            txt.textContent = `Bed ${opt.textContent.split(' — ')[0]} is currently occupied by ${occName}.`;
            box.classList.add('show');
        } else {
            box.classList.remove('show');
        }
    }

    const shiftForm = document.getElementById('shiftForm');
    if (shiftForm) {
        shiftForm.addEventListener('submit', () => {
            isSubmitting = true;
            hasChanges = false;
        });
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    renderBedTable();
</script>
</body>
</html>