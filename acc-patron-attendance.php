<?php
session_start();
require_once 'db.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK & ROLE VERIFICATION
|--------------------------------------------------------------------------
*/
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
| HANDLE ATTENDANCE SAVE / UPDATE (POST)
|--------------------------------------------------------------------------
*/
$flash_msg = '';
$flash_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $post_class_id = (int)($_POST['class_id'] ?? 0);
    $post_gender   = strtolower(trim($_POST['gender'] ?? 'all'));
    $post_date     = trim($_POST['attendance_date'] ?? date('Y-m-d'));
    $statuses      = $_POST['status'] ?? [];

    // Validate date format
    $dObj = DateTime::createFromFormat('Y-m-d', $post_date);
    if (!$dObj || $dObj->format('Y-m-d') !== $post_date) {
        $post_date = date('Y-m-d');
    }

    if ($post_class_id > 0 && !empty($statuses) && is_array($statuses)) {
        $allowed_statuses = ['Present', 'Absent', 'Late', 'Excused'];
        $sql_upsert = "INSERT INTO `school_attendance` 
                        (`school_id`, `class_id`, `student_id`, `attendance_date`, `status`, `recorded_by`) 
                       VALUES (?, ?, ?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE 
                        `status` = VALUES(`status`), 
                        `recorded_by` = VALUES(`recorded_by`),
                        `updated_at` = CURRENT_TIMESTAMP";
        
        $stmt_save = mysqli_prepare($conn, $sql_upsert);
        if ($stmt_save) {
            $saved_count = 0;
            foreach ($statuses as $stu_id => $st_val) {
                $stu_id = (int)$stu_id;
                $st_val = ucfirst(strtolower(trim($st_val)));
                if ($stu_id > 0 && in_array($st_val, $allowed_statuses, true)) {
                    mysqli_stmt_bind_param($stmt_save, "iiissi", $school_id, $post_class_id, $stu_id, $post_date, $st_val, $holder_id);
                    if (mysqli_stmt_execute($stmt_save)) {
                        $saved_count++;
                    }
                }
            }
            mysqli_stmt_close($stmt_save);
            $_SESSION['att_flash'] = "Attendance saved successfully for " . date('d M, Y', strtotime($post_date)) . " ($saved_count students).";
            $_SESSION['att_flash_type'] = "success";
        } else {
            $_SESSION['att_flash'] = "Database error: Please ensure the `school_attendance` table exists.";
            $_SESSION['att_flash_type'] = "danger";
        }
    } else {
        $_SESSION['att_flash'] = "No student attendance data submitted.";
        $_SESSION['att_flash_type'] = "danger";
    }

    header("Location: acc-patron-attendance.php?view=attendance&class_id={$post_class_id}&gender={$post_gender}&date={$post_date}");
    exit;
}

if (!empty($_SESSION['att_flash'])) {
    $flash_msg = $_SESSION['att_flash'];
    $flash_type = $_SESSION['att_flash_type'] ?? 'success';
    unset($_SESSION['att_flash'], $_SESSION['att_flash_type']);
}

/*
|--------------------------------------------------------------------------
| STANDARD LEVELS
|--------------------------------------------------------------------------
*/
$STANDARD_LEVELS = [
    'nursery' => ['enum'  => 'Nursery', 'name'  => 'Nursery', 'desc'  => 'Baby · Middle · Top class', 'icon'  => 'fa-baby', 'color' => 'pink'],
    'primary' => ['enum'  => 'Primary', 'name'  => 'Primary', 'desc'  => 'P1 – P6', 'icon'  => 'fa-child', 'color' => 'blue'],
    'olevel'  => ['enum'  => 'O_Level', 'name'  => "O'Level", 'desc'  => 'S1 – S3', 'icon'  => 'fa-book-open', 'color' => 'orange'],
    'alevel'  => ['enum'  => 'A_Level', 'name'  => "A'Level", 'desc'  => 'S4 – S6', 'icon'  => 'fa-graduation-cap', 'color' => 'purple'],
];

/*
|--------------------------------------------------------------------------
| SCHEMA DETECTION
|--------------------------------------------------------------------------
*/
function table_cols($conn, $table) {
    $cols = [];
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "`");
    if ($r) while ($x = mysqli_fetch_assoc($r)) $cols[strtolower($x['Field'])] = $x['Field'];
    return $cols;
}

$sCols = table_cols($conn, 'students');
$col_sex = 'sex';
foreach (['sex', 'gender'] as $c) { if (isset($sCols[$c])) { $col_sex = $sCols[$c]; break; } }

$name_parts = [];
foreach (['first_name', 'middle_name', 'last_name'] as $c) { if (isset($sCols[$c])) $name_parts[] = "COALESCE(s.`{$sCols[$c]}`,'')"; }
if (isset($sCols['full_name'])) { $name_expr = "s.`full_name`"; }
elseif (isset($sCols['name'])) { $name_expr = "s.`name`"; }
elseif (count($name_parts) > 0) { $name_expr = "TRIM(CONCAT_WS(' ', " . implode(", ", $name_parts) . "))"; }
else { $name_expr = "''"; }

$col_photo = isset($sCols['photo']) ? 'photo' : (isset($sCols['image']) ? 'image' : null);
$photo_expr = $col_photo ? ", s.`$col_photo` AS sphoto" : ", '' AS sphoto";

$col_class_id = isset($sCols['class_id']) ? 'class_id' : (isset($sCols['student_class_id']) ? 'student_class_id' : 'class_id');

