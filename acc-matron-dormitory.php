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
$col_sex  = isset($sCols['sex']) ? $sCols['sex'] : (isset($sCols['gender']) ? $sCols['gender'] : 'sex');
$col_code = isset($sCols['student_code']) ? $sCols['student_code'] : (isset($sCols['code']) ? $sCols['code'] : null);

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

$students_list = [];
$stuSql = "SELECT s.id, $name_expr AS sname, " . ($col_code ? "s.`$col_code`" : "''") . " AS scode
           FROM students s
           WHERE s.school_id = ? AND LOWER(TRIM(COALESCE(s.`$col_sex`, ''))) = 'female'
           ORDER BY sname ASC";
$stuStmt = mysqli_prepare($conn, $stuSql);
if ($stuStmt) {
    mysqli_stmt_bind_param($stuStmt, "i", $school_id);
    mysqli_stmt_execute($stuStmt);
    $stuRes = mysqli_stmt_get_result($stuStmt);
    while ($row = mysqli_fetch_assoc($stuRes)) {
        $row['id'] = (int)$row['id'];
        $students_list[] = $row;
    }
    mysqli_stmt_close($stuStmt);
}

$studentById = [];
foreach ($students_list as $st) {
    $studentById[$st['id']] = $st;
}

$dorm_gender = 'female';
$creator_role = 'matron';
$message = "";
$message_type = "";

