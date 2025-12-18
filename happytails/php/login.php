<?php
session_start();
include 'db.php'; // database connection

$error = "";

// build base URL for redirects from this folder ( /happytails/php )
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

// allow redirect after login (login.php?next=mybookings.php)
$allowedNext = ['mybookings.php', 'booking.php', 'pet_profile.php', 'weekly_availability.php', 'monthly_dashboard.php', 'daily_dashboard.php'];
$next = isset($_GET['next']) ? basename($_GET['next']) : '';
$next = in_array($next, $allowedNext, true) ? $next : '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  // keep next even after POST (query string usually persists, but this makes it bulletproof)
  $postedNext = isset($_POST['next']) ? basename($_POST['next']) : '';
  if (in_array($postedNext, $allowedNext, true)) {
    $next = $postedNext;
  }

  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  $sql = "SELECT id, name, role, password_hash FROM users WHERE email = ?";
  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    die("Database error: " . $conn->error);
  }

  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result && $result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password_hash'])) {
      session_regenerate_id(true);

      // ✅ normalize role so checks are consistent everywhere
      $role = strtolower(trim($user['role'] ?? ''));

      $_SESSION['user_id'] = (int) $user['id'];
      $_SESSION['role'] = $role;
      $_SESSION['customer_name'] = $user['name'];

      if ($role === 'admin') {
        header("Location: {$base}/admin.php");
      } else {
        // ✅ if user came from a protected page, send them back there
        if (!empty($next)) {
          header("Location: {$base}/{$next}");
        } else {
          header("Location: {$base}/mybookings.php");
        }
      }
      exit();
    } else {
      $error = "Invalid password.";
    }
  } else {
    $error = "No user found with that email.";
  }

  $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-white">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>HappyTails | Sign in</title>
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

    .luxury-gradient {
      background: linear-gradient(135deg, #ec4899 0%, #db2777 50%, #be185d 100%);
    }

    .bg-pink-gradient {
      background: linear-gradient(135deg, #fce7f3 0%, #fbcfe8 100%);
    }

    /* Animation Styles */
    .animated-bg {
      position: relative;
      overflow: hidden;
    }

    .animated-bg::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      right: -50%;
      bottom: -50%;
      width: 200%;
      height: 200%;
      background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>');
      animation: backgroundScroll 60s linear infinite;
      z-index: 0;
    }

    @keyframes backgroundScroll {
      0% {
        transform: translate(0, 0);
      }

      100% {
        transform: translate(100px, 100px);
      }
    }

    /* Floating Shapes Animation */
    .floating-shapes {
      position: absolute;
      width: 100%;
      height: 100%;
      overflow: hidden;
      pointer-events: none;
      z-index: 1;
    }

    .shape {
      position: absolute;
      opacity: 0.1;
      animation: float 20s infinite ease-in-out;
      font-size: 6rem;
    }

    .shape:nth-child(1) {
      top: 20%;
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
      left: 50%;
      animation-delay: 10s;
    }

    @keyframes float {

      0%,
      100% {
        transform: translateY(0) rotate(0deg);
      }

      50% {
        transform: translateY(-50px) rotate(180deg);
      }
    }
  </style>
</head>

<body class="h-full">
  <div class="flex min-h-full">

    <!-- Left Side: Visual -->
    <div class="relative hidden w-0 flex-1 lg:block">
      <div class="absolute inset-0 h-full w-full luxury-gradient object-cover animated-bg">
        <div class="floating-shapes">
          <div class="shape">🐾</div>
          <div class="shape">✨</div>
          <div class="shape">💎</div>
        </div>
        <div class="flex flex-col items-center justify-center h-full text-white px-12 relative z-10">
          <h1 class="text-6xl font-bold mb-6">Welcome Back</h1>
          <p class="text-xl text-pink-100 text-center max-w-lg">Sign in to manage your bookings and treat your pet to
            the luxury they deserve.</p>
        </div>
      </div>
      <div class="absolute bottom-10 left-10 text-white/50 text-sm">
        &copy; 2024 HappyTails Luxury Pet Spa
      </div>
    </div>

    <!-- Right Side: Form -->
    <div
      class="flex flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:flex-none lg:px-20 xl:px-24 bg-white relative">
      <!-- Back Link -->
      <a href="../index.html"
        class="absolute top-8 right-8 text-gray-400 hover:text-pink-600 transition-colors flex items-center gap-2">
        <i class="fas fa-home"></i> Back to Home
      </a>

      <div class="mx-auto w-full max-w-sm lg:w-96">
        <div class="text-center lg:text-left">
          <img class="h-16 w-auto mx-auto lg:mx-0 mb-6" src="../assets/htlogo.png" alt="HappyTails">
          <h2 class="mt-8 text-3xl font-bold leading-9 tracking-tight text-gray-900">Sign in to your account</h2>
        </div>

        <div class="mt-10">
          <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
            <div
              class="mb-4 p-4 rounded-lg bg-green-50 text-green-700 border border-green-200 font-medium text-sm text-center">
              You have been logged out successfully.
            </div>
          <?php endif; ?>

          <?php if (!empty($error)): ?>
            <div class="mb-4 p-4 rounded-lg bg-red-50 text-red-700 border border-red-200 font-medium text-sm text-center">
              <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>

          <form action="" method="POST" class="space-y-6">
            <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">

            <div>
              <label for="email" class="block text-sm font-medium leading-6 text-gray-900">Email address</label>
              <div class="mt-2">
                <input id="email" name="email" type="email" autocomplete="email" required
                  class="block w-full rounded-lg border-0 py-3 px-4 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pink-600 sm:text-sm sm:leading-6">
              </div>
            </div>

            <div>
              <label for="password" class="block text-sm font-medium leading-6 text-gray-900">Password</label>
              <div class="mt-2">
                <input id="password" name="password" type="password" autocomplete="current-password" required
                  class="block w-full rounded-lg border-0 py-3 px-4 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pink-600 sm:text-sm sm:leading-6">
              </div>
            </div>

            <div class="flex items-center justify-between">
              <div class="flex items-center">
                <!-- Keep logged in could go here -->
              </div>
              <div class="text-sm leading-6">
                <a href="forgot.php<?= $next ? ('?next=' . urlencode($next)) : '' ?>"
                  class="font-semibold text-pink-600 hover:text-pink-500">Forgot password?</a>
              </div>
            </div>

            <div>
              <button type="submit"
                class="flex w-full justify-center rounded-lg luxury-gradient px-3 py-4 text-sm font-bold leading-6 text-white shadow-sm hover:opacity-90 transition-opacity focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-600">
                Sign in
              </button>
            </div>
          </form>

          <p class="mt-10 text-center text-sm text-gray-500">
            Not a member?
            <a href="register.php<?= $next ? ('?next=' . urlencode($next)) : '' ?>"
              class="font-semibold leading-6 text-pink-600 hover:text-pink-500">Create an account</a>
          </p>
        </div>
      </div>
    </div>
  </div>

  <?php include 'footer.php'; ?>
</body>

</html>