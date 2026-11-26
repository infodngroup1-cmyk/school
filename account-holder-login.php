<?php
session_start();
require_once 'db.php';

/* ------------------------------------------------------------------
 |  Helpers - Strict Mapping
 * ------------------------------------------------------------------ */
function ah_dashboard_for_role($role) {
    $role = strtolower(trim((string)$role));
    
    // Exact mapping to your files
    $map = [
        'accountant'         => 'acc-accountant-dashboard.php',
        'dean of discipline' => 'acc-dean-of-discipline-dashboard.php',
        'dean of studies'    => 'acc-dean-of-studies-dashboard.php',
        'patron'             => 'acc-patron-dashboard.php',
        'matron'             => 'acc-matron-dashboard.php',
        'stock manager'      => 'acc-stock-manager-dashboard.php',
        'librarian'          => 'acc-librarian-dashboard.php',
        'staff'              => 'acc-staff-dashboard.php' // Keep just in case you need it later
    ];
    
    // If the role exists in the map and the file exists, go there
    if (isset($map[$role]) && is_file(__DIR__ . '/' . $map[$role])) {
        return $map[$role];
    }
    
    // If the file is missing, send back to login with an error instead of staff dashboard
    return 'account-holder-login.php?error=missing_dashboard';
}

function ah_table_exists($conn, $table) {
    $t = mysqli_real_escape_string($conn, $table);
    $r = @mysqli_query($conn, "SHOW TABLES LIKE '{$t}'");
    return $r && mysqli_num_rows($r) > 0;
}

function ah_table_cols($conn, $table) {
    $cols = [];
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "`");
    if ($r) while ($x = mysqli_fetch_assoc($r)) $cols[strtolower($x['Field'])] = $x['Field'];
    return $cols;
}

function ah_pick($cols, $cands) {
    foreach ($cands as $c) if (isset($cols[$c])) return $cols[$c];
    return null;
}

function ah_q($col) {
    return "`" . str_replace('`', '', $col) . "`";
}