/*
|--------------------------------------------------------------------------
| HANDLE EDIT & DELETE ACTIONS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $target_room_id = (int)($_POST['room_id'] ?? 0);

    $checkSql = "SELECT r.id, r.room_number, r.capacity, r.representative_id
                 FROM dormitory_rooms r
                 JOIN dormitories d ON d.id = r.dormitory_id
                 WHERE r.id = ? AND d.school_id = ? AND d.gender = ? AND LOWER(TRIM(COALESCE(r.created_by_role, ''))) = ?
                 LIMIT 1";
    $chkRoom = null;
    $chkStmt = mysqli_prepare($conn, $checkSql);
    if ($chkStmt) {
        mysqli_stmt_bind_param($chkStmt, "iiss", $target_room_id, $school_id, $dorm_gender, $creator_role);
        mysqli_stmt_execute($chkStmt);
        $chkRes = mysqli_stmt_get_result($chkStmt);
        $chkRoom = mysqli_fetch_assoc($chkRes);
        mysqli_stmt_close($chkStmt);
    }

    if (!$chkRoom) {
        $message = "Room not found or not accessible on the Matron side.";
        $message_type = "error";
    } elseif ($action === 'delete_room') {
        $delBeds = mysqli_prepare($conn, "DELETE FROM dormitory_beds WHERE room_id = ?");
        if ($delBeds) {
            mysqli_stmt_bind_param($delBeds, "i", $target_room_id);
            mysqli_stmt_execute($delBeds);
            mysqli_stmt_close($delBeds);
        }
        $delRoom = mysqli_prepare($conn, "DELETE FROM dormitory_rooms WHERE id = ?");
        if ($delRoom) {
            mysqli_stmt_bind_param($delRoom, "i", $target_room_id);
            mysqli_stmt_execute($delRoom);
            mysqli_stmt_close($delRoom);
        }
        $message = "Room \"" . $chkRoom['room_number'] . "\" and its beds were deleted; assigned students are now unassigned.";
        $message_type = "success";
    } elseif ($action === 'edit_room') {
        $new_room_name = trim((string)($_POST['room_number'] ?? ''));
        $new_capacity  = max(1, (int)($_POST['capacity'] ?? 1));
        $new_rep_id    = (int)($_POST['representative_id'] ?? 0);
        $repToSave     = ($new_rep_id > 0 && isset($studentById[$new_rep_id])) ? $new_rep_id : null;

        if ($new_room_name === '') {
            $message = "Room name cannot be empty.";
            $message_type = "error";
        } else {
            $updRoom = mysqli_prepare($conn, "UPDATE dormitory_rooms SET room_number = ?, capacity = ?, representative_id = ? WHERE id = ?");
            if ($updRoom) {
                mysqli_stmt_bind_param($updRoom, "siii", $new_room_name, $new_capacity, $repToSave, $target_room_id);
                mysqli_stmt_execute($updRoom);
                mysqli_stmt_close($updRoom);
            }

            $existingBeds = [];
            $bQ = mysqli_prepare($conn, "SELECT id, bed_number FROM dormitory_beds WHERE room_id = ? ORDER BY CAST(bed_number AS UNSIGNED) ASC, bed_number ASC, id ASC");
            if ($bQ) {
                mysqli_stmt_bind_param($bQ, "i", $target_room_id);
                mysqli_stmt_execute($bQ);
                $bR = mysqli_stmt_get_result($bQ);
                while ($bRow = mysqli_fetch_assoc($bR)) {
                    $existingBeds[] = $bRow;
                }
                mysqli_stmt_close($bQ);
            }

            $currentCount = count($existingBeds);
            if ($new_capacity > $currentCount) {
                $startNum = $currentCount + 1;
                for ($n = $startNum; $n <= $new_capacity; $n++) {
                    $bedLabel = (string)$n;
                    $insBed = mysqli_prepare($conn, "INSERT INTO dormitory_beds (room_id, bed_number, student_id, status) VALUES (?, ?, NULL, 'empty')");
                    if ($insBed) {
                        mysqli_stmt_bind_param($insBed, "is", $target_room_id, $bedLabel);
                        mysqli_stmt_execute($insBed);
                        mysqli_stmt_close($insBed);
                    }
                }
            } elseif ($new_capacity < $currentCount) {
                $bedsToRemove = array_slice($existingBeds, $new_capacity);
                foreach ($bedsToRemove as $remBed) {
                    $remId = (int)$remBed['id'];
                    $delB = mysqli_prepare($conn, "DELETE FROM dormitory_beds WHERE id = ? AND room_id = ?");
                    if ($delB) {
                        mysqli_stmt_bind_param($delB, "ii", $remId, $target_room_id);
                        mysqli_stmt_execute($delB);
                        mysqli_stmt_close($delB);
                    }
                }
            }

            $message = "Room \"" . $new_room_name . "\" updated (capacity: " . $new_capacity . ").";
            $message_type = "success";
        }
    }
}

/*
|--------------------------------------------------------------------------
| FETCH MATRON ROOMS LIST & BED ASSIGNMENTS FOR PRINT
|--------------------------------------------------------------------------
*/
$rooms_data = [];
$sql = "
    SELECT 
        r.id AS room_id, 
        r.room_number, 
        r.capacity,
        r.representative_id,
        r.created_by_role,
        d.name AS dorm_name, 
        d.gender AS dorm_gender,
        COUNT(b.id) AS total_beds,
        SUM(CASE WHEN (b.status = 'occupied' OR (b.student_id IS NOT NULL AND b.student_id > 0)) THEN 1 ELSE 0 END) AS occupied_beds
    FROM dormitory_rooms r
    JOIN dormitories d ON d.id = r.dormitory_id
    LEFT JOIN dormitory_beds b ON b.room_id = r.id
    WHERE d.school_id = ? AND d.gender = ? AND LOWER(TRIM(COALESCE(r.created_by_role, ''))) = ?
    GROUP BY r.id
    ORDER BY d.name ASC, r.room_number ASC
