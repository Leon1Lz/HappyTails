<?php
// slots.php - Helper functions for time slot management

// Return array of allowed time slots (excluding lunch 12:00-1:00 PM)
// Each slot is 1 hour 30 minutes
function allowedSlots() {
    return [
        '09:00' => '9:00 AM - 10:30 AM',
        '10:30' => '10:30 AM - 12:00 PM',
        '13:00' => '1:00 PM - 2:30 PM',
        '14:30' => '2:30 PM - 4:00 PM',
        '16:00' => '4:00 PM - 5:30 PM',
    ];
}

// Check if a specific time slot is available on a given date
// Returns false if slot is already booked (pending or confirmed)
function isSlotAvailable($conn, $date, $time) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS cnt 
        FROM bookings 
        WHERE booking_date = ? 
          AND booking_time = ? 
          AND status IN ('pending','confirmed')
    ");
    $stmt->bind_param("ss", $date, $time);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    return ($row['cnt'] == 0);
}
?>