function ah_resolve_photo($v, $dir = 'uploads/account_holders/') {
    $v = trim((string)$v);
    if ($v === '') return '';
    if (preg_match('#^(https?:)?//#', $v) || strpos($v, '/') !== false) {
        $clean = ltrim(str_replace('\\', '/', $v), '/');
        return is_file(__DIR__ . '/' . $clean) ? $clean : '';
    }
    $rel = $dir . $v;
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

function ah_normalize_phone($p) {
    return preg_replace('/[^0-9+]/', '', trim((string)$p));
}

/* ------------------------------------------------------------------
 |  FIXED ROLE LIST
 * ------------------------------------------------------------------ */
$login_roles = [
    'Accountant',
    'Dean of Discipline',
    'Dean of Studies',
    'Patron',
    'Matron',
    'Stock Manager',
    'Librarian',
];

/* ------------------------------------------------------------------
 |  Greeting
 * ------------------------------------------------------------------ */
date_default_timezone_set('UTC');
$hour = date('G');
$greeting = "Good " . ($hour < 12 ? "Morning" : ($hour < 17 ? "Afternoon" : "Evening"));

/* ------------------------------------------------------------------
 |  CSRF
 * ------------------------------------------------------------------ */
if (empty($_SESSION['csrf_ah_login'])) {
    $_SESSION['csrf_ah_login'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_ah_login'];

/* ------------------------------------------------------------------
 |  Redirect if already logged in
 * ------------------------------------------------------------------ */
if (!empty($_SESSION['holder_id']) && !empty($_SESSION['holder_verified'])) {
    // Force recalculation of the target based on their current role
    $target = ah_dashboard_for_role($_SESSION['holder_role'] ?? '');
    $_SESSION['holder_dashboard'] = $target; // Overwrite the old cached path
    header("Location: " . $target);
    exit;
}

/* ------------------------------------------------------------------
 |  POST handling
 * ------------------------------------------------------------------ */
$error          = '';
$identifier_in  = '';
$role_choice_in = $login_roles[0];

// Show error if redirected from missing dashboard
if (isset($_GET['error']) && $_GET['error'] === 'missing_dashboard') {
    $error = 'The dashboard for your role is currently missing. Please contact the administrator.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier_in  = trim((string)($_POST['identifier'] ?? ''));
    $password_in    = (string)($_POST['password'] ?? '');
    $role_choice_in = trim((string)($_POST['role_choice'] ?? ''));

    if (!in_array($role_choice_in, $login_roles, true)) {
        $role_choice_in = $login_roles[0];
    }

    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $error = 'Security token mismatch. Please reload and try again.';
    } elseif ($identifier_in === '' || $password_in === '' || $role_choice_in === '') {
        $error = 'Please enter your email or phone number, password, and select your role.';
    } else {
        $ahCols = ah_table_cols($conn, 'account_holders');
        if (!$ahCols) {
            $error = 'Account holders table is not initialized yet.';
        } else {
            $c_id      = ah_pick($ahCols, ['id']) ?? 'id';
            $c_school  = ah_pick($ahCols, ['school_id']) ?? 'school_id';
            $c_name    = ah_pick($ahCols, ['full_name', 'name']) ?? 'full_name';
            $c_phone   = ah_pick($ahCols, ['phone_number', 'phone']) ?? 'phone_number';
            $c_self_em = ah_pick($ahCols, ['self_email', 'personal_email']);
            $c_work_em = ah_pick($ahCols, ['work_email', 'email']);
            $c_role    = ah_pick($ahCols, ['role_title', 'role']) ?? 'role_title';
            $c_pass    = ah_pick($ahCols, ['password_hash', 'password']) ?? 'password_hash';
            $c_photo   = ah_pick($ahCols, ['photo', 'avatar', 'image']);
            $c_code    = ah_pick($ahCols, ['employee_code', 'staff_id', 'code']);
            $c_status  = ah_pick($ahCols, ['status', 'account_status']);

            $conds  = ["LOWER(" . ah_q($c_phone) . ") = LOWER(?)"];
            $params = [$identifier_in];
            $types  = "s";

            $normPhone = ah_normalize_phone($identifier_in);
            if ($normPhone !== '' && $normPhone !== $identifier_in) {
                $conds[]  = "REPLACE(REPLACE(REPLACE(" . ah_q($c_phone) . ", ' ', ''), '-', ''), '+', '') = ?";
                $params[] = ltrim($normPhone, '+');
                $types   .= "s";
            }
            if ($c_work_em) {
                $conds[]  = "LOWER(" . ah_q($c_work_em) . ") = LOWER(?)";
                $params[] = $identifier_in;
                $types   .= "s";
            }
            if ($c_self_em) {
                $conds[]  = "LOWER(" . ah_q($c_self_em) . ") = LOWER(?)";
                $params[] = $identifier_in;
                $types   .= "s";
            }

            $sql  = "SELECT * FROM `account_holders` WHERE (" . implode(" OR ", $conds) . ")";
            $stmt = @mysqli_prepare($conn, $sql);
            $credMatchedRow = null;
            $fullMatchedRow = null;

            if ($stmt) {
                mysqli_stmt_bind_param($stmt, $types, ...$params);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                while ($res && ($row = mysqli_fetch_assoc($res))) {
                    $storedPass = (string)($row[$c_pass] ?? '');
                    $passOk = false;
                    if ($storedPass !== '') {
                        if (password_verify($password_in, $storedPass)) {
                            $passOk = true;
                        } elseif (hash_equals($storedPass, $password_in)) {
                            $passOk = true;
                            $newHash = password_hash($password_in, PASSWORD_DEFAULT);
                            $uStmt = @mysqli_prepare($conn, "UPDATE `account_holders` SET " . ah_q($c_pass) . " = ? WHERE " . ah_q($c_id) . " = ?");
                            if ($uStmt) {
                                $rid = (int)$row[$c_id];
                                mysqli_stmt_bind_param($uStmt, "si", $newHash, $rid);
                                mysqli_stmt_execute($uStmt);
                                mysqli_stmt_close($uStmt);
                            }
                        }
                    }

                    if ($passOk) {
                        $credMatchedRow = $row;
                        $actualRole = trim((string)($row[$c_role] ?? ''));
                        if (strcasecmp($actualRole, $role_choice_in) === 0) {
                            $fullMatchedRow = $row;
                            break;
                        }
                    }
                }
                mysqli_stmt_close($stmt);
            }

            if (!$credMatchedRow) {
                $error = 'Invalid email/phone number or password.';
            } elseif (!$fullMatchedRow) {
                $error = 'Your credentials are valid, but your selected role does not match your assigned role.';
            } else {
                $statusVal = $c_status ? strtolower(trim((string)($fullMatchedRow[$c_status] ?? 'active'))) : 'active';
                if ($statusVal !== 'active') {
                    $error = 'Your account has been deactivated. Please contact your school administrator.';
                } else {
                    $hid     = (int)$fullMatchedRow[$c_id];
                    $sid     = (int)($fullMatchedRow[$c_school] ?? 0);
                    $hName   = (string)($fullMatchedRow[$c_name] ?? 'Account Holder');
                    $hRole   = trim((string)($fullMatchedRow[$c_role] ?? $role_choice_in));
                    $hPhone  = (string)($fullMatchedRow[$c_phone] ?? '');
                    $hWorkEm = $c_work_em ? (string)($fullMatchedRow[$c_work_em] ?? '') : '';
                    $hSelfEm = $c_self_em ? (string)($fullMatchedRow[$c_self_em] ?? '') : '';
                    $hPhoto  = $c_photo ? ah_resolve_photo($fullMatchedRow[$c_photo] ?? '', 'uploads/account_holders/') : '';
                    $hCode   = ($c_code && trim((string)($fullMatchedRow[$c_code] ?? '')) !== '')
                        ? trim((string)$fullMatchedRow[$c_code])
                        : ('ACH-' . str_pad((string)$hid, 4, '0', STR_PAD_LEFT));

                    $schName = 'School';
                    $schLogo = 'logo.png';
                    if ($sid > 0 && ah_table_exists($conn, 'schools')) {
                        $sStmt = @mysqli_prepare($conn, "SELECT * FROM `schools` WHERE id = ? LIMIT 1");
                        if ($sStmt) {
                            mysqli_stmt_bind_param($sStmt, "i", $sid);
                            mysqli_stmt_execute($sStmt);
                            $sRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sStmt));
                            mysqli_stmt_close($sStmt);
                            if ($sRow) {
                                foreach (['name', 'school_name', 'title'] as $nc) {
                                    if (!empty($sRow[$nc])) { $schName = (string)$sRow[$nc]; break; }
                                }
                                if (!empty($sRow['logo'])) {
                                    $lp = ah_resolve_photo($sRow['logo'], 'uploads/logos/');
                                    if ($lp !== '') $schLogo = $lp;
                                }
                            }
                        }
                    }

                    // Determine the correct dashboard based on the actual role
                    $redirectTo = ah_dashboard_for_role($hRole);

                    session_regenerate_id(true);
                    $_SESSION['holder_id']         = $hid;
                    $_SESSION['holder_verified']   = true;
                    $_SESSION['holder_school_id']  = $sid;
                    $_SESSION['holder_school']     = $schName;
                    $_SESSION['holder_logo']       = $schLogo;
                    $_SESSION['holder_name']       = $hName;
                    $_SESSION['holder_role']       = $hRole;
                    $_SESSION['holder_dashboard']  = $redirectTo;
                    $_SESSION['holder_code']       = $hCode;
                    $_SESSION['holder_phone']      = $hPhone;
                    $_SESSION['holder_email']      = $hWorkEm !== '' ? $hWorkEm : $hSelfEm;
                    $_SESSION['holder_work_email'] = $hWorkEm;
                    $_SESSION['holder_self_email'] = $hSelfEm;
                    $_SESSION['holder_photo']      = $hPhoto;

                    // Redirect to the specific role dashboard
                    header("Location: " . $redirectTo);
                    exit;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Educ Bridge: Staff & Role Login">
    <title>Staff &amp; Role Login | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --primary-light: #dbeafe;
            --secondary: #7c3aed;
            --accent: #0ea5e9;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;

            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --bg-nav: rgba(255, 255, 255, 0.92);
            --bg-section: #ffffff;
            --bg-alt: #f1f5f9;
            --bg-footer: #0f172a;

            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --text-inverse: #ffffff;

            --border-color: #e2e8f0;
            --border-hover: #cbd5e1;

            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.07);
            --shadow-lg: 0 20px 45px rgba(0, 0, 0, 0.08);
            --shadow-xl: 0 25px 60px rgba(0, 0, 0, 0.10);
            --shadow-primary: 0 4px 14px rgba(37, 99, 235, 0.3);

            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 18px;
            --radius-xl: 28px;

            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);

            --gradient-primary: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
            --gradient-auth: linear-gradient(145deg, #f0f4ff 0%, #ffffff 50%, #eef2ff 100%);
        }

        [data-theme="dark"] {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --primary-light: #1e3a5f;
            --secondary: #a78bfa;
            --accent: #38bdf8;
            --success: #34d399;
            --warning: #fbbf24;
            --danger: #f87171;

            --bg-body: #0b1120;
            --bg-card: #1e293b;
            --bg-nav: rgba(15, 23, 42, 0.92);
            --bg-section: #1e293b;
            --bg-alt: #1a2332;
            --bg-footer: #020617;

            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --text-inverse: #0f172a;

            --border-color: #334155;
            --border-hover: #475569;

            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.3);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.4);
            --shadow-lg: 0 20px 45px rgba(0, 0, 0, 0.5);
            --shadow-xl: 0 25px 60px rgba(0, 0, 0, 0.6);
            --shadow-primary: 0 4px 14px rgba(59, 130, 246, 0.35);

            --gradient-primary: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
            --gradient-auth: linear-gradient(145deg, #0f172a 0%, #1e293b 50%, #0b1120 100%);
        }

        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-body);
            color: var(--text-primary);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            transition: background-color 0.4s ease, color 0.4s ease;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .navbar {
            width: 100%;
            background: var(--bg-nav);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border-color);
            padding: 12px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: var(--transition);
        }

        .navbar.scrolled { box-shadow: var(--shadow-md); }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-primary);
            flex-shrink: 0;
        }

        .brand img {
            width: 42px;
            height: 42px;
            object-fit: contain;
            border-radius: 50%;
            border: 2px solid var(--border-color);
            padding: 2px;
            background: var(--bg-card);
            transition: var(--transition);
        }

        .brand:hover img {
            border-color: var(--primary);
            transform: rotate(-5deg) scale(1.05);
        }

        .brand-name {
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .brand-name span { color: var(--primary); }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-secondary);
            padding: 9px 16px;
            border-radius: var(--radius-sm);
            font-size: 14px;
            font-weight: 500;
            transition: var(--transition);
        }

        .nav-links a:hover {
            background: var(--bg-alt);
            color: var(--primary);
        }

        .back-home-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .theme-toggle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1.5px solid var(--border-color);
            background: var(--bg-card);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 15px;
            transition: var(--transition);
            margin-left: 6px;
            flex-shrink: 0;
        }

        .theme-toggle:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: rotate(20deg);
        }

        .auth-page {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 6%;
            background: var(--gradient-auth);
            position: relative;
            overflow: hidden;
            transition: background 0.4s ease;
        }

        .auth-page::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -15%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .auth-page::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(124, 58, 237, 0.06) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .login-box {
            width: 100%;
            max-width: 440px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 36px 32px;
            box-shadow: var(--shadow-lg);
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.7s ease forwards;
        }

        .brand-head {
            text-align: center;
            margin-bottom: 26px;
        }

        .brand-head img {
            width: 64px;
            height: 64px;
            object-fit: contain;
            border-radius: 50%;
            border: 2px solid var(--border-color);
            padding: 4px;
            background: var(--bg-card);
            margin-bottom: 14px;
            transition: var(--transition);
        }

        .brand-head img:hover {
            border-color: var(--primary);
            transform: rotate(-5deg) scale(1.05);
        }

        .brand-head h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }

        .brand-head p {
            font-size: 13.5px;
            color: var(--text-muted);
            line-height: 1.5;
        }

        .greeting-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--primary);
            font-weight: 600;
            background: var(--primary-light);
            padding: 5px 14px;
            border-radius: 50px;
            margin-bottom: 18px;
        }

        [data-theme="dark"] .greeting-pill {
            background: rgba(59, 130, 246, 0.15);
        }

        .alert {
            background: rgba(239, 68, 68, 0.08);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.25);
            padding: 12px 14px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            line-height: 1.5;
        }

        .alert i { font-size: 15px; flex-shrink: 0; }

        .field { margin-bottom: 16px; }

        .field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 7px;
        }

        .input-wrap { position: relative; }

        .input-wrap i.left-ico {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 14px;
            pointer-events: none;
            transition: var(--transition);
        }

        .input-wrap input,
        .input-wrap select {
            width: 100%;
            padding: 12px 40px 12px 40px;
            border-radius: var(--radius-md);
            border: 1.5px solid var(--border-color);
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            color: var(--text-primary);
            background: var(--bg-card);
            outline: none;
            transition: var(--transition);
            appearance: none;
            -webkit-appearance: none;
        }

        .input-wrap input::placeholder { color: var(--text-muted); }

        .input-wrap input:focus,
        .input-wrap select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .input-wrap:focus-within i.left-ico { color: var(--primary); }

        .input-wrap select { padding-right: 40px; cursor: pointer; }

        .input-wrap .caret {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 12px;
            pointer-events: none;
        }

        .toggle-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 4px;
            font-size: 14px;
            transition: var(--transition);
        }

        .toggle-pw:hover { color: var(--primary); }

        .btn-login {
            width: 100%;
            padding: 14px;
            border-radius: var(--radius-md);
            border: none;
            background: var(--primary);
            color: #ffffff;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: var(--shadow-primary);
            transition: var(--transition);
            margin-top: 8px;
        }

        .btn-login:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
        }

        .btn-login:active { transform: translateY(0); }

        .back-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            width: 100%;
            margin-top: 18px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--text-muted);
            text-decoration: none;
            transition: var(--transition);
            padding: 8px;
            border-radius: var(--radius-sm);
        }

        .back-link:hover {
            color: var(--primary);
            background: var(--bg-alt);
        }

        .role-hint {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .role-hint i { color: var(--accent); font-size: 11px; }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .nav-links a:not(.back-home-btn) { display: none; }
            .login-box { padding: 28px 22px; }
            .brand-head h1 { font-size: 21px; }
            .auth-page { padding: 40px 5%; }
        }
    </style>
