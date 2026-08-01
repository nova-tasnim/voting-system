<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_login();

$user_id = current_user_id();

$con = $conn;

$event_id = (int)($_GET['event_id'] ?? ($_POST['event_id'] ?? 0));
if ($event_id <= 0) {
    header('Location: elections.php');
    exit;
}

// Fetch election
$election = null;
$eRes = mysqli_query($con, "SELECT event_id, election_type, region, status, start_date, end_date FROM election WHERE event_id = $event_id LIMIT 1");
if ($eRes && mysqli_num_rows($eRes) > 0) {
  $election = mysqli_fetch_assoc($eRes);
}

if (!$election) {
    header('Location: elections.php');
    exit;
}

$election['event_id'] = (int)$election['event_id'];
$election['election_type'] = (string)$election['election_type'];
$election['region'] = (string)$election['region'];
$election['status'] = (string)$election['status'];
$election['start_date'] = (string)$election['start_date'];
$election['end_date'] = (string)$election['end_date'];

$now = time();
$start_ts = strtotime($election['start_date']);
$end_ts = strtotime($election['end_date']);
$is_open_time = ($start_ts !== false && $end_ts !== false) ? ($now >= $start_ts && $now <= $end_ts) : false;

// Prevent double voting
$already_voted = false;
$uid = (int)$user_id;
$alreadyRes = mysqli_query($con, "SELECT 1 FROM participation WHERE event_id = $event_id AND user_id = $uid LIMIT 1");
if ($alreadyRes && mysqli_num_rows($alreadyRes) > 0) {
  $already_voted = true;
}

// Eligible candidates for this election: approved candidates who signed up for this event
// Signup is stored as a marker row in participation: user_id=0 and rank=0
$candidates = [];
$regionEsc = mysqli_real_escape_string($con, $election['region']);
$cand_query =
  "SELECT c.id AS candidate_id, p.name AS candidate_name, c.party AS party "
  . "FROM candidate c "
  . "JOIN person p ON p.id = c.id "
  . "JOIN participation ps ON ps.candidate_id = c.id "
  . "WHERE c.status = 'approved' AND ps.event_id = $event_id AND ps.user_id = 0 AND ps.rank = 0 AND p.region = '$regionEsc' "
  . "ORDER BY p.name ASC";

$candRes = mysqli_query($con, $cand_query);
if ($candRes) {
  while ($r = mysqli_fetch_assoc($candRes)) {
    $candidates[] = $r;
  }
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($already_voted) {
        $message = 'You already voted in this election.';
    } elseif ($election['status'] !== 'open' || !$is_open_time) {
        $message = 'This election is not open for voting right now.';
    } elseif (count($candidates) === 0) {
        $message = 'No approved candidates available for this election.';
    } else {
        $ranked = $_POST['ranked'] ?? [];
        if (!is_array($ranked)) {
            $ranked = [];
        }

        $allowed = [];
        $partyById = [];
        foreach ($candidates as $c) {
            $cid = (int)$c['candidate_id'];
            $allowed[$cid] = true;
            $partyById[$cid] = (string)$c['party'];
        }

        $clean = [];
        foreach ($ranked as $cidRaw) {
            $cid = (int)$cidRaw;
            if ($cid <= 0) {
                continue;
            }
            if (!isset($allowed[$cid])) {
                continue;
            }
            $clean[] = $cid;
        }

        // Ensure unique candidate selections
        $unique = array_values(array_unique($clean));
        if (count($unique) === 0) {
            $message = 'Please select at least one ranked choice.';
        } elseif (count($unique) !== count($clean)) {
            $message = 'Each rank must be a different candidate.';
        } else {
            mysqli_begin_transaction($con);
            $ok = true;
            $rankNum = 1;
            foreach ($unique as $cid) {
              $cid = (int)$cid;
              $party = mysqli_real_escape_string($con, (string)($partyById[$cid] ?? ''));
              $ins_query = "INSERT INTO participation (event_id, user_id, candidate_id, rank, party) VALUES ($event_id, $uid, $cid, $rankNum, '$party')";
              $result_query = mysqli_query($con, $ins_query);
              if (!$result_query) {
                $ok = false;
                break;
              }
              $rankNum++;
            }

            if ($ok) {
              mysqli_commit($con);
              header('Location: event.php?event_id=' . $event_id);
              exit;
            } else {
              mysqli_rollback($con);
              $message = 'Failed to save your vote.';
            }
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <h2>Vote (Ranked Choice)</h2>
  <p>
    <strong>Event:</strong> <?php echo (int)$election['event_id']; ?> — <?php echo htmlspecialchars($election['election_type']); ?>
    <br />
    <strong>Region:</strong> <?php echo htmlspecialchars($election['region']); ?>
  </p>

  <?php if ($message !== ''): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <?php if ($already_voted): ?>
    <p>You already voted in this election.</p>
    <p><a href="event.php?event_id=<?php echo $event_id; ?>"><button type="button" class="secondary">Back to Event</button></a></p>
  <?php elseif ($election['status'] !== 'open' || !$is_open_time): ?>
    <p>This election is not open for voting right now.</p>
    <p><a href="event.php?event_id=<?php echo $event_id; ?>"><button type="button" class="secondary">Back to Event</button></a></p>
  <?php elseif (count($candidates) === 0): ?>
    <p>No approved candidates available for this election.</p>
    <p><a href="event.php?event_id=<?php echo $event_id; ?>"><button type="button" class="secondary">Back to Event</button></a></p>
  <?php else: ?>
    <p class="muted">Pick your 1st choice, then 2nd, etc. (leave blank if you don't want to rank further).</p>

    <form method="post">
      <input type="hidden" name="event_id" value="<?php echo $event_id; ?>" />

      <?php for ($i = 1; $i <= count($candidates); $i++): ?>
        <label>Rank <?php echo $i; ?></label>
        <select name="ranked[]">
          <option value="">-- none --</option>
          <?php foreach ($candidates as $c): ?>
            <option value="<?php echo (int)$c['candidate_id']; ?>">
              <?php echo htmlspecialchars($c['candidate_name']); ?> (<?php echo htmlspecialchars($c['party']); ?>)
            </option>
          <?php endforeach; ?>
        </select>
      <?php endfor; ?>

      <button type="submit">Submit Vote</button>
    </form>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
