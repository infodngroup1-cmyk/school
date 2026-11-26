<?php
session_start();
require_once 'db.php';

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['teacher_id']) || empty($_SESSION['teacher_verified'])) {
    header("Location: teacher-login.php");
    exit;
}

$teacher_id    = (int) $_SESSION['teacher_id'];
$teacher_name  = $_SESSION['teacher_name']  ?? 'Teacher';
$school_id     = (int) ($_SESSION['teacher_school_id'] ?? 0);
$school_name   = $_SESSION['teacher_school_name'] ?? 'School';

$initials = "";
foreach (explode(" ", trim($teacher_name)) as $part) {
    if ($part !== "") { $initials .= strtoupper($part[0]); if (strlen($initials) >= 2) break; }
}
if ($initials === "") $initials = "T";
$short_school = function_exists('mb_strimwidth')
    ? mb_strimwidth($school_name, 0, 24, '…')
    : substr($school_name, 0, 24);

/*
|--------------------------------------------------------------------------
| PARAMS & HELPERS
|--------------------------------------------------------------------------
*/
$class_id   = (int)($_GET['class_id']   ?? 0);
$subject_id = (int)($_GET['subject_id'] ?? 0);

if (isset($_GET['year'])) $_SESSION['last_mark_year'] = $_GET['year'];
if (isset($_GET['term'])) $_SESSION['last_mark_term'] = (int)$_GET['term'];

$selected_year = $_SESSION['last_mark_year'] ?? date('Y') . '-' . (date('Y')+1);
$selected_term = $_SESSION['last_mark_term'] ?? 1;

