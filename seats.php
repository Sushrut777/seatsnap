<?php
// Page 4 - Seat selection
// The map itself is drawn by js/seatmap.js using data from api/seats.php
require_once 'includes/model.php';

$event = getEvent((int) ($_GET['event_id'] ?? 0));
if (!$event || $event['event_date'] < date('Y-m-d') || $event['status'] !== 'published') {
    $_SESSION['flash'] = 'Seats are not available for that event.';
    header('Location: events.php');
    exit;
}

$venue = getVenue($event['venue_id']);
$pageTitle = 'Choose seats';
$extraScript = 'seatmap.js';
require 'includes/header.php';
?>

<nav class="small mb-3"><a href="event.php?id=<?= $event['event_id'] ?>">&larr; Back to event</a></nav>

<h1 class="h3 mb-1"><?= e($event['title']) ?></h1>
<p class="text-muted"><?= formatDate($event['event_date'], $event['event_time']) ?> &middot; <?= e($venue['name']) ?></p>

<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="stage">STAGE</div>

                <div id="seatMap" class="seat-map" data-event-id="<?= $event['event_id'] ?>">
                    <p class="text-center text-muted">Loading seats...</p>
                </div>

                <div class="legend small mt-3 text-center">
                    <span class="me-3"><span class="seat available"></span>Available</span>
                    <span class="me-3"><span class="seat selected"></span>Your pick</span>
                    <span class="me-3"><span class="seat held"></span>On hold</span>
                    <span class="me-3"><span class="seat sold"></span>Sold</span>
                </div>
                <p class="small text-muted text-center mt-2 mb-0">Rows A and B are premium. The map updates on its own every 10 seconds.</p>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Your seats</h2>
                <ul id="selectedList" class="list-group list-group-flush mb-3"></ul>
                <div class="d-flex justify-content-between fw-bold mb-3">
                    <span>Total</span>
                    <span id="totalPrice">$0.00</span>
                </div>

                <input type="hidden" id="csrf" value="<?= csrfToken() ?>">
                <button id="holdBtn" class="btn btn-dark w-100" disabled>Hold seats &amp; checkout</button>
                <p class="small text-muted mt-2 mb-0">Max <?= MAX_SEATS ?> seats. Once held, you have <?= HOLD_MINUTES ?> minutes to pay.</p>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
