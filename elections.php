<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_login();

$user_id = current_user_id();

$con = $conn;

// list elections
$elections = [];
$list_query = 'SELECT event_id, election_type, region, status, start_date, end_date FROM election ORDER BY event_id DESC';
$result = mysqli_query($con, $list_query);
if ($result) {
  while ($row = mysqli_fetch_assoc($result)) {
    $elections[] = $row;
  }
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <div class="page-header">
    <div>
      <h2>Elections</h2>
      <div class="page-subtitle">Track event progress and vote with ranked choices</div>
    </div>
    <div class="btn-row">
      <a href="history.php"><button type="button" class="secondary">My History</button></a>
    </div>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Type</th>
        <th>Region</th>
        <th>Status</th>
        <th>Time</th>
        <th>Progress</th>
        <th>Votes (rank 1)</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($elections as $row): ?>
        <?php
          $eid = (int)$row['event_id'];

          // Count submitted ballots (rank 1 entries)
          $vote_count = 0;
          $count_query = "SELECT COUNT(*) AS vote_count FROM participation WHERE event_id = $eid AND rank = 1";
          $count_res = mysqli_query($con, $count_query);
          if ($count_res) {
            $count_row = mysqli_fetch_assoc($count_res);
            $vote_count = (int)($count_row['vote_count'] ?? 0);
          }


          // Already voted?
          $already_voted = false;
          $uid = (int)$user_id;
          $already_query = "SELECT 1 FROM participation WHERE event_id = $eid AND user_id = $uid LIMIT 1";
          $already_res = mysqli_query($con, $already_query);
          if ($already_res && mysqli_num_rows($already_res) > 0) {
            $already_voted = true;
          }

          $now = time();
          $start_ts = strtotime($row['start_date']);
          $end_ts = strtotime($row['end_date']);
          $progress = 0;
          if ($start_ts !== false && $end_ts !== false && $end_ts > $start_ts) {
            if ($now <= $start_ts) {
              $progress = 0;
            } elseif ($now >= $end_ts) {
              $progress = 100;
            } else {
              $progress = (int)floor((($now - $start_ts) / ($end_ts - $start_ts)) * 100);
            }
          }

          $is_open_time = ($start_ts !== false && $end_ts !== false) ? ($now >= $start_ts && $now <= $end_ts) : false;
          $can_vote = (!$already_voted) && ($row['status'] === 'open') && $is_open_time;
        ?>
        <tr>
          <td><?php echo $eid; ?></td>
          <td><?php echo htmlspecialchars($row['election_type']); ?></td>
          <td><?php echo htmlspecialchars($row['region']); ?></td>
          <td><span class="badge <?php echo $row['status'] === 'open' ? '' : 'neutral'; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
          <td>
            <?php echo htmlspecialchars($row['start_date']); ?>
            <br />
            <?php echo htmlspecialchars($row['end_date']); ?>
          </td>
          <td>
            <div class="progress" title="<?php echo $progress; ?>%">
              <span style="width: <?php echo $progress; ?>%"></span>
            </div>
            <div class="muted"><?php echo $progress; ?>%</div>
          </td>
          <td><?php echo (int)$vote_count; ?></td>
          <td>
            <a href="event.php?event_id=<?php echo $eid; ?>"><button type="button" class="secondary">View</button></a>
            <?php if ($can_vote): ?>
              <a href="vote.php?event_id=<?php echo $eid; ?>"><button type="button">Vote</button></a>
            <?php else: ?>
              <span class="muted">-</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
