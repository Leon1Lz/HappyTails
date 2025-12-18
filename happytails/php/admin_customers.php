<?php
session_start();
include 'db.php';

// Only admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: login.php");
  exit();
}

// Get all customers with booking stats
$sql = "
  SELECT 
    u.id, u.name, u.email, u.phone,
    COUNT(b.id) as total_bookings,
    SUM(CASE WHEN b.status='completed' THEN 1 ELSE 0 END) as completed_bookings,
    MAX(b.booking_date) as last_booking_date
  FROM users u
  LEFT JOIN bookings b ON u.id = b.customer_id
  WHERE u.role = 'customer'
  GROUP BY u.id
  ORDER BY u.name
";

$result = $conn->query($sql);
$customers = [];
while ($row = $result->fetch_assoc()) {
  $customers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage Customers - HappyTails Admin</title>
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
    
    .customer-card { 
        @apply bg-white rounded-2xl p-6 shadow-sm border border-gray-100 transition-all hover:shadow-lg hover:bg-pink-50/10 hover:border-pink-200 relative;
    }

    .stat-bubble {
        @apply bg-gray-50 rounded-xl p-3 flex flex-col items-center justify-center min-w-[80px] border border-gray-100;
    }
    .stat-value { @apply font-bold text-xl text-gray-800; }
    .stat-label { @apply text-[10px] uppercase tracking-wider text-gray-400 font-bold; }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-12 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">👤</div>
      <div class="shape">👥</div>
      <div class="shape">⭐</div>
    </div>
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center relative z-20">
      <div>
        <h1 class="text-3xl md:text-4xl font-bold mb-2">Customer Management</h1>
        <p class="text-pink-100 text-lg opacity-90">Manage Profiles & View Pet Information</p>
      </div>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 -mt-8 relative z-30">

    <?php if (empty($customers)): ?>
      <div class="luxury-card p-12 text-center text-gray-400 flex flex-col items-center">
        <i class="fas fa-users-slash text-5xl mb-4 text-pink-100"></i>
        <p class="text-lg font-medium">No customers registered yet.</p>
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Customer List -->
        <div class="lg:col-span-2 space-y-4">
          <?php foreach ($customers as $customer): ?>
            <div class="customer-card group">
              <div class="flex flex-col md:flex-row justify-between md:items-center gap-4">
                <div class="flex items-start gap-4">
                  <div
                    class="bg-gradient-to-br from-pink-400 to-pink-600 w-12 h-12 rounded-full flex items-center justify-center text-white text-xl shadow-lg shadow-pink-200">
                    <?= strtoupper(substr($customer['name'], 0, 1)) ?>
                  </div>
                  <div>
                    <h5 class="text-lg font-bold text-gray-800 group-hover:text-pink-600 transition-colors">
                      <?= htmlspecialchars($customer['name']) ?>
                    </h5>
                    <div class="text-sm text-gray-500 space-y-1">
                      <div class="flex items-center gap-2"><i class="fas fa-envelope text-xs text-pink-300 w-4"></i>
                        <?= htmlspecialchars($customer['email'] ?? 'N/A') ?></div>
                      <div class="flex items-center gap-2"><i class="fas fa-phone text-xs text-pink-300 w-4"></i>
                        <?= htmlspecialchars($customer['phone'] ?? 'N/A') ?></div>
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-2 mt-2 md:mt-0">
                  <?php if ($customer['last_booking_date']): ?>
                    <div class="text-right mr-4 hidden md:block">
                      <div class="text-[10px] text-gray-400 uppercase font-bold">Last Booking</div>
                      <div class="text-xs font-medium text-gray-600">
                        <?= date('M d, Y', strtotime($customer['last_booking_date'])) ?>
                      </div>
                    </div>
                  <?php endif; ?>

                  <a href="pet_profile.php?customer=<?= $customer['id'] ?>"
                    class="bg-white border border-pink-200 text-pink-500 hover:bg-pink-500 hover:text-white px-4 py-2 rounded-lg text-sm font-bold transition-all shadow-sm flex items-center gap-2">
                    <i class="fas fa-paw"></i> View Pets
                  </a>
                </div>
              </div>

              <!-- Mini Stats line -->
              <div class="mt-4 pt-4 border-t border-gray-100 flex gap-6">
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500">
                  <i class="fas fa-calendar text-pink-400"></i> <?= $customer['total_bookings'] ?> Total Bookings
                </div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500">
                  <i class="fas fa-check-circle text-green-400"></i> <?= $customer['completed_bookings'] ?> Completed
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Right Sidebar Stats -->
        <div class="lg:col-span-1">
          <div class="luxury-card p-6 sticky top-8">
            <h6 class="font-bold text-gray-800 text-lg mb-6 flex items-center">
              <i class="fas fa-chart-pie text-pink-500 mr-2"></i> Overview
            </h6>

            <div class="grid grid-cols-2 gap-4">
              <div class="stat-bubble bg-pink-50 border-pink-100">
                <div class="stat-value text-pink-600"><?= count($customers) ?></div>
                <div class="stat-label">Customers</div>
              </div>

              <div class="stat-bubble bg-green-50 border-green-100">
                <div class="stat-value text-green-600">
                  <?php echo array_sum(array_column($customers, 'total_bookings')); ?>
                </div>
                <div class="stat-label">Total Bookings</div>
              </div>

              <div class="stat-bubble bg-blue-50 border-blue-100 col-span-2">
                <div class="text-2xl font-bold text-blue-600 mb-1">
                  <?php echo array_sum(array_column($customers, 'completed_bookings')); ?>
                </div>
                <div class="stat-label text-blue-400">Successfully Completed Services</div>
              </div>
            </div>
          </div>
        </div>

      </div>
    <?php endif; ?>
  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php $conn->close(); ?>