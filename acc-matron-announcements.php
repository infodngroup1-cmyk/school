<?php
session_start();
require_once __DIR__ . '/db.php';

/*
|--------------------------------------------------------------------------
| AUTH & SESSION HANDLING (MATRON / PATRON ACCOUNT HOLDER)
|--------------------------------------------------------------------------
*/
if (isset($_GET['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }
    session_destroy();
    header('Location: account-holder-login.php');
    exit;
}

if (empty($_SESSION['holder_id']) || empty($_SESSION['holder_verified'])) {
    header('Location: account-holder-login.php');
    exit;
}

$rawRole = strtolower(trim((string)($_SESSION['holder_role'] ?? '')));
if (!in_array($rawRole, ['matron', 'patron'], true)) {
    header('Location: account-holder-login.php');
    exit;
}

$holder_id   = (int)($_SESSION['holder_id'] ?? 0);
$school_id   = (int)($_SESSION['holder_school_id'] ?? $_SESSION['school_id'] ?? 0);
$holderName  = trim((string)($_SESSION['holder_name'] ?? '')) ?: ucfirst($rawRole);
$holderRole  = trim((string)($_SESSION['holder_role'] ?? '')) ?: ucfirst($rawRole);
$holderPhoto = trim((string)($_SESSION['holder_photo'] ?? ''));
$schoolName  = trim((string)($_SESSION['holder_school'] ?? $_SESSION['school_name'] ?? '')) ?: 'School';
$schoolLogo  = trim((string)($_SESSION['holder_logo'] ?? $_SESSION['school_logo'] ?? '')) ?: 'logo.png';

if ($holder_id <= 0 || $school_id <= 0) {
    header('Location: account-holder-login.php');
    exit;
}

$initials = '';
foreach (preg_split('/\s+/', $holderName) as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === '') {
    $initials = strtoupper(substr($rawRole, 0, 1)) ?: 'M';
}
$shortSchool = function_exists('mb_strimwidth')
    ? mb_strimwidth($schoolName, 0, 24, '…')
    : substr($schoolName, 0, 24);

/*
|--------------------------------------------------------------------------
| SCHEMA HELPERS
|--------------------------------------------------------------------------
*/
function ama_table_exists($conn, $table) {
    $clean = str_replace('`', '', (string)$table);
    $esc   = mysqli_real_escape_string($conn, $clean);
    $res   = @mysqli_query($conn, "SHOW TABLES LIKE '{$esc}'");
    return ($res && mysqli_num_rows($res) > 0);
}

function ama_get_cols($conn, $table) {
    $cols  = [];
    $clean = str_replace('`', '', (string)$table);
    $res   = @mysqli_query($conn, "SHOW COLUMNS FROM `{$clean}`");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $cols[strtolower($row['Field'])] = $row['Field'];
        }
    }
    return $cols;
}

function ama_student_name_expr($sCols, $alias = 's') {
    if (empty($sCols)) return null;
    $a = $alias !== '' ? "`{$alias}`." : '';
    if (isset($sCols['full_name'])) {
        return "{$a}`{$sCols['full_name']}`";
    }
    if (isset($sCols['name'])) {
        return "{$a}`{$sCols['name']}`";
    }
    if (isset($sCols['first_name']) || isset($sCols['last_name'])) {
        $fn     = isset($sCols['first_name']) ? "COALESCE({$a}`{$sCols['first_name']}`, '')" : "''";
        $ln     = isset($sCols['last_name'])  ? "COALESCE({$a}`{$sCols['last_name']}`, '')"  : "''";
        return "NULLIF(TRIM(CONCAT({$fn}, ' ', {$ln})), '')";
    }
    return null;
}

function ama_level_key_to_enum($key) {
    $k = strtolower(trim((string)$key));
    $map = [
        'nursery' => 'Nursery',
        'primary' => 'Primary',
        'olevel'  => 'O_Level', 'o_level' => 'O_Level', 'o-level' => 'O_Level',
        'alevel'  => 'A_Level', 'a_level' => 'A_Level', 'a-level' => 'A_Level',
    ];
    return $map[$k] ?? null;
}

/*
|--------------------------------------------------------------------------
| ENSURE ANNOUNCEMENT TABLES EXIST
|--------------------------------------------------------------------------
*/
@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    sender_type ENUM('system','school') NOT NULL DEFAULT 'school',
    sender_id INT DEFAULT NULL,
    sender_name VARCHAR(150) NOT NULL DEFAULT 'Staff',
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    priority ENUM('normal','high','urgent') NOT NULL DEFAULT 'normal',
    audience ENUM('all','teachers','parents','students','accounts') NOT NULL DEFAULT 'students',
    scope_type ENUM('all','level','class','individual') NOT NULL DEFAULT 'all',
    scope_level VARCHAR(20) DEFAULT NULL,
    scope_class INT DEFAULT NULL,
    total_recipients INT NOT NULL DEFAULT 0,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sa_school (school_id),
    KEY idx_sa_sender (sender_type),
    KEY idx_sa_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_announcement_recipients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    announcement_id INT NOT NULL,
    school_id INT NOT NULL,
    recipient_type ENUM('teacher','parent','student','account') NOT NULL,
    recipient_id INT NOT NULL,
    recipient_name VARCHAR(150) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME DEFAULT NULL,
    delivered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sar_ann (announcement_id),
    KEY idx_sar_school (school_id),
    KEY idx_sar_rec (recipient_type, recipient_id),
    KEY idx_sar_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

