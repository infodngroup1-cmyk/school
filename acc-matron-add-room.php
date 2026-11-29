<?php
session_start();
require_once 'db.php';

// AUTH CHECK
if (isset($_GET['logout'])) { session_unset(); session_destroy(); header('Location: account-holder-login.php'); exit; }
if (empty($_SESSION['holder_id']) || empty($_SESSION['holder_verified'])) { header('Location: account-holder-login.php'); exit; }
$holderRole = strtolower(trim((string)($_SESSION['holder_role'] ?? '')));
if ($holderRole !== 'matron') { header('Location: account-holder-login.php'); exit; }

$holder_id    = (int) ($_SESSION['holder_id'] ?? 0);
$school_id    = (int) ($_SESSION['holder_school_id'] ?? 0);
$school_name  = (string)($_SESSION['holder_school'] ?? 'School');
$school_code  = (string)($_SESSION['holder_code'] ?? 'SCH'); 
$school_admin = (string)($_SESSION['holder_name'] ?? 'Matron');
$school_logo  = (string)($_SESSION['holder_logo'] ?? 'logo.png');
$holderPhoto  = (string)($_SESSION['holder_photo'] ?? '');

$initials = '';
foreach (explode(" ", trim($school_admin)) as $part) {
    if ($part !== "") { $initials .= strtoupper($part[0]); if (strlen($initials) >= 2) break; }
}
if ($initials === "") $initials = "M";
$short_school = function_exists('mb_strimwidth') ? mb_strimwidth($school_name, 0, 24, '…') : substr($school_name, 0, 24);

