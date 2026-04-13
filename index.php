<?php
require 'config.php';

// Redirect if already logged in
if (isset($_SESSION['student_id'])) {
    header('Location: dashboard.php'); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $pass  = trim($_POST['password']);

    if ($email == '' || $pass == '') {
        $error = 'Please fill in all fields.';
    } else {
        // Fetch student by email
        $result = mysqli_query($conn, "SELECT * FROM students WHERE email='$email'");
        $student = mysqli_fetch_assoc($result);

        if ($student && $student['password'] === $pass) {
            // Login success — store in session
            $_SESSION['student_id'] = $student['student_id'];
            $_SESSION['name']       = $student['name'];
            $_SESSION['branch']     = $student['branch'];
            $_SESSION['year']       = $student['year'];
            header('Location: dashboard.php'); exit;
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
  <title>CampusOne — Login</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
  <span class="brand">Campus<span>One</span></span>
  <div class="nav-right">
    <a href="index.php" class="btn btn-red btn-sm active">Login</a>
  </div>
</nav>

<div class="hero">
  <h1>Welcome to CampusOne</h1>
  <p>Your College Academic Portal — Results, Quiz, Events &amp; More</p>
</div>

<div class="form-wrap" style="margin-top:-28px;">
  <div class="form-card">
    <h2 style="font-size:18px;font-weight:700;color:#0d1b6e;margin-bottom:4px;">Student Login</h2>
    <p style="font-size:13px;color:#6b7280;margin-bottom:20px;">Use your college email to sign in</p>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="yourname@campus.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>
      </div>
      <button type="submit" class="btn btn-navy">Sign In</button>
    </form>

    <div class="text-center mt-16">
      <p class="text-gray">Demo: <strong>rahul@campus.com</strong> / <strong>rahul123</strong></p>
    </div>
  </div>
</div>

<!-- Info strip -->
<div style="max-width:420px;margin:20px auto;padding:0 16px;">
  <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center;">
    <div style="background:#fff;border:1px solid #dde2f0;border-radius:8px;padding:12px 20px;text-align:center;flex:1;min-width:100px;">
      <div style="font-size:20px;font-weight:700;color:#0d1b6e;">5</div>
      <div style="font-size:11px;color:#6b7280;">Features</div>
    </div>
    <div style="background:#fff;border:1px solid #dde2f0;border-radius:8px;padding:12px 20px;text-align:center;flex:1;min-width:100px;">
      <div style="font-size:20px;font-weight:700;color:#c0392b;">10</div>
      <div style="font-size:11px;color:#6b7280;">Quiz Questions</div>
    </div>
    <div style="background:#fff;border:1px solid #dde2f0;border-radius:8px;padding:12px 20px;text-align:center;flex:1;min-width:100px;">
      <div style="font-size:20px;font-weight:700;color:#0d1b6e;">5</div>
      <div style="font-size:11px;color:#6b7280;">Events</div>
    </div>
  </div>
</div>

</body>
</html>
