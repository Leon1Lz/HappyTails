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

$startDate = isset($_GET['start']) ? $_GET['start'] : date('Y-m-d');

// Build 7-day range
$dates = [];
for ($i = 0; $i < 7; $i++) {
  $dates[] = date('Y-m-d', strtotime($startDate . " +$i day"));
}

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
$placeholders = implode(',', array_fill(0, count($dates), '?'));
$sql = "";
if ($role === 'admin') {
  $sql = "SELECT * FROM bookings WHERE booking_date IN ($placeholders)";
  $params = array_merge($dates, $params);
  $types = str_repeat('s', count($dates)) . $types;
} else {
  $sql = "SELECT * FROM bookings WHERE booking_date IN ($placeholders) AND customer_id = ?";
  $params = array_merge($dates, [$user_id], $params);
  $types = str_repeat('s', count($dates)) . "i" . $types;
}

if ($conditions) {
  if (strpos($sql, 'WHERE') !== false) {
    $sql .= " AND " . implode(" AND ", $conditions);
  } else {
    $sql .= " WHERE " . implode(" AND ", $conditions); // Fallback usually not hit
  }
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$occupied = [];
while ($row = $res->fetch_assoc()) {
  $occupied[$row['booking_date']][$row['booking_time']][] = $row;
}
$stmt->close();

$servicesFilter = $conn->query("SELECT DISTINCT service FROM bookings ORDER BY service");
$customersFilter = ($role === 'admin') ? $conn->query("SELECT DISTINCT customer_name FROM bookings ORDER BY customer_name") : null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Weekly Availability - HappyTails</title>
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
    
    /* Filter Controls */
    .form-control { @apply w-full px-4 py-2 rounded-lg border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50; }
    .form-select {
        @apply w-full px-4 py-2 rounded-lg border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50 appearance-none bg-no-repeat pr-8;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.5rem center;
        background-size: 1.5em 1.5em;
    }

    /* Grid Table Styles */
    .calendar-grid { @apply border-collapse w-full text-sm; }
    .calendar-grid th { @apply p-3 bg-gray-50 border border-gray-100 text-gray-600 font-bold uppercase text-xs; }
    .calendar-grid td { @apply p-2 border border-gray-100 align-top h-32 hover:bg-pink-50/10 transition-colors; }
    
    /* Card in Calendar */
    .cal-event { @apply p-2 rounded-lg mb-1 text-xs border-l-4 shadow-sm transition-all hover:shadow-md hover:scale-105 cursor-pointer block; }
    .status-pending { @apply bg-yellow-50 border-yellow-400 text-yellow-800; }
    .status-confirmed { @apply bg-blue-50 border-blue-400 text-blue-800; }
    .status-completed { @apply bg-gray-50 border-gray-400 text-gray-600; }
    .status-cancelled { @apply bg-red-50 border-red-400 text-red-800; }
    
    .available-slot { @apply text-center p-1 rounded border border-dashed border-gray-200 text-gray-400 hover:border-pink-300 hover:bg-pink-50 hover:text-pink-600 block transition-all mb-1; }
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
          <?= $role === 'admin' ? 'Admin Weekly Dashboard' : 'My Weekly Calendar' ?>
        </h1>
        <p class="text-pink-100 text-lg opacity-90">
          Week of <?= date('M j', strtotime($startDate)) ?> - <?= date('M j, Y', strtotime($startDate . ' +6 days')) ?>
        </p>
      </div>

      <!-- Date Selector -->
      <form method="GET"
        class="mt-4 md:mt-0 flex items-center bg-white/10 backdrop-blur-md p-2 rounded-2xl border border-white/20">
        <input type="date" name="start" value="<?= htmlspecialchars($startDate) ?>"
          class="bg-transparent text-white placeholder-white/70 border-none focus:ring-0 text-lg font-medium [&::-webkit-calendar-picker-indicator]:invert"
          required onchange="this.form.submit()">
      </form>
    </div>
  </div>

  <main class="max-w-[95%] mx-auto px-2 py-8 -mt-8 relative z-30">

    <!-- Legend & Filters -->
    <div class="luxury-card p-4 mb-8 flex flex-col md:flex-row gap-4 items-center justify-between">
      <div class="flex flex-wrap gap-3 items-center">
        <span class="text-gray-500 font-bold text-xs uppercase">Key:</span>
        <span class="flex items-center gap-1 text-xs font-medium text-gray-600"><span
            class="w-3 h-3 rounded bg-green-100 border border-green-300"></span> Available</span>
        <span class="flex items-center gap-1 text-xs font-medium text-gray-600"><span
            class="w-3 h-3 rounded bg-yellow-100 border border-yellow-300"></span> Pending</span>
        <span class="flex items-center gap-1 text-xs font-medium text-gray-600"><span
            class="w-3 h-3 rounded bg-blue-100 border border-blue-300"></span> Confirmed</span>
        <span class="flex items-center gap-1 text-xs font-medium text-gray-600"><span
            class="w-3 h-3 rounded bg-gray-100 border border-gray-300"></span> Completed</span>
      </div>

      <!-- Simple Filters -->
      <form method="GET" class="flex flex-wrap gap-3 items-center w-full md:w-auto">
        <input type="hidden" name="start" value="<?= htmlspecialchars($startDate) ?>">
        <?php if ($role === 'admin'): ?>
          <select name="customer" class="form-select w-40 text-sm py-1" onchange="this.form.submit()">
            <option value="">All Customers</option>
            <?php while ($c = $customersFilter->fetch_assoc()): ?>
              <option value="<?= htmlspecialchars($c['customer_name']) ?>" <?= (($_GET['customer'] ?? '') == $c['customer_name']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['customer_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        <?php endif; ?>
      </form>
    </div>

    <!-- Calendar Grid -->
    <div class="luxury-card overflow-x-auto">
      <table class="calendar-grid w-full min-w-[800px]">
        <thead>
          <tr>
            <th class="w-32 bg-gray-50 text-gray-400 sticky left-0 z-10 border-r border-gray-200">Time</th>
            <?php foreach ($dates as $d): ?>
              <th class="w-min-[140px] <?= ($d === date('Y-m-d')) ? 'bg-pink-50 text-pink-600' : '' ?>">
                <?= date('D', strtotime($d)) ?><br>
                <span class="text-lg"><?= date('j', strtotime($d)) ?></span>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach (allowedSlots() as $value => $label): ?>
            <tr>
              <!-- Time Column -->
              <td
                class="bg-gray-50 border-r border-gray-200 font-bold text-gray-500 text-center align-middle sticky left-0 z-10">
                <?= htmlspecialchars($label) ?>
              </td>

              <!-- Days Columns -->
              <?php foreach ($dates as $d): ?>
                <td class="relative group">
                  <?php if (isset($occupied[$d][$value])): ?>
                    <?php foreach ($occupied[$d][$value] as $b): ?>
                      <div class="cal-event status-<?= $b['status'] ?>">
                        <div class="font-bold truncate"><?= htmlspecialchars($b['customer_name']) ?></div>
                        <div class="text-[0.65rem] truncate opacity-75"><?= htmlspecialchars($b['service']) ?></div>
                        <div class="mt-1 flex justify-between items-center">
                          <span class="text-[0.6rem] uppercase tracking-wide font-bold opacity-60"><?= $b['status'] ?></span>
                          <a href="booking.php?date=<?= urlencode($b['booking_date']) ?>&time=<?= urlencode($b['booking_time']) ?>&service=<?= urlencode($b['service']) ?>"
                            class="text-pink-500 hover:text-pink-700" title="Book Again"><i class="fas fa-redo text-xs"></i></a>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <!-- Available -->
                    <?php if (isSlotAvailable($conn, $d, $value)): ?>
                      <a href="booking.php?date=<?= urlencode($d) ?>&time=<?= urlencode($value) ?>"
                        class="available-slot h-full flex flex-col items-center justify-center opacity-0 group-hover:opacity-100">
                        <i class="fas fa-plus mb-1"></i>
                        <span class="text-[0.65rem] font-bold uppercase tracking-wider">Book</span>
                      </a>
                    <?php else: ?>
                      <div class="h-full bg-gray-100/30 flex items-center justify-center text-gray-300 text-xs italic">
                        Blocked
                      </div>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php
$conn->close();
?>