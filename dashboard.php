<?php
require 'config.php';
if (!isset($_SESSION['student_id'])) { header('Location: index.php'); exit; }

$sid = $_SESSION['student_id'];

// Get result summary
$res = mysqli_query($conn, "SELECT SUM(marks) as total, SUM(max_marks) as max FROM results WHERE student_id='$sid'");
$summary = mysqli_fetch_assoc($res);
$avg_pct = ($summary['max'] > 0) ? round(($summary['total']/$summary['max'])*100) : 0;

// Count registered events
$ev = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM event_registrations WHERE student_id='$sid'"));
$reg_count = $ev['c'];

require 'header.php';
?>

<div class="container">

  <!-- Welcome banner -->
  <div class="card" style="background:linear-gradient(135deg,#0d1b6e,#1a2fa0);color:#fff;border:none;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
      <div>
        <p style="font-size:13px;opacity:0.75;margin-bottom:4px;">Welcome back,</p>
        <h2 style="color:#fff;font-size:22px;border:none;padding:0;margin:0;">
          <?= htmlspecialchars($_SESSION['name']) ?>
        </h2>
        <p style="opacity:0.75;font-size:13px;margin-top:6px;">
          ID: <strong><?= $sid ?></strong> &nbsp;|&nbsp;
          <?= htmlspecialchars($_SESSION['branch']) ?> &nbsp;|&nbsp;
          <?= htmlspecialchars($_SESSION['year']) ?>
        </p>
      </div>
      <div style="background:rgba(255,255,255,0.12);border-radius:8px;padding:10px 18px;text-align:center;">
        <div style="font-size:11px;opacity:0.75;">Academic Year</div>
        <div style="font-size:16px;font-weight:700;">2024–25</div>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-box">
      <div class="num">5</div>
      <div class="lbl">Subjects</div>
    </div>
    <div class="stat-box red">
      <div class="num"><?= $avg_pct ?>%</div>
      <div class="lbl">Avg. Score</div>
    </div>
    <div class="stat-box">
      <div class="num">78%</div>
      <div class="lbl">Attendance</div>
    </div>
    <div class="stat-box">
      <div class="num"><?= $reg_count ?></div>
      <div class="lbl">Events Joined</div>
    </div>
  </div>

  <!-- Quick access -->
  <div class="dash-grid">
    <a href="results.php" class="card" style="cursor:pointer;text-decoration:none;">
      <h2>📋 Result Portal</h2>
      <p style="font-size:14px;color:#6b7280;">View subject-wise marks and grades from the database.</p>
      <p style="color:#0d1b6e;font-size:13px;font-weight:600;margin-top:12px;">View Results →</p>
    </a>
    <a href="quiz.php" class="card" style="cursor:pointer;text-decoration:none;">
      <h2>🧠 Online Quiz</h2>
      <p style="font-size:14px;color:#6b7280;">Test your knowledge with 10 web development questions.</p>
      <p style="color:#c0392b;font-size:13px;font-weight:600;margin-top:12px;">Start Quiz →</p>
    </a>
    <a href="events.php" class="card" style="cursor:pointer;text-decoration:none;">
      <h2>🎉 Events</h2>
      <p style="font-size:14px;color:#6b7280;">Browse and register for upcoming college events.</p>
      <p style="color:#0d1b6e;font-size:13px;font-weight:600;margin-top:12px;">View Events →</p>
    </a>
    <a href="attendance.php" class="card" style="cursor:pointer;text-decoration:none;">
      <h2>📅 Attendance</h2>
      <p style="font-size:14px;color:#6b7280;">Calculate your attendance percentage instantly.</p>
      <p style="color:#c0392b;font-size:13px;font-weight:600;margin-top:12px;">Calculate →</p>
    </a>
  </div>

</div>
</body>
</html>
