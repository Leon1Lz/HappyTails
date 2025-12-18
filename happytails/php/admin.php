<?php
session_start();
include 'db.php';
include 'slots.php';

// Only admins
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header("Location: login.php");
  exit();
}

$sql = "SELECT * FROM bookings ORDER BY booking_date DESC, booking_time DESC"; // Default sort newest first makes more sense for a dash
$result = $conn->query($sql);

function getAddons($conn, $booking_id)
{
  $q = $conn->prepare("
        SELECT a.addon_name 
        FROM booking_addons ba 
        JOIN addons a ON a.id = ba.addon_id 
        WHERE ba.booking_id = ?
        ORDER BY a.addon_name
    ");
  $q->bind_param("i", $booking_id);
  $q->execute();
  $r = $q->get_result();
  $list = [];
  while ($row = $r->fetch_assoc()) {
    $list[] = $row['addon_name'];
  }
  $q->close();
  return $list;
}

function renderSlotOptions($selectedTime = '')
{
  foreach (allowedSlots() as $value => $label) {
    $selected = ($value === $selectedTime) ? 'selected' : '';
    echo "<option value='" . htmlspecialchars($value, ENT_QUOTES) . "' $selected>" . htmlspecialchars($label) . "</option>";
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Dashboard - HappyTails</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style type="text/tailwindcss">
    body { font-family: 'Montserrat', sans-serif; }
    h1, h2, h3, h4, h5, h6 { font-family: 'Playfair Display', serif; }

    /* Animated Background */
    .hero-section {
      background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
      position: relative;
      overflow: hidden;
    }
    .hero-section::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>');
      animation: backgroundScroll 60s linear infinite;
    }
    @keyframes backgroundScroll {
      0% { transform: translate(0, 0); }
      100% { transform: translate(100px, 100px); }
    }
    
    .floating-shapes .shape { position: absolute; opacity: 0.1; animation: float 20s infinite ease-in-out; font-size: 4rem; color: white; }
    .shape:nth-child(1) { top: 10%; left: 10%; animation-delay: 0s; }
    .shape:nth-child(2) { top: 60%; right: 15%; animation-delay: 5s; }
    .shape:nth-child(3) { bottom: 20%; left: 40%; animation-delay: 10s; }
    @keyframes float {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-30px) rotate(180deg); }
    }

    .luxury-card {
        @apply bg-white rounded-3xl shadow-lg border border-pink-100;
    }
    
    .status-pill { @apply px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide border; }
    .status-pill.pending { @apply bg-yellow-50 text-yellow-700 border-yellow-200; }
    .status-pill.confirmed { @apply bg-cyan-50 text-cyan-700 border-cyan-200; }
    .status-pill.approved { @apply bg-green-50 text-green-700 border-green-200; }
    .status-pill.completed { @apply bg-blue-50 text-blue-700 border-blue-200; }
    .status-pill.cancelled { @apply bg-red-50 text-red-700 border-red-200; }
    .status-pill.no-show { @apply bg-gray-100 text-gray-600 border-gray-300; }

    .form-control-sm-custom {
        @apply px-2 py-1 rounded border border-gray-200 text-xs w-full focus:border-pink-500 focus:ring-1 focus:ring-pink-200 outline-none;
    }
    
    .btn-action { @apply w-full text-xs font-bold py-1.5 px-3 rounded shadow-sm hover:shadow transition-all text-center block mb-1; }
    .btn-success { @apply bg-green-500 hover:bg-green-600 text-white; }
    .btn-info { @apply bg-blue-500 hover:bg-blue-600 text-white; }
    .btn-danger { @apply bg-red-500 hover:bg-red-600 text-white; }
    .btn-warning { @apply bg-yellow-400 hover:bg-yellow-500 text-white; }
    .btn-primary { @apply bg-pink-500 hover:bg-pink-600 text-white; }
    .btn-outline { @apply border border-gray-300 hover:bg-gray-50 text-gray-600; }

  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-12 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">📊</div>
      <div class="shape">⚙️</div>
      <div class="shape">📅</div>
    </div>
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center relative z-20">
      <div>
        <h1 class="text-3xl md:text-4xl font-bold mb-2">Admin Dashboard</h1>
        <p class="text-pink-100 text-lg opacity-90">Central Management Console</p>
      </div>
      <div class="mt-4 md:mt-0 flex gap-4">
        <a href="manage_services.php"
          class="bg-white text-pink-600 hover:bg-pink-50 font-bold py-2 px-6 rounded-full shadow-lg transition-all flex items-center">
          <i class="fas fa-cog mr-2"></i> Manage Services
        </a>
        <a href="admin_bookings.php"
          class="bg-pink-700 hover:bg-pink-800 text-white font-bold py-2 px-6 rounded-full shadow-lg transition-all flex items-center border border-pink-500">
          <i class="fas fa-filter mr-2"></i> Advanced Filter
        </a>
      </div>
    </div>
  </div>

  <main class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-8 -mt-8 relative z-30">

    <!-- Bookings Table -->
    <div class="luxury-card overflow-hidden">
      <div class="p-6 border-b border-pink-100 bg-pink-50/30 flex justify-between items-center">
        <h2 class="text-xl font-bold text-gray-800">All Bookings</h2>
        <div class="text-sm text-gray-500">Sorted by Newest First</div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-gray-50 border-b border-gray-200">
              <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Customer</th>
              <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Pet Info</th>
              <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Service Details</th>
              <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Schedule</th>
              <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
              <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-40">Notes</th>
              <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider w-64 text-center">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <?php while ($row = $result->fetch_assoc()): ?>
              <?php
              $addonsList = getAddons($conn, $row['id']);
              $addonsText = $addonsList ? implode(', ', $addonsList) : 'None';
              $dateParam = urlencode($row['booking_date']);
              $timeParam = urlencode($row['booking_time']);
              $serviceParam = urlencode($row['service']);
              $addonsParam = urlencode(implode(',', $addonsList));
              $customerParam = urlencode($row['customer_name']);
              ?>
              <tr class="hover:bg-pink-50/20 transition-colors group">
                <td class="p-4 align-top">
                  <div class="font-bold text-gray-800"><?= htmlspecialchars($row['customer_name']) ?></div>
                  <div class="text-xs text-gray-500 mt-1"><i
                      class="fas fa-phone-alt text-[10px] mr-1"></i><?= htmlspecialchars($row['phone_number'] ?? '—') ?>
                  </div>
                </td>
                <td class="p-4 align-top">
                  <div class="text-sm font-medium text-pink-600"><?= htmlspecialchars($row['pet_name']) ?></div>
                  <div class="text-xs text-gray-400"><?= htmlspecialchars($row['pet_type']) ?>
                    (<?= htmlspecialchars($row['pet_count']) ?>)</div>
                </td>
                <td class="p-4 align-top">
                  <div class="font-medium text-gray-700"><?= htmlspecialchars($row['service']) ?></div>
                  <div class="text-xs text-gray-500 mt-1">Add-ons: <span
                      class="italic"><?= htmlspecialchars($addonsText) ?></span></div>
                </td>
                <td class="p-4 align-top">
                  <div class="font-bold text-gray-700"><?= date('M d, Y', strtotime($row['booking_date'])) ?></div>
                  <div class="text-xs text-gray-500">
                    <?= htmlspecialchars(allowedSlots()[$row['booking_time']] ?? $row['booking_time']) ?>
                  </div>
                </td>
                <td class="p-4 align-top">
                  <span class="status-pill <?= strtolower($row['status']) ?>">
                    <?= htmlspecialchars($row['status']) ?>
                  </span>
                </td>
                <td class="p-4 align-top text-xs text-gray-500 italic">
                  <?= htmlspecialchars($row['notes'] ?: '—') ?>
                </td>

                <td class="p-4 align-top">
                  <div class="grid grid-cols-2 gap-2">
                    <!-- Actions Column 1 -->
                    <div>
                      <!-- Approve -->
                      <?php if ($row['status'] !== 'approved' && $row['status'] !== 'completed' && $row['status'] !== 'cancelled'): ?>
                        <form action="booking_actions.php" method="POST">
                          <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                          <input type="hidden" name="action" value="approve">
                          <button type="submit" class="btn-action btn-success">Approve</button>
                        </form>
                      <?php endif; ?>

                      <!-- Complete -->
                      <?php if ($row['status'] === 'approved'): ?>
                        <form action="booking_actions.php" method="POST">
                          <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                          <input type="hidden" name="action" value="complete">
                          <button type="submit" class="btn-action btn-info">Complete</button>
                        </form>
                      <?php endif; ?>

                      <!-- Cancel -->
                      <?php if ($row['status'] !== 'cancelled' && $row['status'] !== 'completed'): ?>
                        <form action="booking_actions.php" method="POST">
                          <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                          <input type="hidden" name="action" value="cancel">
                          <button type="submit" class="btn-action btn-danger">Cancel</button>
                        </form>
                      <?php endif; ?>

                      <!-- Delete -->
                      <form action="booking_actions.php" method="POST"
                        onsubmit="return confirm('Delete booking? This cannot be undone.');">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit"
                          class="btn-action btn-outline border-red-200 text-red-400 hover:bg-red-50 hover:text-red-600 mt-2">Delete</button>
                      </form>
                    </div>

                    <!-- Actions Column 2 (Edits) -->
                    <div class="space-y-2">
                      <!-- Edit / Reschedule -->
                      <div class="bg-gray-50 p-2 rounded border border-gray-100">
                        <form action="booking_actions.php" method="POST">
                          <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                          <input type="hidden" name="action" value="reschedule">
                          <div class="space-y-1 mb-1">
                            <input type="date" name="booking_date" class="form-control-sm-custom" required>
                            <select name="booking_time" class="form-control-sm-custom" required>
                              <option value="">Time</option>
                              <?php renderSlotOptions($row['booking_time']); ?>
                            </select>
                          </div>
                          <button type="submit" class="btn-action btn-primary text-[10px] py-1">Reschedule</button>
                        </form>
                      </div>

                      <!-- Rebook -->
                      <a class="btn-action bg-cyan-500 hover:bg-cyan-600 text-white block !no-underline"
                        href="booking.php?date=<?= $dateParam ?>&time=<?= $timeParam ?>&service=<?= $serviceParam ?>&addons=<?= $addonsParam ?>&customer=<?= $customerParam ?>">
                        Rebook
                      </a>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php $conn->close(); ?>