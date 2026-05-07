<?php
// ============================================================
//  admin_edit_internship.php — NIBS Portal (Admin)
//  Updates an existing internship listing.
//  Expects POST: id (key), company, title, location, type,
//                deadline, description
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
$id          = intval($_POST['id']          ?? 0);
$company     = trim($_POST['company']       ?? '');
$title       = trim($_POST['title']         ?? '');
$location    = trim($_POST['location']      ?? '');
$type        = trim($_POST['type']          ?? '');
$deadline    = trim($_POST['deadline']      ?? '');
$description = trim($_POST['description']   ?? '');

// ── 4. Required field validation
if ($id <= 0 || empty($company) || empty($title)) {
    $_SESSION['flash_error'] = "A valid internship ID, company name, and position title are required.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 5. Validate type
$allowed_types = ['Full-time', 'Part-time', 'Remote', 'Hybrid'];
if (!empty($type) && !in_array($type, $allowed_types)) {
    $_SESSION['flash_error'] = "Invalid internship type selected.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 6. Validate deadline format if provided
if (!empty($deadline) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
    $_SESSION['flash_error'] = "Invalid deadline date format.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 7. Confirm the internship listing exists
$check = mysqli_prepare($conn, "SELECT id FROM internships WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($check, "i", $id);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

if (mysqli_stmt_num_rows($check) === 0) {
    mysqli_stmt_close($check);
    $_SESSION['flash_error'] = "Internship listing not found.";
    header("Location: admin-dashboard.php");
    exit();
}
mysqli_stmt_close($check);

// ── 8. Run the update
$stmt = mysqli_prepare($conn,
    "UPDATE internships
     SET company = ?, title = ?, location = ?, type = ?, deadline = ?, description = ?
     WHERE id = ?"
);

if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "ssssssi",
    $company, $title, $location, $type, $deadline, $description, $id
);

$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 9. Feedback & redirect
if ($success) {
    $_SESSION['flash_success'] = "Internship listing \"$title\" at \"$company\" updated successfully.";
} else {
    $_SESSION['flash_error'] = "Failed to update internship listing. Please try again.";
}

header("Location: admin-dashboard.php");
exit();