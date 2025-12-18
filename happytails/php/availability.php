<?php
session_start();
include 'db.php';
include 'slots.php';

// Default to today or selected date
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Fetch bookings for that date
$sql = "SELECT booking_time, status FROM bookings WHERE booking_date = ? AND status IN ('pending','confirmed','completed')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $date);
$stmt->execute();
$res = $stmt->get_result();

$occupied = [];
while ($row = $res->fetch_assoc()) {
    $occupied[$row['booking_time']] = $row['status'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Availability - HappyTails</title>
  
</head>
<body>
  <?php include 'nav.php'; ?>
  <main class="container py-4">
    <h1 class="mb-3 text-center">Slot Availability</h1>

    <form method="GET" class="row g-2 justify-content-center mb-3">
      <div class="col-auto">
        <input class="form-control form-control-sm" type="date" name="date" value="<?= htmlspecialchars($date) ?>" required>
      </div>
      <div class="col-auto">
        <button class="btn btn-sm btn-secondary" type="submit">Check</button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-bordered table-sm">
        <tr><th>Time Slot</th><th>Status</th></tr>
        <?php foreach (allowedSlots() as $slot): ?>
          <tr>
            <td><?= htmlspecialchars($slot) ?></td>
            <?php if (isset($occupied[$slot])): ?>
              <td class="text-danger">Occupied (<?= htmlspecialchars($occupied[$slot]) ?>)</td>
            <?php else: ?>
              <td class="text-success">Available</td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </main>
</body>
</html>