";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "iss", $school_id, $dorm_gender, $creator_role);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $row['room_id'] = (int)$row['room_id'];
        $row['capacity'] = (int)$row['capacity'];
        $row['representative_id'] = (int)($row['representative_id'] ?? 0);
        $row['total_beds'] = (int)$row['total_beds'];
        $row['occupied_beds'] = (int)$row['occupied_beds'];
        $repObj = ($row['representative_id'] > 0 && isset($studentById[$row['representative_id']])) ? $studentById[$row['representative_id']] : null;
        $row['rep_name'] = $repObj ? $repObj['sname'] : 'None';

        $roomBeds = [];
        $rbQ = mysqli_prepare($conn, "SELECT bed_number, student_id FROM dormitory_beds WHERE room_id = ? ORDER BY CAST(bed_number AS UNSIGNED) ASC, bed_number ASC, id ASC");
        if ($rbQ) {
            mysqli_stmt_bind_param($rbQ, "i", $row['room_id']);
            mysqli_stmt_execute($rbQ);
            $rbR = mysqli_stmt_get_result($rbQ);
            while ($rbRow = mysqli_fetch_assoc($rbR)) {
                $sidB = (int)($rbRow['student_id'] ?? 0);
                $stB = ($sidB > 0 && isset($studentById[$sidB])) ? $studentById[$sidB] : null;
                $roomBeds[] = [
                    'bed_number'   => (string)$rbRow['bed_number'],
                    'student_name' => $stB ? $stB['sname'] : 'Empty',
                    'student_code' => $stB ? $stB['scode'] : '',
                    'assigned'     => (bool)$stB
                ];
            }
            mysqli_stmt_close($rbQ);
        }
        $row['beds'] = $roomBeds;
        $rooms_data[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Count unassigned female students across school
$assignedStudentIds = [];
$aQ = mysqli_prepare($conn, "SELECT DISTINCT b.student_id
                      FROM dormitory_beds b
                      JOIN dormitory_rooms r ON r.id = b.room_id
                      JOIN dormitories d ON d.id = r.dormitory_id
                      WHERE d.school_id = ? AND d.gender = ? AND b.student_id IS NOT NULL AND b.student_id > 0");
if ($aQ) {
    mysqli_stmt_bind_param($aQ, "is", $school_id, $dorm_gender);
    mysqli_stmt_execute($aQ);
    $aR = mysqli_stmt_get_result($aQ);
    while ($aRow = mysqli_fetch_assoc($aR)) {
        $assignedStudentIds[(int)$aRow['student_id']] = true;
    }
    mysqli_stmt_close($aQ);
}
$unassigned_girls_count = 0;
foreach ($students_list as $st) {
    if (!isset($assignedStudentIds[(int)$st['id']])) {
        $unassigned_girls_count++;
    }
}

$total_rooms = count($rooms_data);
$total_capacity = 0;
$total_occupied = 0;

foreach ($rooms_data as $r) {
    $total_capacity += (int)$r['total_beds'];
    $total_occupied += (int)$r['occupied_beds'];
}
$total_empty = max(0, $total_capacity - $total_occupied);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dormitory Management (Matron) | EducBridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe;
            --success:#10b981; --success-light:rgba(16,185,129,0.1);
            --warning:#f59e0b; --warning-light:rgba(245,158,11,0.12);
            --danger:#ef4444; --danger-light:rgba(239,68,68,0.12);
            --purple:#7c3aed; --purple-light:rgba(124,58,237,0.12);
            --bg-alt:#f1f5f9;
            --sidebar-bg:#fff; --sidebar-active:rgba(37,99,235,0.10); --sidebar-hover:rgba(15,23,42,0.04);
            --sidebar-text:#475569; --sidebar-text-active:#0f172a; --sidebar-border:#e2e8f0; --sidebar-title:#94a3b8;
            --bg-body:#f8fafc; --bg-card:#fff; --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b;
            --border-color:#e2e8f0; --shadow-sm:0 1px 3px rgba(0,0,0,0.06); --shadow-md:0 4px 12px rgba(0,0,0,0.07);
        }
        [data-theme="dark"]{
            --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f;
            --success:#34d399; --warning:#fbbf24; --danger:#f87171; --purple:#a78bfa;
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 14px; padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: var(--shadow-sm); }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-icon.green { background: var(--success-light); color: var(--success); }
        .stat-icon.orange { background: var(--warning-light); color: var(--warning); }
        .stat-info h3 { font-family: 'Poppins', sans-serif; font-size: 24px; font-weight: 700; line-height: 1.2; }
        .stat-info p { font-size: 13px; color: var(--text-muted); font-weight: 500; }
        .header-action { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 16px; }
        .header-action h2 { font-family:'Poppins',sans-serif; font-size: 22px; font-weight: 700; display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .role-tag { font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 50px; background: rgba(236,72,153,0.12); color: #ec4899; }
        .btn-group { display: flex; gap: 12px; flex-wrap: wrap; }
        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:10px 18px; border-radius:10px; font-family:inherit; font-size:13.5px; font-weight:600; cursor:pointer; text-decoration:none; transition:all .2s; border:none; }
        .btn-primary { background:var(--primary); color:#fff; box-shadow:0 4px 12px rgba(37,99,235,0.25); }
        .btn-primary:hover { background:var(--primary-dark); }
        .btn-outline { background:var(--bg-card); border:1.5px solid var(--border-color); color:var(--text-secondary); }
        .btn-outline:hover { border-color:var(--primary); color:var(--primary); background:var(--primary-light); }
        .btn-warning-link { background:var(--warning-light); color:#b45309; border:1px solid rgba(245,158,11,0.35); }
        [data-theme="dark"] .btn-warning-link { color:var(--warning); }

        .alert{padding:14px 18px;border-radius:12px;font-size:14px;font-weight:500;margin-bottom:18px;display:flex;align-items:center;gap:10px;}
        .alert.success{background:var(--success-light);color:var(--success);border:1px solid rgba(16,185,129,0.3);}
        .alert.error{background:var(--danger-light);color:var(--danger);border:1px solid rgba(239,68,68,0.3);}

        .list-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; box-shadow: var(--shadow-sm); overflow: visible; }
        .table-responsive { width: 100%; overflow-x: auto; overflow-y: visible; }
        table.rooms-table { width: 100%; border-collapse: collapse; min-width: 780px; }
        table.rooms-table th { background: var(--bg-alt); color: var(--text-secondary); font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; padding: 14px 16px; text-align: left; border-bottom: 1px solid var(--border-color); }
        table.rooms-table td { padding: 14px 16px; border-bottom: 1px solid var(--border-color); vertical-align: middle; font-size: 13.5px; }
        table.rooms-table tr:last-child td { border-bottom: none; }
        table.rooms-table tbody tr:hover { background: var(--bg-alt); }

        .pill-count { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 50px; font-size: 12px; font-weight: 700; text-decoration: none; transition: transform .15s; }
        .pill-count:hover { transform: translateY(-1px); }
        .pill-count.cap { background: var(--primary-light); color: var(--primary); }
        .pill-count.occ { background: var(--danger-light); color: var(--danger); }
        .pill-count.emp { background: var(--success-light); color: var(--success); }

        .dots-btn {
            width: 36px; height: 36px; border-radius: 9px;
            border: 1.5px solid var(--border-color);
            background: var(--bg-card); color: var(--text-primary);
            display: inline-flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 15px; transition: all 0.15s;
        }
        .dots-btn:hover, .dots-btn.active { background: var(--primary-light); border-color: var(--primary); color: var(--primary); }

        .floating-dots-menu {
            position: fixed;
            min-width: 180px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-md);
            padding: 6px;
            z-index: 500;
            display: none;
        }
        .floating-dots-menu.open { display: block; }
        .dots-menu-item {
            width: 100%;
            display: flex; align-items: center; gap: 9px;
            padding: 9px 12px; border-radius: 8px;
            border: none; background: transparent;
            color: var(--text-primary); font-family: inherit;
            font-size: 13px; font-weight: 600; text-decoration: none;
            cursor: pointer; text-align: left;
        }
        .dots-menu-item:hover { background: var(--bg-alt); }
        .dots-menu-item i.view-ic { color: var(--primary); }
        .dots-menu-item i.edit-ic { color: var(--warning); }
        .dots-menu-item i.print-ic { color: var(--success); }
        .dots-menu-item.del-item { color: var(--danger); }
        .dots-menu-item.del-item:hover { background: var(--danger-light); }

        .modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.55); z-index: 600; align-items: center; justify-content: center; padding: 16px; }
        .modal-backdrop.open { display: flex; }
        .modal-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; width: 100%; max-width: 480px; box-shadow: var(--shadow-md); }
        .modal-card h3 { font-family: 'Poppins', sans-serif; font-size: 18px; font-weight: 700; margin-bottom: 6px; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--text-secondary); }
        .form-group input, .form-group select { width: 100%; padding: 10px 12px; border-radius: 9px; border: 1.5px solid var(--border-color); background: var(--bg-body); color: var(--text-primary); font-family: inherit; font-size: 13.5px; }

        .empty-state { text-align: center; padding: 60px 20px; background: var(--bg-card); border: 1px dashed var(--border-color); border-radius: 16px; }
        .empty-state i { font-size: 48px; color: var(--text-muted); opacity: 0.4; margin-bottom: 16px; }
        .empty-state h3 { font-family: 'Poppins', sans-serif; font-size: 18px; margin-bottom: 8px; }
        .empty-state p { color: var(--text-muted); font-size: 14px; margin-bottom: 20px; }
        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}.stats-grid{grid-template-columns:1fr;}}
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
            <a href="acc-matron-dormitory.php?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div><div class="page-title">Dormitory Management</div><div class="page-subtitle"><?= htmlspecialchars($school_name); ?> &bull; Matron Side</div></div>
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

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-door-open"></i></div>
                    <div class="stat-info"><h3><?= (int)$total_rooms; ?></h3><p>My Girls Rooms</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-bed"></i></div>
                    <div class="stat-info"><h3><?= (int)$total_capacity; ?></h3><p>Total Beds</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-user-check"></i></div>
                    <div class="stat-info"><h3><?= (int)$total_occupied; ?></h3><p>Occupied Beds</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:var(--purple-light); color:var(--purple);"><i class="fas fa-bed-pulse"></i></div>
                    <div class="stat-info"><h3><?= (int)$total_empty; ?></h3><p>Unoccupied Beds</p></div>
                </div>
            </div>

            <div class="header-action">
                <h2>
                    <i class="fas fa-building"></i> Matron Rooms List
                    <span class="role-tag"><i class="fas fa-venus"></i> Created by Matron</span>
                </h2>
                <div class="btn-group">
                    <a href="acc-matron-assign-bed.php" class="btn btn-warning-link">
                        <i class="fas fa-user-clock"></i> Unassigned Girls: <?= (int)$unassigned_girls_count; ?> (Assign)
                    </a>
                    <a href="acc-matron-add-room.php" class="btn btn-outline"><i class="fas fa-plus"></i> Register Room</a>
                    <a href="acc-matron-assign-bed.php" class="btn btn-primary"><i class="fas fa-user-plus"></i> Assign Student to Bed</a>
                </div>
            </div>

            <?php if (empty($rooms_data)): ?>
                <div class="empty-state">
                    <i class="fas fa-building"></i>
                    <h3>No Matron Rooms Registered Yet</h3>
                    <p>Register a girls dormitory room on the Matron side to manage its beds and students.</p>
                    <a href="acc-matron-add-room.php" class="btn btn-primary"><i class="fas fa-plus"></i> Register First Matron Room</a>
                </div>
            <?php else: ?>
                <div class="list-card">
                    <div class="table-responsive">
                        <table class="rooms-table">
                            <thead>
                                <tr>
                                    <th>Room Name</th>
                                    <th>Capacity</th>
                                    <th>Representative</th>
                                    <th>Assigned</th>
                                    <th>Unassigned</th>
                                    <th style="width:70px;text-align:right;">Menu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rooms_data as $r): 
                                    $unocc = max(0, (int)$r['total_beds'] - (int)$r['occupied_beds']);
                                ?>
                                    <tr>
                                        <td>
                                            <strong>Room <?= htmlspecialchars($r['room_number']); ?></strong>
                                            <div style="font-size:11.5px;color:var(--text-muted);"><?= htmlspecialchars($r['dorm_name']); ?></div>
                                        </td>
                                        <td><span class="pill-count cap"><i class="fas fa-bed"></i> <?= (int)$r['capacity']; ?></span></td>
                                        <td><?= htmlspecialchars($r['rep_name']); ?></td>
                                        <td>
                                            <a href="acc-matron-room-view.php?id=<?= (int)$r['room_id']; ?>" class="pill-count occ" title="View room & assigned students">
                                                <?= (int)$r['occupied_beds']; ?>
                                            </a>
                                        </td>
                                        <td>
                                            <a href="acc-matron-assign-bed.php?room_id=<?= (int)$r['room_id']; ?>" class="pill-count emp" title="Assign unassigned students to beds">
                                                <?= (int)$unocc; ?>
                                            </a>
                                        </td>
                                        <td style="text-align:right;">
                                            <button type="button" class="dots-btn" onclick="openDotsMenu(event, <?= (int)$r['room_id']; ?>)" title="Room actions">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- FLOATING THREE-DOTS ACTION MENU -->
