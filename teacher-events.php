<?php
require_once 'db.php';
require_once '_teacher-auth.php';
/*
| After this require:
|   $teacher_id, $teacher_name, $school_id, $school_name, $school_code, $initials, $short_school
| are already defined and the user is guaranteed logged in.
*/

$page_title = 'Events';
$school_id  = (int)$school_id;
$teacher_id = (int)$teacher_id;

/*
|--------------------------------------------------------------------------
| ENSURE TABLES EXIST (idempotent)
|--------------------------------------------------------------------------
*/
@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED DEFAULT NULL,
    created_by_teacher_id INT UNSIGNED DEFAULT NULL,
    event_name VARCHAR(255) NOT NULL,
    location VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME DEFAULT NULL,
    notify_minutes INT NOT NULL DEFAULT 0,
    notified_at DATETIME DEFAULT NULL,
    share_with_teachers TINYINT(1) NOT NULL DEFAULT 1,
    as_announcement TINYINT(1) NOT NULL DEFAULT 0,
    announcement_id INT UNSIGNED DEFAULT NULL,
    announcement_audience ENUM('teachers','all','students_parents','class_students') DEFAULT 'all',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_school_date (school_id, event_date, start_time),
    INDEX idx_school_class (school_id, class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

foreach ([
    "class_id INT UNSIGNED DEFAULT NULL AFTER school_id",
    "created_by_teacher_id INT UNSIGNED DEFAULT NULL AFTER class_id"
] as $col_def) {
    $cname = strtok($col_def, ' ');
    $chk = @mysqli_query($conn, "SHOW COLUMNS FROM school_events LIKE '" . mysqli_real_escape_string($conn, $cname) . "'");
    if ($chk && mysqli_num_rows($chk) === 0) {
        @mysqli_query($conn, "ALTER TABLE school_events ADD COLUMN {$col_def}");
    }
}
@mysqli_query($conn, "
    ALTER TABLE school_events
    MODIFY COLUMN announcement_audience ENUM('teachers','all','students_parents','class_students') DEFAULT 'all'
");

@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_announcements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id INT UNSIGNED NOT NULL,
    sender_name VARCHAR(150) NOT NULL DEFAULT 'School Admin',
    title VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    audience ENUM('teachers','all','students_parents','class_students') NOT NULL DEFAULT 'all',
    total_recipients INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_school_ann (school_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");
@mysqli_query($conn, "
    ALTER TABLE school_announcements
    MODIFY COLUMN audience ENUM('teachers','all','students_parents','class_students') NOT NULL DEFAULT 'all'
");

@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_announcement_recipients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id INT UNSIGNED NOT NULL,
    announcement_id INT UNSIGNED NOT NULL,
    recipient_type ENUM('teacher','student','parent') NOT NULL DEFAULT 'student',
    recipient_id INT UNSIGNED NOT NULL,
    recipient_name VARCHAR(150) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME DEFAULT NULL,
    delivered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_school_rec (school_id, recipient_type, recipient_id),
    INDEX idx_ann_id (announcement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

/*
|--------------------------------------------------------------------------
| FETCH CLASSES ASSIGNED TO THIS TEACHER (in this school)
|--------------------------------------------------------------------------
*/
$assigned_classes = [];
$assigned_class_map = [];
$cstmt = mysqli_prepare($conn, "
    SELECT c.id, c.class_name, c.level, c.year_of_study, c.room, c.status,
           (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.school_id = c.school_id) AS student_count
    FROM classes c
    WHERE c.school_id = ? AND c.class_teacher_id = ?
    ORDER BY c.level ASC, c.class_name ASC
");
if ($cstmt) {
    mysqli_stmt_bind_param($cstmt, "ii", $school_id, $teacher_id);
    mysqli_stmt_execute($cstmt);
    $cres = mysqli_stmt_get_result($cstmt);
    while ($crow = mysqli_fetch_assoc($cres)) {
        $cid = (int)$crow['id'];
        $assigned_classes[] = $crow;
        $assigned_class_map[$cid] = $crow;
    }
    mysqli_stmt_close($cstmt);
}
$has_assigned_classes = !empty($assigned_classes);
$default_class_id = $has_assigned_classes ? (int)$assigned_classes[0]['id'] : 0;

function fmt_time_12($t) {
    if (empty($t)) return '';
    $ts = strtotime($t);
    return $ts ? date('g:i A', $ts) : $t;
}

function fmt_notify_label($mins) {
    $m = (int)$mins;
    if ($m === 0) return 'At start time';
    if ($m === 1440) return '1 day before';
    if ($m >= 60 && $m % 60 === 0) return ($m / 60) . ' hr before';
    return $m . ' min before';
}

function redirect_teacher_events(array $params = []) {
    $qs = $params ? ('?' . http_build_query($params)) : '';
    header('Location: teacher-events.php' . $qs);
    exit;
}

/*
|--------------------------------------------------------------------------
| RESOLVE STUDENTS IN THE TEACHER'S ASSIGNED CLASS ONLY
|--------------------------------------------------------------------------
*/
function resolve_class_students($conn, int $school_id, int $class_id): array {
    $students = [];
    $s_chk = @mysqli_query($conn, "SHOW TABLES LIKE 'students'");
    if (!$s_chk || mysqli_num_rows($s_chk) === 0) {
        return $students;
    }

    $cols = [];
    $c_res = @mysqli_query($conn, "SHOW COLUMNS FROM students");
    if ($c_res) {
        while ($cr = mysqli_fetch_assoc($c_res)) {
            $cols[] = $cr['Field'];
        }
    }

    if (in_array('first_name', $cols, true) && in_array('last_name', $cols, true)) {
        $name_expr = "TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,'')))";
    } elseif (in_array('name', $cols, true)) {
        $name_expr = "name";
    } elseif (in_array('full_name', $cols, true)) {
        $name_expr = "full_name";
    } else {
        $name_expr = "CONCAT('Student #', id)";
    }

    $status_sql = in_array('status', $cols, true) ? " AND status = 'active'" : "";

    $stmt = mysqli_prepare($conn, "
        SELECT id, {$name_expr} AS sname
        FROM students
        WHERE school_id = ? AND class_id = ?{$status_sql}
        ORDER BY id ASC
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $school_id, $class_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $students[] = [
                'type' => 'student',
                'id'   => (int)$row['id'],
                'name' => ($row['sname'] !== '' ? $row['sname'] : ('Student #' . $row['id']))
            ];
        }
        mysqli_stmt_close($stmt);
    }
    return $students;
}

/*
|--------------------------------------------------------------------------
| HANDLE POST: SAVE / DELETE CLASS EVENT
|--------------------------------------------------------------------------
*/
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_class_event') {
        $event_id        = (int)($_POST['event_id'] ?? 0);
        $class_id        = (int)($_POST['class_id'] ?? 0);
        $event_name      = trim((string)($_POST['event_name'] ?? ''));
        $location        = trim((string)($_POST['location'] ?? ''));
        $description     = trim((string)($_POST['description'] ?? ''));
        $event_date      = trim((string)($_POST['event_date'] ?? ''));
        $start_time_raw  = trim((string)($_POST['start_time'] ?? ''));
        $end_time_raw    = trim((string)($_POST['end_time'] ?? ''));
        $notify_minutes  = (int)($_POST['notify_minutes'] ?? 0);
        $as_announcement = !empty($_POST['as_announcement']) ? 1 : 0;

        $allowed_notify = [0, 5, 10, 15, 30, 60, 1440];
        if (!in_array($notify_minutes, $allowed_notify, true)) {
            $notify_minutes = 0;
        }

        $errors = [];
        if (!isset($assigned_class_map[$class_id])) {
            $errors[] = 'You can only create or edit events for a class assigned to you.';
        }
        if ($event_name === '') {
            $errors[] = 'Event name is required.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $event_date)) {
            $errors[] = 'Please provide a valid event date.';
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start_time_raw)) {
            $errors[] = 'Please provide a valid start time.';
        }

        $start_time = strlen($start_time_raw) === 5 ? ($start_time_raw . ':00') : $start_time_raw;
        $end_time   = null;
        if ($end_time_raw !== '') {
            if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end_time_raw)) {
                $errors[] = 'Please provide a valid end time or leave it blank.';
            } else {
                $end_time = strlen($end_time_raw) === 5 ? ($end_time_raw . ':00') : $end_time_raw;
            }
        }

        if (empty($errors)) {
            $cls_info        = $assigned_class_map[$class_id];
            $cls_label       = $cls_info['class_name'];
            $location_val    = $location !== '' ? $location : $cls_label;
            $description_val = $description !== '' ? $description : null;
            $share_teachers  = 0;
            $ann_audience    = 'class_students';

            mysqli_begin_transaction($conn);
            try {
                $ann_id = null;
                $rec_count = 0;

                if ($as_announcement) {
                    $class_students = resolve_class_students($conn, $school_id, $class_id);
                    $rec_count = count($class_students);

                    $time_line = fmt_time_12($start_time) . ($end_time ? (' – ' . fmt_time_12($end_time)) : '');
                    $ann_title = "[{$cls_label}] " . $event_name;
                    $ann_body  = $description !== '' ? $description : "Class event scheduled for {$cls_label} on {$event_date}.";
                    $ann_body .= "\n\n🏫 Class: {$cls_label}";
                    $ann_body .= "\n📅 Date: {$event_date}";
                    $ann_body .= "\n⏰ Time: {$time_line}";
                    if ($location !== '') {
                        $ann_body .= "\n📍 Location: {$location}";
                    }

                    $sender_lbl = $teacher_name . ' (Teacher · ' . $cls_label . ')';

                    $ins_a = mysqli_prepare($conn, "
                        INSERT INTO school_announcements
                            (school_id, sender_name, title, body, audience, total_recipients)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    if (!$ins_a) {
                        throw new Exception('Could not prepare announcement insert.');
                    }
                    mysqli_stmt_bind_param($ins_a, "issssi", $school_id, $sender_lbl, $ann_title, $ann_body, $ann_audience, $rec_count);
                    if (!mysqli_stmt_execute($ins_a)) {
                        throw new Exception('Could not save announcement.');
                    }
                    $ann_id = (int)mysqli_insert_id($conn);
                    mysqli_stmt_close($ins_a);

                    if ($rec_count > 0) {
                        $ins_r = mysqli_prepare($conn, "
                            INSERT INTO school_announcement_recipients
                                (school_id, announcement_id, recipient_type, recipient_id, recipient_name)
                            VALUES (?, ?, 'student', ?, ?)
                        ");
                        if (!$ins_r) {
                            throw new Exception('Could not prepare student recipient insert.');
                        }
                        foreach ($class_students as $st) {
                            $sid   = (int)$st['id'];
                            $sname = $st['name'];
                            mysqli_stmt_bind_param($ins_r, "iiis", $school_id, $ann_id, $sid, $sname);
                            mysqli_stmt_execute($ins_r);
                        }
                        mysqli_stmt_close($ins_r);
                    }
                }

                if ($event_id > 0) {
                    $stmt = mysqli_prepare($conn, "
                        UPDATE school_events
                        SET class_id = ?,
                            event_name = ?,
                            location = ?,
                            description = ?,
                            event_date = ?,
                            start_time = ?,
                            end_time = ?,
                            notify_minutes = ?,
                            notified_at = NULL,
                            share_with_teachers = ?,
                            as_announcement = ?,
                            announcement_id = COALESCE(?, announcement_id),
                            announcement_audience = ?
                        WHERE id = ? AND school_id = ? AND created_by_teacher_id = ?
                    ");
                    if (!$stmt) {
                        throw new Exception('Could not prepare class event update.');
                    }
                    mysqli_stmt_bind_param(
                        $stmt,
                        "issssssiiiisiii",
                        $class_id,
                        $event_name,
                        $location_val,
                        $description_val,
                        $event_date,
                        $start_time,
                        $end_time,
                        $notify_minutes,
                        $share_teachers,
                        $as_announcement,
                        $ann_id,
                        $ann_audience,
                        $event_id,
                        $school_id,
                        $teacher_id
                    );
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Could not update class event.');
                    }
                    mysqli_stmt_close($stmt);
                    mysqli_commit($conn);
                    redirect_teacher_events([
                        'saved' => '1',
                        'updated' => '1',
                        'announced' => $as_announcement ? '1' : '0',
                        'sent_to' => $rec_count
                    ]);
                } else {
                    $stmt = mysqli_prepare($conn, "
                        INSERT INTO school_events
                            (school_id, class_id, created_by_teacher_id, event_name, location, description,
                             event_date, start_time, end_time, notify_minutes, share_with_teachers,
                             as_announcement, announcement_id, announcement_audience)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if (!$stmt) {
                        throw new Exception('Could not prepare class event insert.');
                    }
                    mysqli_stmt_bind_param(
                        $stmt,
                        "iiissssssiiiis",
                        $school_id,
                        $class_id,
                        $teacher_id,
                        $event_name,
                        $location_val,
                        $description_val,
                        $event_date,
                        $start_time,
                        $end_time,
                        $notify_minutes,
                        $share_teachers,
                        $as_announcement,
                        $ann_id,
                        $ann_audience
                    );
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Could not create class event.');
                    }
                    mysqli_stmt_close($stmt);
                    mysqli_commit($conn);
                    redirect_teacher_events([
                        'saved' => '1',
                        'announced' => $as_announcement ? '1' : '0',
                        'sent_to' => $rec_count
                    ]);
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = $e->getMessage();
                $message_type = 'error';
            }
        } else {
            $message = implode(' ', $errors);
            $message_type = 'error';
        }
    } elseif ($action === 'delete_class_event') {
        $delete_id = (int)($_POST['event_id'] ?? 0);
        if ($delete_id > 0) {
            $stmt = mysqli_prepare($conn, "
                DELETE FROM school_events
                WHERE id = ? AND school_id = ? AND created_by_teacher_id = ?
            ");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iii", $delete_id, $school_id, $teacher_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            redirect_teacher_events(['deleted' => '1']);
        }
    }
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGES
|--------------------------------------------------------------------------
*/
if (($_GET['saved'] ?? '') === '1') {
    $msg = (($_GET['updated'] ?? '') === '1') ? 'Class event updated.' : 'Class event created.';
    if (($_GET['announced'] ?? '') === '1') {
        $cnt = (int)($_GET['sent_to'] ?? 0);
        $msg .= " Sent as an announcement to {$cnt} student" . ($cnt === 1 ? '' : 's') . " in your assigned class.";
    }
    $message = $msg;
    $message_type = 'success';
}
if (($_GET['deleted'] ?? '') === '1') {
    $message = 'Class event deleted.';
    $message_type = 'success';
}

/*
|--------------------------------------------------------------------------
| FETCH ADMIN / SCHOOL EVENTS FOR THIS TEACHER (scoped to school_id)
|--------------------------------------------------------------------------
*/
$admin_school_events = [];
$ae_stmt = mysqli_prepare($conn, "
    SELECT id, event_name, location, description, event_date, start_time, end_time, created_at
    FROM school_events
    WHERE school_id = ?
      AND class_id IS NULL
      AND share_with_teachers = 1
    ORDER BY event_date ASC, start_time ASC, id DESC
");
if ($ae_stmt) {
    mysqli_stmt_bind_param($ae_stmt, "i", $school_id);
    mysqli_stmt_execute($ae_stmt);
    $ares = mysqli_stmt_get_result($ae_stmt);
    while ($row = mysqli_fetch_assoc($ares)) {
        $admin_school_events[] = $row;
    }
    mysqli_stmt_close($ae_stmt);
}

/* Also include system admin events if admin_events table exists and targets schools/all */
$sys_admin_chk = @mysqli_query($conn, "SHOW TABLES LIKE 'admin_events'");
if ($sys_admin_chk && mysqli_num_rows($sys_admin_chk) > 0) {
    $sa_res = @mysqli_query($conn, "
        SELECT id, title AS event_name, location, description, event_date, start_time, end_time, created_at
        FROM admin_events
        WHERE status <> 'cancelled'
          AND (as_announcement = 0 OR audience IN ('schools','all'))
        ORDER BY event_date ASC, start_time ASC, id DESC
        LIMIT 20
    ");
    if ($sa_res) {
        while ($row = mysqli_fetch_assoc($sa_res)) {
            $row['_source'] = 'System Admin';
            $admin_school_events[] = $row;
        }
    }
}

/*
|--------------------------------------------------------------------------
| FETCH EVENTS CREATED BY THIS TEACHER FOR THEIR ASSIGNED CLASSES ONLY
|--------------------------------------------------------------------------
*/
$my_class_events = [];
if ($has_assigned_classes) {
    $class_ids = array_keys($assigned_class_map);
    $placeholders = implode(',', array_fill(0, count($class_ids), '?'));
    $types = 'iii' . str_repeat('i', count($class_ids));
    $params = array_merge([$school_id, $teacher_id, $school_id], $class_ids);

    $me_sql = "
        SELECT e.*, c.class_name, c.level
        FROM school_events e
        INNER JOIN classes c ON c.id = e.class_id AND c.school_id = ?
        WHERE e.school_id = ?
          AND e.created_by_teacher_id = ?
          AND e.class_id IN ({$placeholders})
        ORDER BY e.event_date ASC, e.start_time ASC, e.id DESC
    ";
    $me_stmt = mysqli_prepare($conn, $me_sql);
    if ($me_stmt) {
        mysqli_stmt_bind_param($me_stmt, $types, ...$params);
        mysqli_stmt_execute($me_stmt);
        $mres = mysqli_stmt_get_result($me_stmt);
        while ($row = mysqli_fetch_assoc($mres)) {
            $my_class_events[] = $row;
        }
        mysqli_stmt_close($me_stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events | Educ Bridge</title>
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
            --sidebar-bg: #ffffff;
            --sidebar-hover: rgba(37, 99, 235, 0.06);
            --sidebar-active: rgba(37, 99, 235, 0.10);
            --sidebar-text: #475569;
            --sidebar-text-active: #0f172a;
            --sidebar-border: #e2e8f0;
            --sidebar-title: #94a3b8;
            --sidebar-badge-bg: rgba(37, 99, 235, 0.12);
            --sidebar-badge-fg: #2563eb;
            --bg-body: #f8fafc; --bg-card: #ffffff;
            --bg-alt: #f1f5f9;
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
            --sidebar-bg: #0f172a;
            --sidebar-hover: rgba(255,255,255,0.06);
            --sidebar-active: rgba(59, 130, 246, 0.18);
            --sidebar-text: #cbd5e1;
            --sidebar-text-active: #ffffff;
            --sidebar-border: rgba(255,255,255,0.08);
            --sidebar-title: #94a3b8;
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
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        html, body { min-height: 100vh; }
        body { font-family:'Inter',sans-serif; background:var(--bg-body); color:var(--text-primary); transition:background 0.4s ease, color 0.4s ease; overflow-x:hidden; }
        .layout { display:flex; min-height:100vh; }

        .sidebar { width:260px; background:var(--sidebar-bg); color:var(--sidebar-text); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; transition:background 0.4s ease, color 0.4s ease, transform 0.3s ease, border-color 0.4s ease; border-right:1px solid var(--sidebar-border); box-shadow:var(--shadow-sidebar); }
        .sidebar-header { padding:22px 22px 18px; border-bottom:1px solid var(--sidebar-border); display:flex; align-items:center; gap:12px; }
        .sidebar-header img { width:42px; height:42px; object-fit:contain; border-radius:50%; border:2px solid var(--sidebar-border); padding:2px; background:#fff; }
        .sidebar-brand { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:var(--text-primary); line-height:1.2; }
        .sidebar-brand span { color:var(--primary); }
        .sidebar-brand small { display:block; font-size:11px; font-weight:500; color:var(--text-muted); letter-spacing:0.4px; margin-top:2px; text-transform:uppercase; }
        .sidebar-nav { flex:1; padding:18px 12px; overflow-y:auto; }
        .nav-section-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:var(--sidebar-title); padding:12px 14px 8px; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:11px 14px; color:var(--sidebar-text); text-decoration:none; font-size:14px; font-weight:500; border-radius:10px; margin-bottom:4px; transition:var(--transition); position:relative; }
        .nav-item i.nav-icon { width:20px; text-align:center; font-size:15px; color:var(--sidebar-text); transition:var(--transition); }
        .nav-item:hover { background:var(--sidebar-hover); color:var(--sidebar-text-active); }
        .nav-item:hover i.nav-icon { color:var(--primary); }
        .nav-item.active { background:var(--sidebar-active); color:var(--sidebar-text-active); }
        .nav-item.active i.nav-icon { color:var(--primary); }
        .nav-item.active::before { content:''; position:absolute; left:0; top:8px; bottom:8px; width:3px; background:var(--primary); border-radius:0 4px 4px 0; }
        .nav-item .nav-badge { margin-left:auto; background:var(--sidebar-badge-bg); color:var(--sidebar-badge-fg); font-size:10.5px; font-weight:700; padding:2px 8px; border-radius:50px; line-height:1.5; }
        .sidebar-profile { border-top:1px solid var(--sidebar-border); padding:16px 18px; display:flex; align-items:center; gap:12px; }
        .sidebar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:15px; font-weight:700; flex-shrink:0; box-shadow:0 4px 12px rgba(59,130,246,0.35); }
        .sidebar-profile-info { flex:1; min-width:0; }
        .sidebar-profile-info .p-name { font-size:13.5px; font-weight:600; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-profile-info .p-role { font-size:11.5px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-logout { width:34px; height:34px; border-radius:8px; background:var(--danger-light); color:var(--danger); display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:13px; flex-shrink:0; transition:var(--transition); }
        .sidebar-logout:hover { background:var(--danger); color:#fff; }

        .main { flex:1; margin-left:260px; min-height:100vh; display:flex; flex-direction:column; transition:margin-left 0.3s ease; }
        .topbar { background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:14px 28px; display:flex; align-items:center; justify-content:space-between; gap:16px; position:sticky; top:0; z-index:50; transition:background 0.4s ease, border-color 0.4s ease; }
        .topbar-left { display:flex; align-items:center; gap:14px; }
        .hamburger { display:none; width:40px; height:40px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-secondary); align-items:center; justify-content:center; cursor:pointer; font-size:15px; }
        .hamburger:hover { border-color:var(--primary); color:var(--primary); }
        .page-title { font-family:'Poppins',sans-serif; font-size:20px; font-weight:700; color:var(--text-primary); letter-spacing:-0.4px; }
        .page-subtitle { font-size:13px; color:var(--text-muted); margin-top:2px; }
        .topbar-actions { display:flex; align-items:center; gap:10px; }
        .topbar-btn { width:42px; height:42px; border-radius:50%; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); text-decoration:none; position:relative; }
        .topbar-btn:hover { border-color:var(--primary); color:var(--primary); transform:translateY(-1px); }
        .topbar-btn.theme-btn:hover { transform:rotate(20deg); }
        .topbar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; box-shadow:0 4px 12px rgba(59,130,246,0.3); cursor:pointer; }

        .content { padding:28px; flex:1; }

        .alert { padding:13px 16px; border-radius:12px; margin-bottom:18px; font-size:14px; display:flex; align-items:center; gap:10px; }
        .alert-success { background:var(--success-light); color:#059669; border:1px solid rgba(16,185,129,.25); }
        [data-theme="dark"] .alert-success { color:#34d399; }
        .alert-error { background:var(--danger-light); color:#dc2626; border:1px solid rgba(239,68,68,.25); }
        [data-theme="dark"] .alert-error { color:#f87171; }

        .page-head { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:22px; flex-wrap:wrap; }
        .page-head h1 { font-family:'Poppins',sans-serif; font-size:22px; font-weight:700; display:flex; align-items:center; gap:10px; }
        .page-head h1 i { color:var(--primary); }
        .page-head .sub { font-size:13.5px; color:var(--text-muted); margin-top:4px; }

        .btn { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border-radius:10px; font-size:14px; font-weight:600; text-decoration:none; cursor:pointer; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); transition:var(--transition); font-family:'Inter',sans-serif; }
        .btn:hover { border-color:var(--primary); color:var(--primary); }
        .btn.primary { background:var(--primary); color:#fff; border-color:var(--primary); box-shadow:0 6px 18px rgba(37,99,235,0.32); }
        .btn.primary:hover { background:var(--primary-dark); color:#fff; }
        .btn.sm { padding:7px 12px; font-size:12.5px; border-radius:8px; }
        .btn.danger-outline { color:var(--danger); border-color:rgba(239,68,68,.3); }
        .btn.danger-outline:hover { background:var(--danger); color:#fff; border-color:var(--danger); }

        .assigned-bar { background:var(--bg-card); border:1px solid var(--border-color); border-radius:14px; padding:14px 18px; margin-bottom:20px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
        .class-chips { display:flex; gap:8px; flex-wrap:wrap; margin-top:6px; }
        .c-chip { background:var(--primary-light); color:var(--primary-dark); padding:4px 11px; border-radius:50px; font-size:12px; font-weight:700; }
        [data-theme="dark"] .c-chip { color:#93c5fd; }

        .section-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; align-items:start; }
        @media (max-width:1050px) { .section-grid { grid-template-columns:1fr; } }

        .panel { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; overflow:hidden; box-shadow:var(--shadow-sm); }
        .panel-head { padding:16px 20px; border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between; gap:10px; background:var(--bg-alt); }
        .panel-head h2 { font-family:'Poppins',sans-serif; font-size:16px; font-weight:700; display:flex; align-items:center; gap:9px; }
        .panel-head h2 i { color:var(--primary); }
        .panel-body { padding:18px 20px; display:flex; flex-direction:column; gap:12px; }

        .ev-card { background:var(--bg-body); border:1px solid var(--border-color); border-radius:14px; padding:15px 16px; display:flex; flex-direction:column; gap:8px; }
        .ev-top { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; }
        .ev-title { font-family:'Poppins',sans-serif; font-size:15.5px; font-weight:700; color:var(--text-primary); }
        .ev-meta { font-size:12.5px; color:var(--text-secondary); display:flex; flex-direction:column; gap:4px; }
        .ev-meta span { display:flex; align-items:center; gap:7px; }
        .ev-meta i { color:var(--primary); width:14px; }
        .ev-desc { font-size:13px; color:var(--text-secondary); background:var(--bg-alt); padding:9px 12px; border-radius:10px; white-space:pre-line; }
        .ev-tags { display:flex; gap:6px; flex-wrap:wrap; align-items:center; }
        .tag { font-size:11.5px; font-weight:700; padding:3px 9px; border-radius:50px; background:var(--primary-light); color:var(--primary-dark); }
        [data-theme="dark"] .tag { color:#93c5fd; }
        .tag.ok { background:var(--success-light); color:#059669; }
        [data-theme="dark"] .tag.ok { color:#34d399; }
        .ev-foot { display:flex; justify-content:flex-end; gap:8px; padding-top:8px; border-top:1px solid var(--border-color); }

        .empty-state { text-align:center; padding:40px 18px; color:var(--text-muted); }
        .empty-state i { font-size:40px; opacity:.35; margin-bottom:10px; display:block; color:var(--primary); }

        /* MODAL */
        .modal-backdrop { display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:200; align-items:center; justify-content:center; padding:16px; backdrop-filter:blur(2px); }
        .modal-backdrop.show { display:flex; }
        .modal-box { background:var(--bg-card); border:1px solid var(--border-color); border-radius:20px; max-width:540px; width:100%; max-height:90vh; overflow-y:auto; box-shadow:var(--shadow-lg); }
        .modal-head { padding:18px 22px; border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:space-between; }
        .modal-head h2 { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; }
        .modal-close { width:34px; height:34px; border-radius:8px; border:1px solid var(--border-color); background:var(--bg-alt); color:var(--text-secondary); cursor:pointer; font-size:15px; }
        .modal-body { padding:20px 22px; display:flex; flex-direction:column; gap:14px; }
        .form-group { display:flex; flex-direction:column; gap:6px; }
        .form-group label { font-size:13px; font-weight:600; color:var(--text-primary); }
        .form-group input, .form-group textarea, .form-group select {
            width:100%; padding:10px 12px; border:1.5px solid var(--border-color); border-radius:10px;
            background:var(--bg-alt); color:var(--text-primary); font-family:'Inter',sans-serif; font-size:14px; outline:none;
        }
        .form-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        .ann-box { background:var(--bg-alt); border:1px solid var(--border-color); border-radius:12px; padding:12px 14px; }
        .check-row { display:flex; align-items:flex-start; gap:10px; cursor:pointer; font-size:13.5px; }
        .check-row input[type="checkbox"] { width:18px; height:18px; margin-top:2px; accent-color:var(--primary); cursor:pointer; }
        .check-hint { font-size:12px; color:var(--text-muted); display:block; margin-top:2px; }
        .modal-foot { padding:14px 22px; border-top:1px solid var(--border-color); display:flex; justify-content:flex-end; gap:10px; }

        .overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,0.5); z-index:90; backdrop-filter:blur(2px); }
        .overlay.show { display:block; }

        @media (max-width: 900px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); box-shadow:0 0 40px rgba(0,0,0,0.2); }
            .main { margin-left:0; }
            .hamburger { display:flex; }
        }
        @media (max-width: 600px) {
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
            .form-row-2 { grid-template-columns:1fr; }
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
            <a href="teacher-dashboard.php" class="nav-item"><i class="fas fa-th-large nav-icon"></i> Dashboard</a>
            <div class="nav-section-title">Teaching</div>

            <a href="teacher-subjects.php" class="nav-item"><i class="fas fa-book nav-icon"></i> Subjects</a>
            <a href="teacher-classes.php" class="nav-item"><i class="fas fa-layer-group nav-icon"></i> Classes
                <?php if ($has_assigned_classes): ?><span class="nav-badge"><?= count($assigned_classes); ?></span><?php endif; ?>
            </a>
            <a href="teacher-marks.php" class="nav-item"><i class="fas fa-clipboard-list nav-icon"></i> Marks</a>
            <div class="nav-section-title">Communication</div>
            <a href="teacher-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>
            <a href="teacher-events.php" class="nav-item active"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>
            <div class="nav-section-title">System</div>
            <a href="teacher-reports.php" class="nav-item"><i class="fas fa-chart-line nav-icon"></i> Reports</a>
            <a href="teacher-academic-reports.php" class="nav-item"><i class="fas fa-file-alt nav-icon"></i> Academic Reports</a>
            <a href="teacher-settings.php" class="nav-item"><i class="fas fa-cog nav-icon"></i> Settings</a>
        </nav>
        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= htmlspecialchars($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($teacher_name); ?></div>
                <div class="p-role">Teacher · <?= htmlspecialchars($short_school); ?></div>
            </div>
            <a href="teacher-logout.php" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <!-- MAIN -->
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Events</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <a href="teacher-messages.php" class="topbar-btn" title="Messages"><i class="fas fa-bell"></i></a>
                <div class="topbar-avatar" title="<?= htmlspecialchars($teacher_name); ?>"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($message_type); ?>">
                    <i class="fas <?= $message_type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <div>
                    <h1><i class="fas fa-calendar-alt"></i> Events</h1>
                    <div class="sub">View school/admin events and create events for your assigned class only.</div>
                </div>
                <?php if ($has_assigned_classes): ?>
                    <button type="button" class="btn primary" onclick="openClassEventModal()">
                        <i class="fas fa-plus"></i> New Class Event
                    </button>
                <?php endif; ?>
            </div>

            <!-- Assigned class awareness bar -->
            <div class="assigned-bar">
                <div>
                    <strong style="font-size:13.5px;"><i class="fas fa-chalkboard-teacher" style="color:var(--primary);"></i> Classes Assigned to You (<?= htmlspecialchars($short_school); ?>):</strong>
                    <?php if ($has_assigned_classes): ?>
                        <div class="class-chips">
                            <?php foreach ($assigned_classes as $ac): ?>
                                <span class="c-chip">
                                    <?= htmlspecialchars($ac['class_name']); ?> · <?= (int)$ac['student_count']; ?> student<?= ((int)$ac['student_count'] === 1) ? '' : 's'; ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size:12.5px;color:var(--text-muted);margin-top:4px;">
                            No class is currently assigned to you as class teacher. You can still view school/admin events below.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="section-grid">

                <!-- LEFT: Admin / School Events -->
                <div class="panel">
                    <div class="panel-head">
                        <h2><i class="fas fa-bullhorn"></i> Admin &amp; School Events</h2>
                        <span class="tag"><?= count($admin_school_events); ?></span>
                    </div>
                    <div class="panel-body">
                        <?php if (!empty($admin_school_events)): ?>
                            <?php foreach ($admin_school_events as $aev):
                                $t_str = fmt_time_12($aev['start_time'] ?? '');
                                if (!empty($aev['end_time'])) {
                                    $t_str .= ' – ' . fmt_time_12($aev['end_time']);
                                }
                            ?>
                                <div class="ev-card">
                                    <div class="ev-top">
                                        <div class="ev-title"><?= htmlspecialchars($aev['event_name']); ?></div>
                                        <span class="tag"><?= htmlspecialchars($aev['_source'] ?? $short_school); ?></span>
                                    </div>
                                    <div class="ev-meta">
                                        <span><i class="fas fa-calendar"></i> <?= htmlspecialchars(date('D, M j, Y', strtotime($aev['event_date']))); ?><?= $t_str ? ' · ' . htmlspecialchars($t_str) : ''; ?></span>
                                        <?php if (!empty($aev['location'])): ?>
                                            <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($aev['location']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($aev['description'])): ?>
                                        <div class="ev-desc"><?= htmlspecialchars($aev['description']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-day"></i>
                                <p>No admin or school events shared with teachers yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT: Teacher's Assigned Class Events -->
                <div class="panel">
                    <div class="panel-head">
                        <h2><i class="fas fa-users"></i> My Assigned Class Events</h2>
                        <span class="tag"><?= count($my_class_events); ?></span>
                    </div>
                    <div class="panel-body">
                        <?php if (!$has_assigned_classes): ?>
                            <div class="empty-state">
                                <i class="fas fa-lock"></i>
                                <p>Class event creation requires a class assigned to you in <strong><?= htmlspecialchars($short_school); ?></strong>.</p>
                            </div>
                        <?php elseif (!empty($my_class_events)): ?>
                            <?php foreach ($my_class_events as $cev):
                                $t_str = fmt_time_12($cev['start_time']);
                                if (!empty($cev['end_time'])) {
                                    $t_str .= ' – ' . fmt_time_12($cev['end_time']);
                                }
                            ?>
                                <div class="ev-card">
                                    <div class="ev-top">
                                        <div class="ev-title"><?= htmlspecialchars($cev['event_name']); ?></div>
                                        <span class="tag"><?= htmlspecialchars($cev['class_name']); ?></span>
                                    </div>
                                    <div class="ev-meta">
                                        <span><i class="fas fa-calendar"></i> <?= htmlspecialchars(date('D, M j, Y', strtotime($cev['event_date']))); ?> · <?= htmlspecialchars($t_str); ?></span>
                                        <?php if (!empty($cev['location'])): ?>
                                            <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($cev['location']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($cev['description'])): ?>
                                        <div class="ev-desc"><?= htmlspecialchars($cev['description']); ?></div>
                                    <?php endif; ?>
                                    <div class="ev-tags">
                                        <span class="tag"><i class="fas fa-bell"></i> <?= htmlspecialchars(fmt_notify_label($cev['notify_minutes'])); ?></span>
                                        <?php if ((int)($cev['as_announcement'] ?? 0) === 1): ?>
                                            <span class="tag ok"><i class="fas fa-bullhorn"></i> Sent as Announcement to Class</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ev-foot">
                                        <button type="button" class="btn sm" onclick='editClassEventModal(<?= json_encode($cev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                            <i class="fas fa-pen"></i> Edit
                                        </button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this class event?');">
                                            <input type="hidden" name="action" value="delete_class_event">
                                            <input type="hidden" name="event_id" value="<?= (int)$cev['id']; ?>">
                                            <button type="submit" class="btn sm danger-outline">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-plus"></i>
                                <p>No events created for your assigned class yet. Click <strong>New Class Event</strong> to add one.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

<!-- CREATE / EDIT CLASS EVENT MODAL -->
<?php if ($has_assigned_classes): ?>
<div class="modal-backdrop" id="classEventModal">
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="classModalTitle">New Class Event</h2>
            <button type="button" class="modal-close" onclick="closeClassEventModal()" aria-label="Close">&times;</button>
        </div>
        <form method="POST" id="classEventForm">
            <input type="hidden" name="action" value="save_class_event">
            <input type="hidden" name="event_id" id="cev_id" value="0">

            <div class="modal-body">
                <div class="form-group">
                    <label for="cev_class">Assigned Class *</label>
                    <select name="class_id" id="cev_class" required>
                        <?php foreach ($assigned_classes as $ac): ?>
                            <option value="<?= (int)$ac['id']; ?>">
                                <?= htmlspecialchars($ac['class_name']); ?> (<?= (int)$ac['student_count']; ?> students)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cev_name">Event Name *</label>
                    <input type="text" name="event_name" id="cev_name" required placeholder="e.g. Class Quiz / Group Work / Trip">
                </div>

                <div class="form-group">
                    <label for="cev_location">Location (Optional)</label>
                    <input type="text" name="location" id="cev_location" placeholder="Defaults to your class name if blank">
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="cev_date">Date *</label>
                        <input type="date" name="event_date" id="cev_date" required value="<?= date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="cev_notify">Notification Lead Time</label>
                        <select name="notify_minutes" id="cev_notify">
                            <option value="0">At start time</option>
                            <option value="5">5 minutes before</option>
                            <option value="10">10 minutes before</option>
                            <option value="15">15 minutes before</option>
                            <option value="30">30 minutes before</option>
                            <option value="60">1 hour before</option>
                            <option value="1440">1 day before</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="cev_start">Start Time *</label>
                        <input type="time" name="start_time" id="cev_start" required value="08:30">
                    </div>
                    <div class="form-group">
                        <label for="cev_end">End Time (Optional)</label>
                        <input type="time" name="end_time" id="cev_end">
                    </div>
                </div>

                <div class="form-group">
                    <label for="cev_desc">Description</label>
                    <textarea name="description" id="cev_desc" rows="3" placeholder="Details for your class..."></textarea>
                </div>

                <div class="ann-box">
                    <label class="check-row">
                        <input type="checkbox" name="as_announcement" id="cev_as_ann" value="1">
                        <span>
                            <strong>Send as Announcement to Students in This Class</strong>
                            <span class="check-hint">Delivers only to active students enrolled in the selected assigned class within <?= htmlspecialchars($short_school); ?>.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn" onclick="closeClassEventModal()">Cancel</button>
                <button type="submit" class="btn primary"><i class="fas fa-check"></i> Save Event</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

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

    const classModal = document.getElementById('classEventModal');
    function openClassEventModal() {
        if (!classModal) return;
        document.getElementById('classModalTitle').textContent = 'New Class Event';
        document.getElementById('cev_id').value = '0';
        document.getElementById('cev_class').value = '<?= $default_class_id; ?>';
        document.getElementById('cev_name').value = '';
        document.getElementById('cev_location').value = '';
        document.getElementById('cev_date').value = '<?= date('Y-m-d'); ?>';
        document.getElementById('cev_start').value = '08:30';
        document.getElementById('cev_end').value = '';
        document.getElementById('cev_notify').value = '0';
        document.getElementById('cev_desc').value = '';
        document.getElementById('cev_as_ann').checked = false;
        classModal.classList.add('show');
    }

    function editClassEventModal(ev) {
        if (!classModal) return;
        document.getElementById('classModalTitle').textContent = 'Edit Class Event';
        document.getElementById('cev_id').value = ev.id;
        document.getElementById('cev_class').value = String(ev.class_id || '<?= $default_class_id; ?>');
        document.getElementById('cev_name').value = ev.event_name || '';
        document.getElementById('cev_location').value = ev.location || '';
        document.getElementById('cev_date').value = ev.event_date || '';
        document.getElementById('cev_start').value = (ev.start_time || '').slice(0, 5);
        document.getElementById('cev_end').value = ev.end_time ? ev.end_time.slice(0, 5) : '';
        document.getElementById('cev_notify').value = String(ev.notify_minutes ?? 0);
        document.getElementById('cev_desc').value = ev.description || '';
        document.getElementById('cev_as_ann').checked = Number(ev.as_announcement ?? 0) === 1;
        classModal.classList.add('show');
    }

    function closeClassEventModal() {
        if (classModal) classModal.classList.remove('show');
    }

    if (classModal) {
        classModal.addEventListener('click', function (e) {
            if (e.target === classModal) closeClassEventModal();
        });
    }
</script>

</body>
</html>