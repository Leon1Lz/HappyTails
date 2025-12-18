<?php
session_start();
include 'db.php';

// Get all services grouped by category
$result = $conn->query("SELECT category, service_name, price FROM services ORDER BY category, service_name");
$services_by_category = [];
while ($row = $result->fetch_assoc()) {
  if (!isset($services_by_category[$row['category']])) {
    $services_by_category[$row['category']] = [];
  }
  $services_by_category[$row['category']][] = $row;
}

// Get add-ons
$addons_result = $conn->query("SELECT addon_name, price FROM addons WHERE price > 0 ORDER BY addon_name");
$addons = [];
while ($row = $addons_result->fetch_assoc()) {
  $addons[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pricing - HappyTails</title>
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

    .service-card {
        @apply bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex justify-between items-center transition-all duration-300 hover:shadow-lg hover:-translate-y-1 hover:border-pink-200;
    }
    
    .luxury-card {
        @apply bg-white rounded-3xl shadow-lg border border-pink-100 overflow-hidden;
    }

    .cta-card {
        @apply bg-gradient-to-r from-pink-50 to-purple-50 rounded-2xl p-8 text-center border border-pink-100 mt-12;
    }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-16 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">💰</div>
      <div class="shape">💎</div>
      <div class="shape">✨</div>
    </div>
    <div class="max-w-4xl mx-auto text-center relative z-20">
      <h1 class="text-4xl md:text-5xl font-bold mb-4">Our Pricing</h1>
      <p class="text-pink-100 text-lg opacity-90">Transparent, premium pricing for exceptional care.</p>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 -mt-8 relative z-30">

    <div class="grid lg:grid-cols-3 gap-8">
      <!-- Main Services List -->
      <div class="lg:col-span-2 space-y-10">
        <?php foreach ($services_by_category as $category => $services): ?>
          <div>
            <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
              <span class="bg-pink-100 text-pink-600 p-2 rounded-lg mr-3 shadow-sm"><i class="fas fa-paw"></i></span>
              <?= htmlspecialchars($category) ?>
            </h2>

            <div class="grid gap-4">
              <?php foreach ($services as $service): ?>
                <div class="service-card group">
                  <div class="font-bold text-gray-800 text-lg group-hover:text-pink-600 transition-colors">
                    <?= htmlspecialchars($service['service_name']) ?>
                  </div>
                  <div class="font-bold text-2xl text-pink-500 font-serif">
                    ₱<?= number_format((float) $service['price'], 2) ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Sidebar: Add-ons & Info -->
      <div class="space-y-6">
        <!-- Add-ons -->
        <div class="luxury-card p-6 border-t-4 border-t-pink-500">
          <h5 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
            <i class="fas fa-gift text-pink-500 mr-2"></i> Luxury Add-ons
          </h5>
          <div class="space-y-3">
            <?php foreach ($addons as $addon): ?>
              <div
                class="bg-gray-50 border-l-4 border-pink-400 p-4 rounded-r-lg flex justify-between items-center group hover:bg-pink-50 transition-colors">
                <div class="font-semibold text-gray-700 group-hover:text-pink-700">
                  <?= htmlspecialchars($addon['addon_name']) ?>
                </div>
                <div class="font-bold text-lg text-pink-500">+₱<?= number_format((float) $addon['price'], 2) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Quick Notes -->
        <div class="luxury-card p-6 bg-blue-50 border-blue-100">
          <h6 class="font-bold text-blue-800 mb-4 flex items-center">
            <i class="fas fa-info-circle mr-2"></i> Important Notes
          </h6>
          <ul class="space-y-2 text-sm text-blue-900 list-disc list-inside opacity-80">
            <li>Standard full grooming includes bath</li>
            <li>Appointments duration: ~1.5 hours</li>
            <li>Multiple pets: +300/pet surcharge</li>
            <li>Lunch break closed: 12 PM - 1 PM</li>
          </ul>
        </div>
      </div>
    </div>

    <!-- CTA -->
    <div class="cta-card">
      <h3 class="text-2xl font-bold text-gray-800 mb-4">Ready to pamper your pet?</h3>
      <p class="text-gray-600 mb-8 max-w-2xl mx-auto">Book an appointment today and give your furry friend the luxury
        treatment they deserve.</p>
      <a href="<?= isset($_SESSION['user_id']) ? 'booking.php' : 'login.php' ?>"
        class="inline-block bg-gradient-to-r from-pink-500 to-pink-600 hover:from-pink-600 hover:to-pink-700 text-white font-bold py-4 px-10 rounded-full shadow-lg transform hover:-translate-y-1 transition-all text-lg">
        <i class="fas fa-calendar-check mr-2"></i> Book Appointment
      </a>
    </div>

  </main>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php $conn->close(); ?>