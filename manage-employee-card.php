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
    'teachers_table'   => 'teachers',
    'schools_table'    => 'schools',
    'teacher_photo_dir'=> 'uploads/teachers/',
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
    if (preg_match('#^(https?:)?//#', $v) || strpos($v, '/') !== false) {
        $clean = ltrim(str_replace('\\', '/', $v), '/');
        return is_file(__DIR__ . '/' . $clean) ? $clean : '';
    }
    $rel = ($dir ?: $CFG['teacher_photo_dir']) . $v;
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

/*
|--------------------------------------------------------------------------
| DETECT SCHEMA & AUTO-ADD EMPLOYEE CARD SETTINGS COLUMNS
|--------------------------------------------------------------------------
*/
$schCols = table_cols($conn, $CFG['schools_table']);
if (!isset($schCols['logo'])) {
    @mysqli_query($conn, "ALTER TABLE `{$CFG['schools_table']}` ADD COLUMN `logo` VARCHAR(255) NULL");
}
if (!isset($schCols['emp_card_watermark_mode'])) {
    @mysqli_query($conn, "ALTER TABLE `{$CFG['schools_table']}` ADD COLUMN `emp_card_watermark_mode` ENUM('photo','text','both') NOT NULL DEFAULT 'photo'");
}
if (!isset($schCols['emp_card_watermark_text'])) {
    @mysqli_query($conn, "ALTER TABLE `{$CFG['schools_table']}` ADD COLUMN `emp_card_watermark_text` VARCHAR(120) NULL");
}
if (!isset($schCols['emp_card_expiry_date'])) {
    @mysqli_query($conn, "ALTER TABLE `{$CFG['schools_table']}` ADD COLUMN `emp_card_expiry_date` VARCHAR(7) NULL");
}
$schCols = table_cols($conn, $CFG['schools_table']);

$tCols = table_cols($conn, $CFG['teachers_table']);
$col_avatar = pick($tCols, ['avatar', 'photo', 'image', 'picture', 'profile_photo']);
if (!$col_avatar && $tCols) {
    if (@mysqli_query($conn, "ALTER TABLE `{$CFG['teachers_table']}` ADD COLUMN `avatar` VARCHAR(255) NULL")) {
        $col_avatar = 'avatar';
    }
}
$col_staff_code = pick($tCols, ['staff_id', 'employee_id', 'teacher_code', 'code']);

