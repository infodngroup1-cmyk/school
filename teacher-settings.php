<?php
require_once 'db.php';
require_once '_teacher-auth.php';
/*
| After this require:
|   $teacher_id, $teacher_name, $school_id, $school_name, $school_code, $initials, $short_school
| are already defined and the user is guaranteed logged in.
*/

$page_title    = 'Settings';
$page_subtitle = $school_name;

/* -------------------------------------------------------------------------
 * Ensure `avatar` and `signature` columns exist on `teachers` table
 * ------------------------------------------------------------------------- */
$colRes = mysqli_query($conn, "SHOW COLUMNS FROM `teachers` LIKE 'avatar'");
if ($colRes && mysqli_num_rows($colRes) === 0) {
    mysqli_query($conn, "ALTER TABLE `teachers` ADD COLUMN `avatar` VARCHAR(255) DEFAULT NULL AFTER `password_hash`");
}

$sigColRes = mysqli_query($conn, "SHOW COLUMNS FROM `teachers` LIKE 'signature'");
if ($sigColRes && mysqli_num_rows($sigColRes) === 0) {
    mysqli_query($conn, "ALTER TABLE `teachers` ADD COLUMN `signature` VARCHAR(255) DEFAULT NULL AFTER `avatar`");
}

/* -------------------------------------------------------------------------
 * Upload directories
 * ------------------------------------------------------------------------- */
$avatarDir    = __DIR__ . '/uploads/teachers/avatars';
$signatureDir = __DIR__ . '/uploads/teachers/signatures';

if (!is_dir($avatarDir)) {
    @mkdir($avatarDir, 0775, true);
}
if (!is_dir($signatureDir)) {
    @mkdir($signatureDir, 0775, true);
}

$flash_msg  = '';
$flash_type = 'success';