<div class="floating-dots-menu" id="floatingDotsMenu">
    <a href="#" id="dotsViewLink" class="dots-menu-item"><i class="fas fa-eye view-ic"></i> View</a>
    <button type="button" id="dotsEditBtn" class="dots-menu-item"><i class="fas fa-pen edit-ic"></i> Edit</button>
    <button type="button" id="dotsPrintBtn" class="dots-menu-item"><i class="fas fa-print print-ic"></i> Print</button>
    <button type="button" id="dotsDeleteBtn" class="dots-menu-item del-item"><i class="fas fa-trash"></i> Delete</button>
</div>

<!-- EDIT ROOM MODAL -->
<div class="modal-backdrop" id="editRoomModal">
    <div class="modal-card">
        <h3><i class="fas fa-pen" style="color:var(--primary);"></i> Edit Room</h3>
        <p style="font-size:12.5px;color:var(--text-muted);margin-bottom:14px;">
            Increasing capacity adds empty beds; decreasing capacity removes excess beds and unassigns students on those beds.
        </p>
        <form method="POST" action="acc-matron-dormitory.php" id="editRoomForm" onsubmit="return validateEditRepresentative()">
            <input type="hidden" name="action" value="edit_room">
            <input type="hidden" name="room_id" id="editRoomId" value="0">

            <div class="form-group">
                <label>Room Name / Number</label>
                <input type="text" name="room_number" id="editRoomNumber" required>
            </div>

            <div class="form-group">
                <label>Capacity (Number of Beds)</label>
                <input type="number" name="capacity" id="editRoomCapacity" min="1" max="200" required>
            </div>

            <div class="form-group">
                <label>Room Representative (Girls)</label>
                <select name="representative_id" id="editRepresentativeSelect">
                    <option value="0">-- No Representative --</option>
                    <?php foreach ($students_list as $st): ?>
                        <option value="<?= (int)$st['id']; ?>">
                            <?= htmlspecialchars($st['sname']); ?><?= $st['scode'] !== '' ? ' (' . htmlspecialchars($st['scode']) . ')' : ''; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px;">
                <button type="button" class="btn btn-outline" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- HIDDEN DELETE FORM -->
