<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['parent_verified']) || empty($_SESSION['parent_student_id'])) {
    header("Location: parent-login.php");
    exit;
}

$student_id   = (int) $_SESSION['parent_student_id'];
$student_code = $_SESSION['parent_student_code'] ?? '';
$school_id    = (int) ($_SESSION['parent_school_id'] ?? 0);
$roles        = $_SESSION['parent_roles'] ?? [];
$parent_id    = (int) ($_SESSION['parent_id'] ?? 0);

/* ---------- CSRF for AJAX calls ---------- */
if (empty($_SESSION['parent_csrf'])) {
    $_SESSION['parent_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['parent_csrf'];

/* ---------- helpers ---------- */
function col_exists($conn, $table, $col) {
    $t = mysqli_real_escape_string($conn, $table);
    $c = mysqli_real_escape_string($conn, $col);
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return ($r && mysqli_num_rows($r) > 0);
}

function table_exists($conn, $table) {
    $t = mysqli_real_escape_string($conn, $table);
    $r = @mysqli_query($conn, "SHOW TABLES LIKE '{$t}'");
    return ($r && mysqli_num_rows($r) > 0);
}

/* ---------- Mark an announcement as read (AJAX) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
    header('Content-Type: application/json');
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        echo json_encode(['ok' => false]);
        exit;
    }
    $aid = (int) ($_POST['announcement_id'] ?? 0);
    $ok  = false;
    if ($aid > 0 && table_exists($conn, 'school_announcement_recipients')) {
        // Uses parent_id if available in session; adjust recipient_id binding if your table stores student_id
        $recipient_lookup_id = $parent_id > 0 ? $parent_id : $student_id;
        $u = mysqli_prepare($conn, "
            UPDATE school_announcement_recipients
            SET is_read = 1
            WHERE announcement_id = ? AND recipient_type = 'parent' AND recipient_id = ?
        ");
        if ($u) {
            mysqli_stmt_bind_param($u, "ii", $aid, $recipient_lookup_id);
            $ok = mysqli_stmt_execute($u);
            mysqli_stmt_close($u);
        }
    }
    echo json_encode(['ok' => (bool) $ok]);
    exit;
}

function fmt_mark($v) {
    if ($v === null || $v === '') return '-';
    $s = number_format((float) $v, 1, '.', '');
    return rtrim(rtrim($s, '0'), '.');
}

function fmt_date($dt) {
    if (!$dt) return '';
    $ts = strtotime($dt);
    return $ts ? date('M j, Y', $ts) : $dt;
}

function rank_map(array $scores) {
    arsort($scores);
    $rank = [];
    $pos  = 0;
    $prev = null;
    $i    = 0;
    foreach ($scores as $sid => $sc) {
        $i++;
        if ($prev === null || abs($sc - $prev) > 0.0001) {
            $pos  = $i;
            $prev = $sc;
        }
        $rank[$sid] = $pos;
    }
    return $rank;
}

/* ---------- read-only defaults (no settings feature on parent dashboard) ---------- */
$current_year = date('Y') . '-' . (date('Y') + 1);
$pass_mark    = 50.0;
$fail_label   = 'Repeat';
$allow_print  = false;

if (table_exists($conn, 'school_settings') && $school_id > 0) {
    $sq = mysqli_prepare($conn, "SELECT setting_key, setting_value FROM school_settings WHERE school_id = ?");
    if ($sq) {
        mysqli_stmt_bind_param($sq, "i", $school_id);
        mysqli_stmt_execute($sq);
        $sr = mysqli_stmt_get_result($sq);
        while ($row = mysqli_fetch_assoc($sr)) {
            if ($row['setting_key'] === 'current_academic_year' && !empty($row['setting_value'])) {
                $current_year = $row['setting_value'];
            }
            if ($row['setting_key'] === 'promotion_pass_mark' && is_numeric($row['setting_value'])) {
                $pass_mark = (float) $row['setting_value'];
            }
            if ($row['setting_key'] === 'fail_action' && !empty($row['setting_value'])) {
                $fail_map = [
                    'repeat'         => 'Repeat',
                    'suspended'      => 'Suspended',
                    'second_sitting' => '2nd Sitting',
                ];
                $fail_label = $fail_map[$row['setting_value']] ?? ucfirst(str_replace('_', ' ', $row['setting_value']));
            }
            if ($row['setting_key'] === 'allow_parent_print') {
                $allow_print = ((int) $row['setting_value']) === 1;
            }
        }
        mysqli_stmt_close($sq);
    }
}

/* ---------- student ---------- */
$student = null;
$st = mysqli_prepare($conn, "
    SELECT s.*, c.class_name, c.level AS class_level, c.room AS class_room, c.section, c.year_of_study AS class_yos
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id
    WHERE s.id = ? AND s.school_id = ?
    LIMIT 1
");
if ($st) {
    mysqli_stmt_bind_param($st, "ii", $student_id, $school_id);
    mysqli_stmt_execute($st);
    $student = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
}
if (!$student) {
    session_destroy();
    header("Location: parent-login.php");
    exit;
}

/* --- FETCH STUDENT PHOTO --- */
$student_photo = $student['avatar'] ?? '';
$has_photo = false;
if (!empty($student_photo) && file_exists($student_photo)) {
    $has_photo = true;
}
/* --------------------------- */

/* Resolve active class_id from students.class_id or matching class_name / year_of_study */
$active_class_id = (int) ($student['class_id'] ?? 0);
if ($active_class_id === 0 && table_exists($conn, 'classes')) {
    $lookup_val = trim((string) ($student['year_of_study'] ?? $student['class_name'] ?? ''));
    if ($lookup_val !== '') {
        $cq = mysqli_prepare($conn, "
            SELECT id, class_name, level, room, section
            FROM classes
            WHERE school_id = ?
              AND (LOWER(TRIM(class_name)) = LOWER(?) OR LOWER(TRIM(year_of_study)) = LOWER(?))
            LIMIT 1
        ");
        if ($cq) {
            mysqli_stmt_bind_param($cq, "iss", $school_id, $lookup_val, $lookup_val);
            mysqli_stmt_execute($cq);
            if ($crow = mysqli_fetch_assoc(mysqli_stmt_get_result($cq))) {
                $active_class_id        = (int) $crow['id'];
                $student['class_id']    = $active_class_id;
                $student['class_name']  = $crow['class_name'];
                $student['class_level'] = $crow['level'];
                $student['class_room']  = $crow['room'];
                $student['section']     = $crow['section'];
            }
            mysqli_stmt_close($cq);
        }
    }
}

/* ---------- school ---------- */
$school = ['name' => 'School', 'school_code' => '', 'district' => '', 'province' => '', 'phone' => '', 'email' => '', 'admin_name' => ''];
if (table_exists($conn, 'schools') && $school_id > 0) {
    $sq = mysqli_prepare($conn, "SELECT id, name, school_code, district, province, phone, email, admin_name FROM schools WHERE id = ? LIMIT 1");
    if ($sq) {
        mysqli_stmt_bind_param($sq, "i", $school_id);
        mysqli_stmt_execute($sq);
        $srow = mysqli_fetch_assoc(mysqli_stmt_get_result($sq));
        if ($srow) $school = array_merge($school, $srow);
        mysqli_stmt_close($sq);
    }
}

/* ---------- available academic years & term/period filter ---------- */
$mark_years = [];
if (table_exists($conn, 'marks')) {
    $yq = mysqli_prepare($conn, "
        SELECT DISTINCT academic_year
        FROM marks
        WHERE school_id = ? AND student_id = ? AND academic_year IS NOT NULL AND academic_year <> ''
        ORDER BY academic_year DESC
    ");
    if ($yq) {
        mysqli_stmt_bind_param($yq, "ii", $school_id, $student_id);
        mysqli_stmt_execute($yq);
        $yr = mysqli_stmt_get_result($yq);
        while ($row = mysqli_fetch_assoc($yr)) {
            $mark_years[] = $row['academic_year'];
        }
        mysqli_stmt_close($yq);
    }
}

$years = array_values(array_unique(array_merge(
    $mark_years,
    [$current_year, $student['academic_year'] ?? '', '2025-2026', '2026-2027']
)));
$years = array_values(array_filter($years, fn($y) => trim((string)$y) !== ''));
rsort($years);

$selected_year = trim($_GET['year'] ?? '');
if ($selected_year === '' || !in_array($selected_year, $years, true)) {
    if (!empty($mark_years)) {
        $selected_year = $mark_years[0];
    } elseif (in_array($current_year, $years, true)) {
        $selected_year = $current_year;
    } else {
        $selected_year = $years[0] ?? $current_year;
    }
}

$period_options = [
    'annual' => 'All Terms (Annual Summary)',
    '1,2,3'  => 'All Terms (Terms 1 + 2 + 3)',
    '1'      => 'Term 1 Only',
    '2'      => 'Term 2 Only',
    '3'      => 'Term 3 Only',
    '1,2'    => 'Terms 1 + 2',
    '1,3'    => 'Terms 1 + 3',
    '2,3'    => 'Terms 2 + 3',
];
$selected_period = trim($_GET['period'] ?? 'annual');
if (!isset($period_options[$selected_period])) {
    $selected_period = 'annual';
}

$is_annual          = ($selected_period === 'annual');
$term_list          = $is_annual ? [1, 2, 3] : array_map('intval', explode(',', $selected_period));
$multi_term         = count($term_list) > 1;
$annual_terms_count = $is_annual ? 3 : count($term_list);

/* ---------- fetch student marks for selected academic year ---------- */
$student_marks    = [];
$mark_subject_ids = [];
$raw_mark_rows    = 0;
$valid_mark_rows  = 0;

if (table_exists($conn, 'marks')) {
    $has_prac_col = col_exists($conn, 'marks', 'practical');
    $prac_sel     = $has_prac_col ? "COALESCE(practical, 0) AS practical" : "0 AS practical";
    $mq = mysqli_prepare($conn, "
        SELECT subject_id, class_id, term,
               COALESCE(ast, 0) AS ast,
               COALESCE(cat, 0) AS cat,
               COALESCE(fat, 0) AS fat,
               $prac_sel,
               COALESCE(tot, 0) AS tot
        FROM marks
        WHERE school_id = ? AND student_id = ? AND academic_year = ?
    ");
    if ($mq) {
        mysqli_stmt_bind_param($mq, "iis", $school_id, $student_id, $selected_year);
        mysqli_stmt_execute($mq);
        $mr = mysqli_stmt_get_result($mq);
        while ($row = mysqli_fetch_assoc($mr)) {
            $raw_mark_rows++;
            $sub_m = (int) $row['subject_id'];
            $trm_m = (int) $row['term'];
            $mark_subject_ids[$sub_m] = true;
            $comp_sum = (float) $row['ast'] + (float) $row['cat'] + (float) $row['fat'] + (float) $row['practical'];
            $tot_val  = (float) $row['tot'];
            if ($comp_sum > 0 || $tot_val > 0) {
                $valid_mark_rows++;
                $student_marks[$sub_m][$trm_m] = [
                    'ast'       => (float) $row['ast'],
                    'cat'       => (float) $row['cat'],
                    'fat'       => (float) $row['fat'],
                    'practical' => (float) $row['practical'],
                    'tot'       => ($comp_sum > 0) ? $comp_sum : $tot_val,
                ];
            }
        }
        mysqli_stmt_close($mq);
    }
}

/* ---------- subjects studied by the child's class ---------- */
$has_sc         = table_exists($conn, 'subject_classes');
$has_components = $has_sc && col_exists($conn, 'subject_classes', 'max_ast');
$has_status     = col_exists($conn, 'subjects', 'status');
$has_sub_class  = col_exists($conn, 'subjects', 'class_id');
$has_sub_level  = col_exists($conn, 'subjects', 'level');
$has_sub_levels = col_exists($conn, 'subjects', 'levels');

$raw_subjects   = [];
$subject_source = 'none';

if ($has_sc && $active_class_id > 0) {
    $comp_cols = $has_components
        ? "sc.max_ast, sc.max_cat, sc.max_fat, sc.max_practical"
        : "NULL AS max_ast, NULL AS max_cat, NULL AS max_fat, NULL AS max_practical";
    $status_sql = $has_status ? " AND (s.status = 'active' OR s.status IS NULL OR s.status = '')" : "";

    $sc_stmt = mysqli_prepare($conn, "
        SELECT s.id, s.subject_name, s.subject_code,
               COALESCE(NULLIF(sc.max_marks, 0), NULLIF(s.max_marks, 0), 100) AS max_marks,
               $comp_cols
        FROM subject_classes sc
        INNER JOIN subjects s
                ON s.id = sc.subject_id
               AND s.school_id = sc.school_id
        WHERE sc.school_id = ? AND sc.class_id = ?
        $status_sql
    ");
    if ($sc_stmt) {
        mysqli_stmt_bind_param($sc_stmt, "ii", $school_id, $active_class_id);
        mysqli_stmt_execute($sc_stmt);
        $sc_res = mysqli_stmt_get_result($sc_stmt);
        while ($row = mysqli_fetch_assoc($sc_res)) {
            $raw_subjects[(int) $row['id']] = $row;
        }
        mysqli_stmt_close($sc_stmt);
    }
    if (!empty($raw_subjects)) {
        $subject_source = 'subject_classes (class_id = ' . $active_class_id . ')';
    }
}

/* Fallback 1: direct subjects.class_id if subject_classes had no rows for this class */
if (empty($raw_subjects) && $has_sub_class && $active_class_id > 0) {
    $status_sql = $has_status ? " AND (s.status = 'active' OR s.status IS NULL OR s.status = '')" : "";
    $fc_stmt = mysqli_prepare($conn, "
        SELECT s.id, s.subject_name, s.subject_code,
               COALESCE(NULLIF(s.max_marks, 0), 100) AS max_marks,
               NULL AS max_ast, NULL AS max_cat, NULL AS max_fat, NULL AS max_practical
        FROM subjects s
        WHERE s.school_id = ? AND s.class_id = ?
        $status_sql
    ");
    if ($fc_stmt) {
        mysqli_stmt_bind_param($fc_stmt, "ii", $school_id, $active_class_id);
        mysqli_stmt_execute($fc_stmt);
        $fc_res = mysqli_stmt_get_result($fc_stmt);
        while ($row = mysqli_fetch_assoc($fc_res)) {
            $raw_subjects[(int) $row['id']] = $row;
        }
        mysqli_stmt_close($fc_stmt);
    }
    if (!empty($raw_subjects)) {
        $subject_source = 'subjects.class_id = ' . $active_class_id;
    }
}

/* Fallback 2: match subjects by class level (e.g., Nursery) when class has no direct subject_classes rows */
if (empty($raw_subjects)) {
    $raw_level = trim((string) ($student['class_level'] ?? $student['level'] ?? ''));
    if ($raw_level === '' && !empty($student['class_name'])) {
        if (stripos($student['class_name'], 'nursery') !== false) $raw_level = 'Nursery';
        elseif (stripos($student['class_name'], 'primary') !== false || preg_match('/\bP[1-6]\b/i', $student['class_name'])) $raw_level = 'Primary';
        elseif (preg_match('/\bS[1-3]\b/i', $student['class_name'])) $raw_level = 'O_Level';
        elseif (preg_match('/\bS[4-6]\b/i', $student['class_name'])) $raw_level = 'A_Level';
    }
    $norm_level = strtolower(str_replace([' ', "'", '-'], '_', $raw_level));
    if ($norm_level !== '' && ($has_sub_level || $has_sub_levels)) {
        $like_compact = '%' . str_replace('_', '', $norm_level) . '%';
        $like_spaced  = '%' . str_replace('_', ' ', $norm_level) . '%';
        $conds  = [];
        $params = [$school_id];
        $types  = 'i';

        if ($has_sub_level) {
            $conds[]  = "(LOWER(REPLACE(REPLACE(s.level, ' ', '_'), '''', '')) = ? OR LOWER(s.level) LIKE ? OR LOWER(s.level) LIKE ?)";
            $params[] = $norm_level;
            $params[] = $like_compact;
            $params[] = $like_spaced;
            $types   .= 'sss';
        }
        if ($has_sub_levels) {
            $conds[]  = "(LOWER(REPLACE(REPLACE(s.levels, ' ', '_'), '''', '')) LIKE ? OR LOWER(s.levels) LIKE ? OR LOWER(s.levels) LIKE ?)";
            $params[] = '%' . $norm_level . '%';
            $params[] = $like_compact;
            $params[] = $like_spaced;
            $types   .= 'sss';
        }
        $status_sql = $has_status ? " AND (s.status = 'active' OR s.status IS NULL OR s.status = '')" : "";
        $lv_sql = "
            SELECT s.id, s.subject_name, s.subject_code,
                   COALESCE(NULLIF(s.max_marks, 0), 100) AS max_marks,
                   NULL AS max_ast, NULL AS max_cat, NULL AS max_fat, NULL AS max_practical
            FROM subjects s
            WHERE s.school_id = ? AND (" . implode(" OR ", $conds) . ")
            $status_sql
        ";
        $lv_stmt = mysqli_prepare($conn, $lv_sql);
        if ($lv_stmt) {
            mysqli_stmt_bind_param($lv_stmt, $types, ...$params);
            mysqli_stmt_execute($lv_stmt);
            $lv_res = mysqli_stmt_get_result($lv_stmt);
            while ($row = mysqli_fetch_assoc($lv_res)) {
                $raw_subjects[(int) $row['id']] = $row;
            }
            mysqli_stmt_close($lv_stmt);
        }
        if (!empty($raw_subjects)) {
            $subject_source = 'level fallback (' . $raw_level . ')';
        }
    }
}

/* Also include any subject that has marks recorded for this student in selected_year */
if (!empty($mark_subject_ids)) {
    $missing_ids = array_values(array_diff(array_keys($mark_subject_ids), array_keys($raw_subjects)));
    if (!empty($missing_ids)) {
        $in_list = implode(',', array_map('intval', $missing_ids));
        $ex_q = mysqli_query($conn, "
            SELECT id, subject_name, subject_code,
                   COALESCE(NULLIF(max_marks, 0), 100) AS max_marks,
                   NULL AS max_ast, NULL AS max_cat, NULL AS max_fat, NULL AS max_practical
            FROM subjects
            WHERE school_id = $school_id AND id IN ($in_list)
        ");
        if ($ex_q) {
            while ($row = mysqli_fetch_assoc($ex_q)) {
                $raw_subjects[(int) $row['id']] = $row;
            }
        }
    }
}

/* Sort subjects alphabetically and normalize component maxes (AST, CAT, FAT, PR, TOT) */
uasort($raw_subjects, fn($a, $b) => strcasecmp($a['subject_name'], $b['subject_name']));
$subjects = [];
foreach ($raw_subjects as $id => $row) {
    $mx = (float) $row['max_marks'];
    $has_components_row =
           ($row['max_ast']       !== null && $row['max_ast']       !== '')
        || ($row['max_cat']       !== null && $row['max_cat']       !== '')
        || ($row['max_fat']       !== null && $row['max_fat']       !== '')
        || ($row['max_practical'] !== null && $row['max_practical'] !== '');

    if ($has_components_row) {
        $ast  = (float) ($row['max_ast']       ?? 0);
        $cat  = (float) ($row['max_cat']       ?? 0);
        $fat  = (float) ($row['max_fat']       ?? 0);
        $prac = (float) ($row['max_practical'] ?? 0);
        $tot  = $ast + $cat + $fat + $prac;
        if ($tot <= 0) {
            $tot = $mx;
        }
    } else {
        $ast  = (float) round($mx * 0.20);
        $cat  = (float) round($mx * 0.30);
        $fat  = $mx - $ast - $cat;
        $prac = 0.0;
        $tot  = $mx;
    }

    $subjects[(int) $id] = [
        'name'          => $row['subject_name'],
        'code'          => $row['subject_code'] ?? '',
        'max'           => $tot,
        'max_ast'       => $ast,
        'max_cat'       => $cat,
        'max_fat'       => $fat,
        'max_practical' => $prac,
    ];
}

/* ---------- class cohort marks & position analysis ---------- */
$class_students = [];
$class_marks    = [];
if ($active_class_id > 0 && table_exists($conn, 'students')) {
    $cs_stmt = mysqli_prepare($conn, "SELECT id FROM students WHERE school_id = ? AND class_id = ?");
    if ($cs_stmt) {
        mysqli_stmt_bind_param($cs_stmt, "ii", $school_id, $active_class_id);
        mysqli_stmt_execute($cs_stmt);
        $cs_res = mysqli_stmt_get_result($cs_stmt);
        while ($row = mysqli_fetch_assoc($cs_res)) {
            $class_students[] = (int) $row['id'];
        }
        mysqli_stmt_close($cs_stmt);
    }
}
if (!in_array($student_id, $class_students, true)) {
    $class_students[] = $student_id;
}
$class_size = count($class_students);

if (!empty($class_students) && !empty($subjects) && table_exists($conn, 'marks')) {
    $has_prac_c = col_exists($conn, 'marks', 'practical');
    $prac_c_sel = $has_prac_c ? "COALESCE(practical, 0) AS practical" : "0 AS practical";
    $in_st      = implode(',', array_map('intval', $class_students));
    $cm_stmt = mysqli_prepare($conn, "
        SELECT student_id, subject_id, term,
               COALESCE(ast, 0) AS ast,
               COALESCE(cat, 0) AS cat,
               COALESCE(fat, 0) AS fat,
               $prac_c_sel,
               COALESCE(tot, 0) AS tot
        FROM marks
        WHERE school_id = ? AND academic_year = ? AND student_id IN ($in_st)
    ");
    if ($cm_stmt) {
        mysqli_stmt_bind_param($cm_stmt, "is", $school_id, $selected_year);
        mysqli_stmt_execute($cm_stmt);
        $cm_res = mysqli_stmt_get_result($cm_stmt);
        while ($row = mysqli_fetch_assoc($cm_res)) {
            $csid = (int) $row['student_id'];
            $csub = (int) $row['subject_id'];
            $ctrm = (int) $row['term'];
            $csum = (float) $row['ast'] + (float) $row['cat'] + (float) $row['fat'] + (float) $row['practical'];
            $ctot = ($csum > 0) ? $csum : (float) $row['tot'];
            if ($ctot > 0) {
                $class_marks[$csid][$csub][$ctrm] = $ctot;
            }
        }
        mysqli_stmt_close($cm_stmt);
    }
}

$term_max = 0.0;
$sum_ast = 0.0;
$sum_cat = 0.0;
$sum_fat = 0.0;
$sum_practical = 0.0;
foreach ($subjects as $s) {
    $term_max      += $s['max'];
    $sum_ast       += $s['max_ast'];
    $sum_cat       += $s['max_cat'];
    $sum_fat       += $s['max_fat'];
    $sum_practical += $s['max_practical'];
}
$annual_grand_max = $term_max * $annual_terms_count;

$calc = [];
$term_has_any = [1 => false, 2 => false, 3 => false];

foreach ($class_students as $csid) {
    $st_m = ($csid === $student_id)
        ? array_map(fn($byTerm) => array_map(fn($m) => $m['tot'], $byTerm), $student_marks)
        : ($class_marks[$csid] ?? []);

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
            $v = $st_m[$sub_id][$t] ?? null;
            $c['sub'][$sub_id][$t] = $v;
            if ($v !== null) $tot += (float) $v;
        }
        $has = $tot > 0;
        $c['terms'][$t] = [
            'has'   => $has,
            'total' => $tot,
            'pct'   => ($has && $term_max > 0) ? (($tot / $term_max) * 100) : null,
        ];
        if ($has) {
            $c['n_terms']++;
            if ($csid === $student_id) {
                $term_has_any[$t] = true;
            }
        }
    }
    foreach ($term_list as $t) {
        if (!empty($c['terms'][$t]['has'])) {
            $c['annual_total'] += $c['terms'][$t]['total'];
        }
    }
    if ($c['n_terms'] > 0 && $c['annual_max'] > 0) {
        $c['annual_pct'] = ($c['annual_total'] / $c['annual_max']) * 100;
    }
    $calc[$csid] = $c;
}

$my_calc = $calc[$student_id] ?? [
    'terms'        => [
        1 => ['has' => false, 'total' => 0.0, 'pct' => null],
        2 => ['has' => false, 'total' => 0.0, 'pct' => null],
        3 => ['has' => false, 'total' => 0.0, 'pct' => null],
    ],
    'sub'          => [],
    'n_terms'      => 0,
    'annual_total' => 0.0,
    'annual_max'   => $annual_grand_max,
    'annual_pct'   => null,
];

/* Positions per term and overall/annual */
$rank_t = [1 => [], 2 => [], 3 => []];
foreach ([1, 2, 3] as $t) {
    $scores = [];
    $any_t  = false;
    foreach ($calc as $csid => $c) {
        if (!empty($c['terms'][$t]['has'])) $any_t = true;
        $scores[$csid] = !empty($c['terms'][$t]['has']) ? $c['terms'][$t]['total'] : 0.0;
    }
    if ($any_t) {
        $rank_t[$t] = rank_map($scores);
    }
}

$rank_a = [];
$any_annual = false;
foreach ($calc as $csid => $c) {
    if (($c['n_terms'] ?? 0) > 0) $any_annual = true;
    $scores_a[$csid] = $c['annual_pct'] ?? 0.0;
}
if ($any_annual) {
    $rank_a = rank_map($scores_a ?? []);
}

if ($multi_term) {
    $disp_total = $my_calc['annual_total'];
    $disp_pct   = $my_calc['annual_pct'];
    $disp_pos   = $rank_a[$student_id] ?? null;
    $disp_max   = $my_calc['annual_max'];
    $has_data   = $my_calc['n_terms'] > 0;
} else {
    $t0         = $term_list[0];
    $disp_total = $my_calc['terms'][$t0]['total'];
    $disp_pct   = $my_calc['terms'][$t0]['pct'];
    $disp_pos   = $rank_t[$t0][$student_id] ?? null;
    $disp_max   = $term_max;
    $has_data   = $my_calc['terms'][$t0]['has'];
}

$decision_display = '—';
if ($is_annual && $my_calc['annual_pct'] !== null) {
    $decision_display = ($my_calc['annual_pct'] >= $pass_mark) ? 'Progress' : $fail_label;
    if (table_exists($conn, 'student_decisions')) {
        $dq = @mysqli_prepare($conn, "SELECT decision FROM student_decisions WHERE school_id = ? AND student_id = ? AND academic_year = ? LIMIT 1");
        if ($dq) {
            mysqli_stmt_bind_param($dq, "iis", $school_id, $student_id, $selected_year);
            mysqli_stmt_execute($dq);
            $dr = mysqli_fetch_assoc(mysqli_stmt_get_result($dq));
            mysqli_stmt_close($dq);
            if ($dr && !empty($dr['decision'])) {
                $dmap = [
                    'progress'       => 'Progress',
                    'promote'        => 'Progress',
                    'second_sitting' => '2nd Sitting',
                    'repeat'         => 'Repeat',
                    'repeated'       => 'Repeat',
                    'suspended'      => 'Suspended',
                ];
                $decision_display = $dmap[strtolower($dr['decision'])] ?? ucfirst($dr['decision']);
            }
        }
    }
}

/* ---------- announcements + read/new tracking ---------- */
$announcements = [];
$has_recipients_tbl = table_exists($conn, 'school_announcement_recipients');
$recipient_lookup_id = $parent_id > 0 ? $parent_id : $student_id;

if (table_exists($conn, 'school_announcements') && $school_id > 0) {
    if ($has_recipients_tbl) {
        $sa = mysqli_prepare($conn, "
            SELECT sa.id, sa.title, sa.body, sa.priority, sa.created_at, sa.sender_name,
                   'school' AS source, COALESCE(sar.is_read, 0) AS is_read
            FROM school_announcements sa
            LEFT JOIN school_announcement_recipients sar
                   ON sar.announcement_id = sa.id
                  AND sar.recipient_type = 'parent'
                  AND sar.recipient_id = ?
            WHERE sa.school_id = ? AND sa.audience IN ('parents', 'all')
            ORDER BY sa.created_at DESC
            LIMIT 20
        ");
        if ($sa) {
            mysqli_stmt_bind_param($sa, "ii", $recipient_lookup_id, $school_id);
        }
    } else {
        $sa = mysqli_prepare($conn, "
            SELECT id, title, body, priority, created_at, sender_name,
                   'school' AS source, 1 AS is_read
            FROM school_announcements
            WHERE school_id = ? AND audience IN ('parents', 'all')
            ORDER BY created_at DESC
            LIMIT 20
        ");
        if ($sa) {
            mysqli_stmt_bind_param($sa, "i", $school_id);
        }
    }
    if ($sa) {
        mysqli_stmt_execute($sa);
        $sar = mysqli_stmt_get_result($sa);
        while ($row = mysqli_fetch_assoc($sar)) {
            $announcements[] = $row;
        }
        mysqli_stmt_close($sa);
    }
}

if (table_exists($conn, 'admin_announcements') && $school_id > 0) {
    $aa = mysqli_prepare($conn, "
        SELECT id, title, body, priority, created_at, sender_name,
               'admin' AS source, 1 AS is_read
        FROM admin_announcements
        WHERE audience IN ('parents', 'all')
          AND (scope_type = 'all' OR (scope_type = 'school' AND scope_school_id = ?))
        ORDER BY created_at DESC
        LIMIT 20
    ");
    if ($aa) {
        mysqli_stmt_bind_param($aa, "i", $school_id);
        mysqli_stmt_execute($aa);
        $aar = mysqli_stmt_get_result($aa);
        while ($row = mysqli_fetch_assoc($aar)) {
            $announcements[] = $row;
        }
        mysqli_stmt_close($aa);
    }
}

if (empty($announcements) && table_exists($conn, 'announcements') && $school_id > 0) {
    $ga = mysqli_prepare($conn, "
        SELECT id, title, message AS body, 'normal' AS priority, created_at,
               'School' AS sender_name, 'school' AS source, 1 AS is_read
        FROM announcements
        WHERE school_id = ?
        ORDER BY created_at DESC
        LIMIT 20
    ");
    if ($ga) {
        mysqli_stmt_bind_param($ga, "i", $school_id);
        mysqli_stmt_execute($ga);
        $gar = mysqli_stmt_get_result($ga);
        while ($row = mysqli_fetch_assoc($gar)) {
            $announcements[] = $row;
        }
        mysqli_stmt_close($ga);
    }
}

usort($announcements, fn($a, $b) => strtotime($b['created_at'] ?? 'now') - strtotime($a['created_at'] ?? 'now'));
$announcements = array_slice($announcements, 0, 20);

$unread_total = 0;
foreach ($announcements as $a) {
    if (empty($a['is_read'])) $unread_total++;
}

/* ---------- student & parent display helpers ---------- */
$student_initials = strtoupper(mb_substr($student['first_name'] ?? 'S', 0, 1) . mb_substr($student['last_name'] ?? '', 0, 1));
if ($student_initials === '') $student_initials = 'ST';
$is_active = (($student['status'] ?? 'active') === 'active');

$parents = [
    'father' => [
        'label' => 'Father', 'icon' => 'fa-user-tie',
        'name' => $student['father_name'] ?? '', 'phone' => $student['father_phone'] ?? '',
        'email' => $student['father_email'] ?? '', 'color' => 'linear-gradient(135deg,#2563eb,#3b82f6)'
    ],
    'mother' => [
        'label' => 'Mother', 'icon' => 'fa-user',
        'name' => $student['mother_name'] ?? '', 'phone' => $student['mother_phone'] ?? '',
        'email' => $student['mother_email'] ?? '', 'color' => 'linear-gradient(135deg,#ec4899,#f472b6)'
    ],
    'guardian' => [
        'label' => 'Guardian', 'icon' => 'fa-user-shield',
        'name' => $student['guardian_name'] ?? '', 'phone' => $student['guardian_phone'] ?? '',
        'email' => $student['guardian_email'] ?? '', 'color' => 'linear-gradient(135deg,#f59e0b,#fbbf24)'
    ],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Dashboard | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe;
            --success:#10b981; --success-light:rgba(16,185,129,.12);
            --warning:#f59e0b; --warning-light:rgba(245,158,11,.12);
            --danger:#ef4444; --danger-light:rgba(239,68,68,.12);
            --purple:#7c3aed;
            --bg-body:#f1f5f9; --bg-card:#ffffff; --bg-alt:#f8fafc;
            --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b;
            --border-color:#e2e8f0;
            --shadow-sm:0 1px 3px rgba(15,23,42,.06);
            --shadow-md:0 4px 16px rgba(15,23,42,.07);
            --shadow-lg:0 20px 45px rgba(15,23,42,.14);
            --transition:all .25s cubic-bezier(.4,0,.2,1);
        }
        [data-theme="dark"] {
            --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f;
            --success:#34d399; --success-light:rgba(16,185,129,.15);
            --warning:#fbbf24; --warning-light:rgba(245,158,11,.18);
            --danger:#f87171; --danger-light:rgba(239,68,68,.15);
            --purple:#a78bfa;
            --bg-body:#0b1120; --bg-card:#1e293b; --bg-alt:#16202f;
            --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-muted:#94a3b8;
            --border-color:#334155;
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',system-ui,sans-serif; background:var(--bg-body); color:var(--text-primary); padding:22px 16px 60px; min-height:100vh; }

        .theme-toggle { position:fixed; top:18px; right:18px; width:42px; height:42px; border-radius:50%; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; z-index:30; }
        .theme-toggle:hover { color:var(--primary); border-color:var(--primary); }

        .wrap { width:100%; max-width:1180px; margin:0 auto; }

        /* TOPBAR */
        .topbar { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; padding:18px 22px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; box-shadow:var(--shadow-sm); margin-bottom:20px; }
        .topbar-left { display:flex; align-items:center; gap:14px; min-width:0; }

        .avatar { width:56px; height:56px; border-radius:15px; background:linear-gradient(135deg,var(--primary),var(--purple)); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:20px; font-weight:700; flex-shrink:0; overflow:hidden; }
        .avatar-img { width:100%; height:100%; object-fit:cover; display:block; }

        .topbar-info .nm { font-family:'Poppins',sans-serif; font-size:17px; font-weight:700; }
        .topbar-info .meta { font-size:12.5px; color:var(--text-muted); display:flex; align-items:center; gap:8px; margin-top:3px; flex-wrap:wrap; }
        .topbar-info .meta .tag { display:inline-flex; align-items:center; gap:4px; background:var(--bg-alt); border:1px solid var(--border-color); padding:2px 9px; border-radius:50px; font-weight:600; font-family:'Courier New',monospace; }
        .topbar-right { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-right:48px; }

        .status-badge { display:inline-flex; align-items:center; gap:7px; padding:7px 13px; border-radius:50px; font-size:12px; font-weight:700; }
        .status-badge.active { background:rgba(16,185,129,.12); color:#059669; }
        [data-theme="dark"] .status-badge.active { color:#34d399; }
        .status-badge.inactive { background:rgba(245,158,11,.14); color:#b45309; }

        .btn { display:inline-flex; align-items:center; gap:8px; padding:10px 16px; border-radius:10px; font-family:inherit; font-size:13px; font-weight:600; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); cursor:pointer; text-decoration:none; transition:var(--transition); }
        .btn:hover { border-color:var(--primary); color:var(--primary); }
        .btn.primary { background:linear-gradient(135deg,#2563eb,#1d4ed8); color:#fff; border-color:transparent; }
        .btn.primary:hover { color:#fff; transform:translateY(-1px); }
        .btn.success { background:linear-gradient(135deg,#10b981,#059669); color:#fff; border-color:transparent; }
        .btn.success:hover { color:#fff; transform:translateY(-1px); }
        .btn.logout { color:var(--danger); border-color:rgba(239,68,68,.35); }
        .btn.logout:hover { background:var(--danger); color:#fff; border-color:var(--danger); }

        .grid { display:grid; grid-template-columns:2.15fr 1fr; gap:20px; align-items:start; }
        @media (max-width:980px) { .grid { grid-template-columns:1fr; } }

        .card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; box-shadow:var(--shadow-sm); overflow:hidden; margin-bottom:20px; }
        .card:last-child { margin-bottom:0; }
        .card-head { padding:15px 20px; border-bottom:1px solid var(--border-color); display:flex; align-items:center; gap:10px; background:linear-gradient(135deg,rgba(37,99,235,.04),rgba(124,58,237,.02)); flex-wrap:wrap; }
        .card-head h2 { font-family:'Poppins',sans-serif; font-size:15px; font-weight:700; display:flex; align-items:center; gap:9px; }
        .card-head h2 i { color:var(--primary); }
        .card-head .count { margin-left:auto; background:var(--primary-light); color:var(--primary); font-size:11px; font-weight:700; padding:3px 10px; border-radius:50px; }
        [data-theme="dark"] .card-head .count { background:rgba(59,130,246,.2); color:#93c5fd; }
        .card-head .head-counts { margin-left:auto; display:flex; gap:8px; align-items:center; }
        .card-head .head-counts .count { margin-left:0; }
        .card-head .count.new { background:rgba(239,68,68,.14); color:#dc2626; }
        [data-theme="dark"] .card-head .count.new { background:rgba(239,68,68,.18); color:#f87171; }

        /* FILTER BAR */
        .filter-bar { display:flex; align-items:flex-end; gap:14px; flex-wrap:wrap; padding:16px 20px; background:var(--bg-alt); border-bottom:1px solid var(--border-color); }
        .filter-group { display:flex; flex-direction:column; gap:5px; min-width:180px; }
        .filter-group label { font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:var(--text-secondary); }
        .filter-group select { padding:9px 12px; border:1.5px solid var(--border-color); border-radius:9px; background:var(--bg-card); color:var(--text-primary); font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; outline:none; }
        .filter-group select:focus { border-color:var(--primary); }

        /* REPORT CARD TABLE */
        .report-wrap { padding:16px 20px 20px; overflow-x:auto; }
        .student-page { background:#ffffff; color:#0f172a; width:100%; min-width:820px; padding:14px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:10px; line-height:1.35; }
        .rc-header { display:grid; grid-template-columns:1.2fr auto 1fr; gap:10px; align-items:center; padding-bottom:8px; border-bottom:3px solid #123a6b; }
        .rc-gov { font-size:7.8px; line-height:1.5; font-weight:600; text-transform:uppercase; color:#475569; }
        .rc-gov b { display:block; font-size:9px; font-weight:800; color:#123a6b; }
        .rc-title { text-align:center; background:#123a6b; color:#fff; padding:6px 18px; border-radius:5px; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; }
        .rc-title small { display:block; font-size:7.8px; font-weight:600; opacity:.9; margin-top:2px; text-transform:none; }

        .rc-student-chip { justify-self:end; display:flex; align-items:center; gap:10px; text-align:left; font-size:8.8px; color:#334155; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px; }
        .rc-student-chip b { display:block; font-size:10px; color:#0f172a; }
        .rc-student-pic { width:36px; height:36px; border-radius:5px; object-fit:cover; border:1.5px solid #cbd5e1; flex-shrink:0; }

        table.rc-table { width:100%; border-collapse:collapse; margin-top:10px; text-align:center; font-size:8.6px; }
        table.rc-table th, table.rc-table td { border:1px solid #94a3b8; padding:4px 3px; }
        table.rc-table thead th { background:#123a6b; color:#fff; font-size:7.8px; font-weight:700; text-transform:uppercase; }
        table.rc-table thead th.max-grp { background:#0f2e5c; border-right:2px solid #475569; }
        table.rc-table thead th.term { background:#1d4ed8; }
        table.rc-table thead th.annual { background:#0f2e5c; }
        table.rc-table thead th.subj { text-align:left; padding-left:8px; }
        table.rc-table tbody tr:nth-child(even) { background:#f8fafc; }
        table.rc-table td.left { text-align:left; padding-left:8px; font-weight:600; white-space:nowrap; }
        table.rc-table td.max-col { background:#f1f5f9; font-weight:700; color:#334155; }
        table.rc-table td.max-tot { background:#e2e8f0; font-weight:800; color:#0f172a; border-right:2px solid #64748b; }
        table.rc-table td.tot { font-weight:800; background:#eef2ff; color:#1e3a8a; }
        table.rc-table td.annual { font-weight:800; background:#e0e7ff; color:#1e3a8a; }
        table.rc-table td.annual-max { font-weight:700; background:#f1f5f9; color:#334155; }
        table.rc-table td.dash { color:#94a3b8; }
        table.rc-table tr.sum td { background:#f8fafc; font-weight:800; color:#123a6b; font-size:8.8px; }
        table.rc-table tr.sum td.left { background:#e2e8f0; color:#0f172a; text-align:left; padding-left:8px; }
        table.rc-table tr.sum td.blank { background:#fff; }
        table.rc-table tr.sum td.max-tot { background:#cbd5e1; color:#0f172a; border-right:2px solid #64748b; }

        .rc-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; margin-top:8px; }
        .rc-stats.three { grid-template-columns:repeat(3,1fr); }
        .rc-stat { display:flex; align-items:center; justify-content:space-between; gap:6px; padding:6px 10px; border:1px solid #cbd5e1; border-radius:5px; background:#f8fafc; font-size:8.4px; }
        .rc-stat .lbl { text-transform:uppercase; font-weight:800; color:#64748b; }
        .rc-stat .val { font-weight:800; color:#123a6b; font-size:9.8px; }
        .rc-stat.hi { background:#dbeafe; border-color:#93c5fd; }

        .rc-abbr { margin-top:8px; padding:5px 8px; border:1px solid #e2e8f0; border-radius:5px; background:#f8fafc; font-size:7.9px; color:#475569; }
        .rc-abbr b { color:#123a6b; }

        /* HORIZONTAL ANNOUNCEMENTS + READ/NEW STATES */
        .ann-scroll-wrap {
            display:flex;
            overflow-x:auto;
            gap:12px;
            padding:16px 20px 20px;
            scrollbar-width:thin;
            scrollbar-color:var(--primary-light) transparent;
        }
        .ann-scroll-wrap::-webkit-scrollbar { height:6px; }
        .ann-scroll-wrap::-webkit-scrollbar-thumb { background:var(--primary-light); border-radius:10px; }
        .ann-scroll-wrap::-webkit-scrollbar-track { background:transparent; }

        .ann-item {
            position:relative;
            flex:0 0 280px;
            padding:14px 16px;
            border:1px solid var(--border-color);
            border-radius:12px;
            background:var(--bg-alt);
            display:flex;
            flex-direction:column;
            cursor:pointer;
            transition:var(--transition);
        }
        .ann-item:hover { border-color:var(--primary); transform:translateY(-2px); box-shadow:var(--shadow-md); }
        .ann-item.unread { border-left:4px solid var(--primary); background:var(--primary-light); }
        [data-theme="dark"] .ann-item.unread { background:rgba(59,130,246,.12); }
        .ann-item .new-badge { position:absolute; top:10px; right:10px; background:#ef4444; color:#fff; font-size:9.5px; font-weight:800; letter-spacing:.5px; padding:2px 8px; border-radius:50px; }
        .ann-item .an-title {
            font-family:'Poppins',sans-serif;
            font-size:14px;
            font-weight:700;
            margin-bottom:5px;
            padding-right:48px;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .ann-item.unread .an-title { color:var(--primary); }
        .ann-item .an-meta {
            font-size:11.5px;
            color:var(--text-muted);
            display:flex;
            gap:6px;
            align-items:center;
            flex-wrap:wrap;
            margin-bottom:8px;
        }
        .ann-item .an-text {
            font-size:13px;
            color:var(--text-secondary);
            line-height:1.5;
            display:-webkit-box;
            -webkit-line-clamp:3;
            -webkit-box-orient:vertical;
            overflow:hidden;
        }
        .ann-item .read-more { margin-top:auto; padding-top:10px; background:none; border:none; font-family:inherit; font-size:12.5px; font-weight:700; color:var(--primary); cursor:pointer; text-align:left; display:inline-flex; align-items:center; gap:6px; transition:var(--transition); }
        .ann-item .read-more:hover { gap:9px; }

        .pill { display:inline-block; padding:2px 8px; border-radius:50px; font-size:10px; font-weight:700; line-height:1.4; }
        .pill.gray   { background:rgba(100,116,139,.14); color:#475569; }
        .pill.orange { background:rgba(245,158,11,.15); color:#b45309; }
        .pill.red    { background:rgba(239,68,68,.12); color:#dc2626; }
        [data-theme="dark"] .pill.gray   { color:#cbd5e1; }
        [data-theme="dark"] .pill.orange { color:#fbbf24; }
        [data-theme="dark"] .pill.red    { color:#f87171; }

        /* ANNOUNCEMENT MODAL */
        .ann-modal { display:none; position:fixed; inset:0; z-index:200; align-items:center; justify-content:center; padding:20px; background:rgba(15,23,42,.55); backdrop-filter:blur(3px); }
        .ann-modal.show { display:flex; }
        .ann-dialog { width:100%; max-width:640px; max-height:86vh; display:flex; flex-direction:column; background:var(--bg-card); border:1px solid var(--border-color); border-radius:18px; box-shadow:var(--shadow-lg); overflow:hidden; }
        .ann-dialog-head { display:flex; align-items:flex-start; gap:14px; padding:18px 22px; border-bottom:1px solid var(--border-color); }
        .ann-dialog-head h3 { flex:1; font-family:'Poppins',sans-serif; font-size:17px; font-weight:700; line-height:1.35; word-break:break-word; }
        .ann-close { width:36px; height:36px; flex-shrink:0; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-alt); color:var(--text-secondary); cursor:pointer; font-size:14px; }
        .ann-close:hover { border-color:var(--danger); color:var(--danger); }
        .ann-dialog-meta { display:flex; flex-wrap:wrap; gap:12px; align-items:center; padding:12px 22px; font-size:12.5px; color:var(--text-muted); background:var(--bg-alt); border-bottom:1px solid var(--border-color); }
        .ann-dialog-body { padding:20px 22px 24px; overflow-y:auto; font-size:14.5px; line-height:1.75; color:var(--text-primary); white-space:pre-wrap; word-break:break-word; }

        /* PARENTS & INFO GRID */
        .parent-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; padding:16px 20px; }
        @media (max-width:780px) { .parent-grid { grid-template-columns:1fr; } }
        .parent-card { padding:14px; background:var(--bg-alt); border:1px solid var(--border-color); border-radius:12px; position:relative; }
        .parent-card.highlighted { border-color:var(--primary); }
        .you-tag { position:absolute; top:10px; right:10px; background:var(--primary); color:#fff; font-size:9px; font-weight:700; padding:2px 7px; border-radius:50px; }
        .pc-role { font-size:10px; text-transform:uppercase; font-weight:700; color:var(--text-muted); }
        .pc-name { font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; margin:2px 0 8px; }
        .pc-line { font-size:12px; color:var(--text-secondary); padding:4px 0; border-top:1px dashed var(--border-color); display:flex; gap:7px; align-items:center; }
        .pc-line:first-of-type { border-top:none; }

        .info-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:10px; padding:16px 20px; }
        .ip { padding:10px 12px; background:var(--bg-alt); border:1px solid var(--border-color); border-radius:10px; }
        .ip .il { font-size:10px; font-weight:700; text-transform:uppercase; color:var(--text-muted); margin-bottom:2px; }
        .ip .iv { font-size:13px; font-weight:600; word-break:break-word; }

        .empty { padding:34px 20px; text-align:center; color:var(--text-muted); }
        .empty i { font-size:32px; opacity:.35; margin-bottom:10px; display:block; }
        .empty h4 { font-family:'Poppins',sans-serif; font-size:14px; color:var(--text-primary); margin-bottom:4px; }
        .empty p { font-size:12.5px; }

        @media print {
            body { background:#fff !important; padding:0 !important; }
            .theme-toggle, .topbar, .filter-bar, .analysis-box, .right-col, .no-print, .ann-modal { display:none !important; }
            .grid { display:block !important; }
            .card { border:none !important; box-shadow:none !important; }
            .card-head, .card-head ~ :not(.report-wrap) { display:none !important; }
            .report-wrap { padding:0 !important; }
            .student-page { border:none !important; min-width:0 !important; width:100% !important; }
            table.rc-table th, table.rc-table td, .rc-title, .rc-stat { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        }
    </style>
</head>
<body>

<button class="theme-toggle" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>

<div class="wrap">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="avatar">
                <?php if ($has_photo): ?>
                    <img src="<?= htmlspecialchars($student_photo); ?>" alt="Student" class="avatar-img">
                <?php else: ?>
                    <?= htmlspecialchars($student_initials); ?>
                <?php endif; ?>
            </div>
            <div class="topbar-info">
                <div class="nm"><?= htmlspecialchars(trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''))); ?></div>
                <div class="meta">
                    <span class="tag"><i class="fas fa-hashtag"></i> <?= htmlspecialchars($student['student_code'] ?? $student_code); ?></span>
                    <?php if (!empty($student['class_name'])): ?>
                        <span><i class="fas fa-layer-group"></i> <?= htmlspecialchars($student['class_name']); ?></span>
                    <?php endif; ?>
                    <span><i class="fas fa-school"></i> <?= htmlspecialchars($school['name'] ?? 'School'); ?></span>
                    <span><i class="fas fa-user-friends"></i> Parent View</span>
                </div>
            </div>
        </div>
        <div class="topbar-right">
            <span class="status-badge <?= $is_active ? 'active' : 'inactive'; ?>">
                <span class="dot"></span> <?= $is_active ? 'Active' : 'Pending'; ?>
            </span>
            <?php if ($allow_print): ?>
                <button type="button" class="btn success" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Report
                </button>
            <?php endif; ?>
            <a href="parent-logout.php" class="btn logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="grid">

        <!-- LEFT COLUMN -->
        <div>

            <!-- SUBJECTS & MARKS REPORT -->
            <div class="card">
                <div class="card-head">
                    <h2>
                        <i class="fas fa-table"></i>
                        Subjects Studied &amp; Marks Report
                        <?= !empty($student['class_name']) ? '(' . htmlspecialchars($student['class_name']) . ')' : ''; ?>
                    </h2>
                    <span class="count"><?= count($subjects); ?> Subjects · <?= htmlspecialchars($selected_year); ?></span>
                </div>

                <form method="GET" class="filter-bar">
                    <div class="filter-group">
                        <label for="filterYear"><i class="fas fa-calendar-alt"></i> Academic Year</label>
                        <select id="filterYear" name="year" onchange="this.form.submit()">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= htmlspecialchars($y); ?>" <?= $y === $selected_year ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($y); ?><?= in_array($y, $mark_years, true) ? ' (has marks)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="filterPeriod"><i class="fas fa-layer-group"></i> Term / View Mode</label>
                        <select id="filterPeriod" name="period" onchange="this.form.submit()">
                            <?php foreach ($period_options as $p_key => $p_label): ?>
                                <option value="<?= htmlspecialchars($p_key); ?>" <?= $selected_period === $p_key ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($p_label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn primary">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                </form>

                <?php if (empty($subjects)): ?>
                    <div class="empty">
                        <i class="fas fa-book-open"></i>
                        <h4>No subjects found for this class</h4>
                        <p>No subjects are assigned to <?= htmlspecialchars($student['class_name'] ?? 'this class'); ?> yet.</p>
                    </div>
                <?php else: ?>
                    <div class="report-wrap">
                        <div class="student-page">
                            <div class="rc-header">
                                <div class="rc-gov">
                                    <b><?= htmlspecialchars($school['name'] ?? 'School'); ?></b>
                                    <?= !empty($school['district']) ? 'District: ' . htmlspecialchars($school['district']) . ' · ' : ''; ?>
                                    Academic Year: <?= htmlspecialchars($selected_year); ?>
                                </div>
                                <div class="rc-title">
                                    Subjects &amp; Marks Report
                                    <small><?= htmlspecialchars($period_options[$selected_period]); ?></small>
                                </div>
                                <div class="rc-student-chip">
                                    <?php if ($has_photo): ?>
                                        <img src="<?= htmlspecialchars($student_photo); ?>" alt="Student" class="rc-student-pic">
                                    <?php endif; ?>
                                    <div>
                                        <b><?= htmlspecialchars(mb_strtoupper(trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')))); ?></b>
                                        Code: <?= htmlspecialchars($student['student_code'] ?? $student_code); ?>
                                        <?= !empty($student['class_name']) ? ' · ' . htmlspecialchars($student['class_name']) : ''; ?>
                                    </div>
                                </div>
                            </div>

                            <table class="rc-table">
                                <thead>
                                    <tr>
                                        <th class="subj" rowspan="2">Subject</th>
                                        <th class="max-grp" colspan="5">Maximum</th>
                                        <?php foreach ($term_list as $t): ?>
                                            <th class="term" colspan="5">Term <?= $t; ?> <?= htmlspecialchars($selected_year); ?></th>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual || $multi_term): ?>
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
                                        <?php if ($is_annual || $multi_term): ?>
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
                                            if (!empty($my_calc['terms'][$t]['has']) && $my_calc['sub'][$sub_id][$t] !== null) {
                                                $annual_sub = ($annual_sub ?? 0) + (float) $my_calc['sub'][$sub_id][$t];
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
                                                $m = $student_marks[$sub_id][$t] ?? null;
                                                if (!empty($my_calc['terms'][$t]['has']) && $m):
                                                    $pr = (float) ($m['practical'] ?? 0);
                                            ?>
                                                <td><?= fmt_mark($m['ast']); ?></td>
                                                <td><?= fmt_mark($m['cat']); ?></td>
                                                <td><?= fmt_mark($m['fat']); ?></td>
                                                <td class="<?= $pr > 0 ? '' : 'dash'; ?>"><?= $pr > 0 ? fmt_mark($pr) : '-'; ?></td>
                                                <td class="tot"><?= fmt_mark($my_calc['sub'][$sub_id][$t]); ?></td>
                                            <?php else: ?>
                                                <td class="dash">-</td><td class="dash">-</td><td class="dash">-</td><td class="dash">-</td><td class="tot dash">-</td>
                                            <?php endif; endforeach; ?>

                                            <?php if ($is_annual || $multi_term): ?>
                                                <td class="annual <?= $annual_sub === null ? 'dash' : ''; ?>">
                                                    <?= $annual_sub === null ? '-' : fmt_mark($annual_sub); ?>
                                                </td>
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
                                            <td class="tot"><?= !empty($my_calc['terms'][$t]['has']) ? fmt_mark($my_calc['terms'][$t]['total']) : '-'; ?></td>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual || $multi_term): ?>
                                            <td class="annual"><?= $my_calc['n_terms'] > 0 ? fmt_mark($my_calc['annual_total']) : '-'; ?></td>
                                            <td class="annual-max"><?= fmt_mark($my_calc['annual_max']); ?></td>
                                        <?php endif; ?>
                                    </tr>
                                    <tr class="sum">
                                        <td class="left">Percentage</td>
                                        <td class="blank" colspan="5" style="border-right:2px solid #64748b;"></td>
                                        <?php foreach ($term_list as $t): ?>
                                            <td colspan="5">
                                                <?= ($my_calc['terms'][$t]['pct'] !== null) ? number_format($my_calc['terms'][$t]['pct'], 1) . ' %' : '-'; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual || $multi_term): ?>
                                            <td class="annual" colspan="2">
                                                <?= ($my_calc['annual_pct'] !== null) ? number_format($my_calc['annual_pct'], 1) . ' %' : '-'; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                    <tr class="sum">
                                        <td class="left">Position</td>
                                        <td class="blank" colspan="5" style="border-right:2px solid #64748b;"></td>
                                        <?php foreach ($term_list as $t): ?>
                                            <td colspan="5">
                                                <?= isset($rank_t[$t][$student_id]) ? $rank_t[$t][$student_id] . ' / ' . $class_size : '-'; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <?php if ($is_annual || $multi_term): ?>
                                            <td class="annual" colspan="2">
                                                <?= isset($rank_a[$student_id]) ? $rank_a[$student_id] . ' / ' . $class_size : '-'; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                </tfoot>
                            </table>

                            <div class="rc-stats <?= $is_annual ? '' : 'three'; ?>">
                                <div class="rc-stat">
                                    <span class="lbl"><?= $multi_term ? 'Annual Total' : 'Total'; ?></span>
                                    <span class="val"><?= $has_data ? fmt_mark($disp_total) . ' / ' . fmt_mark($disp_max) : '-'; ?></span>
                                </div>
                                <div class="rc-stat">
                                    <span class="lbl"><?= $multi_term ? 'Annual Average' : 'Average'; ?></span>
                                    <span class="val"><?= $disp_pct !== null ? number_format($disp_pct, 1) . ' %' : '-'; ?></span>
                                </div>
                                <div class="rc-stat">
                                    <span class="lbl"><?= $multi_term ? 'Overall Position' : 'Position'; ?></span>
                                    <span class="val"><?= $disp_pos ? $disp_pos . ' / ' . $class_size : '-'; ?></span>
                                </div>
                                <?php if ($is_annual): ?>
                                    <div class="rc-stat hi">
                                        <span class="lbl">Decision</span>
                                        <span class="val"><?= htmlspecialchars($decision_display); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="rc-abbr">
                                <b>MAXIMUM</b>: Per-term subject maximums &nbsp;·&nbsp;
                                <b>AST</b>: Assignment Test &nbsp;·&nbsp;
                                <b>CAT</b>: Continuous Assessment Test &nbsp;·&nbsp;
                                <b>FAT</b>: Final Assessment Test &nbsp;·&nbsp;
                                <b>PR</b>: Practical &nbsp;·&nbsp;
                                <b>TOT</b>: Total
                                <?php if ($is_annual): ?>&nbsp;·&nbsp; <b>Pass mark</b>: <?= fmt_mark($pass_mark); ?> %<?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ANNOUNCEMENTS (READ & NEW TRACKING + MODAL READER) -->
            <div class="card">
                <div class="card-head">
                    <h2><i class="fas fa-bullhorn"></i> Announcements</h2>
                    <div class="head-counts">
                        <span class="count new" id="annNew" <?= $unread_total === 0 ? 'style="display:none"' : ''; ?>><?= $unread_total; ?> new</span>
                        <span class="count"><?= count($announcements); ?></span>
                    </div>
                </div>
                <?php if (empty($announcements)): ?>
                    <div class="empty">
                        <i class="fas fa-inbox"></i>
                        <h4>No announcements yet</h4>
                        <p>School and system notices for parents will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="ann-scroll-wrap">
                        <?php foreach ($announcements as $a):
                            $prio = $a['priority'] ?? 'normal';
                            $prio_pill = 'gray';
                            if ($prio === 'high') $prio_pill = 'orange';
                            if ($prio === 'urgent') $prio_pill = 'red';
                            $is_unread = empty($a['is_read']);
                        ?>
                            <div class="ann-item <?= $is_unread ? 'unread' : ''; ?>"
                                 data-id="<?= (int) $a['id']; ?>"
                                 data-title="<?= htmlspecialchars($a['title'] ?? 'Notice'); ?>"
                                 data-sender="<?= htmlspecialchars($a['sender_name'] ?? 'Administration'); ?>"
                                 data-date="<?= htmlspecialchars(fmt_date($a['created_at'] ?? '')); ?>"
                                 data-priority="<?= $prio !== 'normal' ? htmlspecialchars(ucfirst($prio)) : ''; ?>"
                                 data-body="<?= htmlspecialchars($a['body'] ?? ''); ?>">
                                <?php if ($is_unread): ?><span class="new-badge">NEW</span><?php endif; ?>
                                <div class="an-title" title="<?= htmlspecialchars($a['title'] ?? 'Notice'); ?>"><?= htmlspecialchars($a['title'] ?? 'Notice'); ?></div>
                                <div class="an-meta">
                                    <span><i class="fas fa-user-tie"></i> <?= htmlspecialchars($a['sender_name'] ?? 'Administration'); ?></span>
                                    <span>·</span>
                                    <span><i class="fas fa-clock"></i> <?= htmlspecialchars(fmt_date($a['created_at'] ?? '')); ?></span>
                                    <span class="pill gray"><?= htmlspecialchars(($a['source'] ?? 'school') === 'admin' ? 'System' : 'School'); ?></span>
                                    <?php if ($prio !== 'normal'): ?>
                                        <span class="pill <?= $prio_pill; ?>"><?= htmlspecialchars(ucfirst($prio)); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="an-text"><?= nl2br(htmlspecialchars($a['body'] ?? '')); ?></div>
                                <button type="button" class="read-more">Read more <i class="fas fa-arrow-right"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PARENTS / GUARDIAN -->
            <div class="card">
                <div class="card-head">
                    <h2><i class="fas fa-people-roof"></i> Parents / Guardian</h2>
                </div>
                <div class="parent-grid">
                    <?php foreach ($parents as $key => $p):
                        $you = in_array($key, $roles, true);
                    ?>
                        <div class="parent-card <?= $you ? 'highlighted' : ''; ?>">
                            <?php if ($you): ?><span class="you-tag">YOU</span><?php endif; ?>
                            <div class="pc-role"><?= htmlspecialchars($p['label']); ?></div>
                            <div class="pc-name"><?= trim($p['name']) !== '' ? htmlspecialchars($p['name']) : 'Not provided'; ?></div>
                            <div class="pc-line"><i class="fas fa-phone"></i><span><?= trim($p['phone']) !== '' ? htmlspecialchars($p['phone']) : 'No phone'; ?></span></div>
                            <div class="pc-line"><i class="fas fa-envelope"></i><span><?= trim($p['email']) !== '' ? htmlspecialchars($p['email']) : 'No email'; ?></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

        <!-- RIGHT COLUMN -->
        <div class="right-col">
            <div class="card">
                <div class="card-head">
                    <h2><i class="fas fa-user-graduate"></i> Student &amp; Class</h2>
                </div>
                <div class="info-grid" style="grid-template-columns:1fr;">
                    <div class="ip"><div class="il">Student Name</div><div class="iv"><?= htmlspecialchars(trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''))); ?></div></div>
                    <div class="ip"><div class="il">Student Code</div><div class="iv"><?= htmlspecialchars($student['student_code'] ?? $student_code); ?></div></div>
                    <div class="ip"><div class="il">Class</div><div class="iv"><?= htmlspecialchars($student['class_name'] ?? '—'); ?></div></div>
                    <div class="ip"><div class="il">Level</div><div class="iv"><?= htmlspecialchars(str_replace('_', "' ", $student['class_level'] ?? $student['level'] ?? '—')); ?></div></div>
                    <div class="ip"><div class="il">Selected Year</div><div class="iv"><?= htmlspecialchars($selected_year); ?></div></div>
                    <div class="ip"><div class="il">Selected Period</div><div class="iv"><?= htmlspecialchars($period_options[$selected_period]); ?></div></div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- ANNOUNCEMENT READER -->
<div class="ann-modal" id="annModal" aria-hidden="true">
    <div class="ann-dialog" role="dialog" aria-modal="true" aria-labelledby="annModalTitle">
        <div class="ann-dialog-head">
            <h3 id="annModalTitle"></h3>
            <button type="button" class="ann-close" id="annClose" aria-label="Close"><i class="fas fa-times"></i></button>
        </div>
        <div class="ann-dialog-meta" id="annModalMeta"></div>
        <div class="ann-dialog-body" id="annModalBody"></div>
    </div>
</div>

<script>
const CSRF = <?= json_encode($csrf); ?>;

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

/* ANNOUNCEMENTS: read more + mark as read */
(function () {
    const modal   = document.getElementById('annModal');
    if (!modal) return;
    const titleEl = document.getElementById('annModalTitle');
    const metaEl  = document.getElementById('annModalMeta');
    const bodyEl  = document.getElementById('annModalBody');
    const newPill = document.getElementById('annNew');

    function refreshNewCount() {
        const n = document.querySelectorAll('.ann-item.unread').length;
        if (newPill) {
            newPill.textContent = n + ' new';
            newPill.style.display = n > 0 ? '' : 'none';
        }
    }

    function markRead(item) {
        if (!item.classList.contains('unread')) return;
        item.classList.remove('unread');
        const badge = item.querySelector('.new-badge');
        if (badge) badge.remove();
        refreshNewCount();

        const body = new URLSearchParams({
            action: 'mark_read',
            csrf: CSRF,
            announcement_id: item.dataset.id
        });
        fetch(window.location.pathname, { method: 'POST', body: body })
            .then(function (r) { return r.json(); })
            .then(function (j) { if (!j.ok) throw new Error(); })
            .catch(function () {
                item.classList.add('unread');
                if (!item.querySelector('.new-badge')) {
                    const b = document.createElement('span');
                    b.className = 'new-badge';
                    b.textContent = 'NEW';
                    item.prepend(b);
                }
                refreshNewCount();
            });
    }

    function openItem(item) {
        titleEl.textContent = item.dataset.title;
        bodyEl.textContent  = item.dataset.body;
        metaEl.innerHTML = '';
        [
            ['fa-user-tie', item.dataset.sender],
            ['fa-clock',    item.dataset.date],
            ['fa-flag',     item.dataset.priority]
        ].forEach(function (m) {
            if (!m[1]) return;
            const s = document.createElement('span');
            s.innerHTML = '<i class="fas ' + m[0] + '"></i> ';
            s.appendChild(document.createTextNode(m[1]));
            metaEl.appendChild(s);
        });
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        bodyEl.scrollTop = 0;
        markRead(item);
    }

    function closeModal() {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.ann-item').forEach(function (item) {
        item.addEventListener('click', function () { openItem(item); });
    });
    document.getElementById('annClose').addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });
})();
</script>

</body>
</html>