</head>
<body>

    <nav class="navbar" id="navbar">
        <a href="index.php" class="brand">
            <img src="logo.png" alt="Educ Bridge Logo">
            <span class="brand-name">Educ<span>Bridge</span></span>
        </a>

        <div class="nav-links">
            <a href="index.php" class="back-home-btn">
                <i class="fas fa-arrow-left" style="font-size: 12px;"></i> Home
            </a>
            <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode" title="Toggle theme">
                <i class="fas fa-moon"></i>
            </button>
        </div>
    </nav>

    <main class="auth-page">
        <div class="login-box">
            <div class="brand-head">
                <img src="logo.png" alt="Educ Bridge">
                <div class="greeting-pill">
                    <i class="fas fa-smile"></i> <?= $greeting; ?>!
                </div>
                <h1>School Staff Login</h1>
                <p>Enter email or phone, password, and select your role</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">

                <div class="field">
                    <label for="identifier">Work Email, Self Email, or Phone Number</label>
                    <div class="input-wrap">
                        <i class="fas fa-user left-ico"></i>
                        <input type="text" name="identifier" id="identifier"
                               value="<?= htmlspecialchars($identifier_in); ?>"
                               placeholder="e.g. name@school.edu or +250788000000" required autofocus>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock left-ico"></i>
                        <input type="password" name="password" id="password"
                               placeholder="Enter your password" required>
                        <button type="button" class="toggle-pw" id="togglePw" aria-label="Show or hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label for="role_choice">Select Role</label>
                    <div class="input-wrap">
                        <i class="fas fa-id-badge left-ico"></i>
                        <select name="role_choice" id="role_choice" required>
                            <?php foreach ($login_roles as $lr): ?>
                                <option value="<?= htmlspecialchars($lr); ?>" <?= $role_choice_in === $lr ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($lr); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fas fa-chevron-down caret"></i>
                    </div>
                    <div class="role-hint">
                        <i class="fas fa-info-circle"></i> Role must match your assigned staff role.
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>

            <a href="index.php#roles" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Role Selection
            </a>
        </div>
    </main>

    <script>
        (function () {
            const html = document.documentElement;
            const toggle = document.getElementById('themeToggle');
            const icon = toggle.querySelector('i');

            const savedTheme = localStorage.getItem('educbridge-theme') || 'light';
            html.setAttribute('data-theme', savedTheme);
            updateIcon(savedTheme);

            toggle.addEventListener('click', function () {
                const current = html.getAttribute('data-theme');
                const next = current === 'light' ? 'dark' : 'light';
                html.setAttribute('data-theme', next);
                localStorage.setItem('educbridge-theme', next);
                updateIcon(next);
            });

            function updateIcon(theme) {
                if (theme === 'dark') {
                    icon.classList.remove('fa-moon');
                    icon.classList.add('fa-sun');
                } else {
                    icon.classList.remove('fa-sun');
                    icon.classList.add('fa-moon');
                }
            }
        })();

        window.addEventListener('scroll', function () {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 10) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        (function () {
            const pwInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePw');
            toggleBtn.addEventListener('click', function () {
                const isPass = pwInput.type === 'password';
                pwInput.type = isPass ? 'text' : 'password';
                toggleBtn.querySelector('i').className = isPass ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        })();
    </script>

</body>
</html>