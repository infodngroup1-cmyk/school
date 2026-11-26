<?php
require_once 'db.php';
require_once '_school-auth.php';

/*
|--------------------------------------------------------------------------
| VALIDATE ID & FETCH STUDENT
|--------------------------------------------------------------------------
*/
$student_id = (int)($_GET['id'] ?? 0);
if ($student_id <= 0) {
    header("Location: school-students.php?error=" . urlencode("Invalid student ID."));
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE id = ? AND school_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $student_id, $school_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$student) {
    header("Location: school-students.php?error=" . urlencode("Student not found."));
    exit;
}

/*
|--------------------------------------------------------------------------
| FETCH CLASSES FOR DROPDOWN
|--------------------------------------------------------------------------
*/
$classes_all = [];
$cstmt = mysqli_prepare($conn, "SELECT id, class_name, level, year_of_study FROM classes WHERE school_id = ? AND status = 'active' ORDER BY level, class_name");
mysqli_stmt_bind_param($cstmt, "i", $school_id);
mysqli_stmt_execute($cstmt);
$cres = mysqli_stmt_get_result($cstmt);
while ($c = mysqli_fetch_assoc($cres)) $classes_all[] = $c;
mysqli_stmt_close($cstmt);

/*
|--------------------------------------------------------------------------
| FORM STATE (Defaults from DB)
|--------------------------------------------------------------------------
*/
$f = [
    'first_name' => $student['first_name'] ?? '',
    'last_name' => $student['last_name'] ?? '',
    'student_code' => $student['student_code'] ?? '',
    'class_id' => $student['class_id'] ?? 0,
    'academic_level' => $student['academic_level'] ?? '',
    'academic_year' => $student['academic_year'] ?? '',
    'term' => $student['term'] ?? 'term_1',
    'sex' => $student['sex'] ?? '',
    'dob' => $student['dob'] ?? '',
    'id_number' => $student['id_number'] ?? '',
    'index_number' => $student['index_number'] ?? '',
    'phone' => $student['phone'] ?? '',
    'email' => $student['email'] ?? '',
    'preferred_contact' => $student['preferred_contact'] ?? 'phone',
    'status' => $student['status'] ?? 'active',
    'father_name' => $student['father_name'] ?? '',
    'father_phone' => $student['father_phone'] ?? '',
    'father_email' => $student['father_email'] ?? '',
    'mother_name' => $student['mother_name'] ?? '',
    'mother_phone' => $student['mother_phone'] ?? '',
    'mother_email' => $student['mother_email'] ?? '',
    'guardian_name' => $student['guardian_name'] ?? '',
    'guardian_phone' => $student['guardian_phone'] ?? '',
    'guardian_email' => $student['guardian_email'] ?? '',
    'has_disability' => $student['has_disability'] ?? 0,
    'disability_details' => $student['disability_details'] ?? '',
    'country' => $student['country'] ?? 'Rwanda',
    'province' => $student['province'] ?? '',
    'district' => $student['district'] ?? '',
    'sector' => $student['sector'] ?? '',
    'cell' => $student['cell'] ?? '',
    'village' => $student['village'] ?? '',
    'address_line' => $student['address_line'] ?? '',
];

$message = ""; $message_type = "";

