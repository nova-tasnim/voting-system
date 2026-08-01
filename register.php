<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($name === '' || $address === '' || $region === '' || $dob === '' || $mobile === '' || $email === '' || $password === '') {
        $message = 'Please fill in all fields.';
    } else {
        // Prevent duplicate emails even if the DB doesn't enforce a unique index.
        $check = $conn->prepare('SELECT 1 FROM person WHERE email = ? LIMIT 1');
        if ($check) {
            $check->bind_param('s', $email);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $check->close();
                $message = 'Registration failed. Email may already be used.';
            } else {
                $check->close();
            }
        }

        if ($message !== '') {
            // fall through to render message
        } else {
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare('INSERT INTO person (name, address, region, dob, mobile, email, password, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, 0)');
        if (!$stmt) {
            $message = 'Server error.';
        } else {
            $stmt->bind_param('sssssss', $name, $address, $region, $dob, $mobile, $email, $password_hash);
            if ($stmt->execute()) {
                $new_id = $stmt->insert_id;
                $stmt->close();

                // Every account is a voter.
                $stmt2 = $conn->prepare('INSERT INTO voter (id, status, rank_choice_list) VALUES (?, ?, ?)');
                $status = 'active';
                $rank_choice_list = 0;
                $stmt2->bind_param('isi', $new_id, $status, $rank_choice_list);
                $stmt2->execute();
                $stmt2->close();

                $_SESSION['user_id'] = $new_id;
                $_SESSION['is_admin'] = 0;
                header('Location: dashboard.php');
                exit;
            } else {
                // Likely duplicate email
                $message = 'Registration failed. Email may already be used.';
                $stmt->close();
            }
        }
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <h2>Register</h2>
  <?php if ($message !== ''): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <form method="post">
    <label>Name</label>
    <input name="name" type="text" required />

    <label>Address</label>
    <input name="address" type="text" required />

    <label>Region</label>
    <input name="region" type="text" required />

    <label>Date of Birth</label>
    <input name="dob" type="date" required />

    <label>Mobile</label>
    <input name="mobile" type="text" required />

    <label>Email</label>
    <input name="email" type="email" required />

    <label>Password</label>
    <input name="password" type="password" required />

    <button type="submit">Create Account</button>
  </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
