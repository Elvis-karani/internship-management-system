<?php
// ============================================================
//  admin_add_student.php — NIBS Portal (Admin)
//  Inserts a new student record into the `students` table.
//  Expects POST: username, adm_no, email, phone, programme,
//                year_of_study, password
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
$username     = trim($_POST['username']      ?? '');
$adm_no       = trim($_POST['adm_no']        ?? '');
$email        = trim($_POST['email']         ?? '');
$phone        = trim($_POST['phone']         ?? '');
$programme    = trim($_POST['programme']     ?? '');
$year_of_study = intval($_POST['year_of_study'] ?? 1);
$password     = trim($_POST['password']      ?? '');

// ── 4. Required field validation
if (empty($username) || empty($adm_no) || empty($email) || empty($password)) {
    $_SESSION['flash_error'] = "Full name, admission number, email, and password are required.";
    header("Location: admin-dashboard.php");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = "Please enter a valid email address.";
    header("Location: admin-dashboard.php");
    exit();
}

if (strlen($password) < 6) {
    $_SESSION['flash_error'] = "Password must be at least 6 characters.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 5. Check for duplicate admission number or email
$check = mysqli_prepare($conn, "SELECT id FROM students WHERE adm_no = ? OR email = ? LIMIT 1");
mysqli_stmt_bind_param($check, "ss", $adm_no, $email);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

if (mysqli_stmt_num_rows($check) > 0) {
    mysqli_stmt_close($check);
    $_SESSION['flash_error'] = "A student with that admission number or email already exists.";
    header("Location: admin-dashboard.php");
    exit();
}
mysqli_stmt_close($check);

// ── 6. Hash the password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// ── 7. Insert student record
$stmt = mysqli_prepare($conn,
    "INSERT INTO students (username, adm_no, email, phone, programme, year_of_study, password)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "sssssss",
    $username, $adm_no, $email, $phone, $programme, $year_of_study, $hashed_password
);

$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 8. Feedback & redirect
if ($success) {
    $_SESSION['flash_success'] = "Student \"$username\" ($adm_no) added successfully.";
} else {
    $_SESSION['flash_error'] = "Failed to add student. Please try again.";
}

header("Location: admin-dashboard.php");
exit();