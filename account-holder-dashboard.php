<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['holder_id']) || empty($_SESSION['holder_verified'])) {
    header("Location: account-holder-login.php");
    exit;
}

if (isset($_GET['logout'])) {
    unset(
        $_SESSION['holder_id'], $_SESSION['holder_verified'], $_SESSION['holder_school_id'],
        $_SESSION['holder_school'], $_SESSION['holder_logo'], $_SESSION['holder_name'],
        $_SESSION['holder_role'], $_SESSION['holder_code'], $_SESSION['holder_phone'],
        $_SESSION['holder_email'], $_SESSION['holder_work_email'], $_SESSION['holder_self_email'],
        $_SESSION['holder_photo']
    );
    header("Location: account-holder-login.php");
    exit;
}

$holder_id    = (int)$_SESSION['holder_id'];
$school_id    = (int)($_SESSION['holder_school_id'] ?? 0);
$school_name  = (string)($_SESSION['holder_school'] ?? 'School');
$school_logo  = (string)($_SESSION['holder_logo'] ?? 'logo.png');
$holder_name  = (string)($_SESSION['holder_name'] ?? 'Account Holder');
$holder_role  = (string)($_SESSION['holder_role'] ?? 'Staff');
$holder_code  = (string)($_SESSION['holder_code'] ?? '');
$holder_phone = (string)($_SESSION['holder_phone'] ?? '');
$holder_email = (string)($_SESSION['holder_email'] ?? '');
$holder_photo = (string)($_SESSION['holder_photo'] ?? '');

