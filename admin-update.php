<?php
// ============================================================
//  admin_update_status.php — NIBS Portal (Admin)
//  Updates the status of a student internship application.
//  Accepted statuses: Pending | Under Review | Approved | Rejected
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

// ── 3. Sanitise & validate inputs
$app_id = isset($_POST['app_id']) ? intval($_POST['app_id']) : 0;
$status  = trim($_POST['status'] ?? '');

$allowed_statuses = ['Pending', 'Under Review', 'Approved', 'Rejected'];

if ($app_id <= 0 || !in_array($status, $allowed_statuses)) {
    $_SESSION['flash_error'] = "Invalid application ID or status.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 4. Run the update
$stmt = mysqli_prepare($conn, "UPDATE applications SET status = ? WHERE id = ?");
if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "si", $status, $app_id);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 5. Feedback & redirect
if ($success && mysqli_affected_rows($conn) >= 0) {
    $_SESSION['flash_success'] = "Application #$app_id status updated to \"$status\".";
} else {
    $_SESSION['flash_error'] = "Could not update application status. Please try again.";
}

header("Location: admin-dashboard.php");
exit();