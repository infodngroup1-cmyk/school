<?php
session_start();
require_once 'db.php';
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

/* Same Gmail/PHPMailer SMTP method used by the school's registration system. */
$smtp_host       = 'smtp.gmail.com';
$smtp_port       = 587;
$smtp_username   = 'info.dngroup1@gmail.com';
$smtp_password   = 'onbn hyni xjad cnmi';
$smtp_from_email = 'info.dngroup1@gmail.com';
$smtp_from_name  = 'Educ Bridge';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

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

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

function csrf_ok() {
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}
function h($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function flash($type, $msg) { $_SESSION['ay_flash'] = [$type, $msg]; }
function go_back() { header("Location: academic-year.php"); exit; }

function security_pending() {
    if (!isset($_SESSION['ay_security_pending']) || !is_array($_SESSION['ay_security_pending'])) {
        return false;
    }
    $p = $_SESSION['ay_security_pending'];
    $sid = (int) ($_SESSION['school_id'] ?? 0);
    if (
        empty($p['otp_hash']) ||
        empty($p['action']) ||
        (int) ($p['school_id'] ?? 0) !== $sid ||
        (int) ($p['otp_expires'] ?? 0) <= time()
    ) {
        unset($_SESSION['ay_security_pending']);
        return false;
    }
    return true;
}

/*
 * Re-authenticate the currently logged-in school administrator.
 * The system first uses a password hash stored in the session (when available),
 * then falls back to the school's account table.
 */
function verify_school_admin_password($conn, $school_id, $password) {
    if ($password === '') return false;

    /* The registration system stores the school administrator password in
       school_accounts.password_hash. */
    $q = mysqli_prepare($conn, "SELECT password_hash FROM school_accounts WHERE school_id = ? LIMIT 1");
    mysqli_stmt_bind_param($q, "i", $school_id);
    mysqli_stmt_execute($q);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    mysqli_stmt_close($q);

    if (!$row || empty($row['password_hash'])) return false;
    return password_verify($password, (string) $row['password_hash']);
}

function send_year_security_otp($recipient, $admin_name, $purpose) {
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('The administrator email address is not valid.');
    }
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        throw new Exception('PHPMailer is not installed. Please make sure vendor/autoload.php exists.');
    }

    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    $_SESSION['ay_security_pending']['otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
    $_SESSION['ay_security_pending']['otp_expires'] = time() + 10 * 60;
    $_SESSION['ay_security_pending']['otp_attempts'] = 0;

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $GLOBALS['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $GLOBALS['smtp_username'];
    $mail->Password = $GLOBALS['smtp_password'];
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) $GLOBALS['smtp_port'];
    $mail->setFrom($GLOBALS['smtp_from_email'], $GLOBALS['smtp_from_name']);
    $mail->addAddress($recipient, $admin_name ?: 'School Administrator');
    $mail->isHTML(true);
    $mail->Subject = 'Educ Bridge Security Code - Academic Year';
    $safe_name = htmlspecialchars($admin_name ?: 'Administrator', ENT_QUOTES, 'UTF-8');
    $safe_purpose = htmlspecialchars($purpose, ENT_QUOTES, 'UTF-8');

    $mail->Body = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:25px;border:1px solid #e5e7eb;border-radius:14px;background:#fff'>
            <h2 style='color:#2563eb'>Educ Bridge Security Verification</h2>
            <p>Hello <strong>{$safe_name}</strong>,</p>
            <p>A request was made to <strong>{$safe_purpose}</strong> in the Academic Year section.</p>
            <p>Your one-time security code is:</p>
            <div style='font-size:34px;font-weight:800;letter-spacing:10px;text-align:center;padding:20px;margin:20px 0;background:#f3f4f6;border-radius:10px;color:#111827'>{$otp}</div>
            <p>This code expires in <strong>10 minutes</strong> and can be used only for this request.</p>
            <p>If you did not make this request, ignore this email.</p>
            <hr style='border:none;border-top:1px solid #e5e7eb;margin:25px 0'>
            <p style='color:#64748b;font-size:13px'>Educ Bridge Security</p>
        </div>";
    $mail->AltBody = "Educ Bridge security code: {$otp}. It expires in 10 minutes. Request: {$purpose}.";
    $mail->send();
}

function start_year_security($action, array $payload, $school_id, $purpose) {
    $recipient = trim((string) ($_SESSION['school_email'] ?? ''));
    $admin_name = trim((string) ($_SESSION['school_admin'] ?? 'Administrator'));

    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $q = mysqli_prepare($GLOBALS['conn'], "SELECT email, admin_name FROM schools WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($q, "i", $school_id);
        mysqli_stmt_execute($q);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
        mysqli_stmt_close($q);
        $recipient = trim((string) ($row['email'] ?? ''));
        $admin_name = trim((string) ($row['admin_name'] ?? $admin_name));
    }

    $_SESSION['ay_security_pending'] = [
        'action' => $action,
        'payload' => $payload,
        'school_id' => (int) $school_id,
        'created_at' => time(),
    ];
    send_year_security_otp($recipient, $admin_name, $purpose);
}


/*
 * Academic-year result announcements use the same school announcement
 * tables already used by the school's announcement portal. Each student gets
 * a private announcement addressed to recipient_type='student'.
 */