function initials_from_name($name) {
    $out = '';
    foreach (explode(' ', trim((string)$name)) as $p) {
        if ($p !== '') { $out .= strtoupper($p[0]); if (strlen($out) >= 2) break; }
    }
    return $out !== '' ? $out : 'S';
}
function fmt_mark($v) {
    if ($v === null || $v === '') return '';
    return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.');
}
function students_name_column($conn) {
    foreach (['full_name','student_name','name','first_name'] as $c) {
        $t = mysqli_real_escape_string($conn, 'students');
        $cc = mysqli_real_escape_string($conn, $c);
        $r = @mysqli_query($conn, "SHOW COLUMNS FROM `{$t}` LIKE '{$cc}'");
        if ($r && mysqli_num_rows($r) > 0) return $c;
    }
    return null;
}
function students_reg_column($conn) {
    foreach (['admission_no','reg_no','student_code','code','registration_no'] as $c) {
        $t = mysqli_real_escape_string($conn, 'students');
        $cc = mysqli_real_escape_string($conn, $c);
        $r = @mysqli_query($conn, "SHOW COLUMNS FROM `{$t}` LIKE '{$cc}'");
        if ($r && mysqli_num_rows($r) > 0) return $c;
    }
    return null;
}
function render_blocked($title, $body) {
    ?>
    <!DOCTYPE html><html lang="en"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body{font-family:'Inter',sans-serif;background:#f8fafc;color:#0f172a;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
        .box{max-width:480px;background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:36px 30px;text-align:center;box-shadow:0 20px 45px rgba(0,0,0,.08)}
        .ico{width:64px;height:64px;border-radius:50%;background:rgba(239,68,68,.1);color:#ef4444;display:inline-flex;align-items:center;justify-content:center;font-size:26px;margin-bottom:16px}
        h1{font-family:'Poppins',sans-serif;font-size:22px;margin-bottom:10px}
        p{color:#64748b;line-height:1.65;font-size:14.5px;word-break:break-word}
        a.btn{display:inline-flex;align-items:center;gap:8px;margin-top:22px;padding:12px 22px;background:#2563eb;color:#fff;text-decoration:none;border-radius:10px;font-weight:700;font-size:14px}
    </style></head><body>
    <div class="box"><?= $body; ?></div>
    </body></html>
    <?php exit;
}

if ($subject_id <= 0 || $class_id <= 0) {
    render_blocked('Missing parameters', '<div class="ico"><i class="fas fa-triangle-exclamation"></i></div><h1>Missing class or subject</h1><a class="btn" href="teacher-subjects.php">Back to Subjects</a>');
}

/*
|--------------------------------------------------------------------------
| MARKS ENTRY SETTING (from school_settings)
|--------------------------------------------------------------------------
*/
$marks_entry_open = 1;
$st_chk = @mysqli_prepare($conn, "SELECT setting_value FROM school_settings WHERE school_id = ? AND setting_key = 'allow_marks_entry' LIMIT 1");
if ($st_chk) {
    mysqli_stmt_bind_param($st_chk, "i", $school_id);
    mysqli_stmt_execute($st_chk);
    $st_res = mysqli_stmt_get_result($st_chk);
    if ($st_row = mysqli_fetch_assoc($st_res)) {
        $marks_entry_open = ((int) $st_row['setting_value']) === 1 ? 1 : 0;
    }
    mysqli_stmt_close($st_chk);
}

/*
|--------------------------------------------------------------------------
| AUTO-MIGRATE MARKS TABLE
|--------------------------------------------------------------------------
*/
@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS marks (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    school_id     INT NOT NULL,
    student_id    INT NOT NULL,
    class_id      INT NOT NULL,
    subject_id    INT NOT NULL,
    term          TINYINT NOT NULL,
    academic_year VARCHAR(20) DEFAULT NULL,
    ast           DECIMAL(6,2) NULL,
    cat           DECIMAL(6,2) NULL,
    fat           DECIMAL(6,2) NULL,
    tot           DECIMAL(6,2) NULL,
    practical     DECIMAL(6,2) NULL,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_mark (student_id, class_id, subject_id, term, academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

function ensure_column($conn, $table, $column, $definition) {
    $check = @mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($check && mysqli_num_rows($check) === 0) {
        @mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}
ensure_column($conn, 'marks', 'academic_year', "VARCHAR(20) DEFAULT NULL AFTER term");
ensure_column($conn, 'marks', 'ast', "DECIMAL(6,2) NULL AFTER academic_year");
ensure_column($conn, 'marks', 'tot', "DECIMAL(6,2) NULL AFTER fat");
ensure_column($conn, 'marks', 'practical', "DECIMAL(6,2) NULL AFTER tot");

/*
|--------------------------------------------------------------------------
| AUTO-MIGRATE SUBJECT_CLASSES (per-module max marks)
|--------------------------------------------------------------------------
*/
@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS subject_classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    subject_id INT NOT NULL,
    class_id INT NOT NULL,
    max_marks DECIMAL(6,2) DEFAULT 100,
    UNIQUE KEY uq_subj_class (school_id, subject_id, class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
ensure_column($conn, 'subject_classes', 'max_ast',       "DECIMAL(6,2) DEFAULT NULL AFTER max_marks");
ensure_column($conn, 'subject_classes', 'max_cat',       "DECIMAL(6,2) DEFAULT NULL AFTER max_ast");
ensure_column($conn, 'subject_classes', 'max_fat',       "DECIMAL(6,2) DEFAULT NULL AFTER max_cat");
ensure_column($conn, 'subject_classes', 'max_practical', "DECIMAL(6,2) DEFAULT NULL AFTER max_fat");

/*
|--------------------------------------------------------------------------
| LOAD SUBJECT & CLASS
|--------------------------------------------------------------------------
*/
$subject = null;
$sql = "SELECT id, subject_name, subject_code, status FROM subjects WHERE id = ? AND school_id = ? LIMIT 1";
$s = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($s, "ii", $subject_id, $school_id);
mysqli_stmt_execute($s);
$r = mysqli_stmt_get_result($s);
if ($row = mysqli_fetch_assoc($r)) $subject = $row;
mysqli_stmt_close($s);

if (!$subject) {
    render_blocked('Subject not found', '<div class="ico"><i class="fas fa-book"></i></div><h1>Subject not found</h1><a class="btn" href="teacher-subjects.php">Back</a>');
}

$class = null;
$sql = "SELECT id, class_name, level, room FROM classes WHERE id = ? AND school_id = ? LIMIT 1";
$s = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($s, "ii", $class_id, $school_id);
mysqli_stmt_execute($s);
$r = mysqli_stmt_get_result($s);
if ($row = mysqli_fetch_assoc($r)) $class = $row;
mysqli_stmt_close($s);

if (!$class) {
    render_blocked('Class not found', '<div class="ico"><i class="fas fa-layer-group"></i></div><h1>Class not found</h1><a class="btn" href="teacher-subjects.php">Back</a>');
}

/*
|--------------------------------------------------------------------------
| OWNERSHIP GATE
|--------------------------------------------------------------------------
*/
$owns_pair = false;
$sql = "SELECT 1 FROM subject_class_teachers WHERE school_id = ? AND subject_id = ? AND class_id = ? AND teacher_id = ? LIMIT 1";
$s = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($s, "iiii", $school_id, $subject_id, $class_id, $teacher_id);
mysqli_stmt_execute($s);
$r = mysqli_stmt_get_result($s);
$owns_pair = $r && mysqli_num_rows($r) > 0;
mysqli_stmt_close($s);

if (!$owns_pair) {
    render_blocked('Permission denied', '<div class="ico"><i class="fas fa-lock"></i></div><h1>You can\'t open this class</h1><a class="btn" href="teacher-subjects.php">Back</a>');
}

/*
|--------------------------------------------------------------------------
| FLASH
|--------------------------------------------------------------------------
*/
$flash = "";
$flash_type = "success";

/*
|--------------------------------------------------------------------------
| POST: SAVE PER-MODULE MAX MARKS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_maxes') {
    $in_ast  = max(0, (float)($_POST['max_ast']  ?? 20));
    $in_cat  = max(0, (float)($_POST['max_cat']  ?? 30));
    $in_fat  = max(0, (float)($_POST['max_fat']  ?? 50));
    $in_prac = max(0, (float)($_POST['max_practical'] ?? 0));
    $in_tot  = $in_ast + $in_cat + $in_fat + $in_prac;

    if ($in_tot <= 0) {
        $flash = "Total max must be greater than 0.";
        $flash_type = "error";
    } else {
        $chk = mysqli_prepare($conn, "SELECT id FROM subject_classes WHERE school_id = ? AND subject_id = ? AND class_id = ? LIMIT 1");
        mysqli_stmt_bind_param($chk, "iii", $school_id, $subject_id, $class_id);
        mysqli_stmt_execute($chk);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
        mysqli_stmt_close($chk);

        if ($existing) {
            $upd = mysqli_prepare($conn, "UPDATE subject_classes
                SET max_marks = ?, max_ast = ?, max_cat = ?, max_fat = ?, max_practical = ?
                WHERE id = ?");
            mysqli_stmt_bind_param($upd, "dddddi", $in_tot, $in_ast, $in_cat, $in_fat, $in_prac, $existing['id']);
        } else {
            $upd = mysqli_prepare($conn, "INSERT INTO subject_classes
                (school_id, subject_id, class_id, max_marks, max_ast, max_cat, max_fat, max_practical)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($upd, "iiidddd", $school_id, $subject_id, $class_id, $in_tot, $in_ast, $in_cat, $in_fat, $in_prac);
        }

        if ($upd && mysqli_stmt_execute($upd)) {
            $flash = "Max marks saved: AST {$in_ast} · CAT {$in_cat} · FAT {$in_fat} · PR {$in_prac} · Total {$in_tot}";
        } else {
            $flash = "Could not save max marks: " . mysqli_error($conn);
            $flash_type = "error";
        }
        if ($upd) mysqli_stmt_close($upd);
    }
}

/*
|--------------------------------------------------------------------------
| LOAD MAX MARKS (per-component, with fallbacks)
|--------------------------------------------------------------------------
*/
$max_ast = 20.0;
$max_cat = 30.0;
$max_fat = 50.0;
$max_practical = 0.0;
$max_tot = 100.0;

$sc_stmt = mysqli_prepare($conn, "SELECT max_marks, max_ast, max_cat, max_fat, max_practical
    FROM subject_classes WHERE school_id = ? AND subject_id = ? AND class_id = ? LIMIT 1");
if ($sc_stmt) {
    mysqli_stmt_bind_param($sc_stmt, "iii", $school_id, $subject_id, $class_id);
    mysqli_stmt_execute($sc_stmt);
    $sc_res = mysqli_stmt_get_result($sc_stmt);
    if ($sc_row = mysqli_fetch_assoc($sc_res)) {
        $has_components = ($sc_row['max_ast']  !== null && $sc_row['max_ast']  !== '')
                       || ($sc_row['max_cat']  !== null && $sc_row['max_cat']  !== '')
                       || ($sc_row['max_fat']  !== null && $sc_row['max_fat']  !== '')
                       || ($sc_row['max_practical'] !== null && $sc_row['max_practical'] !== '');

        if ($has_components) {
            $max_ast  = $sc_row['max_ast']  !== null && $sc_row['max_ast']  !== '' ? (float)$sc_row['max_ast']  : 0.0;
            $max_cat  = $sc_row['max_cat']  !== null && $sc_row['max_cat']  !== '' ? (float)$sc_row['max_cat']  : 0.0;
            $max_fat  = $sc_row['max_fat']  !== null && $sc_row['max_fat']  !== '' ? (float)$sc_row['max_fat']  : 0.0;
            $max_practical = $sc_row['max_practical'] !== null && $sc_row['max_practical'] !== '' ? (float)$sc_row['max_practical'] : 0.0;
            $max_tot = $max_ast + $max_cat + $max_fat + $max_practical;
        } else if (!empty($sc_row['max_marks'])) {
            $max_tot = (float)$sc_row['max_marks'];
            $max_ast = round($max_tot * 0.20);
            $max_cat = round($max_tot * 0.30);
            $max_fat = $max_tot - $max_ast - $max_cat;
            $max_practical = 0.0;
        }
    }
    mysqli_stmt_close($sc_stmt);
}

/*
|--------------------------------------------------------------------------
| ROSTER
|--------------------------------------------------------------------------
*/
$has_first = false;
$has_last  = false;
$has_mid   = false;
if ($r_chk = @mysqli_query($conn, "SHOW COLUMNS FROM `students` LIKE 'first_name'")) {
    $has_first = mysqli_num_rows($r_chk) > 0;
}
if ($r_chk = @mysqli_query($conn, "SHOW COLUMNS FROM `students` LIKE 'last_name'")) {
    $has_last = mysqli_num_rows($r_chk) > 0;
}
if ($r_chk = @mysqli_query($conn, "SHOW COLUMNS FROM `students` LIKE 'middle_name'")) {
    $has_mid = mysqli_num_rows($r_chk) > 0;
}

$name_col = students_name_column($conn);
$reg_col  = students_reg_column($conn);

if (!$has_first && !$has_last && $name_col === null) {
    render_blocked('Students table not usable', '<div class="ico"><i class="fas fa-table"></i></div><h1>Could not find a name column</h1><a class="btn" href="teacher-subjects.php">Back</a>');
}

if ($has_first && $has_last) {
    if ($has_mid) {
        $name_expr  = "TRIM(CONCAT_WS(' ', NULLIF(TRIM(`first_name`), ''), NULLIF(TRIM(`middle_name`), ''), NULLIF(TRIM(`last_name`), ''))) AS full_name";
        $order_expr = "`first_name` ASC, `middle_name` ASC, `last_name` ASC";
    } else {
        $name_expr  = "TRIM(CONCAT_WS(' ', NULLIF(TRIM(`first_name`), ''), NULLIF(TRIM(`last_name`), ''))) AS full_name";
        $order_expr = "`first_name` ASC, `last_name` ASC";
    }
} else {
    $name_expr  = "`{$name_col}` AS full_name";
    $order_expr = "`{$name_col}` ASC";
}
$reg_expr  = $reg_col ? ", `{$reg_col}` AS admission_no" : ", '' AS admission_no";

$students = [];
$sql = "SELECT id, {$name_expr}{$reg_expr} FROM students WHERE school_id = ? AND class_id = ? ORDER BY {$order_expr}";
$s = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($s, "ii", $school_id, $class_id);
mysqli_stmt_execute($s);
$r = mysqli_stmt_get_result($s);
while ($row = mysqli_fetch_assoc($r)) $students[] = $row;
mysqli_stmt_close($s);

/*
|--------------------------------------------------------------------------
| EXISTING MARKS
|--------------------------------------------------------------------------
*/
$marks_map = [];
if (!empty($students)) {
    $ids = array_map(fn($x) => (int)$x['id'], $students);
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $tc  = "iiiis" . str_repeat('i', count($ids));
    $params = array_merge([$school_id, $class_id, $subject_id, $selected_term, $selected_year], $ids);

    $sql = "SELECT student_id, ast, cat, fat, tot, practical FROM marks
            WHERE school_id = ? AND class_id = ? AND subject_id = ? AND term = ? AND academic_year = ? AND student_id IN ($ph)";
    $q = mysqli_prepare($conn, $sql);
    if ($q) {
        mysqli_stmt_bind_param($q, $tc, ...$params);
        mysqli_stmt_execute($q);
        $qr = mysqli_stmt_get_result($q);
        while ($row = mysqli_fetch_assoc($qr)) $marks_map[(int)$row['student_id']] = $row;
        mysqli_stmt_close($q);
    }
}

/*
|--------------------------------------------------------------------------
| GET / PRINT: MANUAL HANDWRITTEN MARKS RECORDING SHEET
|--------------------------------------------------------------------------
*/
if (isset($_GET['print_manual_sheet']) && $_GET['print_manual_sheet'] === '1') {
    $sheet_year = trim((string)($_GET['sheet_year'] ?? $selected_year));
    $sheet_term = (int)($_GET['sheet_term'] ?? $selected_term);
    if (!in_array($sheet_term, [1, 2, 3], true)) $sheet_term = 1;

    $raw_cols = $_GET['cols'] ?? ['ast', 'cat', 'fat'];
    if (!is_array($raw_cols)) $raw_cols = [$raw_cols];

    $available_cols = [
        'ast' => ['label' => 'AST', 'max' => fmt_mark($max_ast)],
        'cat' => ['label' => 'CAT', 'max' => fmt_mark($max_cat)],
        'fat' => ['label' => 'FAT', 'max' => fmt_mark($max_fat)],
    ];
    if ($max_practical > 0) {
        $available_cols['practical'] = ['label' => 'PR', 'max' => fmt_mark($max_practical)];
    }

    $chosen_cols = [];
    foreach ($raw_cols as $c) {
        $c = strtolower(trim((string)$c));
        if (isset($available_cols[$c]) && !isset($chosen_cols[$c])) {
            $chosen_cols[$c] = $available_cols[$c];
        }
    }
    if (empty($chosen_cols)) {
        $chosen_cols = $available_cols;
    }

    $doc_title = trim($class['class_name'] . ' ' . $subject['subject_name'] . ' Term ' . $sheet_term . ' ' . $sheet_year . ' Manual marks records');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($doc_title); ?></title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            @page { size: A4 portrait; margin: 12mm; }
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                font-family: 'Inter', Arial, sans-serif;
                color: #0f172a;
                background: #f1f5f9;
                padding: 20px;
                font-size: 12px;
            }
            .toolbar {
                max-width: 820px;
                margin: 0 auto 14px auto;
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                padding: 12px 16px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: wrap;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
            }
            .toolbar-title { font-weight: 700; font-size: 13.5px; color: #0f172a; }
            .toolbar-sub { font-size: 11.5px; color: #64748b; margin-top: 2px; }
            .toolbar-actions { display: flex; gap: 8px; }
            .tbtn {
                display: inline-flex; align-items: center; gap: 6px;
                padding: 9px 15px; border-radius: 8px; font-size: 13px;
                font-weight: 700; cursor: pointer; border: 1px solid #cbd5e1;
                background: #fff; color: #0f172a; text-decoration: none;
            }
            .tbtn.primary { background: #2563eb; border-color: #2563eb; color: #fff; }
            .sheet {
                max-width: 820px;
                margin: 0 auto;
                background: #ffffff;
                padding: 24px 28px;
                border: 1px solid #cbd5e1;
                box-shadow: 0 4px 18px rgba(15, 23, 42, 0.07);
            }
            .sheet-header {
                border-bottom: 2px solid #0f172a;
                padding-bottom: 12px;
                margin-bottom: 14px;
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 16px;
            }
            .school-title { font-size: 16px; font-weight: 800; text-transform: uppercase; letter-spacing: .3px; }
            .sheet-subtitle { font-size: 13.5px; font-weight: 700; color: #1e293b; margin-top: 4px; }
            .meta-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 8px 16px;
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                padding: 10px 12px;
                border-radius: 6px;
                margin-bottom: 14px;
                font-size: 11.5px;
            }
            .meta-grid div span { color: #475569; font-weight: 600; }
            .meta-grid div strong { color: #0f172a; }
            table.record-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 12px;
            }
            table.record-table th, table.record-table td {
                border: 1px solid #334155;
                padding: 7px 9px;
            }
            table.record-table thead th {
                background: #e2e8f0;
                font-weight: 800;
                text-transform: uppercase;
                font-size: 11px;
                letter-spacing: .3px;
                text-align: center;
            }
            table.record-table thead th.left { text-align: left; }
            table.record-table tbody td { height: 28px; }
            table.record-table tbody td.num { text-align: center; width: 42px; font-weight: 600; }
            table.record-table tbody td.code { width: 130px; font-weight: 600; white-space: nowrap; }
            table.record-table tbody td.name { font-weight: 600; }
            table.record-table tbody td.mark-box { width: 95px; text-align: center; }
            .sheet-footer {
                margin-top: 22px;
                display: flex;
                justify-content: space-between;
                gap: 24px;
                font-size: 11.5px;
            }
            .sig-line {
                flex: 1;
                border-top: 1px solid #334155;
                padding-top: 5px;
                margin-top: 26px;
                font-weight: 600;
            }
            @media print {
                body { background: #fff; padding: 0; }
                .toolbar { display: none !important; }
                .sheet {
                    max-width: 100%;
                    border: none;
                    box-shadow: none;
                    padding: 0;
                }
            }
        </style>
    </head>
    <body>
        <div class="toolbar">
            <div>
                <div class="toolbar-title"><?= htmlspecialchars($doc_title); ?></div>
                <div class="toolbar-sub">Click "Save / Print PDF" and choose "Save as PDF" or your printer.</div>
            </div>
            <div class="toolbar-actions">
                <button type="button" class="tbtn primary" onclick="window.print()"><i class="fas fa-print"></i> Save / Print PDF</button>
                <button type="button" class="tbtn" onclick="window.close()"><i class="fas fa-times"></i> Close</button>
            </div>
        </div>

        <div class="sheet">
            <div class="sheet-header">
                <div>
                    <div class="school-title"><?= htmlspecialchars($school_name); ?></div>
                    <div class="sheet-subtitle"><?= htmlspecialchars($doc_title); ?></div>
                </div>
                <div style="text-align:right;font-size:11px;color:#475569;">
                    <div><strong>Printed:</strong> <?= date('Y-m-d'); ?></div>
                    <div><strong>Total Students:</strong> <?= count($students); ?></div>
                </div>
            </div>

            <div class="meta-grid">
                <div><span>Class:</span> <strong><?= htmlspecialchars($class['class_name']); ?></strong></div>
                <div><span>Subject:</span> <strong><?= htmlspecialchars($subject['subject_name']); ?></strong></div>
                <div><span>Academic Year:</span> <strong><?= htmlspecialchars($sheet_year); ?></strong></div>
                <div><span>Term:</span> <strong>Term <?= $sheet_term; ?></strong></div>
                <div><span>Teacher:</span> <strong><?= htmlspecialchars($teacher_name); ?></strong></div>
                <div><span>Selected Columns:</span> <strong><?= htmlspecialchars(implode(', ', array_map(fn($x) => $x['label'] . ' (/' . $x['max'] . ')', $chosen_cols))); ?></strong></div>
            </div>

            <table class="record-table">
                <thead>
                    <tr>
                        <th style="width:42px;">#</th>
                        <th class="left" style="width:130px;">Student Code</th>
                        <th class="left">Student Name</th>
                        <?php foreach ($chosen_cols as $col_info): ?>
                            <th style="width:95px;"><?= htmlspecialchars($col_info['label']); ?> (/<?= htmlspecialchars($col_info['max']); ?>)</th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="<?= 3 + count($chosen_cols); ?>" style="text-align:center;padding:18px;color:#64748b;">No students found in this class.</td>
                        </tr>
                    <?php else: ?>
                        <?php $idx = 1; foreach ($students as $st): ?>
                            <tr>
                                <td class="num"><?= $idx++; ?></td>
                                <td class="code"><?= !empty($st['admission_no']) ? htmlspecialchars($st['admission_no']) : ('#' . (int)$st['id']); ?></td>
                                <td class="name"><?= htmlspecialchars($st['full_name']); ?></td>
                                <?php foreach ($chosen_cols as $col_info): ?>
                                    <td class="mark-box"></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="sheet-footer">
                <div class="sig-line">Teacher Signature: ___________________________</div>
                <div class="sig-line">Date: ___________________________</div>
                <div class="sig-line">DOS / Admin Stamp: ___________________________</div>
            </div>
        </div>

        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 250);
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}

/*
|--------------------------------------------------------------------------
| POST: SAVE MARKS (validated against per-component maxes & entry setting)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_marks') {
    if (!$marks_entry_open) {
        $flash = "Marks entry is currently closed by school settings. Switch marks entry on in Academic Reports settings to edit marks.";
        $flash_type = "error";
    } else {
        $rows = $_POST['marks'] ?? [];
        $save_year = $_POST['academic_year'] ?? $selected_year;
        $save_term = (int)($_POST['term'] ?? $selected_term);

        if (is_array($rows) && !empty($rows)) {
            $allowed_ids = [];
            foreach ($students as $st) $allowed_ids[(int)$st['id']] = true;

            $valid = true;
            $error_msg = "";

            foreach ($rows as $sid => $data) {
                $sid = (int)$sid;
                if ($sid <= 0 || !isset($allowed_ids[$sid])) continue;

                $ast  = isset($data['ast'])  && $data['ast']  !== '' ? (float)$data['ast']  : 0;
                $cat  = isset($data['cat'])  && $data['cat']  !== '' ? (float)$data['cat']  : 0;
                $fat  = isset($data['fat'])  && $data['fat']  !== '' ? (float)$data['fat']  : 0;
                $prac = isset($data['practical']) && $data['practical'] !== '' ? (float)$data['practical'] : 0;

                if ($ast  > $max_ast)  { $valid = false; $error_msg = "AST cannot exceed {$max_ast}.";  break; }
                if ($cat  > $max_cat)  { $valid = false; $error_msg = "CAT cannot exceed {$max_cat}.";  break; }
                if ($fat  > $max_fat)  { $valid = false; $error_msg = "FAT cannot exceed {$max_fat}.";  break; }
                if ($prac > $max_practical) { $valid = false; $error_msg = "Practical cannot exceed {$max_practical}."; break; }
            }

            if (!$valid) {
                $flash = "Error: " . $error_msg;
                $flash_type = "error";
            } else {
                $upd = mysqli_prepare($conn, "
                    INSERT INTO marks (school_id, student_id, class_id, subject_id, term, academic_year, ast, cat, fat, tot, practical)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        ast = VALUES(ast), cat = VALUES(cat), fat = VALUES(fat), tot = VALUES(tot), practical = VALUES(practical)
                ");
                if ($upd) {
                    foreach ($rows as $sid => $data) {
                        $sid = (int)$sid;
                        if ($sid <= 0 || !isset($allowed_ids[$sid])) continue;

                        $ast  = isset($data['ast'])  && $data['ast']  !== '' ? (float)$data['ast']  : 0;
                        $cat  = isset($data['cat'])  && $data['cat']  !== '' ? (float)$data['cat']  : 0;
                        $fat  = isset($data['fat'])  && $data['fat']  !== '' ? (float)$data['fat']  : 0;
                        $prac = isset($data['practical']) && $data['practical'] !== '' ? (float)$data['practical'] : 0;
                        $tot  = $ast + $cat + $fat + $prac;

                        mysqli_stmt_bind_param($upd, "iiiiisddddd",
                            $school_id, $sid, $class_id, $subject_id, $save_term, $save_year, $ast, $cat, $fat, $tot, $prac);
                        mysqli_stmt_execute($upd);
                    }
                    mysqli_stmt_close($upd);
                    $flash = "Marks successfully submitted to the database.";
                } else {
                    $flash = "Database error. Could not save.";
                    $flash_type = "error";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('educbridge-theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($subject['subject_name']); ?> — <?= htmlspecialchars($class['class_name']); ?> | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;
            --success:#10b981;--success-light:rgba(16,185,129,.1);
            --warning:#f59e0b;--warning-light:rgba(245,158,11,.12);
            --danger:#ef4444;--danger-light:rgba(239,68,68,.1);
            --sidebar-bg:#fff;--sidebar-hover:rgba(37,99,235,.06);--sidebar-active:rgba(37,99,235,.10);
            --sidebar-text:#475569;--sidebar-text-active:#0f172a;--sidebar-border:#e2e8f0;--sidebar-title:#94a3b8;
            --bg-body:#f8fafc;--bg-card:#fff;--bg-alt:#f1f5f9;
            --text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;
            --border-color:#e2e8f0;
            --shadow-md:0 4px 12px rgba(0,0,0,.07);--shadow-lg:0 20px 45px rgba(0,0,0,.08);
            --transition:all .3s cubic-bezier(.4,0,.2,1);
        }
        [data-theme="dark"]{
            --primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;
            --success:#34d399;--success-light:rgba(16,185,129,.15);
            --warning:#fbbf24;--warning-light:rgba(245,158,11,.18);
            --danger:#f87171;--danger-light:rgba(239,68,68,.15);
            --sidebar-bg:#0f172a;--sidebar-hover:rgba(255,255,255,.06);--sidebar-active:rgba(59,130,246,.18);
            --sidebar-text:#cbd5e1;--sidebar-text-active:#fff;--sidebar-border:rgba(255,255,255,.08);--sidebar-title:#94a3b8;
            --bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#1a2332;
            --text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;
            --border-color:#334155;
            --shadow-md:0 4px 12px rgba(0,0,0,.4);--shadow-lg:0 20px 45px rgba(0,0,0,.5);
        }
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
        html,body{min-height:100vh}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);overflow-x:hidden}
        .layout{display:flex;min-height:100vh}

        .sidebar{width:260px;background:var(--sidebar-bg);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;border-right:1px solid var(--sidebar-border)}
        .sidebar-header{padding:22px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px}
        .sidebar-header img{width:42px;height:42px;border-radius:50%;background:#fff;padding:2px;border:2px solid var(--sidebar-border)}
        .sidebar-brand{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;line-height:1.2}
        .sidebar-brand span{color:var(--primary)}
        .sidebar-brand small{display:block;font-size:11px;color:var(--text-muted);margin-top:2px;text-transform:uppercase;letter-spacing:.4px}
        .sidebar-nav{flex:1;padding:18px 12px;overflow-y:auto}
        .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:12px 14px 8px}
        .nav-item{display:flex;align-items:center;gap:12px;padding:11px 14px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;border-radius:10px;margin-bottom:4px;transition:var(--transition);position:relative}
        .nav-item i.nav-icon{width:20px;text-align:center;font-size:15px}
        .nav-item:hover{background:var(--sidebar-hover);color:var(--sidebar-text-active)}
        .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active)}
        .nav-item.active i.nav-icon{color:var(--primary)}
        .nav-item.active::before{content:'';position:absolute;left:0;top:8px;bottom:8px;width:3px;background:var(--primary);border-radius:0 4px 4px 0}
        .sidebar-profile{border-top:1px solid var(--sidebar-border);padding:16px 18px;display:flex;align-items:center;gap:12px}
        .sidebar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;box-shadow:0 4px 12px rgba(59,130,246,.35)}
        .sidebar-profile-info{flex:1;min-width:0}
        .sidebar-profile-info .p-name{font-size:13.5px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .sidebar-profile-info .p-role{font-size:11.5px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .sidebar-logout{width:34px;height:34px;border-radius:8px;background:var(--danger-light);color:var(--danger);display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:13px;flex-shrink:0}

        .main{flex:1;margin-left:260px;min-height:100vh;display:flex;flex-direction:column}
        .topbar{background:var(--bg-card);border-bottom:1px solid var(--border-color);padding:14px 28px;display:flex;align-items:center;justify-content:space-between;gap:16px;position:sticky;top:0;z-index:50}
        .topbar-left{display:flex;align-items:center;gap:14px}
        .hamburger{display:none;width:40px;height:40px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-body);color:var(--text-secondary);align-items:center;justify-content:center;cursor:pointer;font-size:15px}
        .page-title{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;letter-spacing:-.4px}
        .page-subtitle{font-size:13px;color:var(--text-muted);margin-top:2px}
        .topbar-actions{display:flex;align-items:center;gap:10px}
        .topbar-btn{width:42px;height:42px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:15px;transition:var(--transition);text-decoration:none}
        .topbar-btn:hover{border-color:var(--primary);color:var(--primary);transform:translateY(-1px)}
        .topbar-btn.theme-btn:hover{transform:rotate(20deg)}
        .topbar-avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;box-shadow:0 4px 12px rgba(59,130,246,.3)}

        .content{padding:28px;flex:1}

        .alert{padding:13px 16px;border-radius:10px;margin-bottom:20px;font-size:14px;display:flex;align-items:flex-start;gap:10px}
        .alert-success{background:var(--success-light);color:#059669;border:1px solid rgba(16,185,129,.25)}
        [data-theme="dark"] .alert-success{color:#34d399}
        .alert-error{background:var(--danger-light);color:#dc2626;border:1px solid rgba(239,68,68,.25)}
        [data-theme="dark"] .alert-error{color:#f87171}

        .page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px;flex-wrap:wrap}
        .page-head h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px}
        .page-head h1 i{color:var(--primary)}
        .page-head .sub{font-size:13.5px;color:var(--text-muted);margin-top:4px}
        .page-head .sub strong{color:var(--text-primary)}

        .crumbs{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--text-muted);margin-bottom:14px;flex-wrap:wrap}
        .crumbs a{color:var(--primary);text-decoration:none;font-weight:600}
        .crumbs a:hover{text-decoration:underline}
        .crumbs i.sep{font-size:9px;opacity:.6}

        .filter-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; background: var(--bg-card); border: 1px solid var(--border-color); padding: 12px 18px; border-radius: 12px; margin-bottom: 20px; }
        .filter-group { display: flex; align-items: center; gap: 8px; }
        .filter-group label { font-size: 13px; font-weight: 700; color: var(--text-secondary); }
        .filter-group select { padding: 8px 12px; border: 1.5px solid var(--border-color); border-radius: 8px; background: var(--bg-alt); font-family: inherit; font-size: 13.5px; font-weight: 600; color: var(--text-primary); outline: none; cursor: pointer; transition: var(--transition); }
        .filter-group select:focus { border-color: var(--primary); }

        .card{max-width:1240px;margin:0 auto 28px;background:var(--bg-card);border:1px solid var(--border-color);border-radius:20px;box-shadow:var(--shadow-md);overflow:hidden}
        .card-head{padding:20px 24px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:linear-gradient(135deg,rgba(37,99,235,.05),rgba(124,58,237,.03))}
        .card-head h2{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;display:flex;align-items:center;gap:10px}
        .card-head h2 i{color:var(--primary)}
        .card-body{padding:22px 24px}

        .max-config-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:18px}
        .max-config-grid .fg label{display:block;font-size:12px;font-weight:700;color:var(--text-secondary);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px}
        .max-config-grid .fg input{width:100%;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:8px;background:var(--bg-alt);color:var(--text-primary);font-family:inherit;font-size:14px;font-weight:700;text-align:center;outline:none}
        .max-config-grid .fg input:focus{border-color:var(--primary);background:var(--bg-card);box-shadow:0 0 0 3px rgba(37,99,235,.1)}
        .max-config-grid .fg input[readonly]{background:var(--primary-light);color:var(--primary);border-color:var(--primary);cursor:default}
        .max-hint{font-size:12.5px;color:var(--text-muted);margin-bottom:14px}
        .max-hint b{color:var(--text-primary)}

        .btn{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:10px;font-size:13.5px;font-weight:700;cursor:pointer;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);text-decoration:none;transition:var(--transition);font-family:inherit}
        .btn:hover{border-color:var(--primary);color:var(--primary)}
        .btn.primary{background:var(--primary);color:#fff;border-color:var(--primary);box-shadow:0 6px 18px rgba(37,99,235,.32)}
        .btn.primary:hover{background:var(--primary-dark);color:#fff}
        .btn.success{background:var(--success);color:#fff;border-color:var(--success);box-shadow:0 6px 18px rgba(16,185,129,.32)}
        .btn.success:hover{background:#059669;color:#fff}
        .btn.ghost{background:transparent}
        .btn:disabled{opacity:.55;cursor:not-allowed}

        .mode-toggle{display:inline-flex;align-items:center;gap:10px;padding:6px 8px 6px 14px;border:1.5px solid var(--border-color);border-radius:50px;background:var(--bg-card);font-size:13px;font-weight:700;color:var(--text-secondary);cursor:pointer;user-select:none}
        .mode-toggle .label{letter-spacing:.4px}
        .mode-toggle .switch{position:relative;width:44px;height:24px;border-radius:50px;background:var(--bg-alt);transition:var(--transition)}
        .mode-toggle .switch::after{content:'';position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.2);transition:var(--transition)}
        .mode-toggle.on{color:var(--primary);border-color:var(--primary);background:var(--primary-light)}
        .mode-toggle.on .switch{background:var(--primary)}
        .mode-toggle.on .switch::after{left:24px}
        .mode-toggle.locked{opacity:.65;cursor:not-allowed;border-color:var(--danger);color:var(--danger);background:var(--danger-light)}

        .table-wrap{overflow-x:auto;border:1px solid var(--border-color);border-radius:12px}
        table.marks{width:100%;border-collapse:collapse;font-size:13.5px;min-width:800px}
        table.marks thead th{
            text-align:center;padding:12px 12px;
            background:var(--bg-alt);
            font-size:11.5px;font-weight:800;color:var(--text-muted);
            text-transform:uppercase;letter-spacing:.6px;
            border-bottom:1px solid var(--border-color);white-space:nowrap
        }
        table.marks thead th.left { text-align: left; }
        table.marks tbody td{padding:11px 12px;border-bottom:1px solid var(--border-color);vertical-align:middle}
        table.marks tbody tr:last-child td{border-bottom:none}
        table.marks tbody tr:hover{background:var(--sidebar-hover)}
        table.marks td.center{text-align:center}

        .student-cell{display:flex;align-items:center;gap:10px}
        .student-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0}
        .student-name{font-weight:600}
        .student-sub{font-size:11.5px;color:var(--text-muted)}

        .mark-field{position:relative}
        .mark-field input{
            width:100%;padding:8px 8px;font-family:inherit;font-size:13px;font-weight:700;
            border:1.5px solid var(--border-color);border-radius:8px;background:var(--bg-card);
            color:var(--text-primary);text-align:center;outline:none;transition:var(--transition)
        }
        .mark-field input:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(37,99,235,.1)}
        .mark-field input[readonly]{background:var(--bg-alt);border-style:dashed;cursor:default;color:var(--text-secondary)}

        .mark-field input.tot-pass { color: var(--success); border-color: var(--success); background: var(--success-light); }
        .mark-field input.tot-warn { color: var(--warning); border-color: var(--warning); background: var(--warning-light); }
        .mark-field input.tot-fail { color: var(--danger); border-color: var(--danger); background: var(--danger-light); }

        .max-label { font-size: 10px; font-weight: 700; color: var(--text-muted); display: block; margin-top: 4px; }

        .empty{padding:40px 20px;text-align:center;color:var(--text-muted)}
        .empty i{font-size:28px;display:block;margin-bottom:10px;opacity:.6}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;backdrop-filter:blur(2px)}
        .overlay.show{display:block}

        .unsaved-banner { display: none; background: var(--warning-light); border: 1px solid rgba(245,158,11,.3); color: #b45309; padding: 10px 16px; border-radius: 10px; margin-bottom: 16px; font-size: 13px; font-weight: 600; align-items: center; gap: 10px; }
        .unsaved-banner.show { display: flex; }

        @media (max-width: 900px) { .sidebar { transform:translateX(-100%); } .sidebar.open { transform:translateX(0); } .main { margin-left:0; } .hamburger { display:flex; } }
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
            <a href="teacher-subjects.php" class="nav-item active"><i class="fas fa-book nav-icon"></i> Subjects</a>
            <a href="teacher-classes.php" class="nav-item"><i class="fas fa-layer-group nav-icon"></i> Classes</a>
            <a href="teacher-marks.php" class="nav-item"><i class="fas fa-clipboard-list nav-icon"></i> Marks</a>
            <div class="nav-section-title">Communication</div>
            <a href="teacher-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>
            <a href="teacher-events.php" class="nav-item"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>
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
            <a href="teacher-dashboard.php?logout=1" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title"><?= htmlspecialchars($subject['subject_name']); ?></div>
                    <div class="page-subtitle"><?= htmlspecialchars($class['class_name']); ?> · <?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <div class="mode-toggle <?= $marks_entry_open ? 'on' : 'locked'; ?>"
                     id="modeToggle"
                     title="<?= $marks_entry_open ? 'Marks entry is open: toggle between Edit mode and View mode' : 'Marks entry is closed in Academic Reports settings'; ?>">
                    <span class="label" id="modeLabel"><?= $marks_entry_open ? 'Edit mode' : 'Locked (View)'; ?></span>
                    <span class="switch"></span>
                </div>
                <button class="topbar-btn theme-btn" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar" title="<?= htmlspecialchars($teacher_name); ?>"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <div class="crumbs">
                <a href="teacher-subjects.php"><i class="fas fa-book"></i> Subjects</a>
                <i class="fas fa-chevron-right sep"></i>
                <span><?= htmlspecialchars($subject['subject_name']); ?></span>
                <i class="fas fa-chevron-right sep"></i>
                <span><?= htmlspecialchars($class['class_name']); ?></span>
            </div>

            <?php if ($flash !== ''): ?>
                <div class="alert alert-<?= $flash_type === 'error' ? 'error' : 'success'; ?>">
                    <i class="fas <?= $flash_type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>" style="margin-top:2px;"></i>
                    <span><?= htmlspecialchars($flash); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$marks_entry_open): ?>
                <div class="alert alert-error">
                    <i class="fas fa-lock" style="margin-top:2px;"></i>
                    <span>Marks insertion is currently closed in <strong>Academic Reports</strong> settings. You need to contact your school Admin </span>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <div>
                    <h1><i class="fas fa-pen-to-square"></i> Marks Entry</h1>
                    <div class="sub">
                        <strong><?= count($students); ?></strong> students
                        · Each module uses its own AST / CAT / FAT / PR maximums.
                        <?php if ($marks_entry_open): ?>
                            Marks insertion is <strong>OPEN</strong> — toggle <strong>Edit mode / View mode</strong> anytime.
                        <?php else: ?>
                            Marks insertion is <strong>CLOSED</strong> — viewing only.
                        <?php endif; ?>
                    </div>
                </div>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <button type="button" class="btn primary" onclick="openManualPrintModal()">
                        <i class="fas fa-print"></i> Print Manual Marks Sheet (PDF)
                    </button>
                    <a href="teacher-subjects.php" class="btn ghost"><i class="fas fa-arrow-left"></i> Back to subjects</a>
                </div>
            </div>

            <div class="unsaved-banner" id="unsavedBanner">
                <i class="fas fa-exclamation-triangle"></i> You have unsaved changes. Click "Submit & Save to DB" to secure them.
            </div>

            <!-- ================= MAX MARKS CONFIG ================= -->
            <div class="card" style="max-width:1240px;">
                <div class="card-head">
                    <h2><i class="fas fa-sliders"></i> Component Max Marks (This Module × This Class)</h2>
                </div>
                <div class="card-body">
                    <p class="max-hint">
                        Set how many marks each component is worth for <b><?= htmlspecialchars($subject['subject_name']); ?></b>
                        in <b><?= htmlspecialchars($class['class_name']); ?></b>. The <b>TOT</b> is computed automatically.
                    </p>
                    <form method="POST" action="teacher-open-class.php?class_id=<?= $class_id; ?>&subject_id=<?= $subject_id; ?>&year=<?= urlencode($selected_year); ?>&term=<?= $selected_term; ?>">
                        <input type="hidden" name="action" value="save_maxes">
                        <div class="max-config-grid">
                            <div class="fg">
                                <label>AST Max</label>
                                <input type="number" name="max_ast" step="0.01" min="0" value="<?= fmt_mark($max_ast); ?>" required oninput="recalcMaxTot()">
                            </div>
                            <div class="fg">
                                <label>CAT Max</label>
                                <input type="number" name="max_cat" step="0.01" min="0" value="<?= fmt_mark($max_cat); ?>" required oninput="recalcMaxTot()">
                            </div>
                            <div class="fg">
                                <label>FAT Max</label>
                                <input type="number" name="max_fat" step="0.01" min="0" value="<?= fmt_mark($max_fat); ?>" required oninput="recalcMaxTot()">
                            </div>
                            <div class="fg">
                                <label>Practical Max</label>
                                <input type="number" name="max_practical" step="0.01" min="0" value="<?= fmt_mark($max_practical); ?>" required oninput="recalcMaxTot()">
                            </div>
                            <div class="fg">
                                <label>Total (auto)</label>
                                <input type="text" id="totMaxDisplay" value="<?= fmt_mark($max_tot); ?>" readonly>
                            </div>
                        </div>
                        <button type="submit" class="btn primary"><i class="fas fa-save"></i> Save Max Marks</button>
                    </form>
                </div>
            </div>

            <!-- FILTER BAR -->
            <div class="filter-bar">
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt" style="color:var(--primary);margin-right:4px;"></i> Academic Year</label>
                    <select id="selectYear" onchange="updateFilters()">
                        <?php
                            $currentY = (int)date('Y');
                            for ($i = -1; $i <= 2; $i++) {
                                $y1 = $currentY + $i;
                                $y2 = $y1 + 1;
                                $val = "{$y1}-{$y2}";
                                $sel = ($selected_year === $val) ? 'selected' : '';
                                echo "<option value='{$val}' {$sel}>{$val}</option>";
                            }
                        ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-layer-group" style="color:var(--primary);margin-right:4px;"></i> Term</label>
                    <select id="selectTerm" onchange="updateFilters()">
                        <option value="1" <?= $selected_term == 1 ? 'selected' : '' ?>>Term 1</option>
                        <option value="2" <?= $selected_term == 2 ? 'selected' : '' ?>>Term 2</option>
                        <option value="3" <?= $selected_term == 3 ? 'selected' : '' ?>>Term 3</option>
                    </select>
                </div>
            </div>

            <!-- ======================= MARKS ======================= -->
            <form method="POST" action="teacher-open-class.php?class_id=<?= $class_id; ?>&subject_id=<?= $subject_id; ?>&year=<?= urlencode($selected_year); ?>&term=<?= $selected_term; ?>" id="marksForm">
                <input type="hidden" name="action" value="save_marks">
                <input type="hidden" name="academic_year" value="<?= htmlspecialchars($selected_year); ?>">
                <input type="hidden" name="term" value="<?= $selected_term; ?>">

                <div class="card">
                    <div class="card-head">
                        <h2><i class="fas fa-table-list"></i> <?= htmlspecialchars($selected_year); ?> · Term <?= $selected_term; ?></h2>
                        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                            <button type="submit" class="btn success" id="saveMarksBtn" disabled>
                                <i class="fas fa-floppy-disk"></i> Submit &amp; Save to DB
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($students)): ?>
                            <div class="empty">
                                <i class="fas fa-user-graduate"></i>
                                No students in this class yet.
                            </div>
                        <?php else: ?>
                            <div class="table-wrap">
                                <table class="marks">
                                    <thead>
                                        <tr>
                                            <th class="left" style="width:30%;">Student</th>
                                            <th>AST<br><span class="max-label">Max: <?= fmt_mark($max_ast); ?></span></th>
                                            <th>CAT<br><span class="max-label">Max: <?= fmt_mark($max_cat); ?></span></th>
                                            <th>FAT<br><span class="max-label">Max: <?= fmt_mark($max_fat); ?></span></th>
                                            <?php if ($max_practical > 0): ?>
                                            <th>PR<br><span class="max-label">Max: <?= fmt_mark($max_practical); ?></span></th>
                                            <?php endif; ?>
                                            <th>TOT<br><span class="max-label">Max: <?= fmt_mark($max_tot); ?></span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($students as $st):
                                        $sid = (int)$st['id'];
                                        $m = $marks_map[$sid] ?? [];
                                        $ast  = fmt_mark($m['ast']  ?? null);
                                        $cat  = fmt_mark($m['cat']  ?? null);
                                        $fat  = fmt_mark($m['fat']  ?? null);
                                        $tot  = fmt_mark($m['tot']  ?? null);
                                        $prac = fmt_mark($m['practical'] ?? null);
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="student-cell">
                                                    <div class="student-avatar"><?= htmlspecialchars(initials_from_name($st['full_name'])); ?></div>
                                                    <div>
                                                        <div class="student-name"><?= htmlspecialchars($st['full_name']); ?></div>
                                                        <div class="student-sub">
                                                            <?= !empty($st['admission_no']) ? 'Adm: ' . htmlspecialchars($st['admission_no']) : ('#' . $sid); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="center">
                                                <div class="mark-field">
                                                    <input type="number" step="0.01" min="0" max="<?= fmt_mark($max_ast) ?>"
                                                           name="marks[<?= $sid; ?>][ast]"
                                                           value="<?= htmlspecialchars($ast); ?>" placeholder="—" <?= $marks_entry_open ? '' : 'readonly'; ?>
                                                           oninput="enforceMax(this); calcTot(this)">
                                                </div>
                                            </td>
                                            <td class="center">
                                                <div class="mark-field">
                                                    <input type="number" step="0.01" min="0" max="<?= fmt_mark($max_cat) ?>"
                                                           name="marks[<?= $sid; ?>][cat]"
                                                           value="<?= htmlspecialchars($cat); ?>" placeholder="—" <?= $marks_entry_open ? '' : 'readonly'; ?>
                                                           oninput="enforceMax(this); calcTot(this)">
                                                </div>
                                            </td>
                                            <td class="center">
                                                <div class="mark-field">
                                                    <input type="number" step="0.01" min="0" max="<?= fmt_mark($max_fat) ?>"
                                                           name="marks[<?= $sid; ?>][fat]"
                                                           value="<?= htmlspecialchars($fat); ?>" placeholder="—" <?= $marks_entry_open ? '' : 'readonly'; ?>
                                                           oninput="enforceMax(this); calcTot(this)">
                                                </div>
                                            </td>
                                            <?php if ($max_practical > 0): ?>
                                            <td class="center">
                                                <div class="mark-field">
                                                    <input type="number" step="0.01" min="0" max="<?= fmt_mark($max_practical) ?>"
                                                           name="marks[<?= $sid; ?>][practical]"
                                                           value="<?= htmlspecialchars($prac); ?>" placeholder="—" <?= $marks_entry_open ? '' : 'readonly'; ?>
                                                           oninput="enforceMax(this); calcTot(this)">
                                                </div>
                                            </td>
                                            <?php endif; ?>
                                            <td class="center">
                                                <div class="mark-field">
                                                    <input type="number" step="0.01" min="0" max="<?= fmt_mark($max_tot) ?>"
                                                           name="marks[<?= $sid; ?>][tot]"
                                                           value="<?= htmlspecialchars($tot); ?>" placeholder="—" readonly
                                                           class="tot-input">
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </form>

        </main>
    </div>
</div>

<script>
    const MAX_AST = <?= (float)$max_ast ?>;
    const MAX_CAT = <?= (float)$max_cat ?>;
    const MAX_FAT = <?= (float)$max_fat ?>;
    const MAX_PRAC = <?= (float)$max_practical ?>;
    const MAX_TOT = <?= (float)$max_tot ?>;
    const HAS_PR = MAX_PRAC > 0;
    const MARKS_ENTRY_OPEN = <?= $marks_entry_open ? 'true' : 'false' ?>;

    let isEditMode = MARKS_ENTRY_OPEN;
    let isDirty = false;

    /* THEME */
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

    /* SIDEBAR */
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

    /* MAX CONFIG: live total */
    function recalcMaxTot() {
        const a = parseFloat(document.querySelector('input[name="max_ast"]').value) || 0;
        const c = parseFloat(document.querySelector('input[name="max_cat"]').value) || 0;
        const f = parseFloat(document.querySelector('input[name="max_fat"]').value) || 0;
        const p = parseFloat(document.querySelector('input[name="max_practical"]').value) || 0;
        const tot = a + c + f + p;
        document.getElementById('totMaxDisplay').value = tot.toFixed(2).replace(/\.00$/, '');
    }

    /* FILTERS */
    function updateFilters() {
        if (isDirty) {
            if (!confirm("You have unsaved marks. If you change Year/Term now, your current entries will be lost. Continue?")) {
                return;
            }
        }
        const year = document.getElementById('selectYear').value;
        const term = document.getElementById('selectTerm').value;
        const url = new URL(window.location.href);
        url.searchParams.set('year', year);
        url.searchParams.set('term', term);
        window.location.href = url.toString();
    }

    /* EDIT MODE (allowed when marks entry is open in Academic Reports settings) */
    const modeToggle   = document.getElementById('modeToggle');
    const modeLabel    = document.getElementById('modeLabel');
    const saveMarksBtn = document.getElementById('saveMarksBtn');
    const unsavedBanner = document.getElementById('unsavedBanner');

    function setEditMode(on) {
        if (!MARKS_ENTRY_OPEN) {
            isEditMode = false;
            modeToggle.classList.remove('on');
            modeToggle.classList.add('locked');
            modeLabel.textContent = 'Locked (View)';
            document.querySelectorAll('.mark-field input').forEach(inp => {
                if (!inp.classList.contains('tot-input')) inp.readOnly = true;
            });
            saveMarksBtn.disabled = true;
            return;
        }

        isEditMode = on;
        modeToggle.classList.remove('locked');
        modeToggle.classList.toggle('on', on);
        modeLabel.textContent = on ? 'Edit mode' : 'View mode';

        document.querySelectorAll('.mark-field input').forEach(inp => {
            if (!inp.classList.contains('tot-input')) inp.readOnly = !on;
        });

        saveMarksBtn.disabled = !isDirty;
    }

    modeToggle.addEventListener('click', () => {
        if (!MARKS_ENTRY_OPEN) {
            alert('Marks insertion is currently closed in Academic Reports settings.');
            return;
        }
        setEditMode(!modeToggle.classList.contains('on'));
    });

    setEditMode(MARKS_ENTRY_OPEN);

    /* ENFORCE MAX */
    function enforceMax(input) {
        const max = parseFloat(input.getAttribute('max'));
        if (input.value !== '' && parseFloat(input.value) > max) {
            input.value = max;
            input.style.borderColor = 'var(--danger)';
            input.style.background = 'var(--danger-light)';
            setTimeout(() => {
                input.style.borderColor = '';
                input.style.background = '';
            }, 500);
        }
    }

    /* AUTO CALC TOT */
    function calcTot(input) {
        if (!MARKS_ENTRY_OPEN || !isEditMode) return;
        isDirty = true;
        unsavedBanner.classList.add('show');
        saveMarksBtn.disabled = false;

        const tr = input.closest('tr');
        const ast = parseFloat(tr.querySelector('input[name$="[ast]"]').value) || 0;
        const cat = parseFloat(tr.querySelector('input[name$="[cat]"]').value) || 0;
        const fat = parseFloat(tr.querySelector('input[name$="[fat]"]').value) || 0;
        const pracInput = tr.querySelector('input[name$="[practical]"]');
        const prac = pracInput ? (parseFloat(pracInput.value) || 0) : 0;

        const totInput = tr.querySelector('input[name$="[tot]"]');
        let tot = ast + cat + fat + prac;
        if (tot > MAX_TOT) tot = MAX_TOT;

        totInput.value = tot.toFixed(2).replace(/\.00$/, '');

        totInput.classList.remove('tot-pass', 'tot-warn', 'tot-fail');
        if (tot >= (MAX_TOT * 0.5)) totInput.classList.add('tot-pass');
        else if (tot >= (MAX_TOT * 0.3)) totInput.classList.add('tot-warn');
        else if (tot > 0) totInput.classList.add('tot-fail');
    }

    /* WARN ON LEAVE */
    window.addEventListener('beforeunload', function (e) {
        if (isDirty) { e.preventDefault(); e.returnValue = ''; }
    });

    /* SUBMIT GUARD */
    document.getElementById('marksForm')?.addEventListener('submit', function(){
        isDirty = false;
        saveMarksBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving to DB...';
        saveMarksBtn.disabled = true;
    });
</script>


<!-- ================= MANUAL MARKS RECORDING PRINT MODAL ================= -->
<div id="manualPrintModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:200;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px);">
    <div style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:18px;max-width:480px;width:100%;box-shadow:var(--shadow-lg);overflow:hidden;">
        <div style="padding:18px 22px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;background:linear-gradient(135deg,rgba(37,99,235,.06),rgba(124,58,237,.04));">
            <h3 style="font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;display:flex;align-items:center;gap:9px;margin:0;">
                <i class="fas fa-file-pdf" style="color:var(--primary);"></i> Print Handwritten Marks Sheet
            </h3>
            <button type="button" onclick="closeManualPrintModal()" style="background:none;border:none;font-size:18px;color:var(--text-muted);cursor:pointer;">&times;</button>
        </div>
        <form method="GET" action="teacher-open-class.php" target="_blank" id="manualPrintForm" style="padding:20px 22px;">
            <input type="hidden" name="class_id" value="<?= $class_id; ?>">
            <input type="hidden" name="subject_id" value="<?= $subject_id; ?>">
            <input type="hidden" name="print_manual_sheet" value="1">

            <div style="margin-bottom:14px;">
                <label style="display:block;font-size:12.5px;font-weight:700;color:var(--text-secondary);margin-bottom:6px;">Academic Year</label>
                <select name="sheet_year" style="width:100%;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-family:inherit;font-size:13.5px;font-weight:600;">
                    <?php
                        $currentY = (int)date('Y');
                        for ($i = -1; $i <= 2; $i++) {
                            $y1 = $currentY + $i;
                            $y2 = $y1 + 1;
                            $val = "{$y1}-{$y2}";
                            $sel = ($selected_year === $val) ? 'selected' : '';
                            echo "<option value='{$val}' {$sel}>{$val}</option>";
                        }
                    ?>
                </select>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:12.5px;font-weight:700;color:var(--text-secondary);margin-bottom:6px;">Select Term</label>
                <select name="sheet_term" style="width:100%;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-family:inherit;font-size:13.5px;font-weight:600;">
                    <option value="1" <?= $selected_term == 1 ? 'selected' : ''; ?>>Term 1</option>
                    <option value="2" <?= $selected_term == 2 ? 'selected' : ''; ?>>Term 2</option>
                    <option value="3" <?= $selected_term == 3 ? 'selected' : ''; ?>>Term 3</option>
                </select>
            </div>

            <div style="margin-bottom:18px;">
                <label style="display:block;font-size:12.5px;font-weight:700;color:var(--text-secondary);margin-bottom:8px;">Select Assessment Columns to Include</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <label style="display:flex;align-items:center;gap:9px;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);cursor:pointer;font-size:13px;font-weight:700;">
                        <input type="checkbox" name="cols[]" value="ast" checked style="width:16px;height:16px;accent-color:var(--primary);">
                        <span>AST (/<?= fmt_mark($max_ast); ?>)</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:9px;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);cursor:pointer;font-size:13px;font-weight:700;">
                        <input type="checkbox" name="cols[]" value="cat" checked style="width:16px;height:16px;accent-color:var(--primary);">
                        <span>CAT (/<?= fmt_mark($max_cat); ?>)</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:9px;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);cursor:pointer;font-size:13px;font-weight:700;">
                        <input type="checkbox" name="cols[]" value="fat" checked style="width:16px;height:16px;accent-color:var(--primary);">
                        <span>FAT (/<?= fmt_mark($max_fat); ?>)</span>
                    </label>
                    <?php if ($max_practical > 0): ?>
                    <label style="display:flex;align-items:center;gap:9px;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);cursor:pointer;font-size:13px;font-weight:700;">
                        <input type="checkbox" name="cols[]" value="practical" checked style="width:16px;height:16px;accent-color:var(--primary);">
                        <span>PR (/<?= fmt_mark($max_practical); ?>)</span>
                    </label>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="btn ghost" onclick="closeManualPrintModal()">Cancel</button>
                <button type="submit" class="btn primary"><i class="fas fa-print"></i> Generate PDF Sheet</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openManualPrintModal() {
        const m = document.getElementById('manualPrintModal');
        if (m) m.style.display = 'flex';
    }
    function closeManualPrintModal() {
        const m = document.getElementById('manualPrintModal');
        if (m) m.style.display = 'none';
    }
    document.getElementById('manualPrintModal')?.addEventListener('click', function(e) {
        if (e.target === this) closeManualPrintModal();
    });
    document.getElementById('manualPrintForm')?.addEventListener('submit', function(e) {
        const checked = this.querySelectorAll('input[name="cols[]"]:checked');
        if (checked.length === 0) {
            e.preventDefault();
            alert('Please select at least one column (AST, CAT, or FAT).');
            return;
        }
        closeManualPrintModal();
    });
</script>
</body>
</html>