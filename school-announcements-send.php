<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['school_id']) || empty($_SESSION['school_verified'])) {
    header("Location: school-login.php");
    exit;
}

$school_id    = (int) $_SESSION['school_id'];
$school_name  = $_SESSION['school_name']  ?? 'School';
$school_admin = $_SESSION['school_admin'] ?? 'Administrator';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: school-announcements.php");
    exit;
}

/* ---------- HELPERS ---------- */
function sa_get_cols($conn, $table) {
    $cols = [];
    $res = @mysqli_query($conn, "SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "`");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $cols[strtolower($row['Field'])] = $row['Field'];
        }
    }
    return $cols;
}

function sa_table_exists($conn, $table) {
    $esc = mysqli_real_escape_string($conn, $table);
    $res = @mysqli_query($conn, "SHOW TABLES LIKE '{$esc}'");
    return ($res && mysqli_num_rows($res) > 0);
}

/* ---------- INPUT ---------- */
$title       = trim($_POST['title']            ?? '');
$body        = trim($_POST['body']             ?? '');
$audience    = $_POST['audience']              ?? 'all';
$priority    = $_POST['priority']              ?? 'normal';
$scope_type  = $_POST['scope_type']            ?? 'all';
$scope_level = trim($_POST['scope_level']       ?? '');
$scope_class = (int)($_POST['scope_class']      ?? 0);
$scope_indiv = (int)($_POST['scope_individual'] ?? 0);

/* ---------- VALIDATION ---------- */
$errors = [];

if ($title === '' || mb_strlen($title) < 2) $errors[] = "Title is required (min 2 characters).";
if ($body  === '' || mb_strlen($body)  < 2) $errors[] = "Message is required (min 2 characters).";

if (!in_array($audience, ['all', 'teachers', 'parents', 'students', 'accounts'], true)) {
    $audience = 'all';
}
if (!in_array($priority, ['normal', 'high', 'urgent'], true)) {
    $priority = 'normal';
}
if (!in_array($scope_type, ['all', 'level', 'class', 'individual'], true)) {
    $scope_type = 'all';
}

if ($audience === 'all') {
    $scope_type = 'all';
}

if ($scope_type === 'level' && $scope_level === '')     $errors[] = "Please choose a level.";
if ($scope_type === 'class' && $scope_class <= 0)       $errors[] = "Please choose a class.";
if ($scope_type === 'individual' && $scope_indiv <= 0)  $errors[] = "Please choose a person.";

if (!empty($errors)) {
    header("Location: school-announcements.php?error=" . urlencode(implode(' ', $errors)));
    exit;
}

/* ---------- RESOLVE RECIPIENTS ---------- */
$recipients = []; // each entry: ['type' => ..., 'id' => ..., 'name' => ...]

$resolve_teachers = function($scopeType, $scopeLevel, $scopeClass, $scopeIndiv) use ($conn, $school_id) {
    if (!sa_table_exists($conn, 'teachers')) return [];
    $tCols = sa_get_cols($conn, 'teachers');
    $nameCol = $tCols['name'] ?? $tCols['full_name'] ?? null;
    if (!$nameCol) return [];

    $where  = ["teachers.school_id = ?"];
    $params = [$school_id];
    $types  = "i";

    if (isset($tCols['status'])) {
        $where[] = "teachers.`{$tCols['status']}` = 'active'";
    }

    if ($scopeType === 'individual' && $scopeIndiv > 0) {
        $where[]  = "teachers.id = ?";
        $params[] = $scopeIndiv;
        $types   .= "i";
    } elseif ($scopeType === 'level' && $scopeLevel !== '' && isset($tCols['teaching_level'])) {
        $where[]  = "teachers.`{$tCols['teaching_level']}` LIKE ?";
        $params[] = "%{$scopeLevel}%";
        $types   .= "s";
    } elseif ($scopeType === 'class' && $scopeClass > 0 && sa_table_exists($conn, 'subject_class_teachers')) {
        $where[] = "EXISTS (
            SELECT 1 FROM subject_class_teachers sct
            WHERE sct.school_id = teachers.school_id
              AND sct.teacher_id = teachers.id
              AND sct.class_id   = ?
        )";
        $params[] = $scopeClass;
        $types   .= "i";
    }

    $sql = "SELECT id, `{$nameCol}` AS name FROM teachers WHERE " . implode(' AND ', $where) . " ORDER BY `{$nameCol}` ASC";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $out[] = ['type' => 'teacher', 'id' => (int)$r['id'], 'name' => (string)$r['name']];
    }
    mysqli_stmt_close($stmt);
    return $out;
};

$resolve_students = function($scopeType, $scopeLevel, $scopeClass, $scopeIndiv) use ($conn, $school_id) {
    if (!sa_table_exists($conn, 'students')) return [];
    $sCols = sa_get_cols($conn, 'students');

    if (isset($sCols['full_name'])) {
        $name_expr = "s.`{$sCols['full_name']}`";
    } elseif (isset($sCols['name'])) {
        $name_expr = "s.`{$sCols['name']}`";
    } else {
        $fn = $sCols['first_name'] ?? 'first_name';
        $ln = $sCols['last_name']  ?? 'last_name';
        $name_expr = "TRIM(CONCAT(COALESCE(s.`{$fn}`,''), ' ', COALESCE(s.`{$ln}`,'')))";
    }

    $classCol  = $sCols['class_id'] ?? 'class_id';
    $hasStatus = isset($sCols['status']);

    $sql_base = "SELECT s.id, {$name_expr} AS name FROM students s";
    if ($scopeType === 'level' && $scopeLevel !== '') {
        $sql_base .= " INNER JOIN classes c ON c.id = s.`{$classCol}`";
    }
    $sql_base .= " WHERE s.school_id = ?" . ($hasStatus ? " AND s.`{$sCols['status']}` = 'active'" : "");

    $params = [$school_id];
    $types  = "i";

    if ($scopeType === 'individual' && $scopeIndiv > 0) {
        $sql_base .= " AND s.id = ?";
        $params[]  = $scopeIndiv;
        $types    .= "i";
    } elseif ($scopeType === 'class' && $scopeClass > 0) {
        $sql_base .= " AND s.`{$classCol}` = ?";
        $params[]  = $scopeClass;
        $types    .= "i";
    } elseif ($scopeType === 'level' && $scopeLevel !== '') {
        $sql_base .= " AND c.level = ?";
        $params[]  = $scopeLevel;
        $types    .= "s";
    }

    $sql_base .= " ORDER BY name ASC";
    $stmt = mysqli_prepare($conn, $sql_base);
    if (!$stmt) return [];
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $out[] = ['type' => 'student', 'id' => (int)$r['id'], 'name' => (string)$r['name']];
    }
    mysqli_stmt_close($stmt);
    return $out;
};

$resolve_parents = function($scopeType, $scopeLevel, $scopeClass, $scopeIndiv) use ($conn, $school_id) {
    if (sa_table_exists($conn, 'parents')) {
        $pCols   = sa_get_cols($conn, 'parents');
        $nameCol = $pCols['name'] ?? $pCols['full_name'] ?? $pCols['parent_name'] ?? null;
        if ($nameCol) {
            $hasSchool = isset($pCols['school_id']);
            $hasStatus = isset($pCols['status']);

            if ($scopeType === 'individual' && $scopeIndiv > 0) {
                $sql    = "SELECT p.id, p.`{$nameCol}` AS name FROM parents p WHERE p.id = ?" . ($hasSchool ? " AND p.`{$pCols['school_id']}` = ?" : "");
                $params = $hasSchool ? [$scopeIndiv, $school_id] : [$scopeIndiv];
                $types  = $hasSchool ? "ii" : "i";
            } elseif ($scopeType === 'class' && $scopeClass > 0) {
                $sql    = "SELECT DISTINCT p.id, p.`{$nameCol}` AS name FROM parents p INNER JOIN students s ON s.parent_id = p.id WHERE s.class_id = ?" . ($hasSchool ? " AND p.`{$pCols['school_id']}` = ?" : "");
                $params = $hasSchool ? [$scopeClass, $school_id] : [$scopeClass];
                $types  = $hasSchool ? "ii" : "i";
            } elseif ($scopeType === 'level' && $scopeLevel !== '') {
                $sql    = "SELECT DISTINCT p.id, p.`{$nameCol}` AS name FROM parents p INNER JOIN students s ON s.parent_id = p.id INNER JOIN classes c ON c.id = s.class_id WHERE c.level = ?" . ($hasSchool ? " AND p.`{$pCols['school_id']}` = ?" : "");
                $params = $hasSchool ? [$scopeLevel, $school_id] : [$scopeLevel];
                $types  = $hasSchool ? "si" : "s";
            } else {
                $where  = [];
                $params = [];
                $types  = "";
                if ($hasSchool) { $where[] = "p.`{$pCols['school_id']}` = ?"; $params[] = $school_id; $types .= "i"; }
                if ($hasStatus) { $where[] = "p.`{$pCols['status']}` = 'active'"; }
                $sql = "SELECT p.id, p.`{$nameCol}` AS name FROM parents p" . (!empty($where) ? " WHERE " . implode(' AND ', $where) : "");
            }

            $stmt = mysqli_prepare($conn, $sql);
            if ($stmt) {
                if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $out = [];
                while ($r = mysqli_fetch_assoc($res)) {
                    $out[] = ['type' => 'parent', 'id' => (int)$r['id'], 'name' => (string)$r['name']];
                }
                mysqli_stmt_close($stmt);
                if (!empty($out)) return $out;
            }
        }
    }

    // Fallback: parent/guardian info stored on students
    if (!sa_table_exists($conn, 'students')) return [];
    $sCols = sa_get_cols($conn, 'students');
    $fn = $sCols['first_name'] ?? 'first_name';
    $ln = $sCols['last_name']  ?? 'last_name';
    $stuName = "TRIM(CONCAT(COALESCE(s.`{$fn}`,''), ' ', COALESCE(s.`{$ln}`,'')))";

    $candidates = [];
    foreach (['parent_name', 'father_name', 'mother_name', 'guardian_name'] as $pc) {
        if (isset($sCols[$pc])) $candidates[] = "NULLIF(TRIM(s.`{$sCols[$pc]}`), '')";
    }
    $candidates[] = "CONCAT('Parent/Guardian of ', {$stuName})";
    $parent_expr  = "COALESCE(" . implode(", ", $candidates) . ")";

    $classCol  = $sCols['class_id'] ?? 'class_id';
    $hasStatus = isset($sCols['status']);

    $sql    = "SELECT s.id, {$parent_expr} AS name FROM students s";
    if ($scopeType === 'level' && $scopeLevel !== '') {
        $sql .= " INNER JOIN classes c ON c.id = s.`{$classCol}`";
    }
    $sql   .= " WHERE s.school_id = ?" . ($hasStatus ? " AND s.`{$sCols['status']}` = 'active'" : "");
    $params = [$school_id];
    $types  = "i";

    if ($scopeType === 'individual' && $scopeIndiv > 0) {
        $sql .= " AND s.id = ?"; $params[] = $scopeIndiv; $types .= "i";
    } elseif ($scopeType === 'class' && $scopeClass > 0) {
        $sql .= " AND s.`{$classCol}` = ?"; $params[] = $scopeClass; $types .= "i";
    } elseif ($scopeType === 'level' && $scopeLevel !== '') {
        $sql .= " AND c.level = ?"; $params[] = $scopeLevel; $types .= "s";
    }

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $out[] = ['type' => 'parent', 'id' => (int)$r['id'], 'name' => (string)$r['name']];
    }
    mysqli_stmt_close($stmt);
    return $out;
};

$resolve_accounts = function($scopeType, $scopeIndiv) use ($conn, $school_id) {
    foreach (['school_users', 'account_holders', 'users'] as $tbl) {
        if (!sa_table_exists($conn, $tbl)) continue;
        $cols = sa_get_cols($conn, $tbl);
        $nameCol = $cols['full_name'] ?? $cols['name'] ?? $cols['username'] ?? $cols['email'] ?? null;
        if (!$nameCol) continue;

        $where  = [];
        $params = [];
        $types  = "";

        if (isset($cols['school_id'])) {
            $where[]  = "`{$cols['school_id']}` = ?";
            $params[] = $school_id;
            $types   .= "i";
        }
        if (isset($cols['status'])) {
            $where[] = "`{$cols['status']}` = 'active'";
        }
        if ($scopeType === 'individual' && $scopeIndiv > 0) {
            $where[]  = "id = ?";
            $params[] = $scopeIndiv;
            $types   .= "i";
        }

        $sql = "SELECT id, `{$nameCol}` AS name FROM `{$tbl}`" . (!empty($where) ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY `{$nameCol}` ASC";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) continue;
        if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $out = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $out[] = ['type' => 'account', 'id' => (int)$r['id'], 'name' => (string)$r['name']];
        }
        mysqli_stmt_close($stmt);
        if (!empty($out)) return $out;
    }
    return [];
};

/* Pick resolver based on audience */
if ($audience === 'teachers') {
    $recipients = $resolve_teachers($scope_type, $scope_level, $scope_class, $scope_indiv);
} elseif ($audience === 'students') {
    $recipients = $resolve_students($scope_type, $scope_level, $scope_class, $scope_indiv);
} elseif ($audience === 'parents') {
    $recipients = $resolve_parents($scope_type, $scope_level, $scope_class, $scope_indiv);
} elseif ($audience === 'accounts') {
    $recipients = $resolve_accounts($scope_type, $scope_indiv);
} else {
    $recipients = array_merge(
        $resolve_teachers('all', '', 0, 0),
        $resolve_students('all', '', 0, 0),
        $resolve_parents('all', '', 0, 0),
        $resolve_accounts('all', 0)
    );
}

/* Deduplicate by type+id */
$seen   = [];
$unique = [];
foreach ($recipients as $r) {
    $k = $r['type'] . ':' . $r['id'];
    if (isset($seen[$k])) continue;
    $seen[$k] = true;
    $unique[]  = $r;
}
$recipients = $unique;

if (empty($recipients)) {
    header("Location: school-announcements.php?error=" . urlencode("No recipients matched your selection."));
    exit;
}

/* ---------- INSERT ---------- */
mysqli_begin_transaction($conn);

try {
    $total = count($recipients);

    $ins = mysqli_prepare($conn, "
        INSERT INTO school_announcements
            (school_id, sender_type, sender_id, sender_name, title, body, priority,
             audience, scope_type, scope_level, scope_class, total_recipients)
        VALUES (?, 'school', NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    if (!$ins) throw new Exception("Insert prepare failed: " . mysqli_error($conn));

    $scope_class_val = ($scope_class > 0) ? $scope_class : null;
    $scope_level_val = ($scope_level !== '') ? $scope_level : null;

    mysqli_stmt_bind_param(
        $ins,
        "issssssssi",
        $school_id, $school_admin, $title, $body, $priority,
        $audience, $scope_type, $scope_level_val, $scope_class_val, $total
    );
    if (!mysqli_stmt_execute($ins)) throw new Exception("Insert failed: " . mysqli_stmt_error($ins));
    $ann_id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($ins);

    $ins_rec = mysqli_prepare($conn, "
        INSERT INTO school_announcement_recipients
            (announcement_id, school_id, recipient_type, recipient_id, recipient_name)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$ins_rec) throw new Exception("Recipient prepare failed: " . mysqli_error($conn));

    foreach ($recipients as $r) {
        mysqli_stmt_bind_param(
            $ins_rec, "iisis",
            $ann_id, $school_id, $r['type'], $r['id'], $r['name']
        );
        mysqli_stmt_execute($ins_rec);
    }
    mysqli_stmt_close($ins_rec);

    mysqli_commit($conn);

    header("Location: school-announcements.php?sent=1&n=" . $total);
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    header("Location: school-announcements.php?error=" . urlencode("Could not send announcement: " . $e->getMessage()));
    exit;
}