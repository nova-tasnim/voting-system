<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_admin();

$message = '';

$con = $conn;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidate_id = (int)($_POST['candidate_id'] ?? 0);
    $action = trim($_POST['action'] ?? '');

    if ($candidate_id > 0 && ($action === 'approve' || $action === 'reject')) {
        $new_status = $action === 'approve' ? 'approved' : 'rejected';

    $new_status = mysqli_real_escape_string($con, $new_status);
    $update_query = "UPDATE candidate SET status = '$new_status' WHERE id = $candidate_id";
    $result_query = mysqli_query($con, $update_query);

    if ($result_query) {
            $message = 'Updated candidate status.';
        } else {
            $message = 'Failed to update candidate.';
        }
    }
}

$candidates = [];
$list_query =
  "SELECT c.id, p.name, p.email, p.region, c.party, c.status " .
  "FROM candidate c JOIN person p ON p.id = c.id " .
  "ORDER BY FIELD(c.status,'pending','approved','rejected'), c.id DESC";

$res = mysqli_query($con, $list_query);
if ($res) {
  while ($row = mysqli_fetch_assoc($res)) {
    $candidates[] = $row;
  }
}

require_once __DIR__ . '/header.php';
?>

<div class="card">
  <h2>Admin: Candidate Requests</h2>
  <p class="muted">Tip: mark any user as admin by setting <code>person.is_admin=1</code> in the DB.</p>

  <?php if ($message !== ''): ?>
    <div class="msg"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <table class="table">
    <thead>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Region</th>
        <th>Party</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($candidates as $row): ?>
        <tr>
          <td><?php echo (int)$row['id']; ?></td>
          <td><?php echo htmlspecialchars($row['name']); ?></td>
          <td><?php echo htmlspecialchars($row['email']); ?></td>
          <td><?php echo htmlspecialchars($row['region']); ?></td>
          <td><?php echo htmlspecialchars($row['party']); ?></td>
          <td><?php echo htmlspecialchars($row['status']); ?></td>
          <td>
            <?php if ($row['status'] === 'pending'): ?>
              <form method="post" style="display:inline; margin:0;">
                <input type="hidden" name="candidate_id" value="<?php echo (int)$row['id']; ?>" />
                <input type="hidden" name="action" value="approve" />
                <button type="submit">Approve</button>
              </form>
              <form method="post" style="display:inline; margin:0;">
                <input type="hidden" name="candidate_id" value="<?php echo (int)$row['id']; ?>" />
                <input type="hidden" name="action" value="reject" />
                <button type="submit" class="secondary">Reject</button>
              </form>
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
