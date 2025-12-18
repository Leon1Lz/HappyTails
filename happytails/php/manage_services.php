<?php
session_start();
include 'db.php';

// Only admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.html");
  exit();
}

// Handle POST requests (Add, Edit, Delete)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = $_POST['action'] ?? '';

  if ($action === 'add') {
    $service_name = htmlspecialchars($_POST['service_name']);
    $category = $_POST['category'];
    $price = floatval($_POST['price']);

    $sql = "INSERT INTO services (service_name, category, price) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssd", $service_name, $category, $price);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_services.php?msg=Service+added+successfully");
    exit();

  } elseif ($action === 'edit') {
    $id = intval($_POST['id']);
    $service_name = htmlspecialchars($_POST['service_name']);
    $category = $_POST['category'];
    $price = floatval($_POST['price']);

    $sql = "UPDATE services SET service_name=?, category=?, price=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdi", $service_name, $category, $price, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_services.php?msg=Service+updated+successfully");
    exit();

  } elseif ($action === 'delete') {
    $id = intval($_POST['id']);
    $sql = "DELETE FROM services WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_services.php?msg=Service+deleted+successfully");
    exit();
  }
}

$services = $conn->query("SELECT * FROM services ORDER BY category, service_name");
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage Services - HappyTails</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

    /* Small inputs for edit */
    .form-control-sm { @apply px-2 py-1 text-sm; }
    .form-select-sm { @apply px-2 py-1 text-sm bg-[length:1.2em_1.2em]; }

    .luxury-button {
      @apply bg-gradient-to-r from-pink-500 to-pink-600 text-white font-bold py-2 px-6 rounded-full shadow-md hover:shadow-lg hover:scale-105 transition-all text-sm uppercase tracking-wide;
    }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-12 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">🧴</div>
      <div class="shape">🛁</div>
      <div class="shape">🧼</div>
    </div>
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center relative z-20">
      <div>
        <h1 class="text-3xl md:text-4xl font-bold mb-2">Manage Services</h1>
        <p class="text-pink-100 text-lg opacity-90">Add, Edit, or Remove Spa Services</p>
      </div>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 -mt-8 relative z-30">

    <?php if ($msg): ?>
      <div class="mb-6 p-4 rounded-xl bg-green-100 border border-green-200 text-green-700 flex items-center shadow-sm">
        <i class="fas fa-check-circle mr-3 text-xl"></i>
        <span><?= htmlspecialchars($msg) ?></span>
      </div>
    <?php endif; ?>

    <!-- Add Service Form -->
    <div class="luxury-card p-6 mb-8 transform transition-all hover:shadow-xl">
      <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
        <span class="bg-pink-100 text-pink-500 rounded-full w-10 h-10 flex items-center justify-center mr-3 text-lg"><i
            class="fas fa-plus"></i></span>
        Add New Service
      </h2>
      <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <input type="hidden" name="action" value="add">

        <div class="md:col-span-2">
          <label class="block text-sm font-bold text-gray-700 mb-2">Service Name</label>
          <input class="form-control" type="text" name="service_name" placeholder="e.g. Luxury Pawdicure" required>
        </div>

        <div>
          <label class="block text-sm font-bold text-gray-700 mb-2">Category</label>
          <select name="category" class="form-select" required>
            <option value="Dog Grooming">Dog Grooming</option>
            <option value="Cat Grooming">Cat Grooming</option>
            <option value="Pet SPA">Pet SPA</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-bold text-gray-700 mb-2">Price (₱)</label>
          <input class="form-control" type="number" step="0.01" name="price" placeholder="0.00" required>
        </div>

        <div class="md:col-span-4 flex justify-end">
          <button type="submit" class="luxury-button">
            Add Service <i class="fas fa-magic ml-2"></i>
          </button>
        </div>
      </form>
    </div>

    <!-- Services List -->
    <div class="luxury-card overflow-hidden">
      <div class="bg-pink-50 px-6 py-4 border-b border-pink-100">
        <h3 class="font-bold text-pink-800 text-lg">Existing Services</h3>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr>
              <th
                class="p-4 bg-gray-50 text-gray-400 font-bold uppercase text-xs tracking-wider border-b border-gray-100">
                ID</th>
              <th
                class="p-4 bg-gray-50 text-gray-400 font-bold uppercase text-xs tracking-wider border-b border-gray-100">
                Name</th>
              <th
                class="p-4 bg-gray-50 text-gray-400 font-bold uppercase text-xs tracking-wider border-b border-gray-100">
                Category</th>
              <th
                class="p-4 bg-gray-50 text-gray-400 font-bold uppercase text-xs tracking-wider border-b border-gray-100">
                Price</th>
              <th
                class="p-4 bg-gray-50 text-gray-400 font-bold uppercase text-xs tracking-wider border-b border-gray-100">
                Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <?php while ($s = $services->fetch_assoc()): ?>
              <tr class="hover:bg-pink-50/20 transition-colors group">
                <td class="p-4 text-gray-500 font-mono text-xs"><?= $s['id'] ?></td>
                <td class="p-4">
                  <form method="POST" class="flex items-center gap-2">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">

                    <div class="flex-grow grid grid-cols-1 md:grid-cols-3 gap-2 w-full">
                      <input type="text" name="service_name" value="<?= htmlspecialchars($s['service_name']) ?>"
                        class="form-control form-control-sm border-transparent focus:border-pink-300 bg-transparent focus:bg-white hover:bg-gray-50 transition-colors font-medium text-gray-800 w-full">

                      <select name="category"
                        class="form-select form-select-sm border-transparent focus:border-pink-300 bg-transparent focus:bg-white hover:bg-gray-50 transition-colors text-gray-600 text-xs w-full">
                        <option value="Dog Grooming" <?= $s['category'] === 'Dog Grooming' ? 'selected' : '' ?>>Dog Grooming
                        </option>
                        <option value="Cat Grooming" <?= $s['category'] === 'Cat Grooming' ? 'selected' : '' ?>>Cat Grooming
                        </option>
                        <option value="Pet SPA" <?= $s['category'] === 'Pet SPA' ? 'selected' : '' ?>>Pet SPA</option>
                      </select>

                      <div class="relative w-full">
                        <span class="absolute left-2 top-1/2 transform -translate-y-1/2 text-gray-400 text-xs">₱</span>
                        <input type="number" step="0.01" name="price" value="<?= $s['price'] ?>"
                          class="form-control form-control-sm pl-6 border-transparent focus:border-pink-300 bg-transparent focus:bg-white hover:bg-gray-50 transition-colors font-bold text-gray-700 w-full">
                      </div>
                    </div>
                </td>
                <td class="p-4 hidden md:table-cell text-gray-500 text-sm"><?= htmlspecialchars($s['category']) ?></td>
                <!-- Redundant for layout but kept if cols aligned -->
                <td class="p-4 hidden md:table-cell font-bold text-gray-700 text-sm">₱<?= number_format($s['price'], 2) ?>
                </td>

                <td class="p-4 whitespace-nowrap">
                  <button type="submit"
                    class="text-green-500 hover:text-green-700 hover:bg-green-50 p-2 rounded-lg transition-colors mr-1"
                    title="Save Changes">
                    <i class="fas fa-check"></i>
                  </button>
                  </form>

                  <form method="POST" class="inline-block" onsubmit="return confirm('Delete this service?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <button type="submit"
                      class="text-red-400 hover:text-red-600 hover:bg-red-50 p-2 rounded-lg transition-colors"
                      title="Delete">
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>

</html>