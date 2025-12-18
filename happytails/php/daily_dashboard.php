<?php
session_start();
include 'db.php';
include 'slots.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// --- FILTERS ---
$conditions = [];
$params = [];
$types = "";

if (!empty($_GET['service'])) {
  $conditions[] = "service = ?";
  $params[] = $_GET['service'];
  $types .= "s";
}

if (!empty($_GET['status'])) {
  $conditions[] = "status = ?";
  $params[] = $_GET['status'];
  $types .= "s";
}

if ($role === 'admin' && !empty($_GET['customer'])) {
  $conditions[] = "customer_name = ?";
  $params[] = $_GET['customer'];
  $types .= "s";
}

// --- BASE QUERY ---
if ($role === 'admin') {
  $sql = "SELECT * FROM bookings WHERE booking_date = ?";
  $params = array_merge([$date], $params);
  $types = "s" . $types;
} else {
  $sql = "SELECT * FROM bookings WHERE booking_date = ? AND customer_id = ?";
  $params = array_merge([$date, $user_id], $params);
  $types = "si" . $types;
}

if ($conditions) {
  $sql .= " AND " . implode(" AND ", $conditions);
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$occupied = [];
while ($row = $res->fetch_assoc()) {
  $occupied[$row['booking_time']][] = $row;
}
$stmt->close();

$servicesFilter = $conn->query("SELECT DISTINCT service FROM bookings ORDER BY service");
$customersFilter = ($role === 'admin') ? $conn->query("SELECT DISTINCT customer_name FROM bookings ORDER BY customer_name") : null;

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
    echo '<option value="' . htmlspecialchars($value) . '" ' . $selected . '>' . htmlspecialchars($label) . '</option>';
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Daily Dashboard - HappyTails</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
    
    /* Floating Shapes */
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
    
    /* Form Styles */
    .form-control { @apply w-full px-4 py-2 rounded-lg border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50; }
    .form-select {
        @apply w-full px-4 py-2 rounded-lg border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50 appearance-none bg-no-repeat pr-8;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.5rem center;
        background-size: 1.5em 1.5em;
    }

    /* Slot Styles */
    .slot-row { @apply border-b border-gray-100 last:border-0 hover:bg-pink-50/30 transition-colors duration-200; }
    .slot-time { @apply py-4 px-4 font-bold text-gray-600 w-32 align-top; }
    .slot-content { @apply py-4 px-4; }
    
    .status-badge { @apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium; }
    .status-available { @apply bg-green-100 text-green-800; }
    .status-pending { @apply bg-yellow-100 text-yellow-800; }
    .status-confirmed { @apply bg-blue-100 text-blue-800; }
    .status-completed { @apply bg-gray-100 text-gray-800; }
    .status-cancelled { @apply bg-red-100 text-red-800; }

    .booking-card { @apply bg-white border border-gray-200 rounded-xl p-3 mb-2 shadow-sm transition-all hover:shadow-md hover:border-pink-200; }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-12 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">📅</div>
      <div class="shape">✂️</div>
      <div class="shape">✨</div>
    </div>
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center relative z-20">
      <div>
        <h1 class="text-3xl md:text-4xl font-bold mb-2">
          <?= $role === 'admin' ? 'Admin Daily Dashboard' : 'My Daily Bookings' ?>
        </h1>
        <p class="text-pink-100 text-lg opacity-90"><?= date('l, F j, Y', strtotime($date)) ?></p>
      </div>

      <!-- Date Selector -->
      <form method="GET"
        class="mt-4 md:mt-0 flex items-center bg-white/10 backdrop-blur-md p-2 rounded-2xl border border-white/20">
        <input type="date" name="date" value="<?= htmlspecialchars($date) ?>"
          class="bg-transparent text-white placeholder-white/70 border-none focus:ring-0 text-lg font-medium [&::-webkit-calendar-picker-indicator]:invert"
          required onchange="this.form.submit()">
      </form>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 -mt-8 relative z-30">

    <!-- Filters -->
    <div class="luxury-card p-4 mb-8 flex flex-wrap gap-4 items-center justify-between">
      <form method="GET" class="flex flex-wrap gap-3 items-center w-full md:w-auto">
        <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">

        <div class="flex items-center gap-2">
          <i class="fas fa-filter text-pink-500"></i>
          <span class="font-bold text-gray-700 text-sm uppercase">Filter By:</span>
        </div>

        <select name="service" class="form-select w-40 text-sm" onchange="this.form.submit()">
          <option value="">All Services</option>
          <?php while ($s = $servicesFilter->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($s['service']) ?>" <?= (($_GET['service'] ?? '') == $s['service']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($s['service']) ?>
            </option>
          <?php endwhile; ?>
        </select>

        <select name="status" class="form-select w-40 text-sm" onchange="this.form.submit()">
          <option value="">All Statuses</option>
          <option value="pending" <?= ($_GET['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
          <option value="confirmed" <?= ($_GET['status'] ?? '') === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
          <option value="completed" <?= ($_GET['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
          <option value="cancelled" <?= ($_GET['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>

        <?php if ($role === 'admin'): ?>
          <select name="customer" class="form-select w-40 text-sm" onchange="this.form.submit()">
            <option value="">All Customers</option>
            <?php while ($c = $customersFilter->fetch_assoc()): ?>
              <option value="<?= htmlspecialchars($c['customer_name']) ?>" <?= (($_GET['customer'] ?? '') == $c['customer_name']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['customer_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        <?php endif; ?>
      </form>

      <!-- Legend -->
      <div class="flex gap-3 text-xs font-medium text-gray-500 flex-wrap">
        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-green-400"></span> Available</span>
        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-yellow-400"></span> Pending</span>
        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-blue-400"></span> Confirmed</span>
        <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-gray-400"></span> Completed</span>
      </div>
    </div>

    <!-- Timeline / Schedule -->
    <div class="luxury-card overflow-hidden">
      <?php foreach (allowedSlots() as $value => $label): ?>
        <div class="slot-row flex flex-col md:flex-row">
          <div class="slot-time md:border-r border-gray-100 bg-gray-50/50">
            <?= htmlspecialchars($label) ?>
          </div>
          <div class="slot-content flex-grow">
            <?php if (isset($occupied[$value])): ?>
              <?php foreach ($occupied[$value] as $b):
                $statusColor = match ($b['status']) {
                  'pending' => 'border-l-4 border-yellow-400 bg-yellow-50',
                  'confirmed' => 'border-l-4 border-blue-400 bg-blue-50',
                  'completed' => 'border-l-4 border-gray-400 bg-gray-50',
                  'cancelled' => 'border-l-4 border-red-400 bg-red-50',
                  default => 'border-l-4 border-gray-200'
                };
                ?>
                <div class="booking-card <?= $statusColor ?>">
                  <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2">
                    <div>
                      <div class="flex items-center gap-2 mb-1">
                        <span class="font-bold text-gray-800"><?= htmlspecialchars($b['customer_name']) ?></span>
                        <span class="status-badge status-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span>
                      </div>
                      <div class="text-sm text-gray-600">
                        <i class="fas fa-cut text-pink-400 mr-1"></i> <?= htmlspecialchars($b['service']) ?>
                        <?php if (!empty($b['notes'])): ?>
                          <span class="block mt-1 text-xs text-gray-500 italic"><i class="fas fa-sticky-note mr-1"></i>
                            <?= htmlspecialchars($b['notes']) ?></span>
                        <?php endif; ?>
                      </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-2 mt-2 md:mt-0 flex-wrap">
                      <?php if ($role === 'admin'): ?>
                        <?php if (in_array($b['status'], ['pending', 'confirmed'])): ?>
                          <form action="booking_actions.php" method="POST" class="inline">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit"
                              class="bg-green-100 text-green-600 hover:bg-green-200 px-3 py-1 rounded-lg text-xs font-bold transition-colors">Approve</button>
                          </form>
                          <form action="booking_actions.php" method="POST" class="inline">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit"
                              class="bg-red-100 text-red-600 hover:bg-red-200 px-3 py-1 rounded-lg text-xs font-bold transition-colors">Cancel</button>
                          </form>
                        <?php endif; ?>

                        <?php if ($b['status'] === 'confirmed'): ?>
                          <form action="booking_actions.php" method="POST" class="inline">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <input type="hidden" name="action" value="complete">
                            <button type="submit"
                              class="bg-gray-100 text-gray-600 hover:bg-gray-200 px-3 py-1 rounded-lg text-xs font-bold transition-colors">Complete</button>
                          </form>
                        <?php endif; ?>

                        <a href="booking.php?date=<?= urlencode($b['booking_date']) ?>&time=<?= urlencode($b['booking_time']) ?>&service=<?= urlencode($b['service']) ?>&addons=<?= urlencode(implode(',', getAddons($conn, $b['id']))) ?>&customer=<?= urlencode($b['customer_name']) ?>"
                          class="text-pink-600 hover:text-pink-800 text-xs font-bold underline ml-2">Rebook</a>

                      <?php else: ?>
                        <!-- Customer Actions -->
                        <?php if (in_array($b['status'], ['pending', 'confirmed'])): ?>
                          <!-- Simple Reschedule/Cancel for customer could be complex inline, keeping simple Cancel for now or just text -->
                          <form action="booking_actions.php" method="POST" class="inline">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit"
                              class="text-red-500 hover:text-red-700 text-xs font-bold border border-red-200 bg-red-50 px-3 py-1 rounded-lg">Cancel</button>
                          </form>
                        <?php endif; ?>
                        <a href="booking.php?date=<?= urlencode($b['booking_date']) ?>&time=<?= urlencode($b['booking_time']) ?>&service=<?= urlencode($b['service']) ?>&addons=<?= urlencode(implode(',', getAddons($conn, $b['id']))) ?>&customer=<?= urlencode($b['customer_name']) ?>"
                          class="text-pink-600 hover:text-pink-800 text-xs font-bold underline ml-2">Book Again</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <!-- Empty / Available Slot -->
              <div
                class="flex items-center justify-between group cursor-pointer hover:bg-pink-50 p-2 rounded-xl transition-colors dashed border border-gray-100">
                <span class="text-gray-400 text-sm italic">Available Slot</span>
                <a href="booking.php?date=<?= urlencode($date) ?>&time=<?= urlencode($value) ?>"
                  class="text-pink-500 font-bold text-sm bg-pink-50 px-4 py-2 rounded-full opacity-0 group-hover:opacity-100 transition-all hover:bg-pink-100 hover:scale-105">
                  Book Now <i class="fas fa-arrow-right ml-1"></i>
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php
$conn->close();
?>