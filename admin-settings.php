<?php
session_start();
require_once 'db.php';

/* AUTH */
if (empty($_SESSION["admin_id"]) || empty($_SESSION["admin_verified"])) {
    header("Location: admin-login.php");
    exit;
}

$admin_id    = (int) $_SESSION["admin_id"];
$admin_name  = $_SESSION["admin_name"]  ?? 'Administrator';
$admin_email = $_SESSION["admin_email"] ?? '';

$initials = "";
foreach (explode(" ", trim($admin_name)) as $part) {
    if ($part !== "") { $initials .= strtoupper($part[0]); if (strlen($initials) >= 2) break; }
}
if ($initials === "") $initials = "A";

if (isset($_GET["logout"])) {
    session_unset(); session_destroy();
    header("Location: admin-login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings | Educ Bridge Admin</title>
<link rel="icon" type="image/png" href="logo.png">

<!-- Apply saved theme BEFORE page paints (prevents flash) -->
<script>
    (function () {
        try {
            var t = localStorage.getItem('educbridge-theme') || 'light';
            document.documentElement.setAttribute('data-theme', t);
        } catch (e) {}
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    /* ============ LIGHT THEME ============ */
    :root{
        --primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;
        --success:#10b981;--success-light:rgba(16,185,129,.1);
        --warning:#f59e0b;--warning-light:rgba(245,158,11,.12);
        --danger:#ef4444;--danger-light:rgba(239,68,68,.1);
        --info:#0ea5e9;

        /* Sidebar (light) */
        --sidebar-bg:#ffffff;
        --sidebar-hover:#f1f5f9;
        --sidebar-active:#dbeafe;
        --sidebar-text:#475569;
        --sidebar-text-hover:#0f172a;
        --sidebar-text-active:#1d4ed8;
        --sidebar-border:#e2e8f0;
        --sidebar-title:#94a3b8;
        --sidebar-brand:#0f172a;
        --sidebar-brand-accent:#2563eb;
        --sidebar-muted:#64748b;
        --sidebar-icon-hover:#2563eb;
        --sidebar-icon-active:#2563eb;
        --sidebar-accent-bar:#2563eb;
        --sidebar-logo-border:#e2e8f0;
        --sidebar-profile-bg:#f8fafc;
        --sidebar-logout-bg:rgba(239,68,68,.1);
        --sidebar-logout-fg:#ef4444;
        --shadow-sidebar:0 0 30px rgba(0,0,0,.05);

        --bg-body:#f8fafc;--bg-card:#fff;--bg-alt:#f1f5f9;
        --text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;
        --border-color:#e2e8f0;
        --badge-warn-text:#b45309;
        --shadow-sm:0 1px 3px rgba(0,0,0,.06);--shadow-md:0 4px 12px rgba(0,0,0,.07);
        --shadow-lg:0 20px 45px rgba(0,0,0,.08);
        --transition:all .3s cubic-bezier(.4,0,.2,1);
    }

    /* ============ DARK THEME ============ */
    [data-theme="dark"]{
        --primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;
        --success:#34d399;--success-light:rgba(16,185,129,.15);
        --warning:#fbbf24;--warning-light:rgba(245,158,11,.18);
        --danger:#f87171;--danger-light:rgba(239,68,68,.15);
        --info:#38bdf8;

        /* Sidebar (dark) */
        --sidebar-bg:#020617;
        --sidebar-hover:rgba(255,255,255,.05);
        --sidebar-active:rgba(59,130,246,.2);
        --sidebar-text:#94a3b8;
        --sidebar-text-hover:#ffffff;
        --sidebar-text-active:#ffffff;
        --sidebar-border:rgba(255,255,255,.06);
        --sidebar-title:#64748b;
        --sidebar-brand:#ffffff;
        --sidebar-brand-accent:#60a5fa;
        --sidebar-muted:#94a3b8;
        --sidebar-icon-hover:#60a5fa;
        --sidebar-icon-active:#60a5fa;
        --sidebar-accent-bar:#3b82f6;
        --sidebar-logo-border:rgba(255,255,255,.15);
        --sidebar-profile-bg:rgba(255,255,255,.02);
        --sidebar-logout-bg:rgba(239,68,68,.12);
        --sidebar-logout-fg:#f87171;
        --shadow-sidebar:0 0 30px rgba(0,0,0,.4);

        --bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#1a2332;
        --text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;
        --border-color:#334155;
        --badge-warn-text:#fbbf24;
        --shadow-sm:0 1px 3px rgba(0,0,0,.3);--shadow-md:0 4px 12px rgba(0,0,0,.4);
        --shadow-lg:0 20px 45px rgba(0,0,0,.5);
    }

    *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
    html,body{min-height:100vh}
    body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);transition:background .4s ease,color .4s ease;overflow-x:hidden}
    .layout{display:flex;min-height:100vh}

    /* SIDEBAR */
    .sidebar{width:260px;background:var(--sidebar-bg);color:var(--sidebar-text);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;border-right:1px solid var(--sidebar-border);box-shadow:var(--shadow-sidebar);transition:transform .3s ease,background .4s ease,border-color .4s ease,color .4s ease}
    .sidebar-header{padding:22px 22px 18px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px}
    .sidebar-header img{width:42px;height:42px;object-fit:contain;border-radius:50%;border:2px solid var(--sidebar-logo-border);padding:2px;background:#fff}
    .sidebar-brand{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;color:var(--sidebar-brand);line-height:1.2}
    .sidebar-brand span{color:var(--sidebar-brand-accent)}
    .sidebar-brand small{display:block;font-size:11px;font-weight:500;color:var(--sidebar-muted);letter-spacing:.4px;margin-top:2px;text-transform:uppercase}
    .sidebar-nav{flex:1;padding:18px 12px;overflow-y:auto}
    .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:12px 14px 8px}
    .nav-item{display:flex;align-items:center;gap:12px;padding:11px 14px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;border-radius:10px;margin-bottom:4px;transition:var(--transition);position:relative}
    .nav-item i.nav-icon{width:20px;text-align:center;font-size:15px}
    .nav-item:hover{background:var(--sidebar-hover);color:var(--sidebar-text-hover)}
    .nav-item:hover i.nav-icon{color:var(--sidebar-icon-hover)}
    .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active)}
    .nav-item.active i.nav-icon{color:var(--sidebar-icon-active)}
    .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--sidebar-accent-bar);border-radius:0 4px 4px 0}
    .sidebar-profile{border-top:1px solid var(--sidebar-border);padding:16px 18px;display:flex;align-items:center;gap:12px;background:var(--sidebar-profile-bg);transition:background .4s ease,border-color .4s ease}
    .sidebar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;flex-shrink:0;box-shadow:0 4px 12px rgba(59,130,246,.35)}
    .sidebar-profile-info{flex:1;min-width:0}
    .sidebar-profile-info .p-name{font-size:13.5px;font-weight:600;color:var(--sidebar-brand);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sidebar-profile-info .p-role{font-size:11.5px;color:var(--sidebar-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sidebar-logout{width:34px;height:34px;border-radius:8px;background:var(--sidebar-logout-bg);color:var(--sidebar-logout-fg);display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:13px;flex-shrink:0;transition:var(--transition)}
    .sidebar-logout:hover{background:#ef4444;color:#fff}

    /* MAIN */
    .main{flex:1;margin-left:260px;min-height:100vh;display:flex;flex-direction:column;transition:margin-left .3s ease}
    .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:16px;position:sticky;top:0;z-index:50;transition:background .4s ease,border-color .4s ease}
    .topbar-left{display:flex;align-items:center;gap:14px}
    .hamburger{display:none;width:40px;height:40px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;font-size:15px}
    .hamburger:hover{border-color:var(--primary);color:var(--primary)}
    .page-title{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;letter-spacing:-.4px}
    .page-subtitle{font-size:13px;color:var(--text-muted);margin-top:2px}
    .topbar-actions{display:flex;align-items:center;gap:10px}
    .topbar-btn{width:42px;height:42px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:15px;text-decoration:none;transition:var(--transition)}
    .topbar-btn:hover{border-color:var(--primary);color:var(--primary);transform:translateY(-1px)}
    .topbar-btn.theme-btn:hover{transform:rotate(20deg)}
    .topbar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-family:'Poppins',sans-serif;font-size:14px;font-weight:700;box-shadow:0 4px 12px rgba(59,130,246,.3);cursor:pointer}

    .content{padding:28px;flex:1;display:flex;align-items:center;justify-content:center;min-height:calc(100vh - 71px)}

    /* Maintenance card */
    .maint-card{
        max-width:640px;width:100%;
        background:var(--bg-card);border:1px solid var(--border-color);
        border-radius:24px;padding:48px 44px;
        text-align:center;position:relative;overflow:hidden;
        box-shadow:var(--shadow-lg);
        transition:background .4s ease,border-color .4s ease;
    }
    .maint-card::before{
        content:'';position:absolute;top:-70px;right:-70px;
        width:220px;height:220px;border-radius:50%;
        background:radial-gradient(circle,rgba(37,99,235,.18) 0%,transparent 70%);
        pointer-events:none;
    }
    .maint-card::after{
        content:'';position:absolute;bottom:-90px;left:-60px;
        width:240px;height:240px;border-radius:50%;
        background:radial-gradient(circle,rgba(124,58,237,.14) 0%,transparent 70%);
        pointer-events:none;
    }
    .maint-icon{
        width:110px;height:110px;border-radius:50%;
        background:linear-gradient(135deg,#2563eb,#7c3aed);
        color:#fff;
        display:inline-flex;align-items:center;justify-content:center;
        font-size:46px;margin-bottom:22px;
        box-shadow:0 18px 40px rgba(37,99,235,.35);
        position:relative;z-index:1;
        animation:pulse 2.4s ease-in-out infinite;
    }
    @keyframes pulse{
        0%,100%{transform:scale(1);box-shadow:0 18px 40px rgba(37,99,235,.35)}
        50%{transform:scale(1.05);box-shadow:0 22px 48px rgba(37,99,235,.5)}
    }
    .maint-icon i{animation:spin 6s linear infinite}
    @keyframes spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}

    .status-badge{
        display:inline-flex;align-items:center;gap:8px;
        padding:8px 16px;border-radius:50px;
        background:var(--warning-light);
        color:var(--badge-warn-text);border:1px solid rgba(245,158,11,.35);
        font-size:12.5px;font-weight:700;letter-spacing:.3px;
        margin-bottom:20px;position:relative;z-index:1;
    }
    .status-badge .dot{width:8px;height:8px;border-radius:50%;background:var(--warning);animation:blink 1.4s ease-in-out infinite}
    @keyframes blink{0%,100%{opacity:1}50%{opacity:.35}}

    .maint-card h1{font-family:'Poppins',sans-serif;font-size:26px;font-weight:700;color:var(--text-primary);margin-bottom:12px;position:relative;z-index:1;letter-spacing:-.4px}
    .maint-card p{font-size:15px;color:var(--text-secondary);line-height:1.7;max-width:480px;margin:0 auto 12px;position:relative;z-index:1}
    .maint-card p.small{font-size:13.5px;color:var(--text-muted);margin-top:6px}

    .feature-list{
        display:flex;flex-direction:column;gap:10px;
        margin:22px auto 0;max-width:420px;
        text-align:left;position:relative;z-index:1;
    }
    .feature-item{
        display:flex;align-items:center;gap:12px;
        padding:11px 14px;border-radius:10px;
        background:var(--bg-alt);border:1px solid var(--border-color);
        font-size:13.5px;color:var(--text-secondary);
        transition:background .4s ease,border-color .4s ease;
    }
    .feature-item i{
        width:28px;height:28px;border-radius:8px;
        background:var(--primary-light);color:var(--primary);
        display:flex;align-items:center;justify-content:center;
        font-size:12px;flex-shrink:0;
    }

    .maint-actions{margin-top:28px;position:relative;z-index:1;display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
    .maint-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 22px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;border:1.5px solid var(--border-color);background:var(--bg-alt);color:var(--text-primary);transition:var(--transition);font-family:inherit;cursor:pointer}
    .maint-btn:hover{border-color:var(--primary);color:var(--primary);background:var(--bg-card)}
    .maint-btn.primary{background:var(--primary);color:#fff;border-color:var(--primary);box-shadow:0 6px 18px rgba(37,99,235,.32)}
    .maint-btn.primary:hover{background:var(--primary-dark);color:#fff}

    .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;backdrop-filter:blur(2px)}
    .overlay.show{display:block}

    @media (max-width:900px){
        .sidebar{transform:translateX(-100%);box-shadow:0 0 40px rgba(0,0,0,.2)}
        .sidebar.open{transform:translateX(0)}
        .main{margin-left:0}
        .hamburger{display:flex}
    }
    @media (max-width:600px){
        .content{padding:20px 16px}
        .topbar{padding:12px 16px}
        .page-title{font-size:17px}
        .maint-card{padding:36px 26px}
        .maint-card h1{font-size:22px}
        .maint-icon{width:90px;height:90px;font-size:38px}
    }
</style>
</head>
<body>

<div class="layout">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="Educ Bridge">
            <div class="sidebar-brand">Educ<span>Bridge</span><small>Admin Panel</small></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Main</div>
            <a href="admin-dashboard.php" class="nav-item"><i class="fas fa-th-large nav-icon"></i> Dashboard</a>
            <a href="admin-schools.php" class="nav-item"><i class="fas fa-school nav-icon"></i> Schools</a>
            <a href="admin-students.php" class="nav-item"><i class="fas fa-user-graduate nav-icon"></i> Students</a>
            <a href="admin-teachers.php" class="nav-item"><i class="fas fa-chalkboard-teacher nav-icon"></i> Teachers</a>

            <div class="nav-section-title">Management</div>
            <a href="admin-school-account.php" class="nav-item"><i class="fas fa-id-card nav-icon"></i> School Accounts</a>
            <a href="admin-events.php" class="nav-item"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>
            <a href="admin-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>

            <div class="nav-section-title">System</div>
            <a href="admin-reports.php" class="nav-item"><i class="fas fa-chart-line nav-icon"></i> Reports</a>
            <a href="admin-settings.php" class="nav-item active"><i class="fas fa-cog nav-icon"></i> Settings</a>
        </nav>
        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= htmlspecialchars($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($admin_name); ?></div>
                <div class="p-role">Administrator</div>
            </div>
            <a href="admin-dashboard.php?logout=1" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Settings</div>
                    <div class="page-subtitle">System configuration</div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme" title="Toggle theme"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar" title="<?= htmlspecialchars($admin_name); ?>"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">
            <div class="maint-card">
                <div class="maint-icon"><i class="fas fa-screwdriver-wrench"></i></div>
                <div class="status-badge">
                    <span class="dot"></span>
                    Settings under construction
                </div>

                <h1>Settings will be available soon</h1>

                <p>
                    Sorry — <strong>we're currently working on the Settings module.</strong>
                    Our team is polishing the last details so you'll be able to manage everything from one place.
                </p>
                <p class="small">
                    Thanks for your patience. Everything else in your admin panel continues to work normally.
                </p>

                <div class="feature-list">
                    <div class="feature-item">
                        <i class="fas fa-user-cog"></i>
                        <span>Profile and account preferences</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-shield-halved"></i>
                        <span>Security and password controls</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-sliders"></i>
                        <span>Platform-wide system settings</span>
                    </div>
                </div>

                <div class="maint-actions">
                    <a href="admin-dashboard.php" class="maint-btn primary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <a href="mailto:info.dngroup1@gmail.com" class="maint-btn">
                        <i class="fas fa-headset"></i> Contact Support
                    </a>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    /* THEME TOGGLE */
    (function () {
        const html = document.documentElement;
        const btn  = document.getElementById('themeToggle');
        const icon = btn.querySelector('i');

        function apply(theme) {
            html.setAttribute('data-theme', theme);
            try { localStorage.setItem('educbridge-theme', theme); } catch (e) {}
            icon.classList.toggle('fa-moon', theme === 'light');
            icon.classList.toggle('fa-sun',  theme === 'dark');
        }

        let saved = 'light';
        try { saved = localStorage.getItem('educbridge-theme') || 'light'; } catch (e) {}
        apply(saved);

        btn.addEventListener('click', function () {
            apply(html.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
        });
    })();

    /* MOBILE SIDEBAR */
    (function () {
        const h = document.getElementById('hamburger');
        const s = document.getElementById('sidebar');
        const o = document.getElementById('overlay');
        h.addEventListener('click', function () {
            s.classList.toggle('open');
            o.classList.toggle('show', s.classList.contains('open'));
        });
        o.addEventListener('click', function () {
            s.classList.remove('open');
            o.classList.remove('show');
        });
    })();
</script>

</body>
</html>