<?php
// EDIT THESE 4 LINES TO MATCH YOUR XAMPP SETUP
$db_host = "localhost";
$db_user = "root";       // XAMPP default
$db_pass = "";           // XAMPP default is empty
$db_name = "campusone";

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die("
    <div style='font-family:sans-serif;padding:40px;background:#fdecea;color:#b71c1c;border-radius:8px;margin:40px auto;max-width:500px;'>
        <h2>Database Connection Failed</h2>
        <p>" . mysqli_connect_error() . "</p>
        <hr style='margin:16px 0;border-color:#f5c6c6'>
        <p><strong>Fix:</strong></p>
        <ol style='line-height:2'>
            <li>Make sure XAMPP is running (Apache + MySQL green)</li>
            <li>Run <code>db_setup.sql</code> in phpMyAdmin</li>
            <li>Check username/password in <code>config.php</code></li>
        </ol>
    </div>");
}

session_start();
?>
