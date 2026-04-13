<?php
require 'config.php';

// Already logged in as teacher → go to dashboard
if (isset($_SESSION['teacher_id'])) {
    header('Location: teacher_dashboard.php'); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $pass  = trim($_POST['password']);

    if (!$email || !$pass) {
        $error = 'Please fill in all fields.';
    } else {
        $r = mysqli_query($conn, "SELECT * FROM teachers WHERE email='$email'");
        $teacher = mysqli_fetch_assoc($r);

        if ($teacher && $teacher['password'] === $pass) {
            // Store teacher session — separate from student session
            $_SESSION['teacher_id']   = $teacher['teacher_id'];
            $_SESSION['teacher_name'] = $teacher['name'];
            $_SESSION['teacher_sub']  = $teacher['subject'];
            // Set a secure cookie so teacher stays logged in for 1 day
            setcookie('campus_teacher', $teacher['teacher_id'], time() + 86400, '/', '', false, true);
            header('Location: teacher_dashboard.php'); exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusOne — Teacher Login</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .teacher-badge {
      display:inline-block; background:#c0392b; color:#fff;
      font-size:11px; font-weight:700; padding:2px 10px;
      border-radius:20px; margin-left:8px; vertical-align:middle;
      letter-spacing:0.5px;
    }
  </style>
</head>
<body>

<nav>
  <span class="brand">Campus<span>One</span></span>
  <div class="nav-right">
    <a href="index.php" class="btn btn-sm btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.4);">Student Login</a>
    <a href="teacher_login.php" class="btn btn-red btn-sm">Teacher Login</a>
  </div>
</nav>

<div class="hero">
  <h1>Teacher Portal <span class="teacher-badge">STAFF</span></h1>
  <p>Start attendance sessions and manage your class in real time</p>
</div>

<div class="form-wrap" style="margin-top:-28px;">
  <div class="form-card">
    <h2 style="font-size:18px;font-weight:700;color:#c0392b;margin-bottom:4px;">
      Teacher Sign In
    </h2>
    <p style="font-size:13px;color:#6b7280;margin-bottom:20px;">Use your staff email to continue</p>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Staff Email</label>
        <input type="email" name="email" placeholder="teacher@campus.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>
      </div>
      <button type="submit" class="btn btn-navy">Sign In as Teacher</button>
    </form>

    <div class="text-center mt-16">
      <p class="text-gray">Demo: <strong>meera@campus.com</strong> / <strong>meera123</strong></p>
    </div>
  </div>
</div>

</body>
</html>
