<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_login();

$user_id = current_user_id();

$con = $conn;

// Fetch user info
$name = '';
$region = '';
$email = '';
$uid = (int)$user_id;

$user_query = "SELECT name, region, email FROM person WHERE id = $uid LIMIT 1";
$user_res = mysqli_query($con, $user_query);
if ($user_res && mysqli_num_rows($user_res) > 0) {
  $row = mysqli_fetch_assoc($user_res);
  $name = (string)($row['name'] ?? '');
  $region = (string)($row['region'] ?? '');
  $email = (string)($row['email'] ?? '');
}

// Fetch voter status
$reg_status = '';
$voter_query = "SELECT status FROM voter WHERE id = $uid LIMIT 1";
$voter_res = mysqli_query($con, $voter_query);
if ($voter_res && mysqli_num_rows($voter_res) > 0) {
  $row = mysqli_fetch_assoc($voter_res);
  $reg_status = (string)($row['status'] ?? '');
}

// Candidate status (if requested/approved)
$cand_status = null;
$cand_query = "SELECT status FROM candidate WHERE id = $uid LIMIT 1";
$cand_res = mysqli_query($con, $cand_query);
if ($cand_res && mysqli_num_rows($cand_res) > 0) {
  $row = mysqli_fetch_assoc($cand_res);
  $cand_status = $row['status'] ?? null;
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <div class="page-header">
    <div>
      <h2>Dashboard</h2>
      <div class="page-subtitle">Overview of your account and quick actions</div>
    </div>
    <div class="btn-row">
      <a href="elections.php"><button type="button">Elections</button></a>
      <a href="history.php"><button type="button" class="secondary">My History</button></a>
      <a href="candidate_request.php"><button type="button" class="secondary">Candidate Request</button></a>
      <?php if (is_admin()): ?>
        <a href="admin_candidates.php"><button type="button" class="secondary">Admin</button></a>
      <?php endif; ?>
    </div>
  </div>

  <div class="grid grid-3">
    <div class="stat">
      <div class="label">Name</div>
      <div class="value"><?php echo htmlspecialchars($name ?? ''); ?></div>
      <div class="muted"><?php echo htmlspecialchars($email ?? ''); ?></div>
    </div>

    <div class="stat">
      <div class="label">Region</div>
      <div class="value"><?php echo htmlspecialchars($region ?? ''); ?></div>
      <div class="muted">Used to match election candidates</div>
    </div>

    <div class="stat">
      <div class="label">Account</div>
      <div class="value">
        <span class="badge <?php echo is_admin() ? '' : 'neutral'; ?>"><?php echo is_admin() ? 'admin' : 'voter'; ?></span>
      </div>
      <div class="muted">Voter is enabled for all accounts</div>
    </div>
  </div>

  <div class="grid grid-2" style="margin-top: 12px;">
    <div class="stat">
      <div class="label">Voter Status</div>
      <div class="value"><span class="badge neutral"><?php echo htmlspecialchars($reg_status ?? ''); ?></span></div>
      <div class="muted">Controlled by the voter table</div>
    </div>

    <div class="stat">
      <div class="label">Candidate Status</div>
      <div class="value"><span class="badge neutral"><?php echo htmlspecialchars($cand_status ?? 'not a candidate'); ?></span></div>
      <div class="muted">Request approval from admin</div>
    </div>
  </div>

  <?php if (is_admin()): ?>
    <div class="btn-row" style="margin-top: 14px;">
      <a href="create_election.php"><button type="button">Create Election</button></a>
      <a href="admin_candidates.php"><button type="button" class="secondary">Review Candidate Requests</button></a>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
