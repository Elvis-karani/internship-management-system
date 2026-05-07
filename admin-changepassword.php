<?php
// ============================================================
//  admin_change_password.php — NIBS Portal (Admin)
//  Verifies the admin's current password then updates it
//  to a new securely hashed value.
//  Expects POST: admin_id, current_password,
//                new_password, confirm_password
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
$admin_id        = intval($_POST['admin_id']        ?? 0);
$current_password = trim($_POST['current_password'] ?? '');
$new_password     = trim($_POST['new_password']     ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');

// ── 4. Basic validation
if ($admin_id <= 0 || empty($current_password) || empty($new_password) || empty($confirm_password)) {
    $_SESSION['flash_error'] = "All password fields are required.";
    header("Location: admin-dashboard.php");
    exit();
}

// Prevent tampering with another admin's password via forged POST
if ($admin_id !== (int) $_SESSION['admin_id']) {
    $_SESSION['flash_error'] = "You are not authorised to change this password.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 5. New password strength check
if (strlen($new_password) < 8) {
    $_SESSION['flash_error'] = "New password must be at least 8 characters long.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 6. Confirm passwords match
if ($new_password !== $confirm_password) {
    $_SESSION['flash_error'] = "New password and confirmation do not match.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 7. Fetch current hashed password from DB
$fetch = mysqli_prepare($conn, "SELECT password FROM admins WHERE id = ? LIMIT 1");
if (!$fetch) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($fetch, "i", $admin_id);
mysqli_stmt_execute($fetch);
$fetch_result = mysqli_stmt_get_result($fetch);
$admin_row    = mysqli_fetch_assoc($fetch_result);
mysqli_stmt_close($fetch);

if (!$admin_row) {
    $_SESSION['flash_error'] = "Admin account not found.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 8. Verify current password against stored hash
if (!password_verify($current_password, $admin_row['password'])) {
    $_SESSION['flash_error'] = "Your current password is incorrect.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 9. Prevent reusing the same password
if (password_verify($new_password, $admin_row['password'])) {
    $_SESSION['flash_error'] = "New password must be different from your current password.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 10. Hash the new password and update
$new_hash = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare($conn, "UPDATE admins SET password = ? WHERE id = ?");
if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "si", $new_hash, $admin_id);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 11. Feedback & redirect
if ($success && mysqli_affected_rows($conn) > 0) {
    $_SESSION['flash_success'] = "Password updated successfully. Please use your new password on your next login.";
} else {
    $_SESSION['flash_error'] = "Failed to update password. Please try again.";
}

header("Location: admin-dashboard.php");
exit();