/*
|--------------------------------------------------------------------------
| SCHOOL DETAILS & EMPLOYEE CARD SETTINGS
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['csrf_emp_cards'])) $_SESSION['csrf_emp_cards'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_emp_cards'];

$school_phone     = '';
$school_row_email = '';
$school_logo      = 'logo.png';
$watermark_mode   = 'photo'; // 'photo' | 'text' | 'both'
$watermark_text   = $school_name;
$card_expiry      = '';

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

            if (!empty($row['logo'])) {
                $resolved = photo_url($row['logo'], $CFG['school_logo_dir']);
                if ($resolved !== '') $school_logo = $resolved;
            }
            if (!empty($row['emp_card_watermark_mode']) && in_array($row['emp_card_watermark_mode'], ['photo','text','both'], true)) {
                $watermark_mode = $row['emp_card_watermark_mode'];
            }
            if (isset($row['emp_card_watermark_text']) && trim((string)$row['emp_card_watermark_text']) !== '') {
                $watermark_text = trim((string)$row['emp_card_watermark_text']);
            }
            if (!empty($row['emp_card_expiry_date'])) {
                $card_expiry = (string) $row['emp_card_expiry_date'];
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| HANDLE EMPLOYEE CARD SETTINGS UPDATE (POST)
|--------------------------------------------------------------------------
*/
$flash = $_SESSION['flash_emp_cards'] ?? null;
unset($_SESSION['flash_emp_cards']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_card_settings') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Security check failed.'];
    } else {
        $mode_in = $_POST['watermark_mode'] ?? 'photo';
        if (!in_array($mode_in, ['photo', 'text', 'both'], true)) {
            $mode_in = 'photo';
        }
        $wm_text_in = trim((string) ($_POST['watermark_text'] ?? ''));
        if ($wm_text_in === '') {
            $wm_text_in = $school_name;
        }

        // Expiry logic
        $expiry_setting = '';
        if (empty($_POST['never_expire'])) {
            $exp_m = $_POST['exp_month'] ?? '';
            $exp_y = $_POST['exp_year'] ?? '';
            if ($exp_m !== '' && $exp_y !== '') {
                $expiry_setting = $exp_y . '-' . str_pad($exp_m, 2, '0', STR_PAD_LEFT);
            }
        }

        // Optional watermark logo upload
        $logo_filename = null;
        if (!empty($_FILES['school_logo']['name']) && $_FILES['school_logo']['error'] === UPLOAD_ERR_OK) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['school_logo']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (isset($allowed[$mime])) {
                $dir = __DIR__ . '/' . $CFG['school_logo_dir'];
                if (!is_dir($dir)) @mkdir($dir, 0755, true);
                $logo_filename = 'logo_' . $school_id . '_' . time() . '.' . $allowed[$mime];
                if (!@move_uploaded_file($_FILES['school_logo']['tmp_name'], $dir . $logo_filename)) {
                    $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Could not upload watermark logo. Check folder permissions.'];
                    $logo_filename = null;
                }
            } else {
                $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Invalid image format. Use JPG, PNG, or WEBP.'];
            }
        }

        $sql_update = "UPDATE `{$CFG['schools_table']}`
                       SET `emp_card_watermark_mode` = ?,
                           `emp_card_watermark_text` = ?,
                           `emp_card_expiry_date`    = ?";
        $types  = "sss";
        $params = [$mode_in, $wm_text_in, $expiry_setting];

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
                if (!isset($_SESSION['flash_emp_cards'])) {
                    $_SESSION['flash_emp_cards'] = ['type' => 'success', 'msg' => 'Employee card watermark & settings saved successfully.'];
                }
            } else {
                $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Failed to save card settings.'];
            }
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: manage-employee-card.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| HANDLE TEACHER PHOTO UPLOAD / UPDATE (POST)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_teacher_photo') {
    $q_keep  = trim((string) ($_POST['q'] ?? ''));
    $back    = "manage-employee-card.php" . ($q_keep !== '' ? "?q=" . urlencode($q_keep) : "");
    $tid     = (int) ($_POST['teacher_id'] ?? 0);

    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Security check failed.'];
    } elseif (!$col_avatar) {
        $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'No photo column exists on teachers table.'];
    } elseif (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Photo upload failed.'];
    } elseif ($_FILES['photo']['size'] > $CFG['max_photo_bytes']) {
        $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Image too large (max 2MB).'];
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, " . q($col_avatar) . " AS avatar FROM `{$CFG['teachers_table']}` WHERE id = ? AND school_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ii", $tid, $school_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $tch = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($_FILES['photo']['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if (!$tch) {
            $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Teacher not found.'];
        } elseif (!isset($allowed[$mime])) {
            $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Only JPG, PNG, or WEBP allowed.'];
        } else {
            $dir = __DIR__ . '/' . $CFG['teacher_photo_dir'];
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $fname = 't' . $school_id . '_' . $tid . '_' . time() . '.' . $allowed[$mime];
            if (@move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $fname)) {
                $path = $CFG['teacher_photo_dir'] . $fname;
                $stmt = mysqli_prepare($conn, "UPDATE `{$CFG['teachers_table']}` SET " . q($col_avatar) . " = ? WHERE id = ? AND school_id = ?");
                mysqli_stmt_bind_param($stmt, "sii", $path, $tid, $school_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $old = (string) ($tch['avatar'] ?? '');
                if ($old !== '' && strpos($old, $CFG['teacher_photo_dir']) === 0 && is_file(__DIR__ . '/' . $old)) {
                    @unlink(__DIR__ . '/' . $old);
                }
                $_SESSION['flash_emp_cards'] = ['type' => 'success', 'msg' => 'Teacher photo updated for ID card.'];
            } else {
                $_SESSION['flash_emp_cards'] = ['type' => 'error', 'msg' => 'Could not save file. Check folder permissions.'];
            }
        }
    }
    header("Location: " . $back);
    exit;
}