/*
|--------------------------------------------------------------------------
| HANDLE SUBMIT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) {
        if (isset($_POST[$k])) $f[$k] = trim((string)$_POST[$k]);
    }
    $f['has_disability'] = isset($_POST['has_disability']) ? 1 : 0;
    $f['class_id'] = (int)$f['class_id'];

    // Simple validation
    if ($f['first_name'] === '' || $f['last_name'] === '') {
        $message = "First name and Last name are required."; $message_type = "error";
    } elseif ($f['class_id'] <= 0) {
        $message = "Please select a valid class."; $message_type = "error";
    } elseif (!in_array($f['sex'], ['Male','Female'])) {
        $message = "Please select a valid sex."; $message_type = "error";
    } else {
        
        // Check for duplicate ID/Index (excluding this student)
        $dup = false;
        if ($f['id_number'] !== '') {
            $chk = mysqli_prepare($conn, "SELECT id FROM students WHERE school_id = ? AND id_number = ? AND id <> ?");
            mysqli_stmt_bind_param($chk, "isi", $school_id, $f['id_number'], $student_id);
            mysqli_stmt_execute($chk);
            if (mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0) { $dup = true; }
            mysqli_stmt_close($chk);
        }
        
        if ($dup) {
            $message = "A student with this National ID already exists."; $message_type = "error";
        } else {
            
            // Update DB
            $upd = mysqli_prepare($conn, "
                UPDATE students SET
                    first_name = ?, last_name = ?, student_code = ?, class_id = ?,
                    academic_level = ?, academic_year = ?, term = ?,
                    sex = ?, dob = ?, id_number = ?, index_number = ?,
                    phone = ?, email = ?, preferred_contact = ?, status = ?,
                    father_name = ?, father_phone = ?, father_email = ?,
                    mother_name = ?, mother_phone = ?, mother_email = ?,
                    guardian_name = ?, guardian_phone = ?, guardian_email = ?,
                    has_disability = ?, disability_details = ?,
                    country = ?, province = ?, district = ?, sector = ?, cell = ?, village = ?, address_line = ?
                WHERE id = ? AND school_id = ?
            ");
            
            if ($upd) {
                $dob_val = $f['dob'] !== '' ? $f['dob'] : null;
                $f['academic_level'] = $f['academic_level'] !== '' ? $f['academic_level'] : null;
                $f['academic_year'] = $f['academic_year'] !== '' ? $f['academic_year'] : null;

                // Type string matches exactly 37 variables
                // s=string, i=integer
                // 1.first_name(s), 2.last_name(s), 3.student_code(s), 4.class_id(i), 
                // 5.academic_level(s), 6.academic_year(s), 7.term(s), 8.sex(s), 9.dob(s), 
                // 10.id_number(s), 11.index_number(s), 12.phone(s), 13.email(s), 
                // 14.preferred_contact(s), 15.status(s), 16.father_name(s), 17.father_phone(s), 
                // 18.father_email(s), 19.mother_name(s), 20.mother_phone(s), 21.mother_email(s), 
                // 22.guardian_name(s), 23.guardian_phone(s), 24.guardian_email(s), 25.has_disability(i), 
                // 26.disability_details(s), 27.country(s), 28.province(s), 29.district(s), 
                // 30.sector(s), 31.cell(s), 32.village(s), 33.address_line(s), 
                // 34.student_id(i), 35.school_id(i)
                
                // Let's re-verify the total: 35 variables.
                // Wait, I have 33 SET fields + 2 WHERE fields = 35 variables.
                // Let's count the SET fields:
                // first_name, last_name, student_code, class_id, 
                // academic_level, academic_year, term, sex, dob, id_number, index_number,
                // phone, email, preferred_contact, status, father_name, father_phone, father_email,
                // mother_name, mother_phone, mother_email, guardian_name, guardian_phone, guardian_email,
                // has_disability, disability_details, country, province, district, sector, cell, village, address_line
                // Count: 4 + 7 + 4 + 3 + 3 + 2 + 8 = 31? Let me count again.
                // 1. first_name
                // 2. last_name
                // 3. student_code
                // 4. class_id
                // 5. academic_level
                // 6. academic_year
                // 7. term
                // 8. sex
                // 9. dob
                // 10. id_number
                // 11. index_number
                // 12. phone
                // 13. email
                // 14. preferred_contact
                // 15. status
                // 16. father_name
                // 17. father_phone
                // 18. father_email
                // 19. mother_name
                // 20. mother_phone
                // 21. mother_email
                // 22. guardian_name
                // 23. guardian_phone
                // 24. guardian_email
                // 25. has_disability
                // 26. disability_details
                // 27. country
                // 28. province
                // 29. district
                // 30. sector
                // 31. cell
                // 32. village
                // 33. address_line
                // 34. id (WHERE)
                // 35. school_id (WHERE)
                
                // Total = 35 variables.
                // Types: 33 strings + 1 integer (has_disability) + 1 integer (class_id) + 2 integers (id, school_id) = 35 types?
                // Wait. Let's map:
                // class_id is integer.
                // has_disability is integer.
                // id is integer.
                // school_id is integer.
                // All others are strings.
                
                // Let's write out the types string:
                // 1(first_name) s
                // 2(last_name) s
                // 3(student_code) s
                // 4(class_id) i
                // 5(academic_level) s
                // 6(academic_year) s
                // 7(term) s
                // 8(sex) s
                // 9(dob) s
                // 10(id_number) s
                // 11(index_number) s
                // 12(phone) s
                // 13(email) s
                // 14(preferred_contact) s
                // 15(status) s
                // 16(father_name) s
                // 17(father_phone) s
                // 18(father_email) s
                // 19(mother_name) s
                // 20(mother_phone) s
                // 21(mother_email) s
                // 22(guardian_name) s
                // 23(guardian_phone) s
                // 24(guardian_email) s
                // 25(has_disability) i
                // 26(disability_details) s
                // 27(country) s
                // 28(province) s
                // 29(district) s
                // 30(sector) s
                // 31(cell) s
                // 32(village) s
                // 33(address_line) s
                // 34(id) i
                // 35(school_id) i
                
                // String of 35 chars:
                // ss s i s s s s s s s s s s s s s s s s s s s s i s s s s s s s s i i
                // sssisssssssssssssssssssssisssssssiii -> Let's group it:
                // sssi (4) + ssssssss (12) + ssssssssss (22) + ssss (26) + i (27) + ssssssss (35) + ii (37) -> wait, 37?
                // Let's trace:
                // 1-3: s s s
                // 4: i
                // 5-24: s (20 strings)
                // 25: i
                // 26-33: s (8 strings)
                // 34: i
                // 35: i
                // Total: 3 + 1 + 20 + 1 + 8 + 1 + 1 = 35.
                // Types: "sssissssssssssssssssssssisssssssiii" -> Length: 3+1+20+1+8+1+1 = 35. Perfect.

                $types = "sssissssssssssssssssssssisssssssiii";
                
                mysqli_stmt_bind_param($upd, $types,
                    $f['first_name'], $f['last_name'], $f['student_code'], $f['class_id'],
                    $f['academic_level'], $f['academic_year'], $f['term'],
                    $f['sex'], $dob_val, $f['id_number'], $f['index_number'],
                    $f['phone'], $f['email'], $f['preferred_contact'], $f['status'],
                    $f['father_name'], $f['father_phone'], $f['father_email'],
                    $f['mother_name'], $f['mother_phone'], $f['mother_email'],
                    $f['guardian_name'], $f['guardian_phone'], $f['guardian_email'],
                    $f['has_disability'], $f['disability_details'],
                    $f['country'], $f['province'], $f['district'], $f['sector'], $f['cell'], $f['village'], $f['address_line'],
                    $student_id, $school_id
                );
                
                if (mysqli_stmt_execute($upd)) {
                    mysqli_stmt_close($upd);
                    header("Location: school-view-student.php?id={$student_id}&updated=1");
                    exit;
                } else {
                    $message = "Database error: " . mysqli_error($conn); $message_type = "error";
                    mysqli_stmt_close($upd);
                }
            } else {
                $message = "Error preparing statement: " . mysqli_error($conn); $message_type = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function() { document.documentElement.setAttribute('data-theme', localStorage.getItem('educbridge-theme') || 'light'); })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student | Educ Bridge</title>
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
            --bg-body: #f8fafc; --bg-card: #ffffff; --bg-alt: #f1f5f9;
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
            --bg-body: #0b1120; --bg-card: #1e293b; --bg-alt: #1a2332;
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

        /* SIDEBAR */
        .sidebar { width:260px; background:var(--sidebar-bg); color:var(--sidebar-text); display:flex; flex-direction:column; position:fixed; top:0; left:0; height:100vh; z-index:100; transition:var(--transition); border-right:1px solid var(--sidebar-border); box-shadow:var(--shadow-sidebar); }
        .sidebar-header { padding:22px 22px 18px; border-bottom:1px solid var(--sidebar-border); display:flex; align-items:center; gap:12px; }
        .sidebar-header img { width:42px; height:42px; object-fit:contain; border-radius:50%; border:2px solid var(--sidebar-border); padding:2px; background:#fff; }
        .sidebar-brand { font-family:'Poppins',sans-serif; font-size:18px; font-weight:700; color:var(--text-primary); line-height:1.2; }
        .sidebar-brand span { color:var(--primary); }
        .sidebar-brand small { display:block; font-size:11px; font-weight:500; color:var(--text-muted); letter-spacing:0.4px; margin-top:2px; text-transform:uppercase; }
        .sidebar-nav { flex:1; padding:18px 12px; overflow-y:auto; }
        .nav-section-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:var(--sidebar-title); padding:12px 14px 8px; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:11px 14px; color:var(--sidebar-text); text-decoration:none; font-size:14px; font-weight:500; border-radius:10px; margin-bottom:4px; transition:var(--transition); position:relative; }
        .nav-item i.nav-icon { width:20px; text-align:center; font-size:15px; }
        .nav-item:hover { background:var(--sidebar-hover); color:var(--sidebar-text-active); }
        .nav-item:hover i.nav-icon { color:var(--primary); }
        .nav-item.active { background:var(--sidebar-active); color:var(--sidebar-text-active); }
        .nav-item.active i.nav-icon { color:var(--primary); }
        .nav-item.active::before { content:''; position:absolute; left:0; top:8px; bottom:8px; width:3px; background:var(--primary); border-radius:0 4px 4px 0; }
        .sidebar-profile { border-top:1px solid var(--sidebar-border); padding:16px 18px; display:flex; align-items:center; gap:12px; }
        .sidebar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:15px; font-weight:700; flex-shrink:0; }
        .sidebar-profile-info { flex:1; min-width:0; }
        .sidebar-profile-info .p-name { font-size:13.5px; font-weight:600; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-profile-info .p-role { font-size:11.5px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-logout { width:34px; height:34px; border-radius:8px; background:var(--danger-light); color:var(--danger); display:flex; align-items:center; justify-content:center; text-decoration:none; font-size:13px; flex-shrink:0; transition:var(--transition); }
        .sidebar-logout:hover { background:var(--danger); color:#fff; }

        /* MAIN & TOPBAR */
        .main { flex:1; margin-left:260px; min-height:100vh; display:flex; flex-direction:column; }
        .topbar { background:var(--bg-card); border-bottom:1px solid var(--border-color); padding:14px 28px; display:flex; align-items:center; justify-content:space-between; gap:16px; position:sticky; top:0; z-index:50; }
        .topbar-left { display:flex; align-items:center; gap:14px; }
        .hamburger { display:none; width:40px; height:40px; border-radius:10px; border:1.5px solid var(--border-color); background:var(--bg-body); color:var(--text-secondary); align-items:center; justify-content:center; cursor:pointer; font-size:15px; }
        .hamburger:hover { border-color:var(--primary); color:var(--primary); }
        .page-title { font-family:'Poppins',sans-serif; font-size:20px; font-weight:700; letter-spacing:-0.4px; }
        .page-subtitle { font-size:13px; color:var(--text-muted); margin-top:2px; }
        .topbar-actions { display:flex; align-items:center; gap:10px; }
        .topbar-btn { width:42px; height:42px; border-radius:50%; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-secondary); display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:15px; transition:var(--transition); text-decoration:none; }
        .topbar-btn:hover { border-color:var(--primary); color:var(--primary); }
        .topbar-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#3b82f6,#8b5cf6); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Poppins',sans-serif; font-size:14px; font-weight:700; box-shadow:0 4px 12px rgba(59,130,246,0.3); cursor:pointer; }

        /* CONTENT */
        .content { padding:28px; flex:1; }
        .back-link { display:inline-flex; align-items:center; gap:8px; color:var(--primary); text-decoration:none; font-size:14px; font-weight:600; margin-bottom:18px; transition:var(--transition); }
        .back-link:hover { color:var(--primary-dark); gap:11px; }

        .alert { padding:13px 16px; border-radius:10px; margin-bottom:20px; font-size:14px; display:flex; align-items:flex-start; gap:10px; line-height:1.5; }
        .alert-success { background: var(--success-light); color:#059669; border:1px solid rgba(16,185,129,0.25); }
        [data-theme="dark"] .alert-success { color:#34d399; }
        .alert-error { background: var(--danger-light); color:#dc2626; border:1px solid rgba(239,68,68,0.25); }
        [data-theme="dark"] .alert-error { color:#f87171; }

        .card { max-width:960px; margin:0 auto; background:var(--bg-card); border:1px solid var(--border-color); border-radius:20px; box-shadow:var(--shadow-lg); overflow:hidden; }
        .card-head { padding:26px 30px; border-bottom:1px solid var(--border-color); background:linear-gradient(135deg, rgba(37,99,235,0.06), rgba(124,58,237,0.04)); }
        .card-head h2 { font-family:'Poppins',sans-serif; font-size:22px; font-weight:700; display:flex; align-items:center; gap:10px; margin-bottom:6px; }
        .card-head h2 i { color:var(--primary); }
        .card-head p { font-size:14px; color:var(--text-muted); }
        .card-body { padding:28px 30px; }

        .section-title { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.7px; color:var(--text-muted); margin:4px 0 14px; padding-bottom:8px; border-bottom:1px dashed var(--border-color); display:flex; align-items:center; gap:8px; }
        .section-title i { color:var(--primary); font-size:12px; }

        .form-row { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
        .form-row-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:18px; }
        .form-group { margin-bottom:18px; }
        .form-group label { display:block; font-size:13.5px; font-weight:600; color:var(--text-primary); margin-bottom:8px; }
        .form-group label .required { color:#ef4444; }
        .form-group label .opt { color:var(--text-muted); font-weight:500; font-size:12px; margin-left:4px; }

        .form-group input, .form-group select, .form-group textarea {
            width:100%; padding:13px 15px;
            border:1.5px solid var(--border-color); border-radius:10px;
            background:var(--bg-alt); color:var(--text-primary);
            font-family:'Inter',sans-serif; font-size:14.5px; outline:none;
            transition:var(--transition);
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-group select { cursor: pointer; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color:var(--primary); background:var(--bg-card); box-shadow:0 0 0 3px rgba(37,99,235,0.1);
        }
        .form-help { font-size:12.5px; color:var(--text-muted); margin-top:6px; }

        .radio-pills { display:flex; flex-wrap:wrap; gap:10px; }
        .radio-pill { position:relative; display:inline-flex; align-items:center; gap:8px; padding:11px 18px; border:1.5px solid var(--border-color); border-radius:10px; cursor:pointer; background: var(--bg-alt); font-size: 13.5px; font-weight:600; color: var(--text-primary); transition: var(--transition); }
        .radio-pill input { position:absolute; opacity:0; pointer-events:none; }
        .radio-pill .dot { width:16px; height:16px; border-radius:50%; border:2px solid var(--border-color); position:relative; transition:var(--transition); flex-shrink:0; }
        .radio-pill .dot::after { content:''; position:absolute; inset:3px; border-radius:50%; background: var(--primary); opacity:0; transform: scale(0.4); transition:var(--transition); }
        .radio-pill:hover { border-color: var(--primary); }
        .radio-pill.selected { border-color: var(--primary); background: var(--primary-light); }
        .radio-pill.selected .dot { border-color: var(--primary); }
        .radio-pill.selected .dot::after { opacity:1; transform: scale(1); }

        .switch-row { display:flex; align-items:center; gap:14px; padding: 14px 18px; background: var(--bg-alt); border: 1.5px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: var(--transition); }
        .switch-row:hover { border-color: var(--primary); }
        .switch-row.on { border-color: var(--primary); background: var(--primary-light); }
        .switch-row .sw { position: relative; width: 46px; height: 26px; border-radius: 50px; background: var(--border-color); transition: var(--transition); flex-shrink: 0; }
        .switch-row .sw::after { content:''; position:absolute; top:3px; left:3px; width: 20px; height:20px; border-radius:50%; background:#fff; box-shadow:0 2px 6px rgba(0,0,0,0.2); transition: var(--transition); }
        .switch-row.on .sw { background: var(--primary); }
        .switch-row.on .sw::after { transform: translateX(20px); }
        .switch-row .sr-text .t { font-size: 14px; font-weight: 700; color: var(--text-primary); }
        .switch-row .sr-text .d { font-size: 12.5px; color: var(--text-muted); margin-top: 2px; }
        .switch-row .sr-state { font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 50px; background: var(--border-color); color: var(--text-secondary); transition: var(--transition); margin-left: auto; }
        .switch-row.on .sr-state { background: var(--primary); color: #fff; }

        .person-block { background: var(--bg-alt); border: 1.5px solid var(--border-color); border-radius: 14px; padding: 18px; margin-bottom: 14px; }
        .person-block .pb-head { display: flex; align-items: center; gap: 10px; font-family: 'Poppins', sans-serif; font-size: 14px; font-weight: 700; color: var(--text-primary); margin-bottom: 14px; }
        .person-block .pb-head i { color: var(--primary); }
        .person-block .pb-head .opt { color: var(--text-muted); font-weight: 500; font-size: 12px; }

        .form-actions { display:flex; gap:12px; justify-content:flex-end; padding-top:20px; border-top:1px solid var(--border-color); margin-top:12px; flex-wrap:wrap; }
        .btn { display:inline-flex; align-items:center; gap:8px; padding:13px 24px; border-radius:10px; font-size:14.5px; font-weight:600; text-decoration:none; cursor:pointer; border:1.5px solid var(--border-color); background:var(--bg-card); color:var(--text-primary); transition:var(--transition); font-family:'Inter',sans-serif; }
        .btn:hover { border-color:var(--primary); color:var(--primary); transform:translateY(-1px); }
        .btn.primary { background:var(--primary); color:#fff; border-color:var(--primary); box-shadow:0 6px 18px rgba(37,99,235,0.32); }
        .btn.primary:hover { background:var(--primary-dark); color:#fff; }

        .overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,0.5); z-index:90; }
        .overlay.show { display:block; }

        @media (max-width: 900px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); }
            .main { margin-left:0; }
            .hamburger { display:flex; }
        }
        @media (max-width: 700px) {
            .form-row, .form-row-3 { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .content { padding:20px 16px; }
            .topbar { padding:12px 16px; }
            .page-title { font-size:17px; }
            .card-body { padding:22px 20px; }
            .card-head { padding:22px 20px; }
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
            <a href="school-students.php" class="nav-item active"><i class="fas fa-user-graduate nav-icon"></i> Students</a>
            <a href="school-teachers.php" class="nav-item"><i class="fas fa-chalkboard-teacher nav-icon"></i> Teachers</a>
            <a href="school-classes.php" class="nav-item"><i class="fas fa-layer-group nav-icon"></i> Classes</a>
            <a href="school-subjects.php" class="nav-item"><i class="fas fa-book nav-icon"></i> Subjects</a>
            <div class="nav-section-title">Communication</div>
            <a href="school-announcements.php" class="nav-item"><i class="fas fa-bullhorn nav-icon"></i> Announcements</a>
            <a href="school-events.php" class="nav-item"><i class="fas fa-calendar-alt nav-icon"></i> Events</a>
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
            <a href="school-logout.php" class="sidebar-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </aside>

    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburger"><i class="fas fa-bars"></i></button>
                <div>
                    <div class="page-title">Edit Student</div>
                    <div class="page-subtitle"><?= htmlspecialchars($school_name); ?></div>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="topbar-btn theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
                <div class="topbar-avatar"><?= htmlspecialchars($initials); ?></div>
            </div>
        </header>

        <main class="content">
            <a href="school-students.php?id=<?= $student_id; ?>" class="back-link"><i class="fas fa-arrow-left"></i> Back to Students</a>

            <?php if ($message !== ""): ?>
                <div class="alert alert-<?= htmlspecialchars($message_type); ?>">
                    <i class="fas <?= $message_type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>" style="margin-top:2px;"></i>
                    <span><?= htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-head">
                    <h2><i class="fas fa-pen"></i> Edit Student Profile</h2>
                    <p>Update the information for <strong><?= htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></strong></p>
                </div>
                <div class="card-body">

                    <form method="POST" action="school-edit-student.php?id=<?= $student_id; ?>" autocomplete="off">

                        <div class="section-title"><i class="fas fa-user"></i> Basic Information</div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>First Name <span class="required">*</span></label>
                                <input type="text" name="first_name" value="<?= htmlspecialchars($f['first_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Last Name <span class="required">*</span></label>
                                <input type="text" name="last_name" value="<?= htmlspecialchars($f['last_name']); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Student Code</label>
                                <input type="text" name="student_code" value="<?= htmlspecialchars($f['student_code']); ?>" placeholder="Auto-generated if blank">
                            </div>
                            <div class="form-group">
                                <label>National ID <span class="opt">(Optional)</span></label>
                                <input type="text" name="id_number" value="<?= htmlspecialchars($f['id_number']); ?>" maxlength="16">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Sex <span class="required">*</span></label>
                                <div class="radio-pills" data-group="sex">
                                    <label class="radio-pill <?= $f['sex'] === 'Male' ? 'selected' : ''; ?>">
                                        <input type="radio" name="sex" value="Male" <?= $f['sex'] === 'Male' ? 'checked' : ''; ?> required>
                                        <span class="dot"></span> Male
                                    </label>
                                    <label class="radio-pill <?= $f['sex'] === 'Female' ? 'selected' : ''; ?>">
                                        <input type="radio" name="sex" value="Female" <?= $f['sex'] === 'Female' ? 'checked' : ''; ?> required>
                                        <span class="dot"></span> Female
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="dob" value="<?= htmlspecialchars($f['dob']); ?>">
                            </div>
                        </div>

                        <div class="section-title" style="margin-top:20px;"><i class="fas fa-graduation-cap"></i> Academic Information</div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Class <span class="required">*</span></label>
                                <select name="class_id" required>
                                    <option value="">— Select Class —</option>
                                    <?php foreach ($classes_all as $c): ?>
                                        <option value="<?= (int)$c['id']; ?>" <?= $f['class_id'] == $c['id'] ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($c['class_name']); ?> (<?= htmlspecialchars($c['level']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Academic Level</label>
                                <select name="academic_level">
                                    <option value="">— Select Level —</option>
                                    <option value="Nursery" <?= $f['academic_level'] === 'Nursery' ? 'selected' : ''; ?>>Nursery</option>
                                    <option value="Primary" <?= $f['academic_level'] === 'Primary' ? 'selected' : ''; ?>>Primary</option>
                                    <option value="O_Level" <?= $f['academic_level'] === 'O_Level' ? 'selected' : ''; ?>>O' Level</option>
                                    <option value="A_Level" <?= $f['academic_level'] === 'A_Level' ? 'selected' : ''; ?>>A' Level</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Academic Year</label>
                                <input type="text" name="academic_year" value="<?= htmlspecialchars($f['academic_year']); ?>" placeholder="e.g. 2026-2027">
                            </div>
                            <div class="form-group">
                                <label>Term</label>
                                <select name="term">
                                    <option value="term_1" <?= $f['term'] === 'term_1' ? 'selected' : ''; ?>>Term 1</option>
                                    <option value="term_2" <?= $f['term'] === 'term_2' ? 'selected' : ''; ?>>Term 2</option>
                                    <option value="term_3" <?= $f['term'] === 'term_3' ? 'selected' : ''; ?>>Term 3</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Index Number <span class="opt">(From Previous School)</span></label>
                                <input type="text" name="index_number" value="<?= htmlspecialchars($f['index_number']); ?>">
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="active" <?= $f['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?= $f['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="section-title" style="margin-top:20px;"><i class="fas fa-users"></i> Parent & Guardian Info</div>

                        <div class="person-block">
                            <div class="pb-head"><i class="fas fa-user-tie"></i> Father Details</div>
                            <div class="form-row-3">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Full Name</label>
                                    <input type="text" name="father_name" value="<?= htmlspecialchars($f['father_name']); ?>">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Phone</label>
                                    <input type="tel" name="father_phone" value="<?= htmlspecialchars($f['father_phone']); ?>">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Email</label>
                                    <input type="email" name="father_email" value="<?= htmlspecialchars($f['father_email']); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="person-block">
                            <div class="pb-head"><i class="fas fa-user-tie"></i> Mother Details</div>
                            <div class="form-row-3">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Full Name</label>
                                    <input type="text" name="mother_name" value="<?= htmlspecialchars($f['mother_name']); ?>">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Phone</label>
                                    <input type="tel" name="mother_phone" value="<?= htmlspecialchars($f['mother_phone']); ?>">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Email</label>
                                    <input type="email" name="mother_email" value="<?= htmlspecialchars($f['mother_email']); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="person-block">
                            <div class="pb-head"><i class="fas fa-user-shield"></i> Guardian Details</div>
                            <div class="form-row-3">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Full Name</label>
                                    <input type="text" name="guardian_name" value="<?= htmlspecialchars($f['guardian_name']); ?>">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Phone</label>
                                    <input type="tel" name="guardian_phone" value="<?= htmlspecialchars($f['guardian_phone']); ?>">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Email</label>
                                    <input type="email" name="guardian_email" value="<?= htmlspecialchars($f['guardian_email']); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="section-title" style="margin-top:20px;"><i class="fas fa-address-book"></i> Contact & Address</div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Student Phone</label>
                                <input type="tel" name="phone" value="<?= htmlspecialchars($f['phone']); ?>">
                            </div>
                            <div class="form-group">
                                <label>Student Email</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($f['email']); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Province</label>
                                <input type="text" name="province" value="<?= htmlspecialchars($f['province']); ?>">
                            </div>
                            <div class="form-group">
                                <label>District</label>
                                <input type="text" name="district" value="<?= htmlspecialchars($f['district']); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Sector</label>
                                <input type="text" name="sector" value="<?= htmlspecialchars($f['sector']); ?>">
                            </div>
                            <div class="form-group">
                                <label>Cell</label>
                                <input type="text" name="cell" value="<?= htmlspecialchars($f['cell']); ?>">
                            </div>
                        </div>

                        <div class="section-title" style="margin-top:20px;"><i class="fas fa-wheelchair"></i> Disability Info</div>
                        
                        <div class="form-group">
                            <div class="switch-row <?= $f['has_disability'] ? 'on' : ''; ?>" id="disabilityRow">
                                <span class="sw"></span>
                                <div class="sr-text">
                                    <div class="t">Has a disability?</div>
                                </div>
                                <span class="sr-state"><?= $f['has_disability'] ? 'YES' : 'NO'; ?></span>
                            </div>
                            <input type="checkbox" name="has_disability" id="has_disability" <?= $f['has_disability'] ? 'checked' : ''; ?> style="display:none;">
                        </div>
                        
                        <div class="form-group" id="disabilityDetailsWrap" style="<?= $f['has_disability'] ? '' : 'display:none;'; ?>">
                            <label>Disability Details</label>
                            <textarea name="disability_details"><?= htmlspecialchars($f['disability_details']); ?></textarea>
                        </div>

                        <div class="form-actions">
                            <a href="school-view-student.php?id=<?= $student_id; ?>" class="btn">Cancel</a>
                            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Save Changes</button>
                        </div>

                    </form>

                </div>
            </div>
        </main>
    </div>
</div>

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

    // RADIO PILLS
    document.querySelectorAll('.radio-pills').forEach(function (group) {
        group.querySelectorAll('.radio-pill').forEach(function (pill) {
            pill.addEventListener('click', function () {
                group.querySelectorAll('.radio-pill').forEach(p => p.classList.remove('selected'));
                pill.classList.add('selected');
                const radio = pill.querySelector('input');
                if (radio) radio.checked = true;
            });
        });
    });

    // DISABILITY SWITCH
    (function () {
        const row = document.getElementById('disabilityRow');
        const state = row.querySelector('.sr-state');
        const input = document.getElementById('has_disability');
        const wrap = document.getElementById('disabilityDetailsWrap');

        row.addEventListener('click', function () {
            const next = !input.checked;
            input.checked = next;
            row.classList.toggle('on', next);
            state.textContent = next ? 'YES' : 'NO';
            wrap.style.display = next ? '' : 'none';
        });
    })();
</script>

</body>
</html>