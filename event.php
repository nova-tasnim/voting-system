<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_login();

$con = $conn;

$event_id = (int)($_GET['event_id'] ?? 0);
if ($event_id <= 0) {
    header('Location: elections.php');
    exit;
}

$election = null;
$eRes = mysqli_query($con, "SELECT event_id, election_type, region, status, start_date, end_date FROM election WHERE event_id = $event_id LIMIT 1");
if ($eRes && mysqli_num_rows($eRes) > 0) {
  $election = mysqli_fetch_assoc($eRes);
}

if (!$election) {
    header('Location: elections.php');
    exit;
}

$now = time();
$start_ts = strtotime($election['start_date']);
$end_ts = strtotime($election['end_date']);
$progress = 0;
if ($start_ts !== false && $end_ts !== false && $end_ts > $start_ts) {
    if ($now <= $start_ts) $progress = 0;
    elseif ($now >= $end_ts) $progress = 100;
    else $progress = (int)floor((($now - $start_ts) / ($end_ts - $start_ts)) * 100);
}

// Candidates
// Signup is stored as a marker row in participation: user_id=0 and rank=0
$candidates = [];
$regionEsc = mysqli_real_escape_string($con, (string)$election['region']);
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

// First-choice counts
$votesByCandidate = [];
$countRes = mysqli_query($con, "SELECT candidate_id, COUNT(*) AS votes FROM participation WHERE event_id = $event_id AND rank = 1 GROUP BY candidate_id");
if ($countRes) {
  while ($r = mysqli_fetch_assoc($countRes)) {
      $votesByCandidate[(int)$r['candidate_id']] = (int)$r['votes'];
  }
}

// Did current user vote?
$user_id = current_user_id();
$already_voted = false;
$uid = (int)$user_id;
$alreadyRes = mysqli_query($con, "SELECT 1 FROM participation WHERE event_id = $event_id AND user_id = $uid LIMIT 1");
if ($alreadyRes && mysqli_num_rows($alreadyRes) > 0) {
  $already_voted = true;
}

// Stored result (winner)
$winner_candidate_id = null;
$winner_score = null;
$rRes = mysqli_query($con, "SELECT party, score FROM result WHERE event_id = $event_id LIMIT 1");
if ($rRes && mysqli_num_rows($rRes) > 0) {
  $row = mysqli_fetch_assoc($rRes);
  $winner_candidate_id = $row['party'] ?? null;
  $winner_score = $row['score'] ?? null;
}

$winner_name = null;
if ($winner_candidate_id !== null) {
    $cid = (int)$winner_candidate_id;
    $wRes = mysqli_query($con, "SELECT p.name FROM person p WHERE p.id = $cid LIMIT 1");
    if ($wRes && mysqli_num_rows($wRes) > 0) {
      $row = mysqli_fetch_assoc($wRes);
      $winner_name = $row['name'] ?? null;
    }
}

$message = '';

