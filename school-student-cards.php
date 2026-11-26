<?php
session_start();
require_once 'db.php';

/*
|--------------------------------------------------------------------------
| AUTH CHECK
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['school_id']) || empty($_SESSION['school_verified'])) {
    header("Location: school-login.php");
    exit;
}

$school_id    = (int) $_SESSION['school_id'];
$school_name  = $_SESSION['school_name']  ?? 'School';
$school_admin = $_SESSION['school_admin'] ?? 'Administrator';
$school_email = $_SESSION['school_email'] ?? '';
$school_code  = $_SESSION['school_code']  ?? '';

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
| LOGOUT
|--------------------------------------------------------------------------
*/
if (isset($_GET['logout'])) {
    unset(
        $_SESSION['school_id'], $_SESSION['school_name'], $_SESSION['school_admin'],
        $_SESSION['school_email'], $_SESSION['school_code'], $_SESSION['school_verified']
    );
    header("Location: school-login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| CONFIG
|--------------------------------------------------------------------------
*/
$CFG = [
    'students_table'   => 'students',
    'classes_table'    => 'classes',
    'years_table'      => 'academic_years',
    'schools_table'    => 'schools',
    'upload_dir'       => 'uploads/students/',
    'school_logo_dir'  => 'uploads/logos/', 
    'max_photo_bytes'  => 2 * 1024 * 1024,
];

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/
function table_cols($conn, $table) {
    $cols = [];
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "`");
    if ($r) while ($x = mysqli_fetch_assoc($r)) $cols[strtolower($x['Field'])] = $x['Field'];
    return $cols;
}
function pick($cols, $cands) {
    foreach ($cands as $c) if (isset($cols[$c])) return $cols[$c];
    return null;
}
function q($col) { return "`" . str_replace('`', '', $col) . "`"; }
function photo_url($v, $dir = null) {
    global $CFG;
    $v = trim((string) $v);
    if ($v === '') return '';
    if (preg_match('#^(https?:)?//#', $v) || strpos($v, '/') !== false) return $v;
    return ($dir ?: $CFG['upload_dir']) . $v;
}

/*
|--------------------------------------------------------------------------
| DETECT SCHEMA & AUTO-ADD SETTINGS COLUMNS
|--------------------------------------------------------------------------
*/
$schCols = table_cols($conn, $CFG['schools_table']);
if (!isset($schCols['logo'])) { @mysqli_query($conn, "ALTER TABLE `{$CFG['schools_table']}` ADD COLUMN `logo` VARCHAR(255) NULL"); }
if (!isset($schCols['card_expiry_date'])) { @mysqli_query($conn, "ALTER TABLE `{$CFG['schools_table']}` ADD COLUMN `card_expiry_date` VARCHAR(7) NULL"); }
$schCols = table_cols($conn, $CFG['schools_table']); // refresh

$sCols = table_cols($conn, $CFG['students_table']);
$cCols = table_cols($conn, $CFG['classes_table']);

$col_code  = pick($sCols, ['student_code', 'student_id', 'admission_no', 'admission_number', 'reg_no', 'code']);
$col_sex   = pick($sCols, ['sex', 'gender']);
$col_photo = pick($sCols, ['photo', 'image', 'picture', 'profile_photo', 'avatar']);
$col_class = pick($sCols, ['class_id']);
$col_ayid  = pick($sCols, ['academic_year_id']);
$col_ay    = pick($sCols, ['academic_year', 'year']);

// name expression
$col_fullname = pick($sCols, ['full_name', 'student_name', 'name']);
if ($col_fullname) {
    $name_expr = "s." . q($col_fullname);
} else {
    $fn = pick($sCols, ['first_name', 'firstname']);
    $mn = pick($sCols, ['middle_name', 'middlename']);
    $ln = pick($sCols, ['last_name', 'lastname', 'surname']);
    $parts = [];
    foreach ([$fn, $mn, $ln] as $p) if ($p) $parts[] = "COALESCE(s." . q($p) . ",'')";
    $name_expr = $parts ? "TRIM(CONCAT_WS(' ', " . implode(", ", $parts) . "))" : "''";
}

if (!$col_photo && $sCols) {
    if (@mysqli_query($conn, "ALTER TABLE `{$CFG['students_table']}` ADD COLUMN `photo` VARCHAR(255) NULL")) {
        $col_photo = 'photo';
    }
}
$class_name_col = pick($cCols, ['class_name', 'name', 'title']);

/*
|--------------------------------------------------------------------------
| SCHOOL DETAILS & SETTINGS
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['csrf_cards'])) $_SESSION['csrf_cards'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_cards'];

$school_phone = '';
$school_row_email = '';
$school_logo = 'logo.png'; // Default fallback
$card_expiry = ''; 

if ($schCols) {
    $stmt = @mysqli_prepare($conn, "SELECT * FROM `{$CFG['schools_table']}` WHERE id = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $school_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        
        if ($row) {
            $pc = pick($schCols, ['phone', 'school_phone', 'contact', 'phone_number', 'telephone', 'tel']);
            $ec = pick($schCols, ['email', 'school_email']);
            
            if ($pc) $school_phone = (string) $row[$pc];
            if ($ec) $school_row_email = (string) $row[$ec];
            
            if (isset($row['logo']) && !empty($row['logo'])) {
                $school_logo = photo_url($row['logo'], $CFG['school_logo_dir']);
            }
            if (isset($row['card_expiry_date']) && !empty($row['card_expiry_date'])) {
                $card_expiry = $row['card_expiry_date']; // Format YYYY-MM
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| HANDLE CARD SETTINGS UPDATE
|--------------------------------------------------------------------------
*/
$flash = $_SESSION['flash_cards'] ?? null;
unset($_SESSION['flash_cards']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_settings') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Security check failed.'];
    } else {
        // Expiry logic
        $expiry_setting = '';
        if (empty($_POST['never_expire'])) {
            $exp_m = $_POST['exp_month'] ?? '';
            $exp_y = $_POST['exp_year'] ?? '';
            if ($exp_m && $exp_y) {
                $expiry_setting = $exp_y . '-' . str_pad($exp_m, 2, '0', STR_PAD_LEFT); 
            }
        }

        // Logo upload logic
        $logo_filename = null;
        if (!empty($_FILES['school_logo']['name'])) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['school_logo']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (isset($allowed[$mime])) {
                $dir = __DIR__ . '/' . $CFG['school_logo_dir'];
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $logo_filename = 'logo_' . $school_id . '_' . time() . '.' . $allowed[$mime];
                if (@move_uploaded_file($_FILES['school_logo']['tmp_name'], $dir . $logo_filename)) {
                    // Success
                } else {
                    $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Could not upload logo. Check folder permissions.'];
                    $logo_filename = null;
                }
            } else {
                $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Invalid logo format. Use JPG, PNG, or WEBP.'];
            }
        }

        // Update DB
        $sql_update = "UPDATE `{$CFG['schools_table']}` SET `card_expiry_date` = ?";
        $types = "s";
        $params = [$expiry_setting];
        
        if ($logo_filename) {
            $sql_update .= ", `logo` = ?";
            $types .= "s";
            $params[] = $logo_filename;
        }
        $sql_update .= " WHERE id = ?";
        $types .= "i";
        $params[] = $school_id;

        $stmt = @mysqli_prepare($conn, $sql_update);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            if (mysqli_stmt_execute($stmt)) {
                if (!isset($_SESSION['flash_cards'])) {
                    $_SESSION['flash_cards'] = ['type' => 'success', 'msg' => 'Card settings updated successfully.'];
                }
            } else {
                $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Database update failed.'];
            }
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: school-student-cards.php");
    exit;
}

