<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admno'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = $_POST['id'];
    $file_name = $_POST['file_name'];

    $file_path = "uploads/" . $file_name;

    // delete file from folder
    if (file_exists($file_path)) {
        unlink($file_path);
    }

    // delete from database
    $sql = "DELETE FROM documents WHERE id='$id'";

    if (mysqli_query($conn, $sql)) {
        echo "<script>
            alert('Document deleted successfully');
            window.location='dashboard.php';
        </script>";
    } else {
        echo "Error deleting record: " . mysqli_error($conn);
    }
}
?>