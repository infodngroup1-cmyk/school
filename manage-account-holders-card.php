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
$short_school = function_exists('mb_strimwidth')
    ? mb_strimwidth($school_name, 0, 24, '…')
    : substr($school_name, 0, 24);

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

function table_exists($conn, $table) {
    $t = mysqli_real_escape_string($conn, $table);
    $r = @mysqli_query($conn, "SHOW TABLES LIKE '{$t}'");
    return $r && mysqli_num_rows($r) > 0;
}

function table_cols($conn, $table) {
    $cols = [];
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "`");
    if ($r) while ($x = mysqli_fetch_assoc($r)) $cols[strtolower($x['Field'])] = $x['Field'];
    return $cols;
}

function resolve_card_photo($v, $dir = 'uploads/account_holders/') {
    $v = trim((string)$v);
    if ($v === '') return '';
    if (preg_match('#^(https?:)?//#', $v) || strpos($v, '/') !== false) {
        $clean = ltrim(str_replace('\\', '/', $v), '/');
        return is_file(__DIR__ . '/' . $clean) ? $clean : '';
    }
    $rel = $dir . $v;
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

$schCols = table_cols($conn, 'schools');
foreach ([
    'logo' => 'VARCHAR(255) NULL',
    'emp_card_watermark_mode' => "ENUM('photo','text','both') NOT NULL DEFAULT 'photo'",
    'emp_card_watermark_text' => 'VARCHAR(120) NULL',
    'emp_card_expiry_date' => 'VARCHAR(7) NULL',
] as $col => $def) {
    if (!isset($schCols[strtolower($col)])) {
        @mysqli_query($conn, "ALTER TABLE `schools` ADD COLUMN `{$col}` {$def}");
    }
}

$school_phone   = '';
$school_contact = $school_email;
$school_logo    = 'logo.png';
$watermark_mode = 'photo';
$watermark_text = $school_name;
$card_expiry    = '';

$stmt = @mysqli_prepare($conn, "SELECT * FROM `schools` WHERE id = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $school_id);
    mysqli_stmt_execute($stmt);
    $srow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($srow) {
        foreach (['phone', 'school_phone', 'contact', 'phone_number', 'telephone', 'tel'] as $pc) {
            if (!empty($srow[$pc])) { $school_phone = (string)$srow[$pc]; break; }
        }
        foreach (['email', 'school_email'] as $ec) {
            if (!empty($srow[$ec])) { $school_contact = (string)$srow[$ec]; break; }
        }
        if (!empty($srow['logo'])) {
            $lp = resolve_card_photo($srow['logo'], 'uploads/logos/');
            if ($lp !== '') $school_logo = $lp;
        }
        if (!empty($srow['emp_card_watermark_mode']) && in_array($srow['emp_card_watermark_mode'], ['photo', 'text', 'both'], true)) {
            $watermark_mode = $srow['emp_card_watermark_mode'];
        }
        if (!empty($srow['emp_card_watermark_text'])) {
            $watermark_text = trim((string)$srow['emp_card_watermark_text']);
        }
        if (!empty($srow['emp_card_expiry_date'])) {
            $card_expiry = (string)$srow['emp_card_expiry_date'];
        }
    }
}

$q_search      = trim((string)($_GET['q'] ?? ''));
$preselect_id  = isset($_GET['holder_id']) ? (int)$_GET['holder_id'] : 0;
$auto_print    = (($_GET['print'] ?? '') === '1' && $preselect_id > 0);

$where  = ["school_id = ?"];
$params = [$school_id];
$types  = "i";
if ($q_search !== '') {
    $where[]  = "(full_name LIKE ? OR phone_number LIKE ? OR work_email LIKE ? OR self_email LIKE ? OR role_title LIKE ?)";
    $like     = "%{$q_search}%";
    for ($i = 0; $i < 5; $i++) { $params[] = $like; $types .= "s"; }
}

$holders = [];
$stmt = @mysqli_prepare($conn, "SELECT * FROM account_holders WHERE " . implode(" AND ", $where) . " ORDER BY full_name ASC");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $hid = (int)$r['id'];
        $code = trim((string)($r['employee_code'] ?? ''));
        if ($code === '') $code = 'ACH-' . str_pad((string)$hid, 4, '0', STR_PAD_LEFT);
        $emailDisp = trim((string)($r['work_email'] ?? '')) !== ''
            ? (string)$r['work_email']
            : (string)($r['self_email'] ?? '');

        $holders[] = [
            'id'       => $hid,
            'name'     => (string)$r['full_name'],
            'staff_id' => $code,
            'phone'    => (string)$r['phone_number'],
            'email'    => $emailDisp,
            'role'     => (string)($r['role_title'] ?? ''),
            'photo'    => resolve_card_photo($r['photo'] ?? '', 'uploads/account_holders/'),
        ];
    }
    mysqli_stmt_close($stmt);
}

