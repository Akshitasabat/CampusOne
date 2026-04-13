<?php
require 'config.php';

if (!isset($_SESSION['teacher_id'])) {
    if (isset($_COOKIE['campus_teacher'])) {
        $cid = mysqli_real_escape_string($conn, $_COOKIE['campus_teacher']);
        $tr  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM teachers WHERE teacher_id='$cid'"));
        if ($tr) {
            $_SESSION['teacher_id']   = $tr['teacher_id'];
            $_SESSION['teacher_name'] = $tr['name'];
            $_SESSION['teacher_sub']  = $tr['subject'];
        } else { header('Location: teacher_login.php'); exit; }
    } else { header('Location: teacher_login.php'); exit; }
}

$tid = $_SESSION['teacher_id'];

// If viewing a specific session
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;
$session = null;
$records = null;

if ($session_id) {
    $sr = mysqli_query($conn,
        "SELECT * FROM attendance_sessions WHERE id=$session_id AND teacher_id='$tid'");
    $session = mysqli_fetch_assoc($sr);

    if ($session) {
        $records = mysqli_query($conn, "
            SELECT ar.*, s.name AS student_name, s.branch
            FROM attendance_records ar
            LEFT JOIN students s ON s.student_id = ar.student_id
            WHERE ar.session_id = $session_id
            ORDER BY ar.marked_at ASC
        ");
    }
}

// All sessions summary
$all_sessions = mysqli_query($conn, "
    SELECT s.*, COUNT(r.id) AS present_count
    FROM attendance_sessions s
    LEFT JOIN attendance_records r ON r.session_id = s.id
    WHERE s.teacher_id = '$tid'
    GROUP BY s.id
    ORDER BY s.started_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusOne — Attendance Records</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav style="background:#7b1010;">
  <span class="brand" style="color:#fff;">Campus<span style="color:#ffb3b3;">One</span>
    <span style="font-size:11px;background:rgba(255,255,255,0.2);padding:2px 8px;border-radius:10px;margin-left:8px;font-family:'Outfit',sans-serif;font-weight:600;">TEACHER</span>
  </span>
  <a href="teacher_dashboard.php" style="color:rgba(255,255,255,0.75);padding:18px 14px;font-size:14px;text-decoration:none;">Dashboard</a>
  <a href="teacher_attendance_view.php" style="color:#ffb3b3;border-bottom:3px solid #ffb3b3;padding:18px 14px;font-size:14px;text-decoration:none;">Attendance Records</a>
  <div class="nav-right">
    <a href="teacher_logout.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;">Logout</a>
  </div>
</nav>

<div class="container">
  <h1 class="page-title">Attendance Records</h1>

  <?php if ($session && $records): ?>
  <!-- SPECIFIC SESSION VIEW -->
  <div style="margin-bottom:16px;">
    <a href="teacher_attendance_view.php" style="color:#0d1b6e;font-size:14px;">← All Sessions</a>
  </div>

  <div class="card" style="border-left:4px solid #0d1b6e;">
    <h2><?= htmlspecialchars($session['subject']) ?> — <?= htmlspecialchars($session['branch']) ?></h2>
    <div style="display:flex;gap:20px;flex-wrap:wrap;font-size:13px;color:#6b7280;">
      <span>📅 <?= date('d M Y, h:i A', strtotime($session['started_at'])) ?></span>
      <span>⏱ Expires: <?= date('h:i A', strtotime($session['expires_at'])) ?></span>
      <span>🔑 Key: <code style="background:#f0f0f0;padding:2px 6px;border-radius:4px;font-size:12px;"><?= $session['session_key'] ?></code></span>
    </div>
  </div>

  <div class="card">
    <h2>Students Who Marked Present (<?= mysqli_num_rows($records) ?>)</h2>
    <?php if (mysqli_num_rows($records) == 0): ?>
      <p class="text-gray" style="text-align:center;padding:20px;">No students have marked attendance yet.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>#</th><th>Student ID</th><th>Name</th><th>Branch</th><th>Marked At</th></tr></thead>
      <tbody>
      <?php $i=1; while ($rec = mysqli_fetch_assoc($records)): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><code><?= $rec['student_id'] ?></code></td>
        <td><?= htmlspecialchars($rec['student_name'] ?? '—') ?></td>
        <td style="font-size:13px;color:#6b7280;"><?= htmlspecialchars($rec['branch'] ?? '—') ?></td>
        <td style="font-size:13px;color:#6b7280;"><?= date('h:i:s A', strtotime($rec['marked_at'])) ?></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <?php else: ?>
  <!-- ALL SESSIONS LIST -->
  <div class="card">
    <?php if (mysqli_num_rows($all_sessions) == 0): ?>
      <p class="text-gray" style="text-align:center;padding:20px;">No sessions started yet. Go to Dashboard to start one.</p>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>Subject</th><th>Branch</th><th>Date</th><th>Duration</th><th>Present</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php while ($s = mysqli_fetch_assoc($all_sessions)):
        $is_live = $s['is_active'] && !$s['closed_at'] && strtotime($s['expires_at']) > time();
        $duration_mins = round((strtotime($s['expires_at']) - strtotime($s['started_at'])) / 60);
      ?>
      <tr>
        <td><?= htmlspecialchars($s['subject']) ?></td>
        <td><?= htmlspecialchars($s['branch']) ?></td>
        <td style="font-size:13px;color:#6b7280;"><?= date('d M Y, h:i A', strtotime($s['started_at'])) ?></td>
        <td style="font-size:13px;"><?= $duration_mins ?> min</td>
        <td><span style="background:#e8f5e9;color:#2e7d32;font-size:12px;font-weight:700;padding:2px 10px;border-radius:20px;"><?= $s['present_count'] ?></span></td>
        <td>
          <?php if ($is_live): ?>
            <span style="background:#e8f5e9;color:#2e7d32;font-size:12px;font-weight:700;padding:2px 10px;border-radius:20px;">🟢 Live</span>
          <?php elseif ($s['closed_at']): ?>
            <span style="background:#f0f0f0;color:#6b7280;font-size:12px;padding:2px 10px;border-radius:20px;">Closed</span>
          <?php else: ?>
            <span style="background:#fff3cd;color:#856404;font-size:12px;padding:2px 10px;border-radius:20px;">Expired</span>
          <?php endif; ?>
        </td>
        <td>
          <a href="teacher_attendance_view.php?session_id=<?= $s['id'] ?>"
             class="btn btn-sm btn-outline">View</a>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
  <?php endif; ?>

</div>
</body>
</html>
