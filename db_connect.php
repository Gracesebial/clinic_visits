<?php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'clinic_visits';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("<div style='background:#f8d7da;color:#721c24;padding:20px;border-radius:10px;text-align:center;font-family:sans-serif;'>
        <h3>⚠️ Database Connection Failed</h3>
        <p>" . mysqli_connect_error() . "</p>
        <p>Please check your XAMPP/MySQL server and database settings.</p>
    </div>");
}

mysqli_set_charset($conn, "utf8mb4");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
?>