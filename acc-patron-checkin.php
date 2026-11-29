<?php
session_start();
require_once __DIR__ . '/db.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: account-holder-login.php');
    exit;
}

if (empty($_SESSION['holder_id']) || empty($_SESSION['holder_verified'])) {
    header('Location: account-holder-login.php');
    exit;
}

$holderRoleLower = strtolower(trim((string)($_SESSION['holder_role'] ?? '')));
if ($holderRoleLower !== 'patron') {
    header('Location: account-holder-login.php');
    exit;
}

$holderId    = (int)$_SESSION['holder_id'];
$holderName  = (string)($_SESSION['holder_name'] ?? 'Account Holder');
$holderRole  = (string)($_SESSION['holder_role'] ?? 'Patron');
$holderCode  = (string)($_SESSION['holder_code'] ?? '');
$holderPhone = (string)($_SESSION['holder_phone'] ?? '');
$holderEmail = (string)($_SESSION['holder_email'] ?? '');
$holderPhoto = (string)($_SESSION['holder_photo'] ?? '');
$schoolName  = (string)($_SESSION['holder_school'] ?? 'School');
$schoolLogo  = (string)($_SESSION['holder_logo'] ?? 'logo.png');
$shortSchool = function_exists('mb_strimwidth') ? mb_strimwidth($schoolName, 0, 24, '…') : substr($schoolName, 0, 24);

$schoolId = (int)($_SESSION['holder_school_id'] ?? 0);
if ($schoolId <= 0) {
    $s_acc = mysqli_prepare($conn, "SELECT school_id FROM account_holders WHERE id = ? LIMIT 1");
    if ($s_acc) {
        mysqli_stmt_bind_param($s_acc, "i", $holderId);
        mysqli_stmt_execute($s_acc);
        $r_acc = mysqli_stmt_get_result($s_acc);
        if ($row_acc = mysqli_fetch_assoc($r_acc)) {
            $schoolId = (int)$row_acc['school_id'];
            $_SESSION['holder_school_id'] = $schoolId;
        }
        mysqli_stmt_close($s_acc);
    }
}

$initials = '';
foreach (explode(' ', trim($holderName)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper($part[0]);
        if (strlen($initials) >= 2) break;
    }
}
if ($initials === '') $initials = 'P';

/*
|--------------------------------------------------------------------------
| HELPER: SAFE SCHEMA INSPECTION & TABLE CREATION
|--------------------------------------------------------------------------
*/
function patron_table_exists(mysqli $conn, string $table): bool {
    $esc = mysqli_real_escape_string($conn, $table);
    $res = @mysqli_query($conn, "SHOW TABLES LIKE '{$esc}'");
    return $res && mysqli_num_rows($res) > 0;
}

function patron_table_columns(mysqli $conn, string $table): array {
    $cols = [];
    if (!patron_table_exists($conn, $table)) return $cols;
    $res = @mysqli_query($conn, "SHOW COLUMNS FROM `{$table}`");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $cols[] = (string)$r['Field'];
        }
    }
    return $cols;
}