$contact_email = $school_row_email !== '' ? $school_row_email : $school_email;

/*
|--------------------------------------------------------------------------
| FILTERS (class + academic year)
|--------------------------------------------------------------------------
*/
$sel_class = isset($_REQUEST['class_id']) ? (int) $_REQUEST['class_id'] : 0;
$sel_year  = isset($_REQUEST['year']) ? trim((string) $_REQUEST['year']) : '';

// Classes of this school
$classes = [];
if ($cCols) {
    $label = $class_name_col ? q($class_name_col) : "id";
    $stmt = @mysqli_prepare($conn, "SELECT id, $label AS label FROM `{$CFG['classes_table']}` WHERE school_id = ? ORDER BY label");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $school_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($r = mysqli_fetch_assoc($res))) $classes[(int) $r['id']] = $r['label'];
        mysqli_stmt_close($stmt);
    }
}

// Academic years
$years = []; 
$year_is_id = false;
if ($col_ayid) {
    $yCols = table_cols($conn, $CFG['years_table']);
    if ($yCols) {
        $ylabel = pick($yCols, ['year_name', 'academic_year', 'name', 'title', 'year', 'label']);
        $ysql = "SELECT id, " . ($ylabel ? q($ylabel) : "id") . " AS label FROM `{$CFG['years_table']}`";
        $has_school = isset($yCols['school_id']);
        if ($has_school) $ysql .= " WHERE school_id = ?";
        $ysql .= " ORDER BY id DESC";
        $stmt = @mysqli_prepare($conn, $ysql);
        if ($stmt) {
            if ($has_school) mysqli_stmt_bind_param($stmt, "i", $school_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            while ($res && ($r = mysqli_fetch_assoc($res))) $years[(string) $r['id']] = $r['label'];
            mysqli_stmt_close($stmt);
            $year_is_id = true;
        }
    }
}
if (!$year_is_id && $col_ay) {
    $stmt = @mysqli_prepare($conn, "SELECT DISTINCT " . q($col_ay) . " AS y FROM `{$CFG['students_table']}` WHERE school_id = ? AND " . q($col_ay) . " IS NOT NULL AND " . q($col_ay) . " <> '' ORDER BY y DESC");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $school_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($r = mysqli_fetch_assoc($res))) $years[(string) $r['y']] = $r['y'];
        mysqli_stmt_close($stmt);
    }
}
$year_filter_col = $year_is_id ? $col_ayid : $col_ay;

