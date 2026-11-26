<?php
require_once 'db.php';
require_once '_school-auth.php';

/*
|--------------------------------------------------------------------------
| HANDLE RECOVERY
|--------------------------------------------------------------------------
*/
if (isset($_GET['recover']) && ctype_digit((string)$_GET['recover'])) {
    $recover_id = (int)$_GET['recover'];
    
    // Fetch from deleted
    $stmt = mysqli_prepare($conn, "SELECT * FROM students_deleted WHERE id = ? AND school_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "ii", $recover_id, $school_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $student = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($student) {
        mysqli_begin_transaction($conn);
        try {
            // Remove the deleted_at tracking column from the data we insert back
            unset($student['deleted_at']);
            
            $columns = array_keys($student);
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $col_string = implode(', ', array_map(fn($c) => "`$c`", $columns));
            
            // Check if ID already exists in the active table (in case it was recreated)
            $chk_id = mysqli_prepare($conn, "SELECT id FROM students WHERE id = ?");
            mysqli_stmt_bind_param($chk_id, "i", $recover_id);
            mysqli_stmt_execute($chk_id);
            $id_exists = mysqli_num_rows(mysqli_stmt_get_result($chk_id)) > 0;
            mysqli_stmt_close($chk_id);

            if ($id_exists) {
                // If ID exists, we remove the ID from the array so it auto-increments a new one
                unset($student['id']);
                $columns = array_keys($student);
                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $col_string = implode(', ', array_map(fn($c) => "`$c`", $columns));
            }

            $sql_insert = "INSERT INTO students ($col_string) VALUES ($placeholders)";
            $insert_stmt = mysqli_prepare($conn, $sql_insert);
            if (!$insert_stmt) throw new Exception(mysqli_error($conn));
            
            $types = str_repeat('s', count($columns));
            $values = array_values($student);
            mysqli_stmt_bind_param($insert_stmt, $types, ...$values);
            
            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception(mysqli_error($conn));
            }
            mysqli_stmt_close($insert_stmt);

            // Delete from recycle bin
            $del_stmt = mysqli_prepare($conn, "DELETE FROM students_deleted WHERE id = ? AND school_id = ?");
            mysqli_stmt_bind_param($del_stmt, "ii", $recover_id, $school_id);
            mysqli_stmt_execute($del_stmt);
            mysqli_stmt_close($del_stmt);

            mysqli_commit($conn);
            header("Location: school-recycle-bin.php?recovered=1");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $recover_error = $e->getMessage();
        }
    } else {
        $recover_error = "Student not found in recycle bin.";
    }
}

/*
|--------------------------------------------------------------------------
| FETCH DELETED STUDENTS
|--------------------------------------------------------------------------
*/
$deleted_students = [];
$stmt = mysqli_prepare($conn, "
    SELECT sd.*, c.class_name 
    FROM students_deleted sd
    LEFT JOIN classes c ON c.id = sd.class_id AND c.school_id = sd.school_id
    WHERE sd.school_id = ?
    ORDER BY sd.deleted_at DESC
");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $school_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) $deleted_students[] = $row;
    mysqli_stmt_close($stmt);
}

