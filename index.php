<?php
require_once __DIR__ . '/auth.php';
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}
require_once __DIR__ . '/header.php';
?>

<div class="card">
  <h1>Election System</h1>
  <p>Register or login to vote with ranked choices and track event progress.</p>
  <p>
    <a href="register.php"><button type="button">Register</button></a>
    <a href="login.php"><button type="button" class="secondary">Login</button></a>
  </p>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
