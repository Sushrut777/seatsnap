<?php
// Page 7 - My bookings (upcoming + past, with cancel)
require_once 'includes/model.php';
requireLogin();

$userId = $_SESSION['user']['user_id'];

// Cancel a booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $id = (int) $_POST['booking_id'];

    // cancelBooking() checks: it's my booking, still confirmed and the event hasn't happened yet.
    // In one transaction: booking -> cancelled, payment -> refunded, seats -> available.
    if (cancelBooking($id, $userId)) {
        $_SESSION['flash'] = 'Booking was cancelled and your seats were released.';
    } else {
        $_SESSION['flash'] = 'That booking can\'t be cancelled.';
    }
    header('Location: my-bookings.php');
    exit;
}

$upcoming = [];
$past = [];
foreach (getBookingsForUser($userId) as $b) {
    $b['event'] = getEvent($b['event_id']);
    if ($b['event']['event_date'] >= date('Y-m-d')) {
        $upcoming[] = $b;
    } else {
        $past[] = $b;
    }
}

$pageTitle = 'My Bookings';
require 'includes/header.php';

// Prints one table of bookings (used for both upcoming and past)
function bookingTable($list, $canCancel)
{
    if (!$list) {
        echo '<p class="text-muted">Nothing here yet.</p>';
        return;
    }
    ?>
    <div class="table-responsive">
        <table class="table bg-white border align-middle">
            <thead>
                <tr><th>Reference</th><th>Event</th><th>Date</th><th>Seats</th><th>Total</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($list as $b): ?>
                <tr>
                    <td class="font-monospace"><?= e($b['booking_ref']) ?></td>
                    <td><?= e($b['event']['title']) ?></td>
                    <td><?= date('M j, Y', strtotime($b['event']['event_date'])) ?></td>
                    <td><?= e(implode(', ', array_map('seatLabel', getBookingSeats($b['booking_id'])))) ?></td>
                    <td><?= money($b['total_amount']) ?></td>
                    <td>
                        <span class="badge <?= $b['status'] === 'confirmed' ? 'text-bg-dark' : 'text-bg-light border' ?>"><?= e($b['status']) ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="confirmation.php?ref=<?= e($b['booking_ref']) ?>" class="btn btn-sm btn-outline-dark">View</a>
                        <?php if ($canCancel && $b['status'] === 'confirmed'): ?>
                            <form method="POST" class="d-inline" data-confirm="Cancel booking <?= e($b['booking_ref']) ?>? Your seats will be given to someone else.">
                                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                                <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                                <button class="btn btn-sm btn-outline-secondary">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>

<h1 class="h3 mb-3">My bookings</h1>

<?php if (getMyHold($userId)): ?>
    <div class="alert alert-light border">
        You have seats on hold. <a href="checkout.php">Finish checkout</a> before the timer runs out.
    </div>
<?php endif; ?>

<h2 class="h5 mt-4">Upcoming</h2>
<?php bookingTable($upcoming, true); ?>

<h2 class="h5 mt-4">Past</h2>
<?php bookingTable($past, false); ?>

<?php require 'includes/footer.php'; ?>
