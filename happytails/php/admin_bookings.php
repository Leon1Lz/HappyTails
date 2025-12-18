<?php
session_start();
include 'db.php';
include 'slots.php';

// Only admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: login.php");
  exit();
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
  $action = $_POST['bulk_action'];
  $booking_ids = $_POST['booking_ids'] ?? [];

  if (!empty($booking_ids)) {
    $placeholders = implode(',', array_fill(0, count($booking_ids), '?'));

    if ($action === 'approve') {
      $stmt = $conn->prepare("UPDATE bookings SET status='approved' WHERE id IN ($placeholders)");
    } elseif ($action === 'cancel') {
      $stmt = $conn->prepare("UPDATE bookings SET status='cancelled' WHERE id IN ($placeholders)");
    } elseif ($action === 'complete') {
      $stmt = $conn->prepare("UPDATE bookings SET status='completed' WHERE id IN ($placeholders)");
    }

    if (isset($stmt)) {
      $stmt->bind_param(str_repeat('i', count($booking_ids)), ...$booking_ids);
      $stmt->execute();
      $stmt->close();
    }
  }
  header("Location: admin_bookings.php");
  exit();
}

// Get filters
$statusFilter = $_GET['status'] ?? '';
$dateFilter = $_GET['date'] ?? '';
$customerFilter = $_GET['customer'] ?? '';

// Build query
$sql = "SELECT * FROM bookings WHERE 1=1";
$params = [];
$types = '';

if ($statusFilter) {
  $sql .= " AND status = ?";
  $params[] = $statusFilter;
  $types .= 's';
}

if ($dateFilter) {
  $sql .= " AND booking_date = ?";
  $params[] = $dateFilter;
  $types .= 's';
}

if ($customerFilter) {
  $sql .= " AND customer_name LIKE ?";
  $params[] = "%$customerFilter%";
  $types .= 's';
}

$sql .= " ORDER BY booking_date DESC, booking_time DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$bookings = [];
while ($row = $result->fetch_assoc()) {
  $bookings[] = $row;
}
$stmt->close();

