<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Election System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="container">
    <div class="nav">
      <a href="index.php">Home</a>
      <?php if (is_logged_in()): ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="elections.php">Elections</a>
        <a href="history.php">My History</a>
        <a href="candidate_request.php">Candidate Request</a>
        <?php if (is_admin()): ?>
          <a href="create_election.php">Create Election</a>
          <a href="admin_candidates.php">Admin</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="register.php">Register</a>
        <a href="login.php">Login</a>
      <?php endif; ?>
    </div>
