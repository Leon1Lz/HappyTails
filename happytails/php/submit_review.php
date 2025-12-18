<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: mybookings.php");
    exit();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

$booking_id = intval($_POST['booking_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = htmlspecialchars($_POST['comment'] ?? '');
$customer_id = $_SESSION['user_id'];

// Validate
if ($booking_id <= 0 || $rating < 1 || $rating > 5) {
    header("Location: mybookings.php?msg=Invalid+review+data");
    exit();
}

// Verify booking belongs to customer
$stmt = $conn->prepare("SELECT id FROM bookings WHERE id=? AND customer_id=?");
$stmt->bind_param("ii", $booking_id, $customer_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header("Location: mybookings.php?msg=Booking+not+found");
    exit();
}
$stmt->close();

// Check if review already exists
$stmt = $conn->prepare("SELECT id FROM reviews WHERE booking_id=?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$exists = $result->num_rows > 0;
$stmt->close();

if ($exists) {
    // Update existing review
    $stmt = $conn->prepare("UPDATE reviews SET rating=?, comment=? WHERE booking_id=?");
    $stmt->bind_param("isi", $rating, $comment, $booking_id);
} else {
    // Insert new review
    $stmt = $conn->prepare("INSERT INTO reviews (booking_id, customer_id, rating, comment) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $booking_id, $customer_id, $rating, $comment);
}

if ($stmt->execute()) {
    header("Location: mybookings.php?msg=Review+submitted+successfully");
} else {
    header("Location: mybookings.php?msg=Error+submitting+review");
}

$stmt->close();
$conn->close();
?>