$contact_email = $school_row_email !== '' ? $school_row_email : $school_email;

/*
|--------------------------------------------------------------------------
| FILTER & LOAD TEACHERS
|--------------------------------------------------------------------------
*/
$q_search        = trim((string) ($_GET['q'] ?? ''));
$preselect_tid   = isset($_GET['teacher_id']) ? (int) $_GET['teacher_id'] : 0;
$auto_open_print = (($_GET['print'] ?? '') === '1' && $preselect_tid > 0);

$where  = ["school_id = ?"];
$params = [$school_id];
$types  = "i";

if ($q_search !== '') {
    $where[]  = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $like     = "%{$q_search}%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types   .= "sss";
}

$sql = "SELECT id, name, email, phone"
     . ($col_avatar ? ", " . q($col_avatar) . " AS avatar" : ", '' AS avatar")
     . ($col_staff_code ? ", " . q($col_staff_code) . " AS staff_code" : ", '' AS staff_code")
     . " FROM `{$CFG['teachers_table']}` WHERE " . implode(" AND ", $where)
     . " ORDER BY name ASC";

$teachers = [];
$stmt = @mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $tid = (int) $r['id'];
        $raw_code = trim((string) ($r['staff_code'] ?? ''));
        $staff_id_val = $raw_code !== '' ? $raw_code : ('TCH-' . str_pad((string) $tid, 4, '0', STR_PAD_LEFT));
        $teachers[] = [
            'id'       => $tid,
            'name'     => (string) $r['name'],
            'staff_id' => $staff_id_val,
            'phone'    => (string) $r['phone'],
            'email'    => (string) $r['email'],
            'photo'    => photo_url($r['avatar'] ?? '', $CFG['teacher_photo_dir']),
        ];
    }
    mysqli_stmt_close($stmt);
}

$js_context = [
    'school'         => $school_name,
    'phone'          => $school_phone,
    'email'          => $contact_email,
    'logo'           => $school_logo,
    'watermark_mode' => $watermark_mode, // 'photo' | 'text' | 'both'
    'watermark_text' => $watermark_text,
    'expiry'         => $card_expiry,
];

