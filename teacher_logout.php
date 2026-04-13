<?php
require 'config.php';
// Destroy teacher session only
unset($_SESSION['teacher_id'], $_SESSION['teacher_name'], $_SESSION['teacher_sub']);
// Clear teacher cookie
setcookie('campus_teacher', '', time() - 3600, '/');
session_destroy();
header('Location: teacher_login.php');
exit;
?>