<form method="POST" action="acc-matron-dormitory.php" id="deleteRoomForm" style="display:none;">
    <input type="hidden" name="action" value="delete_room">
    <input type="hidden" name="room_id" id="deleteRoomId" value="0">
</form>

<script>
    const html = document.documentElement, toggle = document.getElementById('themeToggle');
    html.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light');
    toggle.addEventListener('click', () => { const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light'; html.setAttribute('data-theme', next); localStorage.setItem('educbridge-theme', next); toggle.querySelector('i').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon'; });
    if(html.getAttribute('data-theme') === 'dark') toggle.querySelector('i').className = 'fas fa-sun';
    const ham = document.getElementById('hamburger'), sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });

    const SCHOOL_TITLE = <?= json_encode($school_name, JSON_UNESCAPED_UNICODE); ?>;
    const ROOMS_LIST = <?= json_encode($rooms_data, JSON_UNESCAPED_UNICODE); ?>;
    const ROOMS_MAP = {};
    ROOMS_LIST.forEach(r => { ROOMS_MAP[Number(r.room_id)] = r; });

    let activeDotsRoomId = 0;
    let activeDotsBtn = null;
    const menuEl = document.getElementById('floatingDotsMenu');

    function openDotsMenu(ev, roomId) {
        ev.stopPropagation();
        const btn = ev.currentTarget;
        if (activeDotsRoomId === Number(roomId) && menuEl.classList.contains('open')) {
            closeDotsMenu();
            return;
        }
        closeDotsMenu();
        activeDotsRoomId = Number(roomId);
        activeDotsBtn = btn;
        btn.classList.add('active');

        document.getElementById('dotsViewLink').href = 'acc-matron-room-view.php?id=' + encodeURIComponent(roomId);
        document.getElementById('dotsEditBtn').onclick = () => { closeDotsMenu(); openEditModal(roomId); };
        document.getElementById('dotsPrintBtn').onclick = () => { closeDotsMenu(); printRoomAssignments(roomId); };
        document.getElementById('dotsDeleteBtn').onclick = () => { closeDotsMenu(); confirmDeleteRoom(roomId); };

        const rect = btn.getBoundingClientRect();
        menuEl.classList.add('open');
        const menuW = menuEl.offsetWidth || 180;
        let leftPos = rect.right - menuW;
        if (leftPos < 10) leftPos = 10;
        let topPos = rect.bottom + 6;
        if (topPos + 165 > window.innerHeight) topPos = Math.max(10, rect.top - 160);

        menuEl.style.left = leftPos + 'px';
        menuEl.style.top = topPos + 'px';
    }

    function closeDotsMenu() {
        menuEl.classList.remove('open');
        if (activeDotsBtn) activeDotsBtn.classList.remove('active');
        activeDotsBtn = null;
        activeDotsRoomId = 0;
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#floatingDotsMenu') && !e.target.closest('.dots-btn')) {
            closeDotsMenu();
        }
    });
    window.addEventListener('scroll', closeDotsMenu, true);

    function printRoomAssignments(roomId) {
        const rm = ROOMS_MAP[Number(roomId)];
        if (!rm) return;
        const beds = Array.isArray(rm.beds) ? rm.beds : [];
        const rowsHtml = beds.length
            ? beds.map(b => `
                <tr>
                    <td>Bed ${escapeHtml(b.bed_number)}</td>
                    <td>${escapeHtml(b.student_name)}</td>
                    <td>${escapeHtml(b.student_code || '-')}</td>
                    <td>${b.assigned ? 'Assigned' : 'Empty'}</td>
                </tr>
            `).join('')
            : `<tr><td colspan="4">No beds registered in this room.</td></tr>`;

        const win = window.open('', '_blank', 'width=820,height=650');
        if (!win) return;
        win.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Room ${escapeHtml(rm.room_number)} - Bed Assignments</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 24px; color: #0f172a; }
                    h2 { margin: 0 0 4px; }
                    .meta { color: #475569; font-size: 13px; margin-bottom: 16px; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { border: 1px solid #cbd5e1; padding: 9px 12px; text-align: left; font-size: 13px; }
                    th { background: #f1f5f9; }
                </style>
            </head>
            <body>
                <h2>${escapeHtml(SCHOOL_TITLE)} — Room ${escapeHtml(rm.room_number)}</h2>
                <div class="meta">Dormitory: ${escapeHtml(rm.dorm_name)} &bull; Representative: ${escapeHtml(rm.rep_name)} &bull; Total Beds: ${beds.length}</div>
                <table>
                    <thead>
                        <tr>
                            <th>Bed</th>
                            <th>Student</th>
                            <th>Code</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
                <script>window.onload = function(){ window.print(); };<\/script>
            </body>
            </html>
        `);
        win.document.close();
    }

    function openEditModal(roomId) {
        const rm = ROOMS_MAP[Number(roomId)];
        if (!rm) return;
        document.getElementById('editRoomId').value = String(rm.room_id);
        document.getElementById('editRoomNumber').value = rm.room_number || '';
        document.getElementById('editRoomCapacity').value = String(rm.capacity || 1);
        document.getElementById('editRepresentativeSelect').value = String(rm.representative_id || 0);
        document.getElementById('editRoomModal').classList.add('open');
    }

    function closeEditModal() {
        document.getElementById('editRoomModal').classList.remove('open');
    }

    function validateEditRepresentative() {
        const roomId = Number(document.getElementById('editRoomId').value || 0);
        const rm = ROOMS_MAP[roomId];
        const prevRepId = rm ? Number(rm.representative_id || 0) : 0;
        const newRepId = Number(document.getElementById('editRepresentativeSelect').value || 0);

        if (prevRepId > 0 && newRepId !== prevRepId) {
            const leadsOtherRoom = ROOMS_LIST.some(r => Number(r.room_id) !== roomId && Number(r.representative_id || 0) === prevRepId);
            if (!leadsOtherRoom) {
                const msg = newRepId === 0
                    ? 'This representative does not lead any other room. Do you want to leave this room with NO leader?'
                    : 'This previous representative does not lead any other room. Do you want to leave this room with NO previous leader and assign the new representative?';
                if (!confirm(msg)) {
                    return false;
                }
            }
        }
        return true;
    }

    function confirmDeleteRoom(roomId) {
        const rm = ROOMS_MAP[Number(roomId)];
        const label = rm ? ('Room ' + rm.room_number) : 'this room';
        if (!confirm('Delete ' + label + '? All beds in this room will be deleted and all students in them will become unassigned.')) {
            return;
        }
        document.getElementById('deleteRoomId').value = String(roomId);
        document.getElementById('deleteRoomForm').submit();
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
</script>
</body>
</html>