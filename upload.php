<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admno'])) {
    header("Location: login.php");
    exit();
}

if (isset($_POST['upload'])) {

    $admno = $_SESSION['admno'];

    $file = $_FILES['file'];
    $filename = $file['name'];
    $tmp = $file['tmp_name'];

    $folder = "uploads/" . $filename;

    // allow only specific types
    $allowed = ['pdf','doc','docx','jpg','png'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        echo "<script>alert('Invalid file type'); window.history.back();</script>";
        exit();
    }

    // move file
    if (move_uploaded_file($tmp, $folder)) {

        $sql = "INSERT INTO documents (adm_no, file_name, file_type)
                VALUES ('$admno', '$filename', '$ext')";

        mysqli_query($conn, $sql);

        echo "<script>alert('Upload successful'); window.location='dashboard.php';</script>";

    } else {
        echo "Upload failed";
    }
}
?>