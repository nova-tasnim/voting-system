<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_login();

$user_id = current_user_id();

$stmt = $conn->prepare(
    'SELECT e.event_id, e.election_type, e.region, e.start_date, e.end_date, pa.rank, p.name AS candidate_name '
    . 'FROM participation pa '
    . 'JOIN election e ON e.event_id = pa.event_id '
    . 'JOIN person p ON p.id = pa.candidate_id '
    . 'WHERE pa.user_id = ? '
    . 'ORDER BY e.event_id DESC, pa.rank ASC'
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$res = $stmt->get_result();

$byEvent = [];
while ($row = $res->fetch_assoc()) {
    $eid = (int)$row['event_id'];
    if (!isset($byEvent[$eid])) {
        $byEvent[$eid] = [
            'event_id' => $eid,
            'election_type' => $row['election_type'],
            'region' => $row['region'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'ranks' => []
        ];
    }
    $byEvent[$eid]['ranks'][] = [
        'rank' => (int)$row['rank'],
        'candidate_name' => $row['candidate_name']
    ];
}
$stmt->close();

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <div class="page-header">
    <div>
      <h2>My Voting History</h2>
      <div class="page-subtitle">Your ranked ballots by event</div>
    </div>
    <div class="btn-row">
      <a href="elections.php"><button type="button" class="secondary">Elections</button></a>
    </div>
  </div>
  <?php if (count($byEvent) === 0): ?>
    <p>You have not voted in any event yet.</p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr>
          <th>Event</th>
          <th>Type</th>
          <th>Region</th>
          <th>Time</th>
          <th>Your Rankings</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($byEvent as $evt): ?>
          <tr>
            <td><?php echo (int)$evt['event_id']; ?></td>
            <td><?php echo htmlspecialchars($evt['election_type']); ?></td>
            <td><?php echo htmlspecialchars($evt['region']); ?></td>
            <td>
              <?php echo htmlspecialchars($evt['start_date']); ?>
              <br />
              <?php echo htmlspecialchars($evt['end_date']); ?>
            </td>
            <td>
              <?php foreach ($evt['ranks'] as $r): ?>
                <div><strong><?php echo (int)$r['rank']; ?>.</strong> <?php echo htmlspecialchars($r['candidate_name']); ?></div>
              <?php endforeach; ?>
            </td>
            <td>
              <a href="event.php?event_id=<?php echo (int)$evt['event_id']; ?>"><button type="button" class="secondary">View</button></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