/*
|--------------------------------------------------------------------------
| PHOTO UPLOAD (POST)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_photo') {
    $back = "school-student-cards.php?class_id=" . $sel_class . "&year=" . urlencode($sel_year);
    $student_id = (int) ($_POST['student_id'] ?? 0);

    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Security check failed.'];
    } elseif (!$col_photo) {
        $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'No photo column exists.'];
    } elseif (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Upload failed.'];
    } elseif ($_FILES['photo']['size'] > $CFG['max_photo_bytes']) {
        $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Image too large (max 2MB).'];
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, " . q($col_photo) . " AS photo FROM `{$CFG['students_table']}` WHERE id = ? AND school_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ii", $student_id, $school_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $stu = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($_FILES['photo']['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if (!$stu) {
            $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Student not found.'];
        } elseif (!isset($allowed[$mime])) {
            $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Only JPG, PNG or WEBP allowed.'];
        } else {
            $dir = __DIR__ . '/' . $CFG['upload_dir'];
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $fname = 's' . $school_id . '_' . $student_id . '_' . time() . '.' . $allowed[$mime];
            if (@move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $fname)) {
                $path = $CFG['upload_dir'] . $fname;
                $stmt = mysqli_prepare($conn, "UPDATE `{$CFG['students_table']}` SET " . q($col_photo) . " = ? WHERE id = ? AND school_id = ?");
                mysqli_stmt_bind_param($stmt, "sii", $path, $student_id, $school_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                
                $old = (string) $stu['photo'];
                if ($old !== '' && strpos($old, $CFG['upload_dir']) === 0 && is_file(__DIR__ . '/' . $old)) @unlink(__DIR__ . '/' . $old);
                $_SESSION['flash_cards'] = ['type' => 'success', 'msg' => 'Student photo saved.'];
            } else {
                $_SESSION['flash_cards'] = ['type' => 'error', 'msg' => 'Could not save file. Check permissions.'];
            }
        }
    }
    header("Location: " . $back);
    exit;
}

/*
|--------------------------------------------------------------------------
| LOAD STUDENTS
|--------------------------------------------------------------------------
*/
$students = [];
$ready = ($sel_class > 0 && isset($classes[$sel_class]) && (empty($years) || $sel_year !== ''));
if ($ready && $sCols) {
    $sql = "SELECT s.id,
                   $name_expr AS sname,
                   " . ($col_code  ? "s." . q($col_code)  : "''") . " AS scode,
                   " . ($col_sex   ? "s." . q($col_sex)   : "''") . " AS ssex,
                   " . ($col_photo ? "s." . q($col_photo) : "''") . " AS sphoto
            FROM `{$CFG['students_table']}` s
            WHERE s.school_id = ?" . ($col_class ? " AND s." . q($col_class) . " = ?" : "");
    $types = "i"; $params = [$school_id];
    if ($col_class) { $types .= "i"; $params[] = $sel_class; }
    if ($year_filter_col && $sel_year !== '') {
        $sql .= " AND s." . q($year_filter_col) . " = ?";
        $types .= $year_is_id ? "i" : "s";
        $params[] = $year_is_id ? (int) $sel_year : $sel_year;
    }
    $sql .= " ORDER BY sname ASC";
    $stmt = @mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($r = mysqli_fetch_assoc($res))) $students[] = $r;
        mysqli_stmt_close($stmt);
    }
}

$class_label = $classes[$sel_class] ?? '';
$year_label  = $years[$sel_year] ?? $sel_year;

// Data for the JS card renderer
$js_students = [];
foreach ($students as $s) {
    $js_students[] = [
        'id'    => (int) $s['id'],
        'name'  => (string) $s['sname'],
        'code'  => (string) $s['scode'],
        'sex'   => (string) $s['ssex'],
        'photo' => photo_url($s['sphoto']),
    ];
}
$js_context = [
    'school'  => $school_name,
    'code'    => $school_code,
    'class'   => $class_label,
    'year'    => $year_label,
    'phone'   => $school_phone,
    'email'   => $contact_email,
    'logo'    => $school_logo, 
    'expiry'  => $card_expiry, // Empty string if never
];

