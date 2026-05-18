<?php
$conn = mysqli_connect('localhost', 'root', '', 'clinic_visits');

if ($conn) {
    echo "✅ Connected sa database!";
} else {
    echo "❌ Failed: " . mysqli_connect_error();
}
?>