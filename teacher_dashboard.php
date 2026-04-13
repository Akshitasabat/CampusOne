<?php
require 'config.php';

// Auth guard — teacher only
if (!isset($_SESSION['teacher_id'])) {
    // Try restoring from cookie
    if (isset($_COOKIE['campus_teacher'])) {
        $cid = mysqli_real_escape_string($conn, $_COOKIE['campus_teacher']);
        $tr  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM teachers WHERE teacher_id='$cid'"));
        if ($tr) {
            $_SESSION['teacher_id']   = $tr['teacher_id'];
            $_SESSION['teacher_name'] = $tr['name'];
            $_SESSION['teacher_sub']  = $tr['subject'];
        } else {
            header('Location: teacher_login.php'); exit;
        }
    } else {
        header('Location: teacher_login.php'); exit;
    }
}

$tid  = $_SESSION['teacher_id'];
$name = $_SESSION['teacher_name'];
$sub  = $_SESSION['teacher_sub'];
$msg  = ''; $msg_type = 'success';

// ---- START NEW SESSION ----
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'start') {
    $subject  = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $branch   = mysqli_real_escape_string($conn, trim($_POST['branch']));
    $duration = (int)$_POST['duration']; // minutes
    if ($duration < 1) $duration = 10;

    // Generate unique session key (random 32-char hex)
    $session_key = bin2hex(random_bytes(16));

    // Use MySQL NOW() for both times so timezone is always consistent
    mysqli_query($conn, "
        INSERT INTO attendance_sessions (session_key, teacher_id, subject, branch, started_at, expires_at)
        VALUES ('$session_key', '$tid', '$subject', '$branch',
                NOW(),
                DATE_ADD(NOW(), INTERVAL $duration MINUTE))
    ");
    $msg = "Attendance session started! Session key: <strong>$session_key</strong>";
}

// ---- CLOSE A SESSION ----
if (isset($_GET['close'])) {
    $sess_id = (int)$_GET['close'];
    mysqli_query($conn, "
        UPDATE attendance_sessions
        SET is_active=0, closed_at=NOW()
        WHERE id=$sess_id AND teacher_id='$tid'
    ");
    header('Location: teacher_dashboard.php?msg=closed'); exit;
}

if (isset($_GET['msg']) && $_GET['msg'] == 'closed') {
    $msg = 'Session closed successfully.';
}

// ---- FETCH ACTIVE SESSIONS ----
$active = mysqli_query($conn, "
    SELECT * FROM attendance_sessions
    WHERE teacher_id='$tid'
      AND is_active=1
      AND closed_at IS NULL
      AND expires_at > NOW()
    ORDER BY started_at DESC
");

// ---- FETCH PAST SESSIONS ----
$past = mysqli_query($conn, "
    SELECT s.*,
           COUNT(r.id) AS present_count
    FROM attendance_sessions s
    LEFT JOIN attendance_records r ON r.session_id = s.id
    WHERE s.teacher_id='$tid'
      AND (s.is_active=0 OR s.closed_at IS NOT NULL OR s.expires_at <= NOW())
    GROUP BY s.id
    ORDER BY s.started_at DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusOne — Teacher Dashboard</title>
<meta http-equiv="refresh" content="10">  ← add this line
<link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/style.css">
  <style>
    .session-key {
      font-family: monospace;
      background: #1a1a2e;
      color: #7ee8a2;
      padding: 10px 16px;
      border-radius: 6px;
      font-size: 15px;
      letter-spacing: 1px;
      word-break: break-all;
    }
    .live-dot {
      display: inline-block;
      width: 10px; height: 10px;
      background: #2e7d32;
      border-radius: 50%;
      margin-right: 6px;
      animation: pulse 1.2s ease-in-out infinite;
    }
    @keyframes pulse {
      0%,100%{opacity:1;transform:scale(1)}
      50%{opacity:0.5;transform:scale(1.3)}
    }
    .timer-badge {
      background: #fff3cd; color: #856404;
      font-size: 12px; font-weight: 700;
      padding: 3px 12px; border-radius: 20px;
      border: 1px solid #ffc107;
    }
    .teacher-nav {
      background: #7b1010;
    }
  </style>
</head>
<body>

<nav style="background:#7b1010;">
  <span class="brand" style="color:#fff;">Campus<span style="color:#ffb3b3;">One</span>
    <span style="font-size:11px;background:rgba(255,255,255,0.2);padding:2px 8px;border-radius:10px;margin-left:8px;font-family:'Outfit',sans-serif;font-weight:600;">TEACHER</span>
  </span>
  <a href="teacher_dashboard.php" style="color:#ffb3b3;border-bottom:3px solid #ffb3b3;padding:18px 14px;font-size:14px;">Dashboard</a>
  <a href="teacher_attendance_view.php" style="color:rgba(255,255,255,0.75);padding:18px 14px;font-size:14px;text-decoration:none;">Attendance Records</a>
  <div class="nav-right">
    <span style="color:rgba(255,255,255,0.8);font-size:13px;"><?= htmlspecialchars($name) ?></span>
    <a href="teacher_logout.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;">Logout</a>
  </div>
</nav>

<div class="container">

  <!-- Welcome -->
  <div class="card" style="background:linear-gradient(135deg,#7b1010,#c0392b);color:#fff;border:none;margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <div>
        <p style="opacity:0.75;font-size:13px;margin-bottom:4px;">Teacher Portal</p>
        <h2 style="color:#fff;border:none;padding:0;margin:0;font-size:22px;"><?= htmlspecialchars($name) ?></h2>
        <p style="opacity:0.75;font-size:13px;margin-top:6px;">Subject: <?= htmlspecialchars($sub) ?></p>
      </div>
      <div style="background:rgba(255,255,255,0.15);border-radius:8px;padding:12px 20px;text-align:center;">
        <div style="font-size:11px;opacity:0.75;">Teacher ID</div>
        <div style="font-size:18px;font-weight:700;"><?= $tid ?></div>
      </div>
    </div>
  </div>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
  <?php endif; ?>

  <!-- START NEW SESSION -->
  <div class="card">
    <h2>🟢 Start Attendance Session</h2>
    <form method="POST" action="teacher_dashboard.php">
      <input type="hidden" name="action" value="start">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group" style="margin:0;">
          <label>Subject</label>
          <input type="text" name="subject" value="<?= htmlspecialchars($sub) ?>"
                 placeholder="e.g. Web Technologies" required>
        </div>
        <div class="form-group" style="margin:0;">
          <label>Branch / Class</label>
          <select name="branch" required>
            <option value="">-- Select --</option>
            <option value="Computer Science">Computer Science</option>
            <option value="Information Tech">Information Tech</option>
            <option value="Electronics">Electronics</option>
            <option value="Mechanical">Mechanical</option>
            <option value="Civil">Civil</option>
          </select>
        </div>
      </div>
      <div class="form-group" style="margin-top:14px;">
        <label>Session Duration</label>
        <select name="duration">
          <option value="5">5 minutes</option>
          <option value="10" selected>10 minutes</option>
          <option value="15">15 minutes</option>
          <option value="20">20 minutes</option>
          <option value="30">30 minutes</option>
        </select>
      </div>
      <button type="submit" class="btn btn-red">Start Session</button>
      <p class="text-gray" style="margin-top:10px;font-size:12px;">
        A unique session key will be generated. Share it with students or they can mark attendance directly from their portal.
      </p>
    </form>
  </div>

  <!-- ACTIVE SESSIONS -->
  <?php if (mysqli_num_rows($active) > 0): ?>
  <h2 style="font-size:16px;font-weight:600;color:#0d1b6e;margin-bottom:14px;">
    <span class="live-dot"></span> Live Sessions
  </h2>
  <?php while ($sess = mysqli_fetch_assoc($active)):
    $mysql_now = mysqli_fetch_assoc(mysqli_query($conn, "SELECT NOW() as now"))['now'];
$remaining = strtotime($sess['expires_at']) - strtotime($mysql_now);
    $mins = floor($remaining / 60);
    $secs = $remaining % 60;
    // Count present students
    $count = mysqli_fetch_assoc(mysqli_query($conn,
      "SELECT COUNT(*) as c FROM attendance_records WHERE session_id={$sess['id']}"))['c'];
  ?>
  <div class="card" style="border-left:4px solid #2e7d32;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
      <div>
        <h3 style="font-size:16px;color:#0d1b6e;margin-bottom:6px;">
          <?= htmlspecialchars($sess['subject']) ?> — <?= htmlspecialchars($sess['branch']) ?>
        </h3>
        <p class="text-gray">Started: <?= date('d M Y, h:i A', strtotime($sess['started_at'])) ?></p>
        <p style="margin-top:8px;">
          <span class="timer-badge" id="timer-<?= $sess['id'] ?>">
            ⏱ <?= $mins ?>m <?= $secs ?>s remaining
          </span>
          &nbsp;
          <span style="background:#e8f5e9;color:#2e7d32;font-size:12px;font-weight:700;padding:3px 12px;border-radius:20px;">
            <?= $count ?> students marked present
          </span>
        </p>
        <p style="margin-top:10px;font-size:13px;">Session Key:</p>
        <div class="session-key"><?= $sess['session_key'] ?></div>
      </div>
      <div style="display:flex;flex-direction:column;gap:8px;min-width:120px;">
        <a href="teacher_attendance_view.php?session_id=<?= $sess['id'] ?>"
           class="btn btn-outline btn-sm">View List</a>
        <a href="teacher_dashboard.php?close=<?= $sess['id'] ?>"
           class="btn btn-red btn-sm"
           onclick="return confirm('Close this attendance session?')">Close Session</a>
      </div>
    </div>
  </div>
  <script>
  // Live countdown timer for session <?= $sess['id'] ?>
  (function(){
    var remaining = <?= max(0, $remaining) ?>;
    var el = document.getElementById('timer-<?= $sess['id'] ?>');
    var interval = setInterval(function(){
      if(remaining <= 0){
        el.textContent = '⏱ Expired';
        el.style.background = '#fdecea';
        el.style.color = '#b71c1c';
        clearInterval(interval);
        return;
      }
      remaining--;
      var m = Math.floor(remaining/60);
      var s = remaining % 60;
      el.textContent = '⏱ ' + m + 'm ' + (s<10?'0'+s:s) + 's remaining';
    }, 1000);
  })();
  </script>
  <?php endwhile; ?>
  <?php endif; ?>

  <!-- PAST SESSIONS -->
  <div class="card">
    <h2>📋 Recent Sessions</h2>
    <?php if (mysqli_num_rows($past) == 0): ?>
      <p class="text-gray" style="text-align:center;padding:16px 0;">No past sessions yet.</p>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>Subject</th><th>Branch</th><th>Date</th><th>Present</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php while ($p = mysqli_fetch_assoc($past)): ?>
      <tr>
        <td><?= htmlspecialchars($p['subject']) ?></td>
        <td><?= htmlspecialchars($p['branch']) ?></td>
        <td style="font-size:13px;color:#6b7280;"><?= date('d M Y, h:i A', strtotime($p['started_at'])) ?></td>
        <td><span style="background:#e8f5e9;color:#2e7d32;font-size:12px;font-weight:700;padding:2px 10px;border-radius:20px;"><?= $p['present_count'] ?></span></td>
        <td>
          <?php if ($p['closed_at']): ?>
            <span style="font-size:12px;color:#6b7280;">Closed manually</span>
          <?php else: ?>
            <span style="font-size:12px;color:#6b7280;">Timer expired</span>
          <?php endif; ?>
        </td>
        <td>
          <a href="teacher_attendance_view.php?session_id=<?= $p['id'] ?>"
             class="btn btn-sm btn-outline">View</a>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</div>
</body>
</html>
