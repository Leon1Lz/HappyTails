<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = $_POST['password'] ?? '';
    if (!empty($password)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        echo "<p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>";
        echo "<p><strong>Hash:</strong> " . htmlspecialchars($hash) . "</p>";
    } else {
        echo "<p>Please enter a password.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Generate Password Hash</title>
</head>
<body>
  <?php include 'nav.php'; ?>
  <main class="container py-4">
    <div class="row justify-content-center">
      <div class="col-12 col-sm-8 col-md-6">
        <h2 class="h5 mb-3">Generate Password Hash</h2>
        <form method="POST" class="row g-2">
          <div class="col-12">
            <label class="form-label">Enter Password:</label>
            <input class="form-control" type="text" name="password" required>
          </div>
          <div class="col-12">
            <button class="btn btn-primary" type="submit">Generate</button>
          </div>
        </form>
      </div>
    </div>
  </main>
</body>
</html>