/* -------------------------------------------------------------------------
 * Handle Profile Picture & Signature Uploads
 * ------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload_avatar') {
        if (empty($_FILES['avatar_file']['name']) || $_FILES['avatar_file']['error'] !== UPLOAD_ERR_OK) {
            $flash_msg  = 'Please choose a valid profile picture image.';
            $flash_type = 'error';
        } else {
            $file     = $_FILES['avatar_file'];
            $maxBytes = 3 * 1024 * 1024; // 3 MB
            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mime     = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }

            $allowedAvatars = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if ($file['size'] > $maxBytes) {
                $flash_msg  = 'Profile picture must be 3 MB or smaller.';
                $flash_type = 'error';
            } elseif (!isset($allowedAvatars[$mime])) {
                $flash_msg  = 'Only JPG, PNG, and WEBP images are allowed for profile pictures.';
                $flash_type = 'error';
            } else {
                $ext      = $allowedAvatars[$mime];
                $filename = 't_avatar_' . (int)$teacher_id . '_' . time() . '.' . $ext;
                $destPath = $avatarDir . '/' . $filename;
                $dbRel    = 'uploads/teachers/avatars/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    // Remove previous avatar if it was stored locally
                    $prevStmt = mysqli_prepare($conn, "SELECT avatar FROM teachers WHERE id = ? AND school_id = ? LIMIT 1");
                    mysqli_stmt_bind_param($prevStmt, "ii", $teacher_id, $school_id);
                    mysqli_stmt_execute($prevStmt);
                    $prevRow = mysqli_fetch_assoc(mysqli_stmt_get_result($prevStmt));
                    mysqli_stmt_close($prevStmt);

                    $upd = mysqli_prepare($conn, "UPDATE teachers SET avatar = ? WHERE id = ? AND school_id = ?");
                    mysqli_stmt_bind_param($upd, "sii", $dbRel, $teacher_id, $school_id);
                    if (mysqli_stmt_execute($upd)) {
                        if (!empty($prevRow['avatar'])) {
                            $oldFull = __DIR__ . '/' . ltrim($prevRow['avatar'], '/');
                            if (is_file($oldFull) && realpath($oldFull) !== realpath($destPath)) {
                                @unlink($oldFull);
                            }
                        }
                        $flash_msg  = 'Profile picture updated successfully.';
                        $flash_type = 'success';
                    } else {
                        $flash_msg  = 'Failed to save profile picture in database.';
                        $flash_type = 'error';
                    }
                    mysqli_stmt_close($upd);
                } else {
                    $flash_msg  = 'Could not upload profile picture. Check folder permissions.';
                    $flash_type = 'error';
                }
            }
        }
    } elseif ($action === 'remove_avatar') {
        $q = mysqli_prepare($conn, "SELECT avatar FROM teachers WHERE id = ? AND school_id = ? LIMIT 1");
        mysqli_stmt_bind_param($q, "ii", $teacher_id, $school_id);
        mysqli_stmt_execute($q);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
        mysqli_stmt_close($q);

        if (!empty($row['avatar'])) {
            $oldFull = __DIR__ . '/' . ltrim($row['avatar'], '/');
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        $upd = mysqli_prepare($conn, "UPDATE teachers SET avatar = NULL WHERE id = ? AND school_id = ?");
        mysqli_stmt_bind_param($upd, "ii", $teacher_id, $school_id);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);

        $flash_msg  = 'Profile picture removed.';
        $flash_type = 'success';
    } elseif ($action === 'upload_signature') {
        if (empty($_FILES['signature_file']['name']) || $_FILES['signature_file']['error'] !== UPLOAD_ERR_OK) {
            $flash_msg  = 'Please choose a valid signature image.';
            $flash_type = 'error';
        } else {
            $file     = $_FILES['signature_file'];
            $maxBytes = 2 * 1024 * 1024; // 2 MB
            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mime     = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }

            // PNG with transparent background is ideal for report signatures
            $allowedSigs = [
                'image/png'  => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
            ];

            if ($file['size'] > $maxBytes) {
                $flash_msg  = 'Signature image must be 2 MB or smaller.';
                $flash_type = 'error';
            } elseif (!isset($allowedSigs[$mime])) {
                $flash_msg  = 'Only PNG (recommended), JPG, and WEBP images are allowed for signatures.';
                $flash_type = 'error';
            } else {
                $ext      = $allowedSigs[$mime];
                $filename = 't_sig_' . (int)$teacher_id . '_' . time() . '.' . $ext;
                $destPath = $signatureDir . '/' . $filename;
                $dbRel    = 'uploads/teachers/signatures/' . $filename;

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $prevStmt = mysqli_prepare($conn, "SELECT signature FROM teachers WHERE id = ? AND school_id = ? LIMIT 1");
                    mysqli_stmt_bind_param($prevStmt, "ii", $teacher_id, $school_id);
                    mysqli_stmt_execute($prevStmt);
                    $prevRow = mysqli_fetch_assoc(mysqli_stmt_get_result($prevStmt));
                    mysqli_stmt_close($prevStmt);

                    $upd = mysqli_prepare($conn, "UPDATE teachers SET signature = ? WHERE id = ? AND school_id = ?");
                    mysqli_stmt_bind_param($upd, "sii", $dbRel, $teacher_id, $school_id);
                    if (mysqli_stmt_execute($upd)) {
                        if (!empty($prevRow['signature'])) {
                            $oldFull = __DIR__ . '/' . ltrim($prevRow['signature'], '/');
                            if (is_file($oldFull) && realpath($oldFull) !== realpath($destPath)) {
                                @unlink($oldFull);
                            }
                        }
                        $flash_msg  = 'Signature saved! It will automatically appear on reports for students in your class.';
                        $flash_type = 'success';
                    } else {
                        $flash_msg  = 'Failed to save signature in database.';
                        $flash_type = 'error';
                    }
                    mysqli_stmt_close($upd);
                } else {
                    $flash_msg  = 'Could not upload signature. Check folder permissions.';
                    $flash_type = 'error';
                }
            }
        }
    } elseif ($action === 'remove_signature') {
        $q = mysqli_prepare($conn, "SELECT signature FROM teachers WHERE id = ? AND school_id = ? LIMIT 1");
        mysqli_stmt_bind_param($q, "ii", $teacher_id, $school_id);
        mysqli_stmt_execute($q);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
        mysqli_stmt_close($q);

        if (!empty($row['signature'])) {
            $oldFull = __DIR__ . '/' . ltrim($row['signature'], '/');
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        $upd = mysqli_prepare($conn, "UPDATE teachers SET signature = NULL WHERE id = ? AND school_id = ?");
        mysqli_stmt_bind_param($upd, "ii", $teacher_id, $school_id);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);

        $flash_msg  = 'Signature removed.';
        $flash_type = 'success';
    }
}

/* -------------------------------------------------------------------------
 * Load Teacher Details & Assigned Classes (for Report Signature preview)
 * ------------------------------------------------------------------------- */