// ENSURE TABLES EXIST & INCLUDE CREATOR COLUMNS
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitories (id INT AUTO_INCREMENT PRIMARY KEY, school_id INT NOT NULL, name VARCHAR(100) NOT NULL, gender ENUM('male','female') NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitory_rooms (id INT AUTO_INCREMENT PRIMARY KEY, dormitory_id INT NOT NULL, room_number VARCHAR(50) NOT NULL, capacity INT DEFAULT 4, created_by_role VARCHAR(20) DEFAULT NULL, created_by_id INT DEFAULT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS dormitory_beds (id INT AUTO_INCREMENT PRIMARY KEY, room_id INT NOT NULL, bed_number VARCHAR(50) NOT NULL, student_id INT DEFAULT NULL, status ENUM('empty','occupied') DEFAULT 'empty', created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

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

$message = "";
$message_type = "";
$gender = 'female';
$creator_role = 'matron';

// HANDLE FORM SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_room') {
    $raw_room_name = trim($_POST['room_name'] ?? '');
    $full_room_name = $school_code . '-' . $raw_room_name;
    $num_beds  = (int)($_POST['num_beds'] ?? 0);
    $rep_id    = (int)($_POST['rep_id'] ?? 0);

    if ($raw_room_name === '' || $num_beds < 1) {
        $message = "Please fill in all required fields correctly.";
        $message_type = "error";
    } else {
        $dorm_id = 0;
        $stmt = mysqli_prepare($conn, "SELECT id FROM dormitories WHERE school_id = ? AND gender = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "is", $school_id, $gender);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) { $dorm_id = (int)$row['id']; }
        mysqli_stmt_close($stmt);

        if ($dorm_id === 0) {
            $dorm_name = "Girls Dormitory Block";
            $stmt = mysqli_prepare($conn, "INSERT INTO dormitories (school_id, name, gender) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iss", $school_id, $dorm_name, $gender);
            mysqli_stmt_execute($stmt);
            $dorm_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);
        }

        $stmt = mysqli_prepare($conn, "SELECT id, capacity FROM dormitory_rooms WHERE dormitory_id = ? AND room_number = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "is", $dorm_id, $full_room_name);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $existing_room = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($existing_room) {
            $room_id = (int)$existing_room['id'];
            $old_capacity = (int)$existing_room['capacity'];
            
            $stmt = mysqli_prepare($conn, "UPDATE dormitory_rooms SET capacity = ?, created_by_role = ?, created_by_id = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "isii", $num_beds, $creator_role, $holder_id, $room_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($num_beds > $old_capacity) {
                for ($i = $old_capacity + 1; $i <= $num_beds; $i++) {
                    $bed_num_str = (string)$i;
                    $stmt = mysqli_prepare($conn, "INSERT INTO dormitory_beds (room_id, bed_number) VALUES (?, ?)");
                    mysqli_stmt_bind_param($stmt, "is", $room_id, $bed_num_str);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } elseif ($num_beds < $old_capacity) {
                $diff = $old_capacity - $num_beds;
                $stmt = mysqli_prepare($conn, "DELETE FROM dormitory_beds WHERE room_id = ? AND status = 'empty' ORDER BY id DESC LIMIT ?");
                mysqli_stmt_bind_param($stmt, "ii", $room_id, $diff);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $message = "Room '$full_room_name' updated successfully to $num_beds beds (Recorded under Matron).";
            $message_type = "success";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO dormitory_rooms (dormitory_id, room_number, capacity, created_by_role, created_by_id) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isisi", $dorm_id, $full_room_name, $num_beds, $creator_role, $holder_id);
            mysqli_stmt_execute($stmt);
            $room_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            for ($i = 1; $i <= $num_beds; $i++) {
                $bed_num_str = (string)$i;
                $stmt = mysqli_prepare($conn, "INSERT INTO dormitory_beds (room_id, bed_number) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt, "is", $room_id, $bed_num_str);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $message = "Room '$full_room_name' with $num_beds beds registered successfully (Created by Matron).";
            $message_type = "success";
        }

        if ($rep_id > 0) {
            $stmt = mysqli_prepare($conn, "SELECT id FROM dormitory_beds WHERE room_id = ? AND student_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $room_id, $rep_id);
            mysqli_stmt_execute($stmt);
            $is_assigned = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
            mysqli_stmt_close($stmt);

            if (!$is_assigned) {
                $stmt = mysqli_prepare($conn, "SELECT id FROM dormitory_beds WHERE room_id = ? AND status = 'empty' LIMIT 1");
                mysqli_stmt_bind_param($stmt, "i", $room_id);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                if ($bed = mysqli_fetch_assoc($res)) {
                    $bed_id = (int)$bed['id'];
                    $u_stmt = mysqli_prepare($conn, "UPDATE dormitory_beds SET student_id = ?, status = 'occupied' WHERE id = ?");
                    mysqli_stmt_bind_param($u_stmt, "ii", $rep_id, $bed_id);
                    mysqli_stmt_execute($u_stmt);
                    mysqli_stmt_close($u_stmt);
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// FETCH FEMALES FOR SEARCH
$students_list = [];
$sCols = [];
$r = mysqli_query($conn, "SHOW COLUMNS FROM students");
while ($x = mysqli_fetch_assoc($r)) $sCols[strtolower($x['Field'])] = $x['Field'];
$col_sex = isset($sCols['sex']) ? 'sex' : (isset($sCols['gender']) ? 'gender' : 'sex');
$col_code = isset($sCols['student_code']) ? 'student_code' : (isset($sCols['code']) ? 'code' : null);
$name_parts = [];
foreach (['first_name', 'middle_name', 'last_name'] as $c) { if (isset($sCols[$c])) $name_parts[] = "COALESCE(`{$sCols[$c]}`,'')"; }
$name_expr = isset($sCols['full_name']) ? "`full_name`" : (isset($sCols['name']) ? "`name`" : (count($name_parts) > 0 ? "TRIM(CONCAT_WS(' ', " . implode(", ", $name_parts) . "))" : "''"));

$sql = "SELECT s.id, $name_expr AS sname, " . ($col_code ? "s.`$col_code`" : "''") . " AS scode, c.class_name 
        FROM students s LEFT JOIN classes c ON c.id = s.class_id 
        WHERE s.school_id = ? AND LOWER(s.`$col_sex`) = 'female' ORDER BY sname ASC";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $school_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) { $students_list[] = $row; }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Room | Matron</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{ --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe; --success:#10b981; --success-light:rgba(16,185,129,0.1); --danger:#ef4444; --danger-light:rgba(239,68,68,0.12); --warning:#f59e0b; --sidebar-bg:#fff; --sidebar-active:rgba(37,99,235,0.10); --sidebar-hover:rgba(15,23,42,0.04); --sidebar-text:#475569; --sidebar-text-active:#0f172a; --sidebar-border:#e2e8f0; --sidebar-title:#94a3b8; --bg-body:#f8fafc; --bg-card:#fff; --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b; --border-color:#e2e8f0; --shadow-sm:0 1px 3px rgba(0,0,0,0.06); }
        [data-theme="dark"]{ --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f; --success:#34d399; --danger:#f87171; --warning:#fbbf24; --sidebar-bg:#0f172a; --sidebar-active:rgba(59,130,246,0.18); --sidebar-hover:rgba(255,255,255,0.04); --sidebar-text:#cbd5e1; --sidebar-text-active:#fff; --sidebar-border:rgba(255,255,255,0.08); --sidebar-title:#94a3b8; --bg-body:#0b1120; --bg-card:#1e293b; --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-muted:#94a3b8; --border-color:#334155; --shadow-sm:0 1px 3px rgba(0,0,0,0.3); }
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);}
        .layout{display:flex;min-height:100vh;}
        .sidebar{width:260px;background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;}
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
        .section-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:28px;box-shadow:var(--shadow-sm);max-width:700px;margin:0 auto;}
        .form-header { margin-bottom: 24px; border-bottom: 1px solid var(--border-color); padding-bottom: 16px; display: flex; align-items: center; justify-content: space-between;}
        .form-header h2 { font-family:'Poppins',sans-serif; font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .alert { padding:14px 18px; border-radius:10px; font-size:14px; font-weight:500; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
        .alert.success { background:var(--success-light); color:var(--success); border:1px solid rgba(16,185,129,0.3); }
        .alert.error { background:var(--danger-light); color:var(--danger); border:1px solid rgba(239,68,68,0.3); }
        .field { margin-bottom: 20px; }
        .field label { display: block; font-size: 13.5px; font-weight: 600; color: var(--text-secondary); margin-bottom: 8px; }
        .field input, .field select { width: 100%; padding: 12px 16px; border-radius: 10px; border: 1.5px solid var(--border-color); background: var(--bg-body); color: var(--text-primary); font-family: inherit; font-size: 14px; outline: none; transition: all 0.2s; }
        .field input:focus, .field select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }
        .gender-lock { padding: 12px 16px; background: #fdf2f8; color: #db2777; border-radius: 10px; font-weight: 700; display: flex; align-items: center; gap: 8px; border: 1px solid #fbcfe8; }
        [data-theme="dark"] .gender-lock { background: rgba(219,39,119,0.1); border-color: rgba(219,39,119,0.3); }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media(max-width:600px){ .grid-2 { grid-template-columns: 1fr; } }
        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:12px 24px; border-radius:10px; font-family:inherit; font-size:15px; font-weight:600; cursor:pointer; text-decoration:none; transition:all .2s; border:none; width: 100%; }
        .btn-primary { background:var(--primary); color:#fff; box-shadow:0 4px 12px rgba(37,99,235,0.3); }
        .btn-primary:hover { background:var(--primary-dark); transform:translateY(-2px); }
        .btn-outline { background:var(--bg-card); border:1.5px solid var(--border-color); color:var(--text-secondary); width: auto; padding: 8px 16px; font-size: 13px;}
        .btn-outline:hover { border-color:var(--primary); color:var(--primary); }
        
        /* CUSTOM SEARCH SELECT */
        .rep-selector { position: relative; }
        .rep-search-box { width: 100%; padding: 12px 16px 12px 40px; border-radius: 10px; border: 1.5px solid var(--border-color); background: var(--bg-body); color: var(--text-primary); font-size: 14px; outline: none; }
        .rep-search-box:focus { border-color: var(--primary); }
        .rep-search-icon { position: absolute; left: 14px; top: 14px; color: var(--text-muted); }
        .rep-list { position: absolute; top: 105%; left: 0; right: 0; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); max-height: 200px; overflow-y: auto; z-index: 100; display: none; }
        .rep-list.active { display: block; }
        .rep-item { padding: 10px 16px; cursor: pointer; border-bottom: 1px solid var(--border-color); font-size: 13.5px; }
        .rep-item:last-child { border-bottom: none; }
        .rep-item:hover { background: var(--primary-light); color: var(--primary); }
        .rep-item .meta { font-size: 11.5px; color: var(--text-muted); display: block; margin-top: 2px; }
        .selected-rep { display: none; padding: 10px 16px; background: var(--success-light); border: 1px solid var(--success); border-radius: 10px; color: var(--success); font-weight: 600; margin-top: 8px; align-items: center; justify-content: space-between; }
        .selected-rep.active { display: flex; }
        .remove-rep { cursor: pointer; color: var(--danger); font-size: 16px; }
        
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
            <a href="acc-matron-add-room.php?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div><div class="page-title">Register New Room</div><div class="page-subtitle"><?= htmlspecialchars($school_name); ?> &bull; Matron Side</div></div>
            </div>
            <button class="theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
        </header>
        <main class="content">
            <div class="section-card">
                <div class="form-header">
                    <h2><i class="fas fa-door-open" style="color:var(--primary);"></i> Register Room</h2>
                    <a href="acc-matron-dormitory.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
                </div>
                <?php if ($message !== ""): ?>
                    <div class="alert <?= $message_type; ?>"><i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i><?= htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <form method="POST" action="" id="roomForm">
                    <input type="hidden" name="action" value="add_room">
                    <input type="hidden" name="rep_id" id="rep_id_hidden" value="0">
                    <div class="grid-2">
                        <div class="field">
                            <label>Room Name / Number <span style="color:var(--danger);">*</span></label>
                            <input type="text" name="room_name" id="room_name_input" placeholder="e.g. 101 or A-1" required onblur="checkRoomExist(this.value)">
                            <small style="color:var(--text-muted); font-size:11.5px; margin-top:4px; display:block;">Prefix <strong><?= htmlspecialchars($school_code); ?>-</strong> will be added automatically.</small>
                        </div>
                        <div class="field">
                            <label>Gender</label>
                            <div class="gender-lock"><i class="fas fa-venus"></i> Girls (Female) Only &bull; Created by Matron</div>
                            <input type="hidden" name="gender" value="female">
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="field">
                            <label>Number of Beds <span style="color:var(--danger);">*</span></label>
                            <input type="number" name="num_beds" id="num_beds_input" min="1" placeholder="e.g. 4, 10, 50" required>
                        </div>
                        <div class="field rep-selector">
                            <label>Room Representative (Optional)</label>
                            <div style="position: relative;">
                                <i class="fas fa-search rep-search-icon"></i>
                                <input type="text" id="repSearchInput" class="rep-search-box" placeholder="Type to search by name, code or class..." oninput="filterReps()" onfocus="showRepList()" autocomplete="off">
                                <div class="rep-list" id="repList">
                                    <?php foreach ($students_list as $s): 
                                        $search_str = strtolower($s['sname'] . ' ' . $s['scode'] . ' ' . ($s['class_name'] ?? ''));
                                    ?>
                                        <div class="rep-item" data-search="<?= htmlspecialchars($search_str); ?>" onclick="selectRep(<?= (int)$s['id']; ?>, '<?= htmlspecialchars(addslashes($s['sname'] . ' (' . $s['scode'] . ')')) ?>')">
                                            <strong><?= htmlspecialchars($s['sname']); ?></strong>
                                            <span class="meta"><?= $s['scode'] ? "(" . htmlspecialchars($s['scode']) . ")" : ''; ?> <?= $s['class_name'] ? "- " . htmlspecialchars($s['class_name']) : ''; ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="selected-rep" id="selectedRepBox">
                                <span id="selectedRepName"></span>
                                <i class="fas fa-times remove-rep" onclick="clearRep()"></i>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save / Update Room</button>
                </form>
            </div>
        </main>
    </div>
</div>
<script>
    const html = document.documentElement, toggle = document.getElementById('themeToggle');
    html.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light');
    toggle.addEventListener('click', () => { const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light'; html.setAttribute('data-theme', next); localStorage.setItem('educbridge-theme', next); toggle.querySelector('i').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon'; });
    if(html.getAttribute('data-theme') === 'dark') toggle.querySelector('i').className = 'fas fa-sun';
    const ham = document.getElementById('hamburger'), sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });

    function showRepList() { document.getElementById('repList').classList.add('active'); }
    function filterReps() {
        const query = document.getElementById('repSearchInput').value.toLowerCase();
        document.querySelectorAll('.rep-item').forEach(item => {
            item.style.display = item.getAttribute('data-search').includes(query) ? 'block' : 'none';
        });
    }
    function selectRep(id, name) {
        document.getElementById('rep_id_hidden').value = id;
        document.getElementById('selectedRepName').innerText = name;
        document.getElementById('selectedRepBox').classList.add('active');
        document.getElementById('repSearchInput').value = '';
        document.getElementById('repList').classList.remove('active');
    }
    function clearRep() {
        document.getElementById('rep_id_hidden').value = '0';
        document.getElementById('selectedRepBox').classList.remove('active');
    }
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.rep-selector')) document.getElementById('repList').classList.remove('active');
    });

    function checkRoomExist(rawName) {
        if (rawName.trim() === '') return;
        const fullName = '<?= htmlspecialchars($school_code, ENT_QUOTES); ?>-' + rawName.trim();
        fetch('ajax-check-room.php?name=' + encodeURIComponent(fullName) + '&school_id=<?= (int)$school_id; ?>')
            .then(res => res.json())
            .then(data => {
                if (data.exists) {
                    document.getElementById('num_beds_input').value = data.capacity;
                    document.getElementById('roomForm').style.border = '2px solid var(--warning)';
                    alert('Room already exists! Details loaded for editing.');
                }
            }).catch(err => console.log(err));
    }
</script>
</body>
</html>