$initials = "";
foreach (explode(" ", trim($holder_name)) as $part) {
    if ($part !== "") {
        $initials .= strtoupper($part[0]);
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === "") $initials = "U";

$short_school = function_exists('mb_strimwidth')
    ? mb_strimwidth($school_name, 0, 24, '…')
    : substr($school_name, 0, 24);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($holder_role); ?> Dashboard | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe;
            --purple:#7c3aed; --purple-light:rgba(124,58,237,0.12);
            --danger:#ef4444; --danger-light:rgba(239,68,68,0.12);
            --sidebar-bg:#ffffff; --sidebar-hover:rgba(37,99,235,0.06); --sidebar-active:rgba(37,99,235,0.10);
            --sidebar-text:#475569; --sidebar-text-active:#0f172a; --sidebar-border:#e2e8f0; --sidebar-title:#94a3b8;
            --bg-body:#f8fafc; --bg-card:#ffffff; --bg-alt:#f1f5f9;
            --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b;
            --border-color:#e2e8f0; --shadow-sm:0 1px 3px rgba(0,0,0,0.06);
        }
        [data-theme="dark"] {
            --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f;
            --purple:#a78bfa; --purple-light:rgba(167,139,250,0.16);
            --danger:#f87171; --danger-light:rgba(239,68,68,0.16);
            --sidebar-bg:#0f172a; --sidebar-hover:rgba(255,255,255,0.06); --sidebar-active:rgba(59,130,246,0.18);
            --sidebar-text:#cbd5e1; --sidebar-text-active:#ffffff; --sidebar-border:rgba(255,255,255,0.08); --sidebar-title:#94a3b8;
            --bg-body:#0b1120; --bg-card:#1e293b; --bg-alt:#1a2332;
            --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-muted:#94a3b8;
            --border-color:#334155; --shadow-sm:0 1px 3px rgba(0,0,0,0.3);
        }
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
        .nav-item{display:flex;align-items:center;gap:11px;padding:10px 14px;border-radius:10px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;margin-bottom:4px;position:relative;}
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
        .topbar-right{display:flex;align-items:center;gap:10px;}
        .theme-btn{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;}

        .content{padding:28px;flex:1;}
        .profile-banner{
            background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;
            padding:24px;box-shadow:var(--shadow-sm);display:flex;align-items:center;gap:22px;
            flex-wrap:wrap;margin-bottom:22px;
        }
        .profile-photo-lg{
            width:86px;height:86px;border-radius:50%;object-fit:cover;
            border:3px solid var(--primary-light);background:linear-gradient(135deg,#2563eb,#7c3aed);
            color:#fff;display:flex;align-items:center;justify-content:center;
            font-family:'Poppins',sans-serif;font-size:28px;font-weight:700;flex-shrink:0;
        }
        .profile-meta{flex:1;min-width:220px;}
        .profile-meta h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;margin-bottom:6px;}
        .badges-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:10px;}
        .role-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:700;background:var(--purple-light);color:var(--purple);}
        .school-badge{display:inline-flex;align-items:center;gap:7px;padding:4px 12px;border-radius:999px;font-size:12.5px;font-weight:600;background:var(--primary-light);color:var(--primary);}
        .school-badge img{width:18px;height:18px;border-radius:50%;object-fit:cover;background:#fff;}
        .contact-strip{display:flex;gap:16px;flex-wrap:wrap;font-size:13px;color:var(--text-secondary);}
        .contact-strip span i{color:var(--text-muted);margin-right:5px;}

        .workspace-card{
            background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;
            padding:24px;box-shadow:var(--shadow-sm);
        }
        .workspace-card h2{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;margin-bottom:8px;}
        .workspace-card p{font-size:14px;color:var(--text-secondary);line-height:1.6;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;}
        .overlay.show{display:block;}

        @media(max-width:900px){
            .sidebar{transform:translateX(-100%);}
            .sidebar.open{transform:translateX(0);}
            .main{margin-left:0;}
            .hamburger{display:flex;}
        }
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?= htmlspecialchars($school_logo ?: 'logo.png'); ?>" alt="<?= htmlspecialchars($school_name); ?>">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($short_school); ?></small></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Role Workspace</div>
            <a href="account-holder-dashboard.php" class="nav-item active">
                <i class="fas fa-th-large"></i> <?= htmlspecialchars($holder_role); ?> Dashboard
            </a>
        </nav>
        <div class="sidebar-profile">
            <?php if ($holder_photo !== ''): ?>
                <img src="<?= htmlspecialchars($holder_photo); ?>" alt="<?= htmlspecialchars($holder_name); ?>" class="mini-avatar">
            <?php else: ?>
                <div class="mini-avatar"><?= htmlspecialchars($initials); ?></div>
            <?php endif; ?>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($holder_name); ?></div>
                <div class="p-role"><?= htmlspecialchars($holder_role); ?></div>
            </div>
            <a href="account-holder-dashboard.php?logout=1" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle menu"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title"><?= htmlspecialchars($holder_role); ?> Dashboard</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <div class="topbar-right">
                <button class="theme-btn" id="themeToggle" title="Toggle theme"><i class="fas fa-moon"></i></button>
            </div>
        </header>

        <main class="content">
            <div class="profile-banner">
                <?php if ($holder_photo !== ''): ?>
                    <img src="<?= htmlspecialchars($holder_photo); ?>" alt="<?= htmlspecialchars($holder_name); ?>" class="profile-photo-lg">
                <?php else: ?>
                    <div class="profile-photo-lg"><?= htmlspecialchars($initials); ?></div>
                <?php endif; ?>

                <div class="profile-meta">
                    <h1><?= htmlspecialchars($holder_name); ?></h1>
                    <div class="badges-row">
                        <span class="role-badge"><i class="fas fa-id-badge"></i> <?= htmlspecialchars($holder_role); ?></span>
                        <span class="school-badge">
                            <img src="<?= htmlspecialchars($school_logo ?: 'logo.png'); ?>" alt="">
                            <?= htmlspecialchars($school_name); ?>
                        </span>
                    </div>
                    <div class="contact-strip">
                        <?php if ($holder_code !== ''): ?>
                            <span><i class="fas fa-hashtag"></i> ID: <strong><?= htmlspecialchars($holder_code); ?></strong></span>
                        <?php endif; ?>
                        <?php if ($holder_phone !== ''): ?>
                            <span><i class="fas fa-phone"></i> <?= htmlspecialchars($holder_phone); ?></span>
                        <?php endif; ?>
                        <?php if ($holder_email !== ''): ?>
                            <span><i class="fas fa-envelope"></i> <?= htmlspecialchars($holder_email); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="workspace-card">
                <h2>Welcome, <?= htmlspecialchars($holder_name); ?></h2>
                <p>
                    You are signed in as <strong><?= htmlspecialchars($holder_role); ?></strong> at
                    <strong><?= htmlspecialchars($school_name); ?></strong>. Your base role dashboard is ready for role-specific features.
                </p>
            </div>
        </main>
    </div>
</div>

<script>
    const html = document.documentElement;
    const toggle = document.getElementById('themeToggle');
    const saved = localStorage.getItem('educbridge-theme') || 'light';
    html.setAttribute('data-theme', saved);
    toggle.addEventListener('click', () => {
        const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        html.setAttribute('data-theme', next);
        localStorage.setItem('educbridge-theme', next);
    });

    const ham = document.getElementById('hamburger');
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });
</script>
</body>
</html>