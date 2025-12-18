<?php
// seed_users.php
include 'db.php'; // your database connection

function upsertUser($conn, $name, $email, $plainPassword, $role) {
    // Hash the password automatically
    $password_hash = password_hash($plainPassword, PASSWORD_DEFAULT);

    // Try to update first
    $stmt = $conn->prepare("UPDATE users SET name=?, password_hash=?, role=? WHERE email=?");
    $stmt->bind_param("ssss", $name, $password_hash, $role, $email);
    $stmt->execute();

    if ($conn->affected_rows > 0) {
        echo "$role account ($email) updated.<br>";
    } else {
        // If no row was updated, insert instead
        $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $password_hash, $role);
        if ($stmt->execute()) {
            echo "$role account ($email) created.<br>";
        } else {
            echo "$role insert failed: " . $stmt->error . "<br>";
        }
    }
    $stmt->close();
}

// --- Admin account ---
upsertUser($conn, "Admin", "admin@happytails.local", "Admin123!", "admin");

// --- Customer account ---
upsertUser($conn, "Kart", "kart@example.com", "Customer123!", "customer");

$conn->close();
?>
