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
$school_code  = $_SESSION['school_code']  ?? '';

$initials = "";
foreach (explode(" ", trim($school_admin)) as $part) {
    if ($part !== "") {
        $initials .= strtoupper($part[0]);
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === "") $initials = "S";
$short_school = mb_strimwidth($school_name, 0, 24, '…');

/* CSRF token */
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
function csrf_ok() {
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/
function fmt_mark($v) {
    if ($v === null || $v === '') return '-';
    $s = number_format((float) $v, 1, '.', '');
    return rtrim(rtrim($s, '0'), '.');
}
function rank_map(array $scores) {
    arsort($scores);
    $rank = []; $pos = 0; $prev = null; $i = 0;
    foreach ($scores as $sid => $sc) {
        $i++;
        if ($prev === null || abs($sc - $prev) > 0.0001) { $pos = $i; $prev = $sc; }
        $rank[$sid] = $pos;
    }
    return $rank;
}
function has_table($conn, $table) {
    try {
        $r = mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $table) . "'");
        return $r && mysqli_num_rows($r) > 0;
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}
/* TRUE when the given academic year was closed from academic-year.php */
function year_is_closed($conn, $school_id, $year) {
    try {
        $q = mysqli_prepare($conn, "SELECT status FROM academic_years WHERE school_id = ? AND year_name = ? LIMIT 1");
        mysqli_stmt_bind_param($q, "is", $school_id, $year);
        mysqli_stmt_execute($q);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
        mysqli_stmt_close($q);
        return $row && $row['status'] === 'closed';
    } catch (mysqli_sql_exception $e) {
        return false;
    }
}
function table_columns($conn, $table) {
    $cols = [];
    try {
        $r = mysqli_query($conn, "SHOW COLUMNS FROM `" . mysqli_real_escape_string($conn, $table) . "`");
        if ($r) while ($row = mysqli_fetch_assoc($r)) $cols[] = $row['Field'];
    } catch (mysqli_sql_exception $e) {}
    return $cols;
}
function resolve_sig_path($raw) {
    $raw = trim((string) $raw);
    if ($raw === '') return '';
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    if (is_file(__DIR__ . '/' . $clean)) return $clean;
    if (is_file(__DIR__ . '/uploads/signatures/' . basename($clean))) return 'uploads/signatures/' . basename($clean);
    return '';
}
function upload_signature_file(array $file, $prefix, &$err) {
    $err = '';
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $err = 'Please select a valid signature image.';
        return '';
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        $err = 'Signature image must be 2 MB or smaller.';
        return '';
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);

    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        $err = 'Only PNG, JPG, and WEBP images are allowed for signatures.';
        return '';
    }
    $dir = __DIR__ . '/uploads/signatures';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        $err = 'Could not create signature upload folder.';
        return '';
    }
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dest     = $dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $err = 'Failed to save uploaded signature.';
        return '';
    }
    return 'uploads/signatures/' . $filename;
}

/* Decision keys & labels */
$dec_labels = [
    'progress'       => 'Progress',
    'second_sitting' => '2nd Sitting',
    'repeat'         => 'Repeat',
    'suspended'      => 'Suspended',
];
$fail_options = [
    'repeat'         => 'Repeat',
    'suspended'      => 'Suspended',
    'second_sitting' => '2nd Sitting',
];

