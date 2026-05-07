<?php
// ============================================================
//  admin_add_evaluation.php — NIBS Portal (Admin)
//  Inserts a new student evaluation into the `evaluations` table.
//  Expects POST: adm_no, eval_title, evaluated_by, score,
//                eval_date, comments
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

// ── 3. Sanitise inputs
$adm_no       = trim($_POST['adm_no']       ?? '');
$eval_title   = trim($_POST['eval_title']   ?? '');
$evaluated_by = trim($_POST['evaluated_by'] ?? '');
$score        = intval($_POST['score']      ?? 0);
$eval_date    = trim($_POST['eval_date']    ?? '');
$comments     = trim($_POST['comments']     ?? '');

// ── 4. Required field validation
if (empty($adm_no) || empty($eval_title) || empty($evaluated_by) || empty($eval_date)) {
    $_SESSION['flash_error'] = "Student, evaluation title, evaluated by, and date are all required.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 5. Validate score range
if ($score < 1 || $score > 5) {
    $_SESSION['flash_error'] = "Score must be between 1 and 5.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 6. Validate date format (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eval_date)) {
    $_SESSION['flash_error'] = "Invalid evaluation date format.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 7. Confirm the student exists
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

// ── 8. Insert the evaluation
$stmt = mysqli_prepare($conn,
    "INSERT INTO evaluations (adm_no, eval_title, evaluated_by, score, eval_date, comments)
     VALUES (?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "sssiss",
    $adm_no, $eval_title, $evaluated_by, $score, $eval_date, $comments
);

$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 9. Feedback & redirect
if ($success) {
    $_SESSION['flash_success'] = "Evaluation \"$eval_title\" for {$student['username']} submitted successfully.";
} else {
    $_SESSION['flash_error'] = "Failed to submit evaluation. Please try again.";
}

header("Location: admin-dashboard.php");
exit();