<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_login();

$user_id = current_user_id();
$message = '';

$con = $conn;

// Existing request?
$existing = null;
$uid = (int)$user_id;
$existing_query = "SELECT status FROM candidate WHERE id = $uid LIMIT 1";
$existing_res = mysqli_query($con, $existing_query);
if ($existing_res && mysqli_num_rows($existing_res) > 0) {
  $row = mysqli_fetch_assoc($existing_res);
  $existing = $row['status'] ?? null;
}

// User region (used to list elections)
$user_region = '';
$region_res = mysqli_query($con, "SELECT region FROM person WHERE id = $uid LIMIT 1");
if ($region_res && mysqli_num_rows($region_res) > 0) {
  $row = mysqli_fetch_assoc($region_res);
  $user_region = (string)($row['region'] ?? '');
}

// Elections in user's region
$elections = [];
if ($user_region !== '') {
  $regionEsc = mysqli_real_escape_string($con, $user_region);
  $elist_res = mysqli_query($con, "SELECT event_id, election_type, status, start_date, end_date FROM election WHERE region = '$regionEsc' ORDER BY event_id DESC");
  if ($elist_res) {
    while ($r = mysqli_fetch_assoc($elist_res)) {
      $elections[] = $r;
    }
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $party = trim($_POST['party'] ?? '');
    $political_history = trim($_POST['political_history'] ?? '');
    $manifesto = trim($_POST['manifesto'] ?? '');
  $event_id = (int)($_POST['event_id'] ?? 0);

    if ($party === '' || $political_history === '' || $manifesto === '' || $event_id <= 0) {
        $message = 'Please fill in all fields.';
    } else {

      if ($user_region === '') {
        $message = 'Unable to determine your region.';
      } elseif (count($elections) === 0) {
        $message = 'No elections available in your region.';
      } else {
        $regionEsc = mysqli_real_escape_string($con, $user_region);
        $event_check = mysqli_query($con, "SELECT 1 FROM election WHERE event_id = $event_id AND region = '$regionEsc' LIMIT 1");
        if (!$event_check || mysqli_num_rows($event_check) === 0) {
          $message = 'Please select a valid election for your region.';
        }
      }

      if ($message !== '') {
        // fall through to render message
      } else {

      $party = mysqli_real_escape_string($con, $party);
      $political_history = mysqli_real_escape_string($con, $political_history);
      $manifesto = mysqli_real_escape_string($con, $manifesto);
      $status = 'pending';

      if ($existing === null) {
        $insert_query = "INSERT INTO candidate (id, party, political_history, status, manifesto) VALUES ($uid, '$party', '$political_history', '$status', '$manifesto')";
        $result_query = mysqli_query($con, $insert_query);
      } else {
        $update_query = "UPDATE candidate SET party = '$party', political_history = '$political_history', manifesto = '$manifesto', status = '$status' WHERE id = $uid";
        $result_query = mysqli_query($con, $update_query);
      }

      if ($result_query) {
            // Store election signup using the existing participation table (no DB changes).
            // Marker row: user_id=0 and rank=0 means "candidate signed up for election".

            $partyForSignup = $party; // already escaped above

            // Ensure candidate is signed up for only one election at a time.
            mysqli_query($con, "DELETE FROM participation WHERE user_id = 0 AND rank = 0 AND candidate_id = $uid");

            $signup_query = "INSERT INTO participation (event_id, user_id, candidate_id, rank, party) VALUES ($event_id, 0, $uid, 0, '$partyForSignup')";
            $signup_ok = mysqli_query($con, $signup_query);

            if ($signup_ok) {
              $message = 'Candidate request submitted (pending admin approval).';
              $existing = 'pending';
            } else {
              $message = 'Candidate request saved, but election signup failed.';
            }
        } else {
            $message = 'Failed to submit request.';
        }
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <h2>Candidate Request</h2>

  <?php if ($existing !== null): ?>
    <p><strong>Current status:</strong> <?php echo htmlspecialchars($existing); ?></p>
  <?php else: ?>
    <p><strong>Current status:</strong> not requested</p>
  <?php endif; ?>

  <?php if ($message !== ''): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <form method="post">
    <?php if (count($elections) === 0): ?>
      <div class="msg">No elections available in your region right now.</div>
    <?php endif; ?>

    <label>Election</label>
    <select name="event_id" required <?php echo count($elections) === 0 ? 'disabled' : ''; ?>>
      <option value="">-- select --</option>
      <?php foreach ($elections as $e): ?>
        <option value="<?php echo (int)$e['event_id']; ?>">
          #<?php echo (int)$e['event_id']; ?> — <?php echo htmlspecialchars($e['election_type']); ?> (<?php echo htmlspecialchars($e['status']); ?>)
        </option>
      <?php endforeach; ?>
    </select>

    <label>Party</label>
    <input name="party" type="text" maxlength="100" required />

    <label>Political History</label>
    <textarea name="political_history" rows="4" required></textarea>

    <label>Manifesto</label>
    <textarea name="manifesto" rows="4" required></textarea>

    <button type="submit" <?php echo count($elections) === 0 ? 'disabled' : ''; ?>>Submit Request</button>
  </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
