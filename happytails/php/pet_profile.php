<?php
session_start();
include 'db.php';

// Only logged-in users (customer or admin)
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$customer_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'customer';
$action = $_POST['action'] ?? '';
$msg = $_GET['msg'] ?? '';

// Fetch customers for Admin dropdown
$customers = [];
if ($role === 'admin') {
  $c_stmt = $conn->query("SELECT id, name, email FROM users WHERE role='customer' ORDER BY name");
  while ($c_row = $c_stmt->fetch_assoc()) {
    $customers[] = $c_row;
  }
}

// Handle pet actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($action === 'add') {
    $target_customer_id = $customer_id; // Default to self

    // If admin, use selected customer
    if ($role === 'admin') {
      if (!empty($_POST['customer_id'])) {
        $target_customer_id = intval($_POST['customer_id']);
      } else {
        header("Location: pet_profile.php?msg=Please+select+a+customer");
        exit();
      }
    }

    $pet_name = htmlspecialchars($_POST['pet_name']);
    $pet_type = htmlspecialchars($_POST['pet_type']);
    $breed = htmlspecialchars($_POST['breed'] ?? '');
    $color = htmlspecialchars($_POST['color'] ?? '');
    $age = intval($_POST['age'] ?? 0);

    $stmt = $conn->prepare("INSERT INTO pets (customer_id, pet_name, pet_type, breed, color, age) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssi", $target_customer_id, $pet_name, $pet_type, $breed, $color, $age);
    $stmt->execute();
    $stmt->close();
    header("Location: pet_profile.php?msg=Pet+added+successfully");
    exit();

  } elseif ($action === 'edit') {
    $pet_id = intval($_POST['pet_id']);
    $pet_name = htmlspecialchars($_POST['pet_name']);
    $breed = htmlspecialchars($_POST['breed'] ?? '');
    $color = htmlspecialchars($_POST['color'] ?? '');
    $age = intval($_POST['age'] ?? 0);
    $pet_type = htmlspecialchars($_POST['pet_type'] ?? '');

    // Security check: ensure pet belongs to customer (unless admin)
    if ($role === 'customer') {
      $check = $conn->prepare("SELECT id FROM pets WHERE id=? AND customer_id=?");
      $check->bind_param("ii", $pet_id, $customer_id);
      $check->execute();
      if ($check->get_result()->num_rows === 0) {
        exit('Unauthorized');
      }
      $check->close();
    }

    $stmt = $conn->prepare("UPDATE pets SET pet_name=?, breed=?, color=?, age=?, pet_type=? WHERE id=?");
    $stmt->bind_param("sssisi", $pet_name, $breed, $color, $age, $pet_type, $pet_id);
    $stmt->execute();
    $stmt->close();
    header("Location: pet_profile.php?msg=Pet+updated+successfully");
    exit();

  } elseif ($action === 'delete') {
    $pet_id = intval($_POST['pet_id']);
    // Security check
    if ($role === 'customer') {
      $check = $conn->prepare("SELECT id FROM pets WHERE id=? AND customer_id=?");
      $check->bind_param("ii", $pet_id, $customer_id);
      $check->execute();
      if ($check->get_result()->num_rows === 0) {
        exit('Unauthorized');
      }
      $check->close();
    }

    $stmt = $conn->prepare("DELETE FROM pets WHERE id=?");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    $stmt->close();
    header("Location: pet_profile.php?msg=Pet+deleted+successfully");
    exit();
  }
}

