<?php
session_start();
include 'db.php';

// Get services grouped by category
$services = $conn->query("SELECT DISTINCT category FROM services ORDER BY category");
$categories = [];
while ($row = $services->fetch_assoc()) {
  $categories[] = $row['category'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Service Gallery - HappyTails</title>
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
        @apply bg-white shadow-lg border border-pink-100 transition-all duration-300;
    }
    .luxury-card:hover {
        @apply transform -translate-y-1 shadow-xl border-pink-200;
    }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-16 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">📷</div>
      <div class="shape">✨</div>
      <div class="shape">🐾</div>
    </div>
    <div class="max-w-4xl mx-auto text-center relative z-20">
      <h1 class="text-4xl md:text-5xl font-bold mb-4">Service Gallery</h1>
      <p class="text-pink-100 text-lg opacity-90">Transforming pets into masterpieces, one groom at a time.</p>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 -mt-8 relative z-30">

    <?php foreach ($categories as $category): ?>
      <div class="mb-16">
        <div class="flex items-center gap-4 mb-8">
          <div class="h-px bg-pink-200 flex-grow"></div>
          <h2 class="text-3xl font-bold text-gray-800 uppercase tracking-widest text-center px-4"><i
              class="fas fa-paw text-pink-500 mr-2 text-xl"></i> <?= htmlspecialchars($category) ?></h2>
          <div class="h-px bg-pink-200 flex-grow"></div>
        </div>

        <div class="flex flex-wrap justify-center gap-8">
          <?php
          $stmt = $conn->prepare("SELECT id, service_name FROM services WHERE category=? ORDER BY service_name");
          $stmt->bind_param("s", $category);
          $stmt->execute();
          $result = $stmt->get_result();

          while ($service = $result->fetch_assoc()):
            // Check if image exists (jpg, webp, or png), otherwise use placeholder
            $image_found = null;
            $supported_formats = ['.jpg', '.webp', '.png'];
            // Assuming relative path from php storage
            // FIX: The original code used __DIR__ to check file existence providing absolute path
            // We need to maintain that logic.
            foreach ($supported_formats as $format) {
              $file_path = __DIR__ . '/../assets/service-images/service_' . $service['id'] . $format;
              if (file_exists($file_path)) {
                $image_found = $format;
                break;
              }
            }
            $image_exists = $image_found !== null;
            if ($image_exists) {
              // For browser display, we need web-accessible path
              $image_path = "../assets/service-images/service_" . $service['id'] . $image_found . '?v=' . time();
            } else {
              // Placeholder path not needed if we render the div
              $image_path = "";
            }
            ?>
            <?php
            // Custom styling for specific categories
            // User requested "Pet Spa" to be "like landscape" (Side-by-Side layout)
            $is_pet_spa = ($category === 'Pet Spa');

            // Layout Variables
            if ($is_pet_spa) {
              // Landscape: Full width, Flex Row (Image Left, Text Right)
              $width_classes = 'w-full max-w-5xl flex-none';
              $card_flex = 'flex flex-col md:flex-row'; // Stack on mobile, Row on desktop
              $text_align = 'text-center md:text-left';
              $gap = 'gap-8';
              $padding = 'p-6';

              // Image styling for landscape
              $card_radius = 'rounded-2xl'; // Slightly round
              $image_radius = 'rounded-xl';
              $image_container = 'w-full md:w-1/2 h-64 md:h-80'; // Wide image section
              $content_width = 'w-full md:w-1/2';
            } else {
              // Portrait/Grid: Standard Width, Flex Col (Image Top)
              $width_classes = 'w-full sm:w-[calc(50%-2rem)] lg:w-[calc(33.333%-2rem)] xl:w-[calc(25%-2rem)] max-w-sm';
              $card_flex = 'flex flex-col';
              $text_align = 'text-center';
              $gap = '';
              $padding = 'p-6';

              $card_radius = 'rounded-3xl';
              $image_radius = 'rounded-2xl';
              $image_container = 'w-full h-56 mb-6'; // Standard height
              $content_width = 'w-full';
            }
            ?>
            <div
              class="luxury-card <?= $card_radius ?> <?= $padding ?> <?= $card_flex ?> items-center <?= $gap ?> group h-full <?= $width_classes ?>">

              <!-- Image / Placeholder -->
              <div class="<?= $image_container ?> <?= $image_radius ?> overflow-hidden shadow-md relative shrink-0">
                <?php if ($image_exists): ?>
                  <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($service['service_name']) ?>"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                <?php else: ?>
                  <div
                    class="w-full h-full bg-gradient-to-br from-pink-50 to-pink-100 flex flex-col items-center justify-center text-pink-300">
                    <i class="fas fa-camera text-4xl mb-2"></i>
                    <span class="text-xs font-bold uppercase tracking-widest opacity-70">Coming Soon</span>
                  </div>
                <?php endif; ?>

                <!-- Overlay Badge -->
                <div
                  class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm px-3 py-1 rounded-full text-xs font-bold text-pink-600 shadow-sm">
                  <i class="fas fa-gem mr-1"></i> Premium
                </div>
              </div>

              <!-- Content Section -->
              <div
                class="<?= $content_width ?> flex flex-col <?= $is_pet_spa ? 'justify-center items-center md:items-start' : 'items-center' ?> <?= $text_align ?>">
                <h5
                  class="text-xl font-bold text-gray-800 mb-3 font-serif group-hover:text-pink-600 transition-colors text-2xl">
                  <?= htmlspecialchars($service['service_name']) ?>
                </h5>

                <div class="w-12 h-1 bg-pink-200 rounded-full mb-4 <?= $is_pet_spa ? 'md:self-start' : '' ?>"></div>

                <p class="text-gray-500 text-sm leading-relaxed mb-6">
                  Experience the ultimate in pet luxury with our signature <?= strtolower($service['service_name']) ?>
                  package.
                  Designed to rejuvenate your pet's spirit and fur alike.
                </p>

                <a href="pricing.php"
                  class="group-hover:translate-x-1 inline-block border-b-2 border-pink-200 text-pink-600 font-bold hover:text-pink-800 hover:border-pink-400 transition-all pb-1 text-sm uppercase tracking-wide mt-auto">
                  View Pricing <i class="fas fa-arrow-right ml-1 opacity-0 group-hover:opacity-100 transition-opacity"></i>
                </a>
              </div>
            </div>
            <?php
          endwhile;
          $stmt->close();
          ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="bg-blue-50 border border-blue-100 rounded-xl p-6 text-center text-blue-800">
      <i class="fas fa-info-circle text-2xl mb-2 block"></i>
      <span class="font-bold">Coming Soon:</span> More stunning transformations will be uploaded soon!
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>

</html>