// Get add-ons for a booking
function getAddons($conn, $booking_id)
{
  $q = $conn->prepare("SELECT a.addon_name FROM booking_addons ba JOIN addons a ON a.id = ba.addon_id WHERE ba.booking_id = ? ORDER BY a.addon_name");
  $q->bind_param("i", $booking_id);
  $q->execute();
  $res = $q->get_result();
  $addons = [];
  while ($row = $res->fetch_assoc()) {
    $addons[] = $row['addon_name'];
  }
  $q->close();
  return $addons;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage Bookings - HappyTails Admin</title>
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
    
    .form-control { @apply w-full px-4 py-2 rounded-lg border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50; }
    .form-select {
        @apply w-full px-4 py-2 rounded-lg border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50 appearance-none bg-no-repeat pr-8;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.5rem center;
        background-size: 1.5em 1.5em;
    }
    
    .status-badge { @apply px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide border; }
    .status-pending { @apply bg-yellow-50 text-yellow-700 border-yellow-200; }
    .status-approved { @apply bg-green-50 text-green-700 border-green-200; }
    .status-completed { @apply bg-blue-50 text-blue-700 border-blue-200; }
    .status-cancelled { @apply bg-red-50 text-red-700 border-red-200; }

    .luxury-button {
       @apply bg-pink-500 text-white font-bold py-2 px-6 rounded-full shadow-md hover:shadow-lg hover:bg-pink-600 transition-all text-sm uppercase tracking-wide;
    }
    
    /* Checkbox aesthetics */
    .checkbox-luxury {
        @apply w-5 h-5 text-pink-500 border-gray-300 rounded focus:ring-pink-500;
    }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-12 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">📋</div>
      <div class="shape">✅</div>
      <div class="shape">🔍</div>
    </div>
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center relative z-20">
      <div>
        <h1 class="text-3xl md:text-4xl font-bold mb-2">Manage Bookings</h1>
        <p class="text-pink-100 text-lg opacity-90">View, Approve, or Cancel Customer Requests</p>
      </div>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 -mt-8 relative z-30">

    <!-- Filters -->
    <div class="luxury-card p-6 mb-8 transform transition-all hover:shadow-xl">
      <h5 class="text-lg font-bold text-gray-700 mb-4 flex items-center">
        <i class="fas fa-filter text-pink-500 mr-2"></i> Filter Bookings
      </h5>
      <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Status</label>
          <select name="status" class="form-select text-sm">
            <option value="">All Statuses</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Date</label>
          <input type="date" name="date" class="form-control text-sm" value="<?= htmlspecialchars($dateFilter) ?>">
        </div>
        <div>
          <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Customer Name</label>
          <input type="text" name="customer" class="form-control text-sm" placeholder="Search..."
            value="<?= htmlspecialchars($customerFilter) ?>">
        </div>
        <div class="flex items-end gap-2">
          <button type="submit"
            class="flex-1 bg-pink-500 hover:bg-pink-600 text-white font-bold py-2 rounded-lg transition-colors shadow-sm text-sm">
            <i class="fas fa-search"></i> Filter
          </button>
          <a href="admin_bookings.php"
            class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 rounded-lg transition-colors shadow-sm text-center text-sm">
            Reset
          </a>
        </div>
      </form>
    </div>

    <!-- Bulk Actions & Table -->
    <form method="POST" class="mb-3">
      <div class="flex flex-wrap gap-3 mb-4 items-center bg-white p-3 rounded-xl shadow-sm border border-pink-50">
        <span class="text-sm font-bold text-gray-500 uppercase mr-2"><i class="fas fa-tasks text-pink-400 mr-1"></i>
          Actions:</span>
        <button type="submit" name="bulk_action" value="approve"
          class="bg-green-500 hover:bg-green-600 text-white text-xs font-bold py-2 px-4 rounded-full shadow-sm transition-all"
          onclick="return confirm('Approve selected bookings?');">
          <i class="fas fa-check mr-1"></i> Approve
        </button>
        <button type="submit" name="bulk_action" value="complete"
          class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-bold py-2 px-4 rounded-full shadow-sm transition-all"
          onclick="return confirm('Mark as completed?');">
          <i class="fas fa-check-circle mr-1"></i> Complete
        </button>
        <button type="submit" name="bulk_action" value="cancel"
          class="bg-red-400 hover:bg-red-500 text-white text-xs font-bold py-2 px-4 rounded-full shadow-sm transition-all"
          onclick="return confirm('Cancel selected bookings?');">
          <i class="fas fa-times mr-1"></i> Cancel
        </button>
      </div>

      <!-- Bookings Table -->
      <div class="luxury-card overflow-hidden">
        <?php if (empty($bookings)): ?>
          <div class="p-12 text-center text-gray-400 flex flex-col items-center">
            <i class="fas fa-inbox text-5xl mb-4 text-pink-100"></i>
            <p class="text-lg font-medium">No bookings found matching your criteria.</p>
          </div>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-pink-50/50 border-b border-pink-100">
                  <th class="p-4 w-10 text-center">
                    <input type="checkbox" id="selectAll"
                      class="checkbox-luxury rounded accent-pink-500 w-4 h-4 cursor-pointer">
                  </th>
                  <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Customer</th>
                  <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Pet Info</th>
                  <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Service</th>
                  <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Date & Time</th>
                  <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                  <th class="p-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Details</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <?php foreach ($bookings as $booking): ?>
                  <tr class="hover:bg-pink-50/30 transition-colors group">
                    <td class="p-4 text-center">
                      <input type="checkbox" name="booking_ids[]" value="<?= $booking['id'] ?>"
                        class="booking-checkbox rounded accent-pink-500 w-4 h-4 cursor-pointer border-gray-300">
                    </td>
                    <td class="p-4">
                      <div class="font-bold text-gray-800"><?= htmlspecialchars($booking['customer_name']) ?></div>
                      <div class="text-xs text-gray-500"><i
                          class="fas fa-phone-alt text-[10px] mr-1"></i><?= htmlspecialchars($booking['phone_number']) ?>
                      </div>
                    </td>
                    <td class="p-4">
                      <div class="text-sm font-medium text-gray-700"><?= htmlspecialchars($booking['pet_name']) ?></div>
                      <div class="text-xs text-pink-400"><?= htmlspecialchars($booking['pet_type']) ?></div>
                    </td>
                    <td class="p-4">
                      <span
                        class="text-sm text-gray-600 bg-gray-100 px-2 py-1 rounded-md border border-gray-200"><?= htmlspecialchars($booking['service']) ?></span>
                    </td>
                    <td class="p-4">
                      <div class="font-bold text-gray-700 text-sm">
                        <?= date('M d, Y', strtotime($booking['booking_date'])) ?>
                      </div>
                      <div class="text-xs text-gray-500"><?= substr($booking['booking_time'], 0, 5) ?></div>
                    </td>
                    <td class="p-4">
                      <span class="status-badge status-<?= $booking['status'] ?>">
                        <?= ucfirst($booking['status']) ?>
                      </span>
                    </td>
                    <td class="p-4 text-sm text-gray-500 w-48">
                      <?php $addons = getAddons($conn, $booking['id']); ?>
                      <?php if (!empty($addons)): ?>
                        <div class="flex flex-wrap gap-1">
                          <?php foreach ($addons as $addon): ?>
                            <span
                              class="text-[10px] bg-pink-50 text-pink-600 px-1.5 py-0.5 rounded border border-pink-100"><?= htmlspecialchars($addon) ?></span>
                          <?php endforeach; ?>
                        </div>
                      <?php else: ?>
                        <span class="text-gray-300 italic text-xs">No add-ons</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </form>
  </main>

  <script>
    document.getElementById('selectAll').addEventListener('change', function () {
      document.querySelectorAll('.booking-checkbox').forEach(cb => cb.checked = this.checked);
    });
  </script>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php $conn->close(); ?>