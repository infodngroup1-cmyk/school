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

/*
|--------------------------------------------------------------------------
| HELPERS & TABLE SETUP
|--------------------------------------------------------------------------
*/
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

function safe_add_col($conn, $table, $col, $def) {
    $cols = table_cols($conn, $table);
    if (!isset($cols[strtolower($col)])) {
        @mysqli_query($conn, "ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def}");
    }
}

$PHOTO_DIR = 'uploads/account_holders/';
$MAX_PHOTO = 2 * 1024 * 1024;

@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS account_holders (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    school_id           INT NOT NULL,
    employee_code       VARCHAR(40) DEFAULT NULL,
    full_name           VARCHAR(150) NOT NULL,
    phone_number        VARCHAR(40) NOT NULL,
    self_email          VARCHAR(150) DEFAULT NULL,
    work_email          VARCHAR(150) DEFAULT NULL,
    payment_method      VARCHAR(60) NOT NULL DEFAULT 'MoMo',
    payment_account     VARCHAR(120) DEFAULT NULL,
    role_title          VARCHAR(100) NOT NULL DEFAULT 'Accountant',
    password_hash       VARCHAR(255) NOT NULL,
    photo               VARCHAR(255) DEFAULT NULL,
    status              VARCHAR(30) NOT NULL DEFAULT 'active',
    created_at          DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_ah_school (school_id),
    KEY idx_ah_role   (role_title),
    KEY idx_ah_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

safe_add_col($conn, 'account_holders', 'employee_code', "VARCHAR(40) DEFAULT NULL");
safe_add_col($conn, 'account_holders', 'self_email', "VARCHAR(150) DEFAULT NULL");
safe_add_col($conn, 'account_holders', 'work_email', "VARCHAR(150) DEFAULT NULL");
safe_add_col($conn, 'account_holders', 'payment_method', "VARCHAR(60) NOT NULL DEFAULT 'MoMo'");
safe_add_col($conn, 'account_holders', 'payment_account', "VARCHAR(120) DEFAULT NULL");
safe_add_col($conn, 'account_holders', 'role_title', "VARCHAR(100) NOT NULL DEFAULT 'Accountant'");
safe_add_col($conn, 'account_holders', 'password_hash', "VARCHAR(255) NOT NULL DEFAULT ''");
safe_add_col($conn, 'account_holders', 'photo', "VARCHAR(255) DEFAULT NULL");
safe_add_col($conn, 'account_holders', 'status', "VARCHAR(30) NOT NULL DEFAULT 'active'");

@mysqli_query($conn, "UPDATE account_holders SET status = 'active' WHERE status IS NULL OR TRIM(status) = ''");

$default_roles = [
    'Accountant',
    'Dean of Discipline',
    'Dean of Studies',
    'Patron',
    'Matron',
    'Stock Manager',
    'Librarian',
];
$configured_roles = $default_roles;

foreach (['school_roles', 'account_holder_roles', 'school_settings'] as $rt) {
    if (table_exists($conn, $rt)) {
        $rCols = table_cols($conn, $rt);
        if ($rt === 'school_roles' && isset($rCols['role_name'])) {
            $sqlR = "SELECT role_name FROM school_roles" . (isset($rCols['school_id']) ? " WHERE school_id = {$school_id}" : "");
            $rr = @mysqli_query($conn, $sqlR);
            if ($rr) {
                $found = [];
                while ($row = mysqli_fetch_assoc($rr)) {
                    $val = trim((string)$row['role_name']);
                    if ($val !== '') $found[] = $val;
                }
                if (!empty($found)) $configured_roles = array_values(array_unique(array_merge($default_roles, $found)));
            }
            break;
        }
        if ($rt === 'school_settings' && isset($rCols['account_holder_roles'])) {
            $sqlS = "SELECT account_holder_roles FROM school_settings" . (isset($rCols['school_id']) ? " WHERE school_id = {$school_id}" : "") . " LIMIT 1";
            $sr = @mysqli_query($conn, $sqlS);
            if ($sr && ($srow = mysqli_fetch_assoc($sr))) {
                $rawList = preg_split('/[\r\n,]+/', (string)$srow['account_holder_roles']);
                $found = [];
                foreach ($rawList as $item) {
                    $t = trim($item);
                    if ($t !== '') $found[] = $t;
                }
                if (!empty($found)) $configured_roles = array_values(array_unique(array_merge($default_roles, $found)));
            }
            break;
        }
    }
}

$payment_options = [
    'BK Bank',
    'Equity Bank',
    'I&M Bank',
    'MoMo',
    'AirTel Money',
    'Other',
];

function resolve_photo($path, $dir = 'uploads/account_holders/') {
    $v = trim((string)$path);
    if ($v === '') return '';
    if (preg_match('#^(https?:)?//#', $v) || strpos($v, '/') !== false) {
        $clean = ltrim(str_replace('\\', '/', $v), '/');
        return is_file(__DIR__ . '/' . $clean) ? $clean : '';
    }
    $rel = $dir . $v;
    return is_file(__DIR__ . '/' . $rel) ? $rel : '';
}

function handle_photo_upload($fileKey, $school_id, $dir, $maxBytes, &$errMsg) {
    if (empty($_FILES[$fileKey]['name']) || $_FILES[$fileKey]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        $errMsg = 'Failed to upload photo.';
        return false;
    }
    if ($_FILES[$fileKey]['size'] > $maxBytes) {
        $errMsg = 'Photo must be 2MB or smaller.';
        return false;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($_FILES[$fileKey]['tmp_name']);
    $map   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) {
        $errMsg = 'Only JPG, PNG, or WEBP images are allowed.';
        return false;
    }
    $absDir = __DIR__ . '/' . $dir;
    if (!is_dir($absDir)) @mkdir($absDir, 0755, true);
    $fname = 'ah_' . $school_id . '_' . uniqid('', true) . '.' . $map[$mime];
    if (!@move_uploaded_file($_FILES[$fileKey]['tmp_name'], $absDir . $fname)) {
        $errMsg = 'Could not save uploaded photo. Check upload directory permissions.';
        return false;
    }
    return $dir . $fname;
}

if (empty($_SESSION['csrf_ah'])) $_SESSION['csrf_ah'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_ah'];

$flash = $_SESSION['flash_ah'] ?? null;
unset($_SESSION['flash_ah']);

/*
|--------------------------------------------------------------------------
| HANDLE POST ACTIONS (SAVE / TOGGLE STATUS / DELETE)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['flash_ah'] = ['type' => 'error', 'msg' => 'Security token mismatch. Please try again.'];
        header("Location: account-holders.php");
        exit;
    }

    if ($act === 'save_holder') {
        $edit_id         = (int) ($_POST['edit_id'] ?? 0);
        $full_name       = trim((string) ($_POST['full_name'] ?? ''));
        $phone_number    = trim((string) ($_POST['phone_number'] ?? ''));
        $self_email      = trim((string) ($_POST['self_email'] ?? ''));
        $work_email      = trim((string) ($_POST['work_email'] ?? ''));
        $payment_choice  = trim((string) ($_POST['payment_choice'] ?? 'MoMo'));
        $payment_custom  = trim((string) ($_POST['payment_custom'] ?? ''));
        $payment_account = trim((string) ($_POST['payment_account'] ?? ''));
        $role_choice     = trim((string) ($_POST['role_choice'] ?? 'Accountant'));
        $role_custom     = trim((string) ($_POST['role_custom'] ?? ''));
        $password_plain  = (string) ($_POST['password'] ?? '');

        $payment_method = ($payment_choice === 'Other') ? ($payment_custom !== '' ? $payment_custom : 'Other') : $payment_choice;
        $role_title     = ($role_choice === 'Other') ? ($role_custom !== '' ? $role_custom : 'Staff') : $role_choice;

        $uploadErr = '';
        $newPhoto  = handle_photo_upload('photo', $school_id, $PHOTO_DIR, $MAX_PHOTO, $uploadErr);

        if ($full_name === '' || $phone_number === '') {
            $_SESSION['flash_ah'] = ['type' => 'error', 'msg' => 'Name and phone number are required.'];
        } elseif ($newPhoto === false) {
            $_SESSION['flash_ah'] = ['type' => 'error', 'msg' => $uploadErr];
        } elseif ($edit_id === 0 && strlen($password_plain) < 4) {
            $_SESSION['flash_ah'] = ['type' => 'error', 'msg' => 'Please enter a password (at least 4 characters).'];
        } elseif (strlen($password_plain) > 0 && strlen($password_plain) < 4) {
            $_SESSION['flash_ah'] = ['type' => 'error', 'msg' => 'New password must be at least 4 characters.'];
        } else {
            if ($edit_id > 0) {
                $stmt = mysqli_prepare($conn, "SELECT id, photo, employee_code FROM account_holders WHERE id = ? AND school_id = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, "ii", $edit_id, $school_id);
                mysqli_stmt_execute($stmt);
                $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);

                if (!$existing) {
                    $_SESSION['flash_ah'] = ['type' => 'error', 'msg' => 'Account holder not found.'];
                } else {
                    $photoVal = $newPhoto ?: ($existing['photo'] ?? '');
                    if ($newPhoto && !empty($existing['photo']) && strpos($existing['photo'], $PHOTO_DIR) === 0 && is_file(__DIR__ . '/' . $existing['photo'])) {
                        @unlink(__DIR__ . '/' . $existing['photo']);
                    }

                    if ($password_plain !== '') {
                        $hash = password_hash($password_plain, PASSWORD_DEFAULT);
                        $stmt = mysqli_prepare($conn, "
                            UPDATE account_holders
                            SET full_name = ?, phone_number = ?, self_email = ?, work_email = ?,
                                payment_method = ?, payment_account = ?, role_title = ?,
                                password_hash = ?, photo = ?
                            WHERE id = ? AND school_id = ?
                        ");
                        mysqli_stmt_bind_param(
                            $stmt, "sssssssssii",
                            $full_name, $phone_number, $self_email, $work_email,
                            $payment_method, $payment_account, $role_title,
                            $hash, $photoVal, $edit_id, $school_id
                        );
                    } else {
                        $stmt = mysqli_prepare($conn, "
                            UPDATE account_holders
                            SET full_name = ?, phone_number = ?, self_email = ?, work_email = ?,
                                payment_method = ?, payment_account = ?, role_title = ?, photo = ?
                            WHERE id = ? AND school_id = ?
                        ");
                        mysqli_stmt_bind_param(
                            $stmt, "ssssssssii",
                            $full_name, $phone_number, $self_email, $work_email,
                            $payment_method, $payment_account, $role_title, $photoVal,
                            $edit_id, $school_id
                        );
                    }
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $_SESSION['flash_ah'] = ['type' => 'success', 'msg' => 'Account holder updated successfully.'];
                }
            } else {
                $hash = password_hash($password_plain, PASSWORD_DEFAULT);
                $photoVal = $newPhoto ?: '';
                $empCode  = 'ACH-' . $school_id . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

                $stmt = mysqli_prepare($conn, "
                    INSERT INTO account_holders
                        (school_id, employee_code, full_name, phone_number, self_email, work_email,
                         payment_method, payment_account, role_title, password_hash, photo, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
                ");
                mysqli_stmt_bind_param(
                    $stmt, "issssssssss",
                    $school_id, $empCode, $full_name, $phone_number, $self_email, $work_email,
                    $payment_method, $payment_account, $role_title, $hash, $photoVal
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $_SESSION['flash_ah'] = ['type' => 'success', 'msg' => 'New account holder added successfully.'];
            }
        }
        header("Location: account-holders.php");
        exit;
    }

    if ($act === 'toggle_status') {
        $target_id = (int) ($_POST['id'] ?? 0);
        $next_status = (($_POST['next_status'] ?? 'deactivated') === 'active') ? 'active' : 'deactivated';

        if ($target_id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE account_holders SET status = ? WHERE id = ? AND school_id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sii", $next_status, $target_id, $school_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $_SESSION['flash_ah'] = [
                    'type' => 'success',
                    'msg'  => $next_status === 'deactivated'
                        ? 'Account deactivated. This user can no longer log in until reactivated.'
                        : 'Account reactivated. This user can log in again.'
                ];
            }
        }
        header("Location: account-holders.php");
        exit;
    }

    if ($act === 'delete_holder') {
        $del_id = (int) ($_POST['id'] ?? 0);
        if ($del_id > 0) {
            $stmt = mysqli_prepare($conn, "SELECT photo FROM account_holders WHERE id = ? AND school_id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ii", $del_id, $school_id);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "DELETE FROM account_holders WHERE id = ? AND school_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $del_id, $school_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($row && !empty($row['photo']) && strpos($row['photo'], $PHOTO_DIR) === 0 && is_file(__DIR__ . '/' . $row['photo'])) {
                @unlink(__DIR__ . '/' . $row['photo']);
            }
            $_SESSION['flash_ah'] = ['type' => 'success', 'msg' => 'Account holder deleted.'];
        }
        header("Location: account-holders.php");
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| QUERY & EXCEL EXPORT
|--------------------------------------------------------------------------
*/
$q          = trim((string) ($_GET['q'] ?? ''));
$roleFilt   = trim((string) ($_GET['role'] ?? ''));
$statusFilt = trim((string) ($_GET['status'] ?? ''));

$where  = ["school_id = ?"];
$params = [$school_id];
$types  = "i";

if ($q !== '') {
    $where[]  = "(full_name LIKE ? OR phone_number LIKE ? OR self_email LIKE ? OR work_email LIKE ? OR role_title LIKE ? OR payment_method LIKE ? OR status LIKE ?)";
    $like     = "%{$q}%";
    for ($i = 0; $i < 7; $i++) { $params[] = $like; $types .= "s"; }
}
if ($roleFilt !== '') {
    $where[]  = "role_title = ?";
    $params[] = $roleFilt;
    $types   .= "s";
}
if ($statusFilt !== '') {
    $where[]  = "status = ?";
    $params[] = $statusFilt;
    $types   .= "s";
}

$sql = "SELECT * FROM account_holders WHERE " . implode(" AND ", $where) . " ORDER BY full_name ASC";
$holders = [];
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $hid = (int)$r['id'];
        $code = trim((string)($r['employee_code'] ?? ''));
        if ($code === '') $code = 'ACH-' . str_pad((string)$hid, 4, '0', STR_PAD_LEFT);
        $st = strtolower(trim((string)($r['status'] ?? 'active')));
        if ($st === '') $st = 'active';
        $holders[] = [
            'id'              => $hid,
            'employee_code'   => $code,
            'full_name'       => (string)$r['full_name'],
            'phone_number'    => (string)$r['phone_number'],
            'self_email'      => (string)($r['self_email'] ?? ''),
            'work_email'      => (string)($r['work_email'] ?? ''),
            'payment_method'  => (string)($r['payment_method'] ?? ''),
            'payment_account' => (string)($r['payment_account'] ?? ''),
            'role_title'      => (string)($r['role_title'] ?? ''),
            'status'          => $st,
            'photo'           => resolve_photo($r['photo'] ?? '', $PHOTO_DIR),
            'created_at'      => (string)($r['created_at'] ?? date('Y-m-d')),
        ];
    }
    mysqli_stmt_close($stmt);
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=account-holders-" . date('Y-m-d') . ".xls");
    echo "\xEF\xBB\xBF";
    echo "<table border='1'><tr>
        <th>#</th><th>Employee ID</th><th>Name</th><th>Phone Number</th>
        <th>Self Email</th><th>Work Email</th><th>Role</th><th>Status</th>
        <th>Payment Method</th><th>Payment Account</th>
    </tr>";
    foreach ($holders as $idx => $h) {
        echo "<tr>
            <td>" . ($idx + 1) . "</td>
            <td>" . htmlspecialchars($h['employee_code']) . "</td>
            <td>" . htmlspecialchars($h['full_name']) . "</td>
            <td>" . htmlspecialchars($h['phone_number']) . "</td>
            <td>" . htmlspecialchars($h['self_email']) . "</td>
            <td>" . htmlspecialchars($h['work_email']) . "</td>
            <td>" . htmlspecialchars($h['role_title']) . "</td>
            <td>" . htmlspecialchars(ucfirst($h['status'])) . "</td>
            <td>" . htmlspecialchars($h['payment_method']) . "</td>
            <td>" . htmlspecialchars($h['payment_account']) . "</td>
        </tr>";
    }
    echo "</table>";
    exit;
}

