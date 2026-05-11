<?php
$servername = "localhost";
$username   = "root";
$password   = "";
$database   = "login_system";  // ← exact DB name jo tumne banaya

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}
?>
