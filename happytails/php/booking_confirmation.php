<?php
session_start();
include 'db.php';
include 'slots.php';

// Only customers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
  header("Location: login.php");
  exit();
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($booking_id === 0) {
  header("Location: mybookings.php");
  exit();
}

// Fetch booking details
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND customer_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();

if (!$booking) {
  header("Location: mybookings.php");
  exit();
}

function getAddons($conn, $booking_id)
{
  $q = $conn->prepare("
        SELECT a.addon_name, a.price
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
    $list[] = $row;
  }
  $q->close();
  return $list;
}

$addons = getAddons($conn, $booking_id);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Booking Confirmed - HappyTails</title>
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

    .info-row { @apply flex border-b border-gray-100 py-3 last:border-0; }
    .info-label { @apply w-1/3 text-gray-500 font-medium text-sm uppercase tracking-wide; }
    .info-value { @apply w-2/3 font-bold text-gray-800; }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-12 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">🎉</div>
      <div class="shape">✅</div>
      <div class="shape">🐾</div>
    </div>
    <div class="max-w-3xl mx-auto text-center relative z-20">
      <h1 class="text-4xl md:text-5xl font-bold mb-4">Booking Confirmed!</h1>
      <p class="text-pink-100 text-lg opacity-90">Thank you! Your appointment has been successfully scheduled.</p>
    </div>
  </div>

  <main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 -mt-16 relative z-30">
    <div class="luxury-card p-8 relative overflow-hidden">
      <!-- Success Checkmark -->
      <div
        class="absolute -top-10 -right-10 bg-green-500 w-32 h-32 rounded-full flex items-center justify-center opacity-10">
        <i class="fas fa-check text-6xl text-white"></i>
      </div>

      <div class="text-center mb-8">
        <div
          class="inline-block bg-green-100 text-green-700 font-bold px-4 py-1 rounded-full text-sm border border-green-200 mb-4">
          Status: <?= ucfirst(htmlspecialchars($booking['status'])) ?>
        </div>
        <div class="text-sm text-gray-500">Booking Reference</div>
        <div class="text-3xl font-bold text-gray-800 tracking-wider font-mono">
          #<?= str_pad($booking['id'], 5, '0', STR_PAD_LEFT) ?></div>
      </div>

      <div class="space-y-6">
        <div>
          <h3 class="text-lg font-bold text-pink-600 mb-3 border-b border-pink-100 pb-2">📅 Schedule</h3>
          <div class="info-row">
            <div class="info-label">Date</div>
            <div class="info-value"><?= date('F j, Y', strtotime($booking['booking_date'])) ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Time</div>
            <div class="info-value">
              <?= htmlspecialchars(allowedSlots()[$booking['booking_time']] ?? $booking['booking_time']) ?>
            </div>
          </div>
        </div>

        <div>
          <h3 class="text-lg font-bold text-pink-600 mb-3 border-b border-pink-100 pb-2">🐾 Pet Information</h3>
          <div class="info-row">
            <div class="info-label">Pet Name</div>
            <div class="info-value"><?= htmlspecialchars($booking['pet_name']) ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Pet Type</div>
            <div class="info-value"><?= htmlspecialchars($booking['pet_type']) ?></div>
          </div>
          <div class="info-row">
            <div class="info-label">Quantity</div>
            <div class="info-value"><?= $booking['pet_count'] ?></div>
          </div>
        </div>

        <div>
          <h3 class="text-lg font-bold text-pink-600 mb-3 border-b border-pink-100 pb-2">✂️ Service Details</h3>
          <div class="info-row">
            <div class="info-label">Service</div>
            <div class="info-value"><?= htmlspecialchars($booking['service']) ?></div>
          </div>
          <?php if (!empty($addons)): ?>
            <div class="info-row">
              <div class="info-label">Add-ons</div>
              <div class="info-value">
                <ul class="list-disc list-inside">
                  <?php foreach ($addons as $addon): ?>
                    <li><?= htmlspecialchars($addon['addon_name']) ?>     <?php if ($addon['price'] > 0): ?><span
                          class="text-sm text-gray-500 font-normal">(₱<?= number_format($addon['price'], 2) ?>)</span><?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
          <?php endif; ?>
          <?php if (!empty($booking['notes'])): ?>
            <div class="info-row border-none pt-4 bg-gray-50 rounded-lg px-4 mt-2">
              <div class="w-full">
                <div class="text-xs font-bold text-gray-400 uppercase mb-1">Special Notes</div>
                <div class="text-gray-700 italic">"<?= htmlspecialchars($booking['notes']) ?>"</div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="flex flex-col md:flex-row gap-3 mt-10 no-print">
        <button
          class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 px-6 rounded-lg transition-colors flex-1 flex justify-center items-center gap-2"
          onclick="window.print()">
          <i class="fas fa-print"></i> Print
        </button>
        <a href="mybookings.php"
          class="bg-pink-500 hover:bg-pink-600 text-white font-bold py-3 px-6 rounded-lg transition-colors flex-1 text-center shadow-lg shadow-pink-200">
          View All Bookings
        </a>
        <a href="booking.php"
          class="bg-white border-2 border-pink-500 text-pink-500 hover:bg-pink-50 font-bold py-3 px-6 rounded-lg transition-colors flex-1 text-center">
          Book Another
        </a>
      </div>

    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php
$conn->close();
?>