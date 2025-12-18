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

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$firstDay = $month . "-01";
$lastDay = date("Y-m-t", strtotime($firstDay));

$prevMonth = date("Y-m", strtotime("-1 month", strtotime($firstDay)));
$nextMonth = date("Y-m", strtotime("+1 month", strtotime($firstDay)));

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

if ($role === 'admin') {
  $sql = "SELECT * FROM bookings WHERE booking_date BETWEEN ? AND ?";
  $params = array_merge([$firstDay, $lastDay], $params);
  $types = "ss" . $types;
} else {
  $sql = "SELECT * FROM bookings WHERE booking_date BETWEEN ? AND ? AND customer_id = ?";
  $params = array_merge([$firstDay, $lastDay, $user_id], $params);
  $types = "ssi" . $types;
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Monthly Dashboard - HappyTails</title>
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
    .calendar-grid { @apply grid grid-cols-7 gap-1 md:gap-3 bg-gray-50 p-2 md:p-4 rounded-xl border border-gray-100; }
    .calendar-day-header { @apply text-center text-gray-500 font-bold uppercase text-xs py-2; }
    .calendar-day { 
        @apply bg-white rounded-xl shadow-sm border border-gray-100 min-h-[100px] md:min-h-[140px] p-2 md:p-3 relative flex flex-col transition-all hover:shadow-md hover:scale-[1.02] hover:border-pink-200 hover:z-10; 
    }
    .calendar-day.empty { @apply bg-transparent border-none shadow-none; }
    .day-number { @apply text-lg font-bold text-gray-400 mb-1 block; }
    .current-day .day-number { @apply text-pink-500; }
    
    .cal-event { @apply p-1.5 rounded-lg mb-1 text-[0.65rem] border-l-2 shadow-sm transition-all hover:shadow-md cursor-pointer block leading-tight; }
    .status-pending { @apply bg-yellow-50 border-yellow-400 text-yellow-800; }
    .status-confirmed { @apply bg-blue-50 border-blue-400 text-blue-800; }
    .status-completed { @apply bg-gray-50 border-gray-400 text-gray-600; }
    .status-cancelled { @apply bg-red-50 border-red-400 text-red-800; }
    
    .slot-dot { @apply inline-block w-1.5 h-1.5 rounded-full mr-1; }
    .available-dot { @apply bg-green-400; }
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
          <?= $role === 'admin' ? 'Admin Monthly Dashboard' : 'My Monthly Calendar' ?>
        </h1>
        <p class="text-pink-100 text-lg opacity-90"><?= date('F Y', strtotime($firstDay)) ?></p>
      </div>

      <!-- Month Navigation -->
      <div
        class="mt-4 md:mt-0 flex items-center gap-4 bg-white/10 backdrop-blur-md p-2 rounded-2xl border border-white/20">
        <a href="?month=<?= $prevMonth ?>" class="text-white hover:text-pink-200 transition-colors p-2"><i
            class="fas fa-chevron-left text-xl"></i></a>
        <span class="font-bold text-lg min-w-[120px] text-center"><?= date('M Y', strtotime($firstDay)) ?></span>
        <a href="?month=<?= $nextMonth ?>" class="text-white hover:text-pink-200 transition-colors p-2"><i
            class="fas fa-chevron-right text-xl"></i></a>
      </div>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 -mt-8 relative z-30">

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
        <input type="hidden" name="month" value="<?= htmlspecialchars($month) ?>">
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
    <div class="luxury-card p-2 md:p-6 overflow-hidden">
      <div class="calendar-grid">
        <!-- Headers -->
        <?php
        $weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        foreach ($weekdays as $wd) {
          echo "<div class='calendar-day-header'>$wd</div>";
        }

        $period = new DatePeriod(
          new DateTime($firstDay),
          new DateInterval('P1D'),
          (new DateTime($lastDay))->modify('+1 day')
        );

        // Adjust first weekday to align with columns (0=Sun, 6=Sat)
        $firstWeekday = (new DateTime($firstDay))->format('w');
        for ($i = 0; $i < $firstWeekday; $i++) {
          echo "<div class='calendar-day empty'></div>";
        }

        foreach ($period as $dt):
          $dateStr = $dt->format('Y-m-d');
          $isToday = ($dateStr === date('Y-m-d'));
          ?>
          <div class="calendar-day <?= $isToday ? 'current-day ring-2 ring-pink-100' : '' ?>">
            <span class="day-number"><?= $dt->format('j') ?></span>

            <div class="flex-grow overflow-y-auto max-h-[140px] pr-1 scrollbar-thin scrollbar-thumb-pink-100">
              <?php
              // Bookings for this day
              $hasBookings = false;
              foreach (allowedSlots() as $value => $label):
                if (isset($occupied[$dateStr][$value])):
                  $hasBookings = true;
                  foreach ($occupied[$dateStr][$value] as $b): ?>
                    <a href="booking.php?date=<?= urlencode($b['booking_date']) ?>&time=<?= urlencode($b['booking_time']) ?>&service=<?= urlencode($b['service']) ?>"
                      class="cal-event status-<?= $b['status'] ?>" title="<?= $b['service'] ?> for <?= $b['customer_name'] ?>">
                      <div class="font-bold truncate"><?= date('g:ia', strtotime($b['booking_time'])) ?></div>
                      <div class="truncate opacity-75"><?= htmlspecialchars($b['customer_name']) ?></div>
                    </a>
                  <?php endforeach;
                endif;
              endforeach;

              // If available and no bookings (or just show availability dots)
              // For brevity, maybe just a "Book" button if completely empty or a small + icon
              ?>

              <?php if (!$hasBookings && strtotime($dateStr) >= strtotime(date('Y-m-d'))): ?>
                <a href="booking.php?date=<?= urlencode($dateStr) ?>"
                  class="mt-auto text-center text-xs text-pink-400 hover:text-pink-600 hover:bg-pink-50 rounded py-1 border border-transparent hover:border-pink-200 transition-all">
                  <i class="fas fa-plus-circle"></i> Book
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php
$conn->close();
?>