$tStmt = mysqli_prepare($conn, "
    SELECT name, email, phone, teaching_level, diploma, avatar, signature
    FROM teachers
    WHERE id = ? AND school_id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($tStmt, "ii", $teacher_id, $school_id);
mysqli_stmt_execute($tStmt);
$tRow = mysqli_fetch_assoc(mysqli_stmt_get_result($tStmt)) ?: [];
mysqli_stmt_close($tStmt);

$teacher_avatar    = (!empty($tRow['avatar']) && is_file(__DIR__ . '/' . ltrim($tRow['avatar'], '/')))
    ? $tRow['avatar']
    : null;
$teacher_signature = (!empty($tRow['signature']) && is_file(__DIR__ . '/' . ltrim($tRow['signature'], '/')))
    ? $tRow['signature']
    : null;

$classStmt = mysqli_prepare($conn, "
    SELECT id, class_name, level, academic_year
    FROM classes
    WHERE school_id = ? AND (class_teacher_id = ? OR teacher_id = ?)
    ORDER BY class_name ASC
");
mysqli_stmt_bind_param($classStmt, "iii", $school_id, $teacher_id, $teacher_id);
mysqli_stmt_execute($classStmt);
$cRes = mysqli_stmt_get_result($classStmt);
$assigned_classes = [];
while ($c = mysqli_fetch_assoc($cRes)) {
    $assigned_classes[] = $c;
}
mysqli_stmt_close($classStmt);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings | Educ Bridge</title>
<link rel="icon" type="image/png" href="logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root{
        --primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;
        --success:#10b981;--success-light:rgba(16,185,129,.12);
        --warning:#f59e0b;--warning-light:rgba(245,158,11,.12);
        --danger:#ef4444;--danger-light:rgba(239,68,68,.12);
        --sidebar-bg:#fff;--sidebar-hover:rgba(37,99,235,.06);--sidebar-active:rgba(37,99,235,.10);
        --sidebar-text:#475569;--sidebar-text-active:#0f172a;--sidebar-border:#e2e8f0;--sidebar-title:#94a3b8;
        --bg-body:#f8fafc;--bg-card:#fff;--bg-alt:#f1f5f9;
        --text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;
        --border-color:#e2e8f0;
        --shadow-sm:0 2px 8px rgba(15,23,42,.04);
        --shadow-md:0 6px 18px rgba(15,23,42,.07);
        --shadow-sidebar:0 0 30px rgba(0,0,0,.05);
        --transition:all .25s cubic-bezier(.4,0,.2,1);
    }
    [data-theme="dark"]{
        --primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;
        --success:#34d399;--success-light:rgba(16,185,129,.16);
        --warning:#fbbf24;--warning-light:rgba(245,158,11,.18);
        --danger:#f87171;--danger-light:rgba(239,68,68,.16);
        --sidebar-bg:#0f172a;--sidebar-hover:rgba(255,255,255,.06);--sidebar-active:rgba(59,130,246,.18);
        --sidebar-text:#cbd5e1;--sidebar-text-active:#fff;--sidebar-border:rgba(255,255,255,.08);--sidebar-title:#94a3b8;
        --bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#1a2332;
        --text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;
        --border-color:#334155;
        --shadow-sm:0 2px 8px rgba(0,0,0,.25);
        --shadow-md:0 6px 18px rgba(0,0,0,.4);
        --shadow-sidebar:0 0 30px rgba(0,0,0,.4);
    }
    *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
    html{scroll-behavior:smooth}
    body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);transition:background .35s ease,color .35s ease}
    .layout{display:flex;min-height:100vh}

    .sidebar{width:260px;background:var(--sidebar-bg);color:var(--sidebar-text);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;border-right:1px solid var(--sidebar-border);box-shadow:var(--shadow-sidebar)}
    .sidebar-header{padding:22px 22px 18px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px}
    .sidebar-header img{width:42px;height:42px;object-fit:contain;border-radius:50%;border:2px solid var(--sidebar-border);padding:2px;background:#fff}
    .sidebar-brand{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;color:var(--text-primary);line-height:1.2}
    .sidebar-brand span{color:var(--primary)}
    .sidebar-brand small{display:block;font-size:11px;font-weight:500;color:var(--text-muted);letter-spacing:.4px;margin-top:2px;text-transform:uppercase}
    .sidebar-nav{flex:1;padding:18px 12px;overflow-y:auto}
    .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:12px 14px 8px}
    .nav-item{display:flex;align-items:center;gap:12px;padding:11px 14px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;border-radius:10px;margin-bottom:4px;transition:var(--transition);position:relative}
    .nav-item i.nav-icon{width:20px;text-align:center;font-size:15px;color:var(--sidebar-text)}
    .nav-item:hover{background:var(--sidebar-hover);color:var(--sidebar-text-active)}
    .nav-item:hover i.nav-icon{color:var(--primary)}
    .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active)}
    .nav-item.active i.nav-icon{color:var(--primary)}
    .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--primary);border-radius:0 4px 4px 0}
    .sidebar-profile{border-top:1px solid var(--sidebar-border);padding:16px 18px;display:flex;align-items:center;gap:12px}
    .sidebar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;box-shadow:0 4px 12px rgba(59,130,246,.35);overflow:hidden;flex-shrink:0}
    .sidebar-avatar img,.topbar-avatar img{width:100%;height:100%;object-fit:cover;display:block}
    .sidebar-profile-info{flex:1;min-width:0}
    .sidebar-profile-info .p-name{font-size:13.5px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sidebar-profile-info .p-role{font-size:11.5px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sidebar-logout{width:34px;height:34px;border-radius:8px;background:var(--danger-light);color:var(--danger);display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:13px;flex-shrink:0}

    .main{flex:1;margin-left:260px;min-height:100vh;display:flex;flex-direction:column}
    .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:16px;position:sticky;top:0;z-index:50}
    .topbar-left{display:flex;align-items:center;gap:14px}
    .hamburger{display:none;width:40px;height:40px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;font-size:15px}
    .page-title{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;color:var(--text-primary);letter-spacing:-.4px}
    .page-subtitle{font-size:13px;color:var(--text-muted);margin-top:2px}
    .topbar-actions{display:flex;align-items:center;gap:10px}
    .topbar-btn{width:42px;height:42px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:15px;text-decoration:none}
    .topbar-btn:hover{border-color:var(--primary);color:var(--primary)}
    .topbar-btn.theme-btn:hover{transform:rotate(20deg)}
    .topbar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;box-shadow:0 4px 12px rgba(59,130,246,.3);overflow:hidden;flex-shrink:0}

    .content{padding:28px;flex:1;max-width:1180px;width:100%;margin:0 auto}

    /* Quick Links Bar */
    .quick-links-bar{
        display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;
        background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;
        padding:16px 20px;margin-bottom:22px;box-shadow:var(--shadow-sm);
    }
    .quick-links-title{font-size:13px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.6px;display:flex;align-items:center;gap:8px}
    .quick-links-group{display:flex;flex-wrap:wrap;gap:10px}
    .quick-link-pill{
        display:inline-flex;align-items:center;gap:8px;padding:9px 15px;border-radius:10px;
        font-size:13.5px;font-weight:600;text-decoration:none;
        background:var(--bg-alt);color:var(--text-primary);border:1.5px solid var(--border-color);
        transition:var(--transition);
    }
    .quick-link-pill:hover{border-color:var(--primary);color:var(--primary);background:var(--primary-light)}
    .quick-link-pill.primary-pill{background:var(--primary);color:#fff;border-color:var(--primary)}
    .quick-link-pill.primary-pill:hover{background:var(--primary-dark);color:#fff}

    /* Alerts */
    .alert{
        display:flex;align-items:center;gap:10px;padding:14px 18px;border-radius:12px;
        font-size:14px;font-weight:500;margin-bottom:22px;border:1px solid transparent;
    }
    .alert.success{background:var(--success-light);color:var(--success);border-color:rgba(16,185,129,.3)}
    .alert.error{background:var(--danger-light);color:var(--danger);border-color:rgba(239,68,68,.3)}

    /* Settings Grid */
    .settings-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px;margin-bottom:22px}
    .card{
        background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;
        padding:24px;box-shadow:var(--shadow-sm);scroll-margin-top:88px;
    }
    .card-header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--border-color)}
    .card-title{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;color:var(--text-primary);display:flex;align-items:center;gap:10px}
    .card-title i{color:var(--primary)}
    .card-desc{font-size:13.5px;color:var(--text-secondary);line-height:1.55;margin-top:4px}

    .preview-box{
        display:flex;align-items:center;gap:18px;background:var(--bg-alt);
        border:1px dashed var(--border-color);border-radius:14px;padding:16px;margin-bottom:18px;
    }
    .avatar-preview{
        width:86px;height:86px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);
        color:#fff;font-size:26px;font-weight:700;display:flex;align-items:center;justify-content:center;
        overflow:hidden;flex-shrink:0;border:3px solid var(--bg-card);box-shadow:var(--shadow-md);
    }
    .avatar-preview img{width:100%;height:100%;object-fit:cover;display:block}

    .sig-preview{
        min-width:190px;max-width:250px;height:84px;border-radius:10px;background:#fff;
        border:1px solid var(--border-color);display:flex;align-items:center;justify-content:center;
        padding:8px 12px;flex-shrink:0;
    }
    .sig-preview img{max-width:100%;max-height:100%;object-fit:contain;display:block}
    .sig-empty{font-size:12.5px;color:#64748b;text-align:center;line-height:1.4}

    .preview-meta{flex:1;min-width:0}
    .preview-meta strong{display:block;font-size:14px;color:var(--text-primary);margin-bottom:4px}
    .preview-meta span{display:block;font-size:12.5px;color:var(--text-muted);line-height:1.45}

    .file-input-wrap{margin-bottom:14px}
    .file-label{display:block;font-size:13px;font-weight:600;color:var(--text-primary);margin-bottom:6px}
    input[type="file"]{
        width:100%;padding:10px 12px;border-radius:10px;border:1.5px solid var(--border-color);
        background:var(--bg-body);color:var(--text-primary);font-size:13px;cursor:pointer;
    }

    .btn-row{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
    .btn{
        display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;
        font-size:13.5px;font-weight:600;border:1.5px solid transparent;cursor:pointer;
        text-decoration:none;font-family:inherit;transition:var(--transition);
    }
    .btn-primary{background:var(--primary);color:#fff}
    .btn-primary:hover{background:var(--primary-dark)}
    .btn-danger-outline{background:transparent;color:var(--danger);border-color:rgba(239,68,68,.35)}
    .btn-danger-outline:hover{background:var(--danger-light)}

    /* Report Integration & Future Settings */
    .info-strip{
        margin-top:16px;padding:12px 14px;border-radius:12px;background:var(--primary-light);
        color:var(--text-primary);font-size:12.5px;line-height:1.5;
    }
    [data-theme="dark"] .info-strip{color:#e2e8f0}
    .class-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
    .chip{
        display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border-radius:999px;
        font-size:12px;font-weight:600;background:var(--bg-alt);color:var(--text-secondary);
        border:1px solid var(--border-color);
    }

    .future-card{
        background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;
        padding:22px 24px;box-shadow:var(--shadow-sm);
    }
    .future-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}
    .badge-soon{
        font-size:11.5px;font-weight:700;padding:4px 10px;border-radius:999px;
        background:var(--warning-light);color:var(--warning);border:1px solid rgba(245,158,11,.35);
    }
    .future-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px}
    .future-item{padding:14px;border-radius:12px;background:var(--bg-alt);border:1px solid var(--border-color)}
    .future-item strong{display:block;font-size:13.5px;color:var(--text-primary);margin-bottom:4px}
    .future-item span{font-size:12.5px;color:var(--text-muted);line-height:1.45}

    .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;backdrop-filter:blur(2px)}
    .overlay.show{display:block}

    @media (max-width:960px){
        .settings-grid{grid-template-columns:1fr}
        .future-list{grid-template-columns:1fr}
    }
    @media (max-width:900px){
        .sidebar{transform:translateX(-100%);transition:transform .3s}
        .sidebar.open{transform:translateX(0)}
        .main{margin-left:0}
        .hamburger{display:flex}
    }
    @media (max-width:640px){
        .content{padding:18px 14px}
        .topbar{padding:12px 16px}
        .preview-box{flex-direction:column;align-items:flex-start}
    }
</style>
</head>
<body>

<div class="layout">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.png" alt="Educ Bridge">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($short_school); ?></small></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Overview</div>
            <a href="teacher-dashboard.php" class="nav-item"><i class="fas fa-th-large nav-icon"></i> Dashboard</a>
            <div class="nav-section-title">Teaching</div>
            <a href="teacher-subjects.php" class="nav-item"><i class="fas fa-book nav-icon"></i> Subjects</a>
            <a href="teacher-classes.php" class="nav-item"><i class="fas fa-layer-group nav-icon"></i> Classes</a>
            <a href="teacher-marks.php" class="nav-item"><i class="fas="fas fa-clipboard-list nav-icon"></i> Marks</a>
            <div class="nav-section-title">Communication</div>
            <a href="teacher-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>
            <a href="teacher-events.php" class="nav-item"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>
            <div class="nav-section-title">System</div>
            <a href="teacher-reports.php" class="nav-item"><i class="fas fa-chart-line nav-icon"></i> Reports</a>
            <a href="teacher-settings.php" class="nav-item active"><i class="fas fa-cog nav-icon"></i> Settings</a>
        </nav>
        <div class="sidebar-profile">
            <div class="sidebar-avatar">
                <?php if ($teacher_avatar): ?>
                    <img src="<?= htmlspecialchars($teacher_avatar); ?>" alt="<?= htmlspecialchars($teacher_name); ?>">
                <?php else: ?>
                    <?= htmlspecialchars($initials); ?>
                <?php endif; ?>
            </div>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($teacher_name); ?></div>
                <div class="p-role">Teacher · <?= htmlspecialchars($short_school); ?></div>
            </div>
            <a href="teacher-dashboard.php?logout=1" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Settings</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar" title="<?= htmlspecialchars($teacher_name); ?>">
                    <?php if ($teacher_avatar): ?>
                        <img src="<?= htmlspecialchars($teacher_avatar); ?>" alt="<?= htmlspecialchars($teacher_name); ?>">
                    <?php else: ?>
                        <?= htmlspecialchars($initials); ?>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <main class="content">

            <!-- Quick Links -->
            <div class="quick-links-bar">
                <div class="quick-links-title">
                    <i class="fas fa-bolt" style="color:var(--primary)"></i> Quick Settings Links
                </div>
                <div class="quick-links-group">
                    <a href="#profile-picture-section" class="quick-link-pill primary-pill">
                        <i class="fas fa-camera"></i> Update Profile Picture
                    </a>
                    <a href="#signature-section" class="quick-link-pill">
                        <i class="fas fa-signature"></i> Update Report Signature
                    </a>
                    <a href="teacher-reports.php" class="quick-link-pill">
                        <i class="fas fa-file-alt"></i> View Reports
                    </a>
                </div>
            </div>

            <?php if ($flash_msg !== ''): ?>
                <div class="alert <?= htmlspecialchars($flash_type); ?>">
                    <i class="fas <?= $flash_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                    <span><?= htmlspecialchars($flash_msg); ?></span>
                </div>
            <?php endif; ?>

            <div class="settings-grid">

                <!-- 1. Profile Picture Card -->
                <section class="card" id="profile-picture-section">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title"><i class="fas fa-user-circle"></i> Profile Picture</h2>
                            <p class="card-desc">Upload a clear photo for your teacher profile and navigation bar.</p>
                        </div>
                    </div>

                    <div class="preview-box">
                        <div class="avatar-preview">
                            <?php if ($teacher_avatar): ?>
                                <img src="<?= htmlspecialchars($teacher_avatar); ?>" alt="Profile Picture">
                            <?php else: ?>
                                <?= htmlspecialchars($initials); ?>
                            <?php endif; ?>
                        </div>
                        <div class="preview-meta">
                            <strong><?= htmlspecialchars($tRow['name'] ?? $teacher_name); ?></strong>
                            <span><?= htmlspecialchars($tRow['email'] ?? ''); ?></span>
                            <span>JPG, PNG, or WEBP · Max 3 MB</span>
                        </div>
                    </div>

                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_avatar">
                        <div class="file-input-wrap">
                            <label class="file-label" for="avatar_file">Choose new profile picture</label>
                            <input type="file" id="avatar_file" name="avatar_file" accept="image/jpeg,image/png,image/webp" required>
                        </div>
                        <div class="btn-row">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Save Profile Picture
                            </button>
                        </div>
                    </form>

                    <?php if ($teacher_avatar): ?>
                        <form method="post" style="margin-top:10px" onsubmit="return confirm('Remove your profile picture?');">
                            <input type="hidden" name="action" value="remove_avatar">
                            <button type="submit" class="btn btn-danger-outline">
                                <i class="fas fa-trash-alt"></i> Remove Picture
                            </button>
                        </form>
                    <?php endif; ?>
                </section>

                <!-- 2. Signature for Student Reports Card -->
                <section class="card" id="signature-section">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title"><i class="fas fa-signature"></i> Report Signature</h2>
                            <p class="card-desc">
                                Automatically attached to student reports for learners studying in your assigned class.
                            </p>
                        </div>
                    </div>

                    <div class="preview-box">
                        <div class="sig-preview">
                            <?php if ($teacher_signature): ?>
                                <img src="<?= htmlspecialchars($teacher_signature); ?>" alt="Teacher Signature">
                            <?php else: ?>
                                <div class="sig-empty">No signature uploaded yet</div>
                            <?php endif; ?>
                        </div>
                        <div class="preview-meta">
                            <strong>Class Teacher Signature</strong>
                            <span>Use dark ink on a light or transparent background (PNG recommended).</span>
                            <span>Max 2 MB · PNG, JPG, or WEBP</span>
                        </div>
                    </div>

                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_signature">
                        <div class="file-input-wrap">
                            <label class="file-label" for="signature_file">Upload signature image</label>
                            <input type="file" id="signature_file" name="signature_file" accept="image/png,image/jpeg,image/webp" required>
                        </div>
                        <div class="btn-row">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check"></i> Save Report Signature
                            </button>
                        </div>
                    </form>

                    <?php if ($teacher_signature): ?>
                        <form method="post" style="margin-top:10px" onsubmit="return confirm('Remove your report signature?');">
                            <input type="hidden" name="action" value="remove_signature">
                            <button type="submit" class="btn btn-danger-outline">
                                <i class="fas fa-trash-alt"></i> Remove Signature
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="info-strip">
                        <strong>How it appears on reports:</strong> When generating a report for a student in your class, the report template fetches the class teacher's record from <code>teachers</code> and places this signature image in the Class Teacher sign-off block.
                        <?php if (!empty($assigned_classes)): ?>
                            <div class="class-chips">
                                <?php foreach ($assigned_classes as $ac): ?>
                                    <span class="chip">
                                        <i class="fas fa-chalkboard"></i>
                                        <?= htmlspecialchars($ac['class_name']); ?>
                                        <?php if (!empty($ac['academic_year'])): ?>
                                            (<?= htmlspecialchars($ac['academic_year']); ?>)
                                        <?php endif; ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div style="margin-top:6px;color:var(--text-muted)">
                                No class is currently linked to your teacher ID in <code>classes</code>.
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

            </div>

            <!-- Future Advanced Settings Placeholder -->
            <section class="future-card">
                <div class="future-header">
                    <h2 class="card-title"><i class="fas fa-sliders-h"></i> More Advanced Settings</h2>
                    <span class="badge-soon">Coming Next</span>
                </div>
                <p class="card-desc">
                    Additional preferences and account controls will be added here in upcoming updates:
                </p>
                <div class="future-list">
                    <div class="future-item">
                        <strong>Security & Password</strong>
                        <span>Change account password and manage login/verification preferences.</span>
                    </div>
                    <div class="future-item">
                        <strong>Notification Preferences</strong>
                        <span>Choose how you receive school announcements, events, and mark reminders.</span>
                    </div>
                    <div class="future-item">
                        <strong>Report & Grading Defaults</strong>
                        <span>Default term/academic year filters and report print layout preferences.</span>
                    </div>
                </div>
            </section>

        </main>
    </div>
</div>

<script>
    (function () {
        const html = document.documentElement;
        const t = document.getElementById('themeToggle');
        const i = t.querySelector('i');
        function apply(theme) {
            html.setAttribute('data-theme', theme);
            localStorage.setItem('educbridge-theme', theme);
            if (theme === 'dark') { i.classList.remove('fa-moon'); i.classList.add('fa-sun'); }
            else { i.classList.remove('fa-sun'); i.classList.add('fa-moon'); }
        }
        apply(localStorage.getItem('educbridge-theme') || 'light');
        t.addEventListener('click', function () {
            apply(html.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
        });
    })();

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