// Fetch pets: admin sees all, customer sees only theirs
if ($role === 'admin') {
  $stmt = $conn->prepare("SELECT p.*, u.name as customer_name FROM pets p LEFT JOIN users u ON p.customer_id = u.id ORDER BY p.pet_name");
  $stmt->execute();
  $result = $stmt->get_result();
} else {
  $stmt = $conn->prepare("SELECT * FROM pets WHERE customer_id = ? ORDER BY pet_name");
  $stmt->bind_param("i", $customer_id);
  $stmt->execute();
  $result = $stmt->get_result();
}
$pets = [];
while ($row = $result->fetch_assoc()) {
  $pets[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>My Pets - HappyTails</title>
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
        @apply bg-white rounded-3xl shadow-lg border border-pink-100 transition-all duration-300;
    }
    .luxury-card:hover {
        @apply transform -translate-y-1 shadow-xl border-pink-200;
    }
    
    /* Form Styles */
    .form-group label { @apply block text-sm font-bold text-gray-700 mb-2 uppercase tracking-wide; }
    .form-control { @apply w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50; }
    .form-select {
        @apply w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-pink-500 focus:ring-2 focus:ring-pink-200 outline-none transition-all bg-gray-50 appearance-none bg-no-repeat;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.5rem center;
        background-size: 1.5em 1.5em;
    }

    .luxury-btn {
        @apply inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-bold rounded-xl text-white shadow-lg hover:shadow-xl hover:opacity-95 transition-all;
        background: linear-gradient(135deg, #ec4899 0%, #be185d 100%);
    }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-16 px-4 relative mb-12 shadow-xl">
    <div class="floating-shapes">
      <div class="shape">🐾</div>
      <div class="shape">🐱</div>
      <div class="shape">🐕</div>
    </div>
    <div class="max-w-7xl mx-auto relative z-10 flex flex-col md:flex-row justify-between items-center">
      <div class="text-center md:text-left">
        <h1 class="text-4xl md:text-5xl font-bold mb-2 drop-shadow-md">
          <?= $role === 'admin' ? 'Manage Customer Pets' : 'My Pets' ?>
        </h1>
        <p class="text-lg text-pink-100 font-light">Manage your furry friends' profiles and details.</p>
      </div>
      <!-- Add Button (Mobile/Desktop) -->
      <div class="mt-6 md:mt-0">
        <button onclick="document.getElementById('addPetForm').scrollIntoView({behavior: 'smooth'})"
          class="bg-white text-pink-600 px-6 py-3 rounded-full font-bold shadow-lg hover:bg-pink-50 transition-colors">
          <i class="fas fa-plus mr-2"></i> Add New Pet
        </button>
      </div>
    </div>
  </div>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20 -mt-20 relative z-20">

    <?php if ($msg): ?>
      <div
        class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-8 rounded-r shadow-sm flex items-center justify-between"
        role="alert">
        <p><i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($msg) ?></p>
        <button onclick="this.parentElement.remove()" class="text-green-500 hover:text-green-700">&times;</button>
      </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-3 gap-8">

      <!-- Add/Edit Pet Column (Left) -->
      <!-- Visible for everyone -->
      <div class="lg:col-span-1">
        <div id="addPetForm" class="luxury-card p-6 md:p-8 sticky top-24">
          <h3 class="text-2xl font-bold text-gray-800 mb-6 flex items-center" id="formTitle">
            <span class="w-8 h-8 rounded-full bg-pink-100 text-pink-600 flex items-center justify-center text-sm mr-3">
              <i class="fas fa-paw"></i>
            </span>
            <span id="formTitleText">Add New Pet</span>
          </h3>

          <form method="POST" class="space-y-4" id="petForm">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="pet_id" id="petId" value="">

            <!-- Additional Admin-Only Customer Selector -->
            <?php if ($role === 'admin'): ?>
              <div class="form-group bg-pink-50 p-3 rounded-lg border border-pink-100 mb-2">
                <label class="text-pink-600">Assign to Customer *</label>
                <select name="customer_id" id="customerId" class="form-select bg-white" required>
                  <option value="">-- Select Customer --</option>
                  <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?>
                      (<?= htmlspecialchars($c['email']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>

            <div class="form-group">
              <label>Pet Name *</label>
              <input type="text" name="pet_name" id="petName" class="form-control" placeholder="e.g. Bella" required>
            </div>
            <div class="form-group">
              <label>Pet Type *</label>
              <select name="pet_type" id="petType" class="form-select" required>
                <option value="">-- Select Type --</option>
                <option value="Dog">Dog</option>
                <option value="Cat">Cat</option>
                <option value="Others">Others</option>
              </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="form-group">
                <label>Breed</label>
                <input type="text" name="breed" id="petBreed" class="form-control" placeholder="e.g. Poodle">
              </div>
              <div class="form-group">
                <label>Age</label>
                <input type="number" name="age" id="petAge" min="0" class="form-control" placeholder="0">
              </div>
            </div>
            <div class="form-group">
              <label>Color</label>
              <input type="text" name="color" id="petColor" class="form-control" placeholder="e.g. Brown">
            </div>

            <div class="flex gap-2">
              <button type="submit" class="luxury-btn w-full mt-2" id="submitBtn">
                <i class="fas fa-plus mr-2"></i> <span id="submitBtnText">Add Pet Profile</span>
              </button>
              <button type="button" onclick="resetForm()" id="cancelEditBtn"
                class="hidden w-1/3 mt-2 bg-gray-200 text-gray-600 font-bold py-3 rounded-xl hover:bg-gray-300 transition-colors">
                Cancel
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Pet List Column (Right/Full) -->
      <div class="lg:col-span-2">
        <?php if (empty($pets)): ?>
          <div class="luxury-card p-12 text-center">
            <div class="text-6xl mb-4 opacity-50">🐾</div>
            <h3 class="text-2xl font-bold text-gray-400">No pets found</h3>
            <p class="text-gray-500 mt-2">Add your first pet to get started!</p>
          </div>
        <?php else: ?>
          <div class="grid gap-6">
            <?php foreach ($pets as $pet): ?>
              <div class="luxury-card p-6 flex flex-col md:flex-row items-center gap-6 group hover:border-pink-300">
                <!-- Avatar Placeholder -->
                <div
                  class="w-24 h-24 rounded-full bg-gradient-to-br from-pink-100 to-purple-100 flex-shrink-0 flex items-center justify-center text-4xl border-4 border-white shadow-md transform group-hover:scale-105 transition-transform">
                  <?= $pet['pet_type'] === 'Cat' ? '🐱' : ($pet['pet_type'] === 'Dog' ? '🐶' : '🐾') ?>
                </div>

                <!-- Info -->
                <div class="flex-grow text-center md:text-left w-full">
                  <div class="flex flex-col md:flex-row md:items-center justify-between mb-2">
                    <h3 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($pet['pet_name']) ?></h3>
                    <?php if ($role === 'admin' && !empty($pet['customer_name'])): ?>
                      <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full"><i class="fas fa-user mr-1"></i>
                        <?= htmlspecialchars($pet['customer_name']) ?></span>
                    <?php endif; ?>
                  </div>

                  <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm text-gray-600 mb-4">
                    <span><span class="font-bold text-gray-400 uppercase text-xs">Type:</span>
                      <?= htmlspecialchars($pet['pet_type']) ?></span>
                    <span><span class="font-bold text-gray-400 uppercase text-xs">Age:</span> <?= $pet['age'] ?> yrs</span>
                    <span><span class="font-bold text-gray-400 uppercase text-xs">Breed:</span>
                      <?= htmlspecialchars($pet['breed'] ?: 'N/A') ?></span>
                    <span><span class="font-bold text-gray-400 uppercase text-xs">Color:</span>
                      <?= htmlspecialchars($pet['color'] ?: 'N/A') ?></span>
                  </div>

                  <!-- Actions -->
                  <div
                    class="flex flex-wrap items-center justify-center md:justify-start gap-3 mt-4 pt-4 border-t border-gray-100">

                    <!-- Book Button -->
                    <?php
                    $qs = http_build_query([
                      'pet_name' => $pet['pet_name'],
                      'pet_type' => $pet['pet_type'],
                      'customer' => ($role === 'admin' && !empty($pet['customer_name'])) ? $pet['customer_name'] : ($_SESSION['customer_name'] ?? '')
                    ]);
                    ?>
                    <a href="booking.php?<?= $qs ?>"
                      class="bg-pink-50 text-pink-600 border border-pink-200 px-4 py-2 rounded-lg text-sm font-bold hover:bg-pink-500 hover:text-white transition-all shadow-sm flex items-center">
                      <i class="fas fa-calendar-check mr-2"></i> Book
                    </a>

                    <!-- Edit Button -->
                    <button onclick='editPet(<?= json_encode($pet, JSON_HEX_APOS) ?>)'
                      class="bg-blue-50 text-blue-600 border border-blue-200 px-4 py-2 rounded-lg text-sm font-bold hover:bg-blue-500 hover:text-white transition-all shadow-sm flex items-center">
                      <i class="fas fa-edit mr-2"></i> Edit
                    </button>

                    <!-- Delete Form -->
                    <form method="POST" onsubmit="return confirm('Delete this pet?');" class="inline">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="pet_id" value="<?= $pet['id'] ?>">
                      <button type="submit" class="text-gray-400 hover:text-red-500 px-3 py-2 transition-colors"
                        title="Delete Pet">
                        <i class="fas fa-trash-alt"></i>
                      </button>
                    </form>

                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <script>
    function editPet(pet) {
      // Scroll to form
      document.getElementById('addPetForm').scrollIntoView({ behavior: 'smooth' });

      // Populate fields
      document.getElementById('formAction').value = 'edit';
      document.getElementById('petId').value = pet.id;
      document.getElementById('petName').value = pet.pet_name;
      document.getElementById('petType').value = pet.pet_type;
      document.getElementById('petBreed').value = pet.breed || '';
      document.getElementById('petAge').value = pet.age || 0;
      document.getElementById('petColor').value = pet.color || '';

      // If admin, try to set client_id if available logic suggests it (but customer_id isn't in pet obj directly here unless we add it?)
      // The pet object has 'customer_id' from database field.
      if (pet.customer_id && document.getElementById('customerId')) {
        document.getElementById('customerId').value = pet.customer_id;
        // Disable customer change when editing (usually safer) or allow? Let's allow.
      }

      // Change UI to Edit Mode
      document.getElementById('formTitleText').innerText = 'Edit Pet';
      document.getElementById('submitBtnText').innerText = 'Update Pet';

      // Show Cancel Button
      document.getElementById('cancelEditBtn').classList.remove('hidden');

      // Highlight form
      document.getElementById('addPetForm').classList.add('ring-2', 'ring-pink-400', 'shadow-2xl');
      setTimeout(() => {
        document.getElementById('addPetForm').classList.remove('ring-2', 'ring-pink-400', 'shadow-2xl');
      }, 2000);
    }

    function resetForm() {
      document.getElementById('petForm').reset();
      document.getElementById('formAction').value = 'add';
      document.getElementById('petId').value = '';

      // Reset UI
      document.getElementById('formTitleText').innerText = 'Add New Pet';
      document.getElementById('submitBtnText').innerText = 'Add Pet Profile';
      document.getElementById('cancelEditBtn').classList.add('hidden');
    }
  </script>

  <?php include 'footer.php'; ?>
</body>

</html>
<?php
$conn->close();
?>