/*
|--------------------------------------------------------------------------
| FETCH ACADEMIC LEVELS & CLASSES
|--------------------------------------------------------------------------
*/
$active_levels = [];
$l_stmt = mysqli_prepare($conn, "SELECT level_key FROM academic_levels WHERE school_id = ? AND is_active = 1");
if ($l_stmt) {
    mysqli_stmt_bind_param($l_stmt, "i", $school_id);
    mysqli_stmt_execute($l_stmt);
    $l_res = mysqli_stmt_get_result($l_stmt);
    while ($row = mysqli_fetch_assoc($l_res)) {
        if (isset($STANDARD_LEVELS[$row['level_key']])) {
            $active_levels[$row['level_key']] = $STANDARD_LEVELS[$row['level_key']];
        }
    }
    mysqli_stmt_close($l_stmt);
}

$classes_by_level = [];
$all_classes = [];
$sql_c = "SELECT id, class_name, level FROM classes WHERE school_id = ? ORDER BY class_name ASC";
$stmt_c = mysqli_prepare($conn, $sql_c);
if ($stmt_c) {
    mysqli_stmt_bind_param($stmt_c, "i", $school_id);
    mysqli_stmt_execute($stmt_c);
    $res_c = mysqli_stmt_get_result($stmt_c);
    while ($row = mysqli_fetch_assoc($res_c)) {
        $classes_by_level[$row['level']][] = $row;
        $all_classes[$row['id']] = $row;
    }
    mysqli_stmt_close($stmt_c);
}

/*
|--------------------------------------------------------------------------
| ROUTING & STATE
|--------------------------------------------------------------------------
*/
$view = $_GET['view'] ?? 'classes';
$sel_class_id = (int)($_GET['class_id'] ?? 0);
$gender = strtolower(trim($_GET['gender'] ?? '')); // 'male', 'female', or 'all'
$num_days = (int)($_GET['days'] ?? 0);
$att_date = trim($_GET['date'] ?? date('Y-m-d'));

// Validate $att_date
$dCheck = DateTime::createFromFormat('Y-m-d', $att_date);
if (!$dCheck || $dCheck->format('Y-m-d') !== $att_date) {
    $att_date = date('Y-m-d');
}

$current_class = null;
if ($sel_class_id > 0 && isset($all_classes[$sel_class_id])) {
    $current_class = $all_classes[$sel_class_id];
} elseif ($sel_class_id > 0 && $view !== 'history') {
    $view = 'classes';
}

/*
|--------------------------------------------------------------------------
| FETCH STUDENTS & EXISTING ATTENDANCE FOR SELECTED DATE
|--------------------------------------------------------------------------
*/
$students = [];
$existing_attendance = [];
$is_editing_existing = false;

