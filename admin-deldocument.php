<?php
// ============================================================
//  admin_delete_document.php — NIBS Portal (Admin)
//  Deletes a student document: removes the physical file from
//  the /uploads/ directory and the row from the `documents` table.
//  Expects POST: id, file_name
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
$id        = intval($_POST['id']        ?? 0);
$file_name = basename(trim($_POST['file_name'] ?? '')); // basename() prevents directory traversal

if ($id <= 0 || empty($file_name)) {
    $_SESSION['flash_error'] = "Invalid document ID or file name.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 4. Confirm the document record exists in DB and belongs to a real entry
$check = mysqli_prepare($conn,
    "SELECT d.file_name, s.username AS student_name
     FROM documents d
     LEFT JOIN students s ON d.adm_no = s.adm_no
     WHERE d.id = ? LIMIT 1"
);
mysqli_stmt_bind_param($check, "i", $id);
mysqli_stmt_execute($check);
$check_result = mysqli_stmt_get_result($check);
$doc = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check);

if (!$doc) {
    $_SESSION['flash_error'] = "Document record not found.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 5. Delete the physical file from disk
$file_path = __DIR__ . '/uploads/' . $file_name;
if (!empty($file_name) && file_exists($file_path)) {
    if (!unlink($file_path)) {
        // Log failure but continue to remove the DB record
        error_log("admin_delete_document: Could not delete file at $file_path");
    }
}

// ── 6. Delete the database record
$stmt = mysqli_prepare($conn, "DELETE FROM documents WHERE id = ?");
if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $id);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 7. Feedback & redirect
if ($success && mysqli_affected_rows($conn) > 0) {
    $owner = $doc['student_name'] ?? 'unknown student';
    $_SESSION['flash_success'] = "Document \"{$file_name}\" uploaded by {$owner} has been deleted.";
} else {
    $_SESSION['flash_error'] = "Failed to delete document record. Please try again.";
}

header("Location: admin-dashboard.php");
exit();