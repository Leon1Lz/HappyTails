<?php
session_start();
include 'db.php';
include 'slots.php';

// Only customers (case-insensitive)

$role = strtolower(trim($_SESSION['role'] ?? ''));
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php?next=mybookings.php");
  exit();
}

if ($role === 'admin') {
  // Admins see all bookings
  $sql = "SELECT * FROM bookings ORDER BY booking_date, booking_time";
  $stmt = $conn->prepare($sql);
  $stmt->execute();
  $result = $stmt->get_result();
} else {
  // Customers see only their own bookings
  $customer_id = (int) $_SESSION['user_id'];
  $sql = "SELECT * FROM bookings WHERE customer_id = ? ORDER BY booking_date, booking_time";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $customer_id);
  $stmt->execute();
  $result = $stmt->get_result();
}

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
<html lang="en" class="h-full bg-gray-50">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>My Bookings - HappyTails</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body {
      font-family: 'Montserrat', sans-serif;
    }

    h1,
    h2,
    h3,
    h4,
    h5,
    h6 {
      font-family: 'Playfair Display', serif;
    }

    /* Animated Background (from index.html) */
    .hero-section {
      background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
      position: relative;
      overflow: hidden;
    }

    .hero-section::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>');
      animation: backgroundScroll 60s linear infinite;
    }

    @keyframes backgroundScroll {
      0% {
        transform: translate(0, 0);
      }

      100% {
        transform: translate(100px, 100px);
      }
    }

    /* Floating Shapes */
    .floating-shapes .shape {
      position: absolute;
      opacity: 0.1;
      animation: float 20s infinite ease-in-out;
      font-size: 4rem;
      color: white;
    }

    .shape:nth-child(1) {
      top: 10%;
      left: 10%;
      animation-delay: 0s;
    }

    .shape:nth-child(2) {
      top: 60%;
      right: 15%;
      animation-delay: 5s;
    }

    .shape:nth-child(3) {
      bottom: 20%;
      left: 40%;
      animation-delay: 10s;
    }

    @keyframes float {

      0%,
      100% {
        transform: translateY(0) rotate(0deg);
      }

      50% {
        transform: translateY(-30px) rotate(180deg);
      }
    }

    .luxury-card {
      background: white;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
      transition: all 0.4s ease;
      position: relative;
      overflow: hidden;
      border: 1px solid rgba(236, 72, 153, 0.1);
    }

    .luxury-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 20px 60px rgba(236, 72, 153, 0.15);
      border-color: rgba(236, 72, 153, 0.3);
    }

    /* Action Button Styles */
    .btn-glass {
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: white;
      transition: all 0.3s ease;
    }

    .btn-glass:hover {
      background: rgba(255, 255, 255, 0.3);
      transform: translateY(-2px);
    }

    /* Status Badges */
    .status-badge {
      @apply px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide;
    }

    .status-confirmed {
      @apply bg-green-50 text-green-600 border border-green-200;
    }

    .status-pending {
      @apply bg-yellow-50 text-yellow-600 border border-yellow-200;
    }

    .status-cancelled {
      @apply bg-red-50 text-red-600 border border-red-200;
    }

    .status-completed {
      @apply bg-gray-50 text-gray-600 border border-gray-200;
    }
  </style>
</head>