@mysqli_query($conn, "
CREATE TABLE IF NOT EXISTS school_announcement_holder_reads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    holder_id INT NOT NULL,
    school_id INT NOT NULL,
    origin ENUM('local','admin') NOT NULL DEFAULT 'local',
    announcement_id INT NOT NULL,
    read_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_holder_ann (holder_id, origin, announcement_id),
    KEY idx_hahr_holder (holder_id, school_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

/*
|--------------------------------------------------------------------------
| AJAX MARK AS READ HANDLER (PER ACCOUNT HOLDER)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_mark_read'])) {
    header('Content-Type: application/json');
    $ann_id = (int)($_POST['announcement_id'] ?? 0);
    $origin = (($_POST['origin'] ?? 'local') === 'admin') ? 'admin' : 'local';

    if ($ann_id <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid announcement ID']);
        exit;
    }

    $stmt_mr = mysqli_prepare($conn, "
        INSERT INTO school_announcement_holder_reads (holder_id, school_id, origin, announcement_id, read_at)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE read_at = NOW()
    ");
    if ($stmt_mr) {
        mysqli_stmt_bind_param($stmt_mr, "iisi", $holder_id, $school_id, $origin, $ann_id);
        $ok = mysqli_stmt_execute($stmt_mr);
        mysqli_stmt_close($stmt_mr);
        echo json_encode(['ok' => (bool)$ok]);
    } else {
        echo json_encode(['ok' => false, 'error' => mysqli_error($conn)]);
    }
    exit;
}

/*
|--------------------------------------------------------------------------
| HANDLE SENDING STUDENT ANNOUNCEMENTS (POST)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_announcement'])) {
    $title       = trim((string)($_POST['title'] ?? ''));
    $body        = trim((string)($_POST['body'] ?? ''));
    $audience    = 'students';
    $priority    = $_POST['priority'] ?? 'normal';
    $scope_type  = $_POST['scope_type'] ?? 'all';
    $scope_level = trim((string)($_POST['scope_level'] ?? ''));
    $scope_class = (int)($_POST['scope_class'] ?? 0);
    $scope_indiv = (int)($_POST['scope_individual'] ?? 0);

    $errors = [];
    if ($title === '' || mb_strlen($title) < 2) {
        $errors[] = "Title is required (min 2 characters).";
    }
    if ($body === '' || mb_strlen($body) < 2) {
        $errors[] = "Message is required (min 2 characters).";
    }
    if (!in_array($priority, ['normal', 'high', 'urgent'], true)) {
        $priority = 'normal';
    }
    if (!in_array($scope_type, ['all', 'level', 'class', 'individual'], true)) {
        $scope_type = 'all';
    }
    if ($scope_type === 'level' && $scope_level === '') {
        $errors[] = "Please choose a level.";
    }
    if ($scope_type === 'class' && $scope_class <= 0) {
        $errors[] = "Please choose a class.";
    }
    if ($scope_type === 'individual' && $scope_indiv <= 0) {
        $errors[] = "Please choose an individual student.";
    }

    if (!empty($errors)) {
        header("Location: acc-matron-announcements.php?error=" . urlencode(implode(' ', $errors)));
        exit;
    }

    $resolve_students = function($sType, $sLevel, $sClass, $sIndiv) use ($conn, $school_id) {
        if (!ama_table_exists($conn, 'students')) return [];
        $sCols    = ama_get_cols($conn, 'students');
        $nameExpr = ama_student_name_expr($sCols, 's');
        if ($nameExpr === null) return [];

        $cColReal   = $sCols['class_id'] ?? null;
        $hasStatus  = isset($sCols['status']);
        $hasSchool  = isset($sCols['school_id']);
        $hasClasses = ama_table_exists($conn, 'classes');
        $cCols      = $hasClasses ? ama_get_cols($conn, 'classes') : [];
        $cLvlCol    = $cCols['level'] ?? null;

        $sql = "SELECT s.id, {$nameExpr} AS name FROM students s";
        if ($sType === 'level' && $sLevel !== '' && $hasClasses && $cColReal && $cLvlCol) {
            $sql .= " INNER JOIN classes c ON c.id = s.`{$cColReal}`";
        }

        $where  = [];
        $params = [];
        $types  = "";

        if ($hasSchool) {
            $where[]  = "s.`{$sCols['school_id']}` = ?";
            $params[] = $school_id;
            $types   .= "i";
        }
        if ($hasStatus) {
            $where[] = "s.`{$sCols['status']}` = 'active'";
        }
        if ($sType === 'individual' && $sIndiv > 0) {
            $where[]  = "s.id = ?";
            $params[] = $sIndiv;
            $types   .= "i";
        } elseif ($sType === 'class' && $sClass > 0 && $cColReal) {
            $where[]  = "s.`{$cColReal}` = ?";
            $params[] = $sClass;
            $types   .= "i";
        } elseif ($sType === 'level' && $sLevel !== '' && $hasClasses && $cColReal && $cLvlCol) {
            $where[]  = "c.`{$cLvlCol}` = ?";
            $params[] = $sLevel;
            $types   .= "s";
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        $sql .= " ORDER BY name ASC";

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return [];
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $out = [];
        while ($row = mysqli_fetch_assoc($res)) {
            if (!empty($row['name'])) {
                $out[] = [
                    'type' => 'student',
                    'id'   => (int)$row['id'],
                    'name' => (string)$row['name'],
                ];
            }
        }
        mysqli_stmt_close($stmt);
        return $out;
    };

    $recipients = $resolve_students($scope_type, $scope_level, $scope_class, $scope_indiv);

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
        header("Location: acc-matron-announcements.php?error=" . urlencode("No students matched your selection."));
        exit;
    }

    mysqli_begin_transaction($conn);
    try {
        $total = count($recipients);
        $senderDisplay = $holderName . " (" . $holderRole . ")";

        $ins = mysqli_prepare($conn, "
            INSERT INTO school_announcements
                (school_id, sender_type, sender_id, sender_name, title, body, priority,
                 audience, scope_type, scope_level, scope_class, total_recipients)
            VALUES (?, 'school', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if (!$ins) {
            throw new Exception(mysqli_error($conn));
        }

        $scope_class_val = ($scope_type === 'class' && $scope_class > 0) ? $scope_class : null;
        $scope_level_val = ($scope_type === 'level' && $scope_level !== '') ? $scope_level : null;

        mysqli_stmt_bind_param(
            $ins,
            "iissssssssi",
            $school_id,
            $holder_id,
            $senderDisplay,
            $title,
            $body,
            $priority,
            $audience,
            $scope_type,
            $scope_level_val,
            $scope_class_val,
            $total
        );
        if (!mysqli_stmt_execute($ins)) {
            throw new Exception(mysqli_stmt_error($ins));
        }
        $ann_id = (int)mysqli_insert_id($conn);
        mysqli_stmt_close($ins);

        $ins_rec = mysqli_prepare($conn, "
            INSERT INTO school_announcement_recipients
                (announcement_id, school_id, recipient_type, recipient_id, recipient_name)
            VALUES (?, ?, ?, ?, ?)
        ");
        if ($ins_rec) {
            foreach ($recipients as $r) {
                mysqli_stmt_bind_param(
                    $ins_rec,
                    "iisis",
                    $ann_id,
                    $school_id,
                    $r['type'],
                    $r['id'],
                    $r['name']
                );
                mysqli_stmt_execute($ins_rec);
            }
            mysqli_stmt_close($ins_rec);
        }

        mysqli_commit($conn);
        header("Location: acc-matron-announcements.php?sent=1&n=" . $total);
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        header("Location: acc-matron-announcements.php?error=" . urlencode("Could not send announcement: " . $e->getMessage()));
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| SUPPORTING DATA FOR STUDENT TARGETING UI
|--------------------------------------------------------------------------
*/
$levels = [];
if (ama_table_exists($conn, 'academic_levels')) {
    $alCols = ama_get_cols($conn, 'academic_levels');
    if (isset($alCols['level_key']) && isset($alCols['level_name'])) {
        $alWhere = isset($alCols['school_id']) ? "`{$alCols['school_id']}` = {$school_id}" : "1=1";
        if (isset($alCols['is_active'])) {
            $alWhere .= " AND `{$alCols['is_active']}` = 1";
        }
        $lvl_res = @mysqli_query($conn, "SELECT `{$alCols['level_key']}` AS level_key, `{$alCols['level_name']}` AS level_name FROM academic_levels WHERE {$alWhere} ORDER BY id ASC");
        if ($lvl_res) {
            while ($row = mysqli_fetch_assoc($lvl_res)) {
                $levels[] = $row;
            }
        }
    }
}

$classes = [];
if (ama_table_exists($conn, 'classes')) {
    $cCols    = ama_get_cols($conn, 'classes');
    $cNameCol = $cCols['class_name'] ?? $cCols['name'] ?? null;
    $cLvlCol  = $cCols['level'] ?? null;
    if ($cNameCol) {
        $cWhere    = isset($cCols['school_id']) ? "WHERE `{$cCols['school_id']}` = {$school_id}" : "";
        $lvlSelect = $cLvlCol ? ", `{$cLvlCol}` AS level" : ", '' AS level";
        $orderBy   = $cLvlCol
            ? "ORDER BY FIELD(`{$cLvlCol}`,'Nursery','Primary','O_Level','A_Level'), `{$cNameCol}` ASC"
            : "ORDER BY `{$cNameCol}` ASC";
        $cls_res = @mysqli_query($conn, "SELECT id, `{$cNameCol}` AS class_name{$lvlSelect} FROM classes {$cWhere} {$orderBy}");
        if ($cls_res) {
            while ($row = mysqli_fetch_assoc($cls_res)) {
                $classes[] = $row;
            }
        }
    }
}

$students = [];
if (ama_table_exists($conn, 'students')) {
    $sCols    = ama_get_cols($conn, 'students');
    $nameExpr = ama_student_name_expr($sCols, 's');
    if ($nameExpr !== null) {
        $cColReal   = $sCols['class_id'] ?? null;
        $hasSchool  = isset($sCols['school_id']);
        $hasStatus  = isset($sCols['status']);
        $hasClasses = ama_table_exists($conn, 'classes');
        $cCols      = $hasClasses ? ama_get_cols($conn, 'classes') : [];
        $cNameCol   = $cCols['class_name'] ?? $cCols['name'] ?? null;
        $cLvlCol    = $cCols['level'] ?? null;

        $canJoinClass = ($hasClasses && $cColReal && $cNameCol);
        $classSelect  = $cColReal ? ", s.`{$cColReal}` AS class_id" : ", NULL AS class_id";
        $cNameSelect  = $canJoinClass ? ", c.`{$cNameCol}` AS class_name" : ", '' AS class_name";
        $cLvlSelect   = ($canJoinClass && $cLvlCol) ? ", c.`{$cLvlCol}` AS level" : ", '' AS level";
        $joinSql      = $canJoinClass ? " LEFT JOIN classes c ON c.id = s.`{$cColReal}`" : "";

        $sql = "SELECT s.id, {$nameExpr} AS name{$classSelect}{$cNameSelect}{$cLvlSelect} FROM students s{$joinSql}";

        $sWhere = [];
        if ($hasSchool) {
            $sWhere[] = "s.`{$sCols['school_id']}` = {$school_id}";
        }
        if ($hasStatus) {
            $sWhere[] = "s.`{$sCols['status']}` = 'active'";
        }
        if (!empty($sWhere)) {
            $sql .= " WHERE " . implode(" AND ", $sWhere);
        }
        $sql .= " ORDER BY name ASC";

        $sres = @mysqli_query($conn, $sql);
        if ($sres) {
            while ($row = mysqli_fetch_assoc($sres)) {
                if (!empty($row['name'])) {
                    $students[] = $row;
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| FETCH ANNOUNCEMENTS (SYSTEM ADMIN + SCHOOL + ACCOUNT HOLDERS)
|--------------------------------------------------------------------------
*/
$tab    = $_GET['tab'] ?? 'inbox';
$filter = $_GET['filter'] ?? 'all';
$q      = trim((string)($_GET['q'] ?? ''));

$admin_tables_exist = ama_table_exists($conn, 'admin_announcements')
                   && ama_table_exists($conn, 'admin_announcement_recipients');

$announcements = [];

if ($tab === 'sent') {
    $where  = ["sa.school_id = ?", "sa.sender_type = 'school'"];
    $params = [$school_id];
    $types  = "i";

    if ($q !== '') {
        $where[]  = "(sa.title LIKE ? OR sa.body LIKE ?)";
        $like     = "%{$q}%";
        $params[] = $like;
        $params[] = $like;
        $types   .= "ss";
    }

    $stmt = mysqli_prepare($conn, "
        SELECT sa.id, 'local' AS origin, sa.sender_type, sa.sender_name, sa.title, sa.body,
               sa.priority, sa.audience, sa.scope_type, sa.scope_level, sa.scope_class,
               sa.total_recipients, 1 AS is_read, sa.created_at
        FROM school_announcements sa
        WHERE " . implode(" AND ", $where) . "
        ORDER BY sa.created_at DESC LIMIT 100
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $announcements[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $where = [
        "sa.school_id = ?",
        "(
            sa.audience IN ('all', 'accounts')
            OR sa.sender_type = 'system'
            OR EXISTS (
                SELECT 1 FROM school_announcement_recipients sar
                WHERE sar.announcement_id = sa.id
                  AND sar.school_id = sa.school_id
                  AND sar.recipient_type = 'account'
                  AND sar.recipient_id = ?
            )
        )"
    ];
    $params = [$school_id, $holder_id];
    $types  = "ii";

    if ($filter === 'system') {
        $where[] = "sa.sender_type = 'system'";
    } elseif ($filter === 'school') {
        $where[] = "sa.sender_type = 'school'";
    }

    if ($q !== '') {
        $where[]  = "(sa.title LIKE ? OR sa.body LIKE ?)";
        $like     = "%{$q}%";
        $params[] = $like;
        $params[] = $like;
        $types   .= "ss";
    }

    $stmt = mysqli_prepare($conn, "
        SELECT sa.id, 'local' AS origin, sa.sender_type, sa.sender_name, sa.title, sa.body,
               sa.priority, sa.audience, sa.scope_type, sa.scope_level, sa.scope_class,
               sa.total_recipients,
               CASE WHEN hr.id IS NOT NULL THEN 1 ELSE 0 END AS is_read,
               sa.created_at
        FROM school_announcements sa
        LEFT JOIN school_announcement_holder_reads hr
               ON hr.announcement_id = sa.id
              AND hr.origin = 'local'
              AND hr.holder_id = ?
        WHERE " . implode(" AND ", $where) . "
        ORDER BY sa.created_at DESC LIMIT 100
    ");
    if ($stmt) {
        $allParams = array_merge([$holder_id], $params);
        $allTypes  = "i" . $types;
        mysqli_stmt_bind_param($stmt, $allTypes, ...$allParams);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $row['is_read'] = (int)$row['is_read'];
            $announcements[] = $row;
        }
        mysqli_stmt_close($stmt);
    }

    if ($filter !== 'school' && $admin_tables_exist) {
        $aaCols    = ama_get_cols($conn, 'admin_announcements');
        $audExpr   = isset($aaCols['audience']) ? "COALESCE(aa.`{$aaCols['audience']}`, 'all')" : "'all'";
        $scopeExpr = isset($aaCols['scope_type']) ? "COALESCE(aa.`{$aaCols['scope_type']}`, 'school')" : "'school'";
        $audFilter = isset($aaCols['audience'])
            ? " AND (aa.`{$aaCols['audience']}` IS NULL OR aa.`{$aaCols['audience']}` IN ('', 'all', 'schools', 'accounts'))"
            : "";

        $awhere = [
            "aar.recipient_type = 'school'",
            "aar.recipient_id = ?"
        ];
        $aparams = [$holder_id, $school_id];
        $atypes  = "ii";

        if ($q !== '') {
            $awhere[]  = "(aa.title LIKE ? OR aa.body LIKE ?)";
            $like      = "%{$q}%";
            $aparams[] = $like;
            $aparams[] = $like;
            $atypes   .= "ss";
        }

        $astmt = mysqli_prepare($conn, "
            SELECT aa.id, 'admin' AS origin, 'system' AS sender_type, aa.sender_name,
                   aa.title, aa.body, aa.priority, {$audExpr} AS audience,
                   {$scopeExpr} AS scope_type, NULL AS scope_level,
                   NULL AS scope_class, 1 AS total_recipients,
                   CASE WHEN hr.id IS NOT NULL THEN 1 ELSE 0 END AS is_read,
                   aa.created_at
            FROM admin_announcements aa
            INNER JOIN admin_announcement_recipients aar
                    ON aar.announcement_id = aa.id
            LEFT JOIN school_announcement_holder_reads hr
                   ON hr.announcement_id = aa.id
                  AND hr.origin = 'admin'
                  AND hr.holder_id = ?
            WHERE " . implode(" AND ", $awhere) . $audFilter . "
            ORDER BY aa.created_at DESC LIMIT 100
        ");
        if ($astmt) {
            mysqli_stmt_bind_param($astmt, $atypes, ...$aparams);
            mysqli_stmt_execute($astmt);
            $ares = mysqli_stmt_get_result($astmt);
            while ($row = mysqli_fetch_assoc($ares)) {
                $row['origin']  = 'admin';
                $row['is_read'] = (int)$row['is_read'];
                $announcements[] = $row;
            }
            mysqli_stmt_close($astmt);
        }
    }

    usort($announcements, function ($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    if (count($announcements) > 100) {
        $announcements = array_slice($announcements, 0, 100);
    }
}

$inboxItems       = ($tab === 'inbox') ? $announcements : [];
$total_all        = count($inboxItems);
$total_system     = 0;
$total_school_in  = 0;
$new_system_count = 0;
$new_school_count = 0;

foreach ($inboxItems as $item) {
    $isSys    = (($item['origin'] ?? '') === 'admin') || (($item['sender_type'] ?? '') === 'system');
    $isUnread = empty($item['is_read']);
    if ($isSys) {
        $total_system++;
        if ($isUnread) $new_system_count++;
    } else {
        $total_school_in++;
        if ($isUnread) $new_school_count++;
    }
}
$total_unread = $new_system_count + $new_school_count;

$total_sent = 0;
$rSent = @mysqli_query($conn, "SELECT COUNT(*) AS total FROM school_announcements WHERE school_id = {$school_id} AND sender_type = 'school'");
if ($rSent) {
    $total_sent = (int)mysqli_fetch_assoc($rSent)['total'];
}

$level_map = [
    'all'      => 'Everyone',
    'teachers' => 'Teachers',
    'parents'  => 'Parents',
    'students' => 'Students',
    'accounts' => 'Account Holders',
    'schools'  => 'Schools',
];
$priority_map = [
    'normal' => ['label' => 'Normal', 'class' => 'gray'],
    'high'   => ['label' => 'High',   'class' => 'orange'],
    'urgent' => ['label' => 'Urgent', 'class' => 'red'],
];
$level_display = [
    'Nursery' => 'Nursery',
    'Primary' => 'Primary',
    'O_Level' => "O' Level",
    'A_Level' => "A' Level",
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | <?= htmlspecialchars($holderRole); ?> Portal</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;--success:#10b981;--success-light:rgba(16,185,129,0.12);--warning:#f59e0b;--warning-light:rgba(245,158,11,0.14);--danger:#ef4444;--danger-light:rgba(239,68,68,0.12);--purple:#7c3aed;--purple-light:rgba(124,58,237,0.12);--sidebar-bg:#fff;--sidebar-hover:rgba(37,99,235,0.06);--sidebar-active:rgba(37,99,235,0.10);--sidebar-text:#475569;--sidebar-text-active:#0f172a;--sidebar-border:#e2e8f0;--sidebar-title:#94a3b8;--bg-body:#f8fafc;--bg-card:#fff;--bg-alt:#f1f5f9;--text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;--border-color:#e2e8f0;--shadow-sm:0 1px 3px rgba(0,0,0,0.06);--shadow-md:0 4px 12px rgba(0,0,0,0.07);}
        [data-theme="dark"]{--primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;--success:#34d399;--success-light:rgba(16,185,129,0.15);--warning:#fbbf24;--warning-light:rgba(245,158,11,0.18);--danger:#f87171;--danger-light:rgba(239,68,68,0.15);--purple:#a78bfa;--purple-light:rgba(167,139,250,0.15);--sidebar-bg:#0f172a;--sidebar-hover:rgba(255,255,255,0.06);--sidebar-active:rgba(59,130,246,0.18);--sidebar-text:#cbd5e1;--sidebar-text-active:#fff;--sidebar-border:rgba(255,255,255,0.08);--sidebar-title:#94a3b8;--bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#1a2332;--text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;--border-color:#334155;--shadow-sm:0 1px 3px rgba(0,0,0,0.3);--shadow-md:0 4px 12px rgba(0,0,0,0.4);}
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
        .nav-item{display:flex;align-items:center;gap:11px;padding:10px 14px;border-radius:10px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;margin-bottom:4px;position:relative;transition:all .2s;}
        .nav-item:hover{background:var(--sidebar-hover);}
        .nav-item.active{background:var(--sidebar-active);color:var(--sidebar-text-active);font-weight:600;}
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
        .theme-btn{width:40px;height:40px;border-radius:50%;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);display:flex;align-items:center;justify-content:center;cursor:pointer;}
        .content{padding:28px;flex:1;}

        .alert{padding:13px 16px;border-radius:10px;margin-bottom:20px;font-size:14px;display:flex;align-items:flex-start;gap:10px;}
        .alert-success{background:var(--success-light);color:#059669;border:1px solid rgba(16,185,129,0.25);}
        [data-theme="dark"] .alert-success{color:#34d399;}
        .alert-error{background:var(--danger-light);color:#dc2626;border:1px solid rgba(239,68,68,0.25);}
        [data-theme="dark"] .alert-error{color:#f87171;}

        .page-head{margin-bottom:22px;}
        .page-head h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px;}
        .page-head h1 i{color:var(--primary);}
        .page-head .sub{font-size:13.5px;color:var(--text-muted);margin-top:4px;}

        .summaries{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:22px;}
        .sum-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:18px;display:flex;align-items:center;gap:14px;box-shadow:var(--shadow-sm);}
        .sum-icon{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:19px;color:#fff;flex-shrink:0;}
        .sum-icon.blue{background:linear-gradient(135deg,#2563eb,#3b82f6);}
        .sum-icon.purple{background:linear-gradient(135deg,#7c3aed,#a78bfa);}
        .sum-icon.green{background:linear-gradient(135deg,#10b981,#34d399);}
        .sum-icon.orange{background:linear-gradient(135deg,#f59e0b,#fbbf24);}
        .sum-info .num{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;line-height:1.2;}
        .sum-info .lbl{font-size:12.5px;color:var(--text-muted);margin-top:2px;}

        .ann-layout{display:grid;grid-template-columns:1fr 440px;gap:22px;align-items:start;}
        @media(max-width:1180px){.ann-layout{grid-template-columns:1fr;}}

        .panel{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;overflow:hidden;box-shadow:var(--shadow-sm);}
        .panel-head{padding:16px 22px;border-bottom:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;background:var(--bg-alt);}
        .panel-head h2{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;display:flex;align-items:center;gap:8px;}
        .panel-head h2 i{color:var(--primary);}
        .panel-body{padding:20px 22px;}

        .tabs{display:flex;gap:6px;background:var(--bg-alt);padding:5px;border-radius:10px;margin-bottom:14px;}
        .tab{flex:1;padding:8px 12px;border-radius:8px;font-size:13px;font-weight:600;text-align:center;color:var(--text-secondary);text-decoration:none;}
        .tab.active{background:var(--bg-card);color:var(--primary);box-shadow:var(--shadow-sm);}

        .filter-row{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;}
        .filter-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);font-size:12.5px;font-weight:600;text-decoration:none;}
        .filter-chip.active{background:var(--primary);border-color:var(--primary);color:#fff;}
        .filter-chip .new-badge{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#ef4444;color:#fff;font-size:11px;font-weight:700;}
        .filter-chip.active .new-badge{background:#fff;color:#dc2626;}
        .filter-chip .new-badge.is-zero{display:none;}

        .search-box{position:relative;margin-bottom:14px;}
        .search-box i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;}
        .search-box input{width:100%;padding:10px 14px 10px 36px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-size:13.5px;outline:none;}
        .search-box input:focus{border-color:var(--primary);background:var(--bg-card);}

        .ann-list{display:flex;flex-direction:column;gap:12px;max-height:740px;overflow-y:auto;}
        .ann-item{background:var(--bg-card);border:1px solid var(--border-color);border-radius:12px;padding:15px 17px;cursor:pointer;transition:all .2s;}
        .ann-item:hover{border-color:var(--primary);box-shadow:var(--shadow-md);}
        .ann-item.unread{border-left:4px solid #ef4444;background:rgba(239,68,68,0.03);}
        .ann-item.read-done{border-left:3px solid var(--border-color);background:var(--bg-card);}

        .ann-item-head{display:flex;align-items:flex-start;gap:12px;margin-bottom:8px;}
        .ann-item-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:15px;color:#fff;flex-shrink:0;}
        .ann-item-icon.system,.ann-item-icon.admin{background:linear-gradient(135deg,#7c3aed,#a78bfa);}
        .ann-item-icon.school{background:linear-gradient(135deg,#2563eb,#3b82f6);}
        .ann-item-title{font-size:14.5px;font-weight:700;margin-bottom:3px;}
        .ann-item-meta{font-size:12px;color:var(--text-muted);display:flex;flex-wrap:wrap;gap:6px;align-items:center;}
        .ann-item-text{font-size:13.5px;color:var(--text-secondary);line-height:1.6;margin-top:6px;}
        .ann-item-foot{display:flex;align-items:center;gap:8px;margin-top:10px;flex-wrap:wrap;}

        .pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:50px;font-size:11px;font-weight:700;}
        .pill.blue{background:rgba(37,99,235,0.12);color:#2563eb;}
        .pill.purple,.pill.violet{background:rgba(124,58,237,0.12);color:#7c3aed;}
        .pill.teal{background:rgba(20,184,166,0.12);color:#0d9488;}
        .pill.gray{background:rgba(100,116,139,0.14);color:#475569;}
        .pill.orange{background:rgba(245,158,11,0.15);color:#b45309;}
        .pill.red{background:rgba(239,68,68,0.14);color:#dc2626;}

        .compose-form .form-group{margin-bottom:14px;}
        .compose-form label{display:block;font-size:12px;font-weight:700;color:var(--text-secondary);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;}
        .compose-form input[type="text"],.compose-form textarea,.compose-form select{width:100%;padding:10px 12px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-family:inherit;font-size:13.5px;outline:none;}
        .compose-form textarea{min-height:110px;resize:vertical;}
        .compose-form input:focus,.compose-form textarea:focus,.compose-form select:focus{border-color:var(--primary);background:var(--bg-card);}

        .student-target-banner{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1.5px solid var(--primary);border-radius:10px;background:var(--primary-light);color:var(--primary-dark);font-size:13px;font-weight:700;}
        [data-theme="dark"] .student-target-banner{color:#93c5fd;}

        .scope-panel{margin-top:10px;padding:12px;background:var(--bg-alt);border:1.5px dashed var(--border-color);border-radius:10px;}
        .scope-modes{display:grid;grid-template-columns:repeat(4,1fr);gap:4px;background:var(--bg-card);padding:4px;border-radius:8px;border:1px solid var(--border-color);margin-bottom:10px;}
        .scope-mode{text-align:center;padding:6px 4px;font-size:11.5px;font-weight:700;border-radius:6px;cursor:pointer;color:var(--text-secondary);}
        .scope-mode.active{background:var(--primary);color:#fff;}
        .scope-body{display:none;}
        .scope-body.show{display:block;}

        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 18px;border-radius:10px;font-size:13.5px;font-weight:600;text-decoration:none;cursor:pointer;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);}
        .btn.primary{background:var(--primary);color:#fff;border-color:var(--primary);width:100%;}
        .btn.primary:hover{background:var(--primary-dark);}

        .empty-state{text-align:center;padding:40px 16px;color:var(--text-muted);}
        .empty-state i{font-size:38px;opacity:.35;margin-bottom:10px;display:block;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}}
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="<?= htmlspecialchars($schoolLogo ?: 'logo.png'); ?>" alt="<?= htmlspecialchars($schoolName); ?>">
            <div class="sidebar-brand">Educ<span>Bridge</span><small><?= htmlspecialchars($shortSchool); ?></small></div>
        </div>
       <nav class="sidebar-nav">
            <div class="nav-section-title">Matron Menu</div>
            <a href="acc-matron-dashboard.php" class="nav-item active"><i class="fas fa-house-user"></i> Dashboard</a>
            <a href="acc-matron-attendance.php" class="nav-item"><i class="fas fa-user-check"></i> Attendance</a>
            <a href="acc-matron-checkin.php" class="nav-item"><i class="fas fa-sign-in-alt"></i> Check In</a>
            <a href="acc-matron-dormitory.php" class="nav-item"><i class="fas fa-building"></i> Dormitory Management</a>
            <a href="acc-matron-activities.php" class="nav-item"><i class="fas fa-running"></i> School Activities</a>
            <a href="acc-matron-events.php" class="nav-item"><i class="fas fa-calendar-alt"></i> Events</a>
            <a href="acc-matron-announcements.php" class="nav-item"><i class="fas fa-bullhorn"></i> Announcements</a>
        </nav>
        <div class="sidebar-profile">
            <?php if ($holderPhoto !== ''): ?>
                <img src="<?= htmlspecialchars($holderPhoto); ?>" alt="<?= htmlspecialchars($holderName); ?>" class="mini-avatar">
            <?php else: ?>
                <div class="mini-avatar"><?= htmlspecialchars($initials); ?></div>
            <?php endif; ?>
            <div class="sidebar-profile-info">
                <div class="p-name"><?= htmlspecialchars($holderName); ?></div>
                <div class="p-role"><?= htmlspecialchars($holderRole); ?></div>
            </div>
            <a href="acc-matron-announcements.php?logout=1" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Announcements</div>
                    <div class="page-subtitle"><?= htmlspecialchars($schoolName); ?> · <?= htmlspecialchars($holderRole); ?></div>
                </div>
            </div>
            <button class="theme-btn" id="themeToggle" title="Toggle theme"><i class="fas fa-moon"></i></button>
        </header>

        <main class="content">
            <?php if (isset($_GET['sent']) && $_GET['sent'] === '1'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span>Announcement sent successfully to <strong><?= (int)($_GET['n'] ?? 0); ?></strong> student(s).</span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars(urldecode($_GET['error'])); ?></span>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <h1><i class="fas fa-bullhorn"></i> Announcements</h1>
                <div class="sub">Receive announcements, click to mark them read, and send notices to students (all, by level, by class, or individual)</div>
            </div>

            <div class="summaries">
                <div class="sum-card">
                    <div class="sum-icon blue"><i class="fas fa-inbox"></i></div>
                    <div class="sum-info"><div class="num"><?= $total_all; ?></div><div class="lbl">Inbox Items</div></div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon purple"><i class="fas fa-satellite-dish"></i></div>
                    <div class="sum-info"><div class="num"><?= $total_system; ?></div><div class="lbl">From System</div></div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon green"><i class="fas fa-paper-plane"></i></div>
                    <div class="sum-info"><div class="num"><?= $total_sent; ?></div><div class="lbl">Sent by School</div></div>
                </div>
                <div class="sum-card">
                    <div class="sum-icon orange"><i class="fas fa-envelope-open-text"></i></div>
                    <div class="sum-info"><div class="num" id="unreadCount"><?= $total_unread; ?></div><div class="lbl">Unread</div></div>
                </div>
            </div>

            <div class="ann-layout">
                <!-- LEFT: INBOX & SENT -->
                <div class="panel">
                    <div class="panel-head">
                        <h2><i class="fas fa-inbox"></i> <?= $tab === 'sent' ? 'Sent Announcements' : 'Inbox'; ?></h2>
                    </div>
                    <div class="panel-body">
                        <div class="tabs">
                            <a href="?tab=inbox&filter=<?= htmlspecialchars($filter); ?>&q=<?= urlencode($q); ?>" class="tab <?= $tab === 'inbox' ? 'active' : ''; ?>">
                                <i class="fas fa-inbox"></i> Received
                            </a>
                            <a href="?tab=sent&q=<?= urlencode($q); ?>" class="tab <?= $tab === 'sent' ? 'active' : ''; ?>">
                                <i class="fas fa-paper-plane"></i> Sent
                            </a>
                        </div>

                        <?php if ($tab === 'inbox'): ?>
                            <div class="filter-row">
                                <a href="?tab=inbox&filter=all&q=<?= urlencode($q); ?>" class="filter-chip <?= $filter === 'all' ? 'active' : ''; ?>">
                                    All <span class="new-badge<?= $total_unread <= 0 ? ' is-zero' : ''; ?>" id="badgeAll"><?= $total_unread; ?></span>
                                </a>
                                <a href="?tab=inbox&filter=system&q=<?= urlencode($q); ?>" class="filter-chip <?= $filter === 'system' ? 'active' : ''; ?>">
                                    <i class="fas fa-satellite-dish"></i> From System <span class="new-badge<?= $new_system_count <= 0 ? ' is-zero' : ''; ?>" id="badgeSystem"><?= $new_system_count; ?></span>
                                </a>
                                <a href="?tab=inbox&filter=school&q=<?= urlencode($q); ?>" class="filter-chip <?= $filter === 'school' ? 'active' : ''; ?>">
                                    <i class="fas fa-school"></i> From School <span class="new-badge<?= $new_school_count <= 0 ? ' is-zero' : ''; ?>" id="badgeSchool"><?= $new_school_count; ?></span>
                                </a>
                            </div>
                        <?php endif; ?>

                        <form method="GET" class="search-box">
                            <input type="hidden" name="tab" value="<?= htmlspecialchars($tab); ?>">
                            <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
                            <i class="fas fa-search"></i>
                            <input type="text" name="q" placeholder="Search announcements..." value="<?= htmlspecialchars($q); ?>">
                        </form>

                        <?php if (!empty($announcements)): ?>
                            <div class="ann-list" id="annList">
                                <?php foreach ($announcements as $a):
                                    $origin    = $a['origin'] ?? 'local';
                                    $is_admin  = ($origin === 'admin');
                                    $is_system = ($a['sender_type'] === 'system');
                                    $prio_info = $priority_map[$a['priority'] ?? 'normal'] ?? $priority_map['normal'];
                                    $aud_label = $level_map[$a['audience']] ?? $a['audience'];
                                    $is_unread = ($tab !== 'sent') && empty($a['is_read']);
                                ?>
                                    <div class="ann-item <?= $is_unread ? 'unread' : 'read-done'; ?>"
                                         data-ann-id="<?= (int)$a['id']; ?>"
                                         data-origin="<?= htmlspecialchars($origin); ?>"
                                         data-sender-type="<?= ($is_admin || $is_system) ? 'system' : 'school'; ?>"
                                         data-read="<?= $is_unread ? '0' : '1'; ?>"
                                         title="<?= $is_unread ? 'Click to mark as read' : 'Already read'; ?>">
                                        <div class="ann-item-head">
                                            <div class="ann-item-icon <?= $is_admin ? 'admin' : ($is_system ? 'system' : 'school'); ?>">
                                                <i class="fas <?= ($is_admin || $is_system) ? 'fa-satellite-dish' : 'fa-school'; ?>"></i>
                                            </div>
                                            <div style="flex:1;min-width:0;">
                                                <div class="ann-item-title"><?= htmlspecialchars($a['title']); ?></div>
                                                <div class="ann-item-meta">
                                                    <strong><?= htmlspecialchars($a['sender_name']); ?></strong>
                                                    <span>·</span>
                                                    <span><?= date('M j, Y · g:i A', strtotime($a['created_at'])); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ann-item-text"><?= nl2br(htmlspecialchars($a['body'])); ?></div>
                                        <div class="ann-item-foot">
                                            <span class="pill <?= ($is_admin || $is_system) ? 'purple' : 'blue'; ?>">
                                                <?= $is_admin ? 'System Admin' : ($is_system ? 'System' : 'School'); ?>
                                            </span>
                                            <span class="pill teal"><i class="fas fa-users"></i> <?= htmlspecialchars($aud_label); ?></span>
                                            <span class="pill <?= $prio_info['class']; ?>"><?= htmlspecialchars($prio_info['label']); ?></span>
                                            <?php if ($is_unread): ?>
                                                <span class="pill red new-pill"><i class="fas fa-circle" style="font-size:6px;"></i> New</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h3>No announcements found</h3>
                                <p>Announcements from the system admin, your school, or sent items will appear here.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RIGHT: SEND TO STUDENTS -->
                <div class="panel">
                    <div class="panel-head">
                        <h2><i class="fas fa-paper-plane"></i> Send to Students</h2>
                    </div>
                    <div class="panel-body">
                        <form method="POST" action="acc-matron-announcements.php" class="compose-form" id="composeForm">
                            <input type="hidden" name="send_announcement" value="1">
                            <input type="hidden" name="audience" value="students">
                            <input type="hidden" name="scope_type" id="hiddenScopeType" value="all">

                            <div class="form-group">
                                <label for="title">Title *</label>
                                <input type="text" id="title" name="title" maxlength="200" required placeholder="e.g. Dormitory Inspection / Evening Prep">
                            </div>

                            <div class="form-group">
                                <label>Student Target *</label>
                                <div class="student-target-banner">
                                    <i class="fas fa-user-graduate"></i>
                                    <span>Recipients: Students</span>
                                </div>

                                <div class="scope-panel" id="scopePanel">
                                    <div class="scope-modes" id="scopeModes">
                                        <div class="scope-mode active" data-mode="all">All Students</div>
                                        <div class="scope-mode" data-mode="level">By Level</div>
                                        <div class="scope-mode" data-mode="class">By Class</div>
                                        <div class="scope-mode" data-mode="individual">Individual</div>
                                    </div>

                                    <div class="scope-body" data-mode="level">
                                        <select name="scope_level" id="scopeLevel">
                                            <option value="">— Choose a level —</option>
                                            <?php foreach ($levels as $lv):
                                                $enum = ama_level_key_to_enum($lv['level_key'] ?? '');
                                                if (!$enum) continue;
                                            ?>
                                                <option value="<?= htmlspecialchars($enum); ?>">
                                                    <?= htmlspecialchars($level_display[$enum] ?? $lv['level_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="scope-body" data-mode="class">
                                        <select name="scope_class" id="scopeClass">
                                            <option value="">— Choose a class —</option>
                                            <?php foreach ($classes as $c): ?>
                                                <option value="<?= (int)$c['id']; ?>">
                                                    <?= htmlspecialchars($c['class_name']); ?>
                                                    <?= !empty($c['level']) ? ' (' . htmlspecialchars($level_display[$c['level']] ?? $c['level']) . ')' : ''; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="scope-body" data-mode="individual">
                                        <select name="scope_individual" id="scopeIndividual">
                                            <option value="">— Choose a student —</option>
                                            <?php foreach ($students as $st): ?>
                                                <option value="<?= (int)$st['id']; ?>">
                                                    <?= htmlspecialchars($st['name']); ?>
                                                    <?= !empty($st['class_name']) ? ' (' . htmlspecialchars($st['class_name']) . ')' : ''; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="priority">Priority</label>
                                <select name="priority" id="priority">
                                    <option value="normal" selected>Normal</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="body">Message *</label>
                                <textarea id="body" name="body" maxlength="3000" required placeholder="Write your announcement for students..."></textarea>
                            </div>

                            <button type="submit" class="btn primary" id="sendBtn">
                                <i class="fas fa-paper-plane"></i> Send to Students
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    const html = document.documentElement, toggle = document.getElementById('themeToggle');
    html.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light');
    toggle.addEventListener('click', () => {
        const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        html.setAttribute('data-theme', next);
        localStorage.setItem('educbridge-theme', next);
    });

    const ham = document.getElementById('hamburger'), sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    ham.addEventListener('click', () => { sb.classList.toggle('open'); ov.classList.toggle('show'); });
    ov.addEventListener('click', () => { sb.classList.remove('open'); ov.classList.remove('show'); });

    const scopePanel = document.getElementById('scopePanel');
    const scopeModes = document.getElementById('scopeModes');
    const scopeBodies = scopePanel.querySelectorAll('.scope-body');
    const hiddenScopeType = document.getElementById('hiddenScopeType');

    function setScopeMode(mode) {
        hiddenScopeType.value = mode;
        scopeModes.querySelectorAll('.scope-mode').forEach(m => m.classList.toggle('active', m.dataset.mode === mode));
        scopeBodies.forEach(b => b.classList.toggle('show', b.dataset.mode === mode));
    }

    scopeModes.querySelectorAll('.scope-mode').forEach(m => {
        m.addEventListener('click', () => setScopeMode(m.dataset.mode));
    });

    function updateBadge(el, delta) {
        if (!el) return;
        const n = Math.max(0, (parseInt(el.textContent || '0', 10) || 0) + delta);
        el.textContent = String(n);
        el.classList.toggle('is-zero', n === 0);
    }

    document.querySelectorAll('.ann-item').forEach(item => {
        item.addEventListener('click', () => {
            if (item.dataset.read === '1' || !item.classList.contains('unread')) return;
            item.dataset.read = '1';
            item.classList.remove('unread');
            item.classList.add('read-done');
            item.title = 'Already read';
            const pill = item.querySelector('.new-pill');
            if (pill) pill.remove();

            const unreadEl = document.getElementById('unreadCount');
            if (unreadEl) {
                unreadEl.textContent = String(Math.max(0, (parseInt(unreadEl.textContent || '0', 10) || 0) - 1));
            }
            updateBadge(document.getElementById('badgeAll'), -1);
            if (item.dataset.senderType === 'system') {
                updateBadge(document.getElementById('badgeSystem'), -1);
            } else {
                updateBadge(document.getElementById('badgeSchool'), -1);
            }

            const fd = new URLSearchParams();
            fd.append('ajax_mark_read', '1');
            fd.append('announcement_id', item.dataset.annId);
            fd.append('origin', item.dataset.origin);

            fetch('acc-matron-announcements.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: fd.toString(),
                credentials: 'same-origin'
            }).catch(() => {});
        });
    });
</script>
</body>
</html>