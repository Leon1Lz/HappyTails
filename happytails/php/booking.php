<?php
session_start();
include 'db.php';

// ✅ If not logged in, send to login WITH "next" so we return here after login
if (!isset($_SESSION['user_id'])) {
  $next = 'booking.php' . (!empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '');
  header("Location: login.php?next=" . urlencode($next));
  exit();
}

// ✅ Allow customer (and optionally admin if you want them to open the form)
// If you want ONLY customers, remove 'admin' from the array below.
$allowedRoles = ['customer', 'admin'];
if (!in_array(($_SESSION['role'] ?? ''), $allowedRoles, true)) {
  header("Location: login.php");
  exit();
}

// Prefill from weekly availability, Book Again, or Admin Rebook
$datePrefill = isset($_GET['date']) ? $_GET['date'] : "";
$timePrefill = isset($_GET['time']) ? $_GET['time'] : "";
$servicePrefill = isset($_GET['service']) ? $_GET['service'] : "";
$addonsPrefill = isset($_GET['addons']) ? explode(',', $_GET['addons']) : [];
$customerPrefill = isset($_GET['customer']) ? $_GET['customer'] : ($_SESSION['customer_name'] ?? "");

// Allow prefill of pet information when coming from pet profile
$petNamePrefill = isset($_GET['pet_name']) ? $_GET['pet_name'] : "";
$petTypePrefill = isset($_GET['pet_type']) ? $_GET['pet_type'] : "";

// Services
$services = $conn->query("SELECT id, service_name, category, price FROM services ORDER BY category, service_name");

// Load slot helper + addons
include 'slots.php';

