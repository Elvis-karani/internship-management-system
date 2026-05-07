<?php
// ============================================================
//  admin_update_profile.php — NIBS Portal (Admin)
//  Updates the admin's display name and email address.
//  Also refreshes the session variables so the topbar/sidebar
//  reflect the new name immediately without re-login.
//  Expects POST: admin_id, admin_name, admin_email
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
$admin_id    = intval($_POST['admin_id']    ?? 0);
$admin_name  = trim($_POST['admin_name']   ?? '');
$admin_email = trim($_POST['admin_email']  ?? '');

// ── 4. Validate
if ($admin_id <= 0 || empty($admin_name) || empty($admin_email)) {
    $_SESSION['flash_error'] = "Name and email address are required.";
    header("Location: admin-dashboard.php");
    exit();
}

if (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = "Please enter a valid email address.";
    header("Location: admin-dashboard.php");
    exit();
}

// Prevent editing another admin's profile via tampered POST
if ($admin_id !== (int) $_SESSION['admin_id']) {
    $_SESSION['flash_error'] = "You are not authorised to edit this profile.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 5. Check email uniqueness (exclude current admin)
$emailCheck = mysqli_prepare($conn,
    "SELECT id FROM admins WHERE email = ? AND id != ? LIMIT 1"
);
mysqli_stmt_bind_param($emailCheck, "si", $admin_email, $admin_id);
mysqli_stmt_execute($emailCheck);
mysqli_stmt_store_result($emailCheck);

if (mysqli_stmt_num_rows($emailCheck) > 0) {
    mysqli_stmt_close($emailCheck);
    $_SESSION['flash_error'] = "That email address is already in use by another admin account.";
    header("Location: admin-dashboard.php");
    exit();
}
mysqli_stmt_close($emailCheck);

// ── 6. Run the update
$stmt = mysqli_prepare($conn,
    "UPDATE admins SET name = ?, email = ? WHERE id = ?"
);

if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "ssi", $admin_name, $admin_email, $admin_id);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 7. Refresh session so sidebar/topbar update without re-login
if ($success) {
    $_SESSION['admin_name']  = $admin_name;
    $_SESSION['admin_email'] = $admin_email;
    $_SESSION['flash_success'] = "Your profile has been updated successfully.";
} else {
    $_SESSION['flash_error'] = "Failed to update profile. Please try again.";
}

header("Location: admin-dashboard.php");
exit();