$js_ctx = [
    'school'         => $school_name,
    'phone'          => $school_phone,
    'email'          => $school_contact,
    'logo'           => $school_logo,
    'watermark_mode' => $watermark_mode,
    'watermark_text' => $watermark_text,
    'expiry'         => $card_expiry,
];

/*
|--------------------------------------------------------------------------
| SIDEBAR COUNTERS (same counts used on school-dashboard.php)
|--------------------------------------------------------------------------
*/
function count_for_school($conn, $sql, $school_id) {
    $stmt = @mysqli_prepare($conn, $sql);
    if (!$stmt) return 0;
    mysqli_stmt_bind_param($stmt, "i", $school_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ? (int) $row['total'] : 0;
}
$students_count = count_for_school($conn, "SELECT COUNT(*) AS total FROM students WHERE school_id = ?", $school_id);
$teachers_count = count_for_school($conn, "SELECT COUNT(*) AS total FROM teachers WHERE school_id = ?", $school_id);
$announce_count = @table_exists($conn, 'school_announcements')
    ? count_for_school($conn, "SELECT COUNT(*) AS total FROM school_announcements WHERE school_id = ?", $school_id)
    : 0;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Account Holder Cards | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* =========================================================
           LIGHT THEME (matches school-dashboard.php)
           ========================================================= */
        :root {
            --primary: #2563eb; --primary-dark: #1d4ed8; --primary-light: #dbeafe;
            --success: #10b981;
            --success-light: rgba(16, 185, 129, 0.1);
            --warning: #f59e0b;
            --warning-light: rgba(245, 158, 11, 0.12);
            --danger: #ef4444;
            --danger-light: rgba(239, 68, 68, 0.1);
            --purple: #7c3aed; --purple-light: rgba(124, 58, 237, 0.12);

            --sidebar-bg: #ffffff;
            --sidebar-hover: rgba(37, 99, 235, 0.06);
            --sidebar-active: rgba(37, 99, 235, 0.10);
            --sidebar-text: #475569;
            --sidebar-text-active: #0f172a;
            --sidebar-border: #e2e8f0;
            --sidebar-title: #94a3b8;
            --sidebar-avatar-from: #2563eb;
            --sidebar-avatar-to: #7c3aed;
            --sidebar-badge-bg: rgba(37, 99, 235, 0.12);
            --sidebar-badge-fg: #2563eb;

            --bg-body: #f8fafc; --bg-card: #ffffff;
            --bg-alt: #f1f5f9;
            --text-primary: #0f172a; --text-secondary: #475569; --text-muted: #64748b;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.07);
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.14);
            --shadow-sidebar: 0 0 30px rgba(0,0,0,0.05);
            --transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
            --brand-navy: #1A365D;
        }

        /* =========================================================
           DARK THEME (matches school-dashboard.php)
           ========================================================= */
        [data-theme="dark"] {
            --primary: #3b82f6; --primary-dark: #2563eb; --primary-light: #1e3a5f;
            --success: #34d399;
            --success-light: rgba(16, 185, 129, 0.15);
            --warning: #fbbf24;
            --warning-light: rgba(245, 158, 11, 0.18);
            --danger: #f87171;
            --danger-light: rgba(239, 68, 68, 0.15);
            --purple: #a78bfa; --purple-light: rgba(167, 139, 250, 0.16);

            --sidebar-bg: #0f172a;
            --sidebar-hover: rgba(255,255,255,0.06);
            --sidebar-active: rgba(59, 130, 246, 0.18);
            --sidebar-text: #cbd5e1;
            --sidebar-text-active: #ffffff;
            --sidebar-border: rgba(255,255,255,0.08);
            --sidebar-title: #94a3b8;
            --sidebar-avatar-from: #3b82f6;
            --sidebar-avatar-to: #8b5cf6;
            --sidebar-badge-bg: rgba(59, 130, 246, 0.2);
            --sidebar-badge-fg: #93c5fd;

            --bg-body: #0b1120; --bg-card: #1e293b;
            --bg-alt: #1a2332;
            --text-primary: #f1f5f9; --text-secondary: #cbd5e1; --text-muted: #94a3b8;
            --border-color: #334155;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.3);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.4);
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.5);
            --shadow-sidebar: 0 0 30px rgba(0,0,0,0.4);
        }

        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        html, body{min-height:100vh;}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);overflow-x:hidden;transition:background .4s ease,color .4s ease;}
        .layout{display:flex;min-height:100vh;}

        /* ===== SIDEBAR (identical to dashboard) ===== */
        .sidebar{
            width:260px;background:var(--sidebar-bg);color:var(--sidebar-text);
            display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;
            transition:background .4s ease,color .4s ease,transform .3s ease,border-color .4s ease;
            border-right:1px solid var(--sidebar-border);box-shadow:var(--shadow-sidebar);
        }
        .sidebar-header{
            padding:22px 22px 18px;border-bottom:1px solid var(--sidebar-border);
            display:flex;align-items:center;gap:12px;transition:border-color .4s ease;
        }
        .sidebar-header img{
            width:42px;height:42px;object-fit:contain;border-radius:50%;
            border:2px solid var(--sidebar-border);padding:2px;background:#fff;
            transition:border-color .4s ease;
        }
        .sidebar-brand{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;color:var(--text-primary);line-height:1.2;transition:color .4s ease;}
        .sidebar-brand span{color:var(--primary);}
        .sidebar-brand small{display:block;font-size:11px;font-weight:500;color:var(--text-muted);letter-spacing:.4px;margin-top:2px;text-transform:uppercase;transition:color .4s ease;}
        .sidebar-nav{flex:1;padding:18px 12px;overflow-y:auto;}
        .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:12px 14px 8px;transition:color .4s ease;}
        .nav-item{
            display:flex;align-items:center;gap:12px;padding:11px 14px;color:var(--sidebar-text);
            text-decoration:none;font-size:14px;font-weight:500;border-radius:10px;margin-bottom:4px;
            transition:var(--transition);position:relative;
        }
        .nav-item i.nav-icon{width:20px;text-align:center;font-size:15px;color:var(--sidebar-text);transition:var(--transition);}
        .nav-item:hover{background:var(--sidebar-hover);color:var(--sidebar-text-active);}
        .nav-item:hover i.nav-icon{color:var(--primary);}
        .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active);}
        .nav-item.active i.nav-icon{color:var(--primary);}
        .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--primary);border-radius:0 4px 4px 0;}
        .nav-item .nav-badge{
            margin-left:auto;background:var(--sidebar-badge-bg);color:var(--sidebar-badge-fg);
            font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:50px;line-height:1.5;
            transition:background .4s ease,color .4s ease;
        }
        .sidebar-profile{
            border-top:1px solid var(--sidebar-border);padding:16px 18px;
            display:flex;align-items:center;gap:12px;transition:border-color .4s ease;
        }
        .sidebar-avatar{
            width:42px;height:42px;border-radius:50%;
            background:linear-gradient(135deg,var(--sidebar-avatar-from),var(--sidebar-avatar-to));
            color:#fff;display:flex;align-items:center;justify-content:center;
            font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;flex-shrink:0;
            box-shadow:0 4px 12px rgba(37,99,235,.35);transition:background .4s ease;
        }
        .sidebar-profile-info{flex:1;min-width:0;}
        .sidebar-profile-info .p-name{font-size:13.5px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:color .4s ease;}
        .sidebar-profile-info .p-role{font-size:11.5px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:color .4s ease;}
        .sidebar-logout{width:34px;height:34px;border-radius:8px;background:var(--danger-light);color:var(--danger);display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:13px;flex-shrink:0;transition:var(--transition);}
        .sidebar-logout:hover{background:var(--danger);color:#fff;}

        /* ===== MAIN ===== */
        .main{flex:1;margin-left:260px;min-height:100vh;display:flex;flex-direction:column;min-width:0;transition:margin-left .3s ease;}
        .topbar{
            background:var(--bg-card);border-bottom:1px solid var(--border-color);
            padding:14px 28px;display:flex;align-items:center;justify-content:space-between;
            gap:16px;position:sticky;top:0;z-index:50;
            transition:background .4s ease,border-color .4s ease;
        }
        .topbar-left{display:flex;align-items:center;gap:14px;}
        .hamburger{
            display:none;width:40px;height:40px;border-radius:10px;
            border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);
            align-items:center;justify-content:center;cursor:pointer;font-size:15px;transition:var(--transition);
        }
        .hamburger:hover{border-color:var(--primary);color:var(--primary);}
        .page-title{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;color:var(--text-primary);letter-spacing:-.4px;transition:color .4s ease;}
        .page-subtitle{font-size:13px;color:var(--text-muted);margin-top:2px;transition:color .4s ease;}
        .topbar-actions{display:flex;align-items:center;gap:10px;}
        .topbar-btn{
            width:42px;height:42px;border-radius:50%;border:1.5px solid var(--border-color);
            background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;
            cursor:pointer;font-size:15px;transition:var(--transition);position:relative;text-decoration:none;
        }
        .topbar-btn:hover{border-color:var(--primary);color:var(--primary);transform:translateY(-1px);}
        .topbar-btn.theme-btn:hover{transform:rotate(20deg);}
        .topbar-avatar{
            width:42px;height:42px;border-radius:50%;
            background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;
            display:flex;align-items:center;justify-content:center;
            font-family:'Poppins',sans-serif;font-size:14px;font-weight:700;
            box-shadow:0 4px 12px rgba(59,130,246,.3);cursor:pointer;
        }

        /* ===== CONTENT ===== */
        .content{padding:28px;flex:1;}

        .btn{display:inline-flex;align-items:center;gap:8px;padding:9px 15px;border-radius:9px;border:1.5px solid var(--primary);background:var(--primary);color:#fff;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;transition:var(--transition);}
        .btn:hover{background:var(--primary-dark);border-color:var(--primary-dark);transform:translateY(-1px);}
        .btn.ghost{background:transparent;color:var(--text-primary);border-color:var(--border-color);}
        .btn.ghost:hover{border-color:var(--primary);color:var(--primary);}

        .panel{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:20px;margin-bottom:20px;}
        .panel h3{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;display:flex;align-items:center;gap:9px;margin-bottom:14px;}
        .panel h3 i{color:var(--primary);}

        table{width:100%;border-collapse:collapse;font-size:13.5px;}
        th,td{padding:11px 12px;border-bottom:1px solid var(--border-color);text-align:left;}
        th{background:var(--bg-alt);font-size:11.5px;text-transform:uppercase;color:var(--text-muted);font-weight:700;letter-spacing:.5px;}
        tbody tr:hover{background:var(--sidebar-hover);}
        tbody tr:last-child td{border-bottom:none;}
        .thumb{width:42px;height:42px;border-radius:50%;object-fit:cover;border:1.5px solid var(--border-color);}
        .thumb-ph{width:42px;height:42px;border-radius:50%;background:var(--bg-alt);display:flex;align-items:center;justify-content:center;color:var(--text-muted);border:1.5px dashed var(--border-color);}

        /* ===== CR80 PVC CARD (unchanged) ===== */
        .card-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.65);z-index:200;padding:24px 14px;overflow:auto;align-items:flex-start;justify-content:center;backdrop-filter:blur(3px);}
        .card-modal.show{display:flex;}
        .card-modal-box{background:var(--bg-card);border-radius:16px;padding:22px;width:100%;max-width:780px;border:1px solid var(--border-color);box-shadow:var(--shadow-lg);}
        .modal-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:16px;flex-wrap:wrap;}
        .modal-head h3{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;display:flex;align-items:center;gap:9px;}
        .cards-sheet{display:flex;flex-direction:column;gap:18px;align-items:center;}
        .card-pair{display:flex;gap:14px;flex-wrap:wrap;justify-content:center;page-break-inside:avoid;break-inside:avoid;}

        .id-card{
            width:85.6mm;height:54mm;border-radius:2mm;position:relative;overflow:hidden;
            font-family:'Inter',sans-serif;color:#1e293b;background:#ffffff;
            border:1px solid #e2e8f0;box-shadow:0 10px 25px -5px rgba(0,0,0,.1);
            -webkit-print-color-adjust:exact;print-color-adjust:exact;flex-shrink:0;
        }
        .id-front{display:flex;flex-direction:column;}
        .id-front .header-band{background:var(--brand-navy);color:#fff;padding:2.4mm 4mm;display:flex;justify-content:space-between;align-items:center;}
        .id-front .header-band .school-name{font-family:'Poppins',sans-serif;font-size:2.9mm;font-weight:700;text-transform:uppercase;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .id-front .main-body{display:flex;gap:3.6mm;padding:3mm 4mm;flex:1;align-items:center;}
        .id-photo-wrap{width:21mm;height:21mm;border-radius:50%;padding:0.5mm;background:#f1f5f9;border:1px solid #cbd5e1;flex-shrink:0;}
        .id-photo{width:100%;height:100%;border-radius:50%;object-fit:cover;display:block;}
        .id-photo-placeholder{width:100%;height:100%;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:7.5mm;}
        .id-details{flex:1;min-width:0;display:flex;flex-direction:column;justify-content:center;}
        .id-details .emp-name{font-family:'Poppins',sans-serif;font-size:3.4mm;font-weight:700;line-height:1.15;color:var(--brand-navy);margin-bottom:1.2mm;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .id-details .info-row{display:flex;font-size:2.25mm;line-height:1.36;margin-bottom:0.35mm;color:#475569;}
        .id-details .info-row .label{font-weight:600;width:13mm;color:var(--brand-navy);flex-shrink:0;}
        .id-details .info-row .value{font-weight:500;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .id-front .footer-band{background:var(--brand-navy);height:2.8mm;width:100%;}

        .id-back{display:flex;flex-direction:column;background:#fff;}
        .id-back .body-content{display:flex;align-items:center;padding:4.5mm 5mm;gap:4mm;flex:1;position:relative;height:100%;overflow:hidden;}
        .id-back .wm-photo{position:absolute;top:50%;left:50%;width:38mm;height:38mm;transform:translate(-50%,-50%);object-fit:contain;opacity:.08;z-index:0;filter:grayscale(100%);pointer-events:none;}
        .id-back .wm-text{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-24deg);font-family:'Poppins',sans-serif;font-size:6.2mm;font-weight:800;text-transform:uppercase;letter-spacing:.6mm;color:#1A365D;opacity:.07;white-space:nowrap;z-index:0;pointer-events:none;}
        .id-back.wm-both .wm-photo{top:43%;width:31mm;height:31mm;opacity:.075;}
        .id-back.wm-both .wm-text{top:76%;transform:translate(-50%,-50%) rotate(0deg);font-size:3.6mm;letter-spacing:.4mm;opacity:.09;}
        .id-back .qr-container{position:relative;z-index:1;width:23mm;height:23mm;background:#fff;padding:1.4mm;border-radius:2mm;border:1px solid #cbd5e1;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
        .id-back .qr-container img,.id-back .qr-container canvas{width:100%!important;height:100%!important;}
        .id-back .info-text{position:relative;z-index:1;flex:1;font-size:2.45mm;line-height:1.48;color:#334155;}
        .id-back .info-text .notice strong{color:var(--brand-navy);font-weight:700;}
        .id-back .info-text .contact-lines{margin-top:1.4mm;font-weight:600;color:var(--brand-navy);font-size:2.4mm;word-break:break-word;}
        .id-back .info-text .expiry-text{margin-top:1.6mm;font-size:2.3mm;font-weight:700;color:#b91c1c;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;backdrop-filter:blur(2px);}
        .overlay.show{display:block;}

        @media (max-width:900px){
            .sidebar{transform:translateX(-100%);}
            .sidebar.open{transform:translateX(0);box-shadow:0 0 40px rgba(0,0,0,.2);}
            .main{margin-left:0;}
            .hamburger{display:flex;}
        }
        @media (max-width:640px){
            .content{padding:18px 14px;}
            .topbar{padding:12px 16px;}
            .page-title{font-size:17px;}
        }

        @page { size: A4; margin: 20mm; }
        @media print {
            body{background:#fff!important;padding:0;}
            .sidebar,.topbar,.overlay,.top-bar,.panel,.modal-head,
            .toolbar-top,.filter-bar,.no-print{display:none!important;}
            .main{margin-left:0;}
            .content{padding:0;}
            .card-modal{display:block!important;position:static;background:none;padding:0;backdrop-filter:none;}
            .card-modal-box{box-shadow:none;padding:0;max-width:none;border:none;background:none;}
            .cards-sheet{display:block;}
            .card-pair{display:flex;flex-direction:column;justify-content:center;align-items:center;gap:15mm;padding-top:20mm;page-break-after:always;break-after:page;}
            .card-pair:last-child{page-break-after:auto;break-after:auto;}
        }
    </style>
</head>
<body>

<div class="layout">

    <!-- ========== SIDEBAR (same as dashboard) ========== -->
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

            <a href="school-dashboard.php" class="nav-item">
                <i class="fas fa-th-large nav-icon"></i>
                Dashboard
            </a>

            <div class="nav-section-title">Academics</div>

            <a href="school-academic-levels.php" class="nav-item">
                <i class="fas fa-graduation-cap nav-icon"></i>
                Academic Level
            </a>

            <a href="school-students.php" class="nav-item">
                <i class="fas fa-user-graduate nav-icon"></i>
                Students
                <?php if ($students_count > 0): ?>
                    <span class="nav-badge"><?= $students_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="school-teachers.php" class="nav-item">
                <i class="fas fa-chalkboard-teacher nav-icon"></i>
                Teachers
                <?php if ($teachers_count > 0): ?>
                    <span class="nav-badge"><?= $teachers_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="school-classes.php" class="nav-item">
                <i class="fas fa-layer-group nav-icon"></i>
                Classes
            </a>

            <a href="school-subjects.php" class="nav-item">
                <i class="fas fa-book nav-icon"></i>
                Subjects
            </a>

            <!-- Account Holders (parent — active because this page belongs under it) -->
            <a href="account-holders.php" class="nav-item active">
                <i class="fas fa-user-shield nav-icon"></i>
                Account Holders
            </a>

            <div class="nav-section-title">Communication</div>

            <a href="school-announcements.php" class="nav-item">
                <i class="fas fa-bullhorn nav-icon"></i>
                Announcements
                <?php if ($announce_count > 0): ?>
                    <span class="nav-badge"><?= $announce_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="school-events.php" class="nav-item">
                <i class="fas fa-calendar-alt nav-icon"></i>
                Events
            </a>

            <div class="nav-section-title">System</div>

            <a href="school-reports.php" class="nav-item">
                <i class="fas fa-chart-line nav-icon"></i>
                Reports
            </a>

            <a href="academic-reports.php" class="nav-item">
                <i class="fas fa-file-alt nav-icon"></i>
                Academic Reports
            </a>

            <a href="school-settings.php" class="nav-item">
                <i class="fas fa-cog nav-icon"></i>
                Settings
            </a>

        </nav>

        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= htmlspecialchars($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($school_admin); ?></div>
                <div class="p-role"><?= htmlspecialchars($short_school); ?></div>
            </div>
            <a href="manage-account-holders-card.php?logout=1" class="sidebar-logout" title="Logout" aria-label="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>

    </aside>

    <div class="overlay" id="overlay"></div>

    <!-- ========== MAIN ========== -->
    <div class="main">

        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <div class="page-title">Employee Cards</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>

            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme" title="Toggle theme">
                    <i class="fas fa-moon"></i>
                </button>
                <a href="school-announcements.php" class="topbar-btn" title="Announcements">
                    <i class="fas fa-bell"></i>
                </a>
                <div class="topbar-avatar" title="<?= htmlspecialchars($school_admin); ?>">
                    <?= htmlspecialchars($initials); ?>
                </div>
            </div>
        </header>

        <main class="content">

            <div class="top-bar" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <a href="account-holders.php" class="btn ghost">
                        <i class="fas fa-arrow-left"></i> Back to Account Holders
                    </a>
                    <span style="font-size:13px;color:var(--text-muted);">
                        <i class="fas fa-id-card" style="color:var(--primary);"></i>
                        Preview and print CR80 PVC employee cards
                    </span>
                </div>
                <?php if (!empty($holders)): ?>
                    <button type="button" class="btn" onclick="openCards(null)">
                        <i class="fas fa-print"></i> Print All Cards
                    </button>
                <?php endif; ?>
            </div>

            <div class="panel">
                <form method="get" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
                    <input type="text" name="q" value="<?= htmlspecialchars($q_search); ?>" placeholder="Search name, role, phone, email..."
                           style="padding:9px 13px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-primary);min-width:240px;font-family:inherit;font-size:13.5px;outline:none;">
                    <button type="submit" class="btn"><i class="fas fa-search"></i> Search</button>
                </form>

                <div style="overflow-x:auto;border:1px solid var(--border-color);border-radius:12px;">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($holders)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;padding:34px;color:var(--text-muted);">
                                    No account holders found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($holders as $idx => $h): ?>
                                <tr>
                                    <td><?= $idx + 1; ?></td>
                                    <td>
                                        <?php if ($h['photo'] !== ''): ?>
                                            <img src="<?= htmlspecialchars($h['photo']); ?>" alt="" class="thumb">
                                        <?php else: ?>
                                            <div class="thumb-ph"><i class="fas fa-user"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong style="color:var(--text-primary);"><?= htmlspecialchars($h['name']); ?></strong></td>
                                    <td><?= htmlspecialchars($h['role']); ?></td>
                                    <td><?= htmlspecialchars($h['phone']); ?></td>
                                    <td><?= htmlspecialchars($h['email']); ?></td>
                                    <td>
                                        <button type="button" class="btn" onclick="openCards(<?= (int)$h['id']; ?>)">
                                            <i class="fas fa-print"></i> Preview &amp; Print
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- ========== CARD PREVIEW MODAL (unchanged) ========== -->
<div class="card-modal" id="cardModal">
    <div class="card-modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-id-card" style="color:var(--primary)"></i> Account Holder PVC Card Preview</h3>
            <div style="display:flex;gap:8px;">
                <button type="button" class="btn" onclick="window.print()"><i class="fas fa-print"></i> Print PDF / PVC</button>
                <button type="button" class="btn ghost" onclick="closeCards()"><i class="fas fa-times"></i> Close</button>
            </div>
        </div>
        <div class="cards-sheet" id="cardsSheet"></div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const HOLDERS = <?= json_encode($holders, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    const CTX = <?= json_encode($js_ctx, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    const AUTO_ID = <?= $auto_print ? (int)$preselect_id : 0; ?>;

    // ===== THEME (matches dashboard) =====
    (function () {
        const html = document.documentElement;
        const toggle = document.getElementById('themeToggle');
        const icon = toggle.querySelector('i');

        function applyTheme(theme) {
            html.setAttribute('data-theme', theme);
            localStorage.setItem('educbridge-theme', theme);
            if (theme === 'dark') {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
            }
        }
        const saved = localStorage.getItem('educbridge-theme') || 'light';
        applyTheme(saved);
        toggle.addEventListener('click', function () {
            applyTheme(html.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
        });
    })();

    // ===== SIDEBAR TOGGLE (matches dashboard) =====
    (function () {
        const ham = document.getElementById('hamburger');
        const sb  = document.getElementById('sidebar');
        const ov  = document.getElementById('overlay');

        function openSidebar(){ sb.classList.add('open'); ov.classList.add('show'); }
        function closeSidebar(){ sb.classList.remove('open'); ov.classList.remove('show'); }

        ham.addEventListener('click', function () {
            if (sb.classList.contains('open')) closeSidebar();
            else openSidebar();
        });
        ov.addEventListener('click', closeSidebar);
    })();

    // ===== CARD LOGIC (unchanged) =====
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function qrText(h) {
        return [
            'EMPLOYEE IDENTIFICATION',
            'School: ' + CTX.school,
            'Name: ' + h.name,
            'Role: ' + h.role,
            'Staff ID: ' + h.staff_id,
            'Phone: ' + h.phone,
            'Email: ' + h.email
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

    function cardHTML(h, idx) {
        const photo = h.photo
            ? '<img class="id-photo" src="' + esc(h.photo) + '" alt="">'
            : '<div class="id-photo-placeholder"><i class="fas fa-user"></i></div>';

        const contactParts = [];
        if (CTX.phone) contactParts.push(esc(CTX.phone));
        if (CTX.email) contactParts.push(esc(CTX.email));
        const contactLine = contactParts.length ? contactParts.join(' or ') : 'School Administration';

        let expiryHTML = '';
        if (CTX.expiry) {
            const p = CTX.expiry.split('-');
            if (p.length === 2) {
                const d = new Date(p[0], p[1] - 1);
                expiryHTML = '<div class="expiry-text">Expires: ' + d.toLocaleString('default', { month: 'short' }) + ' ' + p[0] + '</div>';
            }
        }

        const backExtra = (CTX.watermark_mode === 'both') ? ' wm-both' : '';

        return `
        <div class="card-pair">
            <div class="id-card id-front">
                <div class="header-band">
                    <div class="school-name">${esc(CTX.school)}</div>
                </div>
                <div class="main-body">
                    <div class="id-photo-wrap">${photo}</div>
                    <div class="id-details">
                        <div class="emp-name">${esc(h.name)}</div>
                        <div class="info-row"><div class="label">Role</div><div class="value">${esc(h.role)}</div></div>
                        <div class="info-row"><div class="label">ID</div><div class="value">${esc(h.staff_id)}</div></div>
                        <div class="info-row"><div class="label">Phone</div><div class="value">${esc(h.phone)}</div></div>
                        <div class="info-row"><div class="label">Email</div><div class="value">${esc(h.email)}</div></div>
                    </div>
                </div>
                <div class="footer-band"></div>
            </div>

            <div class="id-card id-back${backExtra}">
                <div class="body-content">
                    ${buildBackWatermarks()}
                    <div class="qr-container" id="qr${idx}"></div>
                    <div class="info-text">
                        <div class="notice">This is employee card from <strong>${esc(CTX.school)}</strong>. If found, return back to <strong>${esc(CTX.school)}</strong> or contact:</div>
                        <div class="contact-lines">${contactLine}</div>
                        ${expiryHTML}
                    </div>
                </div>
            </div>
        </div>`;
    }

    function openCards(holderId) {
        const list = holderId === null ? HOLDERS : HOLDERS.filter(x => x.id === holderId);
        if (!list.length) return;
        const sheet = document.getElementById('cardsSheet');
        sheet.innerHTML = list.map((h, i) => cardHTML(h, i)).join('');
        list.forEach((h, i) => {
            const el = document.getElementById('qr' + i);
            if (el && window.QRCode) {
                new QRCode(el, { text: qrText(h), width: 250, height: 250, correctLevel: QRCode.CorrectLevel.M });
            }
        });
        document.getElementById('cardModal').classList.add('show');
    }

    function closeCards() {
        document.getElementById('cardModal').classList.remove('show');
        document.getElementById('cardsSheet').innerHTML = '';
    }

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeCards();
    });

    if (AUTO_ID > 0) {
        window.addEventListener('DOMContentLoaded', () => openCards(AUTO_ID));
    }
</script>
</body>
</html>