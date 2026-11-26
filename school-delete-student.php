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
| MOVE TO RECYCLE BIN (Soft Delete)
|--------------------------------------------------------------------------
| 1. Insert the exact row into students_deleted
| 2. Delete the row from students
*/
mysqli_begin_transaction($conn);

try {
    // Build the INSERT statement dynamically based on the columns we fetched
    $columns = array_keys($student);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $col_string = implode(', ', array_map(fn($c) => "`$c`", $columns));
    
    $sql_insert = "INSERT INTO students_deleted ($col_string) VALUES ($placeholders)";
    $insert_stmt = mysqli_prepare($conn, $sql_insert);
    
    if (!$insert_stmt) throw new Exception(mysqli_error($conn));
    
    // Bind parameters dynamically
    $types = str_repeat('s', count($columns));
    $values = array_values($student);
    mysqli_stmt_bind_param($insert_stmt, $types, ...$values);
    
    if (!mysqli_stmt_execute($insert_stmt)) {
        throw new Exception(mysqli_error($conn));
    }
    mysqli_stmt_close($insert_stmt);

    // Now delete from the main table
    $del_stmt = mysqli_prepare($conn, "DELETE FROM students WHERE id = ? AND school_id = ?");
    if (!$del_stmt) throw new Exception(mysqli_error($conn));
    
    mysqli_stmt_bind_param($del_stmt, "ii", $student_id, $school_id);
    if (!mysqli_stmt_execute($del_stmt)) {
        throw new Exception(mysqli_error($conn));
    }
    mysqli_stmt_close($del_stmt);

    mysqli_commit($conn);
    
    // Redirect to students list with success message
    header("Location: school-students.php?deleted=1");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    header("Location: school-students.php?error=" . urlencode("Could not delete student: " . $e->getMessage()));
    exit;
}