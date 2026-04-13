<?php
require 'config.php';
if (!isset($_SESSION['student_id'])) { header('Location: index.php'); exit; }

$sid = $_SESSION['student_id'];
$msg = ''; $msg_type = 'success';

// ---- HANDLE QUICK REGISTER (button click) ----
if (isset($_GET['register']) && is_numeric($_GET['register'])) {
    $event_id = (int)$_GET['register'];
    $q = mysqli_query($conn,
        "INSERT INTO event_registrations (student_id, event_id, reg_name, reg_email)
         VALUES ('$sid', $event_id, '{$_SESSION['name']}', '')");
    if ($q) {
        $msg = 'Successfully registered!';
    } else {
        $msg = 'You are already registered for this event.';
        $msg_type = 'error';
    }
    header("Location: events.php?msg=" . urlencode($msg) . "&type=$msg_type"); exit;
}

// ---- HANDLE FORM REGISTRATION ----
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reg_name  = mysqli_real_escape_string($conn, trim($_POST['reg_name']));
    $reg_email = mysqli_real_escape_string($conn, trim($_POST['reg_email']));
    $event_id  = (int)$_POST['event_id'];

    if ($reg_name == '' || $reg_email == '' || $event_id == 0) {
        $msg = 'Please fill in all fields.'; $msg_type = 'error';
    } elseif (!filter_var($reg_email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Please enter a valid email.'; $msg_type = 'error';
    } else {
        $q = mysqli_query($conn,
            "INSERT INTO event_registrations (student_id, event_id, reg_name, reg_email)
             VALUES ('$sid', $event_id, '$reg_name', '$reg_email')");
        if ($q) {
            $msg = "Registered successfully for the event!";
        } else {
            $msg = 'You are already registered for this event.'; $msg_type = 'error';
        }
    }
}

// Flash message from redirect
if (isset($_GET['msg'])) {
    $msg      = $_GET['msg'];
    $msg_type = $_GET['type'] ?? 'success';
}

// Fetch all events + check which ones student registered for
$events = mysqli_query($conn, "
    SELECT e.*,
           IF(er.id IS NOT NULL, 1, 0) AS is_registered
    FROM events e
    LEFT JOIN event_registrations er
           ON er.event_id = e.id AND er.student_id='$sid'
    ORDER BY e.event_month, e.event_day
");

require 'header.php';
?>

<div class="container">
  <h1 class="page-title">Event Registration</h1>
  <p class="page-subtitle">Browse upcoming events and register.</p>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <!-- Form registration -->
  <div class="card">
    <h2>Register via Form</h2>
    <form method="POST" action="events.php">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-group" style="margin:0;">
          <label>Full Name</label>
          <input type="text" name="reg_name" placeholder="Your name"
                 value="<?= htmlspecialchars($_SESSION['name']) ?>">
        </div>
        <div class="form-group" style="margin:0;">
          <label>Email</label>
          <input type="email" name="reg_email" placeholder="your@email.com">
        </div>
      </div>
      <div class="form-group" style="margin-top:14px;">
        <label>Select Event</label>
        <select name="event_id" required>
          <option value="">-- Choose Event --</option>
          <?php
          // Re-query for dropdown
          $ev_list = mysqli_query($conn, "SELECT id, title FROM events ORDER BY id");
          while ($e = mysqli_fetch_assoc($ev_list)):
          ?>
          <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['title']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-red">Submit Registration</button>
    </form>
  </div>

  <!-- Event list -->
  <h2 style="font-size:16px;font-weight:600;color:#0d1b6e;margin-bottom:14px;">Upcoming Events</h2>

  <?php while ($ev = mysqli_fetch_assoc($events)): ?>
  <div class="event-card">
    <div class="event-date">
      <span class="day"><?= $ev['event_day'] ?></span>
      <?= $ev['event_month'] ?>
    </div>
    <div class="event-info" style="flex:1;">
      <h3><?= htmlspecialchars($ev['title']) ?></h3>
      <p>
        <?= htmlspecialchars($ev['description']) ?><br>
        <small>📍 <?= htmlspecialchars($ev['venue']) ?> &nbsp; 🕐 <?= $ev['event_time'] ?></small>
      </p>
      <?php if ($ev['is_registered']): ?>
        <span class="registered-badge">✓ Registered</span>
      <?php else: ?>
        <a href="events.php?register=<?= $ev['id'] ?>" class="btn btn-red btn-sm"
           onclick="return confirm('Register for this event?')">Register</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endwhile; ?>

</div>
</body>
</html>
