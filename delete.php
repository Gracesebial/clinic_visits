<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("<div style='background:#f8d7da;color:#721c24;padding:20px;border-radius:10px;text-align:center;font-family:sans-serif;'>
        <h3>⚠️ Invalid Record ID</h3>
        <p>The record ID provided is not valid.</p>
        <a href='view.php' style='color:#721c24;'>← Back to Records</a>
    </div>");
}

$id = intval($_GET['id']);

$stmt = mysqli_prepare($conn, "SELECT id, patient_name FROM visits WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$check = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($check) == 0) {
    die("<div style='background:#f8d7da;color:#721c24;padding:20px;border-radius:10px;text-align:center;font-family:sans-serif;'>
        <h3>⚠️ Record Not Found</h3>
        <p>The record you are trying to delete does not exist.</p>
        <a href='view.php' style='color:#721c24;'>← Back to Records</a>
    </div>");
}

$record = mysqli_fetch_assoc($check);
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "DELETE FROM visits WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);

if(mysqli_stmt_execute($stmt)) {
    header("Location: view.php?deleted=1&patient=" . urlencode($record['patient_name']));
    exit();
} else {
    die("<div style='background:#f8d7da;color:#721c24;padding:20px;border-radius:10px;text-align:center;font-family:sans-serif;'>
        <h3>⚠️ Delete Failed</h3>
        <p>" . mysqli_error($conn) . "</p>
        <a href='view.php' style='color:#721c24;'>← Back to Records</a>
    </div>");
}
mysqli_stmt_close($stmt);
?>