$total_holders   = count($holders);
$active_holders  = count(array_filter($holders, fn($x) => $x['status'] === 'active'));
$deact_holders   = count(array_filter($holders, fn($x) => $x['status'] !== 'active'));
$with_payment    = count(array_filter($holders, fn($x) => trim($x['payment_account']) !== '' || trim($x['payment_method']) !== ''));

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
    <title>School Employees | Educ Bridge</title>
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

        .toolbar-top{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:22px;}
        .toolbar-top h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px;letter-spacing:-.4px;}
        .toolbar-top h1 i{color:var(--primary);}
        .toolbar-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;}

        .btn{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;border:1.5px solid var(--primary);background:var(--primary);color:#fff;font-family:inherit;font-size:13.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:var(--transition);}
        .btn:hover{background:var(--primary-dark);border-color:var(--primary-dark);transform:translateY(-1px);}
        .btn.ghost{background:var(--bg-card);color:var(--text-primary);border-color:var(--border-color);}
        .btn.ghost:hover{border-color:var(--primary);color:var(--primary);}
        .btn.excel{background:#059669;border-color:#059669;color:#fff;}
        .btn.excel:hover{background:#047857;}
        .btn.pdf{background:#dc2626;border-color:#dc2626;color:#fff;}
        .btn.pdf:hover{background:#b91c1c;}
        .btn.sm{padding:6px 10px;font-size:12px;border-radius:8px;}

        .summaries{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:22px;}
        .sum-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:16px 18px;display:flex;align-items:center;gap:14px;box-shadow:var(--shadow-sm);}
        .sum-icon{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px;flex-shrink:0;}
        .sum-icon.b{background:linear-gradient(135deg,#2563eb,#3b82f6);}
        .sum-icon.g{background:linear-gradient(135deg,#10b981,#34d399);}
        .sum-icon.r{background:linear-gradient(135deg,#ef4444,#f87171);}
        .sum-icon.o{background:linear-gradient(135deg,#f59e0b,#fbbf24);}
        .sum-num{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;line-height:1.15;}
        .sum-lbl{font-size:12px;color:var(--text-muted);margin-top:2px;}

        .card-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:22px;box-shadow:var(--shadow-sm);}
        .filter-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;align-items:center;justify-content:space-between;}
        .filter-inputs{display:flex;gap:10px;flex-wrap:wrap;flex:1;}
        .filter-inputs input,.filter-inputs select{padding:9px 13px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-primary);font-size:13.5px;outline:none;}
        .filter-inputs input{min-width:220px;flex:1;max-width:340px;}
        .filter-inputs input:focus,.filter-inputs select:focus{border-color:var(--primary);}

        .table-wrap{overflow-x:auto;overflow-y:visible;border:1px solid var(--border-color);border-radius:12px;padding-bottom:18px;}
        table.data{width:100%;border-collapse:collapse;font-size:13px;min-width:980px;}
        table.data th{text-align:left;padding:12px;background:var(--bg-alt);color:var(--text-muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border-color);white-space:nowrap;}
        table.data td{padding:11px 12px;border-bottom:1px solid var(--border-color);color:var(--text-secondary);vertical-align:middle;}
        table.data tr:last-child td{border-bottom:none;}
        table.data tbody tr:hover{background:var(--sidebar-hover);}
        td.strong{color:var(--text-primary);font-weight:600;}
        .avatar-sm{width:38px;height:38px;border-radius:50%;object-fit:cover;border:1.5px solid var(--border-color);}
        .avatar-ph{width:38px;height:38px;border-radius:50%;background:var(--bg-alt);border:1.5px dashed var(--border-color);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:14px;}
        .role-pill{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700;background:var(--purple-light);color:var(--purple);}
        .status-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:700;}
        .status-pill.active{background:var(--success-light);color:#047857;}
        [data-theme="dark"] .status-pill.active{color:#34d399;}
        .status-pill.deactivated{background:var(--danger-light);color:#b91c1c;}
        [data-theme="dark"] .status-pill.deactivated{color:#f87171;}
        .pay-pill{display:inline-block;padding:3px 8px;border-radius:7px;font-size:11.5px;font-weight:600;background:var(--bg-alt);color:var(--text-primary);border:1px solid var(--border-color);}

        /* THREE-DOTS ACTION MENU */
        .dots-wrap{position:relative;display:inline-block;}
        .dots-btn{width:34px;height:34px;border-radius:8px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-primary);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;font-size:14px;transition:var(--transition);}
        .dots-btn:hover,.dots-btn.active{border-color:var(--primary);color:var(--primary);background:var(--primary-light);}
        .dots-menu{display:none;position:fixed;min-width:205px;background:var(--bg-card);border:1px solid var(--border-color);border-radius:12px;box-shadow:var(--shadow-lg);padding:6px;z-index:999;overflow:visible;max-height:none;}
        .dots-menu.open{display:block;}
        .dots-menu form{margin:0;}
        .dots-item,.dots-menu button.menu-btn{width:100%;display:flex;align-items:center;gap:9px;padding:8px 11px;border-radius:8px;border:none;background:transparent;color:var(--text-primary);font-family:inherit;font-size:12.5px;font-weight:500;text-align:left;text-decoration:none;cursor:pointer;transition:var(--transition);white-space:nowrap;}
        .dots-item:hover,.dots-menu button.menu-btn:hover{background:var(--bg-alt);color:var(--primary);}
        .dots-menu button.menu-btn.warn-item{color:#b45309;}
        [data-theme="dark"] .dots-menu button.menu-btn.warn-item{color:#fbbf24;}
        .dots-menu button.menu-btn.warn-item:hover{background:var(--warning-light);}
        .dots-menu button.menu-btn.danger-item{color:var(--danger);}
        .dots-menu button.menu-btn.danger-item:hover{background:var(--danger-light);color:var(--danger);}
        .dots-divider{height:1px;background:var(--border-color);margin:4px 0;}

        .alert{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-size:13.5px;font-weight:500;display:flex;align-items:center;gap:10px;}
        .alert.success{background:var(--success-light);color:#047857;border:1px solid rgba(16,185,129,.35);}
        [data-theme="dark"] .alert.success{color:#34d399;}
        .alert.error{background:var(--danger-light);color:#b91c1c;border:1px solid rgba(239,68,68,.35);}
        [data-theme="dark"] .alert.error{color:#f87171;}

        /* MODAL */
        .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(15,23,42,.58);backdrop-filter:blur(3px);z-index:200;align-items:center;justify-content:center;padding:16px;overflow:auto;}
        .modal-backdrop.show{display:flex;}
        .modal-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;width:100%;max-width:620px;padding:24px;box-shadow:var(--shadow-lg);max-height:92vh;overflow-y:auto;}
        .modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid var(--border-color);}
        .modal-head h3{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;}
        .modal-close{background:none;border:none;color:var(--text-muted);font-size:18px;cursor:pointer;}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
        .form-field{display:flex;flex-direction:column;gap:5px;}
        .form-field.full{grid-column:1 / -1;}
        .form-field label{font-size:12px;font-weight:600;color:var(--text-secondary);}
        .form-field input,.form-field select{padding:10px 12px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-primary);font-family:inherit;font-size:13.5px;outline:none;}
        .form-field input:focus,.form-field select:focus{border-color:var(--primary);}
        .modal-foot{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:14px;border-top:1px solid var(--border-color);}

        /* CERTIFICATE PRINT AREA */
        .cert-modal-card{max-width:780px;}
        .certificate-sheet{border:3px solid #1A365D;border-radius:14px;padding:28px 32px;background:#ffffff;color:#0f172a;text-align:center;position:relative;}
        .certificate-sheet .cert-school{font-family:'Poppins',sans-serif;font-size:20px;font-weight:800;color:#1A365D;text-transform:uppercase;letter-spacing:.6px;}
        .certificate-sheet .cert-sub{font-size:12px;color:#64748b;margin-top:2px;}
        .certificate-sheet .cert-heading{font-family:'Poppins',sans-serif;font-size:26px;font-weight:800;color:#1d4ed8;margin:18px 0 8px;text-transform:uppercase;letter-spacing:1.2px;}
        .certificate-sheet .cert-body{font-size:14.5px;line-height:1.75;color:#334155;max-width:600px;margin:0 auto;}
        .certificate-sheet .cert-name{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;color:#0f172a;border-bottom:2px solid #1A365D;display:inline-block;padding:4px 20px;margin:8px 0;}
        .certificate-sheet .cert-meta{display:flex;justify-content:space-around;margin-top:28px;font-size:12.5px;color:#475569;gap:16px;flex-wrap:wrap;}
        .cert-sig-line{border-top:1.5px solid #334155;width:190px;margin:0 auto 6px;padding-top:4px;font-weight:600;color:#0f172a;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;backdrop-filter:blur(2px);}
        .overlay.show{display:block;}

        @media (max-width:900px){
            .sidebar{transform:translateX(-100%);}
            .sidebar.open{transform:translateX(0);box-shadow:0 0 40px rgba(0,0,0,.2);}
            .main{margin-left:0;}
            .hamburger{display:flex;}
        }
        @media (max-width:640px){
            .form-grid{grid-template-columns:1fr;}
            .content{padding:18px 14px;}
            .topbar{padding:12px 16px;}
            .page-title{font-size:17px;}
        }

        @media print {
            body.printing-cert .layout,
            body.printing-cert .overlay,
            body.printing-cert #holderModal,
            body.printing-cert #certModal .modal-head { display:none !important; }
            body.printing-cert #certModal { display:block !important; position:static; background:none; padding:0; }
            body.printing-cert #certModal .modal-card { box-shadow:none; border:none; max-width:none; padding:0; }

            body.printing-list .sidebar,
            body.printing-list .topbar,
            body.printing-list .toolbar-top,
            body.printing-list .filter-bar,
            body.printing-list .no-print,
            body.printing-list .modal-backdrop { display:none !important; }
            body.printing-list .main { margin-left:0; }
            body.printing-list .card-box { border:none; box-shadow:none; padding:0; }
        }
    </style>
</head>
<body>

<div class="layout">

    <!-- ========== SIDEBAR (copied from school-dashboard.php) ========== -->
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

            <!-- Account Holders (current page — active) -->
            <a href="account-holders.php" class="nav-item active">
                <i class="fas fa-user-shield nav-icon"></i>
                School Employees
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
            <a href="account-holders.php?logout=1" class="sidebar-logout" title="Logout" aria-label="Logout">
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
                    <div class="page-title">School Employees</div>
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

            <?php if ($flash): ?>
                <div class="alert <?= $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                    <i class="fas <?= $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <span><?= htmlspecialchars($flash['msg']); ?></span>
                </div>
            <?php endif; ?>

            <div class="toolbar-top">
                <div>
                    <h1><i class="fas fa-user-shield"></i> School Employees</h1>
                </div>
                <div class="toolbar-actions">
                    <!-- <a href="account-holders.php?export=excel&q=<?= urlencode($q); ?>&role=<?= urlencode($roleFilt); ?>&status=<?= urlencode($statusFilt); ?>" class="btn excel">
                        <i class="fas fa-file-excel"></i> Print Excel
                    </a> -->
                    <!-- <button type="button" class="btn pdf" onclick="printListPdf()">
                        <i class="fas fa-file-pdf"></i> Print PDF
                    </button> -->
                    <a href="manage-account-holders-card.php" class="btn ghost">
                        <i class="fas fa-id-card"></i> Manage Employee Cards
                    </a>
                    <button type="button" class="btn" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Add School Employees
                    </button>
                </div>
            </div>

            <div class="summaries">
                <div class="sum-card">
                    <div class="sum-icon b"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="sum-num"><?= $total_holders; ?></div>
                        <div class="sum-lbl">Total School Employees</div>
                    </div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon g"><i class="fas fa-user-check"></i></div>
                    <div>
                        <div class="sum-num"><?= $active_holders; ?></div>
                        <div class="sum-lbl">Active Accounts</div>
                    </div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon r"><i class="fas fa-user-slash"></i></div>
                    <div>
                        <div class="sum-num"><?= $deact_holders; ?></div>
                        <div class="sum-lbl">Deactivated Accounts</div>
                    </div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon o"><i class="fas fa-wallet"></i></div>
                    <div>
                        <div class="sum-num"><?= $with_payment; ?></div>
                        <div class="sum-lbl">Payment Accounts Set</div>
                    </div>
                </div>
            </div>

            <div class="card-box">
                <form method="get" class="filter-bar">
                    <div class="filter-inputs">
                        <input type="text" name="q" value="<?= htmlspecialchars($q); ?>" placeholder="Search by name, phone, email, role, payment...">
                        <select name="role">
                            <option value="">All Roles</option>
                            <?php foreach ($configured_roles as $r): ?>
                                <option value="<?= htmlspecialchars($r); ?>" <?= $roleFilt === $r ? 'selected' : ''; ?>><?= htmlspecialchars($r); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="status">
                            <option value="">All Statuses</option>
                            <option value="active" <?= $statusFilt === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="deactivated" <?= $statusFilt === 'deactivated' ? 'selected' : ''; ?>>Deactivated</option>
                        </select>
                        <button type="submit" class="btn sm"><i class="fas fa-search"></i> Filter</button>
                        <?php if ($q !== '' || $roleFilt !== '' || $statusFilt !== ''): ?>
                            <a href="account-holders.php" class="btn ghost sm">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Photo</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Self Email</th>
                                <th>Work Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Payment Account</th>
                                <th class="no-print" style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($holders)): ?>
                            <tr>
                                <td colspan="10" style="text-align:center;padding:34px;color:var(--text-muted);">
                                    No School Employees found. Click <strong>Add Account Holder</strong> to create one.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($holders as $i => $h): ?>
                                <?php $isActive = ($h['status'] === 'active'); ?>
                                <tr>
                                    <td><?= $i + 1; ?></td>
                                    <td>
                                        <?php if ($h['photo'] !== ''): ?>
                                            <img src="<?= htmlspecialchars($h['photo']); ?>" alt="" class="avatar-sm">
                                        <?php else: ?>
                                            <div class="avatar-ph"><i class="fas fa-user"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="strong"><?= htmlspecialchars($h['full_name']); ?></td>
                                    <td><?= htmlspecialchars($h['phone_number']); ?></td>
                                    <td><?= htmlspecialchars($h['self_email'] ?: '—'); ?></td>
                                    <td><?= htmlspecialchars($h['work_email'] ?: '—'); ?></td>
                                    <td><span class="role-pill"><?= htmlspecialchars($h['role_title']); ?></span></td>
                                    <td>
                                        <span class="status-pill <?= $isActive ? 'active' : 'deactivated'; ?>">
                                            <i class="fas <?= $isActive ? 'fa-circle-check' : 'fa-ban'; ?>"></i>
                                            <?= $isActive ? 'Active' : 'Deactivated'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="pay-pill"><?= htmlspecialchars($h['payment_method']); ?></span>
                                        <?php if ($h['payment_account'] !== ''): ?>
                                            <div style="font-size:12px;margin-top:3px;color:var(--text-primary);font-weight:600;"><?= htmlspecialchars($h['payment_account']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="no-print" style="text-align:right;">
                                        <div class="dots-wrap">
                                            <button type="button" class="dots-btn" onclick="toggleRowMenu(event, <?= (int)$h['id']; ?>)" aria-label="Employee actions" title="More actions">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="dots-menu" id="dotsMenu<?= (int)$h['id']; ?>">
                                                <button type="button" class="menu-btn" onclick='openCertModal(<?= json_encode($h, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>); closeAllMenus();'>
                                                    <i class="fas fa-award" style="color:var(--primary);"></i> Print Certificate
                                                </button>
                                                <a href="manage-account-holders-card.php?holder_id=<?= (int)$h['id']; ?>&print=1" class="dots-item">
                                                    <i class="fas fa-id-card" style="color:var(--success);"></i> Print Employee Card
                                                </a>
                                                <button type="button" class="menu-btn" onclick='openEditModal(<?= json_encode($h, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>); closeAllMenus();'>
                                                    <i class="fas fa-edit" style="color:var(--warning);"></i> Edit
                                                </button>
                                                <form method="post" onsubmit="return confirm('<?= $isActive ? 'Deactivate this account? They will not be able to log in.' : 'Activate this account so they can log in again?'; ?>');">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">
                                                    <input type="hidden" name="id" value="<?= (int)$h['id']; ?>">
                                                    <input type="hidden" name="next_status" value="<?= $isActive ? 'deactivated' : 'active'; ?>">
                                                    <button type="submit" class="menu-btn warn-item">
                                                        <i class="fas <?= $isActive ? 'fa-user-slash' : 'fa-user-check'; ?>"></i>
                                                        <?= $isActive ? 'Deactivate Account' : 'Activate Account'; ?>
                                                    </button>
                                                </form>
                                                <div class="dots-divider"></div>
                                                <form method="post" onsubmit="return confirm('Delete this account holder?');">
                                                    <input type="hidden" name="action" value="delete_holder">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">
                                                    <input type="hidden" name="id" value="<?= (int)$h['id']; ?>">
                                                    <button type="submit" class="menu-btn danger-item">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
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

<!-- ADD / EDIT MODAL -->
<div class="modal-backdrop" id="holderModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3 id="holderModalTitle"><i class="fas fa-user-plus" style="color:var(--primary)"></i> Add Account Holder</h3>
            <button type="button" class="modal-close" onclick="closeHolderModal()">&times;</button>
        </div>
        <form method="post" enctype="multipart/form-data" id="holderForm">
            <input type="hidden" name="action" value="save_holder">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">
            <input type="hidden" name="edit_id" id="edit_id" value="0">

            <div class="form-grid">
                <div class="form-field">
                    <label for="full_name">Full Name *</label>
                    <input type="text" name="full_name" id="full_name" required placeholder="e.g. Jean Bosco Uwimana">
                </div>
                <div class="form-field">
                    <label for="phone_number">Phone Number *</label>
                    <input type="text" name="phone_number" id="phone_number" required placeholder="e.g. +250 788 000 000">
                </div>
                <div class="form-field">
                    <label for="self_email">Self Email</label>
                    <input type="email" name="self_email" id="self_email" placeholder="personal@example.com">
                </div>
                <div class="form-field">
                    <label for="work_email">Work Email</label>
                    <input type="email" name="work_email" id="work_email" placeholder="name@school.edu">
                </div>

                <div class="form-field">
                    <label for="role_choice">Role *</label>
                    <select name="role_choice" id="role_choice" onchange="toggleCustomRole()">
                        <?php foreach ($configured_roles as $r): ?>
                            <option value="<?= htmlspecialchars($r); ?>"><?= htmlspecialchars($r); ?></option>
                        <?php endforeach; ?>
                        <option value="Other">Other (Type Manually)</option>
                    </select>
                </div>
                <div class="form-field" id="role_custom_wrap" style="display:none;">
                    <label for="role_custom">Specify Role *</label>
                    <input type="text" name="role_custom" id="role_custom" placeholder="Type role title">
                </div>

                <div class="form-field">
                    <label for="payment_choice">Payment Channel *</label>
                    <select name="payment_choice" id="payment_choice" onchange="toggleCustomPayment()">
                        <?php foreach ($payment_options as $po): ?>
                            <option value="<?= htmlspecialchars($po); ?>"><?= htmlspecialchars($po); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field" id="payment_custom_wrap" style="display:none;">
                    <label for="payment_custom">Other Payment Channel *</label>
                    <input type="text" name="payment_custom" id="payment_custom" placeholder="e.g. Cogebanque, PayPal...">
                </div>

                <div class="form-field">
                    <label for="payment_account">Payment Account Number</label>
                    <input type="text" name="payment_account" id="payment_account" placeholder="Bank account or mobile number">
                </div>

                <div class="form-field">
                    <label for="password" id="password_label">Password *</label>
                    <input type="password" name="password" id="password" placeholder="Enter password">
                </div>

                <div class="form-field full">
                    <label for="photo">Employee Photo (JPG, PNG, WEBP — max 2MB)</label>
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn ghost" onclick="closeHolderModal()">Cancel</button>
                <button type="submit" class="btn"><i class="fas fa-save"></i> Save  Employees</button>
            </div>
        </form>
    </div>
</div>

<!-- CERTIFICATE MODAL -->
<div class="modal-backdrop" id="certModal">
    <div class="modal-card cert-modal-card">
        <div class="modal-head">
            <h3><i class="fas fa-award" style="color:var(--primary)"></i> Appointment / Service Certificate</h3>
            <div style="display:flex;gap:8px;">
                <button type="button" class="btn sm" onclick="printCertificate()"><i class="fas fa-print"></i> Print Certificate</button>
                <button type="button" class="modal-close" onclick="closeCertModal()">&times;</button>
            </div>
        </div>
        <div class="certificate-sheet" id="certContent"></div>
    </div>
</div>

<script>
    const SCHOOL_NAME = <?= json_encode($school_name); ?>;
    const SCHOOL_ADMIN = <?= json_encode($school_admin); ?>;
    const KNOWN_ROLES = <?= json_encode($configured_roles); ?>;
    const KNOWN_PAYMENTS = <?= json_encode($payment_options); ?>;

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

    // ===== DOTS MENUS =====
    function closeAllMenus() {
        document.querySelectorAll('.dots-menu.open').forEach(m => {
            m.classList.remove('open');
            m.style.visibility = '';
        });
        document.querySelectorAll('.dots-btn.active').forEach(b => b.classList.remove('active'));
    }

    function positionMenu(btn, menu) {
        menu.classList.add('open');
        menu.style.visibility = 'hidden';
        menu.style.top = '0px';
        menu.style.left = '0px';

        const rect = btn.getBoundingClientRect();
        const mw = menu.offsetWidth || 205;
        const mh = menu.offsetHeight || 190;
        const pad = 10;

        let left = rect.right - mw;
        if (left < pad) left = pad;
        if (left + mw > window.innerWidth - pad) left = window.innerWidth - mw - pad;

        let top = rect.bottom + 6;
        if (top + mh > window.innerHeight - pad) {
            top = rect.top - mh - 6;
        }
        if (top < pad) top = pad;

        menu.style.left = Math.round(left) + 'px';
        menu.style.top = Math.round(top) + 'px';
        menu.style.visibility = 'visible';
    }

    function toggleRowMenu(ev, id) {
        ev.stopPropagation();
        const menu = document.getElementById('dotsMenu' + id);
        const btn = ev.currentTarget;
        const wasOpen = menu && menu.classList.contains('open');
        closeAllMenus();
        if (menu && !wasOpen) {
            positionMenu(btn, menu);
            btn.classList.add('active');
        }
    }

    document.addEventListener('click', () => closeAllMenus());
    window.addEventListener('scroll', () => closeAllMenus(), true);
    window.addEventListener('resize', () => closeAllMenus());
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            closeAllMenus();
            closeHolderModal();
            closeCertModal();
        }
    });

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function toggleCustomRole() {
        const v = document.getElementById('role_choice').value;
        document.getElementById('role_custom_wrap').style.display = (v === 'Other') ? 'flex' : 'none';
    }

    function toggleCustomPayment() {
        const v = document.getElementById('payment_choice').value;
        document.getElementById('payment_custom_wrap').style.display = (v === 'Other') ? 'flex' : 'none';
    }

    function openAddModal() {
        document.getElementById('holderModalTitle').innerHTML = '<i class="fas fa-user-plus" style="color:var(--primary)"></i> Add Account Holder';
        document.getElementById('holderForm').reset();
        document.getElementById('edit_id').value = '0';
        document.getElementById('password').required = true;
        document.getElementById('password_label').textContent = 'Password *';
        toggleCustomRole();
        toggleCustomPayment();
        document.getElementById('holderModal').classList.add('show');
    }

    function openEditModal(h) {
        document.getElementById('holderModalTitle').innerHTML = '<i class="fas fa-user-edit" style="color:var(--primary)"></i> Edit Account Holder';
        document.getElementById('edit_id').value = h.id;
        document.getElementById('full_name').value = h.full_name || '';
        document.getElementById('phone_number').value = h.phone_number || '';
        document.getElementById('self_email').value = h.self_email || '';
        document.getElementById('work_email').value = h.work_email || '';
        document.getElementById('payment_account').value = h.payment_account || '';
        document.getElementById('password').value = '';
        document.getElementById('password').required = false;
        document.getElementById('password_label').textContent = 'Password (leave blank to keep current)';

        const roleSel = document.getElementById('role_choice');
        const roleCust = document.getElementById('role_custom');
        if (KNOWN_ROLES.includes(h.role_title)) {
            roleSel.value = h.role_title;
            roleCust.value = '';
        } else {
            roleSel.value = 'Other';
            roleCust.value = h.role_title || '';
        }
        toggleCustomRole();

        const paySel = document.getElementById('payment_choice');
        const payCust = document.getElementById('payment_custom');
        const nonOther = KNOWN_PAYMENTS.filter(x => x !== 'Other');
        if (nonOther.includes(h.payment_method)) {
            paySel.value = h.payment_method;
            payCust.value = '';
        } else {
            paySel.value = 'Other';
            payCust.value = h.payment_method || '';
        }
        toggleCustomPayment();

        document.getElementById('holderModal').classList.add('show');
    }

    function closeHolderModal() {
        document.getElementById('holderModal').classList.remove('show');
    }

    function openCertModal(h) {
        const dateStr = new Date().toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
        document.getElementById('certContent').innerHTML = `
            <div class="cert-school">${esc(SCHOOL_NAME)}</div>
            <div class="cert-sub">Official Institutional Record &bull; ID: ${esc(h.employee_code)}</div>
            <div class="cert-heading">Certificate of Role &amp; Service</div>
            <div class="cert-body">
                This is to certify that
                <div><span class="cert-name">${esc(h.full_name)}</span></div>
                serves <strong>${esc(SCHOOL_NAME)}</strong> in the official capacity of
                <strong>${esc(h.role_title)}</strong>, holding verified institutional account credentials.
            </div>
            <div class="cert-meta">
                <div>
                    <div class="cert-sig-line">${esc(dateStr)}</div>
                    <div>Date of Issue</div>
                </div>
                <div>
                    <div class="cert-sig-line">${esc(SCHOOL_ADMIN)}</div>
                    <div>School Administrator</div>
                </div>
            </div>
        `;
        document.getElementById('certModal').classList.add('show');
    }

    function closeCertModal() {
        document.getElementById('certModal').classList.remove('show');
    }

    function printCertificate() {
        document.body.classList.add('printing-cert');
        window.print();
        setTimeout(() => document.body.classList.remove('printing-cert'), 300);
    }

    function printListPdf() {
        document.body.classList.add('printing-list');
        window.print();
        setTimeout(() => document.body.classList.remove('printing-list'), 300);
    }
</script>
</body>
</html>