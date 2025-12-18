<?php
session_start();
include 'db.php';

$error = "";
$success = "";
$debug_link = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST['email'] ?? '');

  if ($email === '') {
    $error = "Please enter your email address.";
  } else {
    // Check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
      $stmt->bind_result($user_id);
      $stmt->fetch();

      // Generate Token
      $token = bin2hex(random_bytes(32));
      $expires = date("Y-m-d H:i:s", strtotime('+1 hour'));

      // Save to DB
      $up = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
      $up->bind_param("ssi", $token, $expires, $user_id);
      if ($up->execute()) {
        // SIMULATE EMAIL SENDING
        // If we had mail server: mail($email, "Reset Password", "Link: ...");
        $success = "A password reset link has been sent to your email.";
        // For demo purposes, we show the link. In production, remove this!
        $debug_link = "reset.php?token=" . $token;
      } else {
        $error = "Something went wrong. Please try again.";
      }
      $up->close();

    } else {
      // Security: Don't reveal if email exists
      $success = "If an account exists with that email, a reset link has been sent.";
    }
    $stmt->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-white">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>HappyTails | Forgot Password</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style type="text/tailwindcss">
    body { font-family: 'Montserrat', sans-serif; }
    h1, h2, h3, h4, h5, h6 { font-family: 'Playfair Display', serif; }
    
    .luxury-gradient {
      background: linear-gradient(135deg, #ec4899 0%, #db2777 50%, #be185d 100%);
    }

    /* Animation Styles */
    .animated-bg {
      position: relative;
      overflow: hidden;
    }
    .animated-bg::before {
      content: '';
      position: absolute;
      top: -50%; left: -50%; right: -50%; bottom: -50%;
      width: 200%; height: 200%;
      background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>');
      animation: backgroundScroll 60s linear infinite;
      z-index: 0;
    }
    @keyframes backgroundScroll {
      0% { transform: translate(0, 0); }
      100% { transform: translate(100px, 100px); }
    }
    
    .floating-shapes { position: absolute; width: 100%; height: 100%; overflow: hidden; pointer-events: none; z-index: 1; }
    .shape { position: absolute; opacity: 0.1; animation: float 20s infinite ease-in-out; font-size: 6rem; }
    .shape:nth-child(1) { top: 20%; left: 10%; animation-delay: 0s; }
    .shape:nth-child(2) { top: 60%; right: 15%; animation-delay: 5s; }
    @keyframes float {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-50px) rotate(180deg); }
    }
  </style>
</head>

<body class="h-full">
  <div class="flex min-h-full">

    <!-- Left Side: Visual -->
    <div class="relative hidden w-0 flex-1 lg:block">
      <div class="absolute inset-0 h-full w-full luxury-gradient object-cover animated-bg">
        <div class="floating-shapes">
          <div class="shape">🔒</div>
          <div class="shape">📧</div>
        </div>
        <div class="flex flex-col items-center justify-center h-full text-white px-12 relative z-10">
          <h1 class="text-5xl font-bold mb-6 text-center">Forgot Password?</h1>
          <p class="text-xl text-pink-100 text-center max-w-md leading-relaxed">
            No worries! Enter your email and we'll send you a secure link to reset it.
          </p>
        </div>
      </div>
    </div>

    <!-- Right Side: Form -->
    <div
      class="flex flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:flex-none lg:px-20 xl:px-24 bg-white shadow-2xl">
      <div class="mx-auto w-full max-w-sm lg:w-96">

        <div class="text-center lg:text-left mb-10">
          <a href="../index.html" class="inline-block mb-8 group">
            <span class="text-pink-500 font-bold flex items-center group-hover:text-pink-600 transition-colors">
              <i class="fas fa-arrow-left mr-2"></i> Back to Home
            </span>
          </a>
          <h2 class="text-3xl font-bold tracking-tight text-gray-900 mb-2">Reset Password</h2>
          <p class="text-sm text-gray-500">
            Enter the email associated with your account.
          </p>
        </div>

        <?php if ($error): ?>
          <div class="rounded-md bg-red-50 p-4 mb-6 border-l-4 border-red-500 animate-pulse">
            <div class="flex">
              <div class="flex-shrink-0"><i class="fas fa-exclamation-circle text-red-400"></i></div>
              <div class="ml-3 text-sm text-red-700 font-medium"><?= htmlspecialchars($error) ?></div>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="rounded-md bg-green-50 p-4 mb-6 border-l-4 border-green-500">
            <div class="flex">
              <div class="flex-shrink-0"><i class="fas fa-check-circle text-green-400"></i></div>
              <div class="ml-3 text-sm text-green-700 font-medium"><?= htmlspecialchars($success) ?></div>
            </div>
            <?php if ($debug_link): ?>
              <div class="mt-4 p-2 bg-gray-100 rounded-lg text-xs break-all border border-gray-200 shadow-inner">
                <strong class="text-gray-700 block mb-1">Debug Link:</strong>
                <a href="<?= $debug_link ?>" class="text-blue-600 underline font-mono"><?= $debug_link ?></a>
              </div>
            <?php endif; ?>
          </div>
          <div class="mt-6 text-center">
            <p class="text-sm text-gray-500 mb-2">Check your inbox for the link.</p>
            <a href="login.php" class="text-pink-600 font-bold hover:underline">Return to Login</a>
          </div>
        <?php else: ?>

          <form action="forgot.php" method="POST" class="space-y-6">
            <div>
              <label for="email" class="block text-sm font-medium leading-6 text-gray-900">Email Address</label>
              <div class="mt-2 relative rounded-md shadow-sm">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                  <i class="fas fa-envelope text-gray-400"></i>
                </div>
                <input id="email" name="email" type="email" autocomplete="email" required
                  class="block w-full rounded-lg border-0 py-3 pl-10 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pink-600 sm:text-sm sm:leading-6 transition-all"
                  placeholder="you@example.com">
              </div>
            </div>

            <div>
              <button type="submit"
                class="flex w-full justify-center rounded-lg bg-gradient-to-r from-pink-500 to-pink-600 px-3 py-3 text-sm font-semibold leading-6 text-white shadow-lg hover:from-pink-600 hover:to-pink-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-600 transition-all transform hover:-translate-y-0.5">
                Send Reset Link <i class="fas fa-paper-plane ml-2 mt-1"></i>
              </button>
            </div>
          </form>

        <?php endif; ?>

        <div class="mt-8 text-center">
          <p class="text-sm text-gray-500">
            Remember your password?
            <a href="login.php" class="font-semibold text-pink-600 hover:text-pink-500 hover:underline">Sign in</a>
          </p>
        </div>

      </div>
    </div>
  </div>

  <?php include 'footer.php'; ?>
</body>

</html>