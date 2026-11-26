<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['school_id']) || empty($_SESSION['school_verified'])) {
    header("Location: school-login.php");
    exit;
}

$school_id    = (int) $_SESSION['school_id'];
$school_name  = $_SESSION['school_name']  ?? 'School';
$school_admin = $_SESSION['school_admin'] ?? 'Administrator';

// Initials
$initials = "";
foreach (explode(" ", trim($school_admin)) as $part) {
    if ($part !== "") {
        $initials .= strtoupper($part[0]);
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === "") $initials = "S";
$short_school = mb_strimwidth($school_name, 0, 24, '…');

/*
|--------------------------------------------------------------------------
| SAFE MIGRATION HELPERS
|--------------------------------------------------------------------------
*/
function ensure_column($conn, $table, $column, $definition) {
    $t = mysqli_real_escape_string($conn, $table);
    $c = mysqli_real_escape_string($conn, $column);
    $tbl = @mysqli_query($conn, "SHOW TABLES LIKE '{$t}'");
    if (!$tbl || mysqli_num_rows($tbl) === 0) return;
    $col = @mysqli_query($conn, "SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    if ($col && mysqli_num_rows($col) > 0) return;
    try { mysqli_query($conn, "ALTER TABLE `{$t}` ADD COLUMN `{$column}` {$definition}"); }
    catch (Throwable $e) { /* ignore */ }
}

// Ensure BOTH teacher columns exist — the app uses class_teacher_id
ensure_column($conn, 'classes', 'teacher_id',       "INT DEFAULT NULL AFTER capacity");
ensure_column($conn, 'classes', 'class_teacher_id', "INT DEFAULT NULL AFTER room");
ensure_column($conn, 'classes', 'year_of_study',    "VARCHAR(60) DEFAULT NULL AFTER level");
ensure_column($conn, 'classes', 'academic_year',    "VARCHAR(20) DEFAULT NULL AFTER year_of_study");
ensure_column($conn, 'classes', 'section',          "VARCHAR(20) DEFAULT NULL AFTER academic_year");

/*
|--------------------------------------------------------------------------
| LOAD CLASS (school-scoped)
|--------------------------------------------------------------------------
*/
$class_id = (int)($_GET['id'] ?? 0);
if ($class_id <= 0) {
    header("Location: school-classes.php?error=" . urlencode("Invalid class."));
    exit;
}

$class = null;
$cstmt = mysqli_prepare($conn, "
    SELECT id, class_name, level, year_of_study, academic_year, section,
           capacity, teacher_id, class_teacher_id, status
    FROM classes
    WHERE id = ? AND school_id = ?
    LIMIT 1
");
if ($cstmt) {
    mysqli_stmt_bind_param($cstmt, "ii", $class_id, $school_id);
    mysqli_stmt_execute($cstmt);
    $cres = mysqli_stmt_get_result($cstmt);
    $class = $cres ? mysqli_fetch_assoc($cres) : null;
    mysqli_stmt_close($cstmt);
}

if (!$class) {
    header("Location: school-classes.php?error=" . urlencode("Class not found."));
    exit;
}

// The "real" teacher id (prefer class_teacher_id, which the list page uses)
$real_teacher_id = (int)($class['class_teacher_id'] ?? 0);
if ($real_teacher_id <= 0) $real_teacher_id = (int)($class['teacher_id'] ?? 0);

/*
|--------------------------------------------------------------------------
| TEACHERS ELIGIBLE FOR THIS CLASS'S LEVEL
|--------------------------------------------------------------------------
| `teachers.teaching_level` is a comma-separated list, e.g. "O_Level,A_Level".
| We match any teacher whose list contains the class's level.
*/
$teachers = [];
$tstmt = mysqli_prepare($conn, "
    SELECT id, name, email, phone, subject, teaching_level, diploma, sex, status
    FROM teachers
    WHERE school_id = ?
      AND status = 'active'
      AND FIND_IN_SET(?, teaching_level) > 0
    ORDER BY name ASC
");
if ($tstmt) {
    mysqli_stmt_bind_param($tstmt, "is", $school_id, $class['level']);
    mysqli_stmt_execute($tstmt);
    $tres = mysqli_stmt_get_result($tstmt);
    while ($row = mysqli_fetch_assoc($tres)) $teachers[] = $row;
    mysqli_stmt_close($tstmt);
}

/*
|--------------------------------------------------------------------------
| CURRENT ASSIGNED TEACHER (if any)
|--------------------------------------------------------------------------
*/
$current_teacher = null;
if ($real_teacher_id > 0) {
    $cur = mysqli_prepare($conn, "SELECT id, name, email, phone, subject, teaching_level, diploma, sex FROM teachers WHERE id = ? AND school_id = ? LIMIT 1");
    if ($cur) {
        mysqli_stmt_bind_param($cur, "ii", $real_teacher_id, $school_id);
        mysqli_stmt_execute($cur);
        $r = mysqli_stmt_get_result($cur);
        $current_teacher = $r ? mysqli_fetch_assoc($r) : null;
        mysqli_stmt_close($cur);
    }
}

/*
|--------------------------------------------------------------------------
| HANDLE SUBMIT
|--------------------------------------------------------------------------
*/
$message = ""; $message_type = "";
if (isset($_GET['assigned'])) {
    $message = "Teacher assigned successfully.";
    $message_type = "success";
} elseif (isset($_GET['unassigned'])) {
    $message = "Teacher unassigned from this class.";
    $message_type = "success";
} elseif (isset($_GET['error'])) {
    $message = urldecode($_GET['error']);
    $message_type = "error";
}

$selected_teacher_id = $real_teacher_id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = $_POST['teacher_id'] ?? '';
    $errors = [];

    if ($raw === '') {
        // Unassign
        $new_teacher_id = null;
    } else {
        if (!ctype_digit((string)$raw)) {
            $errors[] = "Invalid teacher selection.";
        } else {
            $new_teacher_id = (int)$raw;
            // Verify the teacher belongs to this school AND can teach this level
            $chk = mysqli_prepare($conn, "
                SELECT id FROM teachers
                WHERE id = ? AND school_id = ? AND status = 'active'
                  AND FIND_IN_SET(?, teaching_level) > 0
                LIMIT 1
            ");
            if ($chk) {
                mysqli_stmt_bind_param($chk, "iis", $new_teacher_id, $school_id, $class['level']);
                mysqli_stmt_execute($chk);
                $r = mysqli_stmt_get_result($chk);
                if (!$r || mysqli_num_rows($r) === 0) {
                    $errors[] = "That teacher cannot be assigned to this class (wrong level or not active).";
                }
                mysqli_stmt_close($chk);
            } else {
                $errors[] = "Database error while validating teacher.";
            }
        }
    }

    if (empty($errors)) {
        // IMPORTANT: write to BOTH columns so class-list and class-view agree
        $upd = mysqli_prepare($conn, "UPDATE classes SET class_teacher_id = ?, teacher_id = ? WHERE id = ? AND school_id = ?");
        if ($upd) {
            mysqli_stmt_bind_param($upd, "iiii", $new_teacher_id, $new_teacher_id, $class_id, $school_id);
            if (mysqli_stmt_execute($upd)) {
                mysqli_stmt_close($upd);
                header("Location: school-class-assign-teacher.php?id={$class_id}&" . ($new_teacher_id ? 'assigned=1' : 'unassigned=1'));
                exit;
            } else {
                $errors[] = "Could not save assignment: " . mysqli_error($conn);
                mysqli_stmt_close($upd);
            }
        } else {
            $errors[] = "Database error: " . mysqli_error($conn);
        }
    }

    if (!empty($errors)) {
        $message = implode(" ", $errors);
        $message_type = "error";
        $selected_teacher_id = is_null($new_teacher_id) ? 0 : (int)$new_teacher_id;
    }
}

$level_label = $class['level'] === 'O_Level' ? "O' Level"
             : ($class['level'] === 'A_Level' ? "A' Level" : $class['level']);
$full_class_label = $class['class_name'];
if (!empty($class['section'])) $full_class_label .= ' ' . $class['section'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Teacher · <?= htmlspecialchars($full_class_label); ?> | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb; --primary-dark: #1d4ed8; --primary-light: #dbeafe;
            --success: #10b981; --success-light: rgba(16,185,129,0.1);
            --warning: #f59e0b; --warning-light: rgba(245,158,11,0.12);
            --danger: #ef4444; --danger-light: rgba(239,68,68,0.1);
            --sidebar-bg: #ffffff; --sidebar-hover: rgba(37,99,235,0.06);
            --sidebar-active: rgba(37,99,235,0.10); --sidebar-text: #475569;
            --sidebar-text-active: #0f172a; --sidebar-border: #e2e8f0; --sidebar-title: #94a3b8;
            --bg-body: #f8fafc; --bg-card: #ffffff; --bg-alt: #f1f5f9;
            --text-primary: #0f172a; --text-secondary: #475569; --text-muted: #64748b;
            --border-color: #e2e8f0;
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.08);
            --shadow-sidebar: 0 0 30px rgba(0,0,0,0.05);
            --transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
        }
        [data-theme="dark"] {
            --primary: #3b82f6; --primary-dark: #2563eb; --primary-light: #1e3a5f;
            --success: #34d399; --success-light: rgba(16,185,129,0.15);
            --warning: #fbbf24; --warning-light: rgba(245,158,11,0.18);
            --danger: #f87171; --danger-light: rgba(239,68,68,0.15);
            --sidebar-bg: #0f172a; --sidebar-hover: rgba(255,255,255,0.06);
            --sidebar-active: rgba(59,130,246,0.18); --sidebar-text: #cbd5e1;
            --sidebar-text-active: #ffffff; --sidebar-border: rgba(255,255,255,0.08); --sidebar-title: #94a3b8;
            --bg-body: #0b1120; --bg-card: #1e293b; --bg-alt: #1a2332;
            --text-primary: #f1f5f9; --text-secondary: #cbd5e1; --text-muted: #94a3b8;
            --border-color: #334155;
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.5);
            --shadow-sidebar: 0 0 30px rgba(0,0,0,0.4);
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        html, body { min-height: 100vh; }
        body { font-family:'Inter',sans-serif; background:var(--bg-body); color:var(--text-primary); transition:background 0.4s ease, color 0.4s ease; overflow-x:hidden; }
        .layout { display:flex; min-height:100vh; }

        .sidebar { width:260px; background:var(--sidebar-bg); color:var(--sidebar-text); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; transition:background 0.4s ease, color 0.4s ease, transform 0.3s ease, border-color 0.4s ease; border-right:1px solid var(--sidebar-border); box-shadow:var(--shadow-sidebar); }
        .sidebar-header { padding:22px 22px 18px; border-bottom:1px solid var(--sidebar-border); display:flex; align-items:center; gap:12px; }
        .sidebar-header img { width:42px; height:42px; object-fit:contain; border-radius:50%; border:2px solid var(--sidebar-border); padding:2px; background:#fff; }
        .sidebar-brand { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:var(--text-primary); line-height:1.2; }
        .sidebar-brand span { color:var(--primary); }
        .sidebar-brand small { display:block; font-size:11px; font-weight:500; color:var(--text-muted); letter-spacing:0.4px; margin-top:2px; text-transform:uppercase; }
        .sidebar-nav { flex:1; padding:18px 12px; overflow-y:auto; }
        .nav-section-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:var(--sidebar-title); padding:12px 14px 8px; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:11px 14px; color:var(--sidebar-text); text-decoration:none; font-size:14px; font-weight:500; border-radius:10px; margin-bottom:4px; transition:var(--transition); position:relative; }
        .nav-item i.nav-icon { width:20px; text-align:center; font-size:15px; color:var(--sidebar-text); transition:var(--transition); }
        .nav-item:hover { background:var(--sidebar-hover); color:var(--sidebar-text-active); }
        .nav-item:hover i.nav-icon { color:var(--primary); }
        .nav-item.active { background:var(--sidebar-active); color:var(--sidebar-text-active); }
        .nav-item.active i.nav-icon { color:var(--primary); }
        .nav-item.active::before { content:''; position:absolute; left:0; top:8px; bottom:8px; width:3px; background:var(--primary); border-radius:0 4px 4px 0; }
        .sidebar-profile { border-top:1px solid var(--sidebar-border); padding:16px 18px; display:flex; align-items:center; gap:12px; }
        .sidebar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:15px; font-weight:700; flex-shrink:0; box-shadow:0 4px 12px rgba(59,130,246,0.35); }
        .sidebar-profile-info { flex:1; min-width:0; }
        .sidebar-profile-info .p-name { font-size:13.5px; font-weight:600; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-profile-info .p-role { font-size:11.5px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-logout { width:34px; height:34px; border-radius:8px; background:var(--danger-light); color:var(--danger); display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:13px; flex-shrink:0; transition:var(--transition); }
        .sidebar-logout:hover { background:var(--danger); color:#fff; }

        .main { flex:1; margin-left:260px; min-height:100vh; display:flex; flex-direction:column; transition:margin-left 0.3s ease; }
        .topbar { background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:14px 28px; display:flex; align-items:center; justify-content:space-between; gap:16px; position:sticky; top:0; z-index:50; transition:background 0.4s ease, border-color 0.4s ease; }
        .topbar-left { display:flex; align-items:center; gap:14px; }
        .hamburger { display:none; width:40px; height:40px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-secondary); align-items:center; justify-content:center; cursor:pointer; font-size:15px; }
        .hamburger:hover { border-color:var(--primary); color:var(--primary); }
        .page-title { font-family:'Poppins',sans-serif; font-size:20px; font-weight:700; color:var(--text-primary); letter-spacing:-0.4px; }
        .page-subtitle { font-size:13px; color:var(--text-muted); margin-top:2px; }
        .topbar-actions { display:flex; align-items:center; gap:10px; }
        .topbar-btn { width:42px; height:42px; border-radius:50%; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); text-decoration:none; }
        .topbar-btn:hover { border-color:var(--primary); color:var(--primary); transform:translateY(-1px); }
        .topbar-btn.theme-btn:hover { transform:rotate(20deg); }
        .topbar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; box-shadow:0 4px 12px rgba(59,130,246,0.3); cursor:pointer; }

        .content { padding:28px; flex:1; }
        .back-link { display:inline-flex; align-items:center; gap:8px; color:var(--primary); text-decoration:none; font-size:14px; font-weight:600; margin-bottom:18px; transition:var(--transition); }
        .back-link:hover { color:var(--primary-dark); gap:11px; }

        .alert { padding:13px 16px; border-radius:10px; margin-bottom:20px; font-size:14px; display:flex; align-items:flex-start; gap:10px; line-height:1.5; }
        .alert-success { background:var(--success-light); color:#059669; border:1px solid rgba(16,185,129,0.25); }
        [data-theme="dark"] .alert-success { color:#34d399; }
        .alert-error { background:var(--danger-light); color:#dc2626; border:1px solid rgba(239,68,68,0.25); }
        [data-theme="dark"] .alert-error { color:#f87171; }

        .card { max-width:900px; margin:0 auto; background:var(--bg-card); border:1px solid var(--border-color); border-radius:20px; box-shadow:var(--shadow-lg); overflow:hidden; }
        .card-head { padding:26px 30px; border-bottom:1px solid var(--border-color); background:linear-gradient(135deg, rgba(37,99,235,0.06), rgba(124,58,237,0.04)); }
        .card-head h2 { font-family:'Poppins',sans-serif; font-size:22px; font-weight:700; display:flex; align-items:center; gap:10px; margin-bottom:6px; }
        .card-head h2 i { color:var(--primary); }
        .card-head p { font-size:14px; color:var(--text-muted); }
        .card-body { padding:28px 30px; }

        .section-title { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.7px; color:var(--text-muted); margin:4px 0 14px; padding-bottom:8px; border-bottom:1px dashed var(--border-color); display:flex; align-items:center; gap:8px; }
        .section-title i { color:var(--primary); font-size:12px; }

        .class-summary {
            display:flex; align-items:center; gap:16px; flex-wrap:wrap;
            padding:16px 18px;
            background:var(--bg-alt);
            border:1px solid var(--border-color);
            border-radius:14px;
            margin-bottom:22px;
        }
        .class-summary .cs-avatar {
            width:52px; height:52px; border-radius:14px;
            background:linear-gradient(135deg,#2563eb,#7c3aed); color:#fff;
            display:flex; align-items:center; justify-content:center;
            font-family:'Poppins',sans-serif; font-size:20px; font-weight:800;
            box-shadow:0 8px 20px rgba(37,99,235,0.30); flex-shrink:0;
        }
        .class-summary .cs-info { flex:1; min-width:0; }
        .class-summary .cs-info .cs-label { font-size:11px; text-transform:uppercase; letter-spacing:0.7px; color:var(--text-muted); font-weight:700; }
        .class-summary .cs-info .cs-name { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:var(--text-primary); margin-top:2px; }
        .class-summary .cs-info .cs-meta { font-size:12.5px; color:var(--text-muted); margin-top:3px; display:flex; gap:10px; flex-wrap:wrap; }

        .pill { display:inline-block; padding:3px 10px; border-radius:50px; font-size:11.5px; font-weight:700; letter-spacing:0.3px; line-height:1.5; }
        .pill.blue   { background: rgba(37,99,235,0.12);  color: #2563eb; }
        .pill.green  { background: rgba(16,185,129,0.12); color: #059669; }
        .pill.orange { background: rgba(245,158,11,0.15); color: #b45309; }
        .pill.purple { background: rgba(124,58,237,0.12); color: #7c3aed; }
        .pill.gray   { background: rgba(100,116,139,0.14);color: #475569; }
        .pill.red    { background: rgba(239,68,68,0.12);  color: #dc2626; }
        .pill.pink   { background: rgba(236,72,153,0.12); color: #db2777; }
        [data-theme="dark"] .pill.blue   { color: #93c5fd; }
        [data-theme="dark"] .pill.green  { color: #34d399; }
        [data-theme="dark"] .pill.orange { color: #fbbf24; }
        [data-theme="dark"] .pill.purple { color: #a78bfa; }
        [data-theme="dark"] .pill.gray   { color: #cbd5e1; }
        [data-theme="dark"] .pill.red    { color: #f87171; }
        [data-theme="dark"] .pill.pink   { color: #f9a8d4; }

        .current-teacher {
            display:flex; align-items:center; gap:16px;
            padding:18px 20px;
            border:1px solid var(--border-color);
            border-radius:14px;
            margin-bottom:22px;
        }
        .current-teacher.assigned { border-left:5px solid var(--success); background:linear-gradient(135deg, rgba(16,185,129,0.05), rgba(16,185,129,0.02)); }
        .current-teacher.unassigned { border-left:5px solid var(--warning); background:linear-gradient(135deg, rgba(245,158,11,0.05), rgba(245,158,11,0.02)); }
        .current-teacher .ct-avatar {
            width:54px; height:54px; border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:#fff; flex-shrink:0;
        }
        .current-teacher .ct-avatar.assigned   { background:linear-gradient(135deg,#10b981,#34d399); box-shadow:0 8px 20px rgba(16,185,129,0.3); }
        .current-teacher .ct-avatar.unassigned { background:linear-gradient(135deg,#f59e0b,#fbbf24); box-shadow:0 8px 20px rgba(245,158,11,0.3); }
        .current-teacher .ct-info { flex:1; min-width:0; }
        .current-teacher .ct-info .ct-label { font-size:11px; text-transform:uppercase; letter-spacing:0.7px; color:var(--text-muted); font-weight:700; }
        .current-teacher .ct-info .ct-name { font-family:'Poppins',sans-serif; font-size:17px; font-weight:700; color:var(--text-primary); margin-top:2px; }
        .current-teacher .ct-info .ct-meta { font-size:12.5px; color:var(--text-muted); margin-top:3px; display:flex; gap:12px; flex-wrap:wrap; }
        .current-teacher .ct-info .ct-meta i { color:var(--primary); margin-right:4px; }

        .teachers-table-wrap {
            border:1px solid var(--border-color);
            border-radius:14px;
            overflow:hidden;
            margin-bottom:22px;
        }
        .teachers-table-scroll { max-height:420px; overflow-y:auto; }
        table.teachers-table { width:100%; border-collapse:collapse; }
        table.teachers-table thead th {
            position:sticky; top:0;
            background:var(--bg-alt);
            text-align:left;
            font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:0.6px;
            color:var(--text-muted);
            padding:12px 16px;
            border-bottom:1px solid var(--border-color);
            white-space:nowrap;
            z-index:1;
        }
        table.teachers-table tbody td {
            padding:12px 16px;
            font-size:13.5px;
            color:var(--text-primary);
            border-bottom:1px solid var(--border-color);
            vertical-align:middle;
        }
        table.teachers-table tbody tr:last-child td { border-bottom:none; }
        table.teachers-table tbody tr { cursor:pointer; transition:background 0.2s ease; }
        table.teachers-table tbody tr:hover { background:var(--bg-alt); }
        table.teachers-table tbody tr.selected { background:rgba(37,99,235,0.08); }
        table.teachers-table tbody tr.selected td:first-child { box-shadow: inset 4px 0 0 var(--primary); }

        .t-cell { display:flex; align-items:center; gap:12px; }
        .t-avatar {
            width:38px; height:38px; border-radius:50%;
            background:linear-gradient(135deg,#2563eb,#7c3aed); color:#fff;
            display:flex; align-items:center; justify-content:center;
            font-family:'Poppins',sans-serif; font-size:13px; font-weight:700; flex-shrink:0;
        }
        .t-avatar.female { background:linear-gradient(135deg,#ec4899,#f472b6); }
        .t-info .n { font-weight:600; font-size:14px; }
        .t-info .s { font-size:12px; color:var(--text-muted); margin-top:2px; }

        .radio-dot {
            width:20px; height:20px; border-radius:50%;
            border:2px solid var(--border-color);
            display:flex; align-items:center; justify-content:center;
            position:relative; transition:var(--transition);
            flex-shrink:0;
        }
        .radio-dot::after {
            content:''; position:absolute; width:10px; height:10px; border-radius:50%;
            background:var(--primary); opacity:0; transform:scale(0.4); transition:var(--transition);
        }
        tr.selected .radio-dot { border-color:var(--primary); }
        tr.selected .radio-dot::after { opacity:1; transform:scale(1); }

        .empty-teachers {
            text-align:center; padding:50px 20px; color:var(--text-muted);
        }
        .empty-teachers i { font-size:46px; opacity:0.35; margin-bottom:12px; display:block; }
        .empty-teachers h3 { font-family:'Poppins',sans-serif; font-size:16px; font-weight:700; color:var(--text-primary); margin-bottom:6px; }
        .empty-teachers p { font-size:13.5px; line-height:1.6; margin-bottom:16px; }

        .form-actions { display:flex; gap:12px; justify-content:space-between; padding-top:20px; border-top:1px solid var(--border-color); margin-top:12px; flex-wrap:wrap; }
        .form-actions .right { display:flex; gap:12px; flex-wrap:wrap; margin-left:auto; }
        .btn { display:inline-flex; align-items:center; gap:8px; padding:12px 22px; border-radius:10px; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); transition:var(--transition); font-family:'Inter',sans-serif; }
        .btn:hover { border-color:var(--primary); color:var(--primary); transform:translateY(-1px); }
        .btn.primary { background:var(--primary); color:#fff; border-color:var(--primary); box-shadow:0 6px 18px rgba(37,99,235,0.32); }
        .btn.primary:hover { background:var(--primary-dark); color:#fff; }
        .btn.danger { background:var(--danger); color:#fff; border-color:var(--danger); box-shadow:0 6px 18px rgba(239,68,68,0.32); }
        .btn.danger:hover { background:#dc2626; color:#fff; }
        .btn:disabled { opacity:0.65; cursor:not-allowed; transform:none; }

        .overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,0.5); z-index:90; backdrop-filter:blur(2px); }
        .overlay.show { display:block; }

        @media (max-width: 900px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); box-shadow:0 0 40px rgba(0,0,0,0.2); }
            .main { margin-left:0; }
            .hamburger { display:flex; }
        }
        @media (max-width: 600px) {
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
            .page-title { font-size:17px; }
            .card-body { padding:22px 20px; }
            .card-head { padding:22px 20px; }
        }
    </style>
</head>
<body>

<div class="layout">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="Educ Bridge">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($short_school); ?></small></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Overview</div>
            <a href="school-dashboard.php" class="nav-item"><i class="fas fa-th-large nav-icon"></i> Dashboard</a>
            <div class="nav-section-title">Academics</div>
            <a href="school-academic-levels.php" class="nav-item"><i class="fas fa-graduation-cap nav-icon"></i> Academic Level</a>
            <a href="school-students.php" class="nav-item"><i class="fas fa-user-graduate nav-icon"></i> Students</a>
            <a href="school-teachers.php" class="nav-item"><i class="fas fa-chalkboard-teacher nav-icon"></i> Teachers</a>
            <a href="school-classes.php" class="nav-item active"><i class="fas fa-layer-group nav-icon"></i> Classes</a>
            <a href="school-subjects.php" class="nav-item"><i class="fas fa-book nav-icon"></i> Subjects</a>
            <div class="nav-section-title">Communication</div>
            <a href="school-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>
            <a href="school-events.php" class="nav-item"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>
            <div class="nav-section-title">System</div>
            <a href="school-reports.php" class="nav-item active"><i class="fas fa-chart-line nav-icon"></i> Reports</a>
            <a href="academic-reports.php" class="nav-item"><i class="fas fa-file-alt nav-icon"></i> Academic Reports</a>
            <a href="school-settings.php" class="nav-item"><i class="fas fa-cog nav-icon"></i> Settings</a>
        </nav>
        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= htmlspecialchars($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($school_admin); ?></div>
                <div class="p-role"><?= htmlspecialchars($short_school); ?></div>
            </div>
            <a href="school-dashboard.php?logout=1" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Assign Teacher</div>
                    <div class="page-subtitle"><?= htmlspecialchars($full_class_label); ?> · <?= htmlspecialchars($level_label); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <a href="school-announcements.php" class="topbar-btn" title="Announcements"><i class="fas fa-bell"></i></a>
                <div class="topbar-avatar" title="<?= htmlspecialchars($school_admin); ?>"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <a href="school-class-view.php?id=<?= (int)$class_id; ?>" class="back-link"><i class="fas fa-arrow-left"></i> Back to Class</a>

            <?php if ($message !== ""): ?>
                <div class="alert alert-<?= htmlspecialchars($message_type); ?>">
                    <i class="fas <?= $message_type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>" style="margin-top:2px;"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-head">
                    <h2><i class="fas fa-user-plus"></i> <?= $current_teacher ? 'Change Teacher' : 'Assign Teacher'; ?> to Class</h2>
                    <p>Only active teachers whose teaching level matches <strong><?= htmlspecialchars($level_label); ?></strong> are shown below.</p>
                </div>
                <div class="card-body">

                    <!-- Class summary -->
                    <?php
                        $cs_init = "";
                        foreach (explode(" ", trim($full_class_label)) as $p) {
                            if ($p !== "") { $cs_init .= strtoupper($p[0]); if (strlen($cs_init) >= 2) break; }
                        }
                        if ($cs_init === "") $cs_init = "C";
                    ?>
                    <div class="class-summary">
                        <div class="cs-avatar"><?= htmlspecialchars($cs_init); ?></div>
                        <div class="cs-info">
                            <div class="cs-label">Class</div>
                            <div class="cs-name"><?= htmlspecialchars($full_class_label); ?></div>
                            <div class="cs-meta">
                                <span class="pill blue"><?= htmlspecialchars($level_label); ?></span>
                                <?php if (!empty($class['year_of_study'])): ?>
                                    <span><i class="fas fa-book" style="margin-right:5px;"></i><?= htmlspecialchars($class['year_of_study']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($class['academic_year'])): ?>
                                    <span><i class="fas fa-calendar-alt" style="margin-right:5px;"></i><?= htmlspecialchars($class['academic_year']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Current teacher -->
                    <?php if ($current_teacher): ?>
                        <?php
                            $ct_init = "";
                            foreach (explode(" ", trim($current_teacher['name'])) as $p) {
                                if ($p !== "") { $ct_init .= strtoupper($p[0]); if (strlen($ct_init) >= 2) break; }
                            }
                            if ($ct_init === "") $ct_init = "T";
                        ?>
                        <div class="current-teacher assigned">
                            <div class="ct-avatar assigned"><?= htmlspecialchars($ct_init); ?></div>
                            <div class="ct-info">
                                <div class="ct-label">Currently Assigned</div>
                                <div class="ct-name"><?= htmlspecialchars($current_teacher['name']); ?></div>
                                <div class="ct-meta">
                                    <?php if (!empty($current_teacher['subject'])): ?>
                                        <span><i class="fas fa-book"></i> <?= htmlspecialchars($current_teacher['subject']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($current_teacher['phone'])): ?>
                                        <span><i class="fas fa-phone"></i> <?= htmlspecialchars($current_teacher['phone']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($current_teacher['email'])): ?>
                                        <span><i class="fas fa-envelope"></i> <?= htmlspecialchars($current_teacher['email']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="current-teacher unassigned">
                            <div class="ct-avatar unassigned"><i class="fas fa-user-slash"></i></div>
                            <div class="ct-info">
                                <div class="ct-label">Currently Assigned</div>
                                <div class="ct-name">Not Assigned</div>
                                <div class="ct-meta"><span><i class="fas fa-info-circle"></i> This class has no teacher yet.</span></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="school-class-assign-teacher.php?id=<?= (int)$class_id; ?>" id="assignForm" autocomplete="off">

                        <input type="hidden" name="teacher_id" id="teacher_id_input" value="<?= $selected_teacher_id > 0 ? (int)$selected_teacher_id : ''; ?>">

                        <div class="section-title"><i class="fas fa-chalkboard-teacher"></i> Eligible Teachers — <?= htmlspecialchars($level_label); ?></div>

                        <?php if (empty($teachers)): ?>
                            <div class="empty-teachers">
                                <i class="fas fa-user-slash"></i>
                                <h3>No eligible teachers</h3>
                                <p>No active teachers match the <strong><?= htmlspecialchars($level_label); ?></strong> level.<br>Add or update a teacher's teaching level first.</p>
                                <a href="school-teachers.php" class="btn"><i class="fas fa-arrow-right"></i> Go to Teachers</a>
                            </div>
                        <?php else: ?>
                            <div class="teachers-table-wrap">
                                <div class="teachers-table-scroll">
                                    <table class="teachers-table">
                                        <thead>
                                            <tr>
                                                <th style="width:46px;">Select</th>
                                                <th>Teacher</th>
                                                <th>Subject</th>
                                                <th>Phone</th>
                                                <th>Teaching Level</th>
                                            </tr>
                                        </thead>
                                        <tbody id="teacherRows">
                                            <!-- Optional "none" row -->
                                            <tr data-id="" class="<?= $selected_teacher_id === 0 ? 'selected' : ''; ?>">
                                                <td><span class="radio-dot"></span></td>
                                                <td>
                                                    <div class="t-cell">
                                                        <div class="t-avatar" style="background:var(--bg-alt);color:var(--text-muted);font-size:14px;"><i class="fas fa-user-slash"></i></div>
                                                        <div class="t-info">
                                                            <div class="n">— Unassign (no teacher) —</div>
                                                            <div class="s">Clear the teacher for this class</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>—</td>
                                                <td>—</td>
                                                <td><span class="pill gray">None</span></td>
                                            </tr>

                                            <?php foreach ($teachers as $t): ?>
                                                <?php
                                                    $ti = "";
                                                    foreach (explode(" ", trim($t['name'])) as $p) {
                                                        if ($p !== "") { $ti .= strtoupper($p[0]); if (strlen($ti) >= 2) break; }
                                                    }
                                                    if ($ti === "") $ti = "T";
                                                    $is_sel = ((int)$t['id'] === $selected_teacher_id);
                                                ?>
                                                <tr data-id="<?= (int)$t['id']; ?>" class="<?= $is_sel ? 'selected' : ''; ?>">
                                                    <td><span class="radio-dot"></span></td>
                                                    <td>
                                                        <div class="t-cell">
                                                            <div class="t-avatar <?= ($t['sex'] ?? '') === 'Female' ? 'female' : ''; ?>"><?= htmlspecialchars($ti); ?></div>
                                                            <div class="t-info">
                                                                <div class="n"><?= htmlspecialchars($t['name']); ?></div>
                                                                <div class="s">
                                                                    <?= htmlspecialchars($t['email'] ?: 'No email'); ?>
                                                                    <?php if (!empty($t['diploma'])): ?> · <?= htmlspecialchars($t['diploma']); ?><?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><?= htmlspecialchars($t['subject'] ?: '—'); ?></td>
                                                    <td><?= htmlspecialchars($t['phone'] ?: '—'); ?></td>
                                                    <td>
                                                        <?php
                                                            $levels_arr = array_filter(array_map('trim', explode(',', $t['teaching_level'] ?? '')));
                                                            foreach ($levels_arr as $lvl):
                                                                $lbl = $lvl === 'O_Level' ? "O' Level" : ($lvl === 'A_Level' ? "A' Level" : $lvl);
                                                        ?>
                                                            <span class="pill <?= $lvl === $class['level'] ? 'blue' : 'gray'; ?>" style="margin-right:4px;"><?= htmlspecialchars($lbl); ?></span>
                                                        <?php endforeach; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="form-actions">
                            <a href="school-class-view.php?id=<?= (int)$class_id; ?>" class="btn"><i class="fas fa-times"></i> Cancel</a>
                            <div class="right">
                                <button type="submit" class="btn primary" id="saveBtn" <?= empty($teachers) ? 'disabled' : ''; ?>>
                                    <i class="fas fa-save"></i> Save Assignment
                                </button>
                            </div>
                        </div>

                    </form>

                </div>
            </div>

        </main>
    </div>
</div>

<script>
    // THEME
    (function () {
        const html = document.documentElement;
        const toggle = document.getElementById('themeToggle');
        const icon = toggle.querySelector('i');
        function applyTheme(theme) {
            html.setAttribute('data-theme', theme);
            try { localStorage.setItem('educbridge-theme', theme); } catch (e) {}
            if (theme === 'dark') { icon.classList.remove('fa-moon'); icon.classList.add('fa-sun'); }
            else { icon.classList.remove('fa-sun'); icon.classList.add('fa-moon'); }
        }
        let saved = 'light';
        try { saved = localStorage.getItem('educbridge-theme') || 'light'; } catch (e) {}
        applyTheme(saved);
        toggle.addEventListener('click', function () {
            applyTheme(html.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
        });
    })();

    // SIDEBAR
    (function () {
        const hamburger = document.getElementById('hamburger');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        function openSidebar() { sidebar.classList.add('open'); overlay.classList.add('show'); }
        function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('show'); }
        hamburger.addEventListener('click', function () {
            if (sidebar.classList.contains('open')) closeSidebar(); else openSidebar();
        });
        overlay.addEventListener('click', closeSidebar);
    })();

    // TEACHER ROW SELECTION
    (function () {
        const rows = document.querySelectorAll('#teacherRows tr');
        const hidden = document.getElementById('teacher_id_input');

        rows.forEach(function (row) {
            row.addEventListener('click', function () {
                rows.forEach(function (r) { r.classList.remove('selected'); });
                row.classList.add('selected');
                hidden.value = row.dataset.id || '';
            });
        });
    })();

    // SUBMIT STATE
    (function () {
        const form = document.getElementById('assignForm');
        if (!form) return;
        form.addEventListener('submit', function () {
            const btn = document.getElementById('saveBtn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            }
        });
    })();
</script>

</body>
</html>