<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $message = 'Please enter email and password.';
    } else {
        $stmt = $conn->prepare('SELECT id, password, is_admin FROM person WHERE email = ? LIMIT 1');
        if (!$stmt) {
            $message = 'Server error.';
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->bind_result($id, $hash, $is_admin);
            if ($stmt->fetch()) {
                if (password_verify($password, $hash)) {
                    $_SESSION['user_id'] = (int)$id;
                    $_SESSION['is_admin'] = (int)$is_admin === 1 ? 1 : 0;
                    $stmt->close();
                    header('Location: dashboard.php');
                    exit;
                }
            }
            $stmt->close();
            $message = 'Invalid email or password.';
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <h2>Login</h2>
  <?php if ($message !== ''): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <form method="post">
    <label>Email</label>
    <input name="email" type="email" required />

    <label>Password</label>
    <input name="password" type="password" required />

    <button type="submit">Login</button>
  </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
