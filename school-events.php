<?php
require_once 'db.php';
require_once '_school-auth.php';
/*
| After this require:
|   $school_id, $school_name, $school_admin, $school_code, $initials, $short_school
| are already defined and the user is guaranteed logged in.
*/

$page_title = 'Events';
$school_id  = (int)$school_id;

/*
|--------------------------------------------------------------------------
| ENSURE TABLES EXIST (strictly scoped by school_id)
|--------------------------------------------------------------------------
*/
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_events (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        school_id INT UNSIGNED NOT NULL,
        event_name VARCHAR(255) NOT NULL,
        location VARCHAR(255) DEFAULT NULL,
        description TEXT DEFAULT NULL,
        event_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME DEFAULT NULL,
        notify_minutes INT NOT NULL DEFAULT 0,
        notified_at DATETIME DEFAULT NULL,
        share_with_teachers TINYINT(1) NOT NULL DEFAULT 1,
        share_with_account_holders TINYINT(1) NOT NULL DEFAULT 0,
        account_holder_ids TEXT DEFAULT NULL,
        as_announcement TINYINT(1) NOT NULL DEFAULT 0,
        announcement_id INT UNSIGNED DEFAULT NULL,
        announcement_audience ENUM('teachers','all','students_parents') DEFAULT 'all',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_school_date (school_id, event_date, start_time),
        INDEX idx_school_teachers (school_id, share_with_teachers, event_date),
        INDEX idx_school_holders (school_id, share_with_account_holders, event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

/* Add columns safely if upgrading from an earlier school_events schema */
foreach ([
    "share_with_teachers TINYINT(1) NOT NULL DEFAULT 1 AFTER notified_at",
    "share_with_account_holders TINYINT(1) NOT NULL DEFAULT 0 AFTER share_with_teachers",
    "account_holder_ids TEXT DEFAULT NULL AFTER share_with_account_holders",
    "as_announcement TINYINT(1) NOT NULL DEFAULT 0 AFTER account_holder_ids",
    "announcement_id INT UNSIGNED DEFAULT NULL AFTER as_announcement",
    "announcement_audience ENUM('teachers','all','students_parents') DEFAULT 'all' AFTER announcement_id"
] as $alter_col) {
    $col_name = strtok($alter_col, ' ');
    $chk = @mysqli_query($conn, "SHOW COLUMNS FROM school_events LIKE '" . mysqli_real_escape_string($conn, $col_name) . "'");
    if ($chk && mysqli_num_rows($chk) === 0) {
        @mysqli_query($conn, "ALTER TABLE school_events ADD COLUMN {$alter_col}");
    }
}

/* School announcements tables (mirroring school-announcements.php conventions, scoped by school_id) */
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_announcements (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        school_id INT UNSIGNED NOT NULL,
        sender_name VARCHAR(150) NOT NULL DEFAULT 'School Admin',
        title VARCHAR(255) NOT NULL,
        body TEXT NOT NULL,
        audience ENUM('teachers','all','students_parents') NOT NULL DEFAULT 'all',
        total_recipients INT UNSIGNED NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_school_ann (school_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_announcement_recipients (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        school_id INT UNSIGNED NOT NULL,
        announcement_id INT UNSIGNED NOT NULL,
        recipient_type ENUM('teacher','student','parent') NOT NULL DEFAULT 'teacher',
        recipient_id INT UNSIGNED NOT NULL,
        recipient_name VARCHAR(150) DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        read_at DATETIME DEFAULT NULL,
        delivered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_school_rec (school_id, recipient_type, recipient_id),
        INDEX idx_ann_id (announcement_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

/* Fetch account holders for this school_id (matron, patron, and other roles) */
$account_holders = [];
$holder_lookup   = [];
$ah_chk = @mysqli_query($conn, "SHOW TABLES LIKE 'account_holders'");
if ($ah_chk && mysqli_num_rows($ah_chk) > 0) {
    $ah_cols = [];
    $ah_c_res = @mysqli_query($conn, "SHOW COLUMNS FROM account_holders");
    if ($ah_c_res) {
        while ($cr = mysqli_fetch_assoc($ah_c_res)) {
            $ah_cols[] = $cr['Field'];
        }
    }
    if (in_array('school_id', $ah_cols, true)) {
        $name_expr = in_array('full_name', $ah_cols, true) ? 'full_name'
                   : (in_array('name', $ah_cols, true) ? 'name' : "CONCAT('Account Holder #', id)");
        $role_expr = in_array('role', $ah_cols, true) ? 'role'
                   : (in_array('holder_role', $ah_cols, true) ? 'holder_role' : "''");
        $active_sql = in_array('status', $ah_cols, true) ? " AND status != 'inactive'" : "";

        $s_ah = mysqli_prepare($conn, "
            SELECT id, {$name_expr} AS hname, {$role_expr} AS hrole
            FROM account_holders
            WHERE school_id = ?{$active_sql}
            ORDER BY hrole ASC, hname ASC, id ASC
        ");
        if ($s_ah) {
            mysqli_stmt_bind_param($s_ah, "i", $school_id);
            mysqli_stmt_execute($s_ah);
            $r_ah = mysqli_stmt_get_result($s_ah);
            while ($row = mysqli_fetch_assoc($r_ah)) {
                $hid = (int)$row['id'];
                $hname = trim((string)$row['hname']);
                if ($hname === '') $hname = 'Account Holder #' . $hid;
                $hrole = trim((string)$row['hrole']);
                $item = [
                    'id'   => $hid,
                    'name' => $hname,
                    'role' => $hrole
                ];
                $account_holders[] = $item;
                $holder_lookup[$hid] = $item;
            }
            mysqli_stmt_close($s_ah);
        }
    }
}

$message = '';
$message_type = '';

function redirect_events($params = []) {
    $qs = $params ? ('?' . http_build_query($params)) : '';
    header('Location: school-events.php' . $qs);
    exit;
}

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

function parse_holder_ids_json($raw): array {
    if (empty($raw)) return [];
    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded)) return [];
    $out = [];
    foreach ($decoded as $val) {
        $id = (int)$val;
        if ($id > 0 && !in_array($id, $out, true)) {
            $out[] = $id;
        }
    }
    return $out;
}

/*
|--------------------------------------------------------------------------
| HELPER: RESOLVE SCHOOL-ONLY RECIPIENTS FOR ANNOUNCEMENTS
|--------------------------------------------------------------------------
*/
function resolve_school_recipients($conn, int $school_id, string $audience): array {
    $recipients = [];

    if ($audience === 'teachers' || $audience === 'all') {
        $t_chk = @mysqli_query($conn, "SHOW TABLES LIKE 'teachers'");
        if ($t_chk && mysqli_num_rows($t_chk) > 0) {
            $cols = [];
            $c_res = @mysqli_query($conn, "SHOW COLUMNS FROM teachers");
            if ($c_res) {
                while ($cr = mysqli_fetch_assoc($c_res)) {
                    $cols[] = $cr['Field'];
                }
            }
            $has_school = in_array('school_id', $cols, true);
            $has_first  = in_array('first_name', $cols, true);
            $has_last   = in_array('last_name', $cols, true);
            $has_full   = in_array('full_name', $cols, true);
            $has_name   = in_array('name', $cols, true);

            if ($has_first && $has_last) {
                $expr = "TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,'')))";
            } elseif ($has_full) {
                $expr = "full_name";
            } elseif ($has_name) {
                $expr = "name";
            } else {
                $expr = "CONCAT('Teacher #', id)";
            }

            if ($has_school) {
                $stmt = mysqli_prepare($conn, "SELECT id, {$expr} AS rname FROM teachers WHERE school_id = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $school_id);
                    mysqli_stmt_execute($stmt);
                    $res = mysqli_stmt_get_result($stmt);
                    while ($row = mysqli_fetch_assoc($res)) {
                        $recipients[] = [
                            'type' => 'teacher',
                            'id'   => (int)$row['id'],
                            'name' => ($row['rname'] !== '' ? $row['rname'] : ('Teacher #' . $row['id']))
                        ];
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    if ($audience === 'students_parents' || $audience === 'all') {
        $s_chk = @mysqli_query($conn, "SHOW TABLES LIKE 'students'");
        if ($s_chk && mysqli_num_rows($s_chk) > 0) {
            $stmt = mysqli_prepare($conn, "
                SELECT id, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS rname
                FROM students
                WHERE school_id = ?
            ");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $school_id);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($res)) {
                    $recipients[] = [
                        'type' => 'student',
                        'id'   => (int)$row['id'],
                        'name' => ($row['rname'] !== '' ? $row['rname'] : ('Student #' . $row['id']))
                    ];
                }
                mysqli_stmt_close($stmt);
            }
        }
    }

    return $recipients;
}

/*
|--------------------------------------------------------------------------
| HANDLE POST: CREATE / UPDATE / DELETE / MARK NOTIFIED
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_event') {
        $event_id          = (int)($_POST['event_id'] ?? 0);
        $event_name        = trim((string)($_POST['event_name'] ?? ''));
        $location          = trim((string)($_POST['location'] ?? ''));
        $description       = trim((string)($_POST['description'] ?? ''));
        $event_date        = trim((string)($_POST['event_date'] ?? ''));
        $start_time_raw    = trim((string)($_POST['start_time'] ?? ''));
        $end_time_raw      = trim((string)($_POST['end_time'] ?? ''));
        $notify_minutes    = (int)($_POST['notify_minutes'] ?? 0);
        $share_teachers    = !empty($_POST['share_with_teachers']) ? 1 : 0;
        $share_holders     = !empty($_POST['share_with_account_holders']) ? 1 : 0;
        $holder_scope_all  = !empty($_POST['holder_scope_all']) ? 1 : 0;
        $raw_holder_ids    = $_POST['account_holder_ids'] ?? [];
        $as_announcement   = !empty($_POST['as_announcement']) ? 1 : 0;
        $ann_audience      = trim((string)($_POST['announcement_audience'] ?? 'all'));

        $selected_holder_ids = [];
        if ($share_holders && !$holder_scope_all && is_array($raw_holder_ids)) {
            foreach ($raw_holder_ids as $rid_raw) {
                $rid = (int)$rid_raw;
                if ($rid > 0 && isset($holder_lookup[$rid]) && !in_array($rid, $selected_holder_ids, true)) {
                    $selected_holder_ids[] = $rid;
                }
            }
        }
        $holder_ids_json = $share_holders ? json_encode($selected_holder_ids) : null;

        $allowed_notify = [0, 5, 10, 15, 30, 60, 1440];
        if (!in_array($notify_minutes, $allowed_notify, true)) {
            $notify_minutes = 0;
        }
        if (!in_array($ann_audience, ['teachers', 'all', 'students_parents'], true)) {
            $ann_audience = 'all';
        }
        if ($as_announcement && $ann_audience === 'teachers') {
            $share_teachers = 1;
        }

        $errors = [];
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
            $location_val    = $location !== '' ? $location : null;
            $description_val = $description !== '' ? $description : null;

            mysqli_begin_transaction($conn);
            try {
                $ann_id = null;

                if ($as_announcement) {
                    $recipients = resolve_school_recipients($conn, $school_id, $ann_audience);
                    $total_rec  = count($recipients);

                    $time_line = fmt_time_12($start_time) . ($end_time ? (' – ' . fmt_time_12($end_time)) : '');
                    $ann_body  = $description !== '' ? $description : "Scheduled event on {$event_date}";
                    $ann_body .= "\n\n📅 Date: {$event_date}";
                    $ann_body .= "\n⏰ Time: {$time_line}";
                    if ($location !== '') {
                        $ann_body .= "\n📍 Location: {$location}";
                    }

                    $sender_lbl = $school_admin !== '' ? ($school_admin . ' (' . $short_school . ')') : $school_name;

                    $ins_a = mysqli_prepare($conn, "
                        INSERT INTO school_announcements
                            (school_id, sender_name, title, body, audience, total_recipients)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    if (!$ins_a) {
                        throw new Exception('Failed to prepare announcement insert.');
                    }
                    mysqli_stmt_bind_param(
                        $ins_a,
                        "issssi",
                        $school_id,
                        $sender_lbl,
                        $event_name,
                        $ann_body,
                        $ann_audience,
                        $total_rec
                    );
                    if (!mysqli_stmt_execute($ins_a)) {
                        throw new Exception('Failed to save announcement.');
                    }
                    $ann_id = (int)mysqli_insert_id($conn);
                    mysqli_stmt_close($ins_a);

                    if ($total_rec > 0) {
                        $ins_r = mysqli_prepare($conn, "
                            INSERT INTO school_announcement_recipients
                                (school_id, announcement_id, recipient_type, recipient_id, recipient_name)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        if (!$ins_r) {
                            throw new Exception('Failed to prepare announcement recipients.');
                        }
                        foreach ($recipients as $rec) {
                            $rtype = $rec['type'];
                            $rid   = (int)$rec['id'];
                            $rname = $rec['name'];
                            mysqli_stmt_bind_param($ins_r, "iisis", $school_id, $ann_id, $rtype, $rid, $rname);
                            mysqli_stmt_execute($ins_r);
                        }
                        mysqli_stmt_close($ins_r);
                    }
                }

                if ($event_id > 0) {
                    $stmt = mysqli_prepare($conn, "
                        UPDATE school_events
                        SET event_name = ?,
                            location = ?,
                            description = ?,
                            event_date = ?,
                            start_time = ?,
                            end_time = ?,
                            notify_minutes = ?,
                            notified_at = NULL,
                            share_with_teachers = ?,
                            share_with_account_holders = ?,
                            account_holder_ids = ?,
                            as_announcement = ?,
                            announcement_id = COALESCE(?, announcement_id),
                            announcement_audience = ?
                        WHERE id = ? AND school_id = ?
                    ");
                    if (!$stmt) {
                        throw new Exception('Failed to prepare event update.');
                    }
                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssiiisiisii",
                        $event_name,
                        $location_val,
                        $description_val,
                        $event_date,
                        $start_time,
                        $end_time,
                        $notify_minutes,
                        $share_teachers,
                        $share_holders,
                        $holder_ids_json,
                        $as_announcement,
                        $ann_id,
                        $ann_audience,
                        $event_id,
                        $school_id
                    );
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Failed to update event.');
                    }
                    mysqli_stmt_close($stmt);
                    mysqli_commit($conn);
                    redirect_events(['saved' => '1', 'updated' => '1', 'announced' => $as_announcement ? '1' : '0']);
                } else {
                    $stmt = mysqli_prepare($conn, "
                        INSERT INTO school_events
                            (school_id, event_name, location, description, event_date, start_time, end_time,
                             notify_minutes, share_with_teachers, share_with_account_holders, account_holder_ids,
                             as_announcement, announcement_id, announcement_audience)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if (!$stmt) {
                        throw new Exception('Failed to prepare event insert.');
                    }
                    mysqli_stmt_bind_param(
                        $stmt,
                        "issssssiiisiis",
                        $school_id,
                        $event_name,
                        $location_val,
                        $description_val,
                        $event_date,
                        $start_time,
                        $end_time,
                        $notify_minutes,
                        $share_teachers,
                        $share_holders,
                        $holder_ids_json,
                        $as_announcement,
                        $ann_id,
                        $ann_audience
                    );
                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception('Failed to create event.');
                    }
                    mysqli_stmt_close($stmt);
                    mysqli_commit($conn);
                    redirect_events(['saved' => '1', 'announced' => $as_announcement ? '1' : '0']);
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
    } elseif ($action === 'delete_event') {
        $delete_id = (int)($_POST['event_id'] ?? 0);
        if ($delete_id > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM school_events WHERE id = ? AND school_id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ii", $delete_id, $school_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            redirect_events(['deleted' => '1']);
        }
    } elseif ($action === 'mark_notified') {
        $nid = (int)($_POST['event_id'] ?? 0);
        if ($nid > 0) {
            $stmt = mysqli_prepare($conn, "
                UPDATE school_events
                SET notified_at = NOW()
                WHERE id = ? AND school_id = ? AND notified_at IS NULL
            ");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ii", $nid, $school_id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGES
|--------------------------------------------------------------------------
*/
if (($_GET['saved'] ?? '') === '1') {
    $base_msg = (($_GET['updated'] ?? '') === '1') ? 'Event updated successfully.' : 'New event added successfully.';
    if (($_GET['announced'] ?? '') === '1') {
        $base_msg .= ' Sent as a school announcement for ' . htmlspecialchars($short_school) . '.';
    }
    $message = $base_msg;
    $message_type = 'success';
}
if (($_GET['deleted'] ?? '') === '1') {
    $message = 'Event deleted.';
    $message_type = 'success';
}

/*
|--------------------------------------------------------------------------
| FILTERS & FETCH EVENTS (strictly school_id)
|--------------------------------------------------------------------------
*/
$q      = trim((string)($_GET['q'] ?? ''));
$filter = trim((string)($_GET['filter'] ?? 'all')); // all | upcoming | today | teachers | holders | announced | past

$events = [];
$where  = ["school_id = ?"];
$params = [$school_id];
$types  = "i";

if ($filter === 'today') {
    $where[] = "event_date = CURDATE()";
} elseif ($filter === 'upcoming') {
    $where[] = "TIMESTAMP(event_date, start_time) >= NOW()";
} elseif ($filter === 'teachers') {
    $where[] = "share_with_teachers = 1";
} elseif ($filter === 'holders') {
    $where[] = "share_with_account_holders = 1";
} elseif ($filter === 'announced') {
    $where[] = "as_announcement = 1";
} elseif ($filter === 'past') {
    $where[] = "TIMESTAMP(event_date, COALESCE(end_time, start_time)) < NOW()";
}

if ($q !== '') {
    $where[] = "(event_name LIKE ? OR location LIKE ? OR description LIKE ?)";
    $like = "%{$q}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

$sql = "
    SELECT id, school_id, event_name, location, description,
           event_date, start_time, end_time, notify_minutes, notified_at,
           share_with_teachers, share_with_account_holders, account_holder_ids,
           as_announcement, announcement_id, announcement_audience,
           created_at
    FROM school_events
    WHERE " . implode(" AND ", $where) . "
    ORDER BY event_date ASC, start_time ASC, id DESC
";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $row['parsed_holder_ids'] = parse_holder_ids_json($row['account_holder_ids'] ?? '');
        $events[] = $row;
    }
    mysqli_stmt_close($stmt);
}

/* Summary counts for this school_id only */
$total_events = 0;
$upcoming_events = 0;
$today_events = 0;
$teacher_shared_events = 0;
$holder_shared_events = 0;

$s_tot = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM school_events WHERE school_id = ?");
if ($s_tot) {
    mysqli_stmt_bind_param($s_tot, "i", $school_id);
    mysqli_stmt_execute($s_tot);
    $r = mysqli_stmt_get_result($s_tot);
    if ($row = mysqli_fetch_assoc($r)) $total_events = (int)$row['c'];
    mysqli_stmt_close($s_tot);
}

$s_up = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM school_events WHERE school_id = ? AND TIMESTAMP(event_date, start_time) >= NOW()");
if ($s_up) {
    mysqli_stmt_bind_param($s_up, "i", $school_id);
    mysqli_stmt_execute($s_up);
    $r = mysqli_stmt_get_result($s_up);
    if ($row = mysqli_fetch_assoc($r)) $upcoming_events = (int)$row['c'];
    mysqli_stmt_close($s_up);
}

$s_td = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM school_events WHERE school_id = ? AND event_date = CURDATE()");
if ($s_td) {
    mysqli_stmt_bind_param($s_td, "i", $school_id);
    mysqli_stmt_execute($s_td);
    $r = mysqli_stmt_get_result($s_td);
    if ($row = mysqli_fetch_assoc($r)) $today_events = (int)$row['c'];
    mysqli_stmt_close($s_td);
}

$s_ts = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM school_events WHERE school_id = ? AND share_with_teachers = 1");
if ($s_ts) {
    mysqli_stmt_bind_param($s_ts, "i", $school_id);
    mysqli_stmt_execute($s_ts);
    $r = mysqli_stmt_get_result($s_ts);
    if ($row = mysqli_fetch_assoc($r)) $teacher_shared_events = (int)$row['c'];
    mysqli_stmt_close($s_ts);
}

$s_hs = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM school_events WHERE school_id = ? AND share_with_account_holders = 1");
if ($s_hs) {
    mysqli_stmt_bind_param($s_hs, "i", $school_id);
    mysqli_stmt_execute($s_hs);
    $r = mysqli_stmt_get_result($s_hs);
    if ($row = mysqli_fetch_assoc($r)) $holder_shared_events = (int)$row['c'];
    mysqli_stmt_close($s_hs);
}

/* Events eligible for live notification check in browser (this school_id only) */
$notify_watch_list = [];
$s_nw = mysqli_prepare($conn, "
    SELECT id, event_name, location, description, event_date, start_time, end_time, notify_minutes, notified_at
    FROM school_events
    WHERE school_id = ?
      AND notified_at IS NULL
      AND event_date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)
    ORDER BY event_date ASC, start_time ASC
");
if ($s_nw) {
    mysqli_stmt_bind_param($s_nw, "i", $school_id);
    mysqli_stmt_execute($s_nw);
    $r = mysqli_stmt_get_result($s_nw);
    while ($row = mysqli_fetch_assoc($r)) {
        $notify_watch_list[] = $row;
    }
    mysqli_stmt_close($s_nw);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Events | Educ Bridge</title>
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
    :root {
        --primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;
        --success:#10b981;--success-light:rgba(16,185,129,.1);
        --warning:#f59e0b;--warning-light:rgba(245,158,11,.12);
        --danger:#ef4444;--danger-light:rgba(239,68,68,.1);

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
        --sidebar-muted:#64748b;
        --sidebar-badge-bg:#dbeafe;
        --sidebar-badge-fg:#1d4ed8;
        --sidebar-icon-active:#2563eb;

        --bg-body:#f8fafc;--bg-card:#ffffff;--bg-alt:#f1f5f9;
        --text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;
        --border-color:#e2e8f0;
        --badge-warn-text:#b45309;
        --shadow-md:0 4px 12px rgba(0,0,0,.07);
        --shadow-lg:0 20px 45px rgba(0,0,0,.08);
        --shadow-sidebar:0 0 30px rgba(0,0,0,.05);
        --transition:all .3s cubic-bezier(.4,0,.2,1);
    }

    /* ============ DARK THEME ============ */
    [data-theme="dark"] {
        --primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;
        --success:#34d399;--success-light:rgba(16,185,129,.15);
        --warning:#fbbf24;--warning-light:rgba(245,158,11,.18);
        --danger:#f87171;--danger-light:rgba(239,68,68,.15);

        /* Sidebar (dark) */
        --sidebar-bg:#0b1120;
        --sidebar-hover:rgba(255,255,255,.06);
        --sidebar-active:rgba(59,130,246,.2);
        --sidebar-text:#cbd5e1;
        --sidebar-text-hover:#ffffff;
        --sidebar-text-active:#ffffff;
        --sidebar-border:rgba(255,255,255,.08);
        --sidebar-title:#64748b;
        --sidebar-brand:#ffffff;
        --sidebar-muted:#94a3b8;
        --sidebar-badge-bg:rgba(59,130,246,.25);
        --sidebar-badge-fg:#93c5fd;
        --sidebar-icon-active:#93c5fd;

        --bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#1a2332;
        --text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;
        --border-color:#334155;
        --badge-warn-text:#fbbf24;
        --shadow-md:0 4px 12px rgba(0,0,0,.4);
        --shadow-lg:0 20px 45px rgba(0,0,0,.5);
        --shadow-sidebar:0 0 30px rgba(0,0,0,.4);
    }

    *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
    body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);transition:background .4s ease,color .4s ease;overflow-x:hidden}
    .layout{display:flex;min-height:100vh}

    /* SIDEBAR */
    .sidebar{width:260px;background:var(--sidebar-bg);color:var(--sidebar-text);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;border-right:1px solid var(--sidebar-border);box-shadow:var(--shadow-sidebar);transition:background .4s ease,border-color .4s ease,color .4s ease}
    .sidebar-header{padding:22px 22px 18px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px}
    .sidebar-header img{width:42px;height:42px;object-fit:contain;border-radius:50%;border:2px solid var(--sidebar-border);padding:2px;background:#fff}
    .sidebar-brand{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;color:var(--sidebar-brand);line-height:1.2}
    .sidebar-brand span{color:var(--primary)}
    .sidebar-brand small{display:block;font-size:11px;color:var(--sidebar-muted);letter-spacing:.4px;margin-top:2px;text-transform:uppercase}
    .sidebar-nav{flex:1;padding:18px 12px;overflow-y:auto}
    .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:12px 14px 8px}
    .nav-item{display:flex;align-items:center;gap:12px;padding:11px 14px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;border-radius:10px;margin-bottom:4px;transition:var(--transition);position:relative}
    .nav-item i.nav-icon{width:20px;text-align:center;font-size:15px}
    .nav-item:hover{background:var(--sidebar-hover);color:var(--sidebar-text-hover)}
    .nav-item:hover i.nav-icon{color:var(--primary)}
    .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active)}
    .nav-item.active i.nav-icon{color:var(--sidebar-icon-active)}
    .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--primary);border-radius:0 4px 4px 0}
    .nav-item .nav-badge{margin-left:auto;background:var(--sidebar-badge-bg);color:var(--sidebar-badge-fg);font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:50px;line-height:1.5}
    .sidebar-profile{border-top:1px solid var(--sidebar-border);padding:16px 18px;display:flex;align-items:center;gap:12px}
    .sidebar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;box-shadow:0 4px 12px rgba(59,130,246,.35)}
    .sidebar-profile-info{flex:1;min-width:0}
    .sidebar-profile-info .p-name{font-size:13.5px;font-weight:600;color:var(--sidebar-brand);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sidebar-profile-info .p-role{font-size:11.5px;color:var(--sidebar-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sidebar-logout{width:34px;height:34px;border-radius:8px;background:var(--danger-light);color:var(--danger);display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:13px;flex-shrink:0;transition:var(--transition)}
    .sidebar-logout:hover{background:var(--danger);color:#fff}

    /* MAIN */
    .main{flex:1;margin-left:260px;min-height:100vh;display:flex;flex-direction:column}
    .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:16px;position:sticky;top:0;z-index:50;transition:background .4s ease,border-color .4s ease}
    .topbar-left{display:flex;align-items:center;gap:14px}
    .hamburger{display:none;width:40px;height:40px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;font-size:15px}
    .page-title{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;color:var(--text-primary);letter-spacing:-.4px}
    .page-subtitle{font-size:13px;color:var(--text-muted);margin-top:2px}
    .topbar-actions{display:flex;align-items:center;gap:10px}
    .topbar-btn{width:42px;height:42px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:15px;text-decoration:none;transition:var(--transition)}
    .topbar-btn:hover{border-color:var(--primary);color:var(--primary)}
    .topbar-btn.theme-btn:hover{transform:rotate(20deg)}
    .topbar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;box-shadow:0 4px 12px rgba(59,130,246,.3)}

    .content{padding:28px;flex:1}

    .alert{padding:13px 16px;border-radius:12px;margin-bottom:18px;font-size:14px;display:flex;align-items:center;gap:10px}
    .alert-success{background:var(--success-light);color:#059669;border:1px solid rgba(16,185,129,.25)}
    [data-theme="dark"] .alert-success{color:#34d399}
    .alert-error{background:var(--danger-light);color:#dc2626;border:1px solid rgba(239,68,68,.25)}
    [data-theme="dark"] .alert-error{color:#f87171}

    /* Live event reminder banner */
    .live-alarm-banner{
        display:none;
        background:linear-gradient(135deg, rgba(37,99,235,.12), rgba(124,58,237,.12));
        border:1.5px solid var(--primary);
        border-radius:16px;
        padding:16px 20px;
        margin-bottom:20px;
        box-shadow:var(--shadow-md);
        align-items:center;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
    }
    .live-alarm-banner.show{display:flex}
    .live-alarm-left{display:flex;align-items:center;gap:14px}
    .live-alarm-icon{
        width:44px;height:44px;border-radius:12px;
        background:var(--primary);color:#fff;
        display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;
    }
    .live-alarm-title{font-weight:700;font-size:15px;color:var(--text-primary)}
    .live-alarm-meta{font-size:13px;color:var(--text-secondary);margin-top:2px}

    .page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px;flex-wrap:wrap}
    .page-head h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px}
    .page-head h1 i{color:var(--primary)}
    .page-head .sub{font-size:13.5px;color:var(--text-muted);margin-top:4px}

    .btn{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:10px;font-size:14px;font-weight:600;text-decoration:none;cursor:pointer;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);transition:var(--transition);font-family:'Inter',sans-serif}
    .btn:hover{border-color:var(--primary);color:var(--primary)}
    .btn.primary{background:var(--primary);color:#fff;border-color:var(--primary);box-shadow:0 6px 18px rgba(37,99,235,.32)}
    .btn.primary:hover{background:var(--primary-dark);color:#fff}
    .btn.sm{padding:7px 12px;font-size:12.5px;border-radius:8px}
    .btn.danger-outline{color:var(--danger);border-color:rgba(239,68,68,.3)}
    .btn.danger-outline:hover{background:var(--danger);color:#fff;border-color:var(--danger)}

    .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:14px;margin-bottom:20px}
    .stat-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:16px 18px;display:flex;align-items:center;gap:14px}
    .stat-ic{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;flex-shrink:0}
    .stat-ic.blue{background:linear-gradient(135deg,#2563eb,#3b82f6)}
    .stat-ic.green{background:linear-gradient(135deg,#10b981,#34d399)}
    .stat-ic.amber{background:linear-gradient(135deg,#f59e0b,#fbbf24)}
    .stat-ic.violet{background:linear-gradient(135deg,#7c3aed,#a78bfa)}
    .stat-ic.teal{background:linear-gradient(135deg,#0d9488,#2dd4bf)}
    .stat-num{font-family:'Poppins',sans-serif;font-size:21px;font-weight:700;line-height:1.1}
    .stat-lbl{font-size:12.5px;color:var(--text-muted);margin-top:2px}

    .toolbar{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:12px 14px;margin-bottom:20px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
    .filter-pills{display:flex;gap:8px;flex-wrap:wrap}
    .pill-link{padding:7px 14px;border-radius:50px;font-size:13px;font-weight:600;text-decoration:none;color:var(--text-secondary);background:var(--bg-alt);border:1px solid transparent;transition:var(--transition)}
    .pill-link:hover{color:var(--primary);border-color:var(--primary)}
    .pill-link.active{background:var(--primary);color:#fff}
    .search-box{display:flex;gap:8px;align-items:center;flex:1 1 240px;max-width:360px}
    .search-input-wrap{position:relative;flex:1}
    .search-input-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px}
    .search-input-wrap input{width:100%;padding:9px 12px 9px 35px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-size:13.5px;outline:none;font-family:inherit}
    .search-input-wrap input:focus{border-color:var(--primary);background:var(--bg-card)}

    .events-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:16px}
    .event-card{
        background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;
        padding:20px;display:flex;flex-direction:column;justify-content:space-between;gap:14px;
        box-shadow:var(--shadow-md);transition:var(--transition)
    }
    .event-card:hover{transform:translateY(-2px);border-color:var(--primary)}
    .event-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
    .event-date-badge{
        background:var(--primary-light);color:var(--primary-dark);
        border-radius:12px;padding:8px 12px;text-align:center;min-width:62px;flex-shrink:0
    }
    [data-theme="dark"] .event-date-badge{color:#93c5fd}
    .event-date-badge .m{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
    .event-date-badge .d{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;line-height:1.1}
    .event-date-badge .y{font-size:11px;opacity:.85}
    .event-title{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;color:var(--text-primary);line-height:1.3}
    .event-meta{display:flex;flex-direction:column;gap:6px;margin-top:8px;font-size:13px;color:var(--text-secondary)}
    .event-meta span{display:flex;align-items:center;gap:8px}
    .event-meta i{width:15px;color:var(--primary);font-size:13px}
    .event-desc{font-size:13.5px;color:var(--text-secondary);line-height:1.55;background:var(--bg-alt);padding:10px 12px;border-radius:10px;white-space:pre-line}
    .event-badges{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
    .mini-chip{font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:50px;display:inline-flex;align-items:center;gap:5px;border:none;font-family:inherit}
    .mini-chip.teacher{background:rgba(37,99,235,.12);color:var(--primary-dark)}
    [data-theme="dark"] .mini-chip.teacher{background:rgba(59,130,246,.2);color:#93c5fd}
    .mini-chip.holder{background:rgba(13,148,136,.12);color:#0f766e;cursor:pointer}
    .mini-chip.holder:hover{background:rgba(13,148,136,.22)}
    [data-theme="dark"] .mini-chip.holder{background:rgba(45,212,191,.18);color:#5eead4}
    .mini-chip.ann{background:rgba(124,58,237,.12);color:#6d28d9}
    [data-theme="dark"] .mini-chip.ann{background:rgba(167,139,250,.2);color:#c4b5fd}
    .event-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding-top:10px;border-top:1px solid var(--border-color);flex-wrap:wrap}
    .notify-tag{font-size:12px;font-weight:600;padding:4px 10px;border-radius:50px;background:var(--warning-light);color:var(--badge-warn-text);display:inline-flex;align-items:center;gap:6px}
    .notify-tag.done{background:var(--success-light);color:#059669}
    [data-theme="dark"] .notify-tag.done{color:#34d399}
    .event-actions{display:flex;gap:8px}

    .empty-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;padding:52px 24px;text-align:center;color:var(--text-muted)}
    .empty-box i{font-size:44px;opacity:.4;margin-bottom:12px;display:block;color:var(--primary)}
    .empty-box h3{font-family:'Poppins',sans-serif;font-size:18px;color:var(--text-primary);margin-bottom:6px}

    /* MODAL */
    .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:200;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(2px)}
    .modal-backdrop.show{display:flex}
    .modal-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:20px;max-width:580px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:var(--shadow-lg)}
    .modal-head{padding:18px 22px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between}
    .modal-head h2{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700}
    .modal-close{width:34px;height:34px;border-radius:8px;border:1px solid var(--border-color);background:var(--bg-alt);color:var(--text-secondary);cursor:pointer;font-size:15px}
    .modal-body{padding:20px 22px;display:flex;flex-direction:column;gap:14px}
    .form-group{display:flex;flex-direction:column;gap:6px}
    .form-group label{font-size:13px;font-weight:600;color:var(--text-primary)}
    .form-group input,.form-group textarea,.form-group select{
        width:100%;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;
        background:var(--bg-alt);color:var(--text-primary);font-family:'Inter',sans-serif;font-size:14px;outline:none
    }
    .form-group input:focus,.form-group textarea:focus,.form-group select:focus{border-color:var(--primary);background:var(--bg-card)}
    .form-row-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}

    .share-box{
        background:var(--bg-alt);border:1px solid var(--border-color);border-radius:12px;
        padding:12px 14px;display:flex;flex-direction:column;gap:10px
    }
    .check-row{display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-size:13.5px}
    .check-row input[type="checkbox"]{width:18px;height:18px;margin-top:2px;accent-color:var(--primary);cursor:pointer;flex-shrink:0}
    .check-hint{font-size:12px;color:var(--text-muted);display:block;margin-top:2px}
    .holder-picker-wrap{
        display:none;padding-top:10px;border-top:1px dashed var(--border-color);
        flex-direction:column;gap:8px
    }
    .holder-picker-wrap.show{display:flex}
    .holder-toolbar{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
    .holder-all-lbl{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;cursor:pointer;color:var(--text-primary)}
    .holder-quick-btns{display:flex;gap:6px}
    .link-mini{background:none;border:none;color:var(--primary);font-size:12px;font-weight:600;cursor:pointer;padding:2px 4px}
    .link-mini:hover{text-decoration:underline}
    .holder-list{
        max-height:155px;overflow-y:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));
        gap:6px;background:var(--bg-card);border:1px solid var(--border-color);border-radius:10px;padding:8px
    }
    .holder-item{
        display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:8px;
        font-size:12.5px;cursor:pointer;background:var(--bg-alt)
    }
    .holder-item input{width:15px;height:15px;accent-color:var(--primary);cursor:pointer;flex-shrink:0}
    .holder-role-tag{font-size:10.5px;font-weight:700;color:var(--text-muted);text-transform:capitalize}
    .ann-aud-wrap{display:none;padding-top:8px;border-top:1px dashed var(--border-color)}
    .ann-aud-wrap.show{display:block}

    .viewer-list{display:flex;flex-direction:column;gap:8px}
    .viewer-row{
        display:flex;align-items:center;justify-content:space-between;gap:10px;
        padding:10px 12px;border-radius:10px;background:var(--bg-alt);border:1px solid var(--border-color);font-size:13.5px
    }
    .role-pill{font-size:11px;font-weight:700;padding:3px 9px;border-radius:50px;background:var(--primary-light);color:var(--primary-dark);text-transform:capitalize}
    [data-theme="dark"] .role-pill{color:#93c5fd}

    .modal-foot{padding:14px 22px;border-top:1px solid var(--border-color);display:flex;justify-content:flex-end;gap:10px}

    .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;backdrop-filter:blur(2px)}
    .overlay.show{display:block}

    @media (max-width:900px){
        .sidebar{transform:translateX(-100%);transition:transform .3s,background .4s ease}
        .sidebar.open{transform:translateX(0)}
        .main{margin-left:0}
        .hamburger{display:flex}
    }
    @media (max-width:640px){
        .content{padding:20px 16px}
        .topbar{padding:12px 16px}
        .form-row-2{grid-template-columns:1fr}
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
            <a href="school-dashboard.php" class="nav-item"><i class="fas fa-th-large nav-icon"></i> Dashboard</a>

            <div class="nav-section-title">Academics</div>
            <a href="school-academic-levels.php" class="nav-item"><i class="fas fa-graduation-cap nav-icon"></i> Academic Level</a>
            <a href="school-students.php" class="nav-item"><i class="fas fa-user-graduate nav-icon"></i> Students</a>
            <a href="school-teachers.php" class="nav-item"><i class="fas fa-chalkboard-teacher nav-icon"></i> Teachers</a>
            <a href="school-classes.php" class="nav-item"><i class="fas fa-layer-group nav-icon"></i> Classes</a>
            <a href="school-subjects.php" class="nav-item">
                <i class="fas fa-book nav-icon"></i> Subjects
                <?php if (!empty($subject_count)): ?><span class="nav-badge"><?= (int)$subject_count; ?></span><?php endif; ?>
            </a>

            <div class="nav-section-title">Communication</div>
            <a href="school-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>
            <a href="school-events.php" class="nav-item active"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>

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
            <a href="school-dashboard.php?logout=1" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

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
                <button type="button" class="topbar-btn" id="enableNotifyBtn" title="Enable browser event notifications"><i class="fas fa-bell"></i></button>
                <button type="button" class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <a href="school-announcements.php" class="topbar-btn" title="Announcements"><i class="fas fa-bullhorn"></i></a>
                <div class="topbar-avatar" title="<?= htmlspecialchars($school_admin); ?>"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <!-- Live Notification Trigger Banner -->
            <div class="live-alarm-banner" id="liveAlarmBanner" role="alert">
                <div class="live-alarm-left">
                    <div class="live-alarm-icon"><i class="fas fa-bell"></i></div>
                    <div>
                        <div class="live-alarm-title" id="alarmEventTitle">Event Notification</div>
                        <div class="live-alarm-meta" id="alarmEventMeta"></div>
                    </div>
                </div>
                <button type="button" class="btn sm primary" id="dismissAlarmBtn">Dismiss</button>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($message_type); ?>">
                    <i class="fas <?= $message_type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
                    <span><?= $message; ?></span>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <div>
                    <h1><i class="fas fa-calendar-alt"></i> School Events</h1>
                    <div class="sub">Schedule events for <strong><?= htmlspecialchars($school_name); ?></strong> — share with school teachers, account holders (matron, patron &amp; others), or post as a school announcement.</div>
                </div>
                <button type="button" class="btn primary" onclick="openEventModal()">
                    <i class="fas fa-plus"></i> New Event
                </button>
            </div>

            <div class="stats-row">
                <div class="stat-box">
                    <div class="stat-ic blue"><i class="fas fa-calendar"></i></div>
                    <div>
                        <div class="stat-num"><?= $total_events; ?></div>
                        <div class="stat-lbl">Total School Events</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic amber"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="stat-num"><?= $today_events; ?></div>
                        <div class="stat-lbl">Today's Events</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic green"><i class="fas fa-calendar-check"></i></div>
                    <div>
                        <div class="stat-num"><?= $upcoming_events; ?></div>
                        <div class="stat-lbl">Upcoming Events</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic violet"><i class="fas fa-chalkboard-teacher"></i></div>
                    <div>
                        <div class="stat-num"><?= $teacher_shared_events; ?></div>
                        <div class="stat-lbl">Shared w/ Teachers</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic teal"><i class="fas fa-user-shield"></i></div>
                    <div>
                        <div class="stat-num"><?= $holder_shared_events; ?></div>
                        <div class="stat-lbl">Shared w/ Account Holders</div>
                    </div>
                </div>
            </div>

            <div class="toolbar">
                <div class="filter-pills">
                    <a href="?filter=all<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'all' ? 'active' : ''; ?>">All</a>
                    <a href="?filter=today<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'today' ? 'active' : ''; ?>">Today</a>
                    <a href="?filter=upcoming<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
                    <a href="?filter=teachers<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'teachers' ? 'active' : ''; ?>">For Teachers</a>
                    <a href="?filter=holders<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'holders' ? 'active' : ''; ?>">For Account Holders</a>
                    <a href="?filter=announced<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'announced' ? 'active' : ''; ?>">Announced</a>
                    <a href="?filter=past<?= $q !== '' ? '&q=' . urlencode($q) : ''; ?>" class="pill-link <?= $filter === 'past' ? 'active' : ''; ?>">Past</a>
                </div>
                <form method="GET" class="search-box">
                    <?php if ($filter !== 'all'): ?>
                        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
                    <?php endif; ?>
                    <div class="search-input-wrap">
                        <i class="fas fa-search"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($q); ?>" placeholder="Search name, location, description...">
                    </div>
                    <button type="submit" class="btn sm primary">Search</button>
                </form>
            </div>

            <?php if (!empty($events)): ?>
                <div class="events-grid">
                    <?php foreach ($events as $ev):
                        $ts_date = strtotime($ev['event_date']);
                        $month_txt = $ts_date ? date('M', $ts_date) : '';
                        $day_txt   = $ts_date ? date('d', $ts_date) : '';
                        $year_txt  = $ts_date ? date('Y', $ts_date) : '';

                        $time_str = fmt_time_12($ev['start_time']);
                        if (!empty($ev['end_time'])) {
                            $time_str .= ' – ' . fmt_time_12($ev['end_time']);
                        }
                        $is_notified      = !empty($ev['notified_at']);
                        $shared_teachers  = ((int)($ev['share_with_teachers'] ?? 0) === 1);
                        $shared_holders   = ((int)($ev['share_with_account_holders'] ?? 0) === 1);
                        $holder_ids_list  = $ev['parsed_holder_ids'] ?? [];
                        $is_announced     = ((int)($ev['as_announcement'] ?? 0) === 1);

                        $resolved_viewers = [];
                        if ($shared_holders) {
                            if (empty($holder_ids_list)) {
                                $resolved_viewers = $account_holders;
                            } else {
                                foreach ($holder_ids_list as $hid) {
                                    if (isset($holder_lookup[$hid])) {
                                        $resolved_viewers[] = $holder_lookup[$hid];
                                    } else {
                                        $resolved_viewers[] = ['id' => $hid, 'name' => 'Account Holder #' . $hid, 'role' => 'Account Holder'];
                                    }
                                }
                            }
                        }
                    ?>
                        <div class="event-card">
                            <div>
                                <div class="event-top">
                                    <div style="flex:1;min-width:0;">
                                        <div class="event-title"><?= htmlspecialchars($ev['event_name']); ?></div>
                                        <div class="event-meta">
                                            <span><i class="fas fa-clock"></i> <?= htmlspecialchars(date('D, M j, Y', $ts_date ?: time())); ?> · <?= htmlspecialchars($time_str); ?></span>
                                            <?php if (!empty($ev['location'])): ?>
                                                <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($ev['location']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="event-date-badge">
                                        <div class="m"><?= htmlspecialchars($month_txt); ?></div>
                                        <div class="d"><?= htmlspecialchars($day_txt); ?></div>
                                        <div class="y"><?= htmlspecialchars($year_txt); ?></div>
                                    </div>
                                </div>

                                <?php if (!empty($ev['description'])): ?>
                                    <div class="event-desc" style="margin-top:12px;"><?= htmlspecialchars($ev['description']); ?></div>
                                <?php endif; ?>

                                <div class="event-badges">
                                    <?php if ($shared_teachers): ?>
                                        <span class="mini-chip teacher"><i class="fas fa-chalkboard-teacher"></i> Teachers (<?= htmlspecialchars($short_school); ?>)</span>
                                    <?php endif; ?>
                                    <?php if ($shared_holders): ?>
                                        <button type="button" class="mini-chip holder" onclick='openHolderViewerModal(<?= json_encode($ev['event_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, <?= json_encode($resolved_viewers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, <?= empty($holder_ids_list) ? 'true' : 'false'; ?>)'>
                                            <i class="fas fa-user-shield"></i>
                                            Account Holders (<?= empty($holder_ids_list) ? 'All' : count($holder_ids_list); ?>)
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($is_announced): ?>
                                        <span class="mini-chip ann"><i class="fas fa-bullhorn"></i> Announcement Sent</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="event-footer">
                                <span class="notify-tag <?= $is_notified ? 'done' : ''; ?>">
                                    <i class="fas <?= $is_notified ? 'fa-check-circle' : 'fa-bell'; ?>"></i>
                                    <?= $is_notified ? 'Notified' : htmlspecialchars(fmt_notify_label($ev['notify_minutes'])); ?>
                                </span>

                                <div class="event-actions">
                                    <button type="button" class="btn sm" onclick='editEventModal(<?= json_encode($ev, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                        <i class="fas fa-pen"></i> Edit
                                    </button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this event?');">
                                        <input type="hidden" name="action" value="delete_event">
                                        <input type="hidden" name="event_id" value="<?= (int)$ev['id']; ?>">
                                        <button type="submit" class="btn sm danger-outline">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-box">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No events found</h3>
                    <p>Click <strong>New Event</strong> to schedule an event for <strong><?= htmlspecialchars($school_name); ?></strong>.</p>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<!-- ADD / EDIT EVENT MODAL -->
<div class="modal-backdrop" id="eventModal">
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="eventModalTitle">New Event</h2>
            <button type="button" class="modal-close" onclick="closeEventModal()" aria-label="Close">&times;</button>
        </div>
        <form method="POST" id="eventForm">
            <input type="hidden" name="action" value="save_event">
            <input type="hidden" name="event_id" id="ev_id" value="0">

            <div class="modal-body">
                <div class="form-group">
                    <label for="ev_name">Event Name *</label>
                    <input type="text" name="event_name" id="ev_name" required placeholder="e.g. Staff Briefing & Term Prep">
                </div>

                <div class="form-group">
                    <label for="ev_location">Location</label>
                    <input type="text" name="location" id="ev_location" placeholder="e.g. Staff Room / Assembly Hall">
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="ev_date">Date *</label>
                        <input type="date" name="event_date" id="ev_date" required value="<?= date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="ev_notify">Notify Me</label>
                        <select name="notify_minutes" id="ev_notify">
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
                        <label for="ev_start">Start Time *</label>
                        <input type="time" name="start_time" id="ev_start" required value="09:00">
                    </div>
                    <div class="form-group">
                        <label for="ev_end">End Time (Optional)</label>
                        <input type="time" name="end_time" id="ev_end">
                    </div>
                </div>

                <div class="form-group">
                    <label for="ev_desc">Description</label>
                    <textarea name="description" id="ev_desc" rows="3" placeholder="Event details, agenda, or notes..."></textarea>
                </div>

                <div class="share-box">
                    <label class="check-row">
                        <input type="checkbox" name="share_with_teachers" id="ev_share_teachers" value="1" checked>
                        <span>
                            <strong>Send to Teachers in <?= htmlspecialchars($short_school); ?></strong>
                            <span class="check-hint">Teachers belonging to this school will see this event in their events list.</span>
                        </span>
                    </label>

                    <label class="check-row">
                        <input type="checkbox" name="share_with_account_holders" id="ev_share_holders" value="1">
                        <span>
                            <strong>Send to Account Holders in <?= htmlspecialchars($short_school); ?></strong>
                            <span class="check-hint">Allow Matron, Patron, and other account holders in this school to see this event.</span>
                        </span>
                    </label>

                    <div class="holder-picker-wrap" id="holderPickerWrap">
                        <div class="holder-toolbar">
                            <label class="holder-all-lbl">
                                <input type="checkbox" name="holder_scope_all" id="ev_holder_all" value="1" checked>
                                All Account Holders in <?= htmlspecialchars($short_school); ?>
                            </label>
                            <div class="holder-quick-btns">
                                <button type="button" class="link-mini" id="selectAllHoldersBtn">Select All</button>
                                <button type="button" class="link-mini" id="clearHoldersBtn">Clear</button>
                            </div>
                        </div>

                        <?php if (!empty($account_holders)): ?>
                            <div class="holder-list" id="holderCheckboxList">
                                <?php foreach ($account_holders as $ah): ?>
                                    <label class="holder-item">
                                        <input type="checkbox" class="holder-id-chk" name="account_holder_ids[]" value="<?= (int)$ah['id']; ?>">
                                        <span style="min-width:0;">
                                            <strong style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($ah['name']); ?></strong>
                                            <?php if ($ah['role'] !== ''): ?>
                                                <span class="holder-role-tag"><?= htmlspecialchars($ah['role']); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="check-hint">No account holders found for <?= htmlspecialchars($school_name); ?>.</div>
                        <?php endif; ?>
                    </div>

                    <label class="check-row">
                        <input type="checkbox" name="as_announcement" id="ev_as_ann" value="1">
                        <span>
                            <strong>Also send as School Announcement</strong>
                            <span class="check-hint">Publishes to school announcements for recipients within <?= htmlspecialchars($short_school); ?>.</span>
                        </span>
                    </label>

                    <div class="ann-aud-wrap" id="annAudWrap">
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="ev_ann_aud">Announcement Audience (This School Only)</label>
                            <select name="announcement_audience" id="ev_ann_aud">
                                <option value="all">Everyone in <?= htmlspecialchars($short_school); ?> (Teachers &amp; Students)</option>
                                <option value="teachers">Teachers in <?= htmlspecialchars($short_school); ?> Only</option>
                                <option value="students_parents">Students in <?= htmlspecialchars($short_school); ?></option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn" onclick="closeEventModal()">Cancel</button>
                <button type="submit" class="btn primary"><i class="fas fa-check"></i> Save Event</button>
            </div>
        </form>
    </div>
</div>

<!-- ACCOUNT HOLDER RECIPIENTS MODAL -->
<div class="modal-backdrop" id="holderViewerModal">
    <div class="modal-box" style="max-width:460px;">
        <div class="modal-head">
            <h2 id="holderViewerTitle">Shared Account Holders</h2>
            <button type="button" class="modal-close" onclick="closeHolderViewerModal()" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <div id="holderViewerSummary" style="font-size:13px;color:var(--text-muted);"></div>
            <div class="viewer-list" id="holderViewerList"></div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn primary sm" onclick="closeHolderViewerModal()">Close</button>
        </div>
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

    /* MODAL, ACCOUNT HOLDERS & ANNOUNCEMENT TOGGLE */
    const eventModal       = document.getElementById('eventModal');
    const shareHoldersChk  = document.getElementById('ev_share_holders');
    const holderPickerWrap = document.getElementById('holderPickerWrap');
    const holderAllChk     = document.getElementById('ev_holder_all');
    const holderIdChks     = Array.from(document.querySelectorAll('.holder-id-chk'));
    const selectAllBtn     = document.getElementById('selectAllHoldersBtn');
    const clearHoldersBtn  = document.getElementById('clearHoldersBtn');
    const asAnnChk         = document.getElementById('ev_as_ann');
    const annAudWrap       = document.getElementById('annAudWrap');

    function syncHolderPicker() {
        holderPickerWrap.classList.toggle('show', shareHoldersChk.checked);
        const anyIndividual = holderIdChks.some(c => c.checked);
        if (anyIndividual) {
            holderAllChk.checked = false;
        }
    }

    shareHoldersChk.addEventListener('change', function () {
        if (shareHoldersChk.checked && !holderIdChks.some(c => c.checked)) {
            holderAllChk.checked = true;
        }
        syncHolderPicker();
    });

    holderAllChk.addEventListener('change', function () {
        if (holderAllChk.checked) {
            holderIdChks.forEach(c => { c.checked = false; });
        }
    });

    holderIdChks.forEach(function (chk) {
        chk.addEventListener('change', function () {
            if (holderIdChks.some(c => c.checked)) {
                holderAllChk.checked = false;
            } else {
                holderAllChk.checked = true;
            }
        });
    });

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            shareHoldersChk.checked = true;
            holderAllChk.checked = false;
            holderIdChks.forEach(c => { c.checked = true; });
            syncHolderPicker();
        });
    }

    if (clearHoldersBtn) {
        clearHoldersBtn.addEventListener('click', function () {
            holderIdChks.forEach(c => { c.checked = false; });
            holderAllChk.checked = true;
        });
    }

    function syncAnnAudienceBox() {
        annAudWrap.classList.toggle('show', asAnnChk.checked);
    }
    asAnnChk.addEventListener('change', syncAnnAudienceBox);

    function openEventModal() {
        document.getElementById('eventModalTitle').textContent = 'New Event';
        document.getElementById('ev_id').value = '0';
        document.getElementById('ev_name').value = '';
        document.getElementById('ev_location').value = '';
        document.getElementById('ev_date').value = '<?= date('Y-m-d'); ?>';
        document.getElementById('ev_start').value = '09:00';
        document.getElementById('ev_end').value = '';
        document.getElementById('ev_notify').value = '0';
        document.getElementById('ev_desc').value = '';
        document.getElementById('ev_share_teachers').checked = true;
        shareHoldersChk.checked = false;
        holderAllChk.checked = true;
        holderIdChks.forEach(c => { c.checked = false; });
        syncHolderPicker();
        asAnnChk.checked = false;
        document.getElementById('ev_ann_aud').value = 'all';
        syncAnnAudienceBox();
        eventModal.classList.add('show');
    }

    function editEventModal(ev) {
        document.getElementById('eventModalTitle').textContent = 'Edit Event';
        document.getElementById('ev_id').value = ev.id;
        document.getElementById('ev_name').value = ev.event_name || '';
        document.getElementById('ev_location').value = ev.location || '';
        document.getElementById('ev_date').value = ev.event_date || '';
        document.getElementById('ev_start').value = (ev.start_time || '').slice(0, 5);
        document.getElementById('ev_end').value = ev.end_time ? ev.end_time.slice(0, 5) : '';
        document.getElementById('ev_notify').value = String(ev.notify_minutes ?? 0);
        document.getElementById('ev_desc').value = ev.description || '';
        document.getElementById('ev_share_teachers').checked = Number(ev.share_with_teachers ?? 1) === 1;

        const isSharedHolders = Number(ev.share_with_account_holders ?? 0) === 1;
        const ids = Array.isArray(ev.parsed_holder_ids) ? ev.parsed_holder_ids.map(Number) : [];
        shareHoldersChk.checked = isSharedHolders;
        holderIdChks.forEach(c => { c.checked = ids.includes(Number(c.value)); });
        holderAllChk.checked = ids.length === 0;
        syncHolderPicker();

        asAnnChk.checked = Number(ev.as_announcement ?? 0) === 1;
        document.getElementById('ev_ann_aud').value = ev.announcement_audience || 'all';
        syncAnnAudienceBox();
        eventModal.classList.add('show');
    }

    function closeEventModal() {
        eventModal.classList.remove('show');
    }

    eventModal.addEventListener('click', function (e) {
        if (e.target === eventModal) closeEventModal();
    });

    /* ACCOUNT HOLDER VIEWER MODAL */
    const holderViewerModal = document.getElementById('holderViewerModal');
    function openHolderViewerModal(eventName, viewers, isAll) {
        document.getElementById('holderViewerTitle').textContent = eventName || 'Account Holders';
        const sumEl = document.getElementById('holderViewerSummary');
        const listEl = document.getElementById('holderViewerList');
        listEl.innerHTML = '';

        if (isAll) {
            sumEl.textContent = 'Shared with all account holders (Matron, Patron, and others) in <?= htmlspecialchars($short_school, ENT_QUOTES); ?>:';
        } else {
            sumEl.textContent = 'Shared with ' + (viewers ? viewers.length : 0) + ' selected account holder(s):';
        }

        if (!viewers || viewers.length === 0) {
            listEl.innerHTML = '<div class="viewer-row"><span>No account holders listed for this school.</span></div>';
        } else {
            viewers.forEach(function (v) {
                const row = document.createElement('div');
                row.className = 'viewer-row';
                const nameSpan = document.createElement('strong');
                nameSpan.textContent = v.name || 'Account Holder';
                row.appendChild(nameSpan);
                if (v.role) {
                    const pill = document.createElement('span');
                    pill.className = 'role-pill';
                    pill.textContent = v.role;
                    row.appendChild(pill);
                }
                listEl.appendChild(row);
            });
        }
        holderViewerModal.classList.add('show');
    }

    function closeHolderViewerModal() {
        holderViewerModal.classList.remove('show');
    }

    holderViewerModal.addEventListener('click', function (e) {
        if (e.target === holderViewerModal) closeHolderViewerModal();
    });

    /* EVENT TIME NOTIFICATION WATCHER */
    (function () {
        const watchEvents = <?= json_encode($notify_watch_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const triggeredIds = new Set();
        const banner = document.getElementById('liveAlarmBanner');
        const titleEl = document.getElementById('alarmEventTitle');
        const metaEl = document.getElementById('alarmEventMeta');
        const dismissBtn = document.getElementById('dismissAlarmBtn');
        const notifyBtn = document.getElementById('enableNotifyBtn');

        if (notifyBtn && 'Notification' in window) {
            notifyBtn.addEventListener('click', function () {
                if (Notification.permission === 'default') {
                    Notification.requestPermission();
                } else if (Notification.permission === 'granted') {
                    new Notification('Educ Bridge Events', { body: 'Event notifications are enabled!' });
                }
            });
        }

        function playTone() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(660, ctx.currentTime);
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.35);
            } catch (e) {}
        }

        function parseEventStart(dateStr, timeStr) {
            const parts = dateStr.split('-').map(Number);
            const tParts = (timeStr || '00:00:00').split(':').map(Number);
            return new Date(parts[0], (parts[1] || 1) - 1, parts[2] || 1, tParts[0] || 0, tParts[1] || 0, tParts[2] || 0);
        }

        function checkNotifications() {
            const now = new Date();
            for (const ev of watchEvents) {
                const id = Number(ev.id);
                if (triggeredIds.has(id) || ev.notified_at) continue;

                const startDt = parseEventStart(ev.event_date, ev.start_time);
                const leadMs = (Number(ev.notify_minutes) || 0) * 60000;
                const triggerDt = new Date(startDt.getTime() - leadMs);

                if (now >= triggerDt && (now.getTime() - triggerDt.getTime()) < 86400000) {
                    triggeredIds.add(id);
                    ev.notified_at = new Date().toISOString();

                    const locTxt = ev.location ? (' · ' + ev.location) : '';
                    const timeTxt = (ev.start_time || '').slice(0, 5) + (ev.end_time ? (' – ' + ev.end_time.slice(0, 5)) : '');

                    titleEl.textContent = 'Event Reminder: ' + ev.event_name;
                    metaEl.textContent = ev.event_date + ' at ' + timeTxt + locTxt;
                    banner.classList.add('show');
                    playTone();

                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('Event: ' + ev.event_name, {
                            body: ev.event_date + ' · ' + timeTxt + locTxt
                        });
                    }

                    const fd = new URLSearchParams();
                    fd.append('action', 'mark_notified');
                    fd.append('event_id', String(id));
                    fetch('school-events.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: fd.toString()
                    }).catch(function () {});
                }
            }
        }

        dismissBtn.addEventListener('click', function () {
            banner.classList.remove('show');
        });

        checkNotifications();
        setInterval(checkNotifications, 15000);
    })();
</script>

</body>
</html>