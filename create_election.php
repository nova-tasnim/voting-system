<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_admin();

$message = '';

$con = $conn;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $election_type = trim($_POST['election_type'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $status = trim($_POST['status'] ?? 'open');
  $start_date = str_replace('T', ' ', trim($_POST['start_date'] ?? ''));
  $end_date = str_replace('T', ' ', trim($_POST['end_date'] ?? ''));

  if ($election_type === '' || $region === '' || $status === '' || $start_date === '' || $end_date === '') {
        $message = 'Please fill in all fields.';
    } else {
    if (strtotime($start_date) === false || strtotime($end_date) === false || strtotime($start_date) >= strtotime($end_date)) {
      $message = 'Start date/time must be before end date/time.';
    } else {

      $election_type = mysqli_real_escape_string($con, $election_type);
      $region = mysqli_real_escape_string($con, $region);
      $status = mysqli_real_escape_string($con, $status);
      $start_date = mysqli_real_escape_string($con, $start_date);
      $end_date = mysqli_real_escape_string($con, $end_date);

      $insert_query = "INSERT INTO election (election_type, region, status, start_date, end_date) VALUES ('$election_type', '$region', '$status', '$start_date', '$end_date')";
      $result_query = mysqli_query($con, $insert_query);

      if ($result_query) {
        $message = 'Election created successfully.';
      } else {
        $message = 'Failed to create election.';
      }
    }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <h2>Create Election</h2>
  <?php if ($message !== ''): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <form method="post">
    <label>Election Type</label>
    <input name="election_type" type="text" maxlength="100" required />

    <label>Region</label>
    <input name="region" type="text" maxlength="100" required />

    <label>Status</label>
    <select name="status" required>
      <option value="open">open</option>
      <option value="closed">closed</option>
    </select>

    <label>Start Date/Time</label>
    <input name="start_date" type="datetime-local" required />

    <label>End Date/Time</label>
    <input name="end_date" type="datetime-local" required />

    <button type="submit">Create</button>
  </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