if ($current_class && in_array($gender, ['male', 'female', 'all'])) {
    $sql_s = "SELECT s.id, $name_expr AS sname, s.`$col_sex` AS ssex $photo_expr FROM students s WHERE s.school_id = ? AND s.`$col_class_id` = ?";
    $types = "ii";
    $params = [$school_id, $sel_class_id];
    
    if ($gender !== 'all') {
        $sql_s .= " AND LOWER(s.`$col_sex`) = ?";
        $types .= "s";
        $params[] = $gender;
    }
    
    $sql_s .= " ORDER BY sname ASC";
    
    $stmt_s = mysqli_prepare($conn, $sql_s);
    if ($stmt_s) {
        mysqli_stmt_bind_param($stmt_s, $types, ...$params);
        mysqli_stmt_execute($stmt_s);
        $res_s = mysqli_stmt_get_result($stmt_s);
        while ($r = mysqli_fetch_assoc($res_s)) {
            $students[] = $r;
        }
        mysqli_stmt_close($stmt_s);
    }

    // Load saved attendance for this class & date (if any)
    if ($view === 'attendance' && !empty($students)) {
        $stmt_ex = mysqli_prepare($conn, "SELECT student_id, status FROM `school_attendance` WHERE school_id = ? AND class_id = ? AND attendance_date = ?");
        if ($stmt_ex) {
            mysqli_stmt_bind_param($stmt_ex, "iis", $school_id, $sel_class_id, $att_date);
            mysqli_stmt_execute($stmt_ex);
            $res_ex = mysqli_stmt_get_result($stmt_ex);
            while ($er = mysqli_fetch_assoc($res_ex)) {
                $existing_attendance[(int)$er['student_id']] = $er['status'];
            }
            mysqli_stmt_close($stmt_ex);
            if (!empty($existing_attendance)) {
                $is_editing_existing = true;
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| FETCH ATTENDANCE SUMMARY & HISTORY (For view=history)
|--------------------------------------------------------------------------
*/
$history_rows = [];
$filter_date_from = trim($_GET['date_from'] ?? date('Y-m-01'));
$filter_date_to   = trim($_GET['date_to'] ?? date('Y-m-d'));
$filter_class     = (int)($_GET['filter_class'] ?? 0);
$filter_gender    = strtolower(trim($_GET['filter_gender'] ?? 'all'));
$filter_search    = trim($_GET['q'] ?? '');

if ($view === 'history') {
    $h_where = ["a.school_id = ?"];
    $h_types = "i";
    $h_params = [$school_id];

    if ($filter_date_from !== '') {
        $h_where[] = "a.attendance_date >= ?";
        $h_types .= "s";
        $h_params[] = $filter_date_from;
    }
    if ($filter_date_to !== '') {
        $h_where[] = "a.attendance_date <= ?";
        $h_types .= "s";
        $h_params[] = $filter_date_to;
    }
    if ($filter_class > 0) {
        $h_where[] = "a.class_id = ?";
        $h_types .= "i";
        $h_params[] = $filter_class;
    }
    if (in_array($filter_gender, ['male', 'female'])) {
        $h_where[] = "LOWER(s.`$col_sex`) = ?";
        $h_types .= "s";
        $h_params[] = $filter_gender;
    }
    if ($filter_search !== '') {
        $h_where[] = "(c.class_name LIKE ? OR $name_expr LIKE ?)";
        $h_types .= "ss";
        $like = '%' . $filter_search . '%';
        $h_params[] = $like;
        $h_params[] = $like;
    }

    $sql_hist = "SELECT 
                    a.attendance_date,
                    a.class_id,
                    c.class_name,
                    COUNT(a.id) AS total_recorded,
                    SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS total_present,
                    SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) AS total_absent,
                    SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) AS total_late,
                    SUM(CASE WHEN a.status = 'Excused' THEN 1 ELSE 0 END) AS total_excused
                 FROM `school_attendance` a
                 INNER JOIN `classes` c ON c.id = a.class_id
                 INNER JOIN `students` s ON s.id = a.student_id
                 WHERE " . implode(" AND ", $h_where) . "
                 GROUP BY a.attendance_date, a.class_id, c.class_name
                 ORDER BY a.attendance_date DESC, c.class_name ASC";

    $stmt_h = @mysqli_prepare($conn, $sql_hist);
    if ($stmt_h) {
        mysqli_stmt_bind_param($stmt_h, $h_types, ...$h_params);
        mysqli_stmt_execute($stmt_h);
        $res_h = mysqli_stmt_get_result($stmt_h);
        while ($hr = mysqli_fetch_assoc($res_h)) {
            $history_rows[] = $hr;
        }
        mysqli_stmt_close($stmt_h);
    }
}

// Helper to get photo URL or initials
function get_student_avatar($photo, $name) {
    if (!empty($photo)) {
        $p = 'uploads/students/' . $photo;
        if (strpos($photo, '/') !== false) $p = $photo;
        if (is_file(__DIR__ . '/' . $p)) return "<img src='$p' class='avatar-img' alt=''>";
    }
    $init = strtoupper(substr(trim($name), 0, 1));
    return "<div class='avatar-init'>$init</div>";
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | Patron Dashboard</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe;
            --success:#10b981; --success-light:rgba(16,185,129,0.1);
            --warning:#f59e0b; --warning-light:rgba(245,158,11,0.1);
            --danger:#ef4444; --danger-light:rgba(239,68,68,0.12);
            --purple:#7c3aed; --purple-light:rgba(124,58,237,0.12);
            --sidebar-bg:#fff; --sidebar-active:rgba(37,99,235,0.10); --sidebar-hover:rgba(37,99,235,0.05);
            --sidebar-text:#475569; --sidebar-text-active:#0f172a; --sidebar-border:#e2e8f0; --sidebar-title:#94a3b8;
            --bg-body:#f8fafc; --bg-card:#fff; --bg-alt:#f1f5f9; --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b;
            --border-color:#e2e8f0; --shadow-sm:0 1px 3px rgba(0,0,0,0.06); --shadow-md:0 4px 12px rgba(0,0,0,0.07);
            --transition: all 0.3s ease;
        }
        [data-theme="dark"]{
            --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f;
            --success:#34d399; --warning:#fbbf24; --danger:#f87171; --purple:#a78bfa;
            --sidebar-bg:#0f172a; --sidebar-active:rgba(59,130,246,0.18); --sidebar-hover:rgba(59,130,246,0.08);
            --sidebar-text:#cbd5e1; --sidebar-text-active:#fff; --sidebar-border:rgba(255,255,255,0.08); --sidebar-title:#94a3b8;
            --bg-body:#0b1120; --bg-card:#1e293b; --bg-alt:#0f172a; --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-muted:#94a3b8;
            --border-color:#334155; --shadow-sm:0 1px 3px rgba(0,0,0,0.3); --shadow-md:0 4px 12px rgba(0,0,0,0.4);
        }
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);}
        .layout{display:flex;min-height:100vh;}
        
        /* SIDEBAR */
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

        /* MAIN */
        .main{flex:1;margin-left:260px;min-width:0;display:flex;flex-direction:column;}
        .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:12px;position:sticky;top:0;z-index:50;}
        .topbar-left{display:flex;align-items:center;gap:12px;}
        .hamburger{display:none;width:38px;height:38px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;}
        .page-title{font-family:'Poppins',sans-serif;font-size:19px;font-weight:700;}
        .page-subtitle{font-size:12.5px;color:var(--text-muted);}
        .theme-btn{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;}
        .content{padding:28px;flex:1;}

        /* ALERTS */
        .alert-banner { padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: var(--success-light); color: var(--success); border: 1px solid rgba(16,185,129,0.3); }
        .alert-danger { background: var(--danger-light); color: var(--danger); border: 1px solid rgba(239,68,68,0.3); }

        /* CARDS & LAYOUT */
        .section-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:24px;box-shadow:var(--shadow-sm);margin-bottom:24px;}
        .header-action { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
        .header-action h2 { font-family:'Poppins',sans-serif; font-size: 22px; font-weight: 700; display:flex; align-items:center; gap:10px; }
        .header-action h2 i { color: var(--primary); }

        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:10px 18px; border-radius:10px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:all .2s; border:none; }
        .btn-sm { padding: 7px 12px; font-size: 12.5px; border-radius: 8px; }
        .btn-primary { background:var(--primary); color:#fff; box-shadow:0 4px 12px rgba(37,99,235,0.3); }
        .btn-primary:hover { background:var(--primary-dark); transform:translateY(-2px); }
        .btn-outline { background:transparent; border:1.5px solid var(--border-color); color:var(--text-secondary); }
        .btn-outline:hover { border-color:var(--primary); color:var(--primary); background:var(--primary-light); }
        
        /* INPUTS */
        .form-control { padding: 10px 14px; border-radius: 10px; border: 1.5px solid var(--border-color); background: var(--bg-card); color: var(--text-primary); font-family: inherit; font-size: 14px; outline: none; transition: border-color .2s; }
        .form-control:focus { border-color: var(--primary); }

        /* LEVELS & CLASSES */
        .level-section { margin-bottom: 32px; }
        .level-title { font-family:'Poppins',sans-serif; font-size: 18px; font-weight: 700; margin-bottom: 16px; display:flex; align-items:center; gap:10px; }
        .level-title .badge { background:var(--primary-light); color:var(--primary); font-size:12px; padding:2px 10px; border-radius:50px; }
        
        .classes-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
        .class-card { background:var(--bg-card); border:1.5px solid var(--border-color); border-radius:14px; padding:20px; display:flex; flex-direction:column; gap:16px; transition:all .3s; }
        .class-card:hover { border-color:var(--primary); box-shadow:var(--shadow-md); transform:translateY(-3px); }
        .class-card h4 { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:var(--text-primary); display:flex; align-items:center; gap:8px;}
        .class-card h4 i { color:var(--text-muted); font-size:16px;}
        
        /* FILTER / SELECTION BOX */
        .selection-box { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; margin-bottom: 24px; box-shadow: var(--shadow-sm); }
        .selection-box h3 { font-family:'Poppins',sans-serif; font-size: 16px; margin-bottom: 6px; }
        .gender-selector { display: flex; gap: 16px; margin-top: 16px; flex-wrap: wrap; }
        .gender-btn { flex: 1; min-width: 150px; display:flex; align-items:center; justify-content:center; gap:10px; padding: 16px; border-radius: 12px; border: 2px solid var(--border-color); background: var(--bg-body); color: var(--text-secondary); text-decoration: none; font-weight: 600; font-size: 15px; transition: all .2s; cursor: pointer; }
        .gender-btn:hover { border-color: var(--primary); color: var(--primary); transform:translateY(-2px); box-shadow:var(--shadow-sm);}
        .gender-btn.active { background: var(--primary); border-color: var(--primary); color: #fff; box-shadow: 0 4px 15px rgba(37,99,235,0.4); }
        .gender-btn.active i { color: #fff; }
        .gender-btn.boy.active { background: #3b82f6; border-color: #3b82f6; box-shadow: 0 4px 15px rgba(59,130,246,0.4); }
        .gender-btn.girl.active { background: #ec4899; border-color: #ec4899; box-shadow: 0 4px 15px rgba(236,72,153,0.4); }
        .gender-btn.all.active { background: #8b5cf6; border-color: #8b5cf6; box-shadow: 0 4px 15px rgba(139,92,246,0.4); }

        /* TABLES */
        .table-responsive { overflow-x: auto; border: 1px solid var(--border-color); border-radius: 12px; background: var(--bg-card); }
        table.data-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        table.data-table th { background: var(--bg-alt); padding: 16px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); border-bottom: 1px solid var(--border-color); white-space: nowrap; }
        table.data-table td { padding: 12px 16px; border-bottom: 1px solid var(--border-color); color: var(--text-primary); vertical-align: middle; }
        table.data-table tr:last-child td { border-bottom: none; }
        table.data-table tbody tr:hover { background: var(--sidebar-hover); }
        
        /* STUDENT INFO IN TABLE */
        .student-info { display: flex; align-items: center; gap: 12px; }
        .avatar-img { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-color); }
        .avatar-init { width: 38px; height: 38px; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; border: 2px solid var(--border-color); }
        
        /* STATUS SELECT */
        .status-select { padding: 8px 12px; border-radius: 8px; border: 1.5px solid var(--border-color); background: var(--bg-card); color: var(--text-primary); font-family: inherit; font-size: 13px; font-weight: 700; outline: none; cursor:pointer; transition: all 0.2s; width: 120px; appearance: none; -webkit-appearance: none; text-align:center;}
        .status-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }
        .status-select.present { color: var(--success); border-color: var(--success); background: var(--success-light); }
        .status-select.absent { color: var(--danger); border-color: var(--danger); background: var(--danger-light); }
        .status-select.late { color: var(--warning); border-color: var(--warning); background: var(--warning-light); }
        .status-select.excused { color: var(--purple); border-color: var(--purple); background: var(--purple-light); }

        /* SUMMARY BADGES */
        .summary-bar { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
        .sum-badge { padding: 10px 16px; border-radius: 10px; font-weight: 700; font-size: 13px; display: flex; align-items: center; gap: 8px; background: var(--bg-alt); border: 1px solid var(--border-color); color: var(--text-secondary); }
        .sum-badge.total { color: var(--primary); border-color: var(--primary-light); background: var(--primary-light); }
        .sum-badge.present { color: var(--success); border-color: rgba(16,185,129,0.3); background: var(--success-light); }
        .sum-badge.absent { color: var(--danger); border-color: rgba(239,68,68,0.3); background: var(--danger-light); }
        .pill { display: inline-block; padding: 4px 10px; border-radius: 50px; font-size: 12px; font-weight: 700; }
        .pill-present { background: var(--success-light); color: var(--success); }
        .pill-absent { background: var(--danger-light); color: var(--danger); }
        .pill-late { background: var(--warning-light); color: var(--warning); }
        .pill-excused { background: var(--purple-light); color: var(--purple); }

        /* PRINT MANUAL SPECIFIC */
        .manual-grid { width: 100%; border-collapse: collapse; margin-top: 20px; background: #fff; }
        .manual-grid th, .manual-grid td { border: 1px solid #94a3b8; padding: 10px 8px; text-align: center; font-size: 12px; color: #000; }
        .manual-grid th { background: #f1f5f9; font-weight: 700; text-transform: uppercase; font-size: 11px; }
        .manual-grid td.student-name { text-align: left; font-weight: 600; width: 250px; font-size: 13px;}
        .manual-grid tbody tr:nth-child(even) { background-color: #f8fafc; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        
        .print-header { display: none; text-align: center; margin-bottom: 24px; border-bottom: 2px solid #000; padding-bottom: 16px; }
        .print-header img { max-height: 60px; margin-bottom: 10px; }
        .print-header h2 { font-size: 22px; margin-bottom: 4px; color: #000; font-family:'Poppins',sans-serif; }
        .print-header p { font-size: 14px; color: #333; font-weight: 500; }
        .print-footer { display: none; margin-top: 40px; justify-content: space-between; }
        .signature-line { width: 200px; border-top: 1px solid #000; text-align: center; padding-top: 8px; font-size: 12px; font-weight: 600; color: #000; }

        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { background: #fff !important; color: #000 !important; }
            .sidebar, .topbar, .no-print, .header-action, .selection-box { display: none !important; }
            .main { margin-left: 0 !important; padding: 0 !important; }
            .content { padding: 0 !important; }
            .section-card { box-shadow: none !important; border: none !important; padding: 0 !important; margin: 0 !important; background: transparent !important; }
            .print-header { display: block !important; }
            .print-footer { display: flex !important; }
            .manual-grid th, .manual-grid td { border: 1px solid #333 !important; color: #000 !important; }
            .manual-grid th { background: #e2e8f0 !important; -webkit-print-color-adjust: exact; }
            .manual-grid tbody tr:nth-child(even) { background-color: #f1f5f9 !important; -webkit-print-color-adjust: exact; }
        }

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}}
    </style>
</head>
<body>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?= htmlspecialchars($school_logo ?: 'logo.png'); ?>" alt="Logo">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($short_school); ?></small></div>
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
                <img src="<?= htmlspecialchars($holderPhoto); ?>" alt="Avatar" class="mini-avatar">
            <?php else: ?>
                <div class="mini-avatar"><?= htmlspecialchars($initials); ?></div>
            <?php endif; ?>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($school_admin); ?></div>
                <div class="p-role">Patron</div>
            </div>
            <a href="acc-patron-attendance.php?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <!-- MAIN -->
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Attendance Management</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <button class="theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
        </header>

        <main class="content">

            <?php if ($flash_msg !== ''): ?>
                <div class="alert-banner alert-<?= htmlspecialchars($flash_type); ?> no-print">
                    <i class="fas <?= $flash_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                    <?= htmlspecialchars($flash_msg); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($view === 'classes'): ?>
                <!-- VIEW 1: CLASSES LIST -->
                <div class="header-action no-print">
                    <h2><i class="fas fa-layer-group"></i> Select a Class</h2>
                    <a href="acc-patron-attendance.php?view=history" class="btn btn-primary">
                        <i class="fas fa-history"></i> Attendance Summary & History
                    </a>
                </div>

                <?php if (empty($active_levels)): ?>
                    <div class="section-card" style="text-align:center; padding:40px;">
                        <i class="fas fa-info-circle" style="font-size:40px; color:var(--warning); margin-bottom:12px;"></i>
                        <h3>No Academic Levels Found</h3>
                        <p style="color:var(--text-muted);">Please contact the school administrator to set up academic levels.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($active_levels as $key => $meta): 
                        $classes = $classes_by_level[$meta['enum']] ?? [];
                        if (empty($classes)) continue;
                    ?>
                        <div class="level-section">
                            <div class="level-title">
                                <i class="fas <?= $meta['icon']; ?>" style="color:var(--primary);"></i>
                                <?= htmlspecialchars($meta['name']); ?>
                                <span class="badge"><?= count($classes); ?> Classes</span>
                            </div>
                            <div class="classes-grid">
                                <?php foreach ($classes as $c): ?>
                                    <div class="class-card">
                                        <h4><i class="fas fa-chalkboard"></i> <?= htmlspecialchars($c['class_name']); ?></h4>
                                        <div style="display:flex; gap:10px; margin-top:auto; padding-top:12px;">
                                            <a href="acc-patron-attendance.php?view=attendance&class_id=<?= $c['id']; ?>" class="btn btn-primary" style="flex:1;">
                                                <i class="fas fa-check-square"></i> Take Attendance
                                            </a>
                                            <a href="acc-patron-attendance.php?view=manual&class_id=<?= $c['id']; ?>" class="btn btn-outline" style="flex:1;">
                                                <i class="fas fa-print"></i> Manual List
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            <?php elseif ($view === 'history'): ?>
                <!-- VIEW 4: ATTENDANCE SUMMARY, SEARCH & DATE FILTER -->
                <div class="header-action no-print">
                    <div>
                        <a href="acc-patron-attendance.php" class="btn btn-outline" style="margin-bottom:12px;"><i class="fas fa-arrow-left"></i> Back to Classes</a>
                        <h2><i class="fas fa-chart-bar"></i> Attendance Summary & History</h2>
                    </div>
                </div>

                <div class="selection-box no-print">
                    <form method="GET" action="acc-patron-attendance.php" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; align-items: end;">
                        <input type="hidden" name="view" value="history">
                        
                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; margin-bottom:6px; color:var(--text-muted);">From Date</label>
                            <input type="date" name="date_from" value="<?= htmlspecialchars($filter_date_from); ?>" class="form-control" style="width:100%;">
                        </div>

                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; margin-bottom:6px; color:var(--text-muted);">To Date</label>
                            <input type="date" name="date_to" value="<?= htmlspecialchars($filter_date_to); ?>" class="form-control" style="width:100%;">
                        </div>

                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; margin-bottom:6px; color:var(--text-muted);">Class</label>
                            <select name="filter_class" class="form-control" style="width:100%;">
                                <option value="0">All Classes</option>
                                <?php foreach ($all_classes as $cid => $cinfo): ?>
                                    <option value="<?= $cid; ?>" <?= $filter_class === $cid ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($cinfo['class_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; margin-bottom:6px; color:var(--text-muted);">Student Group</label>
                            <select name="filter_gender" class="form-control" style="width:100%;">
                                <option value="all" <?= $filter_gender === 'all' ? 'selected' : ''; ?>>All Students</option>
                                <option value="male" <?= $filter_gender === 'male' ? 'selected' : ''; ?>>Boys Only</option>
                                <option value="female" <?= $filter_gender === 'female' ? 'selected' : ''; ?>>Girls Only</option>
                            </select>
                        </div>

                        <div>
                            <label style="display:block; font-size:12px; font-weight:700; margin-bottom:6px; color:var(--text-muted);">Search Class / Student</label>
                            <input type="text" name="q" value="<?= htmlspecialchars($filter_search); ?>" placeholder="Search name..." class="form-control" style="width:100%;">
                        </div>

                        <div style="display:flex; gap:8px;">
                            <button type="submit" class="btn btn-primary" style="flex:1;"><i class="fas fa-search"></i> Filter</button>
                            <a href="acc-patron-attendance.php?view=history" class="btn btn-outline" title="Reset Filters"><i class="fas fa-undo"></i></a>
                        </div>
                    </form>
                </div>

                <div class="section-card">
                    <?php
                        $sum_all_rec = 0; $sum_all_pres = 0; $sum_all_abs = 0; $sum_all_late = 0; $sum_all_exc = 0;
                        foreach ($history_rows as $hr) {
                            $sum_all_rec  += (int)$hr['total_recorded'];
                            $sum_all_pres += (int)$hr['total_present'];
                            $sum_all_abs  += (int)$hr['total_absent'];
                            $sum_all_late += (int)$hr['total_late'];
                            $sum_all_exc  += (int)$hr['total_excused'];
                        }
                    ?>
                    <div class="summary-bar">
                        <div class="sum-badge total"><i class="fas fa-clipboard-list"></i> <?= $sum_all_rec; ?> Records</div>
                        <div class="sum-badge present"><i class="fas fa-check-circle"></i> <?= $sum_all_pres; ?> Present</div>
                        <div class="sum-badge absent"><i class="fas fa-times-circle"></i> <?= $sum_all_abs; ?> Absent</div>
                        <div class="sum-badge" style="color:var(--warning);"><i class="fas fa-clock"></i> <?= $sum_all_late; ?> Late</div>
                        <div class="sum-badge" style="color:var(--purple);"><i class="fas fa-file-alt"></i> <?= $sum_all_exc; ?> Excused</div>
                    </div>

                    <?php if (empty($history_rows)): ?>
                        <div style="text-align:center; padding:40px; background:var(--bg-alt); border-radius:12px;">
                            <i class="fas fa-calendar-times" style="font-size:36px; color:var(--text-muted); margin-bottom:12px;"></i>
                            <p style="color:var(--text-muted); font-weight:500;">No attendance records found for the selected date range and filters.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Class</th>
                                        <th>Recorded</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Late</th>
                                        <th>Excused</th>
                                        <th style="text-align:right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($history_rows as $hr): 
                                        $edit_gender = in_array($filter_gender, ['male', 'female']) ? $filter_gender : 'all';
                                        $edit_url = "acc-patron-attendance.php?view=attendance&class_id=" . (int)$hr['class_id'] . "&gender=" . $edit_gender . "&date=" . urlencode($hr['attendance_date']);
                                    ?>
                                        <tr>
                                            <td style="font-weight:700;">
                                                <i class="fas fa-calendar-day" style="color:var(--primary); margin-right:6px;"></i>
                                                <?= date('D, d M Y', strtotime($hr['attendance_date'])); ?>
                                            </td>
                                            <td style="font-weight:600;"><?= htmlspecialchars($hr['class_name']); ?></td>
                                            <td><strong><?= (int)$hr['total_recorded']; ?></strong></td>
                                            <td><span class="pill pill-present"><?= (int)$hr['total_present']; ?></span></td>
                                            <td><span class="pill pill-absent"><?= (int)$hr['total_absent']; ?></span></td>
                                            <td><span class="pill pill-late"><?= (int)$hr['total_late']; ?></span></td>
                                            <td><span class="pill pill-excused"><?= (int)$hr['total_excused']; ?></span></td>
                                            <td style="text-align:right;">
                                                <a href="<?= $edit_url; ?>" class="btn btn-outline btn-sm">
                                                    <i class="fas fa-edit"></i> View / Edit
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($view === 'attendance' && $current_class): ?>
                <!-- VIEW 2: DIGITAL ATTENDANCE -->
                <div class="header-action no-print">
                    <div>
                        <a href="acc-patron-attendance.php" class="btn btn-outline" style="margin-bottom:12px;"><i class="fas fa-arrow-left"></i> Back to Classes</a>
                        <h2><i class="fas fa-check-square"></i> Attendance: <?= htmlspecialchars($current_class['class_name']); ?></h2>
                    </div>
                    <a href="acc-patron-attendance.php?view=history&filter_class=<?= $sel_class_id; ?>" class="btn btn-outline">
                        <i class="fas fa-history"></i> Class Attendance History
                    </a>
                </div>

                <div class="selection-box no-print">
                    <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:16px; margin-bottom:16px;">
                        <div>
                            <h3>Select Date & Student Group</h3>
                            <p style="font-size:13px; color:var(--text-muted);">Pick a date to take new attendance or edit previously saved records.</p>
                        </div>
                        <form method="GET" action="acc-patron-attendance.php" style="display:flex; align-items:center; gap:10px;">
                            <input type="hidden" name="view" value="attendance">
                            <input type="hidden" name="class_id" value="<?= $sel_class_id; ?>">
                            <input type="hidden" name="gender" value="<?= htmlspecialchars($gender ?: 'all'); ?>">
                            <label style="font-size:13px; font-weight:700; color:var(--text-secondary);">Date:</label>
                            <input type="date" name="date" value="<?= htmlspecialchars($att_date); ?>" class="form-control" onchange="this.form.submit()">
                        </form>
                    </div>

                    <div class="gender-selector">
                        <a href="acc-patron-attendance.php?view=attendance&class_id=<?= $sel_class_id; ?>&gender=all&date=<?= urlencode($att_date); ?>" class="gender-btn all <?= $gender === 'all' ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i> All Students
                        </a>
                        <a href="acc-patron-attendance.php?view=attendance&class_id=<?= $sel_class_id; ?>&gender=male&date=<?= urlencode($att_date); ?>" class="gender-btn boy <?= $gender === 'male' ? 'active' : ''; ?>">
                            <i class="fas fa-mars"></i> Boys Only
                        </a>
                        <a href="acc-patron-attendance.php?view=attendance&class_id=<?= $sel_class_id; ?>&gender=female&date=<?= urlencode($att_date); ?>" class="gender-btn girl <?= $gender === 'female' ? 'active' : ''; ?>">
                            <i class="fas fa-venus"></i> Girls Only
                        </a>
                    </div>
                </div>

                <?php if (in_array($gender, ['male', 'female', 'all'])): ?>
                    <div class="section-card">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:16px;">
                            <div>
                                <h3 style="font-size:18px; font-weight:700; margin-bottom:4px;">
                                    Student List
                                    <?php if ($is_editing_existing): ?>
                                        <span class="pill pill-late" style="margin-left:8px; font-size:11px;"><i class="fas fa-edit"></i> Editing Saved Record</span>
                                    <?php else: ?>
                                        <span class="pill pill-present" style="margin-left:8px; font-size:11px;"><i class="fas fa-plus-circle"></i> New Entry</span>
                                    <?php endif; ?>
                                </h3>
                                <p style="font-size:13px; color:var(--text-muted);">Date: <strong><?= date('D, d M Y', strtotime($att_date)); ?></strong></p>
                            </div>
                            <?php if (!empty($students)): ?>
                                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                    <input type="text" id="studentQuickSearch" placeholder="Quick filter student..." class="form-control" style="padding:8px 12px; font-size:13px;" onkeyup="filterStudentRows()">
                                    <button type="button" class="btn btn-outline" onclick="markAllPresent()"><i class="fas fa-check-double"></i> Mark All Present</button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($students)): ?>
                            <div style="text-align:center; padding:40px; background:var(--bg-alt); border-radius:12px;">
                                <i class="fas fa-user-slash" style="font-size:36px; color:var(--text-muted); margin-bottom:12px;"></i>
                                <p style="color:var(--text-muted); font-weight:500;">No students found for this selection.</p>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="acc-patron-attendance.php">
                                <input type="hidden" name="save_attendance" value="1">
                                <input type="hidden" name="class_id" value="<?= $sel_class_id; ?>">
                                <input type="hidden" name="gender" value="<?= htmlspecialchars($gender); ?>">
                                <input type="hidden" name="attendance_date" value="<?= htmlspecialchars($att_date); ?>">

                                <!-- Summary Bar -->
                                <div class="summary-bar">
                                    <div class="sum-badge total"><i class="fas fa-users"></i> <span id="count-total"><?= count($students); ?></span> Total</div>
                                    <div class="sum-badge present"><i class="fas fa-check-circle"></i> <span id="count-present">0</span> Present</div>
                                    <div class="sum-badge absent"><i class="fas fa-times-circle"></i> <span id="count-absent">0</span> Absent/Late/Excused</div>
                                </div>

                                <div class="table-responsive">
                                    <table class="data-table" id="attendanceTable">
                                        <thead>
                                            <tr>
                                                <th style="width:50px;">#</th>
                                                <th>Student Information</th>
                                                <th style="width:150px;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($students as $i => $s): 
                                                $sid = (int)$s['id'];
                                                $saved_st = $existing_attendance[$sid] ?? 'Present';
                                                $st_class = strtolower($saved_st);
                                                $avatar = get_student_avatar($s['sphoto'], $s['sname']);
                                                $gender_icon = strtolower($s['ssex']) === 'female' ? '<i class="fas fa-venus" style="color:#ec4899; margin-left:6px; font-size:12px;" title="Female"></i>' : '<i class="fas fa-mars" style="color:#3b82f6; margin-left:6px; font-size:12px;" title="Male"></i>';
                                            ?>
                                                <tr class="student-row">
                                                    <td style="color:var(--text-muted); font-weight:600;"><?= $i + 1; ?></td>
                                                    <td>
                                                        <div class="student-info">
                                                            <?= $avatar; ?>
                                                            <div>
                                                                <div class="stu-name-text" style="font-weight:600; font-size:14px; color:var(--text-primary);"><?= htmlspecialchars($s['sname']); ?> <?= $gender_icon; ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <select name="status[<?= $sid; ?>]" class="status-select <?= htmlspecialchars($st_class); ?>" onchange="updateStatus(this)">
                                                            <option value="Present" <?= $saved_st === 'Present' ? 'selected' : ''; ?>>Present</option>
                                                            <option value="Absent" <?= $saved_st === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                                                            <option value="Late" <?= $saved_st === 'Late' ? 'selected' : ''; ?>>Late</option>
                                                            <option value="Excused" <?= $saved_st === 'Excused' ? 'selected' : ''; ?>>Excused</option>
                                                        </select>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div style="margin-top:24px; text-align:right;">
                                    <button type="submit" class="btn btn-primary" style="padding:12px 24px; font-size:15px;">
                                        <i class="fas fa-save"></i> <?= $is_editing_existing ? 'Update Attendance' : 'Save Attendance'; ?>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($view === 'manual' && $current_class): ?>
                <!-- VIEW 3: MANUAL PRINTABLE LIST -->
                <div class="header-action no-print">
                    <div>
                        <a href="acc-patron-attendance.php" class="btn btn-outline" style="margin-bottom:12px;"><i class="fas fa-arrow-left"></i> Back to Classes</a>
                        <h2><i class="fas fa-print"></i> Manual List: <?= htmlspecialchars($current_class['class_name']); ?></h2>
                    </div>
                </div>

                <div class="selection-box no-print">
                    <form method="GET" action="acc-patron-attendance.php">
                        <input type="hidden" name="view" value="manual">
                        <input type="hidden" name="class_id" value="<?= $sel_class_id; ?>">
                        
                        <div style="display:flex; gap:20px; flex-wrap:wrap; align-items:flex-end;">
                            <div style="flex:1; min-width:200px;">
                                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Student Group</label>
                                <select name="gender" class="status-select" style="width:100%; padding:12px; text-align:left; font-weight:500;" required>
                                    <option value="">-- Choose Group --</option>
                                    <option value="all" <?= $gender === 'all' ? 'selected' : ''; ?>>All Students</option>
                                    <option value="male" <?= $gender === 'male' ? 'selected' : ''; ?>>Boys Only</option>
                                    <option value="female" <?= $gender === 'female' ? 'selected' : ''; ?>>Girls Only</option>
                                </select>
                            </div>
                            <div style="flex:1; min-width:200px;">
                                <label style="display:block; font-size:13px; font-weight:600; margin-bottom:8px;">Number of Days (Columns)</label>
                                <input type="number" name="days" min="1" max="31" value="<?= $num_days > 0 ? $num_days : ''; ?>" class="status-select" style="width:100%; padding:12px; text-align:left; font-weight:500;" placeholder="e.g. 5" required>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary" style="padding:12px 24px;"><i class="fas fa-cogs"></i> Generate</button>
                            </div>
                        </div>
                    </form>
                </div>

                <?php if (in_array($gender, ['male', 'female', 'all']) && $num_days > 0): ?>
                    <?php if (empty($students)): ?>
                        <div class="section-card">
                            <p style="text-align:center; color:var(--text-muted); padding:30px;">No students found for this selection.</p>
                        </div>
                    <?php else: ?>
                        <div class="section-card">
                            <div class="no-print" style="margin-bottom:20px; text-align:right;">
                                <button onclick="window.print()" class="btn btn-primary" style="padding:12px 24px;"><i class="fas fa-print"></i> Print Document</button>
                            </div>

                            <div class="print-header">
                                <img src="<?= htmlspecialchars($school_logo ?: 'logo.png'); ?>" alt="Logo">
                                <h2><?= htmlspecialchars($school_name); ?></h2>
                                <p><strong>Manual Attendance Sheet</strong> &nbsp;|&nbsp; Class: <?= htmlspecialchars($current_class['class_name']); ?> &nbsp;|&nbsp; Group: <?= ucfirst($gender); ?></p>
                            </div>

                            <table class="manual-grid">
                                <thead>
                                    <tr>
                                        <th style="width:40px;">#</th>
                                        <th>Student Name</th>
                                        <?php for ($i = 1; $i <= $num_days; $i++): ?>
                                            <th>Day <?= $i; ?><br><small style="font-weight:normal; text-transform:none; font-size:10px;">Date: ____/____</small></th>
                                        <?php endfor; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $i => $s): ?>
                                        <tr>
                                            <td style="font-weight:600;"><?= $i + 1; ?></td>
                                            <td class="student-name"><?= htmlspecialchars($s['sname']); ?></td>
                                            <?php for ($j = 1; $j <= $num_days; $j++): ?>
                                                <td></td>
                                            <?php endfor; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <div class="print-footer">
                                <div class="signature-line">Class Teacher Signature</div>
                                <div class="signature-line">Patron Signature / Date</div>
                            </div>

                            <div class="no-print" style="margin-top:20px; font-size:13px; color:var(--text-muted); background:var(--bg-alt); padding:12px; border-radius:8px;">
                                <p><i class="fas fa-info-circle" style="color:var(--primary);"></i> <strong>Key for manual filling:</strong> P = Present, A = Absent, L = Late, E = Excused</p>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            <?php endif; ?>

        </main>
    </div>
</div>

<script>
    // THEME TOGGLE
    const html = document.documentElement, toggle = document.getElementById('themeToggle');
    html.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light');
    toggle.addEventListener('click', () => { 
        const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light'; 
        html.setAttribute('data-theme', next); 
        localStorage.setItem('educbridge-theme', next); 
        toggle.querySelector('i').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    });
    if(html.getAttribute('data-theme') === 'dark') toggle.querySelector('i').className = 'fas fa-sun';

    // SIDEBAR TOGGLE
    const ham = document.getElementById('hamburger'), sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });

    // --- ATTENDANCE LOGIC ---
    function updateStatus(select) {
        select.className = 'status-select';
        const val = select.value.toLowerCase();
        if (val === 'present') select.classList.add('present');
        else if (val === 'absent') select.classList.add('absent');
        else if (val === 'late') select.classList.add('late');
        else if (val === 'excused') select.classList.add('excused');
        updateCounters();
    }

    function markAllPresent() {
        document.querySelectorAll('.status-select').forEach(sel => {
            sel.value = 'Present';
            updateStatus(sel);
        });
    }

    function updateCounters() {
        const selects = document.querySelectorAll('#attendanceTable .status-select');
        let present = 0;
        let absent = 0;
        
        selects.forEach(sel => {
            if (sel.value === 'Present') present++;
            else absent++;
        });

        const elPresent = document.getElementById('count-present');
        const elAbsent = document.getElementById('count-absent');
        if(elPresent) elPresent.innerText = present;
        if(elAbsent) elAbsent.innerText = absent;
    }

    function filterStudentRows() {
        const q = document.getElementById('studentQuickSearch').value.toLowerCase();
        document.querySelectorAll('#attendanceTable .student-row').forEach(row => {
            const name = row.querySelector('.stu-name-text').innerText.toLowerCase();
            row.style.display = name.includes(q) ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateCounters();
    });
</script>

</body>
</html>