// ✅ FIX: you use $a['id'] in HTML; query must select id
$addons = $conn->query("SELECT id, addon_name, price FROM addons ORDER BY addon_name");
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pet Grooming Booking - HappyTails</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style type="text/tailwindcss">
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

    .luxury-gradient {
      background: linear-gradient(135deg, #ec4899 0%, #db2777 50%, #be185d 100%);
    }

    .luxury-card {
      background: white;
      border-radius: 20px;
      box-shadow: 0 20px 60px -10px rgba(0, 0, 0, 0.1);
      border: 1px solid rgba(236, 72, 153, 0.1);
    }

    /* Form Styles */
    .form-group label {
      @apply block text-sm font-bold text-gray-700 mb-2 uppercase tracking-wide;
    }

    .form-control {
      @apply w-full px-5 py-4 rounded-xl border border-gray-200 focus:border-pink-500 focus:ring-4 focus:ring-pink-100 outline-none transition-all bg-gray-50 text-gray-800 font-medium;
    }

    .form-select {
      @apply w-full px-5 py-4 rounded-xl border border-gray-200 focus:border-pink-500 focus:ring-4 focus:ring-pink-100 outline-none transition-all bg-gray-50 appearance-none bg-no-repeat font-medium text-gray-800;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%23ec4899' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
      background-position: right 1rem center;
      background-size: 1.5em 1.5em;
    }

    /* Interactive Elements */
    .addon-checkbox:checked+div {
      @apply border-pink-500 bg-pink-50 shadow-md transform -translate-y-1;
    }

    .addon-checkbox:checked+div .check-icon {
      @apply bg-pink-500 border-pink-500;
    }

    .addon-checkbox:checked+div .check-icon i {
      @apply block;
    }
  </style>
</head>

<body class="bg-gray-50 min-h-screen font-sans">
  <?php include 'nav.php'; ?>

  <!-- Hero / Header Section -->
  <div class="hero-section text-white py-16 px-4 relative mb-12 shadow-xl">
    <div class="floating-shapes">
      <div class="shape">✂️</div>
      <div class="shape">🛁</div>
      <div class="shape">🐶</div>
    </div>
    <div class="max-w-4xl mx-auto relative z-10 text-center">
      <span
        class="inline-block px-4 py-1.5 rounded-full bg-white/20 backdrop-blur-sm text-white text-xs font-bold tracking-widest uppercase mb-4 border border-white/30">Online
        Booking</span>
      <h1 class="text-4xl md:text-6xl font-bold mb-4 drop-shadow-md">Book Your Appointment</h1>
      <p class="text-lg md:text-xl text-pink-100 max-w-2xl mx-auto font-light">Choose your preferred date, time, and
        services. We'll handle the rest and treat your pet like royalty.</p>
    </div>
  </div>

  <main class="max-w-4xl mx-auto px-4 pb-20 -mt-24 relative z-20">
    <form action="booking_insert.php" method="POST"
      class="luxury-card p-8 md:p-12 needs-validation relative overflow-hidden" novalidate>
      <!-- Decorative top border -->
      <div class="absolute top-0 left-0 right-0 h-2 luxury-gradient"></div>

      <!-- Customer Section -->
      <div class="mb-10">
        <div class="flex items-center gap-3 mb-6">
          <div
            class="w-10 h-10 rounded-full bg-pink-100 flex items-center justify-center text-pink-600 font-bold text-lg">
            1</div>
          <h3 class="text-xl font-bold text-gray-900">Your Information</h3>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" class="form-control" name="customer_name"
              value="<?= htmlspecialchars($customerPrefill) ?>" required>
          </div>
          <div class="form-group">
            <label>Phone Number *</label>
            <input type="tel" class="form-control" name="phone_number" placeholder="+63 9xx xxxx xxxx" required>
          </div>
        </div>
      </div>

      <hr class="border-gray-100 mb-10">

      <!-- Pet Section -->
      <div class="mb-10">
        <div class="flex items-center gap-3 mb-6">
          <div
            class="w-10 h-10 rounded-full bg-pink-100 flex items-center justify-center text-pink-600 font-bold text-lg">
            2</div>
          <h3 class="text-xl font-bold text-gray-900">Pet Information</h3>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
          <div class="form-group">
            <label>Pet Type *</label>
            <select class="form-select" name="pet_type" required>
              <option value="">-- Select Pet Type --</option>
              <option value="Dog" <?= ($petTypePrefill === 'Dog') ? 'selected' : '' ?>>🐕 Dog</option>
              <option value="Cat" <?= ($petTypePrefill === 'Cat') ? 'selected' : '' ?>>🐈 Cat</option>
              <option value="Others" <?= ($petTypePrefill === 'Others') ? 'selected' : '' ?>>🐾 Others</option>
            </select>
          </div>
          <div class="form-group">
            <label>Pet Name *</label>
            <input type="text" class="form-control" name="pet_name" value="<?= htmlspecialchars($petNamePrefill) ?>"
              required>
          </div>
          <div class="form-group">
            <label>Number of Pets *</label>
            <input type="number" class="form-control" name="pet_count" min="1" value="1" required>
          </div>
        </div>
      </div>

      <hr class="border-gray-100 mb-10">

      <!-- Service Section -->
      <div class="mb-10">
        <div class="flex items-center gap-3 mb-6">
          <div
            class="w-10 h-10 rounded-full bg-pink-100 flex items-center justify-center text-pink-600 font-bold text-lg">
            3</div>
          <h3 class="text-xl font-bold text-gray-900">Grooming Service</h3>
        </div>

        <div class="form-group">
          <label>Select Service *</label>
          <div class="relative">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <select class="form-select pl-12" name="service" required>
              <option value="">-- Select Service --</option>
              <?php while ($s = $services->fetch_assoc()):
                $val = $s['category'] . ' - ' . $s['service_name']; ?>
                <option value="<?= htmlspecialchars($val) ?>" <?= ($servicePrefill === $val) ? "selected" : "" ?>>
                  <?= htmlspecialchars($s['category']) ?> - <?= htmlspecialchars($s['service_name']) ?>
                  (₱<?= number_format((float) $s['price'], 2) ?>)
                </option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>
      </div>

      <hr class="border-gray-100 mb-10">

      <!-- Booking Details -->
      <div class="mb-10">
        <div class="flex items-center gap-3 mb-6">
          <div
            class="w-10 h-10 rounded-full bg-pink-100 flex items-center justify-center text-pink-600 font-bold text-lg">
            4</div>
          <h3 class="text-xl font-bold text-gray-900">Appointment Details</h3>
        </div>

        <div class="grid md:grid-cols-2 gap-6 mb-4">
          <div class="form-group">
            <label>Booking Date *</label>
            <input type="date" class="form-control" name="booking_date" value="<?= htmlspecialchars($datePrefill) ?>"
              required>
          </div>
          <div class="form-group">
            <label>Booking Time *</label>
            <select class="form-select" name="booking_time" required>
              <option value="">-- Select Time Slot --</option>
              <?php
              foreach (allowedSlots() as $value => $label) {
                $sel = ($value === $timePrefill) ? " selected" : "";
                echo "<option value=\"" . htmlspecialchars($value) . "\"$sel>" . htmlspecialchars($label) . "</option>";
              }
              ?>
            </select>
          </div>
        </div>

        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-r-lg flex items-start gap-3">
          <div class="text-blue-500 mt-1"><i class="fas fa-info-circle"></i></div>
          <p class="text-sm text-blue-800">Slots are 1 hour 30 minutes each from 9:00 AM to 7:00 PM. Our team takes a
            lunch break from 12:00 PM - 1:00 PM.</p>
        </div>
      </div>

      <hr class="border-gray-100 mb-10">

      <!-- Add-ons -->
      <div class="mb-10">
        <div class="flex items-center gap-3 mb-6">
          <div
            class="w-10 h-10 rounded-full bg-pink-100 flex items-center justify-center text-pink-600 font-bold text-lg">
            5</div>
          <h3 class="text-xl font-bold text-gray-900">Add-On Services <span
              class="text-gray-400 text-base font-normal ml-2">(Optional)</span></h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <?php while ($a = $addons->fetch_assoc()): ?>
            <label class="cursor-pointer group">
              <input type="checkbox" class="hidden addon-checkbox" name="addons[]"
                value="<?= htmlspecialchars($a['addon_name']) ?>" <?= in_array($a['addon_name'], $addonsPrefill, true) ? "checked" : "" ?>>
              <div
                class="border border-gray-200 rounded-xl p-4 flex items-center justify-between transition-all hover:border-pink-300 hover:shadow-md bg-white">
                <div>
                  <span class="font-bold text-gray-800 block"><?= htmlspecialchars($a['addon_name']) ?></span>
                  <?php if ((float) $a['price'] > 0): ?>
                    <span class="text-pink-600 text-sm font-semibold">+₱<?= number_format((float) $a['price'], 2) ?></span>
                  <?php endif; ?>
                </div>
                <div
                  class="check-icon w-6 h-6 rounded-full border-2 border-gray-300 flex items-center justify-center text-white transition-colors">
                  <i class="fas fa-check text-xs hidden"></i>
                </div>
              </div>
            </label>
          <?php endwhile; ?>
        </div>
      </div>

      <hr class="border-gray-100 mb-10">

      <!-- Notes -->
      <div class="mb-10">
        <label class="block text-sm font-bold text-gray-700 mb-2 uppercase tracking-wide">Special Notes
          (Optional)</label>
        <textarea class="form-control" name="notes" rows="3"
          placeholder="Any allergies, behavioral notes, or special instructions?"></textarea>
      </div>

      <!-- Submit -->
      <button type="submit"
        class="w-full py-4 rounded-xl luxury-gradient text-white font-bold text-lg shadow-lg hover:shadow-2xl hover:opacity-95 transition-all transform hover:-translate-y-1">
        Complete Booking <i class="fas fa-arrow-right ml-2"></i>
      </button>

    </form>
  </main>

  <!-- Bootstrap JS Removed - Using Vanilla/Tailwind only -->
  <script>
    // Simple validation script
    (function () {
      'use strict'
      var forms = document.querySelectorAll('.needs-validation')
      Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add('was-validated');
        }, false)
      })
    })()
  </script>

  <?php include 'footer.php'; ?>
</body>

</html>