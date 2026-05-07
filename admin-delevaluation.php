<?php
// ============================================================
//  admin_delete_eval.php — NIBS Portal (Admin)
//  Deletes a single evaluation record from the `evaluations` table.
//  Expects POST: id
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
$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['flash_error'] = "Invalid evaluation ID.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 4. Confirm record exists & grab title for flash message
$check = mysqli_prepare($conn,
    "SELECT e.eval_title, s.username AS student_name
     FROM evaluations e
     LEFT JOIN students s ON e.adm_no = s.adm_no
     WHERE e.id = ? LIMIT 1"
);
mysqli_stmt_bind_param($check, "i", $id);
mysqli_stmt_execute($check);
$check_result = mysqli_stmt_get_result($check);
$eval = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check);

if (!$eval) {
    $_SESSION['flash_error'] = "Evaluation record not found.";
    header("Location: admin-dashboard.php");
    exit();
}

$eval_label = "\"{$eval['eval_title']}\" for {$eval['student_name']}";

// ── 5. Delete the evaluation
$stmt = mysqli_prepare($conn, "DELETE FROM evaluations WHERE id = ?");
if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $id);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 6. Feedback & redirect
if ($success && mysqli_affected_rows($conn) > 0) {
    $_SESSION['flash_success'] = "Evaluation $eval_label has been deleted.";
} else {
    $_SESSION['flash_error'] = "Failed to delete evaluation. Please try again.";
}

header("Location: admin-dashboard.php");
exit();