$teachers_count = count($teachers);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Employee Cards | Educ Bridge</title>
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

        /* SETTINGS & FILTERS */
        .settings-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:18px; align-items:start; }
        .field { display:flex; flex-direction:column; gap:6px; }
        .field label { font-size:12.5px; font-weight:600; color:var(--text-secondary); }
        .field select, .field input[type="text"], .field input[type="file"] {
            padding:11px 14px; border-radius:10px; border:1.5px solid var(--border-color);
            background:var(--bg-body); color:var(--text-primary); font-family:inherit;
            font-size:14px; outline:none; transition:var(--transition); width:100%;
        }
        .field select:focus, .field input:focus { border-color:var(--primary); }

        .wm-options { display:flex; flex-direction:column; gap:8px; margin-top:2px; }
        .wm-radio {
            display:flex; align-items:center; gap:9px; padding:9px 12px;
            border:1.5px solid var(--border-color); border-radius:10px;
            background:var(--bg-body); cursor:pointer; font-size:13.5px; font-weight:500;
            transition:var(--transition);
        }
        .wm-radio:hover { border-color:var(--primary); }
        .wm-radio input { accent-color:var(--primary); width:16px; height:16px; }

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
        table.data { width:100%; border-collapse:collapse; font-size:13.5px; min-width:860px; }
        table.data th { text-align:left; padding:13px 14px; background:var(--bg-alt); color:var(--text-muted); font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:.6px; border-bottom:1px solid var(--border-color); white-space:nowrap; }
        table.data td { padding:12px 14px; border-bottom:1px solid var(--border-color); color:var(--text-secondary); vertical-align:middle; }
        table.data tr:last-child td { border-bottom:none; }
        table.data tbody tr:hover { background:var(--sidebar-hover); }
        td.strong { color:var(--text-primary); font-weight:600; }
        .mono { font-family:'Courier New',monospace; font-size:12.5px; font-weight:700; color:var(--brand-navy); }
        [data-theme="dark"] .mono { color:#93c5fd; }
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
        .card-modal-box { background:var(--bg-card); border-radius:18px; padding:24px; width:100%; max-width:780px; box-shadow:var(--shadow-lg); }
        .modal-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:18px; flex-wrap:wrap; }
        .modal-head h3 { font-family:'Poppins',sans-serif; font-size:17px; }
        .modal-head .row { display:flex; gap:10px; }

        /* ===== ISO/IEC 7810 ID-1 (CR80: 85.6mm x 54mm) PVC EMPLOYEE CARD ===== */
        .cards-sheet { display:flex; flex-direction:column; gap:18px; align-items:center; }
        .card-pair { display:flex; gap:14px; flex-wrap:wrap; justify-content:center; page-break-inside:avoid; break-inside:avoid; }

        .id-card {
            width:85.6mm; height:54mm; border-radius:2mm; position:relative; overflow:hidden;
            font-family:'Inter',sans-serif; color:#1e293b;
            box-shadow:0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1);
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
            flex-shrink:0; background:#ffffff; border:1px solid #e2e8f0;
        }

        /* FRONT OF EMPLOYEE CARD (Matches Student Card Dimensions & Branding; NO school code, NO status, NO levels) */
        .id-front { display:flex; flex-direction:column; }
        .id-front .header-band {
            background:var(--brand-navy); color:#ffffff;
            padding:2.5mm 4mm; display:flex; justify-content:space-between; align-items:center;
        }
        .id-front .header-band .school-name {
            font-family:'Poppins',sans-serif; font-size:3mm; font-weight:700;
            text-transform:uppercase; letter-spacing:0.2mm;
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        }
        .id-front .header-band .card-type-tag {
            font-size:2.2mm; font-weight:700; text-transform:uppercase;
            letter-spacing:0.2mm; opacity:0.9; flex-shrink:0; margin-left:2mm;
        }

        .id-front .main-body { display:flex; gap:4mm; padding:3.8mm 4mm; flex:1; align-items:center; }

        .id-photo-wrap {
            width:22mm; height:22mm; border-radius:50%; padding:0.6mm;
            background:#f1f5f9; border:1px solid #cbd5e1; flex-shrink:0;
        }
        .id-photo { width:100%; height:100%; border-radius:50%; object-fit:cover; display:block; background:#e2e8f0; }
        .id-photo-placeholder { width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:8mm; }

        .id-details { flex:1; min-width:0; display:flex; flex-direction:column; justify-content:center; }
        .id-details .emp-name {
            font-family:'Poppins',sans-serif; font-size:3.6mm; font-weight:700; line-height:1.15;
            color:var(--brand-navy); margin-bottom:1.8mm;
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        }
        .id-details .info-row {
            display:flex; font-size:2.45mm; line-height:1.42; margin-bottom:0.5mm; color:#475569;
        }
        .id-details .info-row .label {
            font-weight:600; width:13.5mm; color:var(--brand-navy); flex-shrink:0;
        }
        .id-details .info-row .value {
            font-weight:500; color:#0f172a;
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        }

        .id-front .footer-band {
            background:var(--brand-navy); height:3mm; width:100%;
        }

        /* BACK OF EMPLOYEE CARD */
        .id-back { display:flex; flex-direction:column; background:#ffffff; }
        .id-back .body-content {
            display:flex; align-items:center; padding:4.5mm 5mm; gap:4mm;
            flex:1; position:relative; height:100%; overflow:hidden;
        }

        /* Watermark layers in back of card (Photo, Text, or Both) */
        .id-back .wm-photo {
            position:absolute; top:50%; left:50%; width:38mm; height:38mm;
            transform:translate(-50%,-50%); object-fit:contain; opacity:0.08;
            z-index:0; filter:grayscale(100%); pointer-events:none;
        }
        .id-back .wm-text {
            position:absolute; top:50%; left:50%;
            transform:translate(-50%,-50%) rotate(-24deg);
            font-family:'Poppins',sans-serif; font-size:6.2mm; font-weight:800;
            text-transform:uppercase; letter-spacing:0.6mm;
            color:#1A365D; opacity:0.07; white-space:nowrap;
            z-index:0; pointer-events:none; user-select:none;
        }
        /* When BOTH photo and text watermarks are chosen, offset them cleanly so neither overlaps illegibly */
        .id-back.wm-both .wm-photo {
            top:43%; width:31mm; height:31mm; opacity:0.075;
        }
        .id-back.wm-both .wm-text {
            top:76%; transform:translate(-50%,-50%) rotate(0deg);
            font-size:3.6mm; letter-spacing:0.4mm; opacity:0.09;
        }

        .id-back .qr-container {
            position:relative; z-index:1; width:23mm; height:23mm;
            background:#fff; padding:1.4mm; border-radius:2mm;
            border:1px solid #cbd5e1; flex-shrink:0;
            display:flex; align-items:center; justify-content:center;
        }
        .id-back .qr-container img, .id-back .qr-container canvas {
            width:100% !important; height:100% !important;
        }

        .id-back .info-text {
            position:relative; z-index:1; flex:1;
            font-size:2.45mm; line-height:1.48; color:#334155;
        }
        .id-back .info-text .notice {
            font-weight:500; color:#1e293b;
        }
        .id-back .info-text .notice strong {
            color:var(--brand-navy); font-weight:700;
        }
        .id-back .info-text .contact-lines {
            margin-top:1.4mm; font-weight:600; color:var(--brand-navy); font-size:2.4mm;
            word-break:break-word;
        }
        .id-back .info-text .expiry-text {
            margin-top:1.6mm; font-size:2.3mm; font-weight:700; color:#b91c1c;
        }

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
        }

        /* PRINT: each employee front+back pair on its own PVC print page */
        @page { size: A4; margin: 20mm; }
        @media print {
            body { background:#fff !important; overflow:visible; }
            .layout, .overlay, .modal-head, .section-card { display:none !important; }
            .card-modal { display:block !important; position:static; background:none; padding:0; backdrop-filter:none; overflow:visible; }
            .card-modal-box { box-shadow:none; padding:0; max-width:none; background:none; }
            .id-card { box-shadow:none; border:1px solid #cbd5e1; }
            .cards-sheet { display:block; }

            .card-pair {
                display:flex; flex-direction:column; justify-content:center; align-items:center;
                gap:15mm; padding-top:20mm; page-break-after:always; break-after:page;
            }
            .card-pair:last-child { page-break-after:auto; break-after:auto; }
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
            <a href="school-student-cards.php" class="nav-item"><i class="fas fa-id-card nav-icon"></i> Student Cards</a>
            <a href="school-teachers.php" class="nav-item"><i class="fas fa-chalkboard-teacher nav-icon"></i> Teachers</a>
            <a href="manage-employee-card.php" class="nav-item active"><i class="fas fa-id-badge nav-icon"></i> Employee Cards</a>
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
            <a href="manage-employee-card.php?logout=1" class="sidebar-logout" title="Logout" aria-label="Logout">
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
                    <div class="page-title">Manage Employee Cards</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?> &bull; CR80 PVC Standard (85.6mm &times; 54mm)</div>
                </div>
            </div>
            <div class="topbar-actions">
                <a href="school-teachers.php" class="btn ghost sm"><i class="fas fa-arrow-left"></i> Back to Teachers</a>
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme" title="Toggle theme"><i class="fas fa-moon"></i></button>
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

            <!-- EMPLOYEE CARD WATERMARK & PRINT SETTINGS -->
            <div class="section-card" style="border-left: 4px solid var(--primary);">
                <div class="section-card-header">
                    <h3><i class="fas fa-sliders-h"></i> Employee Card Settings (Back Watermark &amp; Expiry)</h3>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_card_settings">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">

                    <div class="settings-grid">
                        <!-- Watermark Type Selection -->
                        <div class="field">
                            <label>Back Watermark Type</label>
                            <div class="wm-options">
                                <label class="wm-radio">
                                    <input type="radio" name="watermark_mode" value="photo" <?= $watermark_mode === 'photo' ? 'checked' : ''; ?>>
                                    <span><i class="fas fa-image" style="color:var(--primary);margin-right:6px;"></i> Photo Watermark Only (School Logo)</span>
                                </label>
                                <label class="wm-radio">
                                    <input type="radio" name="watermark_mode" value="text" <?= $watermark_mode === 'text' ? 'checked' : ''; ?>>
                                    <span><i class="fas fa-font" style="color:var(--primary);margin-right:6px;"></i> Text Watermark Only</span>
                                </label>
                                <label class="wm-radio">
                                    <input type="radio" name="watermark_mode" value="both" <?= $watermark_mode === 'both' ? 'checked' : ''; ?>>
                                    <span><i class="fas fa-layer-group" style="color:var(--primary);margin-right:6px;"></i> Both Photo &amp; Text Watermarks</span>
                                </label>
                            </div>
                        </div>

                        <!-- Watermark Photo & Text Inputs -->
                        <div class="field">
                            <label>Watermark Photo (School Logo)</label>
                            <input type="file" name="school_logo" accept="image/png,image/jpeg,image/webp">
                            <small style="color:var(--text-muted); font-size:11.5px;">Active logo: <?= htmlspecialchars(basename($school_logo)); ?></small>

                            <label style="margin-top:10px;">Watermark Text (Back of Card)</label>
                            <input type="text" name="watermark_text" maxlength="80"
                                   value="<?= htmlspecialchars($watermark_text); ?>"
                                   placeholder="e.g. <?= htmlspecialchars($school_name); ?>">
                        </div>

                        <!-- Expiry & Save -->
                        <div class="field">
                            <label>Card Expiry Date (Optional)</label>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <select name="exp_month" style="flex:1;">
                                    <option value="">Month</option>
                                    <?php for ($i = 1; $i <= 12; $i++):
                                        $m = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
                                        $sel = (substr($card_expiry, 5, 2) === $m) ? 'selected' : '';
                                    ?>
                                        <option value="<?= $m; ?>" <?= $sel; ?>><?= date('F', mktime(0, 0, 0, $i, 1)); ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select name="exp_year" style="flex:1;">
                                    <option value="">Year</option>
                                    <?php for ($i = (int)date('Y'); $i <= (int)date('Y') + 6; $i++):
                                        $sel = (substr($card_expiry, 0, 4) === (string)$i) ? 'selected' : '';
                                    ?>
                                        <option value="<?= $i; ?>" <?= $sel; ?>><?= $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-weight:500; cursor:pointer;">
                                <input type="checkbox" name="never_expire" value="1" <?= empty($card_expiry) ? 'checked' : ''; ?>>
                                Never Expire
                            </label>

                            <div style="margin-top:14px;">
                                <button type="submit" class="btn" style="width:100%; justify-content:center;">
                                    <i class="fas fa-save"></i> Save Card Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- SEARCH & EMPLOYEE CARD LIST -->
            <div class="section-card">
                <div class="section-card-header">
                    <h3>
                        <i class="fas fa-id-card"></i> Employee Cards
                        <span class="pill"><?= $teachers_count; ?></span>
                    </h3>

                    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                        <form method="get" style="display:flex; gap:8px; flex-wrap:wrap;">
                            <input type="text" name="q" value="<?= htmlspecialchars($q_search); ?>"
                                   placeholder="Search name, email or phone"
                                   style="padding:8px 12px; border-radius:9px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-primary); font-size:13.5px;">
                            <button type="submit" class="btn sm"><i class="fas fa-search"></i> Search</button>
                            <?php if ($q_search !== ''): ?>
                                <a href="manage-employee-card.php" class="btn ghost sm">Reset</a>
                            <?php endif; ?>
                        </form>

                        <?php if ($teachers_count > 0): ?>
                            <button type="button" class="btn ghost sm" onclick="openCards(null)">
                                <i class="fas fa-print"></i> Print All Employee Cards
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($teachers_count === 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <p>No teachers found<?= $q_search !== '' ? ' matching "' . htmlspecialchars($q_search) . '"' : ''; ?>.</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Photo</th>
                                    <th>Name</th>
                                    <th>Staff ID</th>
                                    <th>Phone Number</th>
                                    <th>Email</th>
                                    <th>Employee Card</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($teachers as $i => $t): ?>
                                <tr>
                                    <td><?= $i + 1; ?></td>
                                    <td>
                                        <div class="photo-cell">
                                            <?php if ($t['photo'] !== ''): ?>
                                                <img class="thumb" src="<?= htmlspecialchars($t['photo']); ?>" alt="">
                                            <?php else: ?>
                                                <div class="thumb-empty"><i class="fas fa-user"></i></div>
                                            <?php endif; ?>

                                            <?php if ($col_avatar): ?>
                                                <form method="post" enctype="multipart/form-data">
                                                    <input type="hidden" name="action" value="upload_teacher_photo">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">
                                                    <input type="hidden" name="teacher_id" value="<?= (int) $t['id']; ?>">
                                                    <input type="hidden" name="q" value="<?= htmlspecialchars($q_search); ?>">
                                                    <input type="file" name="photo" id="tp<?= (int) $t['id']; ?>"
                                                           accept="image/jpeg,image/png,image/webp"
                                                           onchange="this.form.submit()">
                                                    <label for="tp<?= (int) $t['id']; ?>" class="btn ghost sm" style="cursor:pointer;">
                                                        <i class="fas fa-upload"></i> <?= $t['photo'] !== '' ? 'Update' : 'Upload'; ?>
                                                    </label>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="strong"><?= htmlspecialchars($t['name']); ?></td>
                                    <td class="mono"><?= htmlspecialchars($t['staff_id']); ?></td>
                                    <td><?= htmlspecialchars($t['phone']); ?></td>
                                    <td><?= htmlspecialchars($t['email']); ?></td>
                                    <td class="actions-cell">
                                        <button type="button" class="btn sm" onclick="openCards(<?= (int) $t['id']; ?>)">
                                            <i class="fas fa-print"></i> Preview &amp; Print Card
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

<!-- CARD PREVIEW / PRINT MODAL -->
<div class="card-modal" id="cardModal">
    <div class="card-modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-id-card" style="color:var(--primary)"></i> Employee PVC Card Preview (Front &amp; Back)</h3>
            <div class="row">
                <button type="button" class="btn sm" onclick="window.print()"><i class="fas fa-print"></i> Print PDF / PVC</button>
                <button type="button" class="btn ghost sm" onclick="closeCards()"><i class="fas fa-times"></i> Close</button>
            </div>
        </div>
        <div class="cards-sheet" id="cardsSheet"></div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const TEACHERS = <?= json_encode($teachers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    const CTX = <?= json_encode($js_context, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    const AUTO_OPEN_TID = <?= $auto_open_print ? (int) $preselect_tid : 0; ?>;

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

    // ===== SIDEBAR =====
    (function () {
        const hamburger = document.getElementById('hamburger');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const open = () => { sidebar.classList.add('open'); overlay.classList.add('show'); };
        const close = () => { sidebar.classList.remove('open'); overlay.classList.remove('show'); };
        hamburger.addEventListener('click', () => sidebar.classList.contains('open') ? close() : open());
        overlay.addEventListener('click', close);
    })();

    // ===== EMPLOYEE CARD RENDERER =====
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function qrText(t) {
        return [
            'EMPLOYEE IDENTIFICATION',
            'School: ' + CTX.school,
            'Name: ' + t.name,
            'Staff ID: ' + t.staff_id,
            'Phone: ' + t.phone,
            'Email: ' + t.email
        ].join('\n');
    }

    function buildBackWatermarks() {
        const mode = CTX.watermark_mode || 'photo';
        let html = '';
        if (mode === 'photo' || mode === 'both') {
            html += '<img class="wm-photo" src="' + esc(CTX.logo) + '" alt="">';
        }
        if (mode === 'text' || mode === 'both') {
            html += '<div class="wm-text">' + esc(CTX.watermark_text || CTX.school) + '</div>';
        }
        return html;
    }

    function cardHTML(t, idx) {
        const photo = t.photo
            ? '<img class="id-photo" src="' + esc(t.photo) + '" alt="">'
            : '<div class="id-photo-placeholder"><i class="fas fa-user"></i></div>';

        const contactParts = [];
        if (CTX.phone) contactParts.push(esc(CTX.phone));
        if (CTX.email) contactParts.push(esc(CTX.email));
        const contactLine = contactParts.length ? contactParts.join(' or ') : 'School Administration';

        let expiryHTML = '';
        if (CTX.expiry) {
            const parts = CTX.expiry.split('-');
            if (parts.length === 2) {
                const d = new Date(parts[0], parts[1] - 1);
                const m = d.toLocaleString('default', { month: 'short' });
                expiryHTML = '<div class="expiry-text">Expires: ' + m + ' ' + parts[0] + '</div>';
            }
        }

        const backExtraClass = (CTX.watermark_mode === 'both') ? ' wm-both' : '';

        return '' +
        '<div class="card-pair">' +
          // FRONT OF EMPLOYEE CARD (Photo, Name, Staff ID, Phone, Email ONLY — no school code, status, or levels)
          '<div class="id-card id-front">' +
            '<div class="header-band">' +
                '<div class="school-name">' + esc(CTX.school) + '</div>' +
                
            '</div>' +
            '<div class="main-body">' +
                '<div class="id-photo-wrap">' + photo + '</div>' +
                '<div class="id-details">' +
                    '<div class="emp-name">' + esc(t.name) + '</div>' +
                    '<div class="info-row"><div class="label">Staff ID</div><div class="value">' + esc(t.staff_id) + '</div></div>' +
                    '<div class="info-row"><div class="label">Phone</div><div class="value">' + esc(t.phone) + '</div></div>' +
                    '<div class="info-row"><div class="label">Email</div><div class="value">' + esc(t.email) + '</div></div>' +
                '</div>' +
            '</div>' +
            '<div class="footer-band"></div>' +
          '</div>' +

          // BACK OF EMPLOYEE CARD (Chosen watermark: photo, text, or both + required return text)
          '<div class="id-card id-back' + backExtraClass + '">' +
            '<div class="body-content">' +
                buildBackWatermarks() +
                '<div class="qr-container" id="qr' + idx + '"></div>' +
                '<div class="info-text">' +
                    '<div class="notice">This is employee card from <strong>' + esc(CTX.school) + '</strong>. If found, return back to <strong>' + esc(CTX.school) + '</strong> or contact:</div>' +
                    '<div class="contact-lines">' + contactLine + '</div>' +
                    expiryHTML +
                '</div>' +
            '</div>' +
          '</div>' +
        '</div>';
    }

    function openCards(teacherId) {
        const list = teacherId === null ? TEACHERS : TEACHERS.filter(t => t.id === teacherId);
        if (!list.length) return;
        const sheet = document.getElementById('cardsSheet');
        sheet.innerHTML = list.map((t, i) => cardHTML(t, i)).join('');

        list.forEach((t, i) => {
            const el = document.getElementById('qr' + i);
            if (el && window.QRCode) {
                new QRCode(el, { text: qrText(t), width: 250, height: 250, correctLevel: QRCode.CorrectLevel.M });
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

    if (AUTO_OPEN_TID > 0) {
        window.addEventListener('DOMContentLoaded', () => openCards(AUTO_OPEN_TID));
    }
</script>

</body>
</html>