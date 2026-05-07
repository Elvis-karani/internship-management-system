<?php
// ============================================================
//  admin_edit_student.php — NIBS Portal (Admin)
//  Updates an existing student's editable fields.
//  Expects POST: adm_no (key), username, email, phone,
//                programme, year_of_study
//  Password is NOT changed here — use admin_change_password.php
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
$adm_no        = trim($_POST['adm_no']         ?? '');
$username      = trim($_POST['username']       ?? '');
$email         = trim($_POST['email']          ?? '');
$phone         = trim($_POST['phone']          ?? '');
$programme     = trim($_POST['programme']      ?? '');
$year_of_study = intval($_POST['year_of_study'] ?? 1);

// ── 4. Required field validation
if (empty($adm_no) || empty($username) || empty($email)) {
    $_SESSION['flash_error'] = "Admission number, full name, and email are required.";
    header("Location: admin-dashboard.php");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = "Please enter a valid email address.";
    header("Location: admin-dashboard.php");
    exit();
}

// ── 5. Make sure the student actually exists
$check = mysqli_prepare($conn, "SELECT id FROM students WHERE adm_no = ? LIMIT 1");
mysqli_stmt_bind_param($check, "s", $adm_no);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

if (mysqli_stmt_num_rows($check) === 0) {
    mysqli_stmt_close($check);
    $_SESSION['flash_error'] = "Student with admission number \"$adm_no\" not found.";
    header("Location: admin-dashboard.php");
    exit();
}
mysqli_stmt_close($check);

// ── 6. Check email uniqueness (exclude the current student)
$emailCheck = mysqli_prepare($conn,
    "SELECT id FROM students WHERE email = ? AND adm_no != ? LIMIT 1"
);
mysqli_stmt_bind_param($emailCheck, "ss", $email, $adm_no);
mysqli_stmt_execute($emailCheck);
mysqli_stmt_store_result($emailCheck);

if (mysqli_stmt_num_rows($emailCheck) > 0) {
    mysqli_stmt_close($emailCheck);
    $_SESSION['flash_error'] = "That email address is already used by another student.";
    header("Location: admin-dashboard.php");
    exit();
}
mysqli_stmt_close($emailCheck);

// ── 7. Run the update
$stmt = mysqli_prepare($conn,
    "UPDATE students
     SET username = ?, email = ?, phone = ?, programme = ?, year_of_study = ?
     WHERE adm_no = ?"
);

if (!$stmt) {
    $_SESSION['flash_error'] = "Database error: " . mysqli_error($conn);
    header("Location: admin-dashboard.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "ssssss",
    $username, $email, $phone, $programme, $year_of_study, $adm_no
);

$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ── 8. Feedback & redirect
if ($success) {
    $_SESSION['flash_success'] = "Student \"$username\" ($adm_no) updated successfully.";
} else {
    $_SESSION['flash_error'] = "Failed to update student. Please try again.";
}

header("Location: admin-dashboard.php");
exit();