function redirect_patron_checkin(array $params = []): void {
    $qs = $params ? ('?' . http_build_query($params)) : '';
    header('Location: acc-patron-checkin.php' . $qs);
    exit;
}

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS patron_welcoming_terms (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        school_id INT UNSIGNED NOT NULL,
        holder_id INT UNSIGNED NOT NULL,
        academic_year VARCHAR(40) NOT NULL,
        num_terms INT UNSIGNED NOT NULL DEFAULT 3,
        active_term_number INT UNSIGNED NOT NULL DEFAULT 1,
        term_label VARCHAR(80) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_patron_term_school (school_id, is_active, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS patron_term_requirements (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        term_id INT UNSIGNED NOT NULL,
        school_id INT UNSIGNED NOT NULL,
        holder_id INT UNSIGNED NOT NULL,
        requirement_name VARCHAR(255) NOT NULL,
        requirement_type ENUM('yes_no', 'number') NOT NULL DEFAULT 'yes_no',
        required_qty INT UNSIGNED NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_patron_req_term (term_id, school_id, sort_order, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS patron_welcomed_students (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        term_id INT UNSIGNED NOT NULL,
        school_id INT UNSIGNED NOT NULL,
        holder_id INT UNSIGNED NOT NULL,
        student_type ENUM('newcomer', 'normal') NOT NULL DEFAULT 'normal',
        student_code VARCHAR(80) DEFAULT NULL,
        student_name VARCHAR(255) NOT NULL,
        gender VARCHAR(20) NOT NULL DEFAULT 'Male',
        class_name VARCHAR(120) NOT NULL,
        notes TEXT DEFAULT NULL,
        welcomed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_patron_welcomed_term (term_id, school_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS patron_student_requirement_entries (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        welcome_id INT UNSIGNED NOT NULL,
        requirement_id INT UNSIGNED NOT NULL,
        school_id INT UNSIGNED NOT NULL,
        yes_no_value ENUM('yes', 'no') DEFAULT NULL,
        brought_qty INT UNSIGNED NOT NULL DEFAULT 0,
        required_qty INT UNSIGNED NOT NULL DEFAULT 0,
        remaining_qty INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_patron_entry_welcome (welcome_id, requirement_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

function upsert_patron_student_entries(
    mysqli $conn,
    int $welcomeId,
    int $termId,
    int $schoolId,
    array $reqYesNoRaw,
    array $reqQtyRaw
): void {
    $rStmt = mysqli_prepare($conn, "
        SELECT id, requirement_type, required_qty
        FROM patron_term_requirements
        WHERE term_id = ? AND school_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
    if (!$rStmt) return;
    mysqli_stmt_bind_param($rStmt, "ii", $termId, $schoolId);
    mysqli_stmt_execute($rStmt);
    $rRes = mysqli_stmt_get_result($rStmt);
    $reqs = [];
    while ($rRow = mysqli_fetch_assoc($rRes)) {
        $reqs[] = $rRow;
    }
    mysqli_stmt_close($rStmt);

    $del = mysqli_prepare($conn, "DELETE FROM patron_student_requirement_entries WHERE welcome_id = ? AND school_id = ?");
    if ($del) {
        mysqli_stmt_bind_param($del, "ii", $welcomeId, $schoolId);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);
    }

    foreach ($reqs as $req) {
        $reqId  = (int)$req['id'];
        $rType  = (string)$req['requirement_type'];
        $reqQty = (int)$req['required_qty'];

        if ($rType === 'yes_no') {
            $yn = (strtolower(trim((string)($reqYesNoRaw[$reqId] ?? 'no'))) === 'yes') ? 'yes' : 'no';
            $broughtQty = ($yn === 'yes') ? 1 : 0;
            $remQty     = ($yn === 'yes') ? 0 : 1;

            $eIns = mysqli_prepare($conn, "
                INSERT INTO patron_student_requirement_entries
                    (welcome_id, requirement_id, school_id, yes_no_value, brought_qty, required_qty, remaining_qty)
                VALUES (?, ?, ?, ?, ?, 1, ?)
            ");
            if ($eIns) {
                mysqli_stmt_bind_param($eIns, "iiisii", $welcomeId, $reqId, $schoolId, $yn, $broughtQty, $remQty);
                mysqli_stmt_execute($eIns);
                mysqli_stmt_close($eIns);
            }
        } else {
            $broughtQty = max(0, (int)($reqQtyRaw[$reqId] ?? 0));
            $remQty     = max(0, $reqQty - $broughtQty);

            $eIns = mysqli_prepare($conn, "
                INSERT INTO patron_student_requirement_entries
                    (welcome_id, requirement_id, school_id, yes_no_value, brought_qty, required_qty, remaining_qty)
                VALUES (?, ?, ?, NULL, ?, ?, ?)
            ");
            if ($eIns) {
                mysqli_stmt_bind_param($eIns, "iiiiii", $welcomeId, $reqId, $schoolId, $broughtQty, $reqQty, $remQty);
                mysqli_stmt_execute($eIns);
                mysqli_stmt_close($eIns);
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| AJAX LOOKUP FOR RETURNING ("NORMAL") STUDENT BY CODE
| - Rejects female students with clear red message ("you belong to girls")
| - Checks if already welcomed in current term and returns saved record for editing
|--------------------------------------------------------------------------
*/
if (isset($_GET['ajax_lookup_student'])) {
    header('Content-Type: application/json; charset=utf-8');
    $code   = trim((string)($_GET['code'] ?? ''));
    $termId = (int)($_GET['term_id'] ?? 0);

    if ($code === '' || $schoolId <= 0) {
        echo json_encode(['found' => false, 'message' => 'Enter a student code.']);
        exit;
    }

    // 1. Check if already welcomed in this term
    if ($termId > 0) {
        $dupStmt = mysqli_prepare($conn, "
            SELECT id, student_type, student_code, student_name, gender, class_name, notes
            FROM patron_welcomed_students
            WHERE term_id = ? AND school_id = ? AND LOWER(student_code) = LOWER(?)
            ORDER BY id DESC LIMIT 1
        ");
        if ($dupStmt) {
            mysqli_stmt_bind_param($dupStmt, "iis", $termId, $schoolId, $code);
            mysqli_stmt_execute($dupStmt);
            $dupRes = mysqli_stmt_get_result($dupStmt);
            if ($dupRow = mysqli_fetch_assoc($dupRes)) {
                $wid = (int)$dupRow['id'];
                $savedEntries = [];
                $entSt = mysqli_prepare($conn, "
                    SELECT requirement_id, yes_no_value, brought_qty, required_qty, remaining_qty
                    FROM patron_student_requirement_entries
                    WHERE welcome_id = ? AND school_id = ?
                ");
                if ($entSt) {
                    mysqli_stmt_bind_param($entSt, "ii", $wid, $schoolId);
                    mysqli_stmt_execute($entSt);
                    $entRes = mysqli_stmt_get_result($entSt);
                    while ($eRow = mysqli_fetch_assoc($entRes)) {
                        $savedEntries[(int)$eRow['requirement_id']] = $eRow;
                    }
                    mysqli_stmt_close($entSt);
                }

                echo json_encode([
                    'found'               => true,
                    'already_registered'  => true,
                    'message'             => 'This student is already registered in this welcoming term. Saved data loaded below — you can edit and update it.',
                    'student'             => [
                        'welcome_id'   => $wid,
                        'student_type' => (string)$dupRow['student_type'],
                        'name'         => (string)$dupRow['student_name'],
                        'code'         => (string)$dupRow['student_code'],
                        'gender'       => (string)$dupRow['gender'],
                        'class'        => (string)$dupRow['class_name'],
                        'notes'        => (string)($dupRow['notes'] ?? ''),
                        'entries'      => $savedEntries,
                    ]
                ]);
                mysqli_stmt_close($dupStmt);
                exit;
            }
            mysqli_stmt_close($dupStmt);
        }
    }

    // 2. Look up in system students table
    $foundStudent = null;
    $studentCols = patron_table_columns($conn, 'students');
    if (!empty($studentCols)) {
        $codeCol   = in_array('student_code', $studentCols, true) ? 'student_code' : (in_array('code', $studentCols, true) ? 'code' : (in_array('reg_number', $studentCols, true) ? 'reg_number' : null));
        $nameCol   = in_array('full_name', $studentCols, true) ? 'full_name' : (in_array('name', $studentCols, true) ? 'name' : null);
        $fnameCol  = in_array('first_name', $studentCols, true) ? 'first_name' : null;
        $lnameCol  = in_array('last_name', $studentCols, true) ? 'last_name' : null;
        $genderCol = in_array('gender', $studentCols, true) ? 'gender' : (in_array('sex', $studentCols, true) ? 'sex' : null);
        $classCol  = in_array('class_name', $studentCols, true) ? 'class_name' : (in_array('class', $studentCols, true) ? 'class' : null);
        $classIdCol= in_array('class_id', $studentCols, true) ? 'class_id' : null;
        $schoolCol = in_array('school_id', $studentCols, true) ? 'school_id' : null;

        if ($codeCol !== null) {
            $selectParts = ["id", "`{$codeCol}` AS s_code"];
            if ($nameCol)   $selectParts[] = "`{$nameCol}` AS s_name";
            if ($fnameCol)  $selectParts[] = "`{$fnameCol}` AS s_fname";
            if ($lnameCol)  $selectParts[] = "`{$lnameCol}` AS s_lname";
            if ($genderCol) $selectParts[] = "`{$genderCol}` AS s_gender";
            if ($classCol)  $selectParts[] = "`{$classCol}` AS s_class";
            if ($classIdCol)$selectParts[] = "`{$classIdCol}` AS s_class_id";

            $sql = "SELECT " . implode(', ', $selectParts) . " FROM students WHERE LOWER(`{$codeCol}`) = LOWER(?)";
            $types = "s";
            $params = [$code];
            if ($schoolCol !== null) {
                $sql .= " AND `{$schoolCol}` = ?";
                $types .= "i";
                $params[] = $schoolId;
            }
            $sql .= " LIMIT 1";

            $st = mysqli_prepare($conn, $sql);
            if ($st) {
                mysqli_stmt_bind_param($st, $types, ...$params);
                mysqli_stmt_execute($st);
                $res = mysqli_stmt_get_result($st);
                if ($row = mysqli_fetch_assoc($res)) {
                    $sexVal = strtolower(trim((string)($row['s_gender'] ?? 'male')));
                    if ($genderCol !== null && in_array($sexVal, ['f', 'female', 'girl', 'girls', 'woman'], true)) {
                        echo json_encode([
                            'found'   => false,
                            'is_girl' => true,
                            'message' => 'This student code belongs to girls — you belong to girls (Patron check-in is for boys/male students only).'
                        ]);
                        mysqli_stmt_close($st);
                        exit;
                    }

                    $resolvedName = trim((string)($row['s_name'] ?? ''));
                    if ($resolvedName === '') {
                        $resolvedName = trim(((string)($row['s_fname'] ?? '')) . ' ' . ((string)($row['s_lname'] ?? '')));
                    }
                    if ($resolvedName === '') $resolvedName = $code;

                    $resolvedClass = trim((string)($row['s_class'] ?? ''));
                    if ($resolvedClass === '' && !empty($row['s_class_id']) && patron_table_exists($conn, 'classes')) {
                        $cCols = patron_table_columns($conn, 'classes');
                        $cNameCol = in_array('class_name', $cCols, true) ? 'class_name' : (in_array('name', $cCols, true) ? 'name' : null);
                        if ($cNameCol) {
                            $cId = (int)$row['s_class_id'];
                            $cSt = mysqli_prepare($conn, "SELECT `{$cNameCol}` AS cname FROM classes WHERE id = ? LIMIT 1");
                            if ($cSt) {
                                mysqli_stmt_bind_param($cSt, "i", $cId);
                                mysqli_stmt_execute($cSt);
                                $cRes = mysqli_stmt_get_result($cSt);
                                if ($cRow = mysqli_fetch_assoc($cRes)) {
                                    $resolvedClass = (string)$cRow['cname'];
                                }
                                mysqli_stmt_close($cSt);
                            }
                        }
                    }

                    $foundStudent = [
                        'name'   => $resolvedName,
                        'code'   => (string)$row['s_code'],
                        'gender' => 'Male',
                        'class'  => $resolvedClass
                    ];
                }
                mysqli_stmt_close($st);
            }
        }
    }

    if (!$foundStudent) {
        $wSt = mysqli_prepare($conn, "
            SELECT student_code, student_name, gender, class_name
            FROM patron_welcomed_students
            WHERE school_id = ? AND LOWER(student_code) = LOWER(?)
            ORDER BY id DESC LIMIT 1
        ");
        if ($wSt) {
            mysqli_stmt_bind_param($wSt, "is", $schoolId, $code);
            mysqli_stmt_execute($wSt);
            $wRes = mysqli_stmt_get_result($wSt);
            if ($wRow = mysqli_fetch_assoc($wRes)) {
                $foundStudent = [
                    'name'   => (string)$wRow['student_name'],
                    'code'   => (string)$wRow['student_code'],
                    'gender' => 'Male',
                    'class'  => (string)$wRow['class_name']
                ];
            }
            mysqli_stmt_close($wSt);
        }
    }

    if ($foundStudent) {
        echo json_encode(['found' => true, 'already_registered' => false, 'student' => $foundStudent]);
    } else {
        echo json_encode(['found' => false, 'is_girl' => false, 'message' => 'Student code not found among male students in this school.']);
    }
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH EXISTING CLASSES IN SYSTEM FOR DROPDOWN + MANUAL ENTRY
|--------------------------------------------------------------------------
*/
$systemClasses = [];
if ($schoolId > 0 && patron_table_exists($conn, 'classes')) {
    $cCols = patron_table_columns($conn, 'classes');
    $cNameCol = in_array('class_name', $cCols, true) ? 'class_name' : (in_array('name', $cCols, true) ? 'name' : null);
    if ($cNameCol) {
        $hasSchoolCol = in_array('school_id', $cCols, true);
        $sqlC = "SELECT DISTINCT `{$cNameCol}` AS cname FROM classes";
        if ($hasSchoolCol) {
            $sqlC .= " WHERE school_id = ?";
        }
        $sqlC .= " ORDER BY `{$cNameCol}` ASC";
        $stC = mysqli_prepare($conn, $sqlC);
        if ($stC) {
            if ($hasSchoolCol) {
                mysqli_stmt_bind_param($stC, "i", $schoolId);
            }
            mysqli_stmt_execute($stC);
            $rC = mysqli_stmt_get_result($stC);
            while ($rowC = mysqli_fetch_assoc($rC)) {
                $val = trim((string)($rowC['cname'] ?? ''));
                if ($val !== '' && !in_array($val, $systemClasses, true)) {
                    $systemClasses[] = $val;
                }
            }
            mysqli_stmt_close($stC);
        }
    }
}

$message = '';
$messageType = '';

/*
|--------------------------------------------------------------------------
| HANDLE POST ACTIONS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'start_welcoming_term') {
        $acadYear   = trim((string)($_POST['academic_year'] ?? ''));
        $numTerms   = max(1, min(10, (int)($_POST['num_terms'] ?? 3)));
        $activeTerm = max(1, min($numTerms, (int)($_POST['active_term_number'] ?? 1)));
        $termLabel  = trim((string)($_POST['term_label'] ?? ''));
        if ($termLabel === '') {
            $termLabel = "Term {$activeTerm}";
        }

        $errors = [];
        if ($schoolId <= 0) $errors[] = 'School context could not be verified.';
        if ($acadYear === '') $errors[] = 'Please enter the academic year (e.g. 2026-2027).';

        if (empty($errors)) {
            $deact = mysqli_prepare($conn, "UPDATE patron_welcoming_terms SET is_active = 0 WHERE school_id = ?");
            if ($deact) {
                mysqli_stmt_bind_param($deact, "i", $schoolId);
                mysqli_stmt_execute($deact);
                mysqli_stmt_close($deact);
            }

            $ins = mysqli_prepare($conn, "
                INSERT INTO patron_welcoming_terms
                    (school_id, holder_id, academic_year, num_terms, active_term_number, term_label, is_active)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");
            $newTermId = 0;
            if ($ins) {
                mysqli_stmt_bind_param($ins, "iisiss", $schoolId, $holderId, $acadYear, $numTerms, $activeTerm, $termLabel);
                mysqli_stmt_execute($ins);
                $newTermId = (int)mysqli_insert_id($conn);
                mysqli_stmt_close($ins);
            }

            redirect_patron_checkin(['term_saved' => '1', 'term_id' => $newTermId]);
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    } elseif ($action === 'select_term') {
        $selTermId = (int)($_POST['selected_term_id'] ?? 0);
        if ($selTermId > 0 && $schoolId > 0) {
            $chk = mysqli_prepare($conn, "SELECT id FROM patron_welcoming_terms WHERE id = ? AND school_id = ? LIMIT 1");
            if ($chk) {
                mysqli_stmt_bind_param($chk, "ii", $selTermId, $schoolId);
                mysqli_stmt_execute($chk);
                $res = mysqli_stmt_get_result($chk);
                if (mysqli_fetch_assoc($res)) {
                    $deact = mysqli_prepare($conn, "UPDATE patron_welcoming_terms SET is_active = 0 WHERE school_id = ?");
                    if ($deact) {
                        mysqli_stmt_bind_param($deact, "i", $schoolId);
                        mysqli_stmt_execute($deact);
                        mysqli_stmt_close($deact);
                    }
                    $actSt = mysqli_prepare($conn, "UPDATE patron_welcoming_terms SET is_active = 1 WHERE id = ? AND school_id = ?");
                    if ($actSt) {
                        mysqli_stmt_bind_param($actSt, "ii", $selTermId, $schoolId);
                        mysqli_stmt_execute($actSt);
                        mysqli_stmt_close($actSt);
                    }
                }
                mysqli_stmt_close($chk);
            }
        }
        redirect_patron_checkin(['term_switched' => '1', 'term_id' => $selTermId]);
    } elseif ($action === 'add_requirement') {
        $termId  = (int)($_POST['term_id'] ?? 0);
        $reqName = trim((string)($_POST['requirement_name'] ?? ''));
        $reqType = (($_POST['requirement_type'] ?? 'yes_no') === 'number') ? 'number' : 'yes_no';
        $reqQty  = max(1, (int)($_POST['required_qty'] ?? 1));

        $errors = [];
        if ($schoolId <= 0 || $termId <= 0) $errors[] = 'Please select or start a welcoming term first.';
        if ($reqName === '') $errors[] = 'Requirement name is required (e.g. Bucket, Shoes).';

        if (empty($errors)) {
            $qtyToStore = ($reqType === 'number') ? $reqQty : 1;
            $ordStmt = mysqli_prepare($conn, "SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_ord FROM patron_term_requirements WHERE term_id = ? AND school_id = ?");
            $nextOrd = 1;
            if ($ordStmt) {
                mysqli_stmt_bind_param($ordStmt, "ii", $termId, $schoolId);
                mysqli_stmt_execute($ordStmt);
                $oRes = mysqli_stmt_get_result($ordStmt);
                if ($oRow = mysqli_fetch_assoc($oRes)) $nextOrd = (int)$oRow['next_ord'];
                mysqli_stmt_close($ordStmt);
            }

            $insReq = mysqli_prepare($conn, "
                INSERT INTO patron_term_requirements
                    (term_id, school_id, holder_id, requirement_name, requirement_type, required_qty, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            if ($insReq) {
                mysqli_stmt_bind_param($insReq, "iiissii", $termId, $schoolId, $holderId, $reqName, $reqType, $qtyToStore, $nextOrd);
                mysqli_stmt_execute($insReq);
                mysqli_stmt_close($insReq);
            }

            redirect_patron_checkin(['req_saved' => '1', 'term_id' => $termId]);
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    } elseif ($action === 'delete_requirement') {
        $reqId  = (int)($_POST['requirement_id'] ?? 0);
        $termId = (int)($_POST['term_id'] ?? 0);
        if ($reqId > 0 && $schoolId > 0) {
            $delEnt = mysqli_prepare($conn, "DELETE FROM patron_student_requirement_entries WHERE requirement_id = ? AND school_id = ?");
            if ($delEnt) {
                mysqli_stmt_bind_param($delEnt, "ii", $reqId, $schoolId);
                mysqli_stmt_execute($delEnt);
                mysqli_stmt_close($delEnt);
            }
            $delReq = mysqli_prepare($conn, "DELETE FROM patron_term_requirements WHERE id = ? AND school_id = ?");
            if ($delReq) {
                mysqli_stmt_bind_param($delReq, "ii", $reqId, $schoolId);
                mysqli_stmt_execute($delReq);
                mysqli_stmt_close($delReq);
            }
        }
        redirect_patron_checkin(['req_deleted' => '1', 'term_id' => $termId]);
    } elseif ($action === 'welcome_student') {
        $termId       = (int)($_POST['term_id'] ?? 0);
        $editWelcomeId= (int)($_POST['edit_welcome_id'] ?? 0);
        $studentType  = (($_POST['student_type'] ?? 'normal') === 'newcomer') ? 'newcomer' : 'normal';
        $studentCode  = trim((string)($_POST['student_code'] ?? ''));
        $studentName  = trim((string)($_POST['student_name'] ?? ''));
        $classSelect  = trim((string)($_POST['class_select'] ?? ''));
        $classManual  = trim((string)($_POST['class_manual'] ?? ''));
        $notes        = trim((string)($_POST['notes'] ?? ''));
        $reqYesNoRaw  = $_POST['req_yes_no'] ?? [];
        $reqQtyRaw    = $_POST['req_qty'] ?? [];

        $finalClass = ($classManual !== '') ? $classManual : $classSelect;
        $gender     = 'Male'; // Patron handles male students

        $errors = [];
        if ($schoolId <= 0 || $termId <= 0) $errors[] = 'No active welcoming term selected.';
        if ($studentType === 'newcomer') {
            $studentCode = '';
            if ($studentName === '') $errors[] = 'Newcomer student name is required.';
            if ($finalClass === '') $errors[] = 'Please select a class or type the starting class manually.';
        } else {
            if ($studentCode === '') $errors[] = 'Please enter the student code for a normal/returning student.';
            if ($studentName === '') $errors[] = 'Student name is required.';
            if ($finalClass === '') $errors[] = 'Student class is required.';
        }

        // Prevent welcoming the same student code twice in the same term unless updating that exact record
        if (empty($errors) && $studentType === 'normal' && $studentCode !== '') {
            $dupChk = mysqli_prepare($conn, "
                SELECT id FROM patron_welcomed_students
                WHERE term_id = ? AND school_id = ? AND LOWER(student_code) = LOWER(?) AND id <> ?
                LIMIT 1
            ");
            if ($dupChk) {
                mysqli_stmt_bind_param($dupChk, "iisi", $termId, $schoolId, $studentCode, $editWelcomeId);
                mysqli_stmt_execute($dupChk);
                $dupRes = mysqli_stmt_get_result($dupChk);
                if ($existingRow = mysqli_fetch_assoc($dupRes)) {
                    $errors[] = 'This student is already registered in this welcoming term. Open their record to edit it instead of welcoming twice.';
                }
                mysqli_stmt_close($dupChk);
            }
        }

        if (empty($errors)) {
            $codeVal  = ($studentCode !== '') ? $studentCode : null;
            $notesVal = ($notes !== '') ? $notes : null;

            if ($editWelcomeId > 0) {
                $wUpd = mysqli_prepare($conn, "
                    UPDATE patron_welcomed_students
                    SET student_type = ?,
                        student_code = ?,
                        student_name = ?,
                        gender = ?,
                        class_name = ?,
                        notes = ?
                    WHERE id = ? AND term_id = ? AND school_id = ?
                ");
                if ($wUpd) {
                    mysqli_stmt_bind_param(
                        $wUpd,
                        "ssssssiii",
                        $studentType,
                        $codeVal,
                        $studentName,
                        $gender,
                        $finalClass,
                        $notesVal,
                        $editWelcomeId,
                        $termId,
                        $schoolId
                    );
                    mysqli_stmt_execute($wUpd);
                    mysqli_stmt_close($wUpd);
                }
                upsert_patron_student_entries($conn, $editWelcomeId, $termId, $schoolId, (array)$reqYesNoRaw, (array)$reqQtyRaw);
                redirect_patron_checkin(['welcomed_updated' => '1', 'term_id' => $termId]);
            } else {
                $wIns = mysqli_prepare($conn, "
                    INSERT INTO patron_welcomed_students
                        (term_id, school_id, holder_id, student_type, student_code, student_name, gender, class_name, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $welcomeId = 0;
                if ($wIns) {
                    mysqli_stmt_bind_param(
                        $wIns,
                        "iiissssss",
                        $termId,
                        $schoolId,
                        $holderId,
                        $studentType,
                        $codeVal,
                        $studentName,
                        $gender,
                        $finalClass,
                        $notesVal
                    );
                    mysqli_stmt_execute($wIns);
                    $welcomeId = (int)mysqli_insert_id($conn);
                    mysqli_stmt_close($wIns);
                }

                if ($welcomeId > 0) {
                    upsert_patron_student_entries($conn, $welcomeId, $termId, $schoolId, (array)$reqYesNoRaw, (array)$reqQtyRaw);
                }
                redirect_patron_checkin(['welcomed_ok' => '1', 'term_id' => $termId]);
            }
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    }
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGES
|--------------------------------------------------------------------------
*/
if (($_GET['term_saved'] ?? '') === '1') {
    $message = 'Welcoming term created and set as the current active term.';
    $messageType = 'success';
} elseif (($_GET['term_switched'] ?? '') === '1') {
    $message = 'Active welcoming term switched.';
    $messageType = 'success';
} elseif (($_GET['req_saved'] ?? '') === '1') {
    $message = 'Requirement added to the welcoming term checklist.';
    $messageType = 'success';
} elseif (($_GET['req_deleted'] ?? '') === '1') {
    $message = 'Requirement removed from term checklist.';
    $messageType = 'success';
} elseif (($_GET['welcomed_ok'] ?? '') === '1') {
    $message = 'Student welcomed and requirement checklist recorded.';
    $messageType = 'success';
} elseif (($_GET['welcomed_updated'] ?? '') === '1') {
    $message = 'Student welcoming record and requirements updated.';
    $messageType = 'success';
}

/*
|--------------------------------------------------------------------------
| LOAD TERMS, ACTIVE TERM, REQUIREMENTS & WELCOMED STUDENTS
|--------------------------------------------------------------------------
*/
$allTerms        = [];
$activeTerm      = null;
$requestedTermId = (int)($_GET['term_id'] ?? 0);

if ($schoolId > 0) {
    $tStmt = mysqli_prepare($conn, "
        SELECT id, academic_year, num_terms, active_term_number, term_label, is_active, created_at
        FROM patron_welcoming_terms
        WHERE school_id = ?
        ORDER BY is_active DESC, id DESC
    ");
    if ($tStmt) {
        mysqli_stmt_bind_param($tStmt, "i", $schoolId);
        mysqli_stmt_execute($tStmt);
        $tRes = mysqli_stmt_get_result($tStmt);
        while ($tRow = mysqli_fetch_assoc($tRes)) {
            $allTerms[] = $tRow;
            if ($requestedTermId > 0 && (int)$tRow['id'] === $requestedTermId) {
                $activeTerm = $tRow;
            } elseif ($activeTerm === null && (int)$tRow['is_active'] === 1) {
                $activeTerm = $tRow;
            }
        }
        mysqli_stmt_close($tStmt);
    }
    if ($activeTerm === null && !empty($allTerms)) {
        $activeTerm = $allTerms[0];
    }
}

$termRequirements = [];
$welcomedStudents = [];
$entriesByWelcome = [];

if ($schoolId > 0 && $activeTerm !== null) {
    $curTermId = (int)$activeTerm['id'];

    $reqStmt = mysqli_prepare($conn, "
        SELECT id, requirement_name, requirement_type, required_qty, sort_order
        FROM patron_term_requirements
        WHERE term_id = ? AND school_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
    if ($reqStmt) {
        mysqli_stmt_bind_param($reqStmt, "ii", $curTermId, $schoolId);
        mysqli_stmt_execute($reqStmt);
        $reqRes = mysqli_stmt_get_result($reqStmt);
        while ($reqRow = mysqli_fetch_assoc($reqRes)) {
            $termRequirements[] = $reqRow;
        }
        mysqli_stmt_close($reqStmt);
    }

    $entStmt = mysqli_prepare($conn, "
        SELECT e.welcome_id, e.requirement_id, e.yes_no_value, e.brought_qty, e.required_qty, e.remaining_qty,
               r.requirement_name, r.requirement_type
        FROM patron_student_requirement_entries e
        INNER JOIN patron_welcomed_students w ON w.id = e.welcome_id
        LEFT JOIN patron_term_requirements r ON r.id = e.requirement_id
        WHERE w.term_id = ? AND e.school_id = ?
        ORDER BY r.sort_order ASC, e.id ASC
    ");
    if ($entStmt) {
        mysqli_stmt_bind_param($entStmt, "ii", $curTermId, $schoolId);
        mysqli_stmt_execute($entStmt);
        $entRes = mysqli_stmt_get_result($entStmt);
        while ($eRow = mysqli_fetch_assoc($entRes)) {
            $entriesByWelcome[(int)$eRow['welcome_id']][] = $eRow;
        }
        mysqli_stmt_close($entStmt);
    }

    $wStmt = mysqli_prepare($conn, "
        SELECT id, student_type, student_code, student_name, gender, class_name, notes, welcomed_at
        FROM patron_welcomed_students
        WHERE term_id = ? AND school_id = ?
        ORDER BY id DESC
    ");
    if ($wStmt) {
        mysqli_stmt_bind_param($wStmt, "ii", $curTermId, $schoolId);
        mysqli_stmt_execute($wStmt);
        $wRes = mysqli_stmt_get_result($wStmt);
        while ($wRow = mysqli_fetch_assoc($wRes)) {
            $wid = (int)$wRow['id'];
            $wRow['entries'] = $entriesByWelcome[$wid] ?? [];

            // Compute submission classification (all, some, none, missing)
            $totalItems = count($wRow['entries']);
            $satisfiedItems = 0;
            $missingParts = [];
            foreach ($wRow['entries'] as $ent) {
                $rName = (string)($ent['requirement_name'] ?? 'Item');
                if ($ent['yes_no_value'] !== null) {
                    if ($ent['yes_no_value'] === 'yes') {
                        $satisfiedItems++;
                    } else {
                        $missingParts[] = $rName . ' (No)';
                    }
                } else {
                    $bQty = (int)$ent['brought_qty'];
                    $rQty = (int)$ent['required_qty'];
                    $rem  = (int)$ent['remaining_qty'];
                    if ($bQty >= $rQty && $rQty > 0) {
                        $satisfiedItems++;
                    } else {
                        $missingParts[] = $rName . ' (Missing ' . $rem . ')';
                    }
                }
            }

            if ($totalItems === 0 || $satisfiedItems === $totalItems) {
                $subStatus = 'all';
            } elseif ($satisfiedItems === 0) {
                $subStatus = 'none';
            } else {
                $subStatus = 'some';
            }

            $wRow['submission_status'] = $subStatus;
            $wRow['has_missing']       = ($subStatus !== 'all');
            $wRow['missing_summary']   = !empty($missingParts) ? implode(', ', $missingParts) : 'Complete';
            $welcomedStudents[] = $wRow;
        }
        mysqli_stmt_close($wStmt);
    }
}

$totalWelcomedCount = count($welcomedStudents);
$newcomerCount      = count(array_filter($welcomedStudents, fn($s) => ($s['student_type'] ?? '') === 'newcomer'));
$returningCount     = count(array_filter($welcomedStudents, fn($s) => ($s['student_type'] ?? '') === 'normal'));
$missingFollowUpCnt = count(array_filter($welcomedStudents, fn($s) => !empty($s['has_missing'])));
$downloadedStamp    = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patron Check In &amp; Welcoming | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#dbeafe;--purple:#7c3aed;--purple-light:rgba(124,58,237,0.12);--success:#10b981;--success-light:rgba(16,185,129,0.12);--warning:#f59e0b;--warning-light:rgba(245,158,11,0.14);--danger:#ef4444;--danger-light:rgba(239,68,68,0.12);--sidebar-bg:#fff;--sidebar-hover:#f1f5f9;--sidebar-active:rgba(37,99,235,0.10);--sidebar-text:#475569;--sidebar-text-active:#0f172a;--sidebar-border:#e2e8f0;--sidebar-title:#94a3b8;--bg-body:#f8fafc;--bg-card:#fff;--bg-alt:#f1f5f9;--text-primary:#0f172a;--text-secondary:#475569;--text-muted:#64748b;--border-color:#e2e8f0;--shadow-sm:0 1px 3px rgba(0,0,0,0.06);--shadow-md:0 4px 12px rgba(0,0,0,0.07);}
        [data-theme="dark"]{--primary:#3b82f6;--primary-dark:#2563eb;--primary-light:#1e3a5f;--purple:#a78bfa;--purple-light:rgba(167,139,250,0.16);--success:#34d399;--success-light:rgba(52,211,153,0.16);--warning:#fbbf24;--warning-light:rgba(251,191,36,0.18);--danger:#f87171;--danger-light:rgba(239,68,68,0.16);--sidebar-bg:#0f172a;--sidebar-hover:rgba(255,255,255,0.05);--sidebar-active:rgba(59,130,246,0.18);--sidebar-text:#cbd5e1;--sidebar-text-active:#fff;--sidebar-border:rgba(255,255,255,0.08);--sidebar-title:#94a3b8;--bg-body:#0b1120;--bg-card:#1e293b;--bg-alt:#0f172a;--text-primary:#f1f5f9;--text-secondary:#cbd5e1;--text-muted:#94a3b8;--border-color:#334155;--shadow-sm:0 1px 3px rgba(0,0,0,0.3);--shadow-md:0 4px 12px rgba(0,0,0,0.4);}
        *,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',sans-serif;background:var(--bg-body);color:var(--text-primary);overflow-x:hidden;}
        .layout{display:flex;min-height:100vh;}
        .sidebar{width:260px;background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;transition:transform .25s ease;}
        .sidebar-header{padding:20px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;gap:12px;}
        .sidebar-header img{width:40px;height:40px;object-fit:contain;border-radius:50%;border:1.5px solid var(--sidebar-border);padding:2px;background:#fff;}
        .sidebar-brand{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;line-height:1.2;}
        .sidebar-brand span{color:var(--primary);}
        .sidebar-brand small{display:block;font-size:11px;color:var(--text-muted);text-transform:uppercase;margin-top:2px;}
        .sidebar-nav{flex:1;padding:16px 12px;overflow-y:auto;}
        .nav-section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--sidebar-title);padding:10px 14px 6px;}
        .nav-item{display:flex;align-items:center;gap:11px;padding:10px 14px;border-radius:10px;color:var(--sidebar-text);text-decoration:none;font-size:14px;font-weight:500;margin-bottom:4px;position:relative;transition:background .2s;}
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

        .alert{padding:13px 16px;border-radius:12px;margin-bottom:18px;font-size:14px;display:flex;align-items:center;gap:10px;}
        .alert-success{background:var(--success-light);color:#047857;border:1px solid rgba(16,185,129,0.3);}
        [data-theme="dark"] .alert-success{color:var(--success);}
        .alert-error{background:var(--danger-light);color:#dc2626;border:1px solid rgba(239,68,68,0.3);}
        [data-theme="dark"] .alert-error{color:var(--danger);}

        /* RED WARNING FOR FEMALE STUDENT CODE */
        .girl-warning-box{
            display:none;
            padding:10px 12px;
            border-radius:10px;
            background:#fee2e2;
            border:1.5px solid #ef4444;
            color:#b91c1c;
            font-size:12.5px;
            font-weight:700;
            margin-top:6px;
        }
        .girl-warning-box.show{display:block;}

        /* ALREADY REGISTERED NOTICE + EDIT MODE */
        .already-reg-box{
            display:none;
            padding:10px 12px;
            border-radius:10px;
            background:var(--warning-light);
            border:1.5px solid var(--warning);
            color:#92400e;
            font-size:12.5px;
            font-weight:600;
            margin-top:6px;
        }
        [data-theme="dark"] .already-reg-box{color:#fde68a;}
        .already-reg-box.show{display:block;}

        .page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px;flex-wrap:wrap;}
        .page-head h1{font-family:'Poppins',sans-serif;font-size:22px;font-weight:700;display:flex;align-items:center;gap:10px;}
        .page-head h1 i{color:var(--primary);}
        .page-head .sub{font-size:13.5px;color:var(--text-muted);margin-top:4px;}

        .btn{display:inline-flex;align-items:center;gap:7px;padding:9px 15px;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);font-family:'Inter',sans-serif;transition:.2s;}
        .btn:hover{border-color:var(--primary);color:var(--primary);}
        .btn.primary{background:var(--primary);color:#fff;border-color:var(--primary);}
        .btn.primary:hover{background:var(--primary-dark);color:#fff;}
        .btn.success{background:#10b981;color:#fff;border-color:#10b981;}
        .btn.success:hover{background:#059669;color:#fff;}
        .btn.sm{padding:6px 10px;font-size:12px;border-radius:8px;}
        .btn.danger-outline{color:var(--danger);border-color:rgba(239,68,68,0.3);}
        .btn.danger-outline:hover{background:var(--danger);color:#fff;border-color:var(--danger);}

        .active-term-banner{background:var(--bg-card);border:1.5px solid var(--primary);border-radius:16px;padding:18px 22px;margin-bottom:20px;box-shadow:var(--shadow-sm);display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;}
        .term-pill{display:inline-flex;align-items:center;gap:7px;padding:4px 12px;border-radius:999px;background:var(--primary-light);color:var(--primary);font-size:12px;font-weight:700;}
        .term-heading{font-family:'Poppins',sans-serif;font-size:18px;font-weight:700;margin-top:6px;}
        .term-sub{font-size:13px;color:var(--text-secondary);margin-top:2px;}

        .start-term-drawer{display:none;background:var(--bg-card);border:1.5px solid var(--border-color);border-radius:16px;padding:20px;margin-bottom:22px;box-shadow:var(--shadow-md);}
        .start-term-drawer.open{display:block;}

        .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:14px;margin-bottom:22px;}
        .stat-box{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:15px 17px;display:flex;align-items:center;gap:13px;box-shadow:var(--shadow-sm);}
        .stat-ic{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:17px;color:#fff;flex-shrink:0;}
        .stat-ic.blue{background:linear-gradient(135deg,#2563eb,#3b82f6);}
        .stat-ic.green{background:linear-gradient(135deg,#10b981,#34d399);}
        .stat-ic.purple{background:linear-gradient(135deg,#7c3aed,#a78bfa);}
        .stat-ic.amber{background:linear-gradient(135deg,#f59e0b,#fbbf24);}
        .stat-ic.red{background:linear-gradient(135deg,#ef4444,#f87171);}
        .stat-num{font-family:'Poppins',sans-serif;font-size:20px;font-weight:700;line-height:1.1;}
        .stat-lbl{font-size:12px;color:var(--text-muted);margin-top:2px;}

        .two-col-grid{display:grid;grid-template-columns:1fr 1.15fr;gap:22px;align-items:start;margin-bottom:24px;}
        .card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:20px;box-shadow:var(--shadow-sm);}
        .card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap;}
        .card-head h2{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;display:flex;align-items:center;gap:8px;}
        .card-head h2 i{color:var(--primary);}
        .card-head p{font-size:12.5px;color:var(--text-muted);margin-top:3px;}

        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:12px;}
        .form-group{display:flex;flex-direction:column;gap:5px;}
        .form-group.full{grid-column:1 / -1;}
        .form-group label{font-size:12px;font-weight:600;}
        .form-group input,.form-group select,.form-group textarea{width:100%;padding:9px 11px;border:1.5px solid var(--border-color);border-radius:10px;background:var(--bg-alt);color:var(--text-primary);font-family:'Inter',sans-serif;font-size:13px;outline:none;}
        .form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--primary);background:var(--bg-card);}

        .student-mode-toggle{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;}
        .mode-radio-chip{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-alt);font-size:13px;font-weight:600;cursor:pointer;}
        .mode-radio-chip input{accent-color:var(--primary);cursor:pointer;}

        .req-checklist-box{background:var(--bg-alt);border:1px solid var(--border-color);border-radius:12px;padding:12px;margin-bottom:14px;}
        .req-checklist-title{font-size:12.5px;font-weight:700;color:var(--primary);margin-bottom:10px;}
        .req-item-row{background:var(--bg-card);border:1px solid var(--border-color);border-radius:10px;padding:10px 12px;margin-bottom:8px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
        .req-item-row:last-child{margin-bottom:0;}
        .req-item-name{font-weight:700;font-size:13px;}
        .req-item-sub{font-size:11.5px;color:var(--text-muted);}
        .yn-group{display:flex;gap:12px;align-items:center;}
        .yn-label{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;cursor:pointer;}
        .yn-label input{accent-color:var(--primary);cursor:pointer;}
        .qty-control{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
        .qty-control input[type="number"]{width:88px;padding:6px 8px;}
        .rem-badge{font-size:12px;font-weight:700;padding:4px 9px;border-radius:8px;background:var(--warning-light);color:#b45309;}
        [data-theme="dark"] .rem-badge{color:var(--warning);}
        .rem-badge.complete{background:var(--success-light);color:#047857;}
        [data-theme="dark"] .rem-badge.complete{color:var(--success);}

        .req-list{display:flex;flex-direction:column;gap:8px;margin-top:14px;}
        .req-row-card{background:var(--bg-body);border:1px solid var(--border-color);border-radius:10px;padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:10px;}
        .type-tag{font-size:11px;font-weight:700;padding:2px 8px;border-radius:50px;background:var(--purple-light);color:var(--purple);}

        /* REPORT FILTER & PRINT CONTROLS */
        .report-controls-bar{
            background:var(--bg-alt);
            border:1px solid var(--border-color);
            border-radius:12px;
            padding:14px;
            margin-bottom:14px;
            display:flex;
            flex-direction:column;
            gap:12px;
        }
        .report-controls-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
        .checklist-cols-box{display:flex;flex-wrap:wrap;gap:8px;align-items:center;}
        .col-check-chip{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border-radius:8px;background:var(--bg-card);border:1px solid var(--border-color);font-size:12px;font-weight:600;cursor:pointer;}
        .col-check-chip input{accent-color:var(--primary);cursor:pointer;}

        .table-wrap{overflow-x:auto;border:1px solid var(--border-color);border-radius:12px;}
        table{width:100%;border-collapse:collapse;font-size:13px;}
        th,td{padding:10px 12px;border-bottom:1px solid var(--border-color);text-align:left;vertical-align:top;}
        th{background:var(--bg-alt);font-weight:700;font-size:12px;}
        tr:last-child td{border-bottom:none;}
        .badge-type{display:inline-block;padding:2px 8px;border-radius:50px;font-size:11px;font-weight:700;}
        .badge-type.newcomer{background:var(--warning-light);color:#b45309;}
        .badge-type.normal{background:var(--primary-light);color:var(--primary);}
        .missing-text{color:#b91c1c;font-weight:700;font-size:12px;}
        [data-theme="dark"] .missing-text{color:#f87171;}
        .ok-text{color:#047857;font-weight:700;font-size:12px;}
        [data-theme="dark"] .ok-text{color:#34d399;}

        .empty-msg{font-size:12.5px;color:var(--text-muted);text-align:center;padding:18px 10px;border:1px dashed var(--border-color);border-radius:10px;margin-top:12px;}

        /* PRINT HEADER (SHOWN WHEN PRINTING REPORT) */
        .report-print-header{display:none;}

        body.printing-report .sidebar,
        body.printing-report .topbar,
        body.printing-report .overlay,
        body.printing-report .alert,
        body.printing-report .page-head,
        body.printing-report .start-term-drawer,
        body.printing-report .active-term-banner,
        body.printing-report .stats-row,
        body.printing-report .two-col-grid,
        body.printing-report .report-controls-bar,
        body.printing-report .card-head,
        body.printing-report .btn,
        body.printing-report .no-print-col,
        body.printing-report .col-no-print{display:none !important;}

        body.printing-report .layout{display:block !important;}
        body.printing-report .main{margin-left:0 !important;}
        body.printing-report .content{padding:0 !important;}
        body.printing-report{background:#fff !important;color:#000 !important;}
        body.printing-report .card{border:none !important;box-shadow:none !important;padding:0 !important;background:#fff !important;}

        body.printing-report .report-print-header{
            display:block !important;
            margin-bottom:14px;
            padding-bottom:10px;
            border-bottom:2px solid #0f172a;
        }
        body.printing-report .report-print-header h2{
            font-family:'Poppins',sans-serif;
            font-size:18px;
            font-weight:700;
            margin-bottom:4px;
            color:#0f172a;
        }
        body.printing-report .report-print-header p{
            font-size:12.5px;
            color:#334155;
            margin:2px 0;
            font-weight:400;
        }
        body.printing-report .report-print-header p strong{font-weight:400;}

        body.printing-report .table-wrap{border:none !important;overflow:visible !important;}
        body.printing-report table th,
        body.printing-report table td{
            border:1px solid #cbd5e1 !important;
            color:#000 !important;
            background:#fff !important;
        }
        body.printing-report table th{font-weight:700;}
        body.printing-report .badge-type{background:none !important;color:#000 !important;padding:0 !important;}
        body.printing-report .missing-text,
        body.printing-report .ok-text{color:#000 !important;}

        @page{margin:12mm;}

        .overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:90;}
        .overlay.show{display:block;}
        @media(max-width:1050px){.two-col-grid{grid-template-columns:1fr;}}
        @media(max-width:900px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main{margin-left:0;}.hamburger{display:flex;}}
        @media(max-width:640px){.content{padding:20px 16px;}.topbar{padding:12px 16px;}.form-grid{grid-template-columns:1fr;}}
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
                    
            <div class="nav-section-title">Patron Menu</div>
            <a href="acc-patron-dashboard.php" class="nav-item active"><i class="fas fa-bed"></i> Dashboard</a>
            <a href="acc-patron-attendance.php" class="nav-item"><i class="fas fa-user-check"></i> Attendance</a>
            <a href="acc-patron-checkin.php" class="nav-item"><i class="fas fa-sign-in-alt"></i> Check In</a>
            <a href="acc-patron-dormitory.php" class="nav-item"><i class="fas fa-building"></i> Dormitory Management</a>
            <a href="acc-patron-activities.php" class="nav-item"><i class="fas fa-running"></i> School Activities</a>
            <a href="acc-patron-events.php" class="nav-item"><i class="fas fa-calendar-alt"></i> Events</a>
            <a href="acc-patron-announcements.php" class="nav-item"><i class="fas fa-bullhorn"></i> Announcements</a>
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
            <a href="acc-patron-checkin.php?logout=1" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger" aria-label="Toggle menu"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Patron Check In &amp; Welcoming</div>
                    <div class="page-subtitle"><?= htmlspecialchars($schoolName); ?></div>
                </div>
            </div>
            <button class="theme-btn" id="themeToggle" title="Toggle theme"><i class="fas fa-moon"></i></button>
        </header>

        <main class="content">
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($messageType); ?>">
                    <i class="fas <?= $messageType === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <div class="page-head">
                <div>
                    <h1><i class="fas fa-sign-in-alt"></i> Patron Student Welcoming &amp; Requirements</h1>
                    <div class="sub">Start welcoming terms, define required materials, welcome students (boys), and print follow-up checklists.</div>
                </div>
                <button type="button" class="btn primary" onclick="toggleStartTermDrawer()">
                    <i class="fas fa-calendar-plus"></i> Start Term / Year
                </button>
            </div>

            <!-- START TERM & ACADEMIC YEAR DRAWER -->
            <div class="start-term-drawer <?= ($activeTerm === null) ? 'open' : ''; ?>" id="startTermDrawer">
                <div class="card-head">
                    <div>
                        <h2><i class="fas fa-calendar-check"></i> Start Welcoming Term &amp; Academic Year</h2>
                        <p>Enter the academic year, number of terms (default 3), and current welcoming term.</p>
                    </div>
                    <?php if ($activeTerm !== null): ?>
                        <button type="button" class="btn sm" onclick="toggleStartTermDrawer()">Close</button>
                    <?php endif; ?>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="start_welcoming_term">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="academic_year">Academic Year *</label>
                            <input type="text" name="academic_year" id="academic_year" required placeholder="e.g. 2026-2027" value="<?= htmlspecialchars($activeTerm['academic_year'] ?? '2026-2027'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="num_terms">Number of Terms *</label>
                            <input type="number" name="num_terms" id="num_terms" min="1" max="10" required value="<?= (int)($activeTerm['num_terms'] ?? 3); ?>" onchange="syncTermNumberOptions()">
                        </div>
                        <div class="form-group">
                            <label for="active_term_number">Welcoming Term Number *</label>
                            <select name="active_term_number" id="active_term_number" required onchange="syncTermLabelSuggestion()">
                                <?php
                                $maxT = (int)($activeTerm['num_terms'] ?? 3);
                                $curT = (int)($activeTerm['active_term_number'] ?? 1);
                                for ($t = 1; $t <= $maxT; $t++):
                                ?>
                                    <option value="<?= $t; ?>" <?= $t === $curT ? 'selected' : ''; ?>>Term <?= $t; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="term_label">Term Title on Screen</label>
                            <input type="text" name="term_label" id="term_label" value="<?= htmlspecialchars($activeTerm['term_label'] ?? 'Term 1'); ?>" placeholder="e.g. Term 1">
                        </div>
                    </div>
                    <button type="submit" class="btn success">
                        <i class="fas fa-save"></i> Save Welcoming Term
                    </button>
                </form>
            </div>

            <!-- CURRENT WELCOMING TERM BANNER -->
            <div class="active-term-banner">
                <div>
                    <span class="term-pill"><i class="fas fa-star"></i> Current Welcoming Term</span>
                    <?php if ($activeTerm !== null): ?>
                        <div class="term-heading">
                            <?= htmlspecialchars($activeTerm['term_label']); ?> (Term <?= (int)$activeTerm['active_term_number']; ?> of <?= (int)$activeTerm['num_terms']; ?>) — Academic Year <?= htmlspecialchars($activeTerm['academic_year']); ?>
                        </div>
                        <div class="term-sub">Welcoming students in <?= htmlspecialchars($schoolName); ?></div>
                    <?php else: ?>
                        <div class="term-heading">No Welcoming Term Started Yet</div>
                        <div class="term-sub">Click <strong>Start Term / Year</strong> above to begin.</div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($allTerms)): ?>
                    <form method="POST" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <input type="hidden" name="action" value="select_term">
                        <label for="selected_term_id" style="font-size:12.5px;font-weight:600;">Switch Term:</label>
                        <select name="selected_term_id" id="selected_term_id" style="padding:8px 11px;border-radius:10px;border:1.5px solid var(--border-color);background:var(--bg-alt);color:var(--text-primary);font-size:13px;">
                            <?php foreach ($allTerms as $tm): ?>
                                <option value="<?= (int)$tm['id']; ?>" <?= ($activeTerm && (int)$tm['id'] === (int)$activeTerm['id']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($tm['academic_year']); ?> — <?= htmlspecialchars($tm['term_label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn sm primary"><i class="fas fa-check"></i> Open Term</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="stats-row">
                <div class="stat-box">
                    <div class="stat-ic blue"><i class="fas fa-user-check"></i></div>
                    <div>
                        <div class="stat-num"><?= $totalWelcomedCount; ?></div>
                        <div class="stat-lbl">Welcomed Students</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic red"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="stat-num"><?= $missingFollowUpCnt; ?></div>
                        <div class="stat-lbl">Missing Items (Follow Up)</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic amber"><i class="fas fa-user-plus"></i></div>
                    <div>
                        <div class="stat-num"><?= $newcomerCount; ?></div>
                        <div class="stat-lbl">Newcomers</div>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-ic purple"><i class="fas fa-id-card"></i></div>
                    <div>
                        <div class="stat-num"><?= $returningCount; ?></div>
                        <div class="stat-lbl">Normal (Returning)</div>
                    </div>
                </div>
            </div>

            <?php if ($activeTerm !== null): ?>
                <div class="two-col-grid">
                    <!-- LEFT: TERM SCHOOL REQUIREMENTS BUILDER -->
                    <section class="card">
                        <div class="card-head">
                            <div>
                                <h2><i class="fas fa-boxes-packing"></i> Term Requirements List</h2>
                                <p>Define items for <strong><?= htmlspecialchars($activeTerm['term_label']); ?> (<?= htmlspecialchars($activeTerm['academic_year']); ?>)</strong>.</p>
                            </div>
                        </div>

                        <form method="POST">
                            <input type="hidden" name="action" value="add_requirement">
                            <input type="hidden" name="term_id" value="<?= (int)$activeTerm['id']; ?>">

                            <div class="form-grid">
                                <div class="form-group full">
                                    <label for="requirement_name">Requirement Name *</label>
                                    <input type="text" name="requirement_name" id="requirement_name" required placeholder="e.g. Bucket or Shoes">
                                </div>
                                <div class="form-group">
                                    <label for="requirement_type">Input Type *</label>
                                    <select name="requirement_type" id="requirement_type" onchange="toggleRequiredQtyField()">
                                        <option value="yes_no">Yes or No (Brought / Not Brought)</option>
                                        <option value="number">Number Required (Typed Quantity)</option>
                                    </select>
                                </div>
                                <div class="form-group" id="reqQtyGroup" style="display:none;">
                                    <label for="required_qty">Required Number *</label>
                                    <input type="number" name="required_qty" id="required_qty" min="1" value="1">
                                </div>
                            </div>

                            <button type="submit" class="btn primary">
                                <i class="fas fa-plus"></i> Add Requirement to Term
                            </button>
                        </form>

                        <?php if (!empty($termRequirements)): ?>
                            <div class="req-list">
                                <?php foreach ($termRequirements as $req): ?>
                                    <div class="req-row-card">
                                        <div>
                                            <div style="font-weight:700;font-size:13.5px;"><?= htmlspecialchars($req['requirement_name']); ?></div>
                                            <div style="margin-top:3px;">
                                                <?php if ($req['requirement_type'] === 'yes_no'): ?>
                                                    <span class="type-tag"><i class="fas fa-toggle-on"></i> Yes / No Radio</span>
                                                <?php else: ?>
                                                    <span class="type-tag"><i class="fas fa-hashtag"></i> Number Required: <?= (int)$req['required_qty']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <form method="POST" onsubmit="return confirm('Remove this requirement from the term?');">
                                            <input type="hidden" name="action" value="delete_requirement">
                                            <input type="hidden" name="term_id" value="<?= (int)$activeTerm['id']; ?>">
                                            <input type="hidden" name="requirement_id" value="<?= (int)$req['id']; ?>">
                                            <button type="submit" class="btn sm danger-outline" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-msg">No requirements added for this term yet. Add items like <strong>Bucket</strong> (Yes/No) or <strong>Shoes</strong> (Number).</div>
                        <?php endif; ?>
                    </section>

                    <!-- RIGHT: WELCOMING / EDITING STUDENTS -->
                    <section class="card" id="welcomeFormSection">
                        <div class="card-head">
                            <div>
                                <h2 id="welcomeFormTitle"><i class="fas fa-user-plus"></i> Welcoming Students</h2>
                                <p>No duplicate welcoming in one term — entering an already registered code loads saved details to edit.</p>
                            </div>
                            <button type="button" class="btn sm" id="resetWelcomeBtn" onclick="resetWelcomeForm()">Clear / New</button>
                        </div>

                        <form method="POST" id="welcomeStudentForm">
                            <input type="hidden" name="action" value="welcome_student">
                            <input type="hidden" name="term_id" value="<?= (int)$activeTerm['id']; ?>">
                            <input type="hidden" name="edit_welcome_id" id="edit_welcome_id" value="0">

                            <div class="student-mode-toggle">
                                <label class="mode-radio-chip">
                                    <input type="radio" name="student_type" value="normal" checked onchange="switchStudentType()">
                                    <span><i class="fas fa-id-badge"></i> Normal Student (By Code)</span>
                                </label>
                                <label class="mode-radio-chip">
                                    <input type="radio" name="student_type" value="newcomer" onchange="switchStudentType()">
                                    <span><i class="fas fa-user-plus"></i> Newcomer (No Code)</span>
                                </label>
                            </div>

                            <div class="form-grid">
                                <div class="form-group full" id="studentCodeGroup">
                                    <label for="student_code">Student Code *</label>
                                    <div style="display:flex;gap:8px;">
                                        <input type="text" name="student_code" id="student_code" placeholder="Enter student code...">
                                        <button type="button" class="btn sm primary" onclick="lookupStudentByCode()"><i class="fas fa-search"></i> Check Code</button>
                                    </div>
                                    <small id="lookupStatusText" style="font-size:11.5px;color:var(--text-muted);">Checks code, blocks girls in red, and loads saved record if already registered in this term.</small>
                                    <div class="girl-warning-box" id="girlWarningBox">
                                        <i class="fas fa-ban"></i> <span id="girlWarningText">you belong to girls</span>
                                    </div>
                                    <div class="already-reg-box" id="alreadyRegBox">
                                        <i class="fas fa-info-circle"></i> <span id="alreadyRegText">Already registered in this welcoming term. Saved data loaded — edit and save changes below.</span>
                                    </div>
                                </div>

                                <div class="form-group full">
                                    <label for="student_name">Student Name *</label>
                                    <input type="text" name="student_name" id="student_name" required placeholder="Full name of student">
                                </div>

                                <div class="form-group">
                                    <label for="class_select">Class (From System)</label>
                                    <select name="class_select" id="class_select" onchange="if(this.value) document.getElementById('class_manual').value='';">
                                        <option value="">-- Choose class --</option>
                                        <?php foreach ($systemClasses as $cls): ?>
                                            <option value="<?= htmlspecialchars($cls); ?>"><?= htmlspecialchars($cls); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="class_manual">Or Type Class Manually</label>
                                    <input type="text" name="class_manual" id="class_manual" placeholder="e.g. S1 A / Senior 1" oninput="if(this.value.trim()) document.getElementById('class_select').value='';">
                                </div>

                                <div class="form-group full">
                                    <label for="notes">Note (Optional)</label>
                                    <input type="text" name="notes" id="notes" placeholder="Optional note...">
                                </div>
                            </div>

                            <div class="req-checklist-box">
                                <div class="req-checklist-title"><i class="fas fa-tasks"></i> Term Requirements Checklist</div>
                                <?php if (!empty($termRequirements)): ?>
                                    <?php foreach ($termRequirements as $req):
                                        $rid   = (int)$req['id'];
                                        $rType = (string)$req['requirement_type'];
                                        $rQty  = (int)$req['required_qty'];
                                    ?>
                                        <div class="req-item-row">
                                            <div>
                                                <div class="req-item-name"><?= htmlspecialchars($req['requirement_name']); ?></div>
                                                <?php if ($rType === 'number'): ?>
                                                    <div class="req-item-sub">Required: <strong><?= $rQty; ?></strong></div>
                                                <?php else: ?>
                                                    <div class="req-item-sub">Brought or not brought</div>
                                                <?php endif; ?>
                                            </div>

                                            <?php if ($rType === 'yes_no'): ?>
                                                <div class="yn-group">
                                                    <label class="yn-label">
                                                        <input type="radio" name="req_yes_no[<?= $rid; ?>]" id="yn_yes_<?= $rid; ?>" value="yes" checked>
                                                        <span>Yes</span>
                                                    </label>
                                                    <label class="yn-label">
                                                        <input type="radio" name="req_yes_no[<?= $rid; ?>]" id="yn_no_<?= $rid; ?>" value="no">
                                                        <span>No</span>
                                                    </label>
                                                </div>
                                            <?php else: ?>
                                                <div class="qty-control">
                                                    <input type="number"
                                                           name="req_qty[<?= $rid; ?>]"
                                                           id="qty_input_<?= $rid; ?>"
                                                           min="0"
                                                           value="0"
                                                           data-required-qty="<?= $rQty; ?>"
                                                           data-rem-target="rem-<?= $rid; ?>"
                                                           oninput="recalcRemaining(this)">
                                                    <span class="rem-badge" id="rem-<?= $rid; ?>">Remaining: <?= $rQty; ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div style="font-size:12.5px;color:var(--text-muted);">No requirements configured for this term yet.</div>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn success" id="welcomeSubmitBtn">
                                <i class="fas fa-check-circle"></i> Welcome &amp; Save Student
                            </button>
                        </form>
                    </section>
                </div>

                <!-- WELCOMED STUDENTS & PRINTABLE FOLLOW-UP CHECKLIST REPORT -->
                <section class="card" id="welcomedReportCard">
                    <div class="report-print-header">
                        <h2><?= htmlspecialchars($schoolName); ?> — Welcomed Students &amp; Requirements Checklist</h2>
                        <p><strong>Academic Year:</strong> <?= htmlspecialchars($activeTerm['academic_year']); ?> | <strong>Term:</strong> <?= htmlspecialchars($activeTerm['term_label']); ?></p>
                        <p><strong>Prepared / Downloaded By:</strong> <?= htmlspecialchars($holderName); ?> (<?= htmlspecialchars($holderRole); ?>) | <strong>Downloaded Date:</strong> <span id="printDownloadDate"><?= htmlspecialchars($downloadedStamp); ?></span></p>
                        <p id="printRuleSummary"><strong>Print Filter:</strong> All Welcomed Students</p>
                    </div>

                    <div class="card-head">
                        <div>
                            <h2><i class="fas fa-file-alt"></i> Welcomed Students Summary  </h2>
                            <!-- <p>Select who to print (all, missing items to find in class, brought all, brought some, or none), choose columns, and print with downloaded date &amp; patron name.</p> -->
                        </div>
                        <button type="button" class="btn success" onclick="printFilteredReport()">
                            <i class="fas fa-print"></i> Print Checklist Report
                        </button>
                    </div>

                    <div class="report-controls-bar">
                        <div class="report-controls-row">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <label for="reportFilterSelect" style="font-size:12.5px;font-weight:700;">Print / View Group:</label>
                                <select id="reportFilterSelect" onchange="applyReportFilter()" style="padding:7px 11px;border-radius:9px;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);font-size:12.5px;font-weight:600;">
                                    <option value="all_students">All Welcomed Students</option>
                                    <option value="missing_followup">Missing Items (Did Not Submit All — Find in Class)</option>
                                    <option value="brought_all">Brought All Requirements</option>
                                    <option value="brought_some">Brought Some Requirements</option>
                                    <option value="brought_none">Brought None</option>
                                </select>
                            </div>

                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <label for="acceptableQtyRule" style="font-size:12.5px;font-weight:700;" title="e.g. set to 3 if bringing 3 shoes counts as acceptable/no problem">Acceptable Qty Threshold:</label>
                                <input type="number" id="acceptableQtyRule" min="0" value="0" onchange="recomputeCustomRules()" oninput="recomputeCustomRules()" style="width:74px;padding:6px 8px;border-radius:8px;border:1.5px solid var(--border-color);background:var(--bg-card);color:var(--text-primary);font-size:12.5px;">
                                <span style="font-size:11.5px;color:var(--text-muted);">(0 = exact match; e.g. 3 = 3+ items acceptable)</span>
                            </div>
                        </div>

                        <div>
                            <div style="font-size:12px;font-weight:700;margin-bottom:6px;">Select Columns &amp; Requirements to Show / Print:</div>
                            <div class="checklist-cols-box">
                                <label class="col-check-chip"><input type="checkbox" data-col-toggle="col-student" checked onchange="toggleReportCols()"> Student Name</label>
                                <label class="col-check-chip"><input type="checkbox" data-col-toggle="col-type" checked onchange="toggleReportCols()"> Type &amp; Code</label>
                                <label class="col-check-chip"><input type="checkbox" data-col-toggle="col-class" checked onchange="toggleReportCols()"> Class</label>
                                <label class="col-check-chip"><input type="checkbox" data-col-toggle="col-missing" checked onchange="toggleReportCols()"> Missing / Status</label>
                                <?php foreach ($termRequirements as $req):
                                    $rKey = 'reqcol-' . (int)$req['id'];
                                ?>
                                    <label class="col-check-chip">
                                        <input type="checkbox" data-col-toggle="<?= $rKey; ?>" checked onchange="toggleReportCols()">
                                        <?= htmlspecialchars($req['requirement_name']); ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($welcomedStudents)): ?>
                        <div class="table-wrap">
                            <table id="welcomedReportTable">
                                <thead>
                                    <tr>
                                        <th data-col="col-student">Student</th>
                                        <th data-col="col-type">Type / Code</th>
                                        <th data-col="col-class">Class</th>
                                        <?php foreach ($termRequirements as $req): ?>
                                            <th data-col="reqcol-<?= (int)$req['id']; ?>"><?= htmlspecialchars($req['requirement_name']); ?></th>
                                        <?php endforeach; ?>
                                        <th data-col="col-missing">Missing / Follow-Up</th>
                                        <th data-col="col-action" class="col-no-print" style="text-align:right;">Edit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($welcomedStudents as $ws):
                                        $wType = (string)($ws['student_type'] ?? 'normal');
                                        $entryMap = [];
                                        foreach ($ws['entries'] as $e) {
                                            $entryMap[(int)$e['requirement_id']] = $e;
                                        }
                                        $rowJson = htmlspecialchars(json_encode($ws, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr class="report-student-row"
                                            data-default-status="<?= htmlspecialchars($ws['submission_status']); ?>"
                                            data-default-missing="<?= htmlspecialchars($ws['missing_summary']); ?>"
                                            data-entries="<?= htmlspecialchars(json_encode($entryMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>">
                                            <td data-col="col-student"><strong><?= htmlspecialchars($ws['student_name']); ?></strong></td>
                                            <td data-col="col-type">
                                                <span class="badge-type <?= $wType === 'newcomer' ? 'newcomer' : 'normal'; ?>">
                                                    <?= $wType === 'newcomer' ? 'Newcomer' : 'Normal'; ?>
                                                </span>
                                                <?php if (!empty($ws['student_code'])): ?>
                                                    <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;"><?= htmlspecialchars($ws['student_code']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td data-col="col-class"><?= htmlspecialchars($ws['class_name']); ?></td>

                                            <?php foreach ($termRequirements as $req):
                                                $rid   = (int)$req['id'];
                                                $rType = (string)$req['requirement_type'];
                                                $rQty  = (int)$req['required_qty'];
                                                $ent   = $entryMap[$rid] ?? null;
                                            ?>
                                                <td data-col="reqcol-<?= $rid; ?>">
                                                    <?php if ($ent === null): ?>
                                                        —
                                                    <?php elseif ($rType === 'yes_no'): ?>
                                                        <?= strtoupper((string)$ent['yes_no_value']); ?>
                                                    <?php else: ?>
                                                        <?= (int)$ent['brought_qty']; ?> / <?= $rQty; ?>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <td data-col="col-missing" class="row-missing-cell">
                                                <?php if (!empty($ws['has_missing'])): ?>
                                                    <span class="missing-text"><i class="fas fa-search-location"></i> <?= htmlspecialchars($ws['missing_summary']); ?></span>
                                                <?php else: ?>
                                                    <span class="ok-text"><i class="fas fa-check"></i> Complete</span>
                                                <?php endif; ?>
                                            </td>

                                            <td data-col="col-action" class="col-no-print" style="text-align:right;">
                                                <button type="button" class="btn sm" onclick='loadWelcomedStudentForEdit(<?= $rowJson; ?>)'>
                                                    <i class="fas fa-pen"></i> Edit
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-msg">No students welcomed in this term yet.</div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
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

    const TERM_REQS_JS = <?= json_encode($termRequirements ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const CURRENT_TERM_ID_JS = <?= (int)($activeTerm['id'] ?? 0); ?>;

    function toggleStartTermDrawer() {
        document.getElementById('startTermDrawer').classList.toggle('open');
    }

    function syncTermNumberOptions() {
        const numTermsEl = document.getElementById('num_terms');
        const selEl      = document.getElementById('active_term_number');
        if (!numTermsEl || !selEl) return;
        const maxT = Math.max(1, Math.min(10, parseInt(numTermsEl.value || '3', 10)));
        const prevVal = parseInt(selEl.value || '1', 10);
        selEl.innerHTML = '';
        for (let i = 1; i <= maxT; i++) {
            const opt = document.createElement('option');
            opt.value = String(i);
            opt.textContent = 'Term ' + i;
            if (i === prevVal && prevVal <= maxT) opt.selected = true;
            selEl.appendChild(opt);
        }
        syncTermLabelSuggestion();
    }

    function syncTermLabelSuggestion() {
        const selEl = document.getElementById('active_term_number');
        const lblEl = document.getElementById('term_label');
        if (!selEl || !lblEl) return;
        if (!lblEl.value.trim() || /^Term\s+\d+$/i.test(lblEl.value.trim())) {
            lblEl.value = 'Term ' + selEl.value;
        }
    }

    function toggleRequiredQtyField() {
        const typeEl = document.getElementById('requirement_type');
        const grpEl  = document.getElementById('reqQtyGroup');
        if (!typeEl || !grpEl) return;
        grpEl.style.display = (typeEl.value === 'number') ? 'flex' : 'none';
    }

    function hideLookupNotices() {
        document.getElementById('girlWarningBox')?.classList.remove('show');
        document.getElementById('alreadyRegBox')?.classList.remove('show');
    }

    function switchStudentType() {
        const checked = document.querySelector('input[name="student_type"]:checked');
        const isNewcomer = checked && checked.value === 'newcomer';
        const codeGroup = document.getElementById('studentCodeGroup');
        const codeInput = document.getElementById('student_code');
        hideLookupNotices();
        if (isNewcomer) {
            if (codeInput) codeInput.value = '';
            if (codeGroup) codeGroup.style.display = 'none';
            document.getElementById('edit_welcome_id').value = '0';
            document.getElementById('welcomeSubmitBtn').innerHTML = '<i class="fas fa-check-circle"></i> Welcome &amp; Save Student';
        } else {
            if (codeGroup) codeGroup.style.display = 'flex';
        }
    }

    function recalcRemaining(inputEl) {
        const reqQty = Math.max(0, parseInt(inputEl.getAttribute('data-required-qty') || '0', 10));
        const brought = Math.max(0, parseInt(inputEl.value || '0', 10));
        const rem = Math.max(0, reqQty - brought);
        const badgeId = inputEl.getAttribute('data-rem-target');
        const badge = document.getElementById(badgeId);
        if (badge) {
            badge.textContent = 'Remaining: ' + rem;
            badge.classList.toggle('complete', rem === 0 && reqQty > 0);
        }
    }

    function applyStudentToForm(st, isAlreadyRegistered) {
        document.getElementById('edit_welcome_id').value = isAlreadyRegistered ? String(st.welcome_id || 0) : '0';
        document.getElementById('student_name').value = st.name || '';
        document.getElementById('notes').value = st.notes || '';

        const clsVal = st.class || '';
        const sel = document.getElementById('class_select');
        const man = document.getElementById('class_manual');
        let matched = false;
        if (sel && clsVal) {
            for (let i = 0; i < sel.options.length; i++) {
                if (sel.options[i].value.toLowerCase() === clsVal.toLowerCase()) {
                    sel.selectedIndex = i;
                    matched = true;
                    break;
                }
            }
        }
        if (!matched && man) {
            if (sel) sel.value = '';
            man.value = clsVal;
        }

        if (isAlreadyRegistered && st.entries) {
            TERM_REQS_JS.forEach(req => {
                const rid = String(req.id);
                const ent = st.entries[rid] || st.entries[req.id];
                if (!ent) return;
                if (req.requirement_type === 'yes_no') {
                    const yesRadio = document.getElementById('yn_yes_' + rid);
                    const noRadio  = document.getElementById('yn_no_' + rid);
                    if (ent.yes_no_value === 'no' && noRadio) noRadio.checked = true;
                    else if (yesRadio) yesRadio.checked = true;
                } else {
                    const qtyInp = document.getElementById('qty_input_' + rid);
                    if (qtyInp) {
                        qtyInp.value = String(ent.brought_qty ?? 0);
                        recalcRemaining(qtyInp);
                    }
                }
            });
            document.getElementById('alreadyRegBox')?.classList.add('show');
            document.getElementById('welcomeFormTitle').innerHTML = '<i class="fas fa-pen"></i> Edit Registered Student';
            document.getElementById('welcomeSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Update Student &amp; Requirements';
        } else {
            document.getElementById('alreadyRegBox')?.classList.remove('show');
            document.getElementById('welcomeFormTitle').innerHTML = '<i class="fas fa-user-plus"></i> Welcoming Students';
            document.getElementById('welcomeSubmitBtn').innerHTML = '<i class="fas fa-check-circle"></i> Welcome &amp; Save Student';
        }
    }

    function lookupStudentByCode() {
        const codeInput = document.getElementById('student_code');
        const statusEl  = document.getElementById('lookupStatusText');
        const girlBox   = document.getElementById('girlWarningBox');
        const girlTxt   = document.getElementById('girlWarningText');
        const codeVal   = (codeInput ? codeInput.value : '').trim();

        hideLookupNotices();
        if (!codeVal) {
            if (statusEl) statusEl.textContent = 'Please type a student code first.';
            return;
        }
        if (statusEl) statusEl.textContent = 'Checking code...';

        const url = 'acc-patron-checkin.php?ajax_lookup_student=1&code=' + encodeURIComponent(codeVal) + '&term_id=' + encodeURIComponent(CURRENT_TERM_ID_JS);
        fetch(url)
            .then(r => r.json())
            .then(data => {
                if (data && data.found && data.student) {
                    if (statusEl) {
                        statusEl.textContent = data.already_registered
                            ? 'Already registered in this term — loaded saved record for editing.'
                            : 'Found male student: ' + (data.student.name || codeVal);
                    }
                    applyStudentToForm(data.student, !!data.already_registered);
                } else {
                    document.getElementById('edit_welcome_id').value = '0';
                    document.getElementById('welcomeSubmitBtn').innerHTML = '<i class="fas fa-check-circle"></i> Welcome &amp; Save Student';
                    if (data && data.is_girl) {
                        if (girlTxt) girlTxt.textContent = data.message || 'you belong to girls';
                        if (girlBox) girlBox.classList.add('show');
                        if (statusEl) statusEl.textContent = '';
                    } else {
                        if (statusEl) statusEl.textContent = (data && data.message) ? data.message : 'Student code not found.';
                    }
                }
            })
            .catch(() => {
                if (statusEl) statusEl.textContent = 'Could not look up student code.';
            });
    }

    function loadWelcomedStudentForEdit(ws) {
        const isNewcomer = ws.student_type === 'newcomer';
        const radio = document.querySelector('input[name="student_type"][value="' + (isNewcomer ? 'newcomer' : 'normal') + '"]');
        if (radio) radio.checked = true;
        switchStudentType();

        if (!isNewcomer && document.getElementById('student_code')) {
            document.getElementById('student_code').value = ws.student_code || '';
        }

        const entryMap = {};
        if (Array.isArray(ws.entries)) {
            ws.entries.forEach(e => { entryMap[String(e.requirement_id)] = e; });
        }

        applyStudentToForm({
            welcome_id: ws.id,
            name: ws.student_name || '',
            code: ws.student_code || '',
            class: ws.class_name || '',
            notes: ws.notes || '',
            entries: entryMap
        }, true);

        document.getElementById('welcomeFormSection').scrollIntoView({ behavior: 'smooth' });
    }

    function resetWelcomeForm() {
        document.getElementById('welcomeStudentForm').reset();
        document.getElementById('edit_welcome_id').value = '0';
        hideLookupNotices();
        document.getElementById('lookupStatusText').textContent = 'Checks code, blocks girls in red, and loads saved record if already registered in this term.';
        document.getElementById('welcomeFormTitle').innerHTML = '<i class="fas fa-user-plus"></i> Welcoming Students';
        document.getElementById('welcomeSubmitBtn').innerHTML = '<i class="fas fa-check-circle"></i> Welcome &amp; Save Student';
        switchStudentType();
        document.querySelectorAll('.qty-control input[type="number"]').forEach(inp => recalcRemaining(inp));
    }

    document.getElementById('student_code')?.addEventListener('blur', () => {
        if (document.getElementById('student_code').value.trim() !== '') {
            lookupStudentByCode();
        }
    });

    function recomputeCustomRules() {
        const thresh = Math.max(0, parseInt(document.getElementById('acceptableQtyRule')?.value || '0', 10));
        const rows = document.querySelectorAll('.report-student-row');

        rows.forEach(row => {
            const entriesJson = row.getAttribute('data-entries') || '{}';
            let entryMap = {};
            try { entryMap = JSON.parse(entriesJson); } catch (e) { entryMap = {}; }

            let totalItems = 0;
            let okItems    = 0;
            const missing  = [];

            TERM_REQS_JS.forEach(req => {
                const rid = String(req.id);
                const ent = entryMap[rid] || entryMap[req.id];
                if (!ent) return;
                totalItems++;
                const rName = req.requirement_name || 'Item';
                if (req.requirement_type === 'yes_no') {
                    if (ent.yes_no_value === 'yes') okItems++;
                    else missing.push(rName + ' (No)');
                } else {
                    const brought = parseInt(ent.brought_qty || 0, 10);
                    const reqQty  = parseInt(ent.required_qty || 0, 10);
                    const isAcceptable = (thresh > 0 && brought >= thresh) || (brought >= reqQty && reqQty > 0);
                    if (isAcceptable) {
                        okItems++;
                    } else {
                        const rem = Math.max(0, reqQty - brought);
                        missing.push(rName + ' (Missing ' + rem + ')');
                    }
                }
            });

            let status = 'all';
            if (totalItems === 0 || okItems === totalItems) status = 'all';
            else if (okItems === 0) status = 'none';
            else status = 'some';

            row.setAttribute('data-computed-status', status);
            row.setAttribute('data-computed-missing', missing.length > 0 ? missing.join(', ') : 'Complete');

            const cell = row.querySelector('.row-missing-cell');
            if (cell) {
                if (missing.length > 0) {
                    cell.innerHTML = '<span class="missing-text"><i class="fas fa-search-location"></i> ' + missing.join(', ').replace(/</g, '&lt;') + '</span>';
                } else {
                    cell.innerHTML = '<span class="ok-text"><i class="fas fa-check"></i> Complete</span>';
                }
            }
        });

        applyReportFilter();
    }

    function applyReportFilter() {
        const sel = document.getElementById('reportFilterSelect');
        const mode = sel ? sel.value : 'all_students';
        const rows = document.querySelectorAll('.report-student-row');
        const ruleSummaryEl = document.getElementById('printRuleSummary');

        const labels = {
            all_students: 'All Welcomed Students',
            missing_followup: 'Missing Items (Did Not Submit All — Find in Class)',
            brought_all: 'Brought All Requirements',
            brought_some: 'Brought Some Requirements',
            brought_none: 'Brought None'
        };
        if (ruleSummaryEl) {
            ruleSummaryEl.innerHTML = '<strong>Print Filter:</strong> ' + (labels[mode] || mode);
        }

        rows.forEach(row => {
            const st = row.getAttribute('data-computed-status') || row.getAttribute('data-default-status') || 'all';
            let show = true;
            if (mode === 'missing_followup') show = (st !== 'all');
            else if (mode === 'brought_all') show = (st === 'all');
            else if (mode === 'brought_some') show = (st === 'some');
            else if (mode === 'brought_none') show = (st === 'none');
            row.style.display = show ? '' : 'none';
        });
    }

    function toggleReportCols() {
        document.querySelectorAll('[data-col-toggle]').forEach(cb => {
            const colKey = cb.getAttribute('data-col-toggle');
            const checked = !!cb.checked;
            document.querySelectorAll('[data-col="' + colKey + '"]').forEach(el => {
                el.style.display = checked ? '' : 'none';
            });
        });
    }

    function printFilteredReport() {
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        const stamp = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate())
            + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
        const dlEl = document.getElementById('printDownloadDate');
        if (dlEl) dlEl.textContent = stamp;

        document.body.classList.add('printing-report');
        window.print();
        setTimeout(() => document.body.classList.remove('printing-report'), 300);
    }

    recomputeCustomRules();
</script>
</body>
</html>