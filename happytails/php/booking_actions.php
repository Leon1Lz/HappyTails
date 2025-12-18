<?php
session_start();
include 'db.php';
include 'slots.php'; // now using isSlotAvailable()

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$customerName = $_SESSION['customer_name'] ?? ''; // safer fallback

// Helper: redirect back with message + type
function redirectWithMessage($msg, $type = 'success')
{
    $referer = $_SERVER['HTTP_REFERER'] ?? 'daily_dashboard.php';
    $sep = (strpos($referer, '?') !== false) ? '&' : '?';
    header("Location: " . $referer . $sep . "msg=" . urlencode($msg) . "&type=" . urlencode($type));
    exit();
}

// Helper: update booking status
function updateStatus($conn, $id, $status)
{
    $stmt = $conn->prepare("UPDATE bookings SET status=? WHERE id=?");
    if (!$stmt)
        redirectWithMessage("Database error: " . $conn->error, "error");
    $stmt->bind_param("si", $status, $id);
    if (!$stmt->execute())
        redirectWithMessage("Database error: " . $stmt->error, "error");
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (empty($action)) {
        redirectWithMessage("Invalid request", "error");
    }

    // --- Admin actions ---
    if ($role === 'admin') {
        if ($action === 'approve') {
            updateStatus($conn, $id, 'confirmed');
            redirectWithMessage("Booking approved");

        } elseif ($action === 'cancel') {
            updateStatus($conn, $id, 'cancelled');
            redirectWithMessage("Booking cancelled");

        } elseif ($action === 'complete') {
            updateStatus($conn, $id, 'completed');
            redirectWithMessage("Booking marked complete");

        } elseif ($action === 'edit') {
            $newDate = $_POST['booking_date'] ?? '';
            $newTime = $_POST['booking_time'] ?? '';
            if (!$newDate || !$newTime) {
                redirectWithMessage("Missing edit info", "error");
            }

            // Get current booking date/time
            $stmt = $conn->prepare("SELECT booking_date, booking_time FROM bookings WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $currentRow = $res->fetch_assoc();
            $stmt->close();

            // Only check slot availability if date/time changed
            if ($newDate !== $currentRow['booking_date'] || $newTime !== $currentRow['booking_time']) {
                if (!isSlotAvailable($conn, $newDate, $newTime)) {
                    redirectWithMessage("New time slot already occupied. Please choose another.", "error");
                }
            }

            $stmt = $conn->prepare("UPDATE bookings SET booking_date=?, booking_time=? WHERE id=?");
            $stmt->bind_param("ssi", $newDate, $newTime, $id);
            $stmt->execute();
            $stmt->close();
            redirectWithMessage("Booking updated successfully");

        } elseif ($action === 'delete') {
            // Delete associated add-ons first
            $stmt = $conn->prepare("DELETE FROM booking_addons WHERE booking_id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            // Delete the booking
            $stmt = $conn->prepare("DELETE FROM bookings WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            redirectWithMessage("Booking deleted successfully");

        } elseif ($action === 'no-show') {
            updateStatus($conn, $id, 'no-show');
            redirectWithMessage("Booking marked as no-show");

        } elseif ($action === 'rebook_customer') {
            $targetCustomerId = intval($_POST['customer_id']);
            $stmt = $conn->prepare("SELECT service, booking_date, booking_time FROM bookings WHERE id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                // Conflict check via helper
                if (!isSlotAvailable($conn, $row['booking_date'], $row['booking_time'])) {
                    redirectWithMessage("Slot already occupied. Please choose another time.", "error");
                }

                // Insert new booking
                $stmt2 = $conn->prepare("INSERT INTO bookings (customer_id, customer_name, service, booking_date, booking_time, status) 
                                         VALUES (?, ?, ?, ?, ?, 'pending')");
                $stmt2->bind_param("issss", $targetCustomerId, $customerName, $row['service'], $row['booking_date'], $row['booking_time']);
                $stmt2->execute();
                $stmt2->close();
                redirectWithMessage("Rebooked for customer successfully");
            }
            $stmt->close();
        } else {
            redirectWithMessage("Invalid admin action", "error");
        }
    }

    // --- Customer actions ---
    else {
        if ($action === 'cancel') {
            // Check 24-hour grace period
            $stmt = $conn->prepare("SELECT booking_date, booking_time FROM bookings WHERE id=? AND customer_id=?");
            $stmt->bind_param("ii", $id, $user_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $booking = $res->fetch_assoc();
            $stmt->close();

            if (!$booking) {
                redirectWithMessage("Booking not found", "error");
            }

            $bookingDateTime = strtotime($booking['booking_date'] . ' ' . $booking['booking_time']);
            $hoursUntilBooking = ($bookingDateTime - time()) / 3600;

            if ($hoursUntilBooking < 24) {
                redirectWithMessage("You can only cancel bookings at least 24 hours in advance", "error");
            }

            updateStatus($conn, $id, 'cancelled');
            redirectWithMessage("Booking cancelled");

        } elseif ($action === 'reschedule') {
            // Check 24-hour grace period
            $stmt = $conn->prepare("SELECT booking_date, booking_time FROM bookings WHERE id=? AND customer_id=?");
            $stmt->bind_param("ii", $id, $user_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $booking = $res->fetch_assoc();
            $stmt->close();

            if (!$booking) {
                redirectWithMessage("Booking not found", "error");
            }

            $bookingDateTime = strtotime($booking['booking_date'] . ' ' . $booking['booking_time']);
            $hoursUntilBooking = ($bookingDateTime - time()) / 3600;

            if ($hoursUntilBooking < 24) {
                redirectWithMessage("You can only reschedule bookings at least 24 hours in advance", "error");
            }

            $newDate = $_POST['booking_date'] ?? '';
            $newTime = $_POST['booking_time'] ?? '';

            // strict validation
            if (!$newDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
                redirectWithMessage("Invalid date format", "error");
            }
            $validSlots = allowedSlots(); // from slots.php
            if (!$newTime || !array_key_exists($newTime, $validSlots)) {
                redirectWithMessage("Invalid time slot", "error");
            }

            // Conflict check via helper
            if (!isSlotAvailable($conn, $newDate, $newTime)) {
                redirectWithMessage("Slot already occupied. Please choose another time.", "error");
            }

            $stmt = $conn->prepare("UPDATE bookings SET booking_date=?, booking_time=? WHERE id=? AND customer_id=?");
            $stmt->bind_param("ssii", $newDate, $newTime, $id, $user_id);
            $stmt->execute();
            $stmt->close();
            redirectWithMessage("Booking rescheduled");

        } elseif ($action === 'book_again') {
            $stmt = $conn->prepare("SELECT service, booking_date, booking_time FROM bookings WHERE id=? AND customer_id=?");
            $stmt->bind_param("ii", $id, $user_id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                // Conflict check via helper
                if (!isSlotAvailable($conn, $row['booking_date'], $row['booking_time'])) {
                    redirectWithMessage("Slot already occupied. Please choose another time.", "error");
                }

                // Insert new booking
                $stmt2 = $conn->prepare("INSERT INTO bookings (customer_id, customer_name, service, booking_date, booking_time, status) 
                                         VALUES (?, ?, ?, ?, ?, 'pending')");
                $stmt2->bind_param("issss", $user_id, $customerName, $row['service'], $row['booking_date'], $row['booking_time']);
                $stmt2->execute();
                $stmt2->close();
                redirectWithMessage("Booking repeated successfully");
            }
            $stmt->close();
        } else {
            redirectWithMessage("Invalid customer action", "error");
        }
    }
}
?>