<?php
session_start();
include 'db.php';
include 'slots.php';

// Allow customers and admins to insert bookings
$allowedRoles = ['customer', 'admin'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowedRoles, true)) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer_id   = $_SESSION['user_id'];
    $customer_name = htmlspecialchars($_POST['customer_name']);
    $phone_number  = htmlspecialchars($_POST['phone_number']);
    $pet_type      = htmlspecialchars($_POST['pet_type']);
    $pet_name      = htmlspecialchars($_POST['pet_name']);
    $pet_count     = intval($_POST['pet_count']);
    $service       = htmlspecialchars($_POST['service']);
    $booking_date  = $_POST['booking_date'];
    $booking_time  = $_POST['booking_time']; // stored value like "09:00"
    $notes         = htmlspecialchars($_POST['notes']);

    // Validate slot
    if (!array_key_exists($booking_time, allowedSlots())) {
        die("Invalid time slot. Please select one of the allowed slots.");
    }

    // Guard against past dates
    if (strtotime($booking_date) < strtotime(date('Y-m-d'))) {
        die("Please select a future date.");
    }

    // Double-booking guard
        if (!isSlotAvailable($conn, $booking_date, $booking_time)) {
                // Show a friendly Bootstrap-styled page using shared nav
                $conn->close();
                ?>
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="utf-8">
                    <meta name="viewport" content="width=device-width,initial-scale=1">
                    <title>Slot Unavailable - HappyTails</title>
                </head>
                <body>
                    <?php include 'nav.php'; ?>
                    <main class="container py-4">
                        <div class="card p-3">
                            <h3 class="mb-2">Selected time slot is not available.</h3>
                            <p>Please choose another slot. Lunch (12:00–1:00 PM) is excluded, and each slot is 1 hour 30 minutes.</p>
                            <a class="btn btn-primary mt-2" href="booking.php">Go back to booking</a>
                        </div>
                    </main>
                </body>
                </html>
                <?php
                exit();
        }

    // Insert booking
    $sql = "INSERT INTO bookings 
        (customer_id, customer_name, phone_number, pet_type, pet_name, pet_count, service, booking_date, booking_time, notes, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssisssss",
        $customer_id, $customer_name, $phone_number, $pet_type, $pet_name, $pet_count,
        $service, $booking_date, $booking_time, $notes
    );

    if ($stmt->execute()) {
        $booking_id = $stmt->insert_id;

        // Handle add-ons
        if (!empty($_POST['addons'])) {
            foreach ($_POST['addons'] as $addon_name) {
                $check = $conn->prepare("SELECT id FROM addons WHERE addon_name = ?");
                $check->bind_param("s", $addon_name);
                $check->execute();
                $res = $check->get_result();

                if ($res && $res->num_rows > 0) {
                    $addon_id = $res->fetch_assoc()['id'];
                } else {
                    $insertAddon = $conn->prepare("INSERT INTO addons (addon_name) VALUES (?)");
                    $insertAddon->bind_param("s", $addon_name);
                    $insertAddon->execute();
                    $addon_id = $insertAddon->insert_id;
                    $insertAddon->close();
                }
                $check->close();

                $link = $conn->prepare("INSERT INTO booking_addons (booking_id, addon_id) VALUES (?, ?)");
                $link->bind_param("ii", $booking_id, $addon_id);
                $link->execute();
                $link->close();
            }
        }

        header("Location: booking_confirmation.php?id=" . $booking_id);
        exit();
    } else {
        echo "❌ Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>