function ensure_result_announcement_tables($conn) {
    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS school_announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            sender_type ENUM('system','school') NOT NULL DEFAULT 'school',
            sender_id INT DEFAULT NULL,
            sender_name VARCHAR(150) NOT NULL DEFAULT 'School',
            title VARCHAR(200) NOT NULL,
            body TEXT NOT NULL,
            priority ENUM('normal','high','urgent') NOT NULL DEFAULT 'normal',
            audience ENUM('all','teachers','parents','students','accounts') NOT NULL DEFAULT 'students',
            scope_type ENUM('all','level','class','individual') NOT NULL DEFAULT 'individual',
            scope_level VARCHAR(20) DEFAULT NULL,
            scope_class INT DEFAULT NULL,
            total_recipients INT NOT NULL DEFAULT 0,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_sa_school (school_id),
            KEY idx_sa_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    mysqli_query($conn, "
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
            KEY idx_sar_type (recipient_type),
            KEY idx_sar_rec (recipient_type, recipient_id),
            KEY idx_sar_read (is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function resolve_student_parent_name(array $student) {
    foreach (['parent_name', 'father_name', 'mother_name', 'guardian_name'] as $col) {
        if (!empty($student[$col]) && trim((string) $student[$col]) !== '') {
            return trim((string) $student[$col]);
        }
    }
    $stu_name = trim((($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')));
    return $stu_name !== '' ? "Parent/Guardian of {$stu_name}" : 'Parent/Guardian';
}

function send_student_result_announcement($conn, $school_id, $school_name, $student_id, $student_name, $title, $body, $priority = 'normal', $parent_name = null, $parent_body = null) {
    $safe_school  = trim((string) $school_name) !== '' ? trim((string) $school_name) : 'School';
    $safe_student = trim((string) $student_name) !== '' ? trim((string) $student_name) : 'Student';
    $sender_type  = 'school';
    $sender_id    = (int) $school_id;
    $scope_type   = 'individual';
    $total        = 1;

    // 1. Private announcement to the student
    $audience_stu = 'students';
    $q = mysqli_prepare($conn, "
        INSERT INTO school_announcements
            (school_id, sender_type, sender_id, sender_name, title, body, priority, audience, scope_type, total_recipients)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    mysqli_stmt_bind_param(
        $q, "isissssssi",
        $school_id, $sender_type, $sender_id, $safe_school,
        $title, $body, $priority, $audience_stu, $scope_type, $total
    );
    mysqli_stmt_execute($q);
    $announcement_id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($q);

    $q = mysqli_prepare($conn, "
        INSERT INTO school_announcement_recipients
            (announcement_id, school_id, recipient_type, recipient_id, recipient_name)
        VALUES (?, ?, 'student', ?, ?)
    ");
    mysqli_stmt_bind_param($q, "iiis", $announcement_id, $school_id, $student_id, $safe_student);
    mysqli_stmt_execute($q);
    mysqli_stmt_close($q);

    // 2. Private announcement to the student's parent/guardian
    if ($parent_body !== null && trim((string) $parent_body) !== '') {
        $safe_parent  = trim((string) $parent_name) !== '' ? trim((string) $parent_name) : "Parent/Guardian of {$safe_student}";
        $audience_par = 'parents';

        $q = mysqli_prepare($conn, "
            INSERT INTO school_announcements
                (school_id, sender_type, sender_id, sender_name, title, body, priority, audience, scope_type, total_recipients)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param(
            $q, "isissssssi",
            $school_id, $sender_type, $sender_id, $safe_school,
            $title, $parent_body, $priority, $audience_par, $scope_type, $total
        );
        mysqli_stmt_execute($q);
        $parent_ann_id = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "
            INSERT INTO school_announcement_recipients
                (announcement_id, school_id, recipient_type, recipient_id, recipient_name)
            VALUES (?, ?, 'parent', ?, ?)
        ");
        mysqli_stmt_bind_param($q, "iiis", $parent_ann_id, $school_id, $student_id, $safe_parent);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);
    }

    return $announcement_id;
}

function result_announcement_text($student_name, $current_year, $new_year, $outcome, $from_class, $to_class = null, $annual_pct = null) {
    $name = trim((string) $student_name) !== '' ? trim((string) $student_name) : 'Student';
    $pct_text = $annual_pct !== null ? ' Your recorded annual average was ' . number_format((float) $annual_pct, 1) . '%.' : '';

    if ($outcome === 'promoted') {
        return "Dear {$name},\n\nThe academic year {$current_year} has been closed. Your final academic decision is: PROGRESS.{$pct_text}\n\nYou have been promoted from {$from_class} to {$to_class} for the academic year {$new_year}.\n\nPlease check the student portal for further information and announcements.\n\n— {$new_year} School Administration";
    }
    if ($outcome === 'completed') {
        return "Dear {$name},\n\nThe academic year {$current_year} has been closed. Your final academic decision is: FINALIST.{$pct_text}\n\nYou have completed {$from_class} and are leaving the school as a finalist.\n\nPlease check the student portal for further information and announcements.\n\n— School Administration";
    }
    if ($outcome === 'second_sitting') {
        return "Dear {$name},\n\nThe academic year {$current_year} has been closed. Your current decision is: SECOND SITTING.{$pct_text}\n\nYou remain in {$from_class} while your second-sitting result is pending. A further announcement will be sent when the second-sitting result is resolved.\n\n— School Administration";
    }
    if ($outcome === 'suspended') {
        return "Dear {$name},\n\nThe academic year {$current_year} has been closed. Your final decision is: SUSPENDED.{$pct_text}\n\nYou remain associated with {$from_class} pending the school's suspension arrangements. Please check the student portal for further instructions.\n\n— School Administration";
    }
    return "Dear {$name},\n\nThe academic year {$current_year} has been closed. Your final decision is: REPEAT.{$pct_text}\n\nYou will repeat {$from_class} in the academic year {$new_year}.\n\nPlease check the student portal for further information and announcements.\n\n— School Administration";
}

function parent_result_announcement_text($parent_name, $student_name, $current_year, $new_year, $outcome, $from_class, $to_class = null, $annual_pct = null) {
    $p_name   = trim((string) $parent_name) !== '' ? trim((string) $parent_name) : 'Parent/Guardian';
    $s_name   = trim((string) $student_name) !== '' ? trim((string) $student_name) : 'your child';
    $pct_text = $annual_pct !== null ? ' Recorded annual average: ' . number_format((float) $annual_pct, 1) . '%.' : '';

    if ($outcome === 'promoted') {
        return "Dear {$p_name},\n\nThe academic year {$current_year} has been closed. The final academic decision for {$s_name} is: PROGRESS.{$pct_text}\n\n{$s_name} has been promoted from {$from_class} to {$to_class} for the academic year {$new_year}.\n\nPlease check the school portal for further updates.\n\n— School Administration";
    }
    if ($outcome === 'completed') {
        return "Dear {$p_name},\n\nThe academic year {$current_year} has been closed. The final academic decision for {$s_name} is: FINALIST.{$pct_text}\n\n{$s_name} has completed {$from_class} as a finalist.\n\n— School Administration";
    }
    if ($outcome === 'second_sitting') {
        return "Dear {$p_name},\n\nThe academic year {$current_year} has been closed. The current decision for {$s_name} is: SECOND SITTING.{$pct_text}\n\n{$s_name} remains in {$from_class} while the second-sitting result is pending. You will be notified once the second-sitting result is resolved.\n\n— School Administration";
    }
    if ($outcome === 'suspended') {
        return "Dear {$p_name},\n\nThe academic year {$current_year} has been closed. The final decision for {$s_name} is: SUSPENDED.{$pct_text}\n\n{$s_name} remains associated with {$from_class} pending the school's suspension arrangements.\n\n— School Administration";
    }
    return "Dear {$p_name},\n\nThe academic year {$current_year} has been closed. The final decision for {$s_name} is: REPEAT.{$pct_text}\n\n{$s_name} will repeat {$from_class} in the academic year {$new_year}.\n\n— School Administration";
}

function previous_closed_year($conn, $school_id, $current_year) {
    $q = mysqli_prepare($conn, "SELECT year_name FROM academic_years WHERE school_id = ? AND status = 'closed' AND year_name <> ? ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($q, "is", $school_id, $current_year);
    mysqli_stmt_execute($q);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    mysqli_stmt_close($q);
    return $row ? $row['year_name'] : null;
}

function class_snapshot($conn, $class_id, $school_id) {
    if (!$class_id) return null;
    $q = mysqli_prepare($conn, "SELECT id, class_name, level, year_of_study FROM classes WHERE id = ? AND school_id = ? LIMIT 1");
    mysqli_stmt_bind_param($q, "ii", $class_id, $school_id);
    mysqli_stmt_execute($q);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    mysqli_stmt_close($q);
    return $row ?: null;
}

function restore_student_from_promotion($conn, $school_id, $student_id, $from_class_id, $previous_year) {
    $c = class_snapshot($conn, (int) $from_class_id, $school_id);
    if (!$c) throw new Exception("The previous class for student ID {$student_id} no longer exists.");

    $yos = trim((string) $c['year_of_study']) !== '' ? $c['year_of_study'] : $c['class_name'];
    $q = mysqli_prepare($conn, "UPDATE students SET class_id = ?, academic_year = ?, year_of_study = ?, academic_level = ?, level = ?, completed_year = NULL WHERE id = ? AND school_id = ?");
    mysqli_stmt_bind_param($q, "issssii", $c['id'], $previous_year, $yos, $c['level'], $c['level'], $student_id, $school_id);
    mysqli_stmt_execute($q);
    mysqli_stmt_close($q);
}

/*
 * Performs the original year-closing operation after password + OTP verification.
 * The promotion/marks/decision logic is intentionally unchanged.
 */
function perform_close_year($conn, $school_id, $school_name, $school_admin, $current_year, $year_status, $pass_mark, $fail_action, array $classes, array $term_max, array $payload) {
    /* Create announcement tables before the transaction so MySQL DDL cannot interrupt the closing transaction. */
    ensure_result_announcement_tables($conn);
    if ($year_status !== 'open') throw new Exception('This academic year is already closed.');
    if (empty($payload['confirm'])) throw new Exception('Please tick the confirmation box.');

    $new_year = trim((string) ($payload['new_year'] ?? ''));
    if (!preg_match('/^(\d{4})-(\d{4})$/', $new_year, $m) || (int) $m[2] !== (int) $m[1] + 1) {
        throw new Exception('New academic year must look like 2027-2028.');
    }
    if ($new_year === $current_year) throw new Exception('The new academic year must be different from the current one.');

    $q = mysqli_prepare($conn, "SELECT id FROM academic_years WHERE school_id = ? AND year_name = ? LIMIT 1");
    mysqli_stmt_bind_param($q, "is", $school_id, $new_year);
    mysqli_stmt_execute($q);
    $exists = mysqli_num_rows(mysqli_stmt_get_result($q)) > 0;
    mysqli_stmt_close($q);
    if ($exists) throw new Exception("Academic year $new_year already exists.");

    $plan = build_plan($conn, $school_id, $current_year, $pass_mark, $fail_action, $classes, $term_max);
    if ($plan['undecided'] > 0) throw new Exception($plan['undecided'] . ' student(s) still have no decision. Decide them first.');

    $map = [];
    foreach ($plan['classes'] as $cid => $pc) {
        $sel = trim((string) (($payload['map'][$cid] ?? '')));
        if ($sel === '') $sel = default_destination($classes[$cid], $classes);
        if ($sel !== 'final' && (!ctype_digit($sel) || !isset($classes[(int) $sel]) || (int) $sel === $cid)) $sel = '';
        $needs = $pc['counts']['progress'] + $pc['counts']['second_sitting'];
        if ($needs > 0 && $sel === '') throw new Exception('Choose a destination class for ' . $classes[$cid]['class_name'] . '.');
        $map[$cid] = $sel;
    }

    $in_tx = false;
    try {
        mysqli_begin_transaction($conn);
        $in_tx = true;

        $ins = mysqli_prepare($conn, "
            INSERT INTO student_promotions (school_id, student_id, academic_year, from_class_id, to_class_id, outcome, annual_pct, new_academic_year)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE to_class_id = VALUES(to_class_id), outcome = VALUES(outcome), annual_pct = VALUES(annual_pct),
                                    new_academic_year = VALUES(new_academic_year), resolved_outcome = NULL, resolved_at = NULL");
        $stay = mysqli_prepare($conn, "UPDATE students SET academic_year = ? WHERE id = ? AND school_id = ?");

        $c = ['promoted' => 0, 'completed' => 0, 'repeated' => 0, 'second_sitting' => 0, 'suspended' => 0];
        $announcement_count = 0;

        foreach ($plan['classes'] as $cid => $pc) {
            $dest = $map[$cid];
            $to   = ($dest === '' || $dest === 'final') ? null : (int) $dest;

            foreach ($pc['students'] as $s) {
                $sid = $s['id'];
                $pct = $s['pct'] !== null ? round($s['pct'], 2) : null;
                $dec = $s['decision'];

                if ($dec === 'progress' && $dest === 'final') {
                    complete_student($conn, $school_id, $sid, $current_year);
                    $outcome = 'completed'; $to_row = null;
                } elseif ($dec === 'progress') {
                    move_student($conn, $school_id, $sid, $classes[$to], $new_year);
                    $outcome = 'promoted'; $to_row = $to;
                } elseif ($dec === 'second_sitting') {
                    mysqli_stmt_bind_param($stay, "sii", $new_year, $sid, $school_id);
                    mysqli_stmt_execute($stay);
                    $outcome = 'second_sitting'; $to_row = $to;
                } elseif ($dec === 'suspended') {
                    mysqli_stmt_bind_param($stay, "sii", $new_year, $sid, $school_id);
                    mysqli_stmt_execute($stay);
                    $outcome = 'suspended'; $to_row = null;
                } else {
                    mysqli_stmt_bind_param($stay, "sii", $new_year, $sid, $school_id);
                    mysqli_stmt_execute($stay);
                    $outcome = 'repeated'; $to_row = null;
                }
                $c[$outcome]++;

                mysqli_stmt_bind_param($ins, "iisiisds", $school_id, $sid, $current_year, $cid, $to_row, $outcome, $pct, $new_year);
                mysqli_stmt_execute($ins);

                $student_name = trim(($s['name'] ?? trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''))));
                $parent_name  = $s['parent_name'] ?? resolve_student_parent_name($s);
                $from_name    = $classes[$cid]['class_name'] ?? 'your current class';
                $to_name      = ($outcome === 'promoted' && $to_row !== null) ? ($classes[$to_row]['class_name'] ?? 'the next class') : null;
                $announcement_title = 'Academic Year Result - ' . $current_year;
                $announcement_body  = result_announcement_text($student_name, $current_year, $new_year, $outcome, $from_name, $to_name, $pct);
                $parent_body        = parent_result_announcement_text($parent_name, $student_name, $current_year, $new_year, $outcome, $from_name, $to_name, $pct);
                send_student_result_announcement($conn, $school_id, $school_name, $sid, $student_name, $announcement_title, $announcement_body, 'normal', $parent_name, $parent_body);
                $announcement_count++;
            }
        }

        mysqli_stmt_close($ins);
        mysqli_stmt_close($stay);

        /* The decision table is a working table for the closing screen.
           The permanent outcome is already stored in student_promotions, so
           clear the old manual/no-mark decisions when the year is finalized. */
        $q = mysqli_prepare($conn, "DELETE FROM student_decisions WHERE school_id = ? AND academic_year = ?");
        mysqli_stmt_bind_param($q, "is", $school_id, $current_year);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "UPDATE academic_years SET status = 'closed', closed_at = NOW(), closed_by = ? WHERE school_id = ? AND year_name = ?");
        mysqli_stmt_bind_param($q, "sis", $school_admin, $school_id, $current_year);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "INSERT INTO academic_years (school_id, year_name, status) VALUES (?, ?, 'open')");
        mysqli_stmt_bind_param($q, "is", $school_id, $new_year);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "UPDATE classes SET academic_year = ? WHERE school_id = ?");
        mysqli_stmt_bind_param($q, "si", $new_year, $school_id);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $key = 'current_academic_year';
        $q = mysqli_prepare($conn, "INSERT INTO school_settings (school_id, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        mysqli_stmt_bind_param($q, "iss", $school_id, $key, $new_year);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        mysqli_commit($conn);
        $in_tx = false;

        return "Academic year $current_year is closed and $new_year has started. Promoted: {$c['promoted']} · Finalists: {$c['completed']} · Repeating: {$c['repeated']} · Second sitting: {$c['second_sitting']} · Suspended: {$c['suspended']} · Student & parent result announcements sent: {$announcement_count}.";
    } catch (Throwable $e) {
        if ($in_tx) { try { mysqli_rollback($conn); } catch (Throwable $x) {} }
        throw $e;
    }
}

function perform_delete_current_year($conn, $school_id, $current_year) {
    $previous = previous_closed_year($conn, $school_id, $current_year);
    if (!$previous) throw new Exception('There is no previous closed academic year to restore.');

    $q = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM marks WHERE school_id = ? AND academic_year = ?");
    mysqli_stmt_bind_param($q, "is", $school_id, $current_year);
    mysqli_stmt_execute($q);
    $marks_count = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($q))['c'] ?? 0);
    mysqli_stmt_close($q);
    if ($marks_count > 0) {
        throw new Exception("The current academic year cannot be deleted because it already contains {$marks_count} mark record(s).");
    }

    /* Only rollback students that were moved by the year-closing operation. */
    $rows = [];
    $q = mysqli_prepare($conn, "SELECT id, student_id, from_class_id FROM student_promotions WHERE school_id = ? AND academic_year = ? AND new_academic_year = ? ORDER BY id");
    mysqli_stmt_bind_param($q, "iss", $school_id, $previous, $current_year);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($r)) $rows[] = $row;
    mysqli_stmt_close($q);

    if (!$rows) throw new Exception("No promotion history was found for $current_year, so it cannot be safely rolled back.");

    $in_tx = false;
    try {
        mysqli_begin_transaction($conn);
        $in_tx = true;

        foreach ($rows as $row) {
            restore_student_from_promotion($conn, $school_id, (int) $row['student_id'], (int) $row['from_class_id'], $previous);
        }

        $q = mysqli_prepare($conn, "DELETE FROM student_decisions WHERE school_id = ? AND academic_year = ?");
        mysqli_stmt_bind_param($q, "is", $school_id, $current_year);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "DELETE FROM student_promotions WHERE school_id = ? AND academic_year = ? AND new_academic_year = ?");
        mysqli_stmt_bind_param($q, "iss", $school_id, $previous, $current_year);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "UPDATE classes SET academic_year = ? WHERE school_id = ?");
        mysqli_stmt_bind_param($q, "si", $previous, $school_id);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "UPDATE academic_years SET status = 'open', closed_at = NULL, closed_by = NULL WHERE school_id = ? AND year_name = ?");
        mysqli_stmt_bind_param($q, "is", $school_id, $previous);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        $q = mysqli_prepare($conn, "DELETE FROM academic_years WHERE school_id = ? AND year_name = ? AND status = 'open'");
        mysqli_stmt_bind_param($q, "is", $school_id, $current_year);
        mysqli_stmt_execute($q);
        if (mysqli_stmt_affected_rows($q) !== 1) throw new Exception("The current academic year could not be deleted.");
        mysqli_stmt_close($q);

        $key = 'current_academic_year';
        $q = mysqli_prepare($conn, "INSERT INTO school_settings (school_id, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        mysqli_stmt_bind_param($q, "iss", $school_id, $key, $previous);
        mysqli_stmt_execute($q);
        mysqli_stmt_close($q);

        mysqli_commit($conn);
        $in_tx = false;
        return "Academic year $current_year was deleted. The school returned to $previous and affected students were restored to their previous classes.";
    } catch (Throwable $e) {
        if ($in_tx) { try { mysqli_rollback($conn); } catch (Throwable $x) {} }
        throw $e;
    }
}

function consume_year_security_otp($code) {
    if (!security_pending()) throw new Exception('No security verification is waiting.');
    $p = $_SESSION['ay_security_pending'];

    if (($p['otp_expires'] ?? 0) < time()) {
        unset($_SESSION['ay_security_pending']);
        throw new Exception('The security code has expired. Please request a new code.');
    }

    if (($p['otp_attempts'] ?? 0) >= 5) {
        unset($_SESSION['ay_security_pending']);
        throw new Exception('Too many incorrect security-code attempts. Please request a new code.');
    }

    $_SESSION['ay_security_pending']['otp_attempts']++;
    if (!password_verify(trim((string) $code), (string) ($p['otp_hash'] ?? ''))) {
        throw new Exception('Incorrect security code.');
    }

    unset($_SESSION['ay_security_pending']);
    return $p;
}


/*
|--------------------------------------------------------------------------
| CONSTANTS
|--------------------------------------------------------------------------
| Last class of every academic level — finalists leave the school.
| (Nursery 3, Primary 6, Senior 3, Senior 6)
*/
const FINAL_STAGE = ['Nursery' => 3, 'Primary' => 6, 'O_Level' => 3, 'A_Level' => 6];
const LEVEL_ORDER = ['Nursery' => 1, 'Primary' => 2, 'O_Level' => 3, 'A_Level' => 4];
const SECOND_SITTING_TERM = 4;     // second-sitting marks are stored in `marks` with term = 4

$level_labels = ['Nursery' => 'Nursery', 'Primary' => 'Primary', 'O_Level' => "Ordinary Level", 'A_Level' => "Advanced Level"];
$dec_labels = [
    'progress'       => 'Progress',
    'second_sitting' => '2nd Sitting',
    'repeat'         => 'Repeat',
    'suspended'      => 'Suspended',
];
$fail_options = ['repeat', 'suspended', 'second_sitting'];

/*
|--------------------------------------------------------------------------
| TABLES / COLUMNS (auto-create)
|--------------------------------------------------------------------------
*/
function ensure_column($conn, $table, $column, $definition) {
    try {
        $check = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
        if ($check && mysqli_num_rows($check) === 0) {
            mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    } catch (mysqli_sql_exception $e) {}
}

try {
    mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS academic_years (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        year_name VARCHAR(20) NOT NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'open',
        started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        closed_at DATETIME DEFAULT NULL,
        closed_by VARCHAR(150) DEFAULT NULL,
        UNIQUE KEY uq_ay (school_id, year_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS student_promotions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        student_id INT NOT NULL,
        academic_year VARCHAR(20) NOT NULL,
        from_class_id INT DEFAULT NULL,
        to_class_id INT DEFAULT NULL,
        outcome VARCHAR(20) NOT NULL,
        annual_pct DECIMAL(5,2) DEFAULT NULL,
        second_pct DECIMAL(5,2) DEFAULT NULL,
        resolved_outcome VARCHAR(20) DEFAULT NULL,
        resolved_at DATETIME DEFAULT NULL,
        new_academic_year VARCHAR(20) DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_promo (school_id, student_id, academic_year),
        KEY idx_promo_year (school_id, academic_year)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS school_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        setting_key VARCHAR(50) NOT NULL,
        setting_value VARCHAR(255) DEFAULT NULL,
        UNIQUE KEY uq_setting (school_id, setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (mysqli_sql_exception $e) {}

ensure_column($conn, 'students', 'completed_year', "VARCHAR(20) DEFAULT NULL");
ensure_column($conn, 'subject_classes', 'max_ast',       "DECIMAL(6,2) DEFAULT NULL AFTER max_marks");
ensure_column($conn, 'subject_classes', 'max_cat',       "DECIMAL(6,2) DEFAULT NULL AFTER max_ast");
ensure_column($conn, 'subject_classes', 'max_fat',       "DECIMAL(6,2) DEFAULT NULL AFTER max_cat");
ensure_column($conn, 'subject_classes', 'max_practical', "DECIMAL(6,2) DEFAULT NULL AFTER max_fat");

/*
|--------------------------------------------------------------------------
| SETTINGS
|--------------------------------------------------------------------------
*/
$current_year = date('Y') . '-' . (date('Y') + 1);
$pass_mark    = 50.0;
$fail_action  = 'repeat';

try {
    $r = mysqli_query($conn, "SELECT min_mark FROM report_decisions WHERE school_id = $school_id AND decision_text LIKE 'Promot%' ORDER BY id ASC LIMIT 1");
    if ($r && ($row = mysqli_fetch_assoc($r))) $pass_mark = (float) $row['min_mark'];
} catch (mysqli_sql_exception $e) {}

$stmt = mysqli_prepare($conn, "SELECT setting_key, setting_value FROM school_settings WHERE school_id = ?");
mysqli_stmt_bind_param($stmt, "i", $school_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    if ($row['setting_key'] === 'current_academic_year') $current_year = $row['setting_value'];
    if ($row['setting_key'] === 'promotion_pass_mark')   $pass_mark    = (float) $row['setting_value'];
    if ($row['setting_key'] === 'fail_action' && in_array($row['setting_value'], $fail_options, true)) $fail_action = $row['setting_value'];
}
mysqli_stmt_close($stmt);

/* Make sure the current year exists in academic_years */
$stmt = mysqli_prepare($conn, "INSERT IGNORE INTO academic_years (school_id, year_name, status) VALUES (?, ?, 'open')");
mysqli_stmt_bind_param($stmt, "is", $school_id, $current_year);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$year_status = 'open';
$stmt = mysqli_prepare($conn, "SELECT status FROM academic_years WHERE school_id = ? AND year_name = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "is", $school_id, $current_year);
mysqli_stmt_execute($stmt);
$yr = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if ($yr) $year_status = $yr['status'];
mysqli_stmt_close($stmt);

/*
|--------------------------------------------------------------------------
| CLASS HELPERS
|--------------------------------------------------------------------------
*/
function load_classes($conn, $school_id) {
    $out = [];
    $q = mysqli_prepare($conn, "SELECT id, class_name, level, section, year_of_study FROM classes WHERE school_id = ? AND status = 'active'");
    mysqli_stmt_bind_param($q, "i", $school_id);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($r)) $out[(int) $row['id']] = $row;
    mysqli_stmt_close($q);
    return $out;
}
function stage_of(array $c) {
    foreach (['year_of_study', 'class_name'] as $k) {
        if (!empty($c[$k]) && preg_match('/(\d+)/', $c[$k], $m)) return (int) $m[1];
    }
    return 0;
}
function is_finalist_class(array $c) {
    $st = stage_of($c);
    return $st > 0 && isset(FINAL_STAGE[$c['level']]) && $st >= FINAL_STAGE[$c['level']];
}
/* Returns 'final', a class id (string) or '' when no destination can be found */
function default_destination(array $c, array $classes) {
    if (is_finalist_class($c)) return 'final';
    $st = stage_of($c);
    if ($st <= 0) return '';
    $src_sec = trim((string) $c['section']);
    $best = null;
    foreach ($classes as $x) {
        if ($x['level'] !== $c['level'] || stage_of($x) !== $st + 1) continue;
        $x_sec = trim((string) $x['section']);
        if ($src_sec !== '' && $src_sec === $x_sec) $score = 2;
        elseif ($x_sec === '')                     $score = 1;
        else                                       $score = 0;
        if ($src_sec !== '' && $score === 0) continue;
        if ($best === null || $score > $best[0] || ($score === $best[0] && $x['id'] < $best[1])) {
            $best = [$score, (int) $x['id']];
        }
    }
    return $best ? (string) $best[1] : '';
}
function sort_class_ids(array $classes) {
    $ids = array_keys($classes);
    usort($ids, function ($a, $b) use ($classes) {
        $la = LEVEL_ORDER[$classes[$a]['level']] ?? 9;
        $lb = LEVEL_ORDER[$classes[$b]['level']] ?? 9;
        if ($la !== $lb) return $la <=> $lb;
        $sa = stage_of($classes[$a]); $sb = stage_of($classes[$b]);
        if ($sa !== $sb) return $sa <=> $sb;
        return strcasecmp($classes[$a]['class_name'], $classes[$b]['class_name']);
    });
    return $ids;
}

/* Maximum marks of ONE term per class — same logic as the report card */
function load_term_max($conn, $school_id) {
    $out = [];
    $q = mysqli_prepare($conn, "
        SELECT sc.class_id,
               COALESCE(NULLIF(sc.max_marks,0), NULLIF(s.max_marks,0), 100) AS mx,
               sc.max_ast, sc.max_cat, sc.max_fat, sc.max_practical
        FROM subject_classes sc
        JOIN subjects s ON s.id = sc.subject_id
        WHERE sc.school_id = ?");
    mysqli_stmt_bind_param($q, "i", $school_id);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($r)) {
        $has = false;
        foreach (['max_ast', 'max_cat', 'max_fat', 'max_practical'] as $k) {
            if ($row[$k] !== null && $row[$k] !== '') $has = true;
        }
        $tot = $has
            ? (float) $row['max_ast'] + (float) $row['max_cat'] + (float) $row['max_fat'] + (float) $row['max_practical']
            : (float) $row['mx'];
        $cid = (int) $row['class_id'];
        $out[$cid] = ($out[$cid] ?? 0) + $tot;
    }
    mysqli_stmt_close($q);
    return $out;
}

/*
|--------------------------------------------------------------------------
| PLAN: decision for every student of the year being closed
|--------------------------------------------------------------------------
*/
function build_plan($conn, $school_id, $year, $pass, $fail, array $classes, array $term_max) {
    $legacy = ['promote' => 'progress', 'repeated' => 'repeat'];
    $valid  = ['progress', 'second_sitting', 'repeat', 'suspended'];

    $saved = [];
    $q = mysqli_prepare($conn, "SELECT student_id, decision FROM student_decisions WHERE school_id = ? AND academic_year = ?");
    mysqli_stmt_bind_param($q, "is", $school_id, $year);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($r)) {
        $d = $legacy[$row['decision']] ?? $row['decision'];
        if (in_array($d, $valid, true)) $saved[(int) $row['student_id']] = $d;
    }
    mysqli_stmt_close($q);

    /* students still waiting for an earlier second sitting are not processed again */
    $held = [];
    $r = mysqli_query($conn, "SELECT student_id FROM student_promotions WHERE school_id = " . (int) $school_id . " AND outcome = 'second_sitting' AND resolved_at IS NULL");
    while ($row = mysqli_fetch_assoc($r)) $held[(int) $row['student_id']] = true;

    $tot = [];
    $q = mysqli_prepare($conn, "
        SELECT class_id, student_id, term,
               SUM(COALESCE(ast,0)+COALESCE(cat,0)+COALESCE(fat,0)+COALESCE(practical,0)) AS t
        FROM marks
        WHERE school_id = ? AND academic_year = ? AND term IN (1,2,3)
        GROUP BY class_id, student_id, term");
    mysqli_stmt_bind_param($q, "is", $school_id, $year);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($r)) {
        $tot[(int) $row['class_id']][(int) $row['student_id']][(int) $row['term']] = (float) $row['t'];
    }
    mysqli_stmt_close($q);

    $plan = ['classes' => [], 'undecided' => 0, 'held' => 0, 'total' => 0];
    $q = mysqli_prepare($conn, "
        SELECT id, first_name, last_name, student_code, class_id,
               parent_name, father_name, mother_name, guardian_name
        FROM students
        WHERE school_id = ? AND class_id IS NOT NULL
          AND COALESCE(is_transferred,0) = 0 AND completed_year IS NULL
        ORDER BY first_name, last_name");
    mysqli_stmt_bind_param($q, "i", $school_id);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($s = mysqli_fetch_assoc($r)) {
        $cid = (int) $s['class_id'];
        $sid = (int) $s['id'];
        if (!isset($classes[$cid])) continue;
        if (isset($held[$sid])) { $plan['held']++; continue; }

        if (!isset($plan['classes'][$cid])) {
            $plan['classes'][$cid] = [
                'students' => [],
                'counts'   => ['students' => 0, 'progress' => 0, 'second_sitting' => 0, 'repeat' => 0, 'suspended' => 0, 'undecided' => 0],
            ];
        }

        $sum = 0.0; $n = 0;
        foreach (($tot[$cid][$sid] ?? []) as $t => $v) {
            if ($v > 0) { $sum += $v; $n++; }
        }
        $tmax = $term_max[$cid] ?? 0;
        $pct  = ($n > 0 && $tmax > 0) ? ($sum / ($tmax * 3)) * 100 : null;
        $auto = $n > 0 ? ((($pct ?? 0) >= $pass) ? 'progress' : $fail) : '';
        $dec  = $saved[$sid] ?? $auto;

        $plan['classes'][$cid]['students'][] = [
            'id'          => $sid,
            'name'        => trim($s['first_name'] . ' ' . $s['last_name']),
            'code'        => $s['student_code'] ?: 'N/A',
            'parent_name' => resolve_student_parent_name($s),
            'pct'         => $pct,
            'n_terms'     => $n,
            'decision'    => $dec,
            'manual'      => isset($saved[$sid]),
        ];
        $plan['classes'][$cid]['counts']['students']++;
        $plan['total']++;
        if ($dec === '') { $plan['classes'][$cid]['counts']['undecided']++; $plan['undecided']++; }
        else $plan['classes'][$cid]['counts'][$dec]++;
    }
    mysqli_stmt_close($q);
    return $plan;
}

function move_student($conn, $school_id, $student_id, array $target, $new_year) {
    $yos = trim((string) ($target['year_of_study'] ?? '')) !== '' ? $target['year_of_study'] : $target['class_name'];
    $cid = (int) $target['id'];
    $lvl = $target['level'];
    $q = mysqli_prepare($conn, "UPDATE students SET class_id = ?, academic_year = ?, year_of_study = ?, academic_level = ?, level = ? WHERE id = ? AND school_id = ?");
    mysqli_stmt_bind_param($q, "issssii", $cid, $new_year, $yos, $lvl, $lvl, $student_id, $school_id);
    mysqli_stmt_execute($q);
    mysqli_stmt_close($q);
}
function complete_student($conn, $school_id, $student_id, $year) {
    $q = mysqli_prepare($conn, "UPDATE students SET class_id = NULL, completed_year = ? WHERE id = ? AND school_id = ?");
    mysqli_stmt_bind_param($q, "sii", $year, $student_id, $school_id);
    mysqli_stmt_execute($q);
    mysqli_stmt_close($q);
}

/* Pending second-sitting students + their second-sitting percentage */
function load_pending($conn, $school_id, array $term_max) {
    $rows = [];
    $q = mysqli_prepare($conn, "
        SELECT p.id, p.student_id, p.academic_year, p.from_class_id, p.to_class_id, p.annual_pct,
               st.first_name, st.last_name, st.student_code,
               st.parent_name, st.father_name, st.mother_name, st.guardian_name
        FROM student_promotions p
        JOIN students st ON st.id = p.student_id
        WHERE p.school_id = ? AND p.outcome = 'second_sitting' AND p.resolved_at IS NULL
        ORDER BY p.academic_year DESC, st.first_name, st.last_name");
    mysqli_stmt_bind_param($q, "i", $school_id);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($r)) $rows[] = $row;
    mysqli_stmt_close($q);
    if (!$rows) return [];

    $m2 = [];
    $term = SECOND_SITTING_TERM;
    $q = mysqli_prepare($conn, "
        SELECT student_id, class_id, academic_year,
               SUM(COALESCE(ast,0)+COALESCE(cat,0)+COALESCE(fat,0)+COALESCE(practical,0)) AS t,
               COUNT(*) AS c
        FROM marks WHERE school_id = ? AND term = ?
        GROUP BY student_id, class_id, academic_year");
    mysqli_stmt_bind_param($q, "ii", $school_id, $term);
    mysqli_stmt_execute($q);
    $r = mysqli_stmt_get_result($q);
    while ($row = mysqli_fetch_assoc($r)) {
        $m2[$row['student_id'] . '|' . $row['class_id'] . '|' . $row['academic_year']] = (float) $row['t'];
    }
    mysqli_stmt_close($q);

    foreach ($rows as &$p) {
        $key  = $p['student_id'] . '|' . $p['from_class_id'] . '|' . $p['academic_year'];
        $tmax = $term_max[(int) $p['from_class_id']] ?? 0;
        $p['second_pct'] = (isset($m2[$key]) && $m2[$key] > 0 && $tmax > 0) ? ($m2[$key] / $tmax) * 100 : null;
    }
    unset($p);
    return $rows;
}

$classes  = load_classes($conn, $school_id);
$term_max = load_term_max($conn, $school_id);

/*
|--------------------------------------------------------------------------
| POST HANDLERS
|--------------------------------------------------------------------------
*/
$action = $_POST['action'] ?? '';

/* --- AJAX: save one student's decision (current year only) --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save_decision') {
    header('Content-Type: application/json');
    if (!csrf_ok() || $year_status !== 'open') { http_response_code(403); echo json_encode(['ok' => false]); exit; }
    $sid = (int) ($_POST['student_id'] ?? 0);
    $dec = trim($_POST['decision'] ?? '');
    if ($sid <= 0 || ($dec !== '' && !isset($dec_labels[$dec]))) { echo json_encode(['ok' => false]); exit; }

    $chk = mysqli_prepare($conn, "SELECT id FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    mysqli_stmt_bind_param($chk, "ii", $sid, $school_id);
    mysqli_stmt_execute($chk);
    $own = mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0;
    mysqli_stmt_close($chk);
    if (!$own) { echo json_encode(['ok' => false]); exit; }

    if ($dec === '') {
        $q = mysqli_prepare($conn, "DELETE FROM student_decisions WHERE school_id = ? AND student_id = ? AND academic_year = ?");
        mysqli_stmt_bind_param($q, "iis", $school_id, $sid, $current_year);
    } else {
        $q = mysqli_prepare($conn, "INSERT INTO student_decisions (school_id, student_id, academic_year, decision) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE decision = VALUES(decision)");
        mysqli_stmt_bind_param($q, "iiss", $school_id, $sid, $current_year, $dec);
    }
    $ok = mysqli_stmt_execute($q);
    mysqli_stmt_close($q);
    echo json_encode(['ok' => (bool) $ok]);
    exit;
}

/* --- Set every undecided student to one decision --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'bulk_undecided') {
    try {
        if (!csrf_ok()) throw new Exception('Session expired. Please reload and try again.');
        if ($year_status !== 'open') throw new Exception('This academic year is already closed.');
        $dec = trim($_POST['decision'] ?? '');
        if (!isset($dec_labels[$dec])) throw new Exception('Choose a valid decision.');
        $plan = build_plan($conn, $school_id, $current_year, $pass_mark, $fail_action, $classes, $term_max);
        $q = mysqli_prepare($conn, "INSERT INTO student_decisions (school_id, student_id, academic_year, decision) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE decision = VALUES(decision)");
        $n = 0;
        foreach ($plan['classes'] as $pc) foreach ($pc['students'] as $s) {
            if ($s['decision'] !== '') continue;
            $sid = $s['id'];
            mysqli_stmt_bind_param($q, "iiss", $school_id, $sid, $current_year, $dec);
            mysqli_stmt_execute($q);
            $n++;
        }
        mysqli_stmt_close($q);
        flash('success', "$n undecided student(s) set to “{$dec_labels[$dec]}”.");
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    go_back();
}

/* --- CLOSE THE YEAR + START A NEW ONE --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'close_year') {
    try {
        if (!csrf_ok()) throw new Exception('Session expired. Please reload and try again.');
        if ($year_status !== 'open') throw new Exception('This academic year is already closed.');

        /* First finish the academic decision screen. Do not send the OTP until
           every student has a decision and every required class destination is selected. */
        $plan_check = build_plan($conn, $school_id, $current_year, $pass_mark, $fail_action, $classes, $term_max);
        if ($plan_check['undecided'] > 0) {
            throw new Exception($plan_check['undecided'] . ' student(s) still have no decision. Choose Progress, 2nd Sitting, Repeat or Suspended for each student before requesting the security code.');
        }

        $map_check = [];
        foreach ($plan_check['classes'] as $cid => $pc) {
            $sel = trim((string) (($_POST['map'][$cid] ?? '')));
            if ($sel === '') $sel = default_destination($classes[$cid], $classes);
            if ($sel !== 'final' && (!ctype_digit($sel) || !isset($classes[(int) $sel]) || (int) $sel === $cid)) $sel = '';
            $needs = $pc['counts']['progress'] + $pc['counts']['second_sitting'];
            if ($needs > 0 && $sel === '') {
                throw new Exception('Choose a destination class for ' . $classes[$cid]['class_name'] . ' before requesting the security code.');
            }
            $map_check[$cid] = $sel;
        }

        $password = (string) ($_POST['admin_password'] ?? '');
        if ($password === '') throw new Exception('Enter the administrator password before closing the academic year.');
        if (!verify_school_admin_password($conn, $school_id, $password)) {
            throw new Exception('The administrator password is incorrect.');
        }

        $payload = $_POST;
        $payload['map'] = $map_check;
        unset($payload['admin_password']);

        start_year_security('close_year', $payload, $school_id, 'close the academic year');
        flash('success', 'Password accepted. A 6-digit security code has been sent to the administrator email.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    go_back();
}

/* --- DELETE CURRENT NEW YEAR + RESTORE PREVIOUS YEAR --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete_current_year') {
    try {
        if (!csrf_ok()) throw new Exception('Session expired. Please reload and try again.');
        if ($year_status !== 'open') throw new Exception('Only the current open academic year can be rolled back.');

        $previous = previous_closed_year($conn, $school_id, $current_year);
        if (!$previous) throw new Exception('There is no previous closed academic year to restore.');

        $password = (string) ($_POST['admin_password'] ?? '');
        if ($password === '') throw new Exception('Enter the administrator password before deleting the current academic year.');
        if (!verify_school_admin_password($conn, $school_id, $password)) {
            throw new Exception('The administrator password is incorrect.');
        }

        start_year_security('delete_current_year', [
            'current_year' => $current_year,
            'previous_year' => $previous
        ], $school_id, 'delete the current academic year and restore the previous one');

        flash('success', 'Password accepted. A 6-digit security code has been sent to the administrator email.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    go_back();
}

/* --- VERIFY SECURITY OTP --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'verify_year_security') {
    $in_tx = false;
    try {
        if (!csrf_ok()) throw new Exception('Session expired. Please reload and try again.');
        if (!empty($_POST['cancel_otp'])) {
            unset($_SESSION['ay_security_pending']);
            flash('success', 'Security verification cancelled.');
            go_back();
        }

        $pending_security = consume_year_security_otp($_POST['otp'] ?? '');
        if ((int) ($pending_security['school_id'] ?? 0) !== $school_id) {
            throw new Exception('Security verification does not belong to this school.');
        }

        $security_action = $pending_security['action'] ?? '';
        if ($security_action === 'close_year') {
            $message = perform_close_year(
                $conn, $school_id, $school_name, $school_admin, $current_year, $year_status,
                $pass_mark, $fail_action, $classes, $term_max,
                (array) ($pending_security['payload'] ?? [])
            );
            flash('success', $message);
        } elseif ($security_action === 'delete_current_year') {
            $message = perform_delete_current_year($conn, $school_id, $current_year);
            flash('success', $message);
        } else {
            throw new Exception('Invalid security operation.');
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    go_back();
}

/* --- SECOND SITTING: resolve one student --- */
function resolve_second_student($conn, $school_id, $school_name, array $p, $choice, $current_year, array $classes, $second_pct) {
    if ($choice === 'promote') {
        if ($p['to_class_id'] === null) {
            complete_student($conn, $school_id, (int) $p['student_id'], $p['academic_year']);
            $res = 'completed';
        } else {
            $to = (int) $p['to_class_id'];
            if (!isset($classes[$to])) throw new Exception('Destination class no longer exists for ' . trim($p['first_name'] . ' ' . $p['last_name']) . '.');
            move_student($conn, $school_id, (int) $p['student_id'], $classes[$to], $current_year);
            $res = 'promoted';
        }
    } else {
        $res = 'repeated';
    }
    $pid = (int) $p['id'];
    $q = mysqli_prepare($conn, "UPDATE student_promotions SET resolved_outcome = ?, resolved_at = NOW(), second_pct = ? WHERE id = ? AND school_id = ?");
    $sp = $second_pct !== null ? round($second_pct, 2) : null;
    mysqli_stmt_bind_param($q, "sdii", $res, $sp, $pid, $school_id);
    mysqli_stmt_execute($q);
    mysqli_stmt_close($q);

    /* A second-sitting decision is a new result event. Notify both the student
       and parent privately when it is resolved. */
    $student_name = trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''));
    $parent_name  = resolve_student_parent_name($p);
    $from_name = $classes[(int) $p['from_class_id']]['class_name'] ?? 'your previous class';
    $to_name = ($res === 'promoted' && $p['to_class_id'] !== null)
        ? ($classes[(int) $p['to_class_id']]['class_name'] ?? 'the next class')
        : null;
    $title = 'Second Sitting Result - ' . $p['academic_year'];
    if ($res === 'completed') {
        $body   = "Dear {$student_name},\n\nYour second-sitting result for {$p['academic_year']} has been resolved. Your final decision is: FINALIST. You have completed {$from_name}.\n\nPlease check the student portal for further information.\n\n— School Administration";
        $p_body = "Dear {$parent_name},\n\nThe second-sitting result for {$student_name} ({$p['academic_year']}) has been resolved. Final decision: FINALIST ({$from_name} completed).\n\n— School Administration";
    } elseif ($res === 'promoted') {
        $body   = "Dear {$student_name},\n\nYour second-sitting result for {$p['academic_year']} has been resolved. Your final decision is: PROGRESS. You have been promoted from {$from_name} to {$to_name} for the current academic year {$current_year}.\n\nPlease check the student portal for further information.\n\n— School Administration";
        $p_body = "Dear {$parent_name},\n\nThe second-sitting result for {$student_name} ({$p['academic_year']}) has been resolved. Final decision: PROGRESS — promoted from {$from_name} to {$to_name} for {$current_year}.\n\n— School Administration";
    } else {
        $body   = "Dear {$student_name},\n\nYour second-sitting result for {$p['academic_year']} has been resolved. Your final decision is: REPEAT. You will repeat {$from_name} in the current academic year {$current_year}.\n\nPlease check the student portal for further information.\n\n— School Administration";
        $p_body = "Dear {$parent_name},\n\nThe second-sitting result for {$student_name} ({$p['academic_year']}) has been resolved. Final decision: REPEAT — {$student_name} will repeat {$from_name} in {$current_year}.\n\n— School Administration";
    }
    send_student_result_announcement($conn, $school_id, $school_name, (int) $p['student_id'], $student_name, $title, $body, 'normal', $parent_name, $p_body);

    return $res;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['resolve_second', 'apply_second_suggestions'], true)) {
    $in_tx = false;
    try {
        if (!csrf_ok()) throw new Exception('Session expired. Please reload and try again.');
        ensure_result_announcement_tables($conn);
        $pending = load_pending($conn, $school_id, $term_max);
        mysqli_begin_transaction($conn);
        $in_tx = true;

        if ($action === 'resolve_second') {
            $pid    = (int) ($_POST['promo_id'] ?? 0);
            $choice = ($_POST['choice'] ?? '') === 'promote' ? 'promote' : 'repeat';
            $found  = null;
            foreach ($pending as $p) if ((int) $p['id'] === $pid) { $found = $p; break; }
            if (!$found) throw new Exception('Student not found in the second-sitting list.');
            resolve_second_student($conn, $school_id, $school_name, $found, $choice, $current_year, $classes, $found['second_pct']);
            $msg = trim($found['first_name'] . ' ' . $found['last_name']) . ($choice === 'promote' ? ' was promoted.' : ' will repeat the class.');
        } else {
            $n_up = 0; $n_rep = 0;
            foreach ($pending as $p) {
                if ($p['second_pct'] === null) continue;
                $choice = ($p['second_pct'] >= $pass_mark) ? 'promote' : 'repeat';
                resolve_second_student($conn, $school_id, $school_name, $p, $choice, $current_year, $classes, $p['second_pct']);
                if ($choice === 'promote') $n_up++; else $n_rep++;
            }
            $msg = "Second-sitting results applied: $n_up promoted, $n_rep repeating.";
        }
        mysqli_commit($conn);
        $in_tx = false;
        flash('success', $msg);
    } catch (Throwable $e) {
        if ($in_tx) { try { mysqli_rollback($conn); } catch (Throwable $x) {} }
        flash('error', $e->getMessage());
    }
    go_back();
}

/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
*/
if (isset($_GET['logout'])) {
    unset($_SESSION['school_id'], $_SESSION['school_name'], $_SESSION['school_admin'],
          $_SESSION['school_email'], $_SESSION['school_code'], $_SESSION['school_verified'],
          $_SESSION['ay_security_pending']);
    header("Location: school-login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| PAGE DATA
|--------------------------------------------------------------------------
*/
$flash_msg = $_SESSION['ay_flash'] ?? null;
unset($_SESSION['ay_flash']);

$students_count = 0; $teachers_count = 0; $announce_count = 0;
try {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM students WHERE school_id = $school_id");
    if ($r && ($row = mysqli_fetch_assoc($r))) $students_count = (int) $row['c'];
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM teachers WHERE school_id = $school_id");
    if ($r && ($row = mysqli_fetch_assoc($r))) $teachers_count = (int) $row['c'];
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM announcements WHERE school_id = $school_id");
    if ($r && ($row = mysqli_fetch_assoc($r))) $announce_count = (int) $row['c'];
} catch (mysqli_sql_exception $e) {}

$plan    = build_plan($conn, $school_id, $current_year, $pass_mark, $fail_action, $classes, $term_max);
$pending = load_pending($conn, $school_id, $term_max);
$ordered = array_values(array_filter(sort_class_ids($classes), fn($id) => isset($plan['classes'][$id])));

$tot_progress = $tot_second = $tot_repeat = $tot_susp = $tot_final = 0;
$unresolved_classes = [];
$map_default = [];
foreach ($ordered as $cid) {
    $cn = $plan['classes'][$cid]['counts'];
    $map_default[$cid] = default_destination($classes[$cid], $classes);
    $tot_progress += $cn['progress'];
    $tot_second   += $cn['second_sitting'];
    $tot_repeat   += $cn['repeat'];
    $tot_susp     += $cn['suspended'];
    if ($map_default[$cid] === 'final') $tot_final += $cn['progress'];
    if ($map_default[$cid] === '' && ($cn['progress'] + $cn['second_sitting']) > 0) $unresolved_classes[] = $cid;
}

$undecided_list = [];
foreach ($ordered as $cid) {
    foreach ($plan['classes'][$cid]['students'] as $s) {
        if ($s['decision'] === '') { $s['class_id'] = $cid; $undecided_list[] = $s; }
    }
}
$undecided_shown = $undecided_list;

/* History */
$history = [];
$r = mysqli_query($conn, "SELECT year_name, status, started_at, closed_at, closed_by FROM academic_years WHERE school_id = $school_id ORDER BY year_name DESC");
while ($row = mysqli_fetch_assoc($r)) $history[] = $row;
$hist_counts = [];
$r = mysqli_query($conn, "SELECT academic_year, outcome, (resolved_at IS NULL) AS is_pending, COUNT(*) AS c FROM student_promotions WHERE school_id = $school_id GROUP BY academic_year, outcome, (resolved_at IS NULL)");
while ($row = mysqli_fetch_assoc($r)) {
    $key = ($row['outcome'] === 'second_sitting' && (int) $row['is_pending'] === 1) ? 'pending' : $row['outcome'];
    $hist_counts[$row['academic_year']][$key] = ($hist_counts[$row['academic_year']][$key] ?? 0) + (int) $row['c'];
}

$latest_closed_year = null;
$latest_closed_counts = [];
foreach ($history as $hy) {
    if ($hy['status'] === 'closed') {
        $latest_closed_year = $hy['year_name'];
        $latest_closed_counts = $hist_counts[$hy['year_name']] ?? [];
        break;
    }
}

$next_default = '';
if (preg_match('/^(\d{4})-(\d{4})$/', $current_year, $m)) $next_default = ((int) $m[1] + 1) . '-' . ((int) $m[2] + 1);

$any_second_marks = false;
foreach ($pending as $p) if ($p['second_pct'] !== null) $any_second_marks = true;
$can_close = ($year_status === 'open');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Year | Educ Bridge</title>
    <link rel="icon" type="image/png" href="logo.png">
    <script>
        (function () {
            try { document.documentElement.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light'); } catch (e) {}
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary:#2563eb; --primary-dark:#1d4ed8; --primary-light:#dbeafe;
            --success:#10b981; --success-light:rgba(16,185,129,.12);
            --danger:#ef4444;  --danger-light:rgba(239,68,68,.12);
            --warning:#f59e0b; --warning-light:rgba(245,158,11,.14);
            --bg-body:#ffffff; --bg-card:#ffffff; --bg-alt:#f8fafc;
            --text-primary:#0f172a; --text-secondary:#475569; --text-muted:#64748b;
            --border-color:#e2e8f0;
            --shadow-sm:0 1px 3px rgba(15,23,42,.06); --shadow-md:0 4px 16px rgba(15,23,42,.07);
            --transition:all .28s cubic-bezier(.4,0,.2,1);
            --sb-w:272px; --sb-w-collapsed:84px;
        }
        [data-theme="dark"] {
            --primary:#3b82f6; --primary-dark:#2563eb; --primary-light:#1e3a5f;
            --success:#34d399; --success-light:rgba(16,185,129,.15);
            --danger:#f87171;  --danger-light:rgba(239,68,68,.15);
            --warning:#fbbf24; --warning-light:rgba(245,158,11,.18);
            --bg-body:#0b1120; --bg-card:#1e293b; --bg-alt:#16202f;
            --text-primary:#f1f5f9; --text-secondary:#cbd5e1; --text-muted:#94a3b8;
            --border-color:#334155;
        }
        *,*::before,*::after { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',system-ui,sans-serif; background:var(--bg-body); color:var(--text-primary); transition:background .4s,color .4s; overflow-x:hidden; -webkit-font-smoothing:antialiased; }
        .layout { display:flex; min-height:100vh; }

        /* SIDEBAR */
        .sidebar { width:var(--sb-w); position:fixed; top:0; left:0; height:100vh; display:flex; flex-direction:column; z-index:120;
            background: radial-gradient(900px 400px at -20% 0%, rgba(37,99,235,.30), transparent 60%), linear-gradient(180deg,#0b1324 0%, #101c33 45%, #0b1324 100%);
            border-right:1px solid rgba(148,163,184,.14); box-shadow:4px 0 30px rgba(2,6,23,.28);
            transition:width .28s cubic-bezier(.4,0,.2,1), transform .3s ease, background .4s; color:#cbd5e1; overflow:hidden; }
        .sidebar-header { display:flex; align-items:center; gap:12px; padding:20px 20px 18px; border-bottom:1px solid rgba(148,163,184,.14); flex-shrink:0; }
        .sidebar-logo { width:44px; height:44px; flex-shrink:0; border-radius:14px; background:linear-gradient(135deg,#2563eb,#7c3aed); display:flex; align-items:center; justify-content:center; box-shadow:0 8px 22px rgba(37,99,235,.42); overflow:hidden; }
        .sidebar-logo img { width:100%; height:100%; object-fit:cover; }
        .sidebar-brand { min-width:0; }
        .sidebar-brand .brand-name { font-family:'Poppins',sans-serif; font-size:17px; font-weight:700; color:#f8fafc; line-height:1.15; white-space:nowrap; }
        .sidebar-brand .brand-name span { color:#60a5fa; }
        .sidebar-brand .brand-sub { display:block; font-size:10.5px; font-weight:600; color:#7d8fa9; text-transform:uppercase; letter-spacing:.6px; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:160px; }
        .sidebar-nav { flex:1; padding:14px 12px 20px; overflow-y:auto; overflow-x:hidden; scrollbar-width:thin; scrollbar-color:rgba(148,163,184,.3) transparent; }
        .nav-section-title { font-size:10px; font-weight:800; letter-spacing:1.1px; text-transform:uppercase; color:#5b7292; padding:16px 12px 8px; white-space:nowrap; }
        .nav-section-title:first-child { padding-top:4px; }
        .nav-item { position:relative; display:flex; align-items:center; gap:12px; padding:11px 13px; margin-bottom:3px; border-radius:11px; color:#a9b8ce; text-decoration:none; font-size:13.8px; font-weight:500; white-space:nowrap; transition:var(--transition); }
        .nav-item i.nav-icon { width:20px; min-width:20px; text-align:center; font-size:15px; color:#7389a8; transition:var(--transition); }
        .nav-item .nav-label { flex:1; overflow:hidden; text-overflow:ellipsis; }
        .nav-item:hover { background:rgba(148,163,184,.10); color:#f1f5f9; }
        .nav-item:hover i.nav-icon { color:#93c5fd; }
        .nav-item.active { background:linear-gradient(90deg, rgba(37,99,235,.28), rgba(37,99,235,.10)); color:#fff; font-weight:600; box-shadow:inset 0 0 0 1px rgba(96,165,250,.22); }
        .nav-item.active::before { content:''; position:absolute; left:-12px; top:50%; transform:translateY(-50%); width:4px; height:22px; border-radius:0 4px 4px 0; background:linear-gradient(180deg,#60a5fa,#2563eb); box-shadow:0 0 12px rgba(96,165,250,.75); }
        .nav-item.active i.nav-icon { color:#93c5fd; }
        .nav-badge { font-size:10.5px; font-weight:800; padding:2px 7px; border-radius:20px; background:rgba(96,165,250,.20); color:#bfdbfe; border:1px solid rgba(96,165,250,.30); line-height:1.4; }
        .sidebar-profile { display:flex; align-items:center; gap:11px; padding:14px 16px; border-top:1px solid rgba(148,163,184,.14); background:rgba(2,6,23,.35); flex-shrink:0; }
        .sidebar-avatar { width:40px; height:40px; flex-shrink:0; border-radius:12px; background:linear-gradient(135deg,#3b82f6,#8b5cf6); display:flex; align-items:center; justify-content:center; font-size:14px; font-weight:800; color:#fff; }
        .sidebar-profile-info { flex:1; min-width:0; }
        .sidebar-profile-info .p-name { font-size:13px; font-weight:600; color:#e2e8f0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-profile-info .p-role { font-size:11px; color:#7d8fa9; margin-top:1px; }
        .sidebar-logout { width:34px; height:34px; flex-shrink:0; border-radius:9px; display:flex; align-items:center; justify-content:center; color:#f87171; background:rgba(239,68,68,.14); border:1px solid rgba(239,68,68,.22); font-size:13px; text-decoration:none; transition:var(--transition); }
        .sidebar-logout:hover { background:#ef4444; color:#fff; }
        [data-theme="light"] .sidebar { background:#fff; border-right:1px solid #e2e8f0; box-shadow:4px 0 24px rgba(15,23,42,.06); color:#475569; }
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
        [data-theme="light"] .nav-badge { background:#dbeafe; color:#1d4ed8; border-color:rgba(37,99,235,.25); }
        [data-theme="light"] .sidebar-profile { border-top-color:#e2e8f0; background:#f8fafc; }
        [data-theme="light"] .sidebar-profile-info .p-name { color:#0f172a; }
        [data-theme="light"] .sidebar-profile-info .p-role { color:#64748b; }

        /* MAIN */
        .main { flex:1; margin-left:var(--sb-w); min-height:100vh; min-width:0; display:flex; flex-direction:column; transition:margin-left .28s cubic-bezier(.4,0,.2,1); }
        .topbar { position:sticky; top:0; z-index:60; display:flex; align-items:center; justify-content:space-between; gap:14px; padding:13px 26px; background:var(--bg-card); border-bottom:1px solid var(--border-color); box-shadow:var(--shadow-sm); }
        .topbar-left { display:flex; align-items:center; gap:13px; min-width:0; }
        .icon-btn { width:40px; height:40px; flex-shrink:0; border-radius:11px; border:1.5px solid var(--border-color); background:var(--bg-alt); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); }
        .icon-btn:hover { border-color:var(--primary); color:var(--primary); background:var(--primary-light); }
        .page-title { font-family:'Poppins',sans-serif; font-size:19px; font-weight:700; line-height:1.2; }
        .page-subtitle { font-size:11.5px; color:var(--text-muted); font-weight:500; margin-top:1px; }
        .topbar-actions { display:flex; align-items:center; gap:10px; }
        .topbar-avatar { width:40px; height:40px; border-radius:12px; background:linear-gradient(135deg,#3b82f6,#8b5cf6); display:flex; align-items:center; justify-content:center; color:#fff; font-size:13.5px; font-weight:800; }
        .content { padding:26px; flex:1; }
        .overlay { display:none; position:fixed; inset:0; background:rgba(2,6,23,.55); backdrop-filter:blur(3px); z-index:110; }
        .overlay.show { display:block; }

        /* CARDS */
        .section-card { background:var(--bg-card); border:1px solid var(--border-color); border-radius:16px; padding:22px; margin-bottom:22px; box-shadow:var(--shadow-md); }
        .section-card-header { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:18px; }
        .section-card-header h3 { font-family:'Poppins',sans-serif; font-size:17px; font-weight:700; display:flex; align-items:center; gap:10px; }
        .section-card-header h3 i { width:32px; height:32px; border-radius:9px; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; font-size:14px; }
        .muted { color:var(--text-muted); font-size:13px; line-height:1.55; }

        .year-hero { display:flex; align-items:center; justify-content:space-between; gap:18px; flex-wrap:wrap; padding:22px 24px; border-radius:16px; margin-bottom:22px; color:#fff; background:linear-gradient(135deg,#2563eb,#7c3aed); box-shadow:0 12px 36px rgba(37,99,235,.25); }
        .year-hero .lbl { font-size:11.5px; font-weight:700; letter-spacing:.8px; text-transform:uppercase; opacity:.85; }
        .year-hero .yr { font-family:'Poppins',sans-serif; font-size:30px; font-weight:700; line-height:1.15; }
        .pill { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:50px; font-size:11.5px; font-weight:700; background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.35); margin-left:10px; vertical-align:middle; }

        .stat-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:14px; margin-bottom:22px; }
        .stat { background:var(--bg-card); border:1px solid var(--border-color); border-radius:14px; padding:16px; }
        .stat .n { font-family:'Poppins',sans-serif; font-size:24px; font-weight:700; line-height:1.1; }
        .stat .l { font-size:12px; color:var(--text-muted); font-weight:600; margin-top:4px; }
        .stat.ok .n { color:var(--success); } .stat.warn .n { color:var(--warning); } .stat.bad .n { color:var(--danger); } .stat.blue .n { color:var(--primary); }

        .alert { padding:14px 16px; border-radius:11px; margin-bottom:18px; font-weight:600; font-size:13.5px; line-height:1.5; }
        .alert.success { background:var(--success-light); color:var(--success); }
        .alert.error   { background:var(--danger-light);  color:var(--danger); }
        .info-note { display:flex; gap:10px; align-items:flex-start; padding:12px 16px; border-radius:11px; background:var(--primary-light); color:var(--text-primary); font-size:13px; margin-bottom:16px; border:1px solid rgba(37,99,235,.18); line-height:1.55; }
        .info-note i { color:var(--primary); margin-top:3px; }
        .info-note.warn { background:var(--warning-light); border-color:rgba(245,158,11,.35); }
        .info-note.warn i { color:var(--warning); }

        .form-group label { display:block; font-size:12.5px; font-weight:600; margin-bottom:7px; color:var(--text-secondary); }
        .form-group input, .form-group select, .tbl select { width:100%; padding:10px 12px; border:1.5px solid var(--border-color); border-radius:10px; background:var(--bg-alt); color:var(--text-primary); font-family:inherit; font-size:13.5px; outline:none; transition:var(--transition); }
        .form-group input:focus, .form-group select:focus, .tbl select:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,.12); }
        .tbl select { padding:7px 9px; font-size:12.5px; }

        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:11px 20px; border-radius:10px; font-size:13.5px; font-weight:600; font-family:inherit; cursor:pointer; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); text-decoration:none; transition:var(--transition); }
        .btn:hover { border-color:var(--primary); color:var(--primary); }
        .btn.primary { background:linear-gradient(135deg,#2563eb,#1d4ed8); color:#fff; border-color:transparent; box-shadow:0 6px 18px rgba(37,99,235,.30); }
        .btn.primary:hover { transform:translateY(-1px); color:#fff; }
        .btn.danger { background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; border-color:transparent; box-shadow:0 6px 18px rgba(239,68,68,.30); }
        .btn.danger:hover { transform:translateY(-1px); color:#fff; }
        .btn.success { background:linear-gradient(135deg,#10b981,#059669); color:#fff; border-color:transparent; }
        .btn.success:hover { color:#fff; transform:translateY(-1px); }
        .btn.sm { padding:6px 12px; font-size:12px; border-radius:8px; }
        .btn[disabled] { opacity:.45; cursor:not-allowed; transform:none !important; box-shadow:none; }

        .table-wrap { overflow-x:auto; border:1px solid var(--border-color); border-radius:12px; }
        table.tbl { width:100%; border-collapse:collapse; font-size:13px; }
        table.tbl th { background:var(--bg-alt); text-align:left; padding:10px 12px; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; color:var(--text-muted); white-space:nowrap; border-bottom:1px solid var(--border-color); }
        table.tbl td { padding:10px 12px; border-bottom:1px solid var(--border-color); vertical-align:middle; }
        table.tbl tr:last-child td { border-bottom:none; }
        table.tbl td.num, table.tbl th.num { text-align:center; }
        .tag { display:inline-block; padding:3px 10px; border-radius:50px; font-size:11px; font-weight:700; }
        .tag.green { background:var(--success-light); color:var(--success); }
        .tag.red   { background:var(--danger-light);  color:var(--danger); }
        .tag.amber { background:var(--warning-light); color:var(--warning); }
        .tag.blue  { background:var(--primary-light); color:var(--primary); }
        .tag.grey  { background:var(--bg-alt); color:var(--text-muted); border:1px solid var(--border-color); }

        .close-box { border:2px solid rgba(239,68,68,.35); background:var(--danger-light); border-radius:14px; padding:18px; margin-top:20px; }
        .close-box label.chk { display:flex; gap:10px; align-items:flex-start; font-size:13px; font-weight:600; cursor:pointer; margin:12px 0 16px; line-height:1.5; }
        .close-box label.chk input { width:18px; height:18px; margin-top:2px; accent-color:#ef4444; flex-shrink:0; }
        .row-flex { display:flex; gap:14px; flex-wrap:wrap; align-items:flex-end; }
        .saved-tick { color:var(--success); font-size:12px; margin-left:6px; opacity:0; transition:opacity .3s; }
        .saved-tick.show { opacity:1; }
        .inline-form { display:inline; }
        .security-code-input { letter-spacing:4px; font-weight:800; text-align:center; }

        @media (min-width:901px) {
            body.sb-collapsed .sidebar { width:var(--sb-w-collapsed); }
            body.sb-collapsed .main { margin-left:var(--sb-w-collapsed); }
            body.sb-collapsed .sidebar-brand, body.sb-collapsed .nav-section-title, body.sb-collapsed .nav-item .nav-label,
            body.sb-collapsed .nav-badge, body.sb-collapsed .sidebar-profile-info, body.sb-collapsed .sidebar-logout { display:none !important; }
            body.sb-collapsed .sidebar-header { justify-content:center; padding:20px 0 18px; }
            body.sb-collapsed .nav-item { justify-content:center; padding:12px 0; margin-bottom:6px; }
            body.sb-collapsed .nav-item.active::before { left:-10px; }
            body.sb-collapsed .sidebar-profile { justify-content:center; padding:14px 0; }
        }
        @media (max-width:900px) {
            .sidebar { transform:translateX(-100%); box-shadow:0 0 60px rgba(2,6,23,.55); }
            .sidebar.open { transform:translateX(0); }
            .main { margin-left:0; }
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
        }
        @media (max-width:640px) {
            .page-title { font-size:16px; } .page-subtitle { display:none; }
            .section-card { padding:16px; } .year-hero .yr { font-size:24px; }
        }
    </style>
</head>
<body>
<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <img src="logo.png" alt="Educ Bridge" onerror="this.parentNode.innerHTML='<i class=&quot;fas fa-graduation-cap&quot; style=&quot;color:#fff;font-size:18px&quot;></i>'">
            </div>
            <div class="sidebar-brand">
                <div class="brand-name">Educ<span>Bridge</span></div>
                <span class="brand-sub" title="<?= h($school_name); ?>"><?= h($short_school); ?></span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-title">Overview</div>
            <a href="school-dashboard.php" class="nav-item" title="Dashboard"><i class="fas fa-th-large nav-icon"></i><span class="nav-label">Dashboard</span></a>

            <div class="nav-section-title">Academics</div>
            <a href="school-academic-levels.php" class="nav-item" title="Academic Level"><i class="fas fa-graduation-cap nav-icon"></i><span class="nav-label">Academic Level</span></a>
            <a href="school-students.php" class="nav-item" title="Students"><i class="fas fa-user-graduate nav-icon"></i><span class="nav-label">Students</span><?php if ($students_count > 0): ?><span class="nav-badge"><?= $students_count; ?></span><?php endif; ?></a>
            <a href="school-teachers.php" class="nav-item" title="Teachers"><i class="fas fa-chalkboard-teacher nav-icon"></i><span class="nav-label">Teachers</span><?php if ($teachers_count > 0): ?><span class="nav-badge"><?= $teachers_count; ?></span><?php endif; ?></a>
            <a href="school-classes.php" class="nav-item" title="Classes"><i class="fas fa-layer-group nav-icon"></i><span class="nav-label">Classes</span></a>
            <a href="school-subjects.php" class="nav-item" title="Subjects"><i class="fas fa-book nav-icon"></i><span class="nav-label">Subjects</span></a>

            <div class="nav-section-title">Communication</div>
            <a href="school-announcements.php" class="nav-item" title="Announcements"><i class="fas fa-bullhorn nav-icon"></i><span class="nav-label">Announcements</span><?php if ($announce_count > 0): ?><span class="nav-badge"><?= $announce_count; ?></span><?php endif; ?></a>
            <a href="school-events.php" class="nav-item" title="Events"><i class="fas fa-calendar-alt nav-icon"></i><span class="nav-label">Events</span></a>

            <div class="nav-section-title">System</div>
            <a href="school-reports.php" class="nav-item" title="Reports"><i class="fas fa-chart-line nav-icon"></i><span class="nav-label">Reports</span></a>
            <a href="academic-reports.php" class="nav-item" title="Academic Reports"><i class="fas fa-file-alt nav-icon"></i><span class="nav-label">Academic Reports</span></a>
            <a href="academic-year.php" class="nav-item active" title="Academic Year"><i class="fas fa-calendar-check nav-icon"></i><span class="nav-label">Academic Year</span></a>
            <a href="school-settings.php" class="nav-item" title="Settings"><i class="fas fa-cog nav-icon"></i><span class="nav-label">Settings</span></a>
        </nav>

        <div class="sidebar-profile">
            <div class="sidebar-avatar"><?= h($initials); ?></div>
            <div class="sidebar-profile-info">
                <div class="p-name" title="<?= h($school_admin); ?>"><?= h($school_admin); ?></div>
                <div class="p-role">School Administrator</div>
            </div>
            <a href="academic-year.php?logout=1" class="sidebar-logout" title="Logout" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <!-- MAIN -->
    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="icon-btn" id="hamburger" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Academic Year</div>
                    <div class="page-subtitle"><?= h($school_name); ?> · <?= h($current_year); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar"><?= h($initials); ?></div>
            </div>
        </header>

        <main class="content">

            <?php if ($flash_msg): ?>
                <div class="alert <?= h($flash_msg[0]); ?>"><?= h($flash_msg[1]); ?></div>
            <?php endif; ?>


            <?php if (security_pending()): ?>
                <div class="section-card" style="border:2px solid rgba(37,99,235,.28);background:var(--primary-light);">
                    <div class="section-card-header">
                        <h3><i class="fas fa-shield-halved"></i> Security verification</h3>
                    </div>
                    <div class="info-note">
                        <i class="fas fa-envelope"></i>
                        <span>A 6-digit code was sent to the administrator email. Enter it below to complete the requested academic-year operation. The code expires in 10 minutes.</span>
                    </div>
                    <form method="POST" action="academic-year.php">
                        <input type="hidden" name="csrf" value="<?= h($csrf); ?>">
                        <input type="hidden" name="action" value="verify_year_security">
                        <div class="row-flex">
                            <div class="form-group" style="min-width:220px;">
                                <label>6-digit security code</label>
                                <input type="text" name="otp" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000" required autofocus>
                            </div>
                            <button type="submit" class="btn primary"><i class="fas fa-shield-check"></i> Verify &amp; continue</button>
                            <button type="submit" name="cancel_otp" value="1" formnovalidate class="btn"><i class="fas fa-times"></i> Cancel</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- CURRENT YEAR -->
            <div class="year-hero">
                <div>
                    <div class="lbl">Current academic year</div>
                    <div class="yr"><?= h($current_year); ?> <span class="pill"><i class="fas fa-circle" style="font-size:7px"></i> <?= $year_status === 'open' ? 'Open' : 'Closed'; ?></span></div>
                </div>
                <a href="academic-reports.php" class="btn" style="background:rgba(255,255,255,.16);color:#fff;border-color:rgba(255,255,255,.4);"><i class="fas fa-file-alt"></i> Back to Academic Reports</a>
            </div>

            <div class="stat-grid">
                <div class="stat blue"><div class="n"><?= (int) $plan['total']; ?></div><div class="l">Students in the year</div></div>
                <div class="stat ok"><div class="n"><?= $tot_progress; ?></div><div class="l">Progress</div></div>
                <div class="stat warn"><div class="n"><?= $tot_second; ?></div><div class="l">Second sitting</div></div>
                <div class="stat"><div class="n"><?= $tot_repeat; ?></div><div class="l">Repeat</div></div>
                <div class="stat bad"><div class="n"><?= $tot_susp; ?></div><div class="l">Suspended</div></div>
                <div class="stat blue"><div class="n"><?= $tot_final; ?></div><div class="l">Finalists leaving</div></div>
            </div>

            <?php if ($plan['held'] > 0): ?>
                <div class="info-note warn"><i class="fas fa-triangle-exclamation"></i>
                    <span><?= (int) $plan['held']; ?> student(s) from an earlier year are still waiting for their second sitting. They are not processed again here — resolve them in the second-sitting section below.</span></div>
            <?php endif; ?>

            <?php if ($can_close): ?>
            <!-- ================= CLOSE YEAR ================= -->
            <div class="section-card">
                <div class="section-card-header">
                    <h3><i class="fas fa-lock"></i> Close <?= h($current_year); ?> &amp; start a new academic year</h3>
                </div>

                <div class="info-note"><i class="fas fa-circle-info"></i>
                    <span>The system reads each student's decision from the annual report (your saved choice, otherwise the automatic result: <b><?= h(rtrim(rtrim(number_format($pass_mark, 2, '.', ''), '0'), '.')); ?>%</b> pass mark → Progress, below it → <b><?= h($dec_labels[$fail_action]); ?></b>).
                    <b>Progress</b> students move to the next class, <b>Repeat</b> and <b>Suspended</b> stay in their class, <b>2nd Sitting</b> students stay and wait for their second-sitting marks.
                    Last classes of each level (Nursery 3, Primary 6, Senior 3, Senior 6) are <b>finalists</b>: they leave the school and are not placed in a new class.</span></div>

                <?php if ($plan['total'] === 0): ?>
                    <div class="info-note warn"><i class="fas fa-triangle-exclamation"></i><span>No students found in active classes.</span></div>
                <?php else: ?>

                <?php if (!empty($undecided_list)): ?>
                <div class="info-note warn"><i class="fas fa-triangle-exclamation"></i>
                    <span><b><span id="undecidedCount"><?= count($undecided_list); ?></span> student(s) have no marks and no decision.</b> Choose a decision for each before the year can be closed.</span></div>

                <div class="row-flex" style="margin-bottom:14px;">
                    <form method="POST" action="academic-year.php" class="row-flex" onsubmit="return confirm('Apply this decision to ALL undecided students?');">
                        <input type="hidden" name="csrf" value="<?= h($csrf); ?>">
                        <input type="hidden" name="action" value="bulk_undecided">
                        <div class="form-group" style="min-width:200px;">
                            <label>Set all undecided students to</label>
                            <select name="decision">
                                <?php foreach ($dec_labels as $k => $lab): ?><option value="<?= $k; ?>" <?= $k === 'repeat' ? 'selected' : ''; ?>><?= h($lab); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn sm"><i class="fas fa-check-double"></i> Apply to all</button>
                    </form>
                </div>

                <div class="table-wrap" style="margin-bottom:18px;max-height:340px;overflow-y:auto;">
                    <table class="tbl">
                        <thead><tr><th>Student</th><th>Code</th><th>Current Class</th><th>New Class (Preview)</th><th>Decision</th></tr></thead>
                        <tbody>
                        <?php foreach ($undecided_shown as $u):
                            $def_dest = $map_default[$u['class_id']] ?? '';
                            $def_dest_label = $def_dest === 'final' ? 'Finalist (Leaves school)' : ($def_dest !== '' && isset($classes[(int)$def_dest]) ? $classes[(int)$def_dest]['class_name'] : 'Not mapped');
                        ?>
                            <tr data-from-name="<?= h($classes[$u['class_id']]['class_name']); ?>" data-dest-name="<?= h($def_dest_label); ?>">
                                <td><b><?= h($u['name']); ?></b></td>
                                <td><?= h($u['code']); ?></td>
                                <td><?= h($classes[$u['class_id']]['class_name']); ?></td>
                                <td class="preview-new-class"><span class="muted">Choose decision first</span></td>
                                <td>
                                    <select class="undecided-sel" data-student="<?= (int) $u['id']; ?>" data-was="">
                                        <option value="">— choose —</option>
                                        <?php foreach ($dec_labels as $k => $lab): ?><option value="<?= $k; ?>"><?= h($lab); ?></option><?php endforeach; ?>
                                    </select><span class="saved-tick"><i class="fas fa-check"></i></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($undecided_list) > count($undecided_shown)): ?>
                    <p class="muted" style="margin:-8px 0 16px;">All <?= count($undecided_list); ?> students without a decision are shown above.</p>
                <?php endif; ?>
                <?php endif; ?>

                <form method="POST" action="academic-year.php" id="closeForm">
                    <input type="hidden" name="csrf" value="<?= h($csrf); ?>">
                    <input type="hidden" name="action" value="close_year">

                    <div class="table-wrap">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Class</th><th class="num">Students</th><th class="num">Progress</th><th class="num">2nd sitting</th>
                                    <th class="num">Repeat</th><th class="num">Suspended</th><th>Progress students go to</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($ordered as $cid):
                                $cn = $plan['classes'][$cid]['counts'];
                                $def = $map_default[$cid];
                                $needs = ($cn['progress'] + $cn['second_sitting']) > 0;
                            ?>
                                <tr>
                                    <td><b><?= h($classes[$cid]['class_name']); ?></b>
                                        <div class="muted"><?= h($level_labels[$classes[$cid]['level']] ?? ''); ?></div></td>
                                    <td class="num"><?= $cn['students']; ?></td>
                                    <td class="num"><span class="tag green"><?= $cn['progress']; ?></span></td>
                                    <td class="num"><span class="tag amber"><?= $cn['second_sitting']; ?></span></td>
                                    <td class="num"><span class="tag grey"><?= $cn['repeat']; ?></span></td>
                                    <td class="num"><span class="tag red"><?= $cn['suspended']; ?></span></td>
                                    <td style="min-width:210px;">
                                        <select name="map[<?= $cid; ?>]" class="map-sel" data-needed="<?= $needs ? '1' : '0'; ?>">
                                            <option value="" <?= $def === '' ? 'selected' : ''; ?>>— choose class —</option>
                                            <option value="final" <?= $def === 'final' ? 'selected' : ''; ?>>🎓 Finalist — leaves the school</option>
                                            <?php foreach (sort_class_ids($classes) as $oid): if ($oid === $cid) continue; ?>
                                                <option value="<?= $oid; ?>" <?= $def === (string) $oid ? 'selected' : ''; ?>><?= h($classes[$oid]['class_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <details style="margin:16px 0;" open>
                        <summary style="cursor:pointer;font-weight:700;padding:8px 0;">
                            <i class="fas fa-users"></i> Preview all students &amp; their new classes (<?= (int) $plan['total']; ?>)
                        </summary>
                        <div class="table-wrap" style="max-height:340px;overflow-y:auto;margin-top:8px;">
                            <table class="tbl">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Code</th>
                                        <th>Current Class</th>
                                        <th class="num">Annual %</th>
                                        <th>Decision</th>
                                        <th>New Class in <?= h($next_default); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($ordered as $cid):
                                    $from_cls = $classes[$cid]['class_name'];
                                    $dest_id  = $map_default[$cid] ?? '';
                                    $dest_cls = $dest_id === 'final'
                                        ? 'Finalist (Leaves school)'
                                        : ($dest_id !== '' && isset($classes[(int) $dest_id]) ? $classes[(int) $dest_id]['class_name'] : '— choose destination —');
                                    foreach ($plan['classes'][$cid]['students'] as $st):
                                        $d = $st['decision'];
                                        if ($d === 'progress') {
                                            $new_cls_label = $dest_cls;
                                        } elseif ($d === 'second_sitting') {
                                            $new_cls_label = $from_cls . ' (Pending 2nd Sitting → ' . $dest_cls . ')';
                                        } elseif ($d === 'repeat' || $d === 'suspended') {
                                            $new_cls_label = $from_cls . ' (Stays)';
                                        } else {
                                            $new_cls_label = 'Undecided';
                                        }
                                ?>
                                    <tr>
                                        <td><b><?= h($st['name']); ?></b></td>
                                        <td><?= h($st['code']); ?></td>
                                        <td><?= h($from_cls); ?></td>
                                        <td class="num"><?= $st['pct'] !== null ? number_format($st['pct'], 1) . '%' : 'No marks'; ?></td>
                                        <td><?= $d !== '' ? h($dec_labels[$d] ?? $d) : '<span class="tag amber">Undecided</span>'; ?></td>
                                        <td><b><?= h($new_cls_label); ?></b></td>
                                    </tr>
                                <?php endforeach; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>

                    <div class="close-box">
                        <div class="row-flex">
                            <div class="form-group" style="min-width:220px;">
                                <label>New academic year</label>
                                <input type="text" name="new_year" value="<?= h($next_default); ?>" pattern="\d{4}-\d{4}" placeholder="2027-2028" required>
                            </div>
                            <div class="form-group" style="min-width:260px;">
                                <label>Administrator password</label>
                                <input type="password" name="admin_password" autocomplete="current-password" placeholder="Enter your password" required>
                            </div>
                        </div>
                        <label class="chk">
                            <input type="checkbox" name="confirm" value="1" id="confirmChk">
                            <span>I understand that closing <?= h($current_year); ?> finalizes the decisions, records the promotion history, starts the new academic year, and sends each student and their parent/guardian a private result announcement. The new year can later be rolled back from the history section if necessary.</span>
                        </label>
                        <button type="submit" class="btn danger" id="closeBtn" <?= !empty($undecided_list) ? 'disabled' : ''; ?>>
                            <i class="fas fa-lock"></i> Close <?= h($current_year); ?> &amp; start new year
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
            <?php else: ?>
                <div class="info-note warn"><i class="fas fa-triangle-exclamation"></i><span>This academic year is closed.</span></div>
            <?php endif; ?>

            <!-- ================= SECOND SITTING ================= -->
            <div class="section-card">
                <div class="section-card-header">
                    <h3><i class="fas fa-rotate"></i> Second sitting — waiting for results</h3>
                    <?php if ($any_second_marks): ?>
                    <form method="POST" action="academic-year.php" class="inline-form" onsubmit="return confirm('Apply the marks-based result to every student that has second-sitting marks?');">
                        <input type="hidden" name="csrf" value="<?= h($csrf); ?>">
                        <input type="hidden" name="action" value="apply_second_suggestions">
                        <button type="submit" class="btn success sm"><i class="fas fa-wand-magic-sparkles"></i> Apply marks-based results</button>
                    </form>
                    <?php endif; ?>
                </div>

                <?php if (empty($pending)): ?>
                    <p class="muted">No students are waiting for a second sitting.</p>
                <?php else: ?>
                    <p class="muted" style="margin-bottom:14px;">Second-sitting marks are read from the marks table with <b>term = <?= SECOND_SITTING_TERM; ?></b>. A student scoring at least the pass mark (<?= h(rtrim(rtrim(number_format($pass_mark, 2, '.', ''), '0'), '.')); ?>%) is suggested for promotion; otherwise the student repeats. You can also decide manually at any time.</p>
                    <div class="table-wrap">
                        <table class="tbl">
                            <thead><tr><th>Student</th><th>Code</th><th>Year</th><th>From class</th><th>Moves to</th><th class="num">Annual %</th><th class="num">2nd sitting %</th><th>Decision</th></tr></thead>
                            <tbody>
                            <?php foreach ($pending as $p):
                                $sp = $p['second_pct'];
                                $to_label = $p['to_class_id'] === null ? '🎓 Finalist' : ($classes[(int) $p['to_class_id']]['class_name'] ?? '—');
                            ?>
                                <tr>
                                    <td><b><?= h(trim($p['first_name'] . ' ' . $p['last_name'])); ?></b></td>
                                    <td><?= h($p['student_code']); ?></td>
                                    <td><?= h($p['academic_year']); ?></td>
                                    <td><?= h($classes[(int) $p['from_class_id']]['class_name'] ?? '—'); ?></td>
                                    <td><?= h($to_label); ?></td>
                                    <td class="num"><?= $p['annual_pct'] !== null ? number_format((float) $p['annual_pct'], 1) . ' %' : '-'; ?></td>
                                    <td class="num">
                                        <?php if ($sp === null): ?><span class="tag grey">No marks yet</span>
                                        <?php else: ?><span class="tag <?= $sp >= $pass_mark ? 'green' : 'red'; ?>"><?= number_format($sp, 1); ?> %</span><?php endif; ?>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <form method="POST" action="academic-year.php" class="inline-form">
                                            <input type="hidden" name="csrf" value="<?= h($csrf); ?>">
                                            <input type="hidden" name="action" value="resolve_second">
                                            <input type="hidden" name="promo_id" value="<?= (int) $p['id']; ?>">
                                            <button type="submit" name="choice" value="promote" class="btn success sm"><i class="fas fa-arrow-up"></i> Promote</button>
                                            <button type="submit" name="choice" value="repeat" class="btn sm"><i class="fas fa-rotate-left"></i> Repeat</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ================= LATEST CLOSED YEAR SUMMARY ================= -->
            <?php if ($latest_closed_year !== null): ?>
            <div class="section-card">
                <div class="section-card-header">
                    <h3><i class="fas fa-bullhorn"></i> Latest academic year summary &amp; student announcements</h3>
                    <span class="tag green"><?= h($latest_closed_year); ?> closed</span>
                </div>
                <div class="info-note">
                    <i class="fas fa-circle-info"></i>
                    <span>
                        The closing process creates a private announcement for each student from the final outcome stored in the promotion history.
                        Students see the message in the portal's <b>Announcements</b> area. The message is different for Progress, Finalist, Repeat, Suspended and 2nd Sitting.
                    </span>
                </div>
                <div class="stat-grid" style="margin-bottom:0;">
                    <div class="stat ok"><div class="n"><?= (int) ($latest_closed_counts['promoted'] ?? 0); ?></div><div class="l">Progress</div></div>
                    <div class="stat blue"><div class="n"><?= (int) ($latest_closed_counts['completed'] ?? 0); ?></div><div class="l">Finalists</div></div>
                    <div class="stat"><div class="n"><?= (int) ($latest_closed_counts['repeated'] ?? 0); ?></div><div class="l">Repeat</div></div>
                    <div class="stat bad"><div class="n"><?= (int) ($latest_closed_counts['suspended'] ?? 0); ?></div><div class="l">Suspended</div></div>
                    <div class="stat warn"><div class="n"><?= (int) (($latest_closed_counts['second_sitting'] ?? 0) + ($latest_closed_counts['pending'] ?? 0)); ?></div><div class="l">2nd Sitting</div></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- ================= HISTORY ================= -->
            <div class="section-card">
                <div class="section-card-header"><h3><i class="fas fa-clock-rotate-left"></i> Academic year history</h3></div>
                <div class="table-wrap">
                    <table class="tbl">
                        <thead><tr><th>Year</th><th>Status</th><th>Started</th><th>Closed</th><th class="num">Promoted</th><th class="num">Finalists</th><th class="num">Repeated</th><th class="num">Suspended</th><th class="num">2nd sitting</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $hy): $hc = $hist_counts[$hy['year_name']] ?? []; ?>
                            <tr>
                                <td><b><?= h($hy['year_name']); ?></b></td>
                                <td><span class="tag <?= $hy['status'] === 'open' ? 'green' : 'grey'; ?>"><?= $hy['status'] === 'open' ? 'Open' : 'Closed'; ?></span></td>
                                <td><?= $hy['started_at'] ? h(date('M j, Y', strtotime($hy['started_at']))) : '-'; ?></td>
                                <td><?= $hy['closed_at'] ? h(date('M j, Y', strtotime($hy['closed_at']))) . '<div class="muted">' . h($hy['closed_by']) . '</div>' : '-'; ?></td>
                                <td class="num"><?= (int) ($hc['promoted'] ?? 0); ?></td>
                                <td class="num"><?= (int) ($hc['completed'] ?? 0); ?></td>
                                <td class="num"><?= (int) ($hc['repeated'] ?? 0); ?></td>
                                <td class="num"><?= (int) ($hc['suspended'] ?? 0); ?></td>
                                <td class="num"><?= (int) (($hc['second_sitting'] ?? 0) + ($hc['pending'] ?? 0)); ?><?php if (!empty($hc['pending'])): ?> <span class="tag amber"><?= (int) $hc['pending']; ?> pending</span><?php endif; ?></td>
                                <td style="white-space:nowrap;">
                                    <?php if ($hy['year_name'] === $current_year && $hy['status'] === 'open' && previous_closed_year($conn, $school_id, $current_year)): ?>
                                        <form method="POST" action="academic-year.php" class="inline-form" onsubmit="return confirm('Delete the current academic year and restore the previous year and student classes? This is protected by password and email OTP.');">
                                            <input type="hidden" name="csrf" value="<?= h($csrf); ?>">
                                            <input type="hidden" name="action" value="delete_current_year">
                                            <input type="password" name="admin_password" placeholder="Password" autocomplete="current-password" required style="width:130px;padding:7px 9px;border:1.5px solid var(--border-color);border-radius:8px;background:var(--bg-alt);color:var(--text-primary);margin-right:5px;">
                                            <button type="submit" class="btn danger sm"><i class="fas fa-trash-restore"></i> Delete &amp; restore</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
    const CSRF = <?= json_encode($csrf); ?>;

    /* THEME */
    (function () {
        const html = document.documentElement, btn = document.getElementById('themeToggle'), icon = btn.querySelector('i');
        function apply(t) {
            html.setAttribute('data-theme', t);
            try { localStorage.setItem('educbridge-theme', t); } catch (e) {}
            icon.classList.toggle('fa-moon', t === 'light'); icon.classList.toggle('fa-sun', t === 'dark');
        }
        let saved = 'light'; try { saved = localStorage.getItem('educbridge-theme') || 'light'; } catch (e) {}
        apply(saved);
        btn.addEventListener('click', function () { apply(html.getAttribute('data-theme') === 'light' ? 'dark' : 'light'); });
    })();

    /* SIDEBAR */
    (function () {
        const body = document.body, sidebar = document.getElementById('sidebar'), overlay = document.getElementById('overlay'), ham = document.getElementById('hamburger');
        try { if (localStorage.getItem('educbridge-sidebar') === 'collapsed' && window.innerWidth > 900) body.classList.add('sb-collapsed'); } catch (e) {}
        ham.addEventListener('click', function () {
            if (window.innerWidth <= 900) { sidebar.classList.toggle('open'); overlay.classList.toggle('show', sidebar.classList.contains('open')); }
            else { body.classList.toggle('sb-collapsed'); try { localStorage.setItem('educbridge-sidebar', body.classList.contains('sb-collapsed') ? 'collapsed' : 'expanded'); } catch (e) {} }
        });
        overlay.addEventListener('click', function () { sidebar.classList.remove('open'); overlay.classList.remove('show'); });
    })();

    /* UNDECIDED STUDENTS: save one by one, enable the Close button at zero */
    (function () {
        const closeBtn = document.getElementById('closeBtn');
        const chk = document.getElementById('confirmChk');
        const counter = document.getElementById('undecidedCount');
        let left = counter ? parseInt(counter.textContent, 10) : 0;

        function refresh() {
            if (counter) counter.textContent = left;
            if (closeBtn) closeBtn.disabled = left > 0;
        }
        document.querySelectorAll('.undecided-sel').forEach(function (sel) {
            sel.addEventListener('change', function () {
                const tick = sel.parentNode.querySelector('.saved-tick');
                const body = new URLSearchParams({ action: 'save_decision', csrf: CSRF, student_id: sel.dataset.student, decision: sel.value });
                fetch('academic-year.php', { method: 'POST', body: body })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (!j.ok) throw new Error('save failed');
                        const was = sel.dataset.was, now = sel.value;
                        if (was === '' && now !== '') left--;
                        if (was !== '' && now === '') left++;
                        sel.dataset.was = now;
                        const row = sel.closest('tr');
                        const cell = row ? row.querySelector('.preview-new-class') : null;
                        if (cell) {
                            const fromName = row.dataset.fromName || '';
                            const destName = row.dataset.destName || '';
                            if (now === 'progress') cell.textContent = destName;
                            else if (now === 'second_sitting') cell.textContent = fromName + ' (2nd Sitting → ' + destName + ')';
                            else if (now === 'repeat' || now === 'suspended') cell.textContent = fromName + ' (Stays)';
                            else cell.innerHTML = '<span class="muted">Choose decision first</span>';
                        }
                        tick.classList.add('show'); setTimeout(function () { tick.classList.remove('show'); }, 1200);
                        refresh();
                    })
                    .catch(function () { alert('Could not save the decision. Please try again.'); sel.value = sel.dataset.was; });
            });
        });

        const form = document.getElementById('closeForm');
        if (form) form.addEventListener('submit', function (e) {
            if (left > 0) { e.preventDefault(); alert('Some students still have no decision.'); return; }
            let missing = false;
            form.querySelectorAll('.map-sel').forEach(function (s) { if (s.dataset.needed === '1' && s.value === '') { missing = true; s.style.borderColor = '#ef4444'; } });
            if (missing) { e.preventDefault(); alert('Choose a destination class (or Finalist) for the highlighted classes.'); return; }
            if (!chk.checked) { e.preventDefault(); alert('Please tick the confirmation box.'); return; }
            if (!confirm('Continue? You will first confirm your administrator password and then enter the 6-digit code sent to the administrator email.')) e.preventDefault();
        });
    })();
</script>
</body>
</html>