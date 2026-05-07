<?php
// ============================================================
//  admin_delete_student.php — NIBS Portal (Admin)
//  Permanently deletes a student and all their associated
//  records: applications, documents (files + DB rows),
//  and evaluations.
//  Expects POST: adm_no
// ============================================================
session_start();
include 'db.php';

// ── 1. Admin-only guard
if (!isset($_SESSION['admno']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ── 2. Accept POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: admin-dashboard.php");
    exit();
}

// ── 3. Sanitise input
$adm_no = trim($_POST['adm_no'] ?? '');

if (empty($adm_no)) {
    $_SESSION['flash_error'] = "No admission number provided.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 4. Confirm student exists & grab their name for the flash message
$check = mysqli_prepare($conn, "SELECT username FROM students WHERE adm_no = ? LIMIT 1");
mysqli_stmt_bind_param($check, "s", $adm_no);
mysqli_stmt_execute($check);
$check_result = mysqli_stmt_get_result($check);
$student = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check);

if (!$student) {
    $_SESSION['flash_error'] = "Student with admission number \"$adm_no\" not found.";
    header("Location: admin-dashboard.php");
    exit();
}

$student_name = $student['username'];

// ── 5. Delete uploaded document files from disk first
$docs = mysqli_prepare($conn, "SELECT file_name FROM documents WHERE adm_no = ?");
mysqli_stmt_bind_param($docs, "s", $adm_no);
mysqli_stmt_execute($docs);
$docs_result = mysqli_stmt_get_result($docs);

while ($doc = mysqli_fetch_assoc($docs_result)) {
    $file_path = __DIR__ . '/uploads/' . $doc['file_name'];
    if (!empty($doc['file_name']) && file_exists($file_path)) {
        unlink($file_path);
    }
}
mysqli_stmt_close($docs);

// ── 6. Delete related DB records (cascade manually)
$tables = ['documents', 'applications', 'evaluations'];
foreach ($tables as $table) {
    $del = mysqli_prepare($conn, "DELETE FROM $table WHERE adm_no = ?");
    mysqli_stmt_bind_param($del, "s", $adm_no);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);
}

// ── 7. Delete the student record itself
$stmt = mysqli_prepare($conn, "DELETE FROM students WHERE adm_no = ?");
if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $adm_no);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 8. Feedback & redirect
if ($success && mysqli_affected_rows($conn) > 0) {
    $_SESSION['flash_success'] = "Student \"$student_name\" ($adm_no) and all associated records have been deleted.";
} else {
    $_SESSION['flash_error'] = "Failed to delete student. Please try again.";
}

header("Location: admin-dashboard.php");
exit();