function compute_irv_winner(array $ballots, array $candidateIds): array {
    // ballots: [userId => [candidateId1, candidateId2, ...]]
    $remaining = array_values(array_unique(array_map('intval', $candidateIds)));
    sort($remaining);

    if (count($remaining) === 0) {
        return ['winner' => null, 'score' => 0];
    }

    while (true) {
        $tally = [];
        foreach ($remaining as $cid) { $tally[$cid] = 0; }

        $activeBallots = 0;
        foreach ($ballots as $prefs) {
            foreach ($prefs as $prefCid) {
                if (in_array($prefCid, $remaining, true)) {
                    $tally[$prefCid] += 1;
                    $activeBallots += 1;
                    break;
                }
            }
        }

        if ($activeBallots === 0) {
            return ['winner' => null, 'score' => 0];
        }

        foreach ($tally as $cid => $cnt) {
            if ($cnt > ($activeBallots / 2)) {
                return ['winner' => (int)$cid, 'score' => (int)$cnt];
            }
        }

        if (count($remaining) === 1) {
            $only = $remaining[0];
            return ['winner' => (int)$only, 'score' => (int)($tally[$only] ?? 0)];
        }

        // eliminate lowest (tie -> lowest candidate id)
        $min = null;
        foreach ($tally as $cid => $cnt) {
            if ($min === null || $cnt < $min) $min = $cnt;
        }
        $elim = null;
        foreach ($remaining as $cid) {
            if (($tally[$cid] ?? 0) === $min) { $elim = $cid; break; }
        }

        $remaining = array_values(array_filter($remaining, fn($cid) => $cid !== $elim));
        if (count($remaining) === 0) {
            return ['winner' => null, 'score' => 0];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    $action = trim($_POST['action'] ?? '');
    if ($action === 'compute_result') {
        $ended = ($end_ts !== false) ? ($now > $end_ts) : false;
        if ($election['status'] !== 'closed' && !$ended) {
            $message = 'You can compute results only after the election ends (or is closed).';
        } else {
            // Load ballots
            $ballots = [];

            // Exclude signup marker rows (user_id=0, rank=0)
            $bRes = mysqli_query($con, "SELECT user_id, candidate_id, rank FROM participation WHERE event_id = $event_id AND user_id <> 0 AND rank >= 1 ORDER BY user_id ASC, rank ASC");
          if ($bRes) {
            while ($r = mysqli_fetch_assoc($bRes)) {
              $uid2 = (int)$r['user_id'];
              $cid2 = (int)$r['candidate_id'];
              if (!isset($ballots[$uid2])) $ballots[$uid2] = [];
              $ballots[$uid2][] = $cid2;
            }
          }

            $candidateIds = array_map(fn($c) => (int)$c['candidate_id'], $candidates);
            $computed = compute_irv_winner($ballots, $candidateIds);

            if ($computed['winner'] === null) {
                $message = 'No votes available to compute a result.';
            } else {
                mysqli_begin_transaction($con);
                $winCid = (int)$computed['winner'];
                $score = (int)$computed['score'];

                $del_ok = mysqli_query($con, "DELETE FROM result WHERE event_id = $event_id");
                $ins_ok = false;
                if ($del_ok) {
                  $ins_ok = mysqli_query($con, "INSERT INTO result (event_id, party, score) VALUES ($event_id, $winCid, $score)");
                }

                if ($del_ok && $ins_ok) {
                  mysqli_commit($con);
                  header('Location: event.php?event_id=' . $event_id);
                  exit;
                } else {
                  mysqli_rollback($con);
                  $message = 'Failed to save result.';
                }
            }
        }
    }
}

// Chart data
$labels = [];
$data = [];
foreach ($candidates as $c) {
    $cid = (int)$c['candidate_id'];
    $labels[] = $c['candidate_name'];
    $data[] = (int)($votesByCandidate[$cid] ?? 0);
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <div class="page-header">
    <div>
      <h2>Event #<?php echo (int)$election['event_id']; ?></h2>
      <div class="page-subtitle"><?php echo htmlspecialchars($election['election_type']); ?> — <?php echo htmlspecialchars($election['region']); ?></div>
    </div>
    <div class="btn-row">
      <a href="elections.php"><button type="button" class="secondary">Back</button></a>
      <?php if (!$already_voted): ?>
        <a href="vote.php?event_id=<?php echo $event_id; ?>"><button type="button">Vote</button></a>
      <?php endif; ?>
    </div>
  </div>

  <div style="margin-bottom: 10px;">
    <span class="badge <?php echo $election['status'] === 'open' ? '' : 'neutral'; ?>"><?php echo htmlspecialchars($election['status']); ?></span>
    <span class="badge neutral">Time: <?php echo htmlspecialchars($election['start_date']); ?> → <?php echo htmlspecialchars($election['end_date']); ?></span>
  </div>

  <div class="progress" title="<?php echo $progress; ?>%"><span style="width: <?php echo $progress; ?>%"></span></div>
  <div class="muted"><?php echo $progress; ?>% elapsed</div>

  <?php if ($message !== ''): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Live First-Choice Votes</h2>
  <?php if (count($candidates) === 0): ?>
    <p>No approved candidates in this region yet.</p>
  <?php else: ?>
    <canvas id="votesChart" height="120"></canvas>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Result</h2>
  <?php if ($winner_candidate_id === null): ?>
    <p class="muted">No saved result for this event yet.</p>
  <?php else: ?>
    <p><strong>Winner:</strong> <?php echo htmlspecialchars($winner_name ?? ('Candidate #' . (int)$winner_candidate_id)); ?></p>
    <p><strong>Winning score:</strong> <?php echo (int)$winner_score; ?></p>
  <?php endif; ?>

  <?php if (!$already_voted): ?>
    <p><a href="vote.php?event_id=<?php echo $event_id; ?>"><button type="button">Vote Now</button></a></p>
  <?php else: ?>
    <p class="muted">You have already voted in this event.</p>
  <?php endif; ?>

  <?php if (is_admin()): ?>
    <form method="post" style="margin:0;">
      <input type="hidden" name="action" value="compute_result" />
      <button type="submit" class="secondary">Compute & Save Result</button>
    </form>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  const labels = <?php echo json_encode($labels); ?>;
  const data = <?php echo json_encode($data); ?>;

  if (labels.length) {
    const ctx = document.getElementById('votesChart');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label: 'Rank 1 votes',
          data,
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 }
          }
        }
      }
    });
  }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
