<?php
// header.php — included at top of every page
// session_start() is called in config.php already
$current = basename($_SERVER['PHP_SELF']);
$logged_in = isset($_SESSION['student_id']);
$student_name = $_SESSION['name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusOne</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
  <span class="brand">Campus<span>One</span></span>

  <?php if ($logged_in): ?>
  <a href="dashboard.php" class="<?= $current=='dashboard.php'  ? 'active':'' ?>">Dashboard</a>
  <a href="results.php"   class="<?= $current=='results.php'    ? 'active':'' ?>">Results</a>
  <a href="quiz.php"      class="<?= $current=='quiz.php'       ? 'active':'' ?>">Quiz</a>
  <a href="events.php"    class="<?= $current=='events.php'     ? 'active':'' ?>">Events</a>
  <a href="attendance.php"class="<?= $current=='attendance.php' ? 'active':'' ?>">Attendance</a>
  <div class="nav-right">
    <span class="nav-user"><?= htmlspecialchars($student_name) ?></span>
    <a href="logout.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;">Logout</a>
  </div>
  <?php else: ?>
  <div class="nav-right">
    <a href="index.php" class="btn btn-red btn-sm">Login</a>
  </div>
  <?php endif; ?>
</nav>