$students_count = count($students);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Cards | Educ Bridge</title>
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
            --sidebar-bg: #ffffff; --sidebar-hover: rgba(37,99,235,0.06); --sidebar-active: rgba(37,99,235,0.10);
            --sidebar-text: #475569; --sidebar-text-active: #0f172a; --sidebar-border: #e2e8f0; --sidebar-title: #94a3b8;
            --sidebar-avatar-from: #2563eb; --sidebar-avatar-to: #7c3aed;
            --sidebar-badge-bg: rgba(37,99,235,0.12); --sidebar-badge-fg: #2563eb;
            --bg-body: #f8fafc; --bg-card: #ffffff; --bg-alt: #f1f5f9;
            --text-primary: #0f172a; --text-secondary: #475569; --text-muted: #64748b;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06); --shadow-md: 0 4px 12px rgba(0,0,0,0.07);
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.08); --shadow-sidebar: 0 0 30px rgba(0,0,0,0.05);
            --transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
            
            /* Navy Brand Colors */
            --brand-navy: #1A365D;
            --brand-navy-light: #2A5585;
            --brand-slate: #64748b;
        }
        [data-theme="dark"] {
            --primary: #3b82f6; --primary-dark: #2563eb; --primary-light: #1e3a5f;
            --success: #34d399; --success-light: rgba(16,185,129,0.15);
            --warning: #fbbf24; --warning-light: rgba(245,158,11,0.18);
            --danger: #f87171; --danger-light: rgba(239,68,68,0.15);
            --sidebar-bg: #0f172a; --sidebar-hover: rgba(255,255,255,0.06); --sidebar-active: rgba(59,130,246,0.18);
            --sidebar-text: #cbd5e1; --sidebar-text-active: #ffffff; --sidebar-border: rgba(255,255,255,0.08); --sidebar-title: #94a3b8;
            --sidebar-avatar-from: #3b82f6; --sidebar-avatar-to: #8b5cf6;
            --sidebar-badge-bg: rgba(59,130,246,0.2); --sidebar-badge-fg: #93c5fd;
            --bg-body: #0b1120; --bg-card: #1e293b; --bg-alt: #1a2332;
            --text-primary: #f1f5f9; --text-secondary: #cbd5e1; --text-muted: #94a3b8;
            --border-color: #334155;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.3); --shadow-md: 0 4px 12px rgba(0,0,0,0.4);
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.5); --shadow-sidebar: 0 0 30px rgba(0,0,0,0.4);
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        html, body { min-height: 100vh; }
        body { font-family:'Inter',sans-serif; background:var(--bg-body); color:var(--text-primary); transition:background .4s ease,color .4s ease; overflow-x:hidden; }
        .layout { display:flex; min-height:100vh; }

        /* SIDEBAR */
        .sidebar { width:260px; background:var(--sidebar-bg); color:var(--sidebar-text); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; transition:background .4s ease,color .4s ease,transform .3s ease,border-color .4s ease; border-right:1px solid var(--sidebar-border); box-shadow:var(--shadow-sidebar); }
        .sidebar-header { padding:22px 22px 18px; border-bottom:1px solid var(--sidebar-border); display:flex; align-items:center; gap:12px; }
        .sidebar-header img { width:42px; height:42px; object-fit:contain; border-radius:50%; border:2px solid var(--sidebar-border); padding:2px; background:#fff; }
        .sidebar-brand { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:var(--text-primary); line-height:1.2; }
        .sidebar-brand span { color:var(--primary); }
        .sidebar-brand small { display:block; font-size:11px; font-weight:500; color:var(--text-muted); letter-spacing:.4px; margin-top:2px; text-transform:uppercase; }
        .sidebar-nav { flex:1; padding:18px 12px; overflow-y:auto; }
        .nav-section-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.8px; color:var(--sidebar-title); padding:12px 14px 8px; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:11px 14px; color:var(--sidebar-text); text-decoration:none; font-size:14px; font-weight:500; border-radius:10px; margin-bottom:4px; transition:var(--transition); position:relative; }
        .nav-item i.nav-icon { width:20px; text-align:center; font-size:15px; color:var(--sidebar-text); transition:var(--transition); }
        .nav-item:hover { background:var(--sidebar-hover); color:var(--sidebar-text-active); }
        .nav-item:hover i.nav-icon, .nav-item.active i.nav-icon { color:var(--primary); }
        .nav-item.active { background:var(--sidebar-active); color:var(--sidebar-text-active); }
        .nav-item.active::before { content:''; position:absolute; left:0; top:8px; bottom:8px; width:3px; background:var(--primary); border-radius:0 4px 4px 0; }
        .nav-item .nav-badge { margin-left:auto; background:var(--sidebar-badge-bg); color:var(--sidebar-badge-fg); font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:50px; line-height:1.5; }
        .sidebar-profile { border-top:1px solid var(--sidebar-border); padding:16px 18px; display:flex; align-items:center; gap:12px; }
        .sidebar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,var(--sidebar-avatar-from),var(--sidebar-avatar-to)); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:15px; font-weight:700; flex-shrink:0; box-shadow:0 4px 12px rgba(37,99,235,.35); }
        .sidebar-profile-info { flex:1; min-width:0; }
        .sidebar-profile-info .p-name { font-size:13.5px; font-weight:600; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-profile-info .p-role { font-size:11.5px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-logout { width:34px; height:34px; border-radius:8px; background:var(--danger-light); color:var(--danger); display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:13px; flex-shrink:0; transition:var(--transition); }
        .sidebar-logout:hover { background:var(--danger); color:#fff; }

        /* MAIN */
        .main { flex:1; margin-left:260px; min-height:100vh; display:flex; flex-direction:column; min-width:0; }
        .topbar { background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:14px 28px; display:flex; align-items:center; justify-content:space-between; gap:16px; position:sticky; top:0; z-index:50; }
        .topbar-left { display:flex; align-items:center; gap:14px; }
        .hamburger { display:none; width:40px; height:40px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-secondary); align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); }
        .hamburger:hover { border-color:var(--primary); color:var(--primary); }
        .page-title { font-family:'Poppins',sans-serif; font-size:20px; font-weight:700; letter-spacing:-.4px; }
        .page-subtitle { font-size:13px; color:var(--text-muted); margin-top:2px; }
        .topbar-actions { display:flex; align-items:center; gap:10px; }
        .topbar-btn { width:42px; height:42px; border-radius:50%; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); text-decoration:none; }
        .topbar-btn:hover { border-color:var(--primary); color:var(--primary); transform:translateY(-1px); }
        .topbar-btn.theme-btn:hover { transform:rotate(20deg); }
        .topbar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; box-shadow:0 4px 12px rgba(59,130,246,.3); }
        .content { padding:28px; flex:1; }

        /* SECTION CARD */
        .section-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; padding:26px; margin-bottom:24px; }
        .section-card-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; gap:12px; flex-wrap:wrap; }
        .section-card-header h3 { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; letter-spacing:-.3px; display:flex; align-items:center; gap:10px; }
        .section-card-header h3 i { color:var(--primary); font-size:17px; }

        /* FILTERS */
        .filter-form { display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end; }
        .field { display:flex; flex-direction:column; gap:6px; min-width:200px; flex:1; max-width:300px; }
        .field label { font-size:12.5px; font-weight:600; color:var(--text-secondary); }
        .field select, .field input[type="text"], .field input[type="file"] { padding:11px 14px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-primary); font-family:inherit; font-size:14px; outline:none; transition:var(--transition); }
        .field select:focus, .field input:focus { border-color:var(--primary); }
        .btn { display:inline-flex; align-items:center; gap:8px; padding:11px 20px; border-radius:10px; border:1.5px solid var(--primary); background:var(--primary); color:#fff; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:var(--transition); }
        .btn:hover { background:var(--primary-dark); border-color:var(--primary-dark); transform:translateY(-1px); }
        .btn.ghost { background:transparent; color:var(--primary); }
        .btn.ghost:hover { background:var(--primary-light); }
        .btn.sm { padding:8px 14px; font-size:13px; border-radius:9px; }

        /* ALERT */
        .alert { padding:13px 16px; border-radius:12px; font-size:14px; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
        .alert.success { background:var(--success-light); color:var(--success); border:1px solid var(--success); }
        .alert.error { background:var(--danger-light); color:var(--danger); border:1px solid var(--danger); }

        /* TABLE */
        .table-wrap { overflow-x:auto; border:1px solid var(--border-color); border-radius:12px; }
        table.data { width:100%; border-collapse:collapse; font-size:13.5px; min-width:980px; }
        table.data th { text-align:left; padding:13px 14px; background:var(--bg-alt); color:var(--text-muted); font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:.6px; border-bottom:1px solid var(--border-color); white-space:nowrap; }
        table.data td { padding:12px 14px; border-bottom:1px solid var(--border-color); color:var(--text-secondary); vertical-align:middle; }
        table.data tr:last-child td { border-bottom:none; }
        table.data tbody tr:hover { background:var(--sidebar-hover); }
        td.strong { color:var(--text-primary); font-weight:600; }
        .mono { font-family:'Courier New',monospace; font-size:12.5px; }
        .pill { display:inline-block; padding:3px 10px; border-radius:50px; font-size:11.5px; font-weight:700; background:var(--primary-light); color:var(--primary); }
        .thumb { width:46px; height:46px; border-radius:50%; object-fit:cover; border:2px solid var(--border-color); background:var(--bg-alt); display:block; }
        .thumb-empty { width:46px; height:46px; border-radius:50%; background:var(--bg-alt); border:2px dashed var(--border-color); color:var(--text-muted); display:flex; align-items:center; justify-content:center; font-size:16px; }
        .photo-cell { display:flex; align-items:center; gap:10px; }
        .photo-cell form { margin:0; }
        .photo-cell input[type=file] { display:none; }
        .actions-cell { white-space:nowrap; }

        .empty-state { text-align:center; padding:44px 16px; color:var(--text-muted); }
        .empty-state i { font-size:42px; opacity:.35; margin-bottom:12px; display:block; }

        /* MODAL (card preview / print) */
        .card-modal { display:none; position:fixed; inset:0; background:rgba(15,23,42,.6); z-index:200; backdrop-filter:blur(3px); align-items:flex-start; justify-content:center; overflow:auto; padding:30px 16px; }
        .card-modal.show { display:flex; }
        .card-modal-box { background:var(--bg-card); border-radius:18px; padding:24px; width:100%; max-width:760px; box-shadow:var(--shadow-lg); }
        .modal-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; flex-wrap:wrap; }
        .modal-head h3 { font-family:'Poppins',sans-serif; font-size:17px; }
        .modal-head .row { display:flex; gap:10px; }

        /* ===== PROFESSIONAL ID CARD ===== */
        .cards-sheet { display:flex; flex-direction:column; gap:18px; align-items:center; }
        .card-pair { display:flex; gap:14px; flex-wrap:wrap; justify-content:center; page-break-inside:avoid; break-inside:avoid; }
        
        .id-card { 
            width:85.6mm; height:54mm; border-radius:2mm; position:relative; overflow:hidden; 
            font-family:'Inter',sans-serif; color:#1e293b; 
            box-shadow:0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1); 
            -webkit-print-color-adjust:exact; print-color-adjust:exact; 
            flex-shrink:0; background: #ffffff; border: 1px solid #e2e8f0;
        }
        
        /* Front Card Layout */
        .id-front { display: flex; flex-direction: column; }
        .id-front .header-band { 
            background: var(--brand-navy); color: #ffffff; 
            padding: 2.5mm 4mm; display: flex; justify-content: space-between; align-items: center;
        }
        .id-front .header-band .school-name { font-family:'Poppins',sans-serif; font-size:3mm; font-weight:700; text-transform:uppercase; letter-spacing: 0.2mm; }
        .id-front .header-band .header-code { font-family:'Courier New',monospace; font-size:2.5mm; opacity:0.8; font-weight:700; }
        
        .id-front .main-body { display:flex; gap:4mm; padding: 4mm; flex: 1; align-items: center; }
        
        .id-photo-wrap { 
            width: 22mm; height: 22mm; border-radius: 50%; padding: 0.6mm; 
            background: #f1f5f9; border: 1px solid #cbd5e1; flex-shrink: 0;
        }
        .id-photo { width:100%; height:100%; border-radius:50%; object-fit:cover; display:block; background:#e2e8f0; }
        .id-photo-placeholder { width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:8mm; }

        .id-details { flex:1; min-width:0; display: flex; flex-direction: column; justify-content: center; }
        .id-details .student-name { font-family:'Poppins',sans-serif; font-size:3.8mm; font-weight:700; line-height:1.1; color:var(--brand-navy); margin-bottom:2mm; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        
        .id-details .info-row { display: flex; font-size:2.6mm; line-height:1.4; margin-bottom:0.5mm; color: #475569; }
        .id-details .info-row .label { font-weight:600; width: 12mm; color: var(--brand-navy); }
        .id-details .info-row .value { font-weight: 500; color: #0f172a; }

        /* Front Footer (Navy) */
        .id-front .footer-band {
            background: var(--brand-navy); height: 3mm; width: 100%;
        }

        /* Back Card Layout (All White) */
        .id-back { display:flex; flex-direction: column; background: #ffffff; }
        .id-back .body-content {
            display: flex; align-items: center; padding: 5mm; gap: 4mm; flex: 1; position: relative; height: 100%;
        }
        .id-back .watermark { 
            position:absolute; top:50%; left:50%; width:38mm; height:38mm; 
            transform:translate(-50%,-50%); object-fit:contain; opacity:0.06; 
            z-index:0; filter: grayscale(100%);
        }
        .id-back .qr-container { position:relative; z-index:1; width:24mm; height:24mm; background:#fff; padding:1.5mm; border-radius:2mm; border:1px solid #cbd5e1; flex-shrink:0; display:flex; align-items:center; justify-content:center; }
        .id-back .qr-container img, .id-back .qr-container canvas { width:100% !important; height:100% !important; }
        
        .id-back .info-text { position:relative; z-index:1; flex:1; font-size:2.5mm; line-height:1.5; color:#475569; }
        .id-back .info-text .title { font-family:'Poppins',sans-serif; font-weight:700; font-size:2.8mm; color:var(--brand-navy); margin-bottom:1.5mm; }
        .id-back .info-text .contact { margin-top:1.5mm; font-weight: 600; color: var(--brand-navy); font-size: 2.6mm; }
        .id-back .info-text .contact span { display: block; margin-top: 0.5mm; color: #475569; font-weight: 500;}
        
        .id-back .info-text .expiry-text { margin-top: 2mm; font-size: 2.4mm; font-weight: 700; color: #b91c1c; }

        .overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,.5); z-index:90; backdrop-filter:blur(2px); }
        .overlay.show { display:block; }

        @media (max-width:900px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); box-shadow:0 0 40px rgba(0,0,0,.2); }
            .main { margin-left:0; }
            .hamburger { display:flex; }
        }
        @media (max-width:600px) {
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
            .page-title { font-size:17px; }
            .section-card { padding:18px; }
            .field { max-width:none; }
        }

        /* PRINT: each student on its own page */
        @page { size: A4; margin: 20mm; }
        @media print {
            body { background:#fff !important; overflow:visible; }
            .layout, .overlay, .modal-head, .section-card { display:none !important; }
            .card-modal { display:block !important; position:static; background:none; padding:0; backdrop-filter:none; overflow:visible; }
            .card-modal-box { box-shadow:none; padding:0; max-width:none; background:none; }
            .id-card { box-shadow:none; border: 1px solid #cbd5e1; }
            .cards-sheet { display: block; }
            
            .card-pair {
                display: flex; flex-direction: column; justify-content: center; align-items: center;
                gap: 15mm; padding-top: 20mm; page-break-after: always; break-after: page;
            }
            .card-pair:last-child { page-break-after: auto; break-after: auto; }
        }
    </style>
</head>
<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="Educ Bridge">
            <div class="sidebar-brand">
                Educ<span>Bridge</span>
                <small><?= htmlspecialchars($short_school); ?></small>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-title">Overview</div>
            <a href="school-dashboard.php" class="nav-item"><i class="fas fa-th-large nav-icon"></i> Dashboard</a>

            <div class="nav-section-title">Academics</div>
            <a href="school-academic-levels.php" class="nav-item"><i class="fas fa-graduation-cap nav-icon"></i> Academic Level</a>
            <a href="school-students.php" class="nav-item"><i class="fas fa-user-graduate nav-icon"></i> Students</a>
            <a href="school-student-cards.php" class="nav-item active"><i class="fas fa-id-card nav-icon"></i> Student Cards</a>
            <a href="school-teachers.php" class="nav-item"><i class="fas fa-chalkboard-teacher nav-icon"></i> Teachers</a>
            <a href="school-classes.php" class="nav-item"><i class="fas fa-layer-group nav-icon"></i> Classes</a>
            <a href="school-subjects.php" class="nav-item"><i class="fas fa-book nav-icon"></i> Subjects</a>

            <div class="nav-section-title">Communication</div>
            <a href="school-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>
            <a href="school-events.php" class="nav-item"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>

            <div class="nav-section-title">System</div>
            <a href="school-reports.php" class="nav-item"><i class="fas fa-chart-line nav-icon"></i> Reports</a>
            <a href="academic-reports.php" class="nav-item"><i class="fas fa-file-alt nav-icon"></i> Academic Reports</a>
            <a href="school-settings.php" class="nav-item"><i class="fas fa-cog nav-icon"></i> Settings</a>
        </nav>

        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= htmlspecialchars($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($school_admin); ?></div>
                <div class="p-role"><?= htmlspecialchars($short_school); ?></div>
            </div>
            <a href="school-student-cards.php?logout=1" class="sidebar-logout" title="Logout" aria-label="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <!-- MAIN -->
    <div class="main">

        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Student Cards</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme" title="Toggle theme"><i class="fas fa-moon"></i></button>
                <a href="school-announcements.php" class="topbar-btn" title="Announcements"><i class="fas fa-bell"></i></a>
                <div class="topbar-avatar" title="<?= htmlspecialchars($school_admin); ?>"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <?php if ($flash): ?>
                <div class="alert <?= $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                    <i class="fas <?= $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?= htmlspecialchars($flash['msg']); ?>
                </div>
            <?php endif; ?>

            <!-- CARD SETTINGS SECTION -->
            <div class="section-card" style="border-left: 4px solid var(--primary);">
                <div class="section-card-header">
                    <h3><i class="fas fa-cog"></i> Card Settings (Logo & Expiry)</h3>
                </div>
                <form method="post" enctype="multipart/form-data" class="filter-form">
                    <input type="hidden" name="action" value="update_settings">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">
                    
                    <div class="field">
                        <label>School Logo (Watermark)</label>
                        <input type="file" name="school_logo" accept="image/png,image/jpeg,image/webp">
                        <small style="color:var(--text-muted); font-size:11px; margin-top:4px;">Current: <?= $school_logo !== 'logo.png' ? 'Custom Uploaded' : 'System Default'; ?></small>
                    </div>

                    <div class="field">
                        <label>Card Expiry</label>
                        <div style="display:flex; gap:10px; align-items:center;">
                            <select name="exp_month" style="flex:1;">
                                <option value="">Month</option>
                                <?php for($i=1; $i<=12; $i++): 
                                    $m = str_pad($i, 2, '0', STR_PAD_LEFT);
                                    $sel = (substr($card_expiry, 5, 2) == $m) ? 'selected' : '';
                                ?>
                                    <option value="<?= $m ?>" <?= $sel ?>><?= date('F', mktime(0,0,0,$i, 1)) ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="exp_year" style="flex:1;">
                                <option value="">Year</option>
                                <?php for($i=date('Y'); $i<=date('Y')+5; $i++): 
                                    $sel = (substr($card_expiry, 0, 4) == $i) ? 'selected' : '';
                                ?>
                                    <option value="<?= $i ?>" <?= $sel ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-weight:500; cursor:pointer;">
                            <input type="checkbox" name="never_expire" value="1" <?= empty($card_expiry) ? 'checked' : ''; ?>>
                            Never Expire
                        </label>
                    </div>

                    <button type="submit" class="btn" style="height: 42px;"><i class="fas fa-save"></i> Save Settings</button>
                </form>
            </div>

            <!-- FILTERS -->
            <div class="section-card">
                <div class="section-card-header">
                    <h3><i class="fas fa-filter"></i> Select Class &amp; Academic Year</h3>
                </div>

                <form method="get" class="filter-form">
                    <div class="field">
                        <label for="class_id">Class</label>
                        <select name="class_id" id="class_id" required>
                            <option value="">— Select class —</option>
                            <?php foreach ($classes as $cid => $clabel): ?>
                                <option value="<?= (int) $cid; ?>" <?= $cid === $sel_class ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($clabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="year">Academic Year</label>
                        <select name="year" id="year" <?= $years ? 'required' : ''; ?>>
                            <option value="">— Select academic year —</option>
                            <?php foreach ($years as $yv => $yl): ?>
                                <option value="<?= htmlspecialchars((string) $yv); ?>" <?= (string) $yv === $sel_year ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars((string) $yl); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn"><i class="fas fa-search"></i> Show Students</button>
                </form>
            </div>

            <!-- LIST -->
            <div class="section-card">
                <div class="section-card-header">
                    <h3>
                        <i class="fas fa-id-card"></i> Students
                        <?php if ($ready): ?>
                            <span class="pill"><?= $students_count; ?></span>
                        <?php endif; ?>
                    </h3>
                    
                    <!-- ACTION BUTTONS -->
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <a href="school-import-photoes.php" class="btn ghost sm">
                            <i class="fas fa-folder-open"></i> Bulk Import Photos
                        </a>
                        
                        <?php if ($ready && $students_count > 0): ?>
                            <button type="button" class="btn ghost sm" onclick="openCards(null)">
                                <i class="fas fa-print"></i> Print All Cards
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!$ready): ?>
                    <div class="empty-state">
                        <i class="fas fa-hand-pointer"></i>
                        <p>Select a class and an academic year above<br>to see the students and print their cards.</p>
                    </div>

                <?php elseif ($students_count === 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-slash"></i>
                        <p>No students found in <strong><?= htmlspecialchars($class_label); ?></strong>
                           <?= $year_label !== '' ? 'for ' . htmlspecialchars((string) $year_label) : ''; ?>.</p>
                    </div>

                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Photo</th>
                                    <th>Student Name</th>
                                    <th>Student Code</th>
                                    <th>School</th>
                                    <th>Class</th>
                                    <th>Academic Year</th>
                                    <th>Sex</th>
                                    <th>Card</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($students as $i => $s):
                                $purl = photo_url($s['sphoto']); ?>
                                <tr>
                                    <td><?= $i + 1; ?></td>
                                    <td>
                                        <div class="photo-cell">
                                            <?php if ($purl): ?>
                                                <img class="thumb" src="<?= htmlspecialchars($purl); ?>" alt="">
                                            <?php else: ?>
                                                <div class="thumb-empty"><i class="fas fa-user"></i></div>
                                            <?php endif; ?>

                                            <?php if ($col_photo): ?>
                                            <form method="post" enctype="multipart/form-data">
                                                <input type="hidden" name="action" value="upload_photo">
                                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">
                                                <input type="hidden" name="student_id" value="<?= (int) $s['id']; ?>">
                                                <input type="hidden" name="class_id" value="<?= (int) $sel_class; ?>">
                                                <input type="hidden" name="year" value="<?= htmlspecialchars($sel_year); ?>">
                                                <input type="file" name="photo" id="f<?= (int) $s['id']; ?>" accept="image/jpeg,image/png,image/webp"
                                                       onchange="this.form.submit()">
                                                <label for="f<?= (int) $s['id']; ?>" class="btn ghost sm" style="cursor:pointer;">
                                                    <i class="fas fa-upload"></i> <?= $purl ? 'Update' : 'Upload'; ?>
                                                </label>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="strong"><?= htmlspecialchars($s['sname']); ?></td>
                                    <td class="mono"><?= htmlspecialchars($s['scode']); ?></td>
                                    <td><?= htmlspecialchars($school_name); ?></td>
                                    <td><?= htmlspecialchars($class_label); ?></td>
                                    <td><?= htmlspecialchars((string) $year_label); ?></td>
                                    <td><?= htmlspecialchars($s['ssex']); ?></td>
                                    <td class="actions-cell">
                                        <button type="button" class="btn sm" onclick="openCards(<?= (int) $s['id']; ?>)">
                                            <i class="fas fa-print"></i> Print Card
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<!-- CARD PREVIEW / PRINT -->
<div class="card-modal" id="cardModal">
    <div class="card-modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-id-card" style="color:var(--primary)"></i> Card Preview</h3>
            <div class="row">
                <button type="button" class="btn sm" onclick="window.print()"><i class="fas fa-print"></i> Print PDF</button>
                <button type="button" class="btn ghost sm" onclick="closeCards()"><i class="fas fa-times"></i> Close</button>
            </div>
        </div>
        <div class="cards-sheet" id="cardsSheet"></div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const STUDENTS = <?= json_encode($js_students, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    const CTX = <?= json_encode($js_context, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;

    // ===== THEME =====
    (function () {
        const html = document.documentElement;
        const toggle = document.getElementById('themeToggle');
        const icon = toggle.querySelector('i');
        function applyTheme(theme) {
            html.setAttribute('data-theme', theme);
            try { localStorage.setItem('educbridge-theme', theme); } catch (e) {}
            icon.classList.toggle('fa-sun', theme === 'dark');
            icon.classList.toggle('fa-moon', theme !== 'dark');
        }
        let saved = 'light';
        try { saved = localStorage.getItem('educbridge-theme') || 'light'; } catch (e) {}
        applyTheme(saved);
        toggle.addEventListener('click', () => applyTheme(html.getAttribute('data-theme') === 'light' ? 'dark' : 'light'));
    })();

    // ===== SIDEBAR (mobile) =====
    (function () {
        const hamburger = document.getElementById('hamburger');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const open = () => { sidebar.classList.add('open'); overlay.classList.add('show'); };
        const close = () => { sidebar.classList.remove('open'); overlay.classList.remove('show'); };
        hamburger.addEventListener('click', () => sidebar.classList.contains('open') ? close() : open());
        overlay.addEventListener('click', close);
    })();

    // ===== CARDS =====
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function qrText(s) {
        return [
            'STUDENT IDENTIFICATION',
            'School: ' + CTX.school,
            'Student Name: ' + s.name,
            'Student ID: ' + s.code,
            'Class: ' + CTX.class,
            'Contact: ' + (CTX.phone || CTX.email)
        ].join('\n');
    }

    function cardHTML(s, idx) {
        const photo = s.photo
            ? '<img class="id-photo" src="' + esc(s.photo) + '" alt="">'
            : '<div class="id-photo-placeholder"><i class="fas fa-user"></i></div>';
            
        const contactInfo = [];
        if (CTX.phone) contactInfo.push(esc(CTX.phone));
        if (CTX.email) contactInfo.push(esc(CTX.email));

        // Format Expiry if exists (YYYY-MM -> Month YYYY)
        let expiryHTML = '';
        if (CTX.expiry) {
            const parts = CTX.expiry.split('-');
            if (parts.length === 2) {
                const d = new Date(parts[0], parts[1] - 1);
                const m = d.toLocaleString('default', { month: 'short' });
                expiryHTML = '<div class="expiry-text">Expires: ' + m + ' ' + parts[0] + '</div>';
            }
        }

        return '' +
        '<div class="card-pair">' +
          // FRONT OF CARD
          '<div class="id-card id-front">' +
            '<div class="header-band">' +
                '<div class="school-name">' + esc(CTX.school) + '</div>' +
                '<div class="header-code">' + esc(s.code) + '</div>' + // Student code in header
            '</div>' +
            '<div class="main-body">' +
                '<div class="id-photo-wrap">' + photo + '</div>' +
                '<div class="id-details">' +
                    '<div class="student-name">' + esc(s.name) + '</div>' +
                    // Student ID removed from here as it's now in the header
                    '<div class="info-row"><div class="label">Class</div><div class="value">' + esc(CTX.class) + '</div></div>' +
                    '<div class="info-row"><div class="label">Year</div><div class="value">' + esc(CTX.year) + '</div></div>' +
                    '<div class="info-row"><div class="label">Gender</div><div class="value">' + esc(s.sex) + '</div></div>' +
                '</div>' +
            '</div>' +
            '<div class="footer-band"></div>' +
          '</div>' +

          // BACK OF CARD (ALL WHITE)
          '<div class="id-card id-back">' +
            '<div class="body-content">' +
                '<img class="watermark" src="' + esc(CTX.logo) + '" alt="">' +
                '<div class="qr-container" id="qr' + idx + '"></div>' +
                '<div class="info-text">' +
                    '<div class="title"> This Student Card If found, please return to:</div>' +
                    '<div>' + esc(CTX.school) +  '</div>' + 
                    '<div class="title"> Or Contact :</div>' +
                    '<div class="contact">' + (contactInfo.length ? contactInfo.join(' &bull; ') : 'Contact School Admin') + '</div>' +
                    expiryHTML +
                '</div>' +
            '</div>' +
          '</div>' +
        '</div>';
    }

    function openCards(studentId) {
        const list = studentId === null ? STUDENTS : STUDENTS.filter(s => s.id === studentId);
        if (!list.length) return;
        const sheet = document.getElementById('cardsSheet');
        sheet.innerHTML = list.map((s, i) => cardHTML(s, i)).join('');

        list.forEach((s, i) => {
            const el = document.getElementById('qr' + i);
            if (el && window.QRCode) {
                new QRCode(el, { text: qrText(s), width: 250, height: 250, correctLevel: QRCode.CorrectLevel.M });
            }
        });

        document.getElementById('cardModal').classList.add('show');
    }

    function closeCards() {
        document.getElementById('cardModal').classList.remove('show');
        document.getElementById('cardsSheet').innerHTML = '';
    }
    document.getElementById('cardModal').addEventListener('click', function (e) { if (e.target === this) closeCards(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeCards(); });
</script>

</body>
</html>