<body class="bg-gray-50 min-h-screen font-sans">
  <?php include 'nav.php'; ?>

  <!-- Hero / Header Section -->
  <div class="hero-section text-white py-16 px-4 relative mb-12 shadow-xl">
    <div class="floating-shapes">
      <div class="shape">🐾</div>
      <div class="shape">✨</div>
      <div class="shape">💎</div>
    </div>
    <div
      class="max-w-7xl mx-auto relative z-10 flex flex-col md:flex-row justify-between items-center text-center md:text-left">
      <div>
        <h1 class="text-5xl md:text-6xl font-bold mb-4 drop-shadow-md">My Bookings</h1>
        <p class="text-xl md:text-2xl text-pink-100 font-light">Your upcoming spa days & history</p>
      </div>
      <div class="mt-8 md:mt-0">
        <a href="booking.php"
          class="btn-glass px-8 py-4 rounded-full font-bold text-lg inline-flex items-center gap-2 group">
          <span>Book New Appointment</span>
          <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
        </a>
      </div>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20 -mt-20 relative z-20">

    <?php if ($result->num_rows === 0): ?>
      <div class="text-center py-24 bg-white rounded-3xl shadow-sm border border-pink-100">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-pink-50 mb-6 text-4xl">🐾</div>
        <h3 class="text-2xl font-bold text-gray-900 mb-2">No bookings yet</h3>
        <p class="text-gray-500 mb-8 max-w-md mx-auto">Your pets deserve a spa day! Book your first appointment to get
          started with HappyTails.</p>
        <a href="booking.php" class="inline-flex items-center font-bold text-pink-600 hover:text-pink-700">
          Book now <i class="fas fa-arrow-right ml-2"></i>
        </a>
      </div>
    <?php endif; ?>

    <div class="grid gap-6">
      <?php while ($row = $result->fetch_assoc()): ?>
        <?php
        $addons = getAddons($conn, $row['id']);
        $timeLabel = allowedSlots()[$row['booking_time']] ?? $row['booking_time'];
        $statusLower = strtolower($row['status'] ?? '');
        $dateObj = strtotime($row['booking_date']);
        $month = date('M', $dateObj);
        $day = date('d', $dateObj);
        $dayName = date('l', $dateObj);

        $statusClass = match ($statusLower) {
          'confirmed', 'ok' => 'status-confirmed',
          'pending' => 'status-pending',
          'cancelled' => 'status-cancelled',
          'completed' => 'status-completed',
          default => 'status-pending'
        };
        ?>

        <div class="luxury-card p-6 md:p-8 flex flex-col md:flex-row gap-6 md:items-center">
          <!-- flexible date box -->
          <div
            class="flex-shrink-0 flex flex-col items-center justify-center w-20 h-20 md:w-24 md:h-24 bg-pink-50 rounded-2xl border border-pink-100 text-pink-600">
            <span class="text-sm font-bold uppercase tracking-wider"><?= $month ?></span>
            <span class="text-3xl md:text-4xl font-bold leading-none"><?= $day ?></span>
          </div>

          <!-- Content -->
          <div class="flex-grow">
            <div class="flex flex-wrap items-center gap-3 mb-2">
              <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($row['service']) ?></h3>
              <span class="status-badge <?= $statusClass ?>">
                <?= htmlspecialchars($row['status']) ?>
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-2 gap-x-6 text-sm text-gray-600 mb-4">
              <div class="flex items-center gap-2">
                <i class="far fa-clock text-pink-400 w-5"></i>
                <span><?= htmlspecialchars($dayName) ?> at <?= htmlspecialchars($timeLabel) ?></span>
              </div>
              <div class="flex items-center gap-2">
                <i class="fas fa-paw text-pink-400 w-5"></i>
                <span><?= htmlspecialchars($row['pet_name']) ?> <span
                    class="text-gray-400">(<?= htmlspecialchars($row['pet_type']) ?>)</span></span>
              </div>
              <?php if ($role === 'admin'): ?>
                <div class="flex items-center gap-2">
                  <i class="far fa-user text-pink-400 w-5"></i>
                  <span><?= htmlspecialchars($row['customer_name']) ?></span>
                </div>
              <?php endif; ?>
            </div>

            <?php if (!empty($addons)): ?>
              <div class="flex flex-wrap gap-2 mb-3">
                <?php foreach ($addons as $addon): ?>
                  <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                    + <?= htmlspecialchars($addon) ?>
                  </span>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (!empty($row['notes'])): ?>
              <p class="text-sm text-gray-500 bg-gray-50 p-3 rounded-lg border border-gray-100 italic">
                <i class="far fa-comment-alt mr-2 text-gray-400"></i> "<?= htmlspecialchars($row['notes']) ?>"
              </p>
            <?php endif; ?>
          </div>

          <!-- Actions -->
          <div
            class="flex flex-col gap-3 md:w-48 flex-shrink-0 border-t md:border-t-0 md:border-l border-gray-100 pt-4 md:pt-0 md:pl-6">
            <!-- Book Again -->
            <?php
            $addonsParam = urlencode(implode(',', $addons));
            $serviceParam = urlencode($row['service']);
            $timeParam = urlencode($row['booking_time']);
            $dateParam = urlencode($row['booking_date']);
            $customerParam = urlencode($row['customer_name']);
            ?>
            <a href="booking.php?date=<?= $dateParam ?>&time=<?= $timeParam ?>&service=<?= $serviceParam ?>&addons=<?= $addonsParam ?>&customer=<?= $customerParam ?>"
              class="w-full text-center px-4 py-2 border border-pink-200 text-sm font-semibold rounded-lg text-pink-700 bg-pink-50 hover:bg-pink-100 transition-colors no-underline hover:no-underline !no-underline"
              style="text-decoration: none !important;">
              Book Again
            </a>

            <?php if (in_array($statusLower, ['pending', 'confirmed'], true)): ?>
              <!-- Simple Cancel Form -->
              <form action="booking_actions.php" method="POST" class="w-full"
                onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <input type="hidden" name="action" value="cancel">
                <button type="submit"
                  class="w-full text-center px-4 py-2 border border-gray-200 text-sm font-medium rounded-lg text-gray-600 hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition-colors">
                  Cancel
                </button>
              </form>

              <!-- Reschedule Toggle -->
              <details class="group w-full relative">
                <summary
                  class="list-none w-full text-center px-4 py-1 text-xs text-gray-400 hover:text-pink-600 cursor-pointer underline decoration-dotted">
                  Reschedule
                </summary>
                <div
                  class="absolute right-0 bottom-full mb-2 w-64 bg-white p-4 rounded-xl shadow-xl border border-gray-100 z-50">
                  <h4 class="font-bold text-gray-900 mb-2 text-sm">Reschedule Booking</h4>
                  <form action="booking_actions.php" method="POST" class="flex flex-col gap-2">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <input type="hidden" name="action" value="reschedule">
                    <input type="date" name="booking_date"
                      class="w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500 text-sm p-2 bg-gray-50 border"
                      required>
                    <select name="booking_time"
                      class="w-full rounded-md border-gray-300 shadow-sm focus:border-pink-500 focus:ring-pink-500 text-sm p-2 bg-gray-50 border"
                      required>
                      <option value="">Select New Time</option>
                      <?php renderSlotOptions($row['booking_time']); ?>
                    </select>
                    <button type="submit"
                      class="w-full luxury-gradient text-white font-bold py-2 rounded-lg text-xs hover:opacity-90">Update
                      Date</button>
                  </form>
                </div>
              </details>
            <?php endif; ?>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php
$stmt->close();
$conn->close();
?>