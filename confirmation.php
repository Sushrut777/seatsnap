<?php
// Page 6 - Booking confirmation
require_once 'includes/model.php';
requireLogin();

$booking = getBookingByRef($_GET['ref'] ?? '');

// Users can only see their own bookings (admins can see all)
if (!$booking || ($booking['user_id'] != $_SESSION['user']['user_id'] && !isAdmin())) {
    $_SESSION['flash'] = 'Booking not found.';
    header('Location: my-bookings.php');
    exit;
}

$event = getEvent($booking['event_id']);
$venue = getVenue($event['venue_id']);
$bookedSeats = getBookingSeats($booking['booking_id']);

$pageTitle = 'Booking ' . $booking['booking_ref'];
require 'includes/header.php';
?>

<div class="form-box" style="max-width:560px">
    <div class="card">
        <div class="card-body p-4">
            <?php if ($booking['status'] === 'confirmed'): ?>
                <div class="success-icon"><i class="bi bi-check-lg"></i></div>
                <h1 class="h4 text-center">You're all set!</h1>
                <p class="text-muted text-center">Show this booking reference at the door.</p>
            <?php else: ?>
                <h1 class="h4">Booking cancelled</h1>
                <p class="text-muted">These seats were given back.</p>
            <?php endif; ?>

            <div class="ref-box text-center py-3 my-3">
                <div class="small text-muted">Booking reference</div>
                <div class="h3 mb-0 font-monospace"><?= e($booking['booking_ref']) ?></div>
            </div>

            <table class="table table-sm">
                <tr><th>Event</th><td><?= e($event['title']) ?></td></tr>
                <tr><th>When</th><td><?= formatDate($event['event_date'], $event['event_time']) ?></td></tr>
                <tr><th>Where</th><td><?= e($venue['name']) ?>, <?= e($venue['address']) ?></td></tr>
                <tr><th>Seats</th><td><?= e(implode(', ', array_map('seatLabel', $bookedSeats))) ?></td></tr>
                <tr><th>Total</th><td><?= money($booking['total_amount']) ?></td></tr>
                <tr><th>Payment</th><td><?= e(ucfirst($booking['payment_method'] ?? 'card')) ?> ending <?= e($booking['card_last4']) ?> &middot; <?= e($booking['payment_status']) ?></td></tr>
                <tr><th>Booked on</th><td><?= date('M j, Y g:i A', strtotime($booking['created_at'])) ?></td></tr>
            </table>

            <div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-outline-dark">Print tickets</button>
                <a href="my-bookings.php" class="btn btn-dark">My bookings</a>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
