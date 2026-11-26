<?php
require_once 'db.php';
require_once '_school-auth.php';

/*
|--------------------------------------------------------------------------
| VALIDATE ID
|--------------------------------------------------------------------------
*/
$student_id = (int)($_GET['id'] ?? 0);
if ($student_id <= 0) {
    header("Location: school-students.php?error=" . urlencode("Invalid student ID."));
    exit;
}

/*
|--------------------------------------------------------------------------
| CHECK IF STUDENT EXISTS & BELONGS TO THIS SCHOOL
|--------------------------------------------------------------------------
*/
$stmt = mysqli_prepare($conn, "SELECT id, status, first_name, last_name FROM students WHERE id = ? AND school_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $student_id, $school_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$student) {
    header("Location: school-students.php?error=" . urlencode("Student not found."));
    exit;
}

if ($student['status'] === 'inactive') {
    header("Location: school-students.php?error=" . urlencode("Student is already inactive."));
    exit;
}

/*
|--------------------------------------------------------------------------
| UPDATE STATUS TO INACTIVE
|--------------------------------------------------------------------------
*/
$upd = mysqli_prepare($conn, "UPDATE students SET status = 'inactive' WHERE id = ? AND school_id = ?");
if ($upd) {
    mysqli_stmt_bind_param($upd, "ii", $student_id, $school_id);
    if (mysqli_stmt_execute($upd)) {
        mysqli_stmt_close($upd);
        header("Location: school-students.php?deactivated=1");
        exit;
    } else {
        mysqli_stmt_close($upd);
        header("Location: school-students.php?error=" . urlencode("Could not deactivate student. Database error."));
        exit;
    }
} else {
    header("Location: school-students.php?error=" . urlencode("Database preparation error."));
    exit;
}