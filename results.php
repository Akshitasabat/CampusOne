<?php
require 'config.php';
if (!isset($_SESSION['student_id'])) { header('Location: index.php'); exit; }

$sid     = $_SESSION['student_id'];
$results = mysqli_query($conn, "SELECT * FROM results WHERE student_id='$sid'");

// Summary
$sum = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT SUM(marks) as total, SUM(max_marks) as max FROM results WHERE student_id='$sid'"));
$total = $sum['total'] ?? 0;
$max   = $sum['max']   ?? 0;
$pct   = ($max > 0) ? number_format(($total/$max)*100, 1) : '0.0';

require 'header.php';
?>

<div class="container">
  <h1 class="page-title">Result Portal</h1>
  <p class="page-subtitle"><?= htmlspecialchars($_SESSION['name']) ?> — <?= htmlspecialchars($_SESSION['branch']) ?></p>

  <div class="stats">
    <div class="stat-box">
      <div class="num"><?= $total ?> / <?= $max ?></div>
      <div class="lbl">Total Marks</div>
    </div>
    <div class="stat-box red">
      <div class="num"><?= $pct ?>%</div>
      <div class="lbl">Percentage</div>
    </div>
  </div>

  <div class="card">
    <h2>Subject-wise Results</h2>
    <?php if (mysqli_num_rows($results) == 0): ?>
      <p style="color:#6b7280;text-align:center;padding:20px;">No results found.</p>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>Subject</th><th>Marks</th><th>Percentage</th><th>Grade</th></tr>
      </thead>
      <tbody>
        <?php
        mysqli_data_seek($results, 0);
        while ($r = mysqli_fetch_assoc($results)):
            $rpct = round(($r['marks']/$r['max_marks'])*100);
            $gc   = ['A'=>'grade-a','B'=>'grade-b','C'=>'grade-c','F'=>'grade-f'][$r['grade']] ?? 'grade-b';
        ?>
        <tr>
          <td><?= htmlspecialchars($r['subject']) ?></td>
          <td><?= $r['marks'] ?> / <?= $r['max_marks'] ?></td>
          <td><?= $rpct ?>%</td>
          <td><span class="grade <?= $gc ?>"><?= $r['grade'] ?></span></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Grade Key</h2>
    <div style="display:flex;gap:12px;flex-wrap:wrap;font-size:13px;">
      <span class="grade grade-a">A — 80% and above</span>
      <span class="grade grade-b">B — 60% to 79%</span>
      <span class="grade grade-c">C — 40% to 59%</span>
      <span class="grade grade-f">F — Below 40%</span>
    </div>
  </div>
</div>
</body>
</html>