/*
|--------------------------------------------------------------------------
| TABLES (auto-create)
|--------------------------------------------------------------------------
*/
try {
    mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        setting_key VARCHAR(50) NOT NULL,
        setting_value VARCHAR(255) DEFAULT NULL,
        UNIQUE KEY uq_setting (school_id, setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS student_decisions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        student_id INT NOT NULL,
        academic_year VARCHAR(20) NOT NULL,
        decision VARCHAR(20) NOT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_decision (school_id, student_id, academic_year)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    /* Migrate old ENUM('promote','repeated','suspended') to VARCHAR with new keys */
    $col = mysqli_query($conn, "SHOW COLUMNS FROM student_decisions LIKE 'decision'");
    if ($col && ($cr = mysqli_fetch_assoc($col)) && stripos($cr['Type'], 'enum') === 0) {
        mysqli_query($conn, "ALTER TABLE student_decisions MODIFY decision VARCHAR(20) NOT NULL");
        mysqli_query($conn, "UPDATE student_decisions SET decision='progress' WHERE decision='promote'");
        mysqli_query($conn, "UPDATE student_decisions SET decision='repeat' WHERE decision='repeated'");
    }

    mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS announcements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        title VARCHAR(255) DEFAULT NULL,
        message TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_announcements_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (mysqli_sql_exception $e) {
    // Keep going even if table creation is restricted
}

/* Ensure subject_classes has per-component max columns (teacher page adds them too) */
function ensure_column($conn, $table, $column, $definition) {
    try {
        $check = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
        if ($check && mysqli_num_rows($check) === 0) {
            mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    } catch (mysqli_sql_exception $e) {
        // Ignore if table/column check fails
    }
}
ensure_column($conn, 'subject_classes', 'max_ast',       "DECIMAL(6,2) DEFAULT NULL AFTER max_marks");
ensure_column($conn, 'subject_classes', 'max_cat',       "DECIMAL(6,2) DEFAULT NULL AFTER max_ast");
ensure_column($conn, 'subject_classes', 'max_fat',       "DECIMAL(6,2) DEFAULT NULL AFTER max_cat");
ensure_column($conn, 'subject_classes', 'max_practical', "DECIMAL(6,2) DEFAULT NULL AFTER max_fat");

/*
|--------------------------------------------------------------------------
| SETTINGS
|--------------------------------------------------------------------------
*/
$allow_marks         = 1;
$allow_teacher_print = 1;
$allow_parent_print  = 0;
$current_year        = date('Y') . '-' . (date('Y') + 1);
$pass_mark           = 50.0;
$fail_action         = 'repeat';
$admin_signature_raw = '';

try {
    $r = mysqli_query($conn, "SELECT min_mark FROM report_decisions WHERE school_id = $school_id AND decision_text LIKE 'Promot%' ORDER BY id ASC LIMIT 1");
    if ($r && ($row = mysqli_fetch_assoc($r))) $pass_mark = (float) $row['min_mark'];
} catch (mysqli_sql_exception $e) {
    // Keep default pass_mark
}

$stmt = mysqli_prepare($conn, "SELECT setting_key, setting_value FROM school_settings WHERE school_id = ?");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $school_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        if ($row['setting_key'] === 'allow_marks_entry')      $allow_marks         = (int) $row['setting_value'];
        if ($row['setting_key'] === 'allow_teacher_print')    $allow_teacher_print = (int) $row['setting_value'];
        if ($row['setting_key'] === 'allow_parent_print')     $allow_parent_print  = (int) $row['setting_value'];
        if ($row['setting_key'] === 'current_academic_year')  $current_year        = $row['setting_value'];
        if ($row['setting_key'] === 'promotion_pass_mark')    $pass_mark           = (float) $row['setting_value'];
        if ($row['setting_key'] === 'fail_action' && isset($fail_options[$row['setting_value']])) $fail_action = $row['setting_value'];
        if ($row['setting_key'] === 'admin_signature')        $admin_signature_raw = (string) ($row['setting_value'] ?? '');
    }
    mysqli_stmt_close($stmt);
}

/*
|--------------------------------------------------------------------------
| POST: SAVE DECISION (AJAX)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_decision') {
    header('Content-Type: application/json');
    if (!csrf_ok()) { http_response_code(403); echo json_encode(['ok' => false]); exit; }

    $sid  = (int) ($_POST['student_id'] ?? 0);
    $year = trim($_POST['year'] ?? '');
    $dec  = trim($_POST['decision'] ?? '');

    /* A closed academic year is read-only */
    if (year_is_closed($conn, $school_id, $year)) { echo json_encode(['ok' => false, 'closed' => true]); exit; }

    if ($sid <= 0 || $year === '' || ($dec !== '' && !isset($dec_labels[$dec]))) {
        echo json_encode(['ok' => false]); exit;
    }

    $chk = mysqli_prepare($conn, "SELECT id FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    mysqli_stmt_bind_param($chk, "ii", $sid, $school_id);
    mysqli_stmt_execute($chk);
    $own = mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0;
    mysqli_stmt_close($chk);
    if (!$own) { echo json_encode(['ok' => false]); exit; }

    if ($dec === '') {
        $q = mysqli_prepare($conn, "DELETE FROM student_decisions WHERE school_id = ? AND student_id = ? AND academic_year = ?");
        mysqli_stmt_bind_param($q, "iis", $school_id, $sid, $year);
    } else {
        $q = mysqli_prepare($conn, "INSERT INTO student_decisions (school_id, student_id, academic_year, decision) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE decision = VALUES(decision)");
        mysqli_stmt_bind_param($q, "iiss", $school_id, $sid, $year, $dec);
    }
    $ok = mysqli_stmt_execute($q);
    mysqli_stmt_close($q);
    echo json_encode(['ok' => (bool) $ok]);
    exit;
}

/*
|--------------------------------------------------------------------------
| POST: SAVE SETTINGS (including School Admin Signature)
|--------------------------------------------------------------------------
*/
$message = "";
$message_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    if (!csrf_ok()) {
        $message = "Session expired. Please reload the page and try again."; $message_type = "error";
    } else {
        /* The academic year can only be changed from academic-year.php (close year & start new) */
        $year_in = $current_year;
        $pm = max(0, min(100, (float) ($_POST['pass_mark'] ?? $pass_mark)));
        $fa = $_POST['fail_action'] ?? $fail_action;
        if (!isset($fail_options[$fa])) $fa = 'repeat';

        $new_admin_sig = $admin_signature_raw;
        $sig_err = '';
        if (!empty($_POST['remove_admin_signature'])) {
            $oldRel = resolve_sig_path($admin_signature_raw);
            if ($oldRel !== '' && is_file(__DIR__ . '/' . $oldRel)) @unlink(__DIR__ . '/' . $oldRel);
            $new_admin_sig = '';
        } elseif (!empty($_FILES['admin_signature']['name'])) {
            $uploaded = upload_signature_file($_FILES['admin_signature'], 'admin_' . $school_id, $sig_err);
            if ($sig_err !== '') {
                $message = $sig_err;
                $message_type = "error";
            } elseif ($uploaded !== '') {
                $oldRel = resolve_sig_path($admin_signature_raw);
                if ($oldRel !== '' && is_file(__DIR__ . '/' . $oldRel) && realpath(__DIR__ . '/' . $oldRel) !== realpath(__DIR__ . '/' . $uploaded)) {
                    @unlink(__DIR__ . '/' . $oldRel);
                }
                $new_admin_sig = $uploaded;
            }
        }

        if ($message_type !== "error") {
            $settings = [
                'allow_marks_entry'     => isset($_POST['allow_marks']) ? '1' : '0',
                'allow_teacher_print'   => isset($_POST['allow_teacher_print']) ? '1' : '0',
                'allow_parent_print'    => isset($_POST['allow_parent_print']) ? '1' : '0',
                'current_academic_year' => $year_in,
                'promotion_pass_mark'   => (string) $pm,
                'fail_action'           => $fa,
                'admin_signature'       => $new_admin_sig,
            ];
            foreach ($settings as $k => $v) {
                $upd = mysqli_prepare($conn, "INSERT INTO school_settings (school_id, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                mysqli_stmt_bind_param($upd, "iss", $school_id, $k, $v);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            }
            $message = "Settings updated successfully."; $message_type = "success";
            $allow_marks         = (int) $settings['allow_marks_entry'];
            $allow_teacher_print = (int) $settings['allow_teacher_print'];
            $allow_parent_print  = (int) $settings['allow_parent_print'];
            $current_year        = $year_in;
            $pass_mark           = $pm;
            $fail_action         = $fa;
            $admin_signature_raw = $new_admin_sig;
        }
    }
}

$admin_signature_url = resolve_sig_path($admin_signature_raw);

/*
|--------------------------------------------------------------------------
| SCHOOL INFO
|--------------------------------------------------------------------------
*/
$school_info = ['district' => '', 'province' => '', 'email' => '', 'phone' => '', 'admin_name' => $school_admin];
$q = mysqli_prepare($conn, "SELECT district, province, email, phone, admin_name FROM schools WHERE id = ? LIMIT 1");
if ($q) {
    mysqli_stmt_bind_param($q, "i", $school_id);
    mysqli_stmt_execute($q);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    if ($row) $school_info = array_merge($school_info, array_filter($row, fn($v) => $v !== null && $v !== ''));
    mysqli_stmt_close($q);
}

/*
|--------------------------------------------------------------------------
| SIDEBAR COUNTERS
|--------------------------------------------------------------------------
*/
$students_count = 0; $teachers_count = 0; $announce_count = 0;
try {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM students WHERE school_id = $school_id");
    if ($r && ($row = mysqli_fetch_assoc($r))) $students_count = (int) $row['c'];

    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM teachers WHERE school_id = $school_id");
    if ($r && ($row = mysqli_fetch_assoc($r))) $teachers_count = (int) $row['c'];

    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM announcements WHERE school_id = $school_id");
    if ($r && ($row = mysqli_fetch_assoc($r))) $announce_count = (int) $row['c'];
} catch (mysqli_sql_exception $e) {
    // Keep default counter values if a table is missing
}

/*
|--------------------------------------------------------------------------
| FILTER DATA
|--------------------------------------------------------------------------
*/
$classes = [];
$classCols = table_columns($conn, 'classes');
$hasClassTeacherCol = in_array('teacher_id', $classCols, true);
$classSelectSql = $hasClassTeacherCol
    ? "SELECT id, class_name, level, section, teacher_id FROM classes WHERE school_id = ? AND status = 'active' ORDER BY level, class_name"
    : "SELECT id, class_name, level, section FROM classes WHERE school_id = ? AND status = 'active' ORDER BY level, class_name";

$c_stmt = mysqli_prepare($conn, $classSelectSql);
mysqli_stmt_bind_param($c_stmt, "i", $school_id);
mysqli_stmt_execute($c_stmt);
$c_res = mysqli_stmt_get_result($c_stmt);
while ($row = mysqli_fetch_assoc($c_res)) $classes[] = $row;
mysqli_stmt_close($c_stmt);

$mark_years = [];
$r = mysqli_query($conn, "SELECT DISTINCT academic_year FROM marks WHERE school_id = $school_id AND academic_year IS NOT NULL AND academic_year <> '' ORDER BY academic_year DESC");
if ($r) while ($row = mysqli_fetch_assoc($r)) $mark_years[] = $row['academic_year'];

$print_class_id = (int) ($_GET['print_class'] ?? 0);
$search_q       = trim($_GET['search_q'] ?? '');
$print_year     = trim($_GET['print_year'] ?? '');
/* Default view = the academic year the school is currently in */
if ($print_year === '') $print_year = $current_year;
$year_is_closed = year_is_closed($conn, $school_id, $print_year);

$years = array_values(array_unique(array_merge($mark_years, [$current_year, $print_year])));
rsort($years);

/* PERIOD: single term, two terms, all terms, or the annual report */
$period_options = [
    '1'      => 'Term 1',
    '2'      => 'Term 2',
    '3'      => 'Term 3',
    '1,2'    => 'Terms 1 + 2',
    '1,3'    => 'Terms 1 + 3',
    '2,3'    => 'Terms 2 + 3',
    '1,2,3'  => 'All terms (1 + 2 + 3)',
    'annual' => 'Annual report (all terms + annual total + decision)',
];
$print_period = trim($_GET['print_period'] ?? 'annual');
if (!isset($period_options[$print_period])) $print_period = 'annual';
$is_annual  = ($print_period === 'annual');
$term_list  = $is_annual ? [1, 2, 3] : array_map('intval', explode(',', $print_period));
$multi_term = count($term_list) > 1;

/* Number of terms used for annual/multi-term MAX calculation (e.g., 3 terms for full year) */
$annual_terms_count = $is_annual ? 3 : count($term_list);

/*
|--------------------------------------------------------------------------
| LOAD CLASS DATA  (with per-module maxes) & CLASS TEACHER SIGNATURE
|--------------------------------------------------------------------------
*/
$students_data = [];
$subjects      = [];
$class_row     = null;
$teacher_signature_url = '';

if ($print_class_id > 0) {
    foreach ($classes as $c) if ((int) $c['id'] === $print_class_id) { $class_row = $c; break; }

    /* Lookup teacher signature where teacher signatures are stored */
    $teacher_id = (int) ($class_row['teacher_id'] ?? 0);
    if ($teacher_id > 0 && has_table($conn, 'teachers')) {
        $tCols = table_columns($conn, 'teachers');
        $sigCol = '';
        foreach (['signature', 'signature_path', 'teacher_signature', 'sig_path'] as $cand) {
            if (in_array($cand, $tCols, true)) { $sigCol = $cand; break; }
        }
        if ($sigCol !== '') {
            $tStmt = mysqli_prepare($conn, "SELECT `$sigCol` AS sig_val FROM teachers WHERE id = ? AND school_id = ? LIMIT 1");
            if ($tStmt) {
                mysqli_stmt_bind_param($tStmt, "ii", $teacher_id, $school_id);
                mysqli_stmt_execute($tStmt);
                $tRow = mysqli_fetch_assoc(mysqli_stmt_get_result($tStmt));
                mysqli_stmt_close($tStmt);
                $teacher_signature_url = resolve_sig_path($tRow['sig_val'] ?? '');
            }
        }
    }
    if ($teacher_signature_url === '' && has_table($conn, 'teacher_signatures')) {
        $tsCols = table_columns($conn, 'teacher_signatures');
        $tsSigCol = in_array('signature_path', $tsCols, true) ? 'signature_path' : (in_array('signature', $tsCols, true) ? 'signature' : '');
        if ($tsSigCol !== '') {
            if ($teacher_id > 0 && in_array('teacher_id', $tsCols, true)) {
                $tsStmt = mysqli_prepare($conn, "SELECT `$tsSigCol` AS sig_val FROM teacher_signatures WHERE school_id = ? AND teacher_id = ? ORDER BY id DESC LIMIT 1");
                if ($tsStmt) {
                    mysqli_stmt_bind_param($tsStmt, "ii", $school_id, $teacher_id);
                    mysqli_stmt_execute($tsStmt);
                    $tsRow = mysqli_fetch_assoc(mysqli_stmt_get_result($tsStmt));
                    mysqli_stmt_close($tsStmt);
                    $teacher_signature_url = resolve_sig_path($tsRow['sig_val'] ?? '');
                }
            }
            if ($teacher_signature_url === '' && in_array('class_id', $tsCols, true)) {
                $tsStmt = mysqli_prepare($conn, "SELECT `$tsSigCol` AS sig_val FROM teacher_signatures WHERE school_id = ? AND class_id = ? ORDER BY id DESC LIMIT 1");
                if ($tsStmt) {
                    mysqli_stmt_bind_param($tsStmt, "ii", $school_id, $print_class_id);
                    mysqli_stmt_execute($tsStmt);
                    $tsRow = mysqli_fetch_assoc(mysqli_stmt_get_result($tsStmt));
                    mysqli_stmt_close($tsStmt);
                    $teacher_signature_url = resolve_sig_path($tsRow['sig_val'] ?? '');
                }
            }
        }
    }

    /* Students
       - current academic year  : students who are in the class now
       - closed academic year   : students who were in the class that year
                                  (they may have been promoted to another class since) */
    if ($year_is_closed) {
        $s_stmt = mysqli_prepare($conn, "
            SELECT id, first_name, last_name, student_code, avatar
            FROM students
            WHERE school_id = ?
              AND ( id IN (SELECT student_id FROM marks WHERE school_id = ? AND class_id = ? AND academic_year = ?)
                 OR id IN (SELECT student_id FROM student_promotions WHERE school_id = ? AND from_class_id = ? AND academic_year = ?) )
            ORDER BY first_name ASC, last_name ASC");
        mysqli_stmt_bind_param($s_stmt, "iiisiis", $school_id, $school_id, $print_class_id, $print_year, $school_id, $print_class_id, $print_year);
    } else {
        $s_stmt = mysqli_prepare($conn, "SELECT id, first_name, last_name, student_code, avatar FROM students WHERE school_id = ? AND class_id = ? ORDER BY first_name ASC, last_name ASC");
        mysqli_stmt_bind_param($s_stmt, "ii", $school_id, $print_class_id);
    }
    mysqli_stmt_execute($s_stmt);
    $s_res = mysqli_stmt_get_result($s_stmt);
    while ($row = mysqli_fetch_assoc($s_res)) {
        $students_data[(int) $row['id']] = [
            'name'   => trim($row['first_name'] . ' ' . $row['last_name']),
            'code'   => $row['student_code'] ?: 'N/A',
            'avatar' => $row['avatar'] ?: '',
            'marks'  => [],
        ];
    }
    mysqli_stmt_close($s_stmt);

    /* Subjects with per-module maxes from subject_classes */
    $sub_stmt = mysqli_prepare($conn, "
        SELECT s.id, s.subject_name,
               COALESCE(NULLIF(sc.max_marks,0), NULLIF(s.max_marks,0), 100) AS max_marks,
               sc.max_ast, sc.max_cat, sc.max_fat, sc.max_practical
        FROM subject_classes sc
        JOIN subjects s ON s.id = sc.subject_id
        WHERE sc.school_id = ? AND sc.class_id = ?
    ");
    mysqli_stmt_bind_param($sub_stmt, "ii", $school_id, $print_class_id);
    mysqli_stmt_execute($sub_stmt);
    $sub_res = mysqli_stmt_get_result($sub_stmt);
    while ($row = mysqli_fetch_assoc($sub_res)) $subjects[(int) $row['id']] = $row;
    mysqli_stmt_close($sub_stmt);

    /* Any subject that already has marks but is not in subject_classes */
    $sub_stmt = mysqli_prepare($conn, "
        SELECT DISTINCT s.id, s.subject_name, COALESCE(NULLIF(s.max_marks,0), 100) AS max_marks,
               0 AS max_ast, 0 AS max_cat, 0 AS max_fat, 0 AS max_practical
        FROM marks m JOIN subjects s ON s.id = m.subject_id
        WHERE m.school_id = ? AND m.class_id = ? AND m.academic_year = ?
    ");
    mysqli_stmt_bind_param($sub_stmt, "iis", $school_id, $print_class_id, $print_year);
    mysqli_stmt_execute($sub_stmt);
    $sub_res = mysqli_stmt_get_result($sub_stmt);
    while ($row = mysqli_fetch_assoc($sub_res)) {
        if (!isset($subjects[(int) $row['id']])) $subjects[(int) $row['id']] = $row;
    }
    mysqli_stmt_close($sub_stmt);

    /* Sort and normalise per-module maxes */
    uasort($subjects, fn($a, $b) => strcasecmp($a['subject_name'], $b['subject_name']));
    foreach ($subjects as $id => $row) {
        $mx = (float) $row['max_marks'];

        $has_components =
               ($row['max_ast']       !== null && $row['max_ast']       !== '')
            || ($row['max_cat']       !== null && $row['max_cat']       !== '')
            || ($row['max_fat']       !== null && $row['max_fat']       !== '')
            || ($row['max_practical'] !== null && $row['max_practical'] !== '');

        if ($has_components) {
            $ast  = (float) ($row['max_ast']       ?? 0);
            $cat  = (float) ($row['max_cat']       ?? 0);
            $fat  = (float) ($row['max_fat']       ?? 0);
            $prac = (float) ($row['max_practical'] ?? 0);
            $tot  = $ast + $cat + $fat + $prac;
        } else {
            /* Legacy fallback: proportional 20/30/50 split */
            $ast  = (float) round($mx * 0.20);
            $cat  = (float) round($mx * 0.30);
            $fat  = $mx - $ast - $cat;
            $prac = 0.0;
            $tot  = $mx;
        }

        $subjects[$id] = [
            'name'          => $row['subject_name'],
            'max'           => $tot,
            'max_ast'       => $ast,
            'max_cat'       => $cat,
            'max_fat'       => $fat,
            'max_practical' => $prac,
        ];
    }

    /* Marks */
    if (!empty($students_data) && !empty($subjects)) {
        $m_stmt = mysqli_prepare($conn, "SELECT student_id, subject_id, term, ast, cat, fat, practical FROM marks WHERE school_id = ? AND class_id = ? AND academic_year = ?");
        mysqli_stmt_bind_param($m_stmt, "iis", $school_id, $print_class_id, $print_year);
        mysqli_stmt_execute($m_stmt);
        $m_res = mysqli_stmt_get_result($m_stmt);
        while ($row = mysqli_fetch_assoc($m_res)) {
            $sid = (int) $row['student_id'];
            if (isset($students_data[$sid])) {
                $students_data[$sid]['marks'][(int) $row['subject_id']][(int) $row['term']] = $row;
            }
        }
        mysqli_stmt_close($m_stmt);
    }
}

/* Saved decisions (legacy keys mapped to new ones) */
$saved_decisions = [];
$legacy_map = ['promote' => 'progress', 'repeated' => 'repeat'];
$q = mysqli_prepare($conn, "SELECT student_id, decision FROM student_decisions WHERE school_id = ? AND academic_year = ?");
if ($q) {
    mysqli_stmt_bind_param($q, "is", $school_id, $print_year);
    mysqli_stmt_execute($q);
    $res = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($res)) {
        $d = $legacy_map[$row['decision']] ?? $row['decision'];
        if (isset($dec_labels[$d])) $saved_decisions[(int) $row['student_id']] = $d;
    }
    mysqli_stmt_close($q);
}

/*
|--------------------------------------------------------------------------
| CALCULATIONS
|--------------------------------------------------------------------------
*/
$calc = []; $rank_t = [1 => [], 2 => [], 3 => []]; $rank_a = [];
$term_max = 0; $sum_ast = 0; $sum_cat = 0; $sum_fat = 0; $sum_practical = 0;
$term_has_any = [1 => false, 2 => false, 3 => false];
$class_terms_with_data = 0;
$class_size = count($students_data);

if (!empty($students_data) && !empty($subjects)) {
    foreach ($subjects as $s) {
        $term_max      += $s['max'];
        $sum_ast       += $s['max_ast'];
        $sum_cat       += $s['max_cat'];
        $sum_fat       += $s['max_fat'];
        $sum_practical += $s['max_practical'];
    }

    $annual_grand_max = $term_max * $annual_terms_count;

    foreach ($students_data as $sid => $st) {
        $c = [
            'terms'        => [],
            'sub'          => [],
            'n_terms'      => 0,
            'annual_total' => 0.0,
            'annual_max'   => $annual_grand_max,
            'annual_pct'   => null,
        ];
        foreach ([1, 2, 3] as $t) {
            $tot = 0.0;
            foreach ($subjects as $sub_id => $sub) {
                $m = $st['marks'][$sub_id][$t] ?? null;
                $v = $m ? ((float) $m['ast'] + (float) $m['cat'] + (float) $m['fat'] + (float) $m['practical']) : null;
                $c['sub'][$sub_id][$t] = $v;
                if ($v !== null) $tot += $v;
            }
            $has = $tot > 0;
            $c['terms'][$t] = [
                'has'   => $has,
                'total' => $tot,
                'pct'   => ($has && $term_max > 0) ? ($tot / $term_max) * 100 : null,
            ];
            if ($has) { $c['n_terms']++; $term_has_any[$t] = true; }
        }
        foreach ($term_list as $t) {
            if (!empty($c['terms'][$t]['has'])) {
                $c['annual_total'] += $c['terms'][$t]['total'];
            }
        }
        if ($c['n_terms'] > 0 && $c['annual_max'] > 0) {
            $c['annual_pct'] = ($c['annual_total'] / $c['annual_max']) * 100;
        }
        $calc[$sid] = $c;
    }

    foreach ($term_has_any as $has) if ($has) $class_terms_with_data++;

    foreach ([1, 2, 3] as $t) {
        if (!$term_has_any[$t]) { $rank_t[$t] = []; continue; }
        $scores = [];
        foreach ($calc as $sid => $c) $scores[$sid] = $c['terms'][$t]['has'] ? $c['terms'][$t]['total'] : 0.0;
        $rank_t[$t] = rank_map($scores);
    }

    if ($class_terms_with_data > 0) {
        $scores = [];
        foreach ($calc as $sid => $c) $scores[$sid] = $c['annual_pct'] ?? 0.0;
        $rank_a = rank_map($scores);
    }
}

/* Visible filter */
$visible = $students_data;
if ($search_q !== '') {
    $visible = array_filter($students_data, function ($st) use ($search_q) {
        return stripos($st['name'], $search_q) !== false || stripos($st['code'], $search_q) !== false;
    });
}

/* Arrange reports by position: single term -> that term's position; otherwise -> annual position */
$rank_order = $multi_term ? $rank_a : ($rank_t[$term_list[0]] ?? []);
if (!empty($visible) && !empty($rank_order)) {
    uksort($visible, function ($a, $b) use ($rank_order, $visible) {
        $ra = $rank_order[$a] ?? PHP_INT_MAX;
        $rb = $rank_order[$b] ?? PHP_INT_MAX;
        if ($ra !== $rb) return $ra <=> $rb;
        return strcasecmp($visible[$a]['name'], $visible[$b]['name']);
    });
}

$selected_terms_have_data = false;
foreach ($term_list as $t) if ($term_has_any[$t]) $selected_terms_have_data = true;

$level_labels = ['Nursery' => 'Nursery', 'Primary' => 'Primary', 'O_Level' => 'Ordinary Level', 'A_Level' => 'Advanced Level'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Report | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">

    <script>
        (function () {
            try {
                document.documentElement.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light');
            } catch (e) {}
        })();
    </script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe;
            --success:#10b981; --success-light:rgba(16,185,129,.12);
            --danger:#ef4444;  --danger-light:rgba(239,68,68,.12);
            --warning:#f59e0b;

            --bg-body:#ffffff; --bg-card:#ffffff; --bg-alt:#f8fafc;
            --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b;
            --border-color:#e2e8f0;

            --shadow-sm:0 1px 3px rgba(15,23,42,.06);
            --shadow-md:0 4px 16px rgba(15,23,42,.07);
            --shadow-lg:0 20px 45px rgba(15,23,42,.10);
            --transition:all .28s cubic-bezier(.4,0,.2,1);

            --sb-w:272px; --sb-w-collapsed:84px;
        }
        [data-theme="dark"] {
            --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f;
            --success:#34d399; --success-light:rgba(16,185,129,.15);
            --danger:#f87171;  --danger-light:rgba(239,68,68,.15);
            --warning:#fbbf24;

            --bg-body:#0b1120; --bg-card:#1e293b; --bg-alt:#16202f;
            --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-muted:#94a3b8;
            --border-color:#334155;
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family:'Inter',system-ui,sans-serif;
            background:var(--bg-body);
            color:var(--text-primary);
            transition:background .4s,color .4s;
            overflow-x:hidden;
            -webkit-font-smoothing:antialiased;
        }
        .layout { display:flex; min-height:100vh; }

        /* SIDEBAR (dark by default) */
        .sidebar {
            width:var(--sb-w);
            position:fixed; top:0; left:0; height:100vh;
            display:flex; flex-direction:column;
            z-index:120;
            background:
                radial-gradient(900px 400px at -20% 0%, rgba(37,99,235,.30), transparent 60%),
                linear-gradient(180deg,#0b1324 0%, #101c33 45%, #0b1324 100%);
            border-right:1px solid rgba(148,163,184,.14);
            box-shadow:4px 0 30px rgba(2,6,23,.28);
            transition:width .28s cubic-bezier(.4,0,.2,1), transform .3s ease, background .4s;
            color:#cbd5e1; overflow:hidden;
        }
        .sidebar-header { display:flex; align-items:center; gap:12px; padding:20px 20px 18px; border-bottom:1px solid rgba(148,163,184,.14); flex-shrink:0; }
        .sidebar-logo { width:44px; height:44px; flex-shrink:0; border-radius:14px; background:linear-gradient(135deg,#2563eb,#7c3aed); display:flex; align-items:center; justify-content:center; box-shadow:0 8px 22px rgba(37,99,235,.42); overflow:hidden; }
        .sidebar-logo img { width:100%; height:100%; object-fit:cover; }
        .sidebar-brand { min-width:0; }
        .sidebar-brand .brand-name { font-family:'Poppins',sans-serif; font-size:17px; font-weight:700; color:#f8fafc; line-height:1.15; white-space:nowrap; }
        .sidebar-brand .brand-name span { color:#60a5fa; }
        .sidebar-brand .brand-sub { display:block; font-size:10.5px; font-weight:600; color:#7d8fa9; text-transform:uppercase; letter-spacing:.6px; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:160px; }

        .sidebar-nav { flex:1; padding:14px 12px 20px; overflow-y:auto; overflow-x:hidden; scrollbar-width:thin; scrollbar-color:rgba(148,163,184,.3) transparent; }
        .sidebar-nav::-webkit-scrollbar { width:6px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background:rgba(148,163,184,.28); border-radius:8px; }
        .nav-section-title { font-size:10px; font-weight:800; letter-spacing:1.1px; text-transform:uppercase; color:#5b7292; padding:16px 12px 8px; white-space:nowrap; }
        .nav-section-title:first-child { padding-top:4px; }
        .nav-item { position:relative; display:flex; align-items:center; gap:12px; padding:11px 13px; margin-bottom:3px; border-radius:11px; color:#a9b8ce; text-decoration:none; font-size:13.8px; font-weight:500; white-space:nowrap; transition:var(--transition); }
        .nav-item i.nav-icon { width:20px; min-width:20px; text-align:center; font-size:15px; color:#7389a8; transition:var(--transition); }
        .nav-item .nav-label { flex:1; overflow:hidden; text-overflow:ellipsis; }
        .nav-item:hover { background:rgba(148,163,184,.10); color:#f1f5f9; }
        .nav-item:hover i.nav-icon { color:#93c5fd; }
        .nav-item.active { background:linear-gradient(90deg, rgba(37,99,235,.28), rgba(37,99,235,.10)); color:#ffffff; font-weight:600; box-shadow:inset 0 0 0 1px rgba(96,165,250,.22); }
        .nav-item.active::before { content:''; position:absolute; left:-12px; top:50%; transform:translateY(-50%); width:4px; height:22px; border-radius:0 4px 4px 0; background:linear-gradient(180deg,#60a5fa,#2563eb); box-shadow:0 0 12px rgba(96,165,250,.75); }
        .nav-item.active i.nav-icon { color:#93c5fd; }
        .nav-badge { font-size:10.5px; font-weight:800; padding:2px 7px; border-radius:20px; background:rgba(96,165,250,.20); color:#bfdbfe; border:1px solid rgba(96,165,250,.30); line-height:1.4; }
        .nav-item.active .nav-badge { background:#2563eb; color:#fff; border-color:#3b82f6; }

        .sidebar-profile { display:flex; align-items:center; gap:11px; padding:14px 16px; border-top:1px solid rgba(148,163,184,.14); background:rgba(2,6,23,.35); flex-shrink:0; }
        .sidebar-avatar { width:40px; height:40px; flex-shrink:0; border-radius:12px; background:linear-gradient(135deg,#3b82f6,#8b5cf6); display:flex; align-items:center; justify-content:center; font-size:14px; font-weight:800; color:#fff; box-shadow:0 6px 16px rgba(59,130,246,.38); }
        .sidebar-profile-info { flex:1; min-width:0; }
        .sidebar-profile-info .p-name { font-size:13px; font-weight:600; color:#e2e8f0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-profile-info .p-role { font-size:11px; color:#7d8fa9; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:1px; }
        .sidebar-logout { width:34px; height:34px; flex-shrink:0; border-radius:9px; display:flex; align-items:center; justify-content:center; color:#f87171; background:rgba(239,68,68,.14); border:1px solid rgba(239,68,68,.22); font-size:13px; text-decoration:none; transition:var(--transition); }
        .sidebar-logout:hover { background:#ef4444; color:#fff; border-color:#ef4444; }

        /* SIDEBAR in WHITE (light) theme */
        [data-theme="light"] .sidebar { background:#ffffff; border-right:1px solid #e2e8f0; box-shadow:4px 0 24px rgba(15,23,42,.06); color:#475569; }
        [data-theme="light"] .sidebar-header { border-bottom-color:#e2e8f0; }
        [data-theme="light"] .sidebar-brand .brand-name { color:#0f172a; }
        [data-theme="light"] .sidebar-brand .brand-name span { color:#2563eb; }
        [data-theme="light"] .sidebar-brand .brand-sub { color:#64748b; }
        [data-theme="light"] .nav-section-title { color:#94a3b8; }
        [data-theme="light"] .nav-item { color:#475569; }
        [data-theme="light"] .nav-item i.nav-icon { color:#64748b; }
        [data-theme="light"] .nav-item:hover { background:#f1f5f9; color:#0f172a; }
        [data-theme="light"] .nav-item:hover i.nav-icon { color:#2563eb; }
        [data-theme="light"] .nav-item.active { background:linear-gradient(90deg, rgba(37,99,235,.14), rgba(37,99,235,.05)); color:#1d4ed8; box-shadow:inset 0 0 0 1px rgba(37,99,235,.20); }
        [data-theme="light"] .nav-item.active i.nav-icon { color:#2563eb; }
        [data-theme="light"] .nav-item.active::before { box-shadow:0 0 10px rgba(37,99,235,.45); }
        [data-theme="light"] .nav-badge { background:#dbeafe; color:#1d4ed8; border-color:rgba(37,99,235,.25); }
        [data-theme="light"] .nav-item.active .nav-badge { background:#2563eb; color:#fff; border-color:#2563eb; }
        [data-theme="light"] .sidebar-nav { scrollbar-color:rgba(100,116,139,.35) transparent; }
        [data-theme="light"] .sidebar-nav::-webkit-scrollbar-thumb { background:rgba(100,116,139,.3); }
        [data-theme="light"] .sidebar-profile { border-top-color:#e2e8f0; background:#f8fafc; }
        [data-theme="light"] .sidebar-profile-info .p-name { color:#0f172a; }
        [data-theme="light"] .sidebar-profile-info .p-role { color:#64748b; }

        /* MAIN */
        .main { flex:1; margin-left:var(--sb-w); min-height:100vh; display:flex; flex-direction:column; transition:margin-left .28s cubic-bezier(.4,0,.2,1); }
        .topbar { position:sticky; top:0; z-index:60; display:flex; align-items:center; justify-content:space-between; gap:14px; padding:13px 26px; background:var(--bg-card); border-bottom:1px solid var(--border-color); box-shadow:var(--shadow-sm); transition:background .4s,border-color .4s; }
        .topbar-left { display:flex; align-items:center; gap:13px; min-width:0; }
        .icon-btn { width:40px; height:40px; flex-shrink:0; border-radius:11px; border:1.5px solid var(--border-color); background:var(--bg-alt); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); }
        .icon-btn:hover { border-color:var(--primary); color:var(--primary); background:var(--primary-light); }
        .page-title { font-family:'Poppins',sans-serif; font-size:19px; font-weight:700; line-height:1.2; }
        .page-subtitle { font-size:11.5px; color:var(--text-muted); font-weight:500; margin-top:1px; }
        .topbar-actions { display:flex; align-items:center; gap:10px; }
        .topbar-avatar { width:40px; height:40px; border-radius:12px; background:linear-gradient(135deg,#3b82f6,#8b5cf6); display:flex; align-items:center; justify-content:center; color:#fff; font-size:13.5px; font-weight:800; box-shadow:0 6px 16px rgba(59,130,246,.32); }
        .content { padding:26px; flex:1; }
        .overlay { display:none; position:fixed; inset:0; background:rgba(2,6,23,.55); backdrop-filter:blur(3px); z-index:110; }
        .overlay.show { display:block; }

        /* CARDS */
        .section-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; padding:22px; margin-bottom:22px; box-shadow:var(--shadow-md); transition:background .4s,border-color .4s; }
        .section-card-header { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:18px; }
        .section-card-header h3 { font-family:'Poppins',sans-serif; font-size:17px; font-weight:700; display:flex; align-items:center; gap:10px; }
        .section-card-header h3 i { width:32px; height:32px; border-radius:9px; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-size:14px; }

        /* CURRENT ACADEMIC YEAR BANNER */
        .year-banner { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; padding:20px 24px; border-radius:16px; margin-bottom:22px; color:#fff; background:linear-gradient(135deg,#2563eb,#7c3aed); box-shadow:0 12px 36px rgba(37,99,235,.25); }
        .year-banner .yb-lbl { font-size:11.5px; font-weight:700; letter-spacing:.8px; text-transform:uppercase; opacity:.85; }
        .year-banner .yb-year { font-family:'Poppins',sans-serif; font-size:28px; font-weight:700; line-height:1.15; }
        .year-banner .yb-pill { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; margin-left:10px; border-radius:50px; font-size:11.5px; font-weight:700; vertical-align:middle; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.35); }
        .year-banner .yb-view { margin-top:6px; font-size:12.5px; font-weight:600; opacity:.95; }
        .year-banner .btn { background:rgba(255,255,255,.16); color:#fff; border-color:rgba(255,255,255,.4); }
        .year-banner .btn:hover { background:#fff; color:#1d4ed8; }

        .form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:18px; margin-bottom:18px; }
        .form-group label { display:block; font-size:12.5px; font-weight:600; margin-bottom:7px; color:var(--text-secondary); }
        .form-group input, .form-group select { width:100%; padding:11px 14px; border:1.5px solid var(--border-color); border-radius:10px; background:var(--bg-alt); color:var(--text-primary); font-family:inherit; font-size:13.5px; outline:none; transition:var(--transition); }
        .form-group input:focus, .form-group select:focus { border-color:var(--primary); background:var(--bg-card); box-shadow:0 0 0 3px rgba(37,99,235,.12); }
        .form-group input[readonly] { opacity:.75; cursor:not-allowed; }
        .form-hint { font-size:11px; color:var(--text-muted); margin-top:6px; line-height:1.45; }
        .form-hint a { color:var(--primary); font-weight:600; text-decoration:none; }

        .sig-box { padding:10px 12px; border:1.5px dashed var(--border-color); border-radius:10px; background:var(--bg-alt); }
        .sig-preview-wrap { background:#fff; border:1px solid #cbd5e1; border-radius:6px; height:48px; display:flex; align-items:center; justify-content:center; padding:4px 8px; margin-bottom:8px; }
        .sig-preview-wrap img { max-height:100%; max-width:100%; object-fit:contain; }
        .sig-empty { font-size:11.5px; color:#64748b; }

        .switch-row { display:flex; align-items:center; gap:12px; padding:10px 14px; background:var(--bg-alt); border:1.5px solid var(--border-color); border-radius:10px; cursor:pointer; user-select:none; transition:var(--transition); }
        .switch-row.on { border-color:var(--primary); background:var(--primary-light); }
        .switch-row .sw { position:relative; width:40px; height:22px; flex-shrink:0; border-radius:50px; background:var(--border-color); transition:var(--transition); }
        .switch-row .sw::after { content:''; position:absolute; top:2px; left:2px; width:18px; height:18px; border-radius:50%; background:#fff; box-shadow:0 1px 3px rgba(0,0,0,.25); transition:var(--transition); }
        .switch-row.on .sw { background:var(--primary); }
        .switch-row.on .sw::after { transform:translateX(18px); }
        .switch-row .t { font-size:13px; font-weight:600; }

        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:11px 20px; border-radius:10px; font-size:13.5px; font-weight:600; font-family:inherit; cursor:pointer; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); text-decoration:none; transition:var(--transition); }
        .btn:hover { border-color:var(--primary); color:var(--primary); }
        .btn.primary { background:linear-gradient(135deg,#2563eb,#1d4ed8); color:#fff; border-color:transparent; box-shadow:0 6px 18px rgba(37,99,235,.30); }
        .btn.primary:hover { box-shadow:0 8px 24px rgba(37,99,235,.42); transform:translateY(-1px); color:#fff; }
        .btn.success { background:linear-gradient(135deg,#10b981,#059669); color:#fff; border-color:transparent; box-shadow:0 6px 18px rgba(16,185,129,.30); }
        .btn.success:hover { box-shadow:0 8px 24px rgba(16,185,129,.42); transform:translateY(-1px); color:#fff; }
        .btn.sm { padding:6px 12px; font-size:12px; border-radius:8px; }

        .alert { padding:14px 16px; border-radius:11px; margin-bottom:18px; font-weight:600; font-size:13.5px; }
        .alert.success { background:var(--success-light); color:var(--success); }
        .alert.error   { background:var(--danger-light);  color:var(--danger); }

        .info-note { display:flex; gap:10px; align-items:flex-start; padding:12px 16px; border-radius:11px; background:var(--primary-light); color:var(--text-primary); font-size:13px; margin-bottom:16px; border:1px solid rgba(37,99,235,.18); }
        .info-note i { color:var(--primary); margin-top:2px; }

        /* ============================================================
           REPORT CARD  (always keeps its own colours, light or dark)
           ============================================================ */
        .report-container { background:var(--bg-alt); padding:18px; border-radius:14px; border:1px solid var(--border-color); overflow-x:auto; }

        .student-page {
            background:#ffffff;
            color:#0f172a;
            width:100%;
            max-width:210mm;
            margin:0 auto 18px;
            padding:9mm 8mm 7mm;
            border:1px solid #cbd5e1;
            border-radius:8px;
            font-size:10px;
            line-height:1.38;
            box-shadow:0 8px 26px rgba(15,23,42,.12);
        }
        .student-page:last-child { margin-bottom:0; }

        .rc-header { display:grid; grid-template-columns:1fr auto 1fr; gap:12px; align-items:center; padding-bottom:8px; border-bottom:3px solid #123a6b; }
        .rc-brand { display:flex; align-items:center; gap:9px; }
        .rc-logo { width:42px; height:42px; flex-shrink:0; border-radius:50%; border:1.5px solid #cbd5e1; background:#fff; object-fit:contain; padding:2px; }
        .rc-gov { font-size:7.6px; line-height:1.55; font-weight:600; text-transform:uppercase; color:#475569; letter-spacing:.15px; }
        .rc-gov b { display:block; font-size:8.8px; font-weight:800; color:#123a6b; letter-spacing:.3px; }
        .rc-title { text-align:center; background:#123a6b; color:#fff; padding:6px 24px; border-radius:5px; font-size:11.5px; font-weight:800; text-transform:uppercase; letter-spacing:.6px; white-space:nowrap; }
        .rc-title small { display:block; font-size:7.8px; font-weight:600; letter-spacing:.4px; opacity:.85; margin-top:2px; text-transform:none; }
        .rc-photo { justify-self:end; width:56px; height:66px; border:1.5px solid #94a3b8; border-radius:5px; background:#f1f5f9; display:flex; align-items:center; justify-content:center; overflow:hidden; color:#94a3b8; font-size:24px; }
        .rc-photo img { width:100%; height:100%; object-fit:cover; }

        .rc-info { display:grid; grid-template-columns:1.4fr 1fr; margin-top:8px; border:1px solid #cbd5e1; border-radius:5px; overflow:hidden; font-size:9.2px; }
        .rc-info .cell { padding:5px 9px; border-bottom:1px solid #e2e8f0; }
        .rc-info .cell:nth-child(odd) { background:#f8fafc; }
        .rc-info .cell:nth-last-child(-n+2) { border-bottom:none; }
        .rc-info .k { display:block; font-size:7.4px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; color:#64748b; margin-bottom:1px; }
        .rc-info .v { font-weight:700; color:#0f172a; }

        /* Table */
        table.rc-table { width:100%; border-collapse:collapse; margin-top:8px; text-align:center; font-size:8.5px; }
        table.rc-table th, table.rc-table td { border:1px solid #94a3b8; padding:3.5px 2px; }
        table.rc-table thead th { background:#123a6b; color:#fff; font-size:7.8px; font-weight:700; text-transform:uppercase; letter-spacing:.25px; }
        table.rc-table thead th.max-grp { background:#0f2e5c; border-right:2px solid #475569; }
        table.rc-table thead th.term { background:#1d4ed8; }
        table.rc-table thead th.subj { text-align:left; padding-left:7px; }
        table.rc-table thead th.annual { background:#0f2e5c; }
        table.rc-table tbody tr:nth-child(even) { background:#f8fafc; }
        table.rc-table td.left { text-align:left; padding-left:7px; font-weight:600; white-space:nowrap; max-width:155px; overflow:hidden; text-overflow:ellipsis; }
        table.rc-table td.max-col { background:#f1f5f9; font-weight:700; color:#334155; }
        table.rc-table td.max-tot { background:#e2e8f0; font-weight:800; color:#0f172a; border-right:2px solid #64748b; }
        table.rc-table td.tot { font-weight:800; background:#eef2ff; color:#1e3a8a; }
        table.rc-table td.annual { font-weight:800; background:#e0e7ff; color:#1e3a8a; }
        table.rc-table td.annual-max { font-weight:700; background:#f1f5f9; color:#334155; }
        table.rc-table td.dash { color:#cbd5e1; }

        table.rc-table tr.sum td { background:#f8fafc; font-weight:800; color:#123a6b; font-size:8.8px; }
        table.rc-table tr.sum td.left { background:#e2e8f0; color:#0f172a; text-align:left; padding-left:7px; }
        table.rc-table tr.sum td.blank { background:#fff; }
        table.rc-table tr.sum td.max-tot { background:#cbd5e1; color:#0f172a; border-right:2px solid #64748b; }

        /* Stat chips */
        .rc-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; margin-top:7px; }
        .rc-stats.three { grid-template-columns:repeat(3,1fr); }
        .rc-stat { display:flex; align-items:center; justify-content:space-between; gap:6px; padding:5px 9px; border:1px solid #cbd5e1; border-radius:5px; background:#f8fafc; font-size:8.4px; }
        .rc-stat .lbl { text-transform:uppercase; font-weight:800; letter-spacing:.4px; color:#64748b; white-space:nowrap; }
        .rc-stat .val { font-weight:800; color:#123a6b; font-size:9.6px; white-space:nowrap; }
        .rc-stat.hi { background:#dbeafe; border-color:#93c5fd; }

        .rc-abbr { margin-top:7px; padding:4px 8px; border:1px solid #e2e8f0; border-radius:5px; background:#f8fafc; font-size:7.8px; color:#475569; line-height:1.6; }
        .rc-abbr b { color:#123a6b; }

        .rc-foot { display:grid; grid-template-columns:1fr 1fr 1.3fr; gap:7px; margin-top:7px; }
        .rc-box { display:flex; flex-direction:column; border:1px solid #94a3b8; border-radius:5px; overflow:hidden; min-height:74px; }
        .rc-box .bt { background:#123a6b; color:#fff; font-size:7.8px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; text-align:center; padding:3px 4px; }
        .rc-box .bb { flex:1; padding:4px 8px; font-size:9px; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; }

        .sig-img { max-height:30px; max-width:120px; object-fit:contain; margin-bottom:2px; }
        .sign-line { margin-top:auto; width:100%; border-top:1px dashed #94a3b8; padding-top:2px; font-size:7.6px; color:#64748b; text-align:center; }
        .head-name { text-align:center; font-weight:800; font-size:9.4px; color:#0f172a; margin-bottom:2px; }

        /* Screen-only actions: decision picker + print button */
        .rc-actions { margin-top:10px; display:flex; justify-content:flex-end; align-items:center; gap:10px; flex-wrap:wrap; }
        .dec-label { font-size:11px; font-weight:700; color:#475569; }
        .dec-select { font-size:11.5px; font-family:inherit; padding:6px 10px; border:1px solid #94a3b8; border-radius:7px; background:#fff; color:#0f172a; cursor:pointer; }
        .dec-select:disabled { opacity:.65; cursor:not-allowed; background:#f1f5f9; }
        .student-page .btn { background:#fff; color:#0f172a; border-color:#cbd5e1; }

        /* Collapsed sidebar */
        @media (min-width:901px) {
            body.sb-collapsed .sidebar { width:var(--sb-w-collapsed); }
            body.sb-collapsed .main    { margin-left:var(--sb-w-collapsed); }
            body.sb-collapsed .sidebar-brand,
            body.sb-collapsed .nav-section-title,
            body.sb-collapsed .nav-item .nav-label,
            body.sb-collapsed .nav-badge,
            body.sb-collapsed .sidebar-profile-info,
            body.sb-collapsed .sidebar-logout { display:none !important; }
            body.sb-collapsed .sidebar-header { justify-content:center; padding:20px 0 18px; }
            body.sb-collapsed .sidebar-nav { padding:14px 10px 20px; }
            body.sb-collapsed .nav-item { justify-content:center; padding:12px 0; margin-bottom:6px; }
            body.sb-collapsed .nav-item.active::before { left:-10px; }
            body.sb-collapsed .sidebar-profile { justify-content:center; padding:14px 0; }
        }

        /* PRINT */
        @page { size:A4 portrait; margin:6mm; }
        @media print {
            html, body { background:#fff !important; }
            .sidebar, .topbar, .overlay, .settings-card, .filter-card, .year-banner, .btn, .no-print, .rc-actions { display:none !important; }
            .main { margin-left:0 !important; }
            .content { padding:0 !important; }
            .report-container { background:#fff !important; padding:0 !important; border:none !important; overflow:visible !important; }
            .student-page { border:none !important; border-radius:0 !important; box-shadow:none !important; margin:0 !important; padding:0 !important; max-width:none !important; page-break-after:always; break-after:page; break-inside:avoid; }
            .student-page:last-child { page-break-after:auto; break-after:auto; }
            body.print-one .student-page:not(.print-target) { display:none !important; }
            table.rc-table th, table.rc-table td, .rc-title, .rc-box .bt, .rc-info .cell, .rc-abbr, .rc-stat, .rc-logo, .sig-img { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        }

        @media (max-width:1100px) { .rc-stats { grid-template-columns:repeat(2,1fr); } }
        @media (max-width:900px) {
            .sidebar { transform:translateX(-100%); box-shadow:0 0 60px rgba(2,6,23,.55); }
            .sidebar.open { transform:translateX(0); }
            .main { margin-left:0; }
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
        }
        @media (max-width:640px) {
            .page-title { font-size:16px; }
            .page-subtitle { display:none; }
            .section-card { padding:16px; border-radius:13px; }
            .year-banner .yb-year { font-size:23px; }
            .student-page { min-width:780px; }
            .rc-foot { grid-template-columns:1fr 1fr; }
        }
    </style>
</head>
<body>

<div class="layout">

    <!-- ================= SIDEBAR ================= -->
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="logo.png" alt="Educ Bridge"
                     onerror="this.parentNode.innerHTML='<i class=&quot;fas fa-graduation-cap&quot; style=&quot;color:#fff;font-size:18px&quot;></i>'">
            </div>
            <div class="sidebar-brand">
                <div class="brand-name">Educ<span>Bridge</span></div>
                <span class="brand-sub" title="<?= htmlspecialchars($school_name); ?>"><?= htmlspecialchars($short_school); ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">

            <div class="nav-section-title">Overview</div>
            <a href="school-dashboard.php" class="nav-item" title="Dashboard">
                <i class="fas fa-th-large nav-icon"></i>
                <span class="nav-label">Dashboard</span>
            </a>

            <div class="nav-section-title">Academics</div>
            <a href="school-academic-levels.php" class="nav-item" title="Academic Level">
                <i class="fas fa-graduation-cap nav-icon"></i>
                <span class="nav-label">Academic Level</span>
            </a>
            <a href="school-students.php" class="nav-item" title="Students">
                <i class="fas fa-user-graduate nav-icon"></i>
                <span class="nav-label">Students</span>
                <?php if ($students_count > 0): ?><span class="nav-badge"><?= $students_count; ?></span><?php endif; ?>
            </a>
            <a href="school-teachers.php" class="nav-item" title="Teachers">
                <i class="fas fa-chalkboard-teacher nav-icon"></i>
                <span class="nav-label">Teachers</span>
                <?php if ($teachers_count > 0): ?><span class="nav-badge"><?= $teachers_count; ?></span><?php endif; ?>
            </a>
            <a href="school-classes.php" class="nav-item" title="Classes">
                <i class="fas fa-layer-group nav-icon"></i>
                <span class="nav-label">Classes</span>
            </a>
            <a href="school-subjects.php" class="nav-item" title="Subjects">
                <i class="fas fa-book nav-icon"></i>
                <span class="nav-label">Subjects</span>
            </a>

            <div class="nav-section-title">Communication</div>
            <a href="school-announcements.php" class="nav-item" title="Announcements">
                <i class="fas fa-bullhorn nav-icon"></i>
                <span class="nav-label">Announcements</span>
                <?php if ($announce_count > 0): ?><span class="nav-badge"><?= $announce_count; ?></span><?php endif; ?>
            </a>
            <a href="school-events.php" class="nav-item" title="Events">
                <i class="fas fa-calendar-alt nav-icon"></i>
                <span class="nav-label">Events</span>
            </a>

            <div class="nav-section-title">System</div>
            <a href="school-reports.php" class="nav-item" title="Reports">
                <i class="fas fa-chart-line nav-icon"></i>
                <span class="nav-label">Reports</span>
            </a>
            <a href="academic-reports.php" class="nav-item active" title="Academic Reports">
                <i class="fas fa-file-alt nav-icon"></i>
                <span class="nav-label">Academic Reports</span>
            </a>
            <a href="academic-year.php" class="nav-item" title="Academic Year">
                <i class="fas fa-calendar-check nav-icon"></i>
                <span class="nav-label">Academic Year</span>
            </a>
            <a href="school-settings.php" class="nav-item" title="Settings">
                <i class="fas fa-cog nav-icon"></i>
                <span class="nav-label">Settings</span>
            </a>

        </nav>

        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= htmlspecialchars($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name" title="<?= htmlspecialchars($school_admin); ?>"><?= htmlspecialchars($school_admin); ?></div>
                <div class="p-role">School Administrator</div>
            </div>
            <a href="school-dashboard.php?logout=1" class="sidebar-logout" title="Logout" aria-label="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>

    </aside>

    <div class="overlay" id="overlay"></div>

    <!-- ================= MAIN ================= -->
    <div class="main">

        <header class="topbar">
            <div class="topbar-left">
                <button class="icon-btn" id="hamburger" aria-label="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <div class="page-title"> Academic Reports Settings</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?> · <?= htmlspecialchars($print_year); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <?php if ($message !== ""): ?>
                <div class="alert <?= htmlspecialchars($message_type); ?> no-print"><?= htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- CURRENT ACADEMIC YEAR -->
            <div class="year-banner no-print">
                <div>
                    <div class="yb-lbl">Current academic year</div>
                    <div class="yb-year">
                        <?= htmlspecialchars($current_year); ?>
                        <span class="yb-pill"><i class="fas fa-circle" style="font-size:7px"></i> Open</span>
                    </div>
                    <?php if ($print_year !== $current_year): ?>
                        <div class="yb-view">
                            <i class="fas fa-eye"></i> You are viewing <?= htmlspecialchars($print_year); ?><?= $year_is_closed ? ' — closed, decisions can no longer be changed' : ''; ?>.
                        </div>
                    <?php endif; ?>
                </div>
                <a href="academic-year.php" class="btn"><i class="fas fa-lock"></i> Close year &amp; start new</a>
            </div>

            <!-- SETTINGS -->
            <div class="section-card settings-card">
                <div class="section-card-header">
                    <h3><i class="fas fa-cogs"></i> Global Settings &amp; Permissions</h3>
                </div>
                <form method="POST" action="academic-reports.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_settings">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf); ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Current Academic Year</label>
                            <input type="text" value="<?= htmlspecialchars($current_year); ?>" readonly>
                            <div class="form-hint">Changed only by <a href="academic-year.php">closing the year &amp; starting a new one</a>.</div>
                        </div>
                        <div class="form-group">
                            <label>Pass mark for “Progress” (%)</label>
                            <input type="number" name="pass_mark" step="0.01" min="0" max="100" value="<?= htmlspecialchars((string) $pass_mark); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>If student is below pass mark</label>
                            <select name="fail_action">
                                <?php foreach ($fail_options as $k => $label): ?>
                                    <option value="<?= $k; ?>" <?= $fail_action === $k ? 'selected' : ''; ?>><?= htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>School Admin Signature (Report)</label>
                            <div class="sig-box">
                                <div class="sig-preview-wrap">
                                    <?php if ($admin_signature_url !== ''): ?>
                                        <img src="<?= htmlspecialchars($admin_signature_url); ?>" alt="School Admin Signature">
                                    <?php else: ?>
                                        <span class="sig-empty">No admin signature uploaded</span>
                                    <?php endif; ?>
                                </div>
                                <input type="file" name="admin_signature" accept="image/png,image/jpeg,image/webp">
                                <?php if ($admin_signature_url !== ''): ?>
                                    <label style="display:inline-flex;align-items:center;gap:5px;margin-top:6px;margin-bottom:0;font-size:11.5px;cursor:pointer;">
                                        <input type="checkbox" name="remove_admin_signature" value="1" style="width:auto;"> Remove signature
                                    </label>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Allow Teachers to Print</label>
                            <div class="switch-row <?= $allow_teacher_print ? 'on' : ''; ?>" id="swTeacher"><span class="sw"></span><div class="t">Teacher Access</div></div>
                            <input type="checkbox" name="allow_teacher_print" id="chkTeacher" <?= $allow_teacher_print ? 'checked' : ''; ?> style="display:none;">
                        </div>
                        <div class="form-group">
                            <label>Allow Parents to Print</label>
                            <div class="switch-row <?= $allow_parent_print ? 'on' : ''; ?>" id="swParent"><span class="sw"></span><div class="t">Parent Access</div></div>
                            <input type="checkbox" name="allow_parent_print" id="chkParent" <?= $allow_parent_print ? 'checked' : ''; ?> style="display:none;">
                        </div>
                        <div class="form-group">
                            <label>Marks Entry Lock</label>
                            <div class="switch-row <?= $allow_marks ? 'on' : ''; ?>" id="swMarks"><span class="sw"></span><div class="t">Allow Entry</div></div>
                            <input type="checkbox" name="allow_marks" id="chkMarks" <?= $allow_marks ? 'checked' : ''; ?> style="display:none;">
                        </div>
                    </div>
                    <button type="submit" class="btn primary"><i class="fas fa-save"></i> Save Settings</button>
                </form>
            </div>

            <!-- FILTERS -->
            <div class="section-card filter-card">
                <div class="section-card-header">
                    <h3><i class="fas fa-search"></i> Find Student / Class Report</h3>
                </div>
                <form method="GET" action="academic-reports.php" class="form-grid">
                    <div class="form-group">
                        <label>Academic Year</label>
                        <select name="print_year">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= htmlspecialchars($y); ?>" <?= $y === $print_year ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($y); ?><?= $y === $current_year ? ' (current)' : ''; ?><?= in_array($y, $mark_years, true) ? '' : ' (no marks yet)'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Select Class</label>
                        <select name="print_class" required>
                            <option value="">— Choose class —</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int) $c['id']; ?>" <?= $print_class_id === (int) $c['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($c['class_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Search Student (Optional)</label>
                        <input type="text" name="search_q" value="<?= htmlspecialchars($search_q); ?>" placeholder="Type name or ID...">
                    </div>
                    <div class="form-group">
                        <label>Period</label>
                        <select name="print_period">
                            <?php foreach ($period_options as $k => $label): ?>
                                <option value="<?= htmlspecialchars($k); ?>" <?= $print_period === $k ? 'selected' : ''; ?>><?= htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                        <button type="submit" class="btn primary" style="height:43px;"><i class="fas fa-eye"></i> Generate</button>
                        <?php if ($print_class_id > 0 && !empty($visible)): ?>
                            <button type="button" class="btn success" onclick="window.print()" style="height:43px;"><i class="fas fa-print"></i> Print All</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if ($print_class_id > 0): ?>
                <?php if (empty($students_data)): ?>
                    <div class="info-note no-print"><i class="fas fa-circle-info"></i><span>No students found in this class.</span></div>
                <?php elseif (empty($subjects)): ?>
                    <div class="info-note no-print"><i class="fas fa-circle-info"></i><span>This class has no subjects yet. Add subjects to the class first.</span></div>
                <?php elseif (empty($visible)): ?>
                    <div class="info-note no-print"><i class="fas fa-circle-info"></i><span>No student matches “<?= htmlspecialchars($search_q); ?>”.</span></div>
                <?php else: ?>

                    <?php if ($class_terms_with_data === 0): ?>
                        <div class="info-note no-print"><i class="fas fa-circle-info"></i><span>No marks have been entered for <?= htmlspecialchars($print_year); ?> in this class yet.</span></div>
                    <?php elseif (!$selected_terms_have_data): ?>
                        <div class="info-note no-print"><i class="fas fa-circle-info"></i><span>No marks have been entered yet for the selected term(s).</span></div>
                    <?php endif; ?>

                    <div class="report-container">
                    <?php foreach ($visible as $sid => $st):
                        $c          = $calc[$sid];
                        $class_name = $class_row['class_name'] ?? '';
                        $lvl        = $level_labels[$class_row['level'] ?? ''] ?? '';
                        $section    = trim((string) ($class_row['section'] ?? ''));

                        /* Decision: annual report only */
                        $decision = '';
                        if ($is_annual) {
                            $auto_dec = $c['n_terms'] > 0 ? (($c['annual_pct'] ?? 0) >= $pass_mark ? 'progress' : $fail_action) : '';
                            $manual   = $saved_decisions[$sid] ?? '';
                            $decision = $manual !== '' ? $manual : $auto_dec;
                        }

                        if ($multi_term) {
                            $disp_total = $c['annual_total'];
                            $disp_pct   = $c['annual_pct'];
                            $disp_pos   = $rank_a[$sid] ?? null;
                            $disp_max   = $c['annual_max'];
                            $has_data   = $c['n_terms'] > 0;
                        } else {
                            $t0         = $term_list[0];
                            $disp_total = $c['terms'][$t0]['total'];
                            $disp_pct   = $c['terms'][$t0]['pct'];
                            $disp_pos   = $rank_t[$t0][$sid] ?? null;
                            $disp_max   = $term_max;
                            $has_data   = $c['terms'][$t0]['has'];
                        }
                    ?>
                        <div class="student-page">

                            <!-- HEADER -->
                            <div class="rc-header">
                                <div class="rc-brand">
                                    <img src="logo.png" alt="" class="rc-logo" onerror="this.style.display='none'">
                                    <div class="rc-gov">
                                        <b>Republic of Rwanda</b>
                                        Ministry of Education<br>
                                        <?php if (!empty($school_info['district'])): ?>District: <?= htmlspecialchars($school_info['district']); ?><br><?php endif; ?>
                                        <?= htmlspecialchars($school_name); ?><br>
                                        Code: <?= htmlspecialchars($school_code); ?>
                                        <?php if (!empty($school_info['phone'])): ?> · <?= htmlspecialchars($school_info['phone']); ?><?php endif; ?>
                                    </div>
                                </div>
                                <div class="rc-title">
                                    Student Report
                                    <small><?= $lvl !== '' ? htmlspecialchars($lvl) : 'Academic Performance'; ?> · <?= $is_annual ? 'Annual Report' : htmlspecialchars($period_options[$print_period]); ?></small>
                                </div>
                                <div class="rc-photo">
                                    <?php if ($st['avatar'] !== ''): ?>
                                        <img src="<?= htmlspecialchars($st['avatar']); ?>" alt="" onerror="this.parentNode.innerHTML='<i class=&quot;fas fa-user&quot;></i>'">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- STUDENT INFO -->
                            <div class="rc-info">
                                <div class="cell">
                                    <span class="k">Student Names</span>
                                    <span class="v"><?= htmlspecialchars(mb_strtoupper($st['name'])); ?></span>
                                </div>
                                <div class="cell">
                                    <span class="k">Registration ID</span>
                                    <span class="v"><?= htmlspecialchars($st['code']); ?></span>
                                </div>
                                <div class="cell">
                                    <span class="k">Class / Combination</span>
                                    <span class="v"><?= htmlspecialchars($class_name); ?><?= $section !== '' ? ' · ' . htmlspecialchars($section) : ''; ?></span>
                                </div>
                                <div class="cell">
                                    <span class="k">Academic Year</span>
                                    <span class="v"><?= htmlspecialchars($print_year); ?></span>
                                </div>
                            </div>

                            <!-- MARKS TABLE (MAXIMUM BEFORE TERMS) -->
                            <table class="rc-table">
                                <thead>
                                    <tr>
                                        <th class="subj" rowspan="2">Subject</th>
                                        <th class="max-grp" colspan="5">Maximum</th>
                                        <?php foreach ($term_list as $t): ?>
                                            <th class="term" colspan="5">Term <?= $t; ?> <?= htmlspecialchars($print_year); ?></th>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual): ?>
                                            <th class="annual" colspan="2">Annual Total</th>
                                        <?php endif; ?>
                                    </tr>
                                    <tr>
                                        <th class="max-grp">AST</th>
                                        <th class="max-grp">CAT</th>
                                        <th class="max-grp">FAT</th>
                                        <th class="max-grp">PR</th>
                                        <th class="max-grp">TOT</th>
                                        <?php foreach ($term_list as $t): ?>
                                            <th>AST</th><th>CAT</th><th>FAT</th><th>PR</th><th>TOT</th>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual): ?>
                                            <th class="annual">TOT</th>
                                            <th class="annual">MAX</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subjects as $sub_id => $sub):
                                        $annual_sub = null;
                                        $sub_annual_max = $sub['max'] * $annual_terms_count;
                                        foreach ($term_list as $t) {
                                            if ($c['terms'][$t]['has'] && $c['sub'][$sub_id][$t] !== null) {
                                                $annual_sub = ($annual_sub ?? 0) + $c['sub'][$sub_id][$t];
                                            }
                                        }
                                    ?>
                                        <tr>
                                            <td class="left"><?= htmlspecialchars($sub['name']); ?></td>
                                            <td class="max-col"><?= fmt_mark($sub['max_ast']); ?></td>
                                            <td class="max-col"><?= fmt_mark($sub['max_cat']); ?></td>
                                            <td class="max-col"><?= fmt_mark($sub['max_fat']); ?></td>
                                            <td class="max-col"><?= $sub['max_practical'] > 0 ? fmt_mark($sub['max_practical']) : '-'; ?></td>
                                            <td class="max-tot"><?= fmt_mark($sub['max']); ?></td>

                                            <?php foreach ($term_list as $t):
                                                $m = $st['marks'][$sub_id][$t] ?? null;
                                                if ($c['terms'][$t]['has'] && $m):
                                                    $pr = (float) $m['practical'];
                                            ?>
                                                <td><?= fmt_mark($m['ast']); ?></td>
                                                <td><?= fmt_mark($m['cat']); ?></td>
                                                <td><?= fmt_mark($m['fat']); ?></td>
                                                <td class="<?= $pr > 0 ? '' : 'dash'; ?>"><?= $pr > 0 ? fmt_mark($pr) : '-'; ?></td>
                                                <td class="tot"><?= fmt_mark($c['sub'][$sub_id][$t]); ?></td>
                                            <?php else: ?>
                                                <td class="dash">-</td><td class="dash">-</td><td class="dash">-</td><td class="dash">-</td><td class="tot dash">-</td>
                                            <?php endif; endforeach; ?>

                                            <?php if ($is_annual): ?>
                                                <td class="annual"><?= $annual_sub === null ? '-' : fmt_mark($annual_sub); ?></td>
                                                <td class="annual-max"><?= fmt_mark($sub_annual_max); ?></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="sum">
                                        <td class="left">Total</td>
                                        <td class="max-col"><?= fmt_mark($sum_ast); ?></td>
                                        <td class="max-col"><?= fmt_mark($sum_cat); ?></td>
                                        <td class="max-col"><?= fmt_mark($sum_fat); ?></td>
                                        <td class="max-col"><?= $sum_practical > 0 ? fmt_mark($sum_practical) : '-'; ?></td>
                                        <td class="max-tot"><?= fmt_mark($term_max); ?></td>
                                        <?php foreach ($term_list as $t): ?>
                                            <td class="blank" colspan="4"></td>
                                            <td class="tot"><?= $c['terms'][$t]['has'] ? fmt_mark($c['terms'][$t]['total']) : '-'; ?></td>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual): ?>
                                            <td class="annual"><?= $c['n_terms'] > 0 ? fmt_mark($c['annual_total']) : '-'; ?></td>
                                            <td class="annual-max"><?= fmt_mark($c['annual_max']); ?></td>
                                        <?php endif; ?>
                                    </tr>
                                    <tr class="sum">
                                        <td class="left">Percentage</td>
                                        <td class="blank" colspan="5" style="border-right:2px solid #64748b;"></td>
                                        <?php foreach ($term_list as $t): ?>
                                            <td colspan="5"><?= $c['terms'][$t]['pct'] !== null ? number_format($c['terms'][$t]['pct'], 1) . ' %' : '-'; ?></td>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual): ?>
                                            <td class="annual" colspan="2"><?= $c['annual_pct'] !== null ? number_format($c['annual_pct'], 1) . ' %' : '-'; ?></td>
                                        <?php endif; ?>
                                    </tr>
                                    <tr class="sum">
                                        <td class="left">Position</td>
                                        <td class="blank" colspan="5" style="border-right:2px solid #64748b;"></td>
                                        <?php foreach ($term_list as $t): ?>
                                            <td colspan="5"><?= isset($rank_t[$t][$sid]) ? $rank_t[$t][$sid] . ' / ' . $class_size : '-'; ?></td>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual): ?>
                                            <td class="annual" colspan="2"><?= isset($rank_a[$sid]) ? $rank_a[$sid] . ' / ' . $class_size : '-'; ?></td>
                                        <?php endif; ?>
                                    </tr>
                                </tfoot>
                            </table>

                            <!-- STAT CHIPS -->
                            <div class="rc-stats <?= $is_annual ? '' : 'three'; ?>">
                                <div class="rc-stat">
                                    <span class="lbl"><?= $multi_term ? 'Annual Total' : 'Total'; ?></span>
                                    <span class="val"><?= $has_data ? fmt_mark($disp_total) . ' / ' . fmt_mark($disp_max) : '-' ?></span>
                                </div>
                                <div class="rc-stat">
                                    <span class="lbl"><?= $multi_term ? 'Annual Average' : 'Average'; ?></span>
                                    <span class="val"><?= $disp_pct !== null ? number_format($disp_pct, 1) . ' %' : '-' ?></span>
                                </div>
                                <div class="rc-stat">
                                    <span class="lbl"><?= $multi_term ? 'Overall Position' : 'Position'; ?></span>
                                    <span class="val"><?= $disp_pos ? $disp_pos . ' / ' . $class_size : '-' ?></span>
                                </div>
                                <?php if ($is_annual): ?>
                                <div class="rc-stat hi">
                                    <span class="lbl">Decision</span>
                                    <span class="val"><?= $decision !== '' ? htmlspecialchars($dec_labels[$decision]) : '—' ?></span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- LEGEND -->
                            <div class="rc-abbr">
                                <b>MAXIMUM</b>: Per-term subject maximums &nbsp;·&nbsp;
                                <b>AST</b>: Assignment Test &nbsp;·&nbsp;
                                <b>CAT</b>: Continuous Assessment Test &nbsp;·&nbsp;
                                <b>FAT</b>: Final Assessment Test &nbsp;·&nbsp;
                                <b>PR</b>: Practical &nbsp;·&nbsp;
                                <b>TOT</b>: Total
                                <?php if ($is_annual): ?>&nbsp;·&nbsp; <b>Pass mark</b>: <?= fmt_mark($pass_mark); ?> %<?php endif; ?>
                            </div>

                            <!-- FOOTER: teacher signature + admin signature & school stamp -->
                            <div class="rc-foot">
                                <div class="rc-box">
                                    <div class="bt">Class Teacher</div>
                                    <div class="bb">
                                        <?php if ($teacher_signature_url !== ''): ?>
                                            <img src="<?= htmlspecialchars($teacher_signature_url); ?>" alt="Teacher Signature" class="sig-img">
                                        <?php endif; ?>
                                        <div class="sign-line">Signature</div>
                                    </div>
                                </div>

                                <div class="rc-box">
                                    <div class="bt">Parent / Guardian</div>
                                    <div class="bb"><div class="sign-line">Signature</div></div>
                                </div>

                                <div class="rc-box">
                                    <div class="bt">Head Teacher</div>
                                    <div class="bb">
                                        <div class="head-name"><?= htmlspecialchars($school_info['admin_name']); ?></div>
                                        <?php if ($admin_signature_url !== ''): ?>
                                            <img src="<?= htmlspecialchars($admin_signature_url); ?>" alt="Admin Signature" class="sig-img">
                                        <?php endif; ?>
                                        <div class="sign-line">Signature &amp; stamp</div>
                                    </div>
                                </div>
                            </div>

                            <!-- SCREEN-ONLY ACTIONS (not printed) -->
                            <div class="rc-actions no-print">
                                <?php if ($is_annual): ?>
                                    <label class="dec-label">Decision:</label>
                                    <select class="dec-select" data-student="<?= (int) $sid; ?>" data-year="<?= htmlspecialchars($print_year); ?>" <?= $year_is_closed ? 'disabled title="This academic year is closed"' : ''; ?>>
                                        <?php if ($decision === ''): ?>
                                            <option value="" selected>— Select decision —</option>
                                        <?php endif; ?>
                                        <?php foreach ($dec_labels as $key => $label): ?>
                                            <option value="<?= $key; ?>" <?= $decision === $key ? 'selected' : ''; ?>><?= $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                                <button type="button" class="btn sm" onclick="printOne(this)"><i class="fas fa-print"></i> Print this student</button>
                            </div>

                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </main>
    </div>
</div>

<script>
    const CSRF = <?= json_encode($csrf); ?>;

    /* THEME */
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

    /* SIDEBAR */
    (function () {
        const body     = document.body;
        const sidebar  = document.getElementById('sidebar');
        const overlay  = document.getElementById('overlay');
        const hamburger= document.getElementById('hamburger');

        try {
            if (localStorage.getItem('educbridge-sidebar') === 'collapsed' && window.innerWidth > 900) {
                body.classList.add('sb-collapsed');
            }
        } catch (e) {}

        hamburger.addEventListener('click', function () {
            if (window.innerWidth <= 900) {
                sidebar.classList.toggle('open');
                overlay.classList.toggle('show', sidebar.classList.contains('open'));
            } else {
                body.classList.toggle('sb-collapsed');
                try {
                    localStorage.setItem('educbridge-sidebar',
                        body.classList.contains('sb-collapsed') ? 'collapsed' : 'expanded');
                } catch (e) {}
            }
        });

        overlay.addEventListener('click', function () {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            }
        });
    })();

    /* SETTINGS SWITCHES */
    function toggleSwitch(rowId, chkId) {
        const row = document.getElementById(rowId);
        const chk = document.getElementById(chkId);
        if (!row || !chk) return;
        row.addEventListener('click', function () {
            chk.checked = !chk.checked;
            row.classList.toggle('on', chk.checked);
        });
    }
    toggleSwitch('swMarks', 'chkMarks');
    toggleSwitch('swTeacher', 'chkTeacher');
    toggleSwitch('swParent', 'chkParent');

    /* DECISION: save + update the Decision chip (annual report only) */
    document.querySelectorAll('.dec-select').forEach(function (sel) {
        sel.addEventListener('change', function () {
            const card = sel.closest('.student-page');
            const body = new URLSearchParams({
                action: 'save_decision',
                csrf: CSRF,
                student_id: sel.dataset.student,
                year: sel.dataset.year,
                decision: sel.value
            });
            fetch('academic-reports.php', { method: 'POST', body: body })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    if (!j.ok) throw new Error('save failed');
                    const chip = card.querySelector('.rc-stat.hi .val');
                    if (chip) {
                        chip.textContent = sel.value ? sel.options[sel.selectedIndex].text : '—';
                    }
                })
                .catch(function () {
                    alert('Could not save the decision. Please try again.');
                });
        });
    });

    /* PRINT ONE */
    function printOne(btn) {
        const card = btn.closest('.student-page');
        document.body.classList.add('print-one');
        card.classList.add('print-target');
        window.addEventListener('afterprint', function done() {
            document.body.classList.remove('print-one');
            card.classList.remove('print-target');
            window.removeEventListener('afterprint', done);
        });
        window.print();
    }
</script>

</body>
</html>