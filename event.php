<?php
// Page 3 - Event details
require_once 'includes/model.php';

$event = getEvent((int) ($_GET['id'] ?? 0));
if (!$event || ($event['status'] !== 'published' && !isAdmin())) {
    $_SESSION['flash'] = 'That event does not exist.';
    header('Location: events.php');
    exit;
}

$venue = getVenue($event['venue_id']);
$left = seatsRemaining($event['event_id']);
$isPast = $event['event_date'] < date('Y-m-d');
$mapQuery = urlencode($venue['name'] . ', ' . $venue['address'] . ', ' . $venue['city'] . ', BC');

$pageTitle = $event['title'];
require 'includes/header.php';
?>

<nav class="small mb-3"><a href="events.php">&larr; Back to events</a></nav>

<div class="row">
    <div class="col-lg-7 mb-4">
        <?php if (!empty($event['poster'])): ?>
            <img src="<?= BASE_URL ?>uploads/<?= e($event['poster']) ?>" class="poster-img mb-3" style="height:260px" alt="<?= e($event['title']) ?> poster">
        <?php else: ?>
            <div class="poster mb-3" style="height:220px"><?= e($event['category']) ?></div>
        <?php endif; ?>
        <h1 class="h3"><?= e($event['title']) ?></h1>
        <p class="text-muted"><?= formatDate($event['event_date'], $event['event_time']) ?></p>
        <p><?= e($event['description']) ?></p>

        <h2 class="h5 mt-4"><i class="bi bi-geo-alt-fill me-2"></i>Venue</h2>
        <p class="mb-2"><?= e($venue['name']) ?><br><?= e($venue['address']) ?>, <?= e($venue['city']) ?></p>

        <!-- Google Maps embedded with an iframe (no API key needed for this simple embed) -->
        <iframe src="https://maps.google.com/maps?q=<?= $mapQuery ?>&output=embed"
                width="100%" height="250" style="border:1px solid #e5e7ee;border-radius:14px" loading="lazy"
                title="Map of <?= e($venue['name']) ?>"></iframe>
    </div>

    <div class="col-lg-5">
        <div class="card sticky-card">
            <div class="card-body">
                <h2 class="h5"><i class="bi bi-ticket-perforated me-2"></i>Tickets</h2>
                <table class="table table-sm">
                    <tr>
                        <td>Premium (rows A - B)</td>
                        <td class="text-end"><?= money($event['premium_price']) ?></td>
                    </tr>
                    <tr>
                        <td>Standard (rows C - <?= chr(64 + $event['seat_rows']) ?>)</td>
                        <td class="text-end"><?= $event['standard_price'] > 0 ? money($event['standard_price']) : 'Free' ?></td>
                    </tr>
                </table>

                <p><strong><?= $left ?></strong> of <?= $event['seat_rows'] * $event['seats_per_row'] ?> seats left</p>

                <?php if ($isPast): ?>
                    <div class="alert alert-secondary mb-0">This event has already happened.</div>
                <?php elseif ($left === 0): ?>
                    <div class="alert alert-secondary mb-0">Sold out.</div>
                <?php else: ?>
                    <a href="seats.php?event_id=<?= $event['event_id'] ?>" class="btn btn-dark w-100">Choose seats</a>
                    <?php if (!isLoggedIn()): ?>
                        <p class="small text-muted mt-2 mb-0">You can look at the seat map now, but you need to <a href="login.php">log in</a> to hold seats.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
