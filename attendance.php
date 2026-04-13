<?php
require 'config.php';
if (!isset($_SESSION['student_id'])) { header('Location: index.php'); exit; }

$sid    = $_SESSION['student_id'];
$branch = $_SESSION['branch'];
$msg    = ''; $msg_type = 'success';

// ---- MARK ATTENDANCE ----
if (isset($_POST['action']) && $_POST['action'] == 'mark') {
    $session_id = (int)$_POST['session_id'];

    // Verify session still open
    $sess = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT * FROM attendance_sessions
        WHERE id = $session_id
          AND is_active = 1
          AND closed_at IS NULL
          AND expires_at > NOW()
    "));

    if (!$sess) {
        $msg = 'This attendance session has expired or been closed.';
        $msg_type = 'error';
    } else {
        // Cookie token to prevent browser-level duplicates
        $cookie_token = isset($_COOKIE['campus_att_token'])
            ? $_COOKIE['campus_att_token']
            : bin2hex(random_bytes(16));
        setcookie('campus_att_token', $cookie_token, time() + 86400, '/');
        $token_esc = mysqli_real_escape_string($conn, $cookie_token);

        $q = mysqli_query($conn, "
            INSERT INTO attendance_records (session_id, student_id, marked_at, cookie_token)
            VALUES ($session_id, '$sid', NOW(), '$token_esc')
        ");

        if ($q) {
            $msg = '✓ Attendance marked successfully for ' . htmlspecialchars($sess['subject']) . '!';
        } else {
            $msg = 'You have already marked attendance for this session.';
            $msg_type = 'error';
        }
    }
}

// ---- FIND ACTIVE SESSION FOR STUDENT'S BRANCH ----
$active_session = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT s.*, IF(r.id IS NOT NULL, 1, 0) AS already_marked
    FROM attendance_sessions s
    LEFT JOIN attendance_records r ON r.session_id = s.id AND r.student_id = '$sid'
    WHERE s.is_active = 1
      AND s.closed_at IS NULL
      AND s.expires_at > NOW()
      AND s.branch = '$branch'
    ORDER BY s.started_at DESC
    LIMIT 1
"));

// ---- ATTENDANCE HISTORY per subject ----
$history = mysqli_query($conn, "
    SELECT
        ats.subject,
        SUM(IF(ar.student_id = '$sid', 1, 0)) AS present,
        COUNT(DISTINCT ats.id)                 AS total_classes
    FROM attendance_sessions ats
    LEFT JOIN attendance_records ar ON ar.session_id = ats.id AND ar.student_id = '$sid'
    WHERE ats.branch = '$branch'
      AND (ats.closed_at IS NOT NULL OR ats.expires_at <= NOW() OR ats.is_active = 0)
    GROUP BY ats.subject
    ORDER BY ats.subject
");

// ---- RECENT RECORDS ----
$recent = mysqli_query($conn, "
    SELECT ar.marked_at, ats.subject
    FROM attendance_records ar
    JOIN attendance_sessions ats ON ats.id = ar.session_id
    WHERE ar.student_id = '$sid'
    ORDER BY ar.marked_at DESC
    LIMIT 8
");

require 'header.php';
?>

<div class="container">
  <h1 class="page-title">Attendance</h1>
  <p class="page-subtitle"><?= htmlspecialchars($_SESSION['name']) ?> — <?= htmlspecialchars($branch) ?></p>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
  <?php endif; ?>

  <!-- ======================================================== -->
  <!-- LIVE SESSION BLOCK -->
  <!-- ======================================================== -->
  <?php if ($active_session): ?>

    <?php if ($active_session['already_marked']): ?>
    <!-- Already marked -->
    <div class="card" style="border-left:4px solid #2e7d32;">
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
        <div style="font-size:40px;">✅</div>
        <div>
          <h2 style="border:none;padding:0;margin-bottom:4px;color:#2e7d32;">Attendance Marked!</h2>
          <p style="font-size:14px;color:#6b7280;">
            You've already marked for <strong><?= htmlspecialchars($active_session['subject']) ?></strong>.
          </p>
          <?php $mysql_now = mysqli_fetch_assoc(mysqli_query($conn, "SELECT NOW() as now"))['now'];
              $rem = max(0, strtotime($active_session['expires_at']) - strtotime($mysql_now));
                $m = floor($rem/60); $s = $rem%60; ?>
          <p style="margin-top:8px;">
            <span style="background:#fff3cd;color:#856404;font-size:12px;font-weight:700;padding:3px 12px;border-radius:20px;border:1px solid #ffc107;"
                  id="live-timer">⏱ <?= $m ?>m <?= str_pad($s,2,'0',STR_PAD_LEFT) ?>s left</span>
          </p>
        </div>
      </div>
    </div>

    <?php else: ?>
    <!-- OPEN — can mark now -->
    <?php $mysql_now = mysqli_fetch_assoc(mysqli_query($conn, "SELECT NOW() as now"))['now'];
$rem = max(0, strtotime($active_session['expires_at']) - strtotime($mysql_now));
          $m = floor($rem/60); $s = $rem%60; ?>
    <div class="card" style="border-left:4px solid #c0392b;background:linear-gradient(135deg,#fff 80%,#fdecea);">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
        <span style="display:inline-block;width:10px;height:10px;background:#c0392b;border-radius:50%;animation:pulse 1.2s infinite;"></span>
        <span style="font-size:13px;font-weight:700;color:#c0392b;letter-spacing:0.5px;">LIVE SESSION OPEN</span>
      </div>
      <h2 style="border:none;padding:0;margin-bottom:6px;">
        📋 <?= htmlspecialchars($active_session['subject']) ?>
      </h2>
      <p style="font-size:14px;color:#6b7280;margin-bottom:16px;">
        Your teacher has started attendance. Mark your presence before time runs out!
      </p>

      <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;margin-bottom:20px;">
        <div style="text-align:center;background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:14px 24px;">
          <div style="font-size:32px;font-weight:700;color:#856404;font-family:'Lora',serif;"
               id="live-timer"><?= $m ?>:<?= str_pad($s,2,'0',STR_PAD_LEFT) ?></div>
          <div style="font-size:11px;color:#856404;margin-top:2px;">minutes : seconds</div>
        </div>
        <div>
          <p style="font-size:12px;color:#6b7280;">Session opened at</p>
          <p style="font-size:15px;font-weight:600;color:#0d1b6e;">
            <?= date('h:i A', strtotime($active_session['started_at'])) ?>
          </p>
          <p style="font-size:12px;color:#6b7280;margin-top:4px;">Closes at</p>
          <p style="font-size:15px;font-weight:600;color:#c0392b;">
            <?= date('h:i A', strtotime($active_session['expires_at'])) ?>
          </p>
        </div>
      </div>

      <form method="POST" action="attendance.php"
            onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Marking...';">
        <input type="hidden" name="action" value="mark">
        <input type="hidden" name="session_id" value="<?= $active_session['id'] ?>">
        <button type="submit" class="btn btn-red"
                style="font-size:16px;padding:14px 40px;width:auto;">
          ✋ Mark Me Present
        </button>
      </form>
    </div>

    <script>
    var rem = <?= $rem ?>;
    var el  = document.getElementById('live-timer');
    var iv  = setInterval(function(){
      if(rem <= 0){
        el.textContent = 'Expired';
        el.style.color = '#b71c1c';
        clearInterval(iv);
        setTimeout(function(){ location.reload(); }, 1500);
        return;
      }
      rem--;
      var mm = Math.floor(rem/60), ss = rem%60;
      el.textContent = mm + ':' + (ss<10?'0'+ss:ss);
    }, 1000);
    </script>
    <?php endif; ?>

  <?php else: ?>
  <!-- No active session for this branch -->
  <div class="card" style="text-align:center;padding:32px 20px;">
    <div style="font-size:40px;margin-bottom:12px;">⏳</div>
    <h2 style="border:none;padding:0;margin-bottom:8px;color:#6b7280;">No Active Session</h2>
    <p style="font-size:14px;color:#6b7280;">
      No attendance session is currently open for <strong><?= htmlspecialchars($branch) ?></strong>.<br>
      This page checks automatically every 20 seconds.
    </p>
    <p style="margin-top:12px;font-size:12px;color:#aaa;" id="refresh-count">Refreshing in 20s...</p>
  </div>
  <script>
  var cd = 20;
  var el = document.getElementById('refresh-count');
  setInterval(function(){ cd--; if(cd<=0){ location.reload(); } el.textContent='Refreshing in '+cd+'s...'; }, 1000);
  </script>
  <?php endif; ?>

  <!-- ======================================================== -->
  <!-- SUBJECT-WISE HISTORY -->
  <!-- ======================================================== -->
  <div class="card">
    <h2>📊 Subject-wise Attendance</h2>
    <?php
    $rows = mysqli_fetch_all($history, MYSQLI_ASSOC);
    if (empty($rows)):
    ?>
      <p class="text-gray" style="text-align:center;padding:20px 0;">
        No attendance data yet. Attend your first session to see history here.
      </p>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>Subject</th><th>Present</th><th>Total</th><th>Percentage</th><th>Status</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $h):
        $pct = ($h['total_classes'] > 0)
            ? round(($h['present'] / $h['total_classes']) * 100) : 0;
        $sc = $pct >= 75 ? '#2e7d32' : '#c0392b';
        $sb = $pct >= 75 ? '#e8f5e9' : '#fdecea';
        $sl = $pct >= 75 ? '✓ Safe'  : '✗ Low';
      ?>
      <tr>
        <td><?= htmlspecialchars($h['subject']) ?></td>
        <td><?= (int)$h['present'] ?></td>
        <td><?= (int)$h['total_classes'] ?></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <div style="flex:1;background:#eee;border-radius:3px;height:6px;min-width:70px;">
              <div style="width:<?= min($pct,100) ?>%;background:<?= $sc ?>;height:6px;border-radius:3px;"></div>
            </div>
            <span style="font-weight:600;font-size:13px;min-width:36px;"><?= $pct ?>%</span>
          </div>
        </td>
        <td>
          <span style="background:<?= $sb ?>;color:<?= $sc ?>;font-size:12px;font-weight:700;padding:2px 12px;border-radius:20px;">
            <?= $sl ?>
          </span>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- ======================================================== -->
  <!-- RECENT RECORDS -->
  <!-- ======================================================== -->
  <div class="card">
    <h2>🕐 Recent Records</h2>
    <?php $rr = mysqli_fetch_all($recent, MYSQLI_ASSOC); ?>
    <?php if (empty($rr)): ?>
      <p class="text-gray" style="text-align:center;padding:16px 0;">No records yet.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>Subject</th><th>Date</th><th>Time</th></tr></thead>
      <tbody>
      <?php foreach ($rr as $rec): ?>
      <tr>
        <td><?= htmlspecialchars($rec['subject']) ?></td>
        <td style="font-size:13px;color:#6b7280;"><?= date('d M Y', strtotime($rec['marked_at'])) ?></td>
        <td style="font-size:13px;color:#6b7280;"><?= date('h:i A', strtotime($rec['marked_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- ======================================================== -->
  <!-- MANUAL CALCULATOR -->
  <!-- ======================================================== -->
  <div class="card">
    <h2>🧮 Manual Calculator</h2>
    <p style="font-size:13px;color:#6b7280;margin-bottom:16px;">For classes tracked outside this system.</p>
    <div id="calc-alert" class="alert" style="display:none;"></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
      <div class="form-group" style="margin:0;"><label>Total Classes</label><input type="number" id="att-total" placeholder="e.g. 80" min="1"></div>
      <div class="form-group" style="margin:0;"><label>Classes Attended</label><input type="number" id="att-present" placeholder="e.g. 64" min="0"></div>
    </div>
    <div style="margin-top:14px;display:flex;gap:10px;">
      <button class="btn btn-navy" onclick="calc()">Calculate</button>
      <button class="btn btn-outline btn-sm" onclick="resetCalc()">Reset</button>
    </div>
    <div id="calc-result" style="display:none;margin-top:16px;padding:20px;background:#f5f7ff;border-radius:8px;text-align:center;">
      <div style="font-size:36px;font-weight:700;color:#0d1b6e;font-family:'Lora',serif;" id="calc-pct"></div>
      <div id="calc-msg" style="font-size:14px;margin-top:8px;"></div>
    </div>
  </div>
</div>

<style>@keyframes pulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:0.5;transform:scale(1.4)}}</style>

<script>
function calc(){
  var t=parseInt(document.getElementById('att-total').value);
  var p=parseInt(document.getElementById('att-present').value);
  var al=document.getElementById('calc-alert');
  al.style.display='none';
  if(!t||!p||isNaN(t)||isNaN(p)){al.className='alert alert-error';al.textContent='Please enter valid numbers.';al.style.display='block';return;}
  if(p>t){al.className='alert alert-error';al.textContent='Present cannot exceed total.';al.style.display='block';return;}
  var pct=((p/t)*100).toFixed(1);
  document.getElementById('calc-pct').textContent=pct+'%';
  var msg=document.getElementById('calc-msg');
  if(pct>=75){
    var cm=Math.floor(t-(0.75*t))-(t-p);
    msg.innerHTML='<span style="color:#2e7d32;font-weight:600">✓ You meet the 75% requirement.</span>'+(cm>0?'<br><span style="color:#6b7280">You can miss '+cm+' more class(es).</span>':'');
  } else {
    var ex=Math.ceil((0.75*t-p)/0.25);
    msg.innerHTML='<span style="color:#c62828;font-weight:600">✗ Below 75%. Need '+ex+' more class(es).</span>';
  }
  document.getElementById('calc-result').style.display='block';
}
function resetCalc(){
  document.getElementById('att-total').value='';
  document.getElementById('att-present').value='';
  document.getElementById('calc-result').style.display='none';
  document.getElementById('calc-alert').style.display='none';
}
</script>
</body>
</html>
