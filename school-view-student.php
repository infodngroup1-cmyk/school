<?php
require_once 'db.php';
require_once '_school-auth.php';

/*
|--------------------------------------------------------------------------
| VALIDATE ID
|--------------------------------------------------------------------------
*/
$student_id = (int)($_GET['id'] ?? 0);
if ($student_id <= 0) {
    header("Location: school-students.php?error=" . urlencode("Invalid student ID."));
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH STUDENT DATA
|--------------------------------------------------------------------------
*/
$stmt = mysqli_prepare($conn, "
    SELECT s.*, 
           c.class_name, c.level AS class_level, c.year_of_study,
           c.academic_year AS class_academic_year
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id AND c.school_id = s.school_id
    WHERE s.id = ? AND s.school_id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "ii", $student_id, $school_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$student) {
    header("Location: school-students.php?error=" . urlencode("Student not found."));
    exit;
}

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/
function getInitials($name) {
    $out = '';
    foreach (explode(' ', trim((string)$name)) as $p) {
        if ($p !== '') { $out .= strtoupper($p[0]); if (strlen($out) >= 2) break; }
    }
    return $out !== '' ? $out : 'S';
}

$full_name = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
if ($full_name === '') $full_name = 'Unnamed Student';
$initials_s = getInitials($full_name);

$level_map = ['Nursery'=>'Nursery','Primary'=>'Primary','O_Level'=>"O' Level",'A_Level'=>"A' Level"];
$level_colors = ['Nursery'=>'pink','Primary'=>'blue','O_Level'=>'green','A_Level'=>'orange'];

$student_level = $student['class_level'] ?? $student['level'] ?? 'Primary';
$student_level_label = $level_map[$student_level] ?? $student_level;
$level_col = $level_colors[$student_level] ?? 'gray';

$code = !empty($student['student_code']) ? $student['student_code'] : ('STD-' . str_pad($student['id'], 5, '0', STR_PAD_LEFT));

// Calculate Age if DOB exists
$age = '';
if (!empty($student['dob'])) {
    try {
        $dob = new DateTime($student['dob']);
        $now = new DateTime();
        $age = $dob->diff($now)->y . ' years old';
    } catch (Exception $e) {}
}

$flash_message = "";
$flash_type = "";
if (isset($_GET['updated'])) { $flash_message = "Student updated successfully."; $flash_type = "success"; }
if (isset($_GET['error'])) { $flash_message = urldecode($_GET['error']); $flash_type = "error"; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() { document.documentElement.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light'); })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($full_name); ?> | Educ Bridge</title>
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
            --danger: #ef4444;  --danger-light: rgba(239,68,68,0.1);
            --purple: #7c3aed;
            --sidebar-bg: #ffffff;
            --sidebar-hover: rgba(37, 99, 235, 0.06);
            --sidebar-active: rgba(37, 99, 235, 0.10);
            --sidebar-text: #475569;
            --sidebar-text-active: #0f172a;
            --sidebar-border: #e2e8f0;
            --sidebar-title: #94a3b8;
            --bg-body: #f8fafc; --bg-card: #ffffff; --bg-alt: #f1f5f9;
            --text-primary: #0f172a; --text-secondary: #475569; --text-muted: #64748b;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.07);
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.08);
            --shadow-sidebar: 0 0 30px rgba(0,0,0,0.05);
            --transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
        }
        [data-theme="dark"] {
            --primary: #3b82f6; --primary-dark: #2563eb; --primary-light: #1e3a5f;
            --success: #34d399; --success-light: rgba(16,185,129,0.15);
            --warning: #fbbf24; --warning-light: rgba(245,158,11,0.18);
            --danger: #f87171;  --danger-light: rgba(239,68,68,0.15);
            --purple: #a78bfa;
            --sidebar-bg: #0f172a;
            --sidebar-hover: rgba(255,255,255,0.06);
            --sidebar-active: rgba(59, 130, 246, 0.18);
            --sidebar-text: #cbd5e1;
            --sidebar-text-active: #ffffff;
            --sidebar-border: rgba(255,255,255,0.08);
            --sidebar-title: #94a3b8;
            --bg-body: #0b1120; --bg-card: #1e293b; --bg-alt: #1a2332;
            --text-primary: #f1f5f9; --text-secondary: #cbd5e1; --text-muted: #94a3b8;
            --border-color: #334155;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.3);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.4);
            --shadow-lg: 0 20px 45px rgba(0,0,0,0.5);
            --shadow-sidebar: 0 0 30px rgba(0,0,0,0.4);
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        html, body { min-height: 100vh; }
        body { font-family:'Inter',sans-serif; background:var(--bg-body); color:var(--text-primary); transition:background 0.4s ease, color 0.4s ease; overflow-x:hidden; }
        .layout { display:flex; min-height:100vh; }

        /* SIDEBAR */
        .sidebar { width:260px; background:var(--sidebar-bg); color:var(--sidebar-text); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; transition:var(--transition); border-right:1px solid var(--sidebar-border); box-shadow:var(--shadow-sidebar); }
        .sidebar-header { padding:22px 22px 18px; border-bottom:1px solid var(--sidebar-border); display:flex; align-items:center; gap:12px; }
        .sidebar-header img { width:42px; height:42px; object-fit:contain; border-radius:50%; border:2px solid var(--sidebar-border); padding:2px; background:#fff; }
        .sidebar-brand { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:var(--text-primary); line-height:1.2; }
        .sidebar-brand span { color:var(--primary); }
        .sidebar-brand small { display:block; font-size:11px; font-weight:500; color:var(--text-muted); letter-spacing:0.4px; margin-top:2px; text-transform:uppercase; }
        .sidebar-nav { flex:1; padding:18px 12px; overflow-y:auto; }
        .nav-section-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:var(--sidebar-title); padding:12px 14px 8px; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:11px 14px; color:var(--sidebar-text); text-decoration:none; font-size:14px; font-weight:500; border-radius:10px; margin-bottom:4px; transition:var(--transition); position:relative; }
        .nav-item i.nav-icon { width:20px; text-align:center; font-size:15px; }
        .nav-item:hover { background:var(--sidebar-hover); color:var(--sidebar-text-active); }
        .nav-item:hover i.nav-icon { color:var(--primary); }
        .nav-item.active { background:var(--sidebar-active); color:var(--sidebar-text-active); }
        .nav-item.active i.nav-icon { color:var(--primary); }
        .nav-item.active::before { content:''; position:absolute; left:0; top:8px; bottom:8px; width:3px; background:var(--primary); border-radius:0 4px 4px 0; }
        .sidebar-profile { border-top:1px solid var(--sidebar-border); padding:16px 18px; display:flex; align-items:center; gap:12px; }
        .sidebar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:15px; font-weight:700; flex-shrink:0; }
        .sidebar-profile-info { flex:1; min-width:0; }
        .sidebar-profile-info .p-name { font-size:13.5px; font-weight:600; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-profile-info .p-role { font-size:11.5px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-logout { width:34px; height:34px; border-radius:8px; background:var(--danger-light); color:var(--danger); display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:13px; flex-shrink:0; transition:var(--transition); }
        .sidebar-logout:hover { background:var(--danger); color:#fff; }

        /* MAIN & TOPBAR */
        .main { flex:1; margin-left:260px; min-height:100vh; display:flex; flex-direction:column; }
        .topbar { background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:14px 28px; display:flex; align-items:center; justify-content:space-between; gap:16px; position:sticky; top:0; z-index:50; }
        .topbar-left { display:flex; align-items:center; gap:14px; }
        .hamburger { display:none; width:40px; height:40px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-secondary); align-items:center; justify-content:center; cursor:pointer; font-size:15px; }
        .hamburger:hover { border-color:var(--primary); color:var(--primary); }
        .page-title { font-family:'Poppins',sans-serif; font-size:20px; font-weight:700; letter-spacing:-0.4px; }
        .page-subtitle { font-size:13px; color:var(--text-muted); margin-top:2px; }
        .topbar-actions { display:flex; align-items:center; gap:10px; }
        .topbar-btn { width:42px; height:42px; border-radius:50%; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); text-decoration:none; }
        .topbar-btn:hover { border-color:var(--primary); color:var(--primary); }
        .topbar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; box-shadow:0 4px 12px rgba(59,130,246,0.3); cursor:pointer; }

        /* CONTENT */
        .content { padding:28px; flex:1; }
        .back-link { display:inline-flex; align-items:center; gap:8px; color:var(--primary); text-decoration:none; font-size:14px; font-weight:600; margin-bottom:18px; transition:var(--transition); }
        .back-link:hover { color:var(--primary-dark); gap:11px; }

        .alert { padding:13px 16px; border-radius:10px; margin-bottom:20px; font-size:14px; display:flex; align-items:flex-start; gap:10px; line-height:1.5; }
        .alert-success { background: var(--success-light); color:#059669; border:1px solid rgba(16,185,129,0.25); }
        [data-theme="dark"] .alert-success { color:#34d399; }
        .alert-error { background: var(--danger-light); color:#dc2626; border:1px solid rgba(239,68,68,0.25); }
        [data-theme="dark"] .alert-error { color:#f87171; }

        .profile-hero {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 24px;
            display: flex;
            align-items: flex-start;
            gap: 24px;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        .profile-hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 6px;
            background: linear-gradient(90deg, var(--primary), var(--purple));
        }
        .hero-avatar {
            width: 100px; height: 100px;
            border-radius: 20px;
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Poppins', sans-serif;
            font-size: 32px; font-weight: 800;
            flex-shrink: 0;
            box-shadow: 0 10px 25px rgba(37,99,235,0.3);
            overflow: hidden;
        }
        .hero-avatar img { width: 100%; height: 100%; object-fit: cover; }
        
        .hero-info { flex: 1; min-width: 0; }
        .hero-info .name { font-family: 'Poppins', sans-serif; font-size: 26px; font-weight: 800; color: var(--text-primary); letter-spacing: -0.5px; margin-bottom: 6px; }
        .hero-info .meta { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; margin-bottom: 12px; }
        .hero-info .code { font-family: 'Courier New', monospace; font-size: 14px; font-weight: 700; color: var(--primary); background: rgba(37,99,235,0.1); padding: 4px 10px; border-radius: 6px; border: 1px dashed rgba(37,99,235,0.3); }
        
        .hero-actions { display: flex; flex-direction: column; gap: 10px; flex-shrink: 0; }

        .grid-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .info-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; box-shadow: var(--shadow-sm); }
        .info-card h3 { font-family: 'Poppins', sans-serif; font-size: 16px; font-weight: 700; color: var(--text-primary); margin-bottom: 18px; display: flex; align-items: center; gap: 8px; padding-bottom: 12px; border-bottom: 1px dashed var(--border-color); }
        .info-card h3 i { color: var(--primary); }

        .info-list { display: flex; flex-direction: column; gap: 14px; }
        .info-item { display: flex; align-items: flex-start; gap: 12px; }
        .info-item .icon { width: 32px; height: 32px; border-radius: 8px; background: var(--bg-alt); color: var(--text-secondary); display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .info-item .data { flex: 1; min-width: 0; }
        .info-item .lbl { font-size: 11.5px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; }
        .info-item .val { font-size: 14px; font-weight: 500; color: var(--text-primary); word-break: break-word; }
        .info-item .val.mono { font-family: 'Courier New', monospace; }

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

        .btn { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:10px; font-size:13.5px; font-weight:600; text-decoration:none; cursor:pointer; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); transition:var(--transition); font-family:'Inter',sans-serif; }
        .btn:hover { border-color:var(--primary); color:var(--primary); transform:translateY(-1px); }
        .btn.primary { background:var(--primary); color:#fff; border-color:var(--primary); box-shadow:0 4px 12px rgba(37,99,235,0.25); }
        .btn.primary:hover { background:var(--primary-dark); color:#fff; }
        .btn.danger { background:transparent; color:var(--danger); border-color:rgba(239,68,68,0.3); }
        .btn.danger:hover { background:var(--danger-light); border-color:var(--danger); }

        .overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,0.5); z-index:90; }
        .overlay.show { display:block; }

        @media (max-width: 1000px) {
            .grid-layout { grid-template-columns: 1fr; }
        }
        @media (max-width: 900px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); }
            .main { margin-left:0; }
            .hamburger { display:flex; }
            .profile-hero { flex-direction: column; align-items: center; text-align: center; }
            .hero-info .meta { justify-content: center; }
            .hero-actions { flex-direction: row; width: 100%; justify-content: center; }
        }
        @media (max-width: 600px) {
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
            .page-title { font-size:17px; }
            .profile-hero { padding: 20px; }
            .hero-avatar { width: 80px; height: 80px; font-size: 26px; }
            .hero-info .name { font-size: 22px; }
        }
    </style>
</head>
<body>

<div class="layout">

    <!-- SIDEBAR -->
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
            <a href="school-students.php" class="nav-item active"><i class="fas fa-user-graduate nav-icon"></i> Students</a>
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
            <a href="school-logout.php" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Student Profile</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?> · Admin: <?= htmlspecialchars($school_admin); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <a href="school-students.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Students</a>

            <?php if ($flash_message !== ""): ?>
                <div class="alert alert-<?= htmlspecialchars($flash_type); ?>">
                    <i class="fas <?= $flash_type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>" style="margin-top:2px;"></i>
                    <span><?= htmlspecialchars($flash_message); ?></span>
                </div>
            <?php endif; ?>

            <!-- PROFILE HERO -->
            <div class="profile-hero">
                <div class="hero-avatar">
                    <?php if (!empty($student['avatar'])): ?>
                        <img src="<?= htmlspecialchars($student['avatar']); ?>" alt="Avatar">
                    <?php else: ?>
                        <?= htmlspecialchars($initials_s); ?>
                    <?php endif; ?>
                </div>
                
                <div class="hero-info">
                    <div class="name"><?= htmlspecialchars($full_name); ?></div>
                    <div class="meta">
                        <span class="code"><i class="fas fa-id-badge"></i> <?= htmlspecialchars($code); ?></span>
                        <?php if ($student['status'] === 'active'): ?>
                            <span class="pill green"><i class="fas fa-check-circle"></i> Active</span>
                        <?php else: ?>
                            <span class="pill gray"><i class="fas fa-ban"></i> Inactive</span>
                        <?php endif; ?>
                        <?php if ($student['is_transferred']): ?>
                            <span class="pill red"><i class="fas fa-right-left"></i> Transferred</span>
                        <?php endif; ?>
                        <?php if ($student['has_disability']): ?>
                            <span class="pill orange" title="<?= htmlspecialchars($student['disability_details'] ?? ''); ?>"><i class="fas fa-wheelchair"></i> Has Disability</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 14px; color: var(--text-secondary); display: flex; gap: 16px; flex-wrap: wrap;">
                        <span><i class="fas fa-school" style="color:var(--text-muted);margin-right:4px;"></i> <?= htmlspecialchars($student['class_name'] ?: 'Unassigned Class'); ?></span>
                        <span><i class="fas fa-graduation-cap" style="color:var(--text-muted);margin-right:4px;"></i> <?= htmlspecialchars($student_level_label); ?></span>
                        <span><i class="fas fa-calendar-alt" style="color:var(--text-muted);margin-right:4px;"></i> <?= htmlspecialchars($student['class_academic_year'] ?: 'N/A'); ?></span>
                    </div>
                </div>

                <div class="hero-actions">
                    <a href="school-edit-student.php?id=<?= (int)$student_id; ?>" class="btn primary"><i class="fas fa-pen"></i> Edit Student</a>
                    <a href="academic-reports.php?print_class=<?= (int)$student['class_id']; ?>&search_q=<?= urlencode($full_name); ?>&print_term=0&print_year=<?= urlencode($student['academic_year'] ?: date('Y').'-'.(date('Y')+1)); ?>" target="_blank" class="btn"><i class="fas fa-print"></i> Print Report</a>
                </div>
            </div>

            <!-- DETAILS GRID -->
            <div class="grid-layout">
                
                <!-- Personal Info -->
                <div class="info-card">
                    <h3><i class="fas fa-user-circle"></i> Personal Information</h3>
                    <div class="info-list">
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-venus-mars"></i></div>
                            <div class="data">
                                <div class="lbl">Sex</div>
                                <div class="val"><?= htmlspecialchars($student['sex'] ?: '—'); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-cake-candles"></i></div>
                            <div class="data">
                                <div class="lbl">Date of Birth</div>
                                <div class="val"><?= $student['dob'] ? date('M j, Y', strtotime($student['dob'])) . ' <span style="color:var(--text-muted);font-size:12px;">('.$age.')</span>' : '—'; ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-id-card"></i></div>
                            <div class="data">
                                <div class="lbl">National ID</div>
                                <div class="val mono"><?= htmlspecialchars($student['id_number'] ?: '—'); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-fingerprint"></i></div>
                            <div class="data">
                                <div class="lbl">Index Number</div>
                                <div class="val mono"><?= htmlspecialchars($student['index_number'] ?: '—'); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div class="data">
                                <div class="lbl">Address</div>
                                <div class="val">
                                    <?= htmlspecialchars(implode(', ', array_filter([
                                        $student['village'], 
                                        $student['cell'], 
                                        $student['sector'], 
                                        $student['district'], 
                                        $student['province'],
                                        $student['country']
                                    ])) ?: '—'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Parent / Guardian Info -->
                <div class="info-card">
                    <h3><i class="fas fa-users"></i> Parent & Guardian Details</h3>
                    <div class="info-list">
                        <!-- Father -->
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-user-tie"></i></div>
                            <div class="data">
                                <div class="lbl">Father's Name</div>
                                <div class="val"><?= htmlspecialchars($student['father_name'] ?: '—'); ?></div>
                                <?php if ($student['father_phone'] || $student['father_email']): ?>
                                    <div style="font-size: 12.5px; color: var(--primary); margin-top: 3px;">
                                        <?= $student['father_phone'] ? '<i class="fas fa-phone"></i> '.htmlspecialchars($student['father_phone']) : ''; ?>
                                        <?= $student['father_email'] ? ' <i class="fas fa-envelope" style="margin-left:6px;"></i> '.htmlspecialchars($student['father_email']) : ''; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Mother -->
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-user-tie"></i></div>
                            <div class="data">
                                <div class="lbl">Mother's Name</div>
                                <div class="val"><?= htmlspecialchars($student['mother_name'] ?: '—'); ?></div>
                                <?php if ($student['mother_phone'] || $student['mother_email']): ?>
                                    <div style="font-size: 12.5px; color: var(--primary); margin-top: 3px;">
                                        <?= $student['mother_phone'] ? '<i class="fas fa-phone"></i> '.htmlspecialchars($student['mother_phone']) : ''; ?>
                                        <?= $student['mother_email'] ? ' <i class="fas fa-envelope" style="margin-left:6px;"></i> '.htmlspecialchars($student['mother_email']) : ''; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Guardian -->
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-user-shield"></i></div>
                            <div class="data">
                                <div class="lbl">Guardian's Name</div>
                                <div class="val"><?= htmlspecialchars($student['guardian_name'] ?: '—'); ?></div>
                                <?php if ($student['guardian_phone'] || $student['guardian_email']): ?>
                                    <div style="font-size: 12.5px; color: var(--primary); margin-top: 3px;">
                                        <?= $student['guardian_phone'] ? '<i class="fas fa-phone"></i> '.htmlspecialchars($student['guardian_phone']) : ''; ?>
                                        <?= $student['guardian_email'] ? ' <i class="fas fa-envelope" style="margin-left:6px;"></i> '.htmlspecialchars($student['guardian_email']) : ''; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academic Info -->
                <div class="info-card">
                    <h3><i class="fas fa-graduation-cap"></i> Academic Details</h3>
                    <div class="info-list">
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-school"></i></div>
                            <div class="data">
                                <div class="lbl">Current Class</div>
                                <div class="val"><?= htmlspecialchars($student['class_name'] ?: 'Unassigned'); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-layer-group"></i></div>
                            <div class="data">
                                <div class="lbl">Academic Level</div>
                                <div class="val"><span class="pill <?= $level_col; ?>"><?= htmlspecialchars($student_level_label); ?></span></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-calendar-check"></i></div>
                            <div class="data">
                                <div class="lbl">Academic Year</div>
                                <div class="val"><?= htmlspecialchars($student['academic_year'] ?: ($student['class_academic_year'] ?: '—')); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-book"></i></div>
                            <div class="data">
                                <div class="lbl">Previous School</div>
                                <div class="val"><?= htmlspecialchars($student['previous_school'] ?: '—'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Info -->
                <div class="info-card">
                    <h3><i class="fas fa-address-book"></i> Contact Details</h3>
                    <div class="info-list">
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-phone"></i></div>
                            <div class="data">
                                <div class="lbl">Student Phone</div>
                                <div class="val"><?= htmlspecialchars($student['phone'] ?: '—'); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-envelope"></i></div>
                            <div class="data">
                                <div class="lbl">Student Email</div>
                                <div class="val"><?= htmlspecialchars($student['email'] ?: '—'); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-bell"></i></div>
                            <div class="data">
                                <div class="lbl">Preferred Contact</div>
                                <div class="val" style="text-transform: capitalize;"><?= htmlspecialchars($student['preferred_contact'] ?: '—'); ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-clock"></i></div>
                            <div class="data">
                                <div class="lbl">Registered On</div>
                                <div class="val"><?= $student['created_at'] ? date('M j, Y \a\t H:i', strtotime($student['created_at'])) : '—'; ?></div>
                            </div>
                        </div>
                    </div>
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
            localStorage.setItem('educbridge-theme', theme);
            if (theme === 'dark') { icon.classList.remove('fa-moon'); icon.classList.add('fa-sun'); }
            else { icon.classList.remove('fa-sun'); icon.classList.add('fa-moon'); }
        }
        applyTheme(localStorage.getItem('educbridge-theme') || 'light');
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
</script>

</body>
</html>