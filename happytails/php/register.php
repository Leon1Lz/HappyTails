<?php
session_start();
include 'db.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = trim($_POST['name'] ?? "");
  $email = trim($_POST['email'] ?? "");
  $password = $_POST['password'] ?? "";
  $password_confirm = $_POST['password_confirm'] ?? "";

  if ($name === "" || $email === "" || $password === "" || $password_confirm === "") {
    $error = "Please fill in all fields.";
  } elseif ($password !== $password_confirm) {
    $error = "Passwords do not match.";
  } else {
    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $res = $check->get_result();

    if ($res && $res->num_rows > 0) {
      $error = "Email is already registered.";
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $role = "customer"; // adjust if your DB expects different default role name

      $stmt = $conn->prepare("INSERT INTO users (name, email, role, password_hash) VALUES (?, ?, ?, ?)");
      $stmt->bind_param("ssss", $name, $email, $role, $hash);

      if ($stmt->execute()) {
        header("Location: login.php?registered=success");
        exit();
      } else {
        $error = "Registration failed. Please try again.";
      }

      $stmt->close();
    }

    $check->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-white">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>HappyTails | Create Account</title>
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
          <h1 class="text-6xl font-bold mb-6">Join the Family</h1>
          <p class="text-xl text-pink-100 text-center max-w-lg">Create your account to unlock exclusive grooming
            packages and priority booking.</p>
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
          <h2 class="mt-8 text-3xl font-bold leading-9 tracking-tight text-gray-900">Create Account</h2>
        </div>

        <div class="mt-10">
          <?php if (!empty($error)): ?>
            <div class="mb-4 p-4 rounded-lg bg-red-50 text-red-700 border border-red-200 font-medium text-sm text-center">
              <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>

          <form action="" method="POST" class="space-y-6">

            <div>
              <label for="name" class="block text-sm font-medium leading-6 text-gray-900">Full Name</label>
              <div class="mt-2">
                <input id="name" name="name" type="text" autocomplete="name" required
                  class="block w-full rounded-lg border-0 py-3 px-4 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pink-600 sm:text-sm sm:leading-6">
              </div>
            </div>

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
                <input id="password" name="password" type="password" required
                  class="block w-full rounded-lg border-0 py-3 px-4 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pink-600 sm:text-sm sm:leading-6">
              </div>
            </div>

            <div>
              <label for="password_confirm" class="block text-sm font-medium leading-6 text-gray-900">Confirm
                Password</label>
              <div class="mt-2">
                <input id="password_confirm" name="password_confirm" type="password" required
                  class="block w-full rounded-lg border-0 py-3 px-4 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-pink-600 sm:text-sm sm:leading-6">
              </div>
            </div>

            <div>
              <button type="submit"
                class="flex w-full justify-center rounded-lg luxury-gradient px-3 py-4 text-sm font-bold leading-6 text-white shadow-sm hover:opacity-90 transition-opacity focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-600">
                Create Account
              </button>
            </div>
          </form>

          <p class="mt-10 text-center text-sm text-gray-500">
            Already have an account?
            <a href="login.php" class="font-semibold leading-6 text-pink-600 hover:text-pink-500">Sign in</a>
          </p>
        </div>
      </div>
    </div>
  </div>

  <?php include 'footer.php'; ?>
</body>

</html>