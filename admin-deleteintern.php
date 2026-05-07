<?php
// ============================================================
//  admin_delete_internship.php — NIBS Portal (Admin)
//  Deletes an internship listing from the `internships` table.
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
    $_SESSION['flash_error'] = "Invalid internship ID.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 4. Confirm listing exists & grab its title for the flash message
$check = mysqli_prepare($conn, "SELECT title, company FROM internships WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($check, "i", $id);
mysqli_stmt_execute($check);
$check_result = mysqli_stmt_get_result($check);
$listing = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check);

if (!$listing) {
    $_SESSION['flash_error'] = "Internship listing not found.";
    header("Location: admin-dashboard.php");
    exit();
}

$listing_label = "\"{$listing['title']}\" at \"{$listing['company']}\"";

// ── 5. Delete the listing
$stmt = mysqli_prepare($conn, "DELETE FROM internships WHERE id = ?");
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
    $_SESSION['flash_success'] = "Internship listing $listing_label has been deleted.";
} else {
    $_SESSION['flash_error'] = "Failed to delete the internship listing. Please try again.";
}

header("Location: admin-dashboard.php");
exit();