// Helper for initials
function getInits($name) {
    $out = '';
    foreach (explode(' ', trim((string)$name)) as $p) {
        if ($p !== '') { $out .= strtoupper($p[0]); if (strlen($out) >= 2) break; }
    }
    return $out !== '' ? $out : 'S';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() { document.documentElement.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light'); })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recycle Bin | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb; --primary-dark: #1d4ed8;
            --success: #10b981; --danger: #ef4444; --warning: #f59e0b;
            --sidebar-bg: #ffffff; --sidebar-hover: rgba(37, 99, 235, 0.06); --sidebar-active: rgba(37, 99, 235, 0.10);
            --sidebar-text: #475569; --sidebar-text-active: #0f172a; --sidebar-border: #e2e8f0; --sidebar-title: #94a3b8;
            --bg-body: #f8fafc; --bg-card: #ffffff; --bg-alt: #f1f5f9;
            --text-primary: #0f172a; --text-secondary: #475569; --text-muted: #64748b;
            --border-color: #e2e8f0;
            --shadow-md: 0 4px 12px rgba(0,0,0,0.07); --shadow-lg: 0 20px 45px rgba(0,0,0,0.08);
            --transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
        }
        [data-theme="dark"] {
            --primary: #3b82f6; --primary-dark: #2563eb;
            --success: #34d399; --danger: #f87171; --warning: #fbbf24;
            --sidebar-bg: #0f172a; --sidebar-hover: rgba(255,255,255,0.06); --sidebar-active: rgba(59, 130, 246, 0.18);
            --sidebar-text: #cbd5e1; --sidebar-text-active: #ffffff; --sidebar-border: rgba(255,255,255,0.08); --sidebar-title: #94a3b8;
            --bg-body: #0b1120; --bg-card: #1e293b; --bg-alt: #1a2332;
            --text-primary: #f1f5f9; --text-secondary: #cbd5e1; --text-muted: #94a3b8;
            --border-color: #334155;
            --shadow-md: 0 4px 12px rgba(0,0,0,0.4); --shadow-lg: 0 20px 45px rgba(0,0,0,0.5);
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg-body); color: var(--text-primary); transition: background 0.4s, color 0.4s; overflow-x: hidden; }
        .layout { display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: 260px; background: var(--sidebar-bg); display: flex; flex-direction: column; position: fixed; top: 0; left: 0; height: 100vh; z-index: 100; border-right: 1px solid var(--sidebar-border); transition: var(--transition); }
        .sidebar-header { padding: 22px; border-bottom: 1px solid var(--sidebar-border); display: flex; align-items: center; gap: 12px; }
        .sidebar-header img { width: 42px; height: 42px; border-radius: 50%; border: 2px solid var(--sidebar-border); background: #fff; padding: 2px; }
        .sidebar-brand { font-family: 'Poppins', sans-serif; font-size: 18px; font-weight: 700; line-height: 1.2; }
        .sidebar-brand span { color: var(--primary); }
        .sidebar-brand small { display: block; font-size: 11px; color: var(--text-muted); margin-top: 2px; text-transform: uppercase; }
        .sidebar-nav { flex: 1; padding: 18px 12px; overflow-y: auto; }
        .nav-section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--sidebar-title); padding: 12px 14px 8px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 11px 14px; color: var(--sidebar-text); text-decoration: none; font-size: 14px; font-weight: 500; border-radius: 10px; margin-bottom: 4px; transition: var(--transition); position: relative; }
        .nav-item i.nav-icon { width: 20px; text-align: center; font-size: 15px; }
        .nav-item:hover { background: var(--sidebar-hover); color: var(--sidebar-text-active); }
        .nav-item.active { background: var(--sidebar-active); color: var(--sidebar-text-active); }
        .nav-item.active i.nav-icon { color: var(--primary); }
        .sidebar-profile { border-top: 1px solid var(--sidebar-border); padding: 16px 18px; display: flex; align-items: center; gap: 12px; }
        .sidebar-avatar { width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #3b82f6, #8b5cf6); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; }
        
        .main { flex: 1; margin-left: 260px; min-height: 100vh; display: flex; flex-direction: column; transition: var(--transition); }
        .topbar { background: var(--bg-card); border-bottom: 1px solid var(--border-color); padding: 14px 28px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .page-title { font-family: 'Poppins', sans-serif; font-size: 20px; font-weight: 700; }
        .topbar-actions { display: flex; gap: 10px; align-items: center; }
        .topbar-btn { width: 42px; height: 42px; border-radius: 50%; border: 1.5px solid var(--border-color); background: var(--bg-card); display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--text-secondary); }
        .content { padding: 28px; flex: 1; }

        /* CONTENT */
        .alert { padding: 13px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(16,185,129,0.1); color: #059669; border: 1px solid rgba(16,185,129,0.25); }
        .alert-error { background: rgba(239,68,68,0.1); color: #dc2626; border: 1px solid rgba(239,68,68,0.25); }

        .card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; overflow: hidden; box-shadow: var(--shadow-md); }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        thead th { background: var(--bg-alt); text-align: left; font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); padding: 12px 16px; border-bottom: 1px solid var(--border-color); }
        tbody td { padding: 12px 16px; font-size: 13.5px; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
        tbody tr:hover { background: var(--bg-alt); }
        
        .st-cell { display: flex; align-items: center; gap: 12px; }
        .st-avatar { width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg,#ef4444,#f87171); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
        
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1.5px solid var(--border-color); background: var(--bg-card); color: var(--text-primary); transition: var(--transition); text-decoration: none; }
        .btn:hover { border-color: var(--primary); color: var(--primary); }
        .btn.success { background: var(--success); color: #fff; border-color: var(--success); }
        .btn.success:hover { background: #059669; color: #fff; }

        .empty-state { text-align: center; padding: 60px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 50px; opacity: 0.35; margin-bottom: 14px; display: block; }

        @media (max-width: 900px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main { margin-left: 0; } }
    </style>
</head>
<body>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="Logo">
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
            
            <a href="school-reports.php" class="nav-item active"><i class="fas fa-chart-line nav-icon"></i> Reports</a>
            <a href="academic-reports.php" class="nav-item"><i class="fas fa-file-alt nav-icon"></i> Academic Reports</a>
            <a href="school-settings.php" class="nav-item"><i class="fas fa-cog nav-icon"></i> Settings</a>
        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= htmlspecialchars($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($school_admin); ?></div>
                <div class="p-role"><?= htmlspecialchars($short_school); ?></div>
            </div>
            <a href="school-logout.php" class="sidebar-logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <div class="page-title">Recycle Bin</div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">
            <?php if (isset($_GET['recovered'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Student recovered successfully.
                </div>
            <?php endif; ?>
            <?php if (isset($recover_error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($recover_error); ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <?php if (empty($deleted_students)): ?>
                    <div class="empty-state">
                        <i class="fas fa-trash-alt"></i>
                        <h3>Recycle Bin is Empty</h3>
                        <p>Deleted students will appear here for recovery.</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Student Name</th>
                                    <th>Class</th>
                                    <th>Deleted On</th>
                                    <th style="text-align:right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($deleted_students as $s): 
                                    $fullname = trim($s['first_name'] . ' ' . $s['last_name']);
                                    $inits = getInits($fullname);
                                ?>
                                    <tr>
                                        <td><span style="font-family:monospace;font-weight:700;"><?= htmlspecialchars($s['student_code'] ?: 'N/A'); ?></span></td>
                                        <td>
                                            <div class="st-cell">
                                                <div class="st-avatar"><?= htmlspecialchars($inits); ?></div>
                                                <div>
                                                    <div style="font-weight:600;"><?= htmlspecialchars($fullname); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($s['class_name'] ?: 'Unassigned'); ?></td>
                                        <td><?= date('M j, Y H:i', strtotime($s['deleted_at'])); ?></td>
                                        <td style="text-align:right;">
                                            <a href="school-recycle-bin.php?recover=<?= $s['id']; ?>" class="btn success" onclick="return confirm('Recover this student back to the active list?');">
                                                <i class="fas fa-undo"></i> Recover
                                            </a>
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
</script>

</body>
</html>