<?php
session_start();
require_once __DIR__ . '/db.php';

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
if ($holderRole !== 'matron') {
    header('Location: account-holder-login.php');
    exit;
}

$holderName   = (string)($_SESSION['holder_name'] ?? 'Account Holder');
$holderRole   = (string)($_SESSION['holder_role'] ?? 'Matron');
$holderCode   = (string)($_SESSION['holder_code'] ?? '');
$holderPhone  = (string)($_SESSION['holder_phone'] ?? '');
$holderEmail  = (string)($_SESSION['holder_email'] ?? '');
$holderPhoto  = (string)($_SESSION['holder_photo'] ?? '');
$schoolName   = (string)($_SESSION['holder_school'] ?? 'School');
$schoolLogo   = (string)($_SESSION['holder_logo'] ?? 'logo.png');
$shortSchool  = function_exists('mb_strimwidth') ? mb_strimwidth($schoolName, 0, 24, '…') : substr($schoolName, 0, 24);

$initials = '';
foreach (explode(' ', trim($holderName)) as $part) {
    if ($part !== '') { $initials .= strtoupper($part[0]); if (strlen($initials) >= 2) break; }
}
if ($initials === '') $initials = 'M';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matron Dashboard | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#2563eb;--primary-light:#dbeafe;--purple:#7c3aed;--purple-light:rgba(124,58,237,0.12);--danger:#ef4444;--danger-light:rgba(239,68,68,0.12);--sidebar-bg:#fff;--sidebar-active:rgba(37,99,235,0.10);--sidebar-text:#475569;--sidebar-text-active:#0f172a;--sidebar-border:#e2e8f0;--sidebar-title:#94a3b8;--bg-body:#f8fafc;--bg-card:#fff;--text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;--border-color:#e2e8f0;--shadow-sm:0 1px 3px rgba(0,0,0,0.06);--shadow-md:0 4px 12px rgba(0,0,0,0.07);}
        [data-theme="dark"]{--primary:#3b82f6;--primary-light:#1e3a5f;--purple:#a78bfa;--purple-light:rgba(167,139,250,0.16);--danger:#f87171;--danger-light:rgba(239,68,68,0.16);--sidebar-bg:#0f172a;--sidebar-active:rgba(59,130,246,0.18);--sidebar-text:#cbd5e1;--sidebar-text-active:#fff;--sidebar-border:rgba(255,255,255,0.08);--sidebar-title:#94a3b8;--bg-body:#0b1120;--bg-card:#1e293b;--text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;--border-color:#334155;--shadow-sm:0 1px 3px rgba(0,0,0,0.3);--shadow-md:0 4px 12px rgba(0,0,0,0.4);}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);}
        .layout{display:flex;min-height:100vh;}
        .sidebar{width:260px;background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;transition:transform .25s ease;}
        .sidebar-header{padding:20px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px;}
        .sidebar-header img{width:40px;height:40px;object-fit:contain;border-radius:50%;border:1.5px solid var(--sidebar-border);padding:2px;background:#fff;}
        .sidebar-brand{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;line-height:1.2;}
        .sidebar-brand span{color:var(--primary);}
        .sidebar-brand small{display:block;font-size:11px;color:var(--text-muted);text-transform:uppercase;margin-top:2px;}
        .sidebar-nav{flex:1;padding:16px 12px;overflow-y:auto;}
        .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:10px 14px 6px;}
        .nav-item{display:flex;align-items:center;gap:11px;padding:10px 14px;border-radius:10px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;margin-bottom:4px;position:relative;transition:background .2s;}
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
        .logout-btn:hover{background:var(--danger);color:#fff;}
        .main{flex:1;margin-left:260px;min-width:0;display:flex;flex-direction:column;}
        .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:12px;position:sticky;top:0;z-index:50;}
        .topbar-left{display:flex;align-items:center;gap:12px;}
        .hamburger{display:none;width:38px;height:38px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;}
        .page-title{font-family:'Poppins',sans-serif;font-size:19px;font-weight:700;}
        .page-subtitle{font-size:12.5px;color:var(--text-muted);}
        .theme-btn{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;}
        .content{padding:28px;flex:1;}
        
        /* PROFILE BANNER */
        .profile-banner{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:24px;box-shadow:var(--shadow-sm);display:flex;align-items:center;gap:22px;flex-wrap:wrap;margin-bottom:22px;}
        .profile-photo-lg{width:86px;height:86px;border-radius:50%;object-fit:cover;border:3px solid var(--primary-light);background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;display:flex;align-items:center;justify-content:center;font-family:'Poppins',sans-serif;font-size:28px;font-weight:700;flex-shrink:0;}
        .profile-meta{flex:1;min-width:220px;}
        .profile-meta h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;margin-bottom:6px;}
        .badges-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px;}
        .role-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:700;background:var(--purple-light);color:var(--purple);}
        .school-badge{display:inline-flex;align-items:center;gap:7px;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:600;background:var(--primary-light);color:var(--primary);}
        .school-badge img{width:18px;height:18px;border-radius:50%;object-fit:cover;background:#fff;}
        .contact-strip{display:flex;gap:16px;flex-wrap:wrap;font-size:13px;color:var(--text-secondary);}
        .contact-strip span i{color:var(--text-muted);margin-right:5px;}

        /* WORKSPACE CARDS */
        .workspace-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:24px;box-shadow:var(--shadow-sm);margin-bottom:24px;}
        .workspace-card h2{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;margin-bottom:8px;}
        .workspace-card p{font-size:14px;color:var(--text-secondary);line-height:1.6;}

        /* QUICK LINKS GRID */
        .quick-links-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
        .quick-link-card { 
            background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 14px; padding: 20px;
            display: flex; align-items: center; gap: 16px; text-decoration: none; color: var(--text-primary);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .quick-link-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); border-color: var(--primary-light); }
        .ql-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
        .ql-icon.blue { background: var(--primary-light); color: var(--primary); }
        .ql-icon.green { background: rgba(16,185,129,0.1); color: #10b981; }
        .ql-icon.purple { background: var(--purple-light); color: var(--purple); }
        .ql-icon.orange { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .ql-icon.red { background: var(--danger-light); color: var(--danger); }
        .ql-text h4 { font-family:'Poppins',sans-serif; font-size: 15px; font-weight: 600; margin-bottom: 2px; }
        .ql-text p { font-size: 12.5px; color: var(--text-muted); }

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}}
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?= htmlspecialchars($schoolLogo ?: 'logo.png'); ?>" alt="<?= htmlspecialchars($schoolName); ?>">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($shortSchool); ?></small></div>
        </div>
                <nav class="sidebar-nav">
            <div class="nav-section-title">Matron Menu</div>
            <a href="acc-matron-dashboard.php" class="nav-item active"><i class="fas fa-house-user"></i> Dashboard</a>
            <a href="acc-matron-attendance.php" class="nav-item"><i class="fas fa-user-check"></i> Attendance</a>
            <a href="acc-matron-checkin.php" class="nav-item"><i class="fas fa-sign-in-alt"></i> Check In</a>
            <a href="acc-matron-dormitory.php" class="nav-item"><i class="fas fa-building"></i> Dormitory Management</a>
            <a href="acc-matron-activities.php" class="nav-item"><i class="fas fa-running"></i> School Activities</a>
            <a href="acc-matron-events.php" class="nav-item"><i class="fas fa-calendar-alt"></i> Events</a>
            <a href="acc-matron-announcements.php" class="nav-item"><i class="fas fa-bullhorn"></i> Announcements</a>
        </nav>
        <div class="sidebar-profile">
            <?php if ($holderPhoto !== ''): ?>
                <img src="<?= htmlspecialchars($holderPhoto); ?>" alt="<?= htmlspecialchars($holderName); ?>" class="mini-avatar">
            <?php else: ?>
                <div class="mini-avatar"><?= htmlspecialchars($initials); ?></div>
            <?php endif; ?>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($holderName); ?></div>
                <div class="p-role"><?= htmlspecialchars($holderRole); ?></div>
            </div>
            <a href="acc-matron-dashboard.php?logout=1" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle menu"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Matron Dashboard</div>
                    <div class="page-subtitle"><?= htmlspecialchars($schoolName); ?></div>
                </div>
            </div>
            <button class="theme-btn" id="themeToggle" title="Toggle theme"><i class="fas fa-moon"></i></button>
        </header>
        <main class="content">
            <!-- PROFILE BANNER -->
            <div class="profile-banner">
                <?php if ($holderPhoto !== ''): ?>
                    <img src="<?= htmlspecialchars($holderPhoto); ?>" alt="<?= htmlspecialchars($holderName); ?>" class="profile-photo-lg">
                <?php else: ?>
                    <div class="profile-photo-lg"><?= htmlspecialchars($initials); ?></div>
                <?php endif; ?>
                <div class="profile-meta">
                    <h1><?= htmlspecialchars($holderName); ?></h1>
                    <div class="badges-row">
                        <span class="role-badge"><i class="fas fa-id-badge"></i> <?= htmlspecialchars($holderRole); ?></span>
                        <span class="school-badge"><img src="<?= htmlspecialchars($schoolLogo ?: 'logo.png'); ?>" alt=""> <?= htmlspecialchars($schoolName); ?></span>
                    </div>
                    <div class="contact-strip">
                        <?php if ($holderCode !== ''): ?><span><i class="fas fa-hashtag"></i> ID: <strong><?= htmlspecialchars($holderCode); ?></strong></span><?php endif; ?>
                        <?php if ($holderPhone !== ''): ?><span><i class="fas fa-phone"></i> <?= htmlspecialchars($holderPhone); ?></span><?php endif; ?>
                        <?php if ($holderEmail !== ''): ?><span><i class="fas fa-envelope"></i> <?= htmlspecialchars($holderEmail); ?></span><?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- WELCOME MESSAGE -->
            <div class="workspace-card">
                <h2>Welcome, <?= htmlspecialchars($holderName); ?></h2>
                <p>You are signed in as <strong><?= htmlspecialchars($holderRole); ?></strong> at <strong><?= htmlspecialchars($schoolName); ?></strong>. Use the quick links below or the sidebar to navigate through your portal.</p>
            </div>

            <!-- QUICK LINKS -->
            <div class="quick-links-grid">
                <a href="acc-matron-attendance.php" class="quick-link-card">
                    <div class="ql-icon blue"><i class="fas fa-user-check"></i></div>
                    <div class="ql-text">
                        <h4>Attendance</h4>
                        <p>View student logs</p>
                    </div>
                </a>
                <a href="acc-matron-checkin.php" class="quick-link-card">
                    <div class="ql-icon green"><i class="fas fa-sign-in-alt"></i></div>
                    <div class="ql-text">
                        <h4>Check In</h4>
                        <p>Manage daily check-ins</p>
                    </div>
                </a>
                <a href="acc-matron-activities.php" class="quick-link-card">
                    <div class="ql-icon orange"><i class="fas fa-running"></i></div>
                    <div class="ql-text">
                        <h4>Activities</h4>
                        <p>School programs</p>
                    </div>
                </a>
                <a href="acc-matron-events.php" class="quick-link-card">
                    <div class="ql-icon purple"><i class="fas fa-calendar-alt"></i></div>
                    <div class="ql-text">
                        <h4>Events</h4>
                        <p>Upcoming calendar</p>
                    </div>
                </a>
                <a href="acc-matron-announcements.php" class="quick-link-card">
                    <div class="ql-icon red"><i class="fas fa-bullhorn"></i></div>
                    <div class="ql-text">
                        <h4>Announcements</h4>
                        <p>Latest news</p>
                    </div>
                </a>
            </div>
        </main>
    </div>
</div>
<script>
    const html = document.documentElement, toggle = document.getElementById('themeToggle');
    html.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light');
    toggle.addEventListener('click', () => { const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light'; html.setAttribute('data-theme', next); localStorage.setItem('educbridge-theme', next); });
    const ham = document.getElementById('hamburger'), sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });
</script>
</body>
</html>