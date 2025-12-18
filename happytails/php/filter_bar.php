<?php
// filter_bar.php
// Reusable filter bar include for dashboards

// Expect these variables to be set before including:
// - $role (string: 'admin' or 'customer')
// - $servicesFilter (mysqli_result of DISTINCT services)
// - $customersFilter (mysqli_result of DISTINCT customers, only if admin)
// - $context (array of hidden inputs to preserve state, e.g. ['date' => $date] or ['start' => $startDate] or ['month' => $month])

?>
<form method="GET"
  class="bg-white/80 backdrop-blur-sm p-4 rounded-2xl shadow-sm border border-pink-100 mb-6 flex flex-wrap items-center gap-4 justify-center">
  <?php foreach ($context as $name => $value): ?>
    <input type="hidden" name="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars($value) ?>">
  <?php endforeach; ?>

  <div class="flex items-center gap-2">
    <label class="text-sm font-bold text-gray-600"><i class="fas fa-magic text-pink-400 mr-1"></i>Service:</label>
    <select name="service"
      class="rounded-lg border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500 shadow-sm py-1.5 pl-3 pr-8">
      <option value="">All Services</option>
      <?php while ($s = $servicesFilter->fetch_assoc()): ?>
        <option value="<?= htmlspecialchars($s['service']) ?>" <?= (($_GET['service'] ?? '') == $s['service']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($s['service']) ?>
        </option>
      <?php endwhile; ?>
    </select>
  </div>

  <div class="flex items-center gap-2">
    <label class="text-sm font-bold text-gray-600"><i class="fas fa-info-circle text-pink-400 mr-1"></i>Status:</label>
    <select name="status"
      class="rounded-lg border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500 shadow-sm py-1.5 pl-3 pr-8">
      <option value="">All Statuses</option>
      <option value="pending" <?= ($_GET['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="confirmed" <?= ($_GET['status'] ?? '') === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
      <option value="completed" <?= ($_GET['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
      <option value="cancelled" <?= ($_GET['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
    </select>
  </div>

  <?php if ($role === 'admin' && $customersFilter): ?>
    <div class="flex items-center gap-2">
      <label class="text-sm font-bold text-gray-600"><i class="fas fa-user text-pink-400 mr-1"></i>Customer:</label>
      <select name="customer"
        class="rounded-lg border-gray-200 text-sm focus:border-pink-500 focus:ring-pink-500 shadow-sm py-1.5 pl-3 pr-8 max-w-[150px]">
        <option value="">All Customers</option>
        <?php while ($c = $customersFilter->fetch_assoc()): ?>
          <option value="<?= htmlspecialchars($c['customer_name']) ?>" <?= (($_GET['customer'] ?? '') == $c['customer_name']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['customer_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
  <?php endif; ?>

  <button type="submit"
    class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-bold py-1.5 px-4 rounded-lg shadow-md transition-all flex items-center">
    <i class="fas fa-filter mr-2"></i> Apply
  </button>

  <?php if (!empty($_GET['service']) || !empty($_GET['status']) || !empty($_GET['customer'])): ?>
    <a href="?" class="text-xs text-red-500 hover:text-red-700 font-bold underline decoration-dotted"><i
        class="fas fa-times-circle mr-1"></i>Clear</a>
  <?php endif; ?>
</form>