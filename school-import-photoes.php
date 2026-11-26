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
| CONFIG & HELPERS
|--------------------------------------------------------------------------
*/
$CFG = [
    'students_table'   => 'students',
    'classes_table'    => 'classes',
    'upload_dir'       => 'uploads/students/',
    'max_photo_bytes'  => 2 * 1024 * 1024,
];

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

/*
|--------------------------------------------------------------------------
| DETECT SCHEMA
|--------------------------------------------------------------------------
*/
$sCols = table_cols($conn, $CFG['students_table']);
$cCols = table_cols($conn, $CFG['classes_table']);

$col_code  = pick($sCols, ['student_code', 'student_id', 'admission_no', 'admission_number', 'reg_no', 'code']);
$col_photo = pick($sCols, ['photo', 'image', 'picture', 'profile_photo', 'avatar']);
$class_name_col = pick($cCols, ['class_name', 'name', 'title']);

if (!$col_photo && $sCols) {
    if (@mysqli_query($conn, "ALTER TABLE `{$CFG['students_table']}` ADD COLUMN `photo` VARCHAR(255) NULL")) {
        $col_photo = 'photo';
    }
}

/*
|--------------------------------------------------------------------------
| FETCH CLASSES
|--------------------------------------------------------------------------
*/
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

/*
|--------------------------------------------------------------------------
| HANDLE BULK UPLOAD
|--------------------------------------------------------------------------
*/
$results = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photos'])) {
    $sel_class = (int) ($_POST['class_id'] ?? 0);
    
    if ($sel_class <= 0) {
        $results['error'] = "Please select a class first.";
    } elseif (!$col_code || !$col_photo) {
        $results['error'] = "Database schema is missing student code or photo columns.";
    } else {
        $dir = __DIR__ . '/' . $CFG['upload_dir'];
        if (!is_dir($dir)) @mkdir($dir, 0755, true);

        $files = $_FILES['photos'];
        $success_count = 0;
        $fail_count = 0;
        $messages = [];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        foreach ($files['name'] as $key => $name) {
            if ($files['error'][$key] !== UPLOAD_ERR_OK) continue;
            
            $tmp_name = $files['tmp_name'][$key];
            $size     = $files['size'][$key];

            // Skip files over 2MB
            if ($size > $CFG['max_photo_bytes']) {
                $fail_count++;
                $messages[] = "❌ <b>$name</b> - File too large (max 2MB).";
                continue;
            }

            // Extract Student Code from filename (removing extension)
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $student_code = trim(pathinfo($name, PATHINFO_FILENAME));
            
            $mime = $finfo->file($tmp_name);
            if (!isset($allowed[$mime])) {
                $fail_count++;
                $messages[] = "❌ <b>$name</b> - Invalid format. Only JPG, PNG, WEBP allowed.";
                continue;
            }

            // Find the student by code within the selected class
            $stmt = mysqli_prepare($conn, "SELECT id, " . q($col_photo) . " AS old_photo FROM `{$CFG['students_table']}` WHERE school_id = ? AND class_id = ? AND " . q($col_code) . " = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "iis", $school_id, $sel_class, $student_code);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $stu = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);

            if (!$stu) {
                $fail_count++;
                $messages[] = "❌ <b>$name</b> - No student found with code <b>$student_code</b> in this class.";
                continue;
            }

            // Upload and Update
            $fname = 's' . $school_id . '_' . $stu['id'] . '_' . time() . '_' . rand(100,999) . '.' . $allowed[$mime];
            if (@move_uploaded_file($tmp_name, $dir . $fname)) {
                $path = $CFG['upload_dir'] . $fname;
                $stmt = mysqli_prepare($conn, "UPDATE `{$CFG['students_table']}` SET " . q($col_photo) . " = ? WHERE id = ? AND school_id = ?");
                mysqli_stmt_bind_param($stmt, "sii", $path, $stu['id'], $school_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Remove old photo if exists
                $old = (string) $stu['old_photo'];
                if ($old !== '' && strpos($old, $CFG['upload_dir']) === 0 && is_file(__DIR__ . '/' . $old)) @unlink(__DIR__ . '/' . $old);

                $success_count++;
                $messages[] = "✅ <b>$name</b> - Uploaded to <b>$student_code</b>.";
            } else {
                $fail_count++;
                $messages[] = "❌ <b>$name</b> - Failed to save file. Check folder permissions.";
            }
        }
        $results['summary'] = "Import Complete: <b>$success_count</b> Successful, <b>$fail_count</b> Failed.";
        $results['details'] = $messages;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Import Photos | Educ Bridge</title>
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
        .topbar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; box-shadow:0 4px 12px rgba(59,130,246,.3); }
        .content { padding:28px; flex:1; }

        /* SECTION CARD */
        .section-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; padding:26px; margin-bottom:24px; }
        .section-card-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; gap:12px; flex-wrap:wrap; }
        .section-card-header h3 { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; letter-spacing:-.3px; display:flex; align-items:center; gap:10px; }
        .section-card-header h3 i { color:var(--primary); font-size:17px; }

        /* FORM */
        .filter-form { display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end; }
        .field { display:flex; flex-direction:column; gap:6px; min-width:250px; flex:1; max-width:400px; }
        .field label { font-size:12.5px; font-weight:600; color:var(--text-secondary); }
        .field select, .field input[type="file"] { padding:11px 14px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-primary); font-family:inherit; font-size:14px; outline:none; transition:var(--transition); }
        .field select:focus, .field input:focus { border-color:var(--primary); }
        .btn { display:inline-flex; align-items:center; gap:8px; padding:11px 20px; border-radius:10px; border:1.5px solid var(--primary); background:var(--primary); color:#fff; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:var(--transition); }
        .btn:hover { background:var(--primary-dark); border-color:var(--primary-dark); transform:translateY(-1px); }
        
        /* RESULTS */
        .alert { padding:16px; border-radius:12px; font-size:14px; font-weight:500; margin-bottom:24px; }
        .alert.success { background:var(--success-light); color:var(--success); border:1px solid var(--success); }
        .alert.error { background:var(--danger-light); color:var(--danger); border:1px solid var(--danger); }
        .results-list { margin-top: 15px; max-height: 300px; overflow-y: auto; background: var(--bg-body); padding: 15px; border-radius: 10px; border: 1px solid var(--border-color); font-size: 13px; line-height: 1.8; }
        .results-list div { border-bottom: 1px solid var(--border-color); padding: 4px 0; }
        .results-list div:last-child { border-bottom: none; }

        @media (max-width:900px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); box-shadow:0 0 40px rgba(0,0,0,.2); }
            .main { margin-left:0; }
            .hamburger { display:flex; }
        }
        @media (max-width:600px) {
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
            .section-card { padding:18px; }
            .field { max-width:none; }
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
            <a href="school-import-photoes.php" class="nav-item active"><i class="fas fa-folder-open nav-icon"></i> Bulk Import</a>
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
            <a href="school-import-photoes.php?logout=1" class="sidebar-logout" title="Logout" aria-label="Logout">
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
                    <div class="page-title">Bulk Import Photos</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <a href="school-student-cards.php" class="btn ghost sm"><i class="fas fa-arrow-left"></i> Back to Cards</a>
                <div class="topbar-avatar" title="<?= htmlspecialchars($school_admin); ?>"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <!-- INSTRUCTIONS & FORM -->
            <div class="section-card">
                <div class="section-card-header">
                    <h3><i class="fas fa-cloud-upload-alt"></i> Upload Student Photos</h3>
                </div>
                
                <div style="background: var(--primary-light); color: var(--primary-dark); padding: 16px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; line-height: 1.6;">
                    <strong>Instructions:</strong><br>
                    1. Name your images exactly as the Student Code (e.g., <code>509872026.jpg</code>, <code>509872026.png</code>).<br>
                    2. Select the Class these students belong to.<br>
                    3. Select the folder (or select all images inside the folder) and click Upload.<br>
                    4. The system will automatically match the filename to the student.
                </div>

                <form method="post" enctype="multipart/form-data" class="filter-form">
                    <div class="field">
                        <label for="class_id">Select Class</label>
                        <select name="class_id" id="class_id" required>
                            <option value="">— Choose class —</option>
                            <?php foreach ($classes as $cid => $clabel): ?>
                                <option value="<?= (int) $cid; ?>"><?= htmlspecialchars($clabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="photos">Select Folder / Images</label>
                        <!-- webkitdirectory allows selecting a folder, multiple allows selecting multiple files -->
                        <input type="file" name="photos[]" id="photos" accept="image/jpeg,image/png,image/webp" multiple webkitdirectory required>
                    </div>

                    <button type="submit" class="btn" style="height: 42px;"><i class="fas fa-upload"></i> Start Bulk Upload</button>
                </form>
            </div>

            <!-- RESULTS SECTION -->
            <?php if (!empty($results)): ?>
                <div class="section-card">
                    <div class="section-card-header">
                        <h3><i class="fas fa-list-alt"></i> Import Results</h3>
                    </div>
                    
                    <?php if (isset($results['error'])): ?>
                        <div class="alert error">
                            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($results['error']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($results['summary'])): ?>
                        <div class="alert success">
                            <i class="fas fa-check-circle"></i> <?= $results['summary']; ?>
                        </div>
                        
                        <div class="results-list">
                            <?php foreach ($results['details'] as $msg): ?>
                                <div><?= $msg; ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<script>
    // ===== SIDEBAR (mobile) =====
    (function () {
        const hamburger = document.getElementById('hamburger');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const open = () => { sidebar.classList.add('open'); overlay.classList.add('show'); };
        const close = () => { sidebar.classList.remove('open'); overlay.classList.remove('show'); };
        if(hamburger) hamburger.addEventListener('click', () => sidebar.classList.contains('open') ? close() : open());
        if(overlay) overlay.addEventListener('click', close);
    })();
</script>

</body>
</html>