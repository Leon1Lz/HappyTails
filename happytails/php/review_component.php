<?php
/**
 * Review component for bookings
 * Usage: include 'review_component.php'; displayReviewForm($conn, $booking_id);
 */

function displayReviewForm($conn, $booking_id, $customer_id) {
    // Check if review exists
    $stmt = $conn->prepare("SELECT rating, comment FROM reviews WHERE booking_id=?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $review = $result->fetch_assoc();
    $stmt->close();

    $hasReview = !empty($review);
    ?>
    <div class="mt-4 pt-4 border-t border-gray-100">
        <h6 class="text-gray-800 font-bold mb-3 flex items-center">
            <span class="mr-2">⭐</span> Rate this Service
        </h6>
        
        <form method="POST" action="submit_review.php" class="max-w-lg">
            <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Rating</label>
                <div class="flex gap-4">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <div class="relative">
                            <input type="radio" class="peer sr-only" name="rating" id="rating_<?= $booking_id ?>_<?= $i ?>" value="<?= $i ?>"
                                   <?= ($hasReview && $review['rating'] == $i) ? 'checked' : '' ?> required>
                            <label class="flex items-center justify-center w-10 h-10 rounded-full border border-yellow-400 text-yellow-500 cursor-pointer hover:bg-yellow-50 peer-checked:bg-yellow-400 peer-checked:text-white transition-all font-bold" for="rating_<?= $booking_id ?>_<?= $i ?>">
                                <?= $i ?>
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Comment (Optional)</label>
                <textarea class="w-full rounded-lg border-gray-200 focus:border-pink-500 focus:ring-pink-500 shadow-sm" name="comment" rows="3" placeholder="Share your experience..."><?= $hasReview ? htmlspecialchars($review['comment']) : '' ?></textarea>
            </div>

            <button type="submit" class="bg-pink-500 hover:bg-pink-600 text-white font-bold py-2 px-4 rounded-lg shadow-md transition-colors text-sm flex items-center">
                <?= $hasReview ? '<i class="fas fa-edit mr-2"></i> Update Review' : '<i class="fas fa-plus mr-2"></i> Submit Review' ?>
            </button>
        </form>
    </div>
    <?php
}

function getServiceRating($conn, $service_name) {
    $stmt = $conn->prepare("
        SELECT 
            AVG(r.rating) as avg_rating,
            COUNT(r.id) as review_count
        FROM reviews r
        JOIN bookings b ON r.booking_id = b.id
        WHERE b.service = ?
    ");
    $stmt->bind_param("s", $service_name);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    
    return [
        'avg_rating' => $stats['avg_rating'] ? round($stats['avg_rating'], 1) : 0,
        'review_count' => $stats['review_count'] ?? 0
    ];
}

function displayServiceRating($service_name, $stats) {
    if ($stats['review_count'] == 0) return '';
    
    $stars = str_repeat('⭐', (int)$stats['avg_rating']) . 
             ($stats['avg_rating'] - (int)$stats['avg_rating'] >= 0.5 ? '✨' : '');
    
    return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800" title="' . $stats['avg_rating'] . '/5 (' . $stats['review_count'] . ' reviews)">
        ' . $stars . ' ' . $stats['avg_rating'] . ' (' . $stats['review_count'] . ')
    </span>';
}
?>
