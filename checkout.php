<?php
// Page 5 - Checkout (simulated payment)
require_once 'includes/model.php';
requireLogin();

$userId = $_SESSION['user']['user_id'];
$hold = getMyHold($userId); // read from the seats table
if (!$hold) {
    $_SESSION['flash'] = 'Your seat hold has expired or you have not picked any seats yet.';
    header('Location: events.php');
    exit;
}

$event = getEvent($hold['event_id']);
$venue = getVenue($event['venue_id']);
$heldSeats = array_map('getSeat', $hold['seat_ids']);
$total = 0;
foreach ($heldSeats as $s) {
    $total += $s['price'];
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    // "Release seats" button
    if (($_POST['action'] ?? '') === 'release') {
        $eventId = $hold['event_id'];
        releaseHold($userId);
        $_SESSION['flash'] = 'Your seats were released.';
        header('Location: seats.php?event_id=' . $eventId);
        exit;
    }

    // Same regex rules as main.js, checked again on the server
    $cardName = trim($_POST['card_name'] ?? '');
    $cardNum  = str_replace(' ', '', $_POST['card_number'] ?? '');
    $expiry   = $_POST['expiry'] ?? '';
    $cvv      = $_POST['cvv'] ?? '';

    if (!preg_match("/^[A-Za-z][A-Za-z .'-]{1,49}$/", $cardName)) $errors[] = 'Enter the name on the card.';
    if (!preg_match('/^\d{16}$/', $cardNum)) $errors[] = 'Card number must be 16 digits.';
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $m)) {
        $errors[] = 'Expiry must be MM/YY.';
    } elseif (mktime(0, 0, 0, $m[1] + 1, 1, 2000 + $m[2]) < time()) {
        $errors[] = 'This card has expired.';
    }
    if (!preg_match('/^\d{3}$/', $cvv)) $errors[] = 'CVV must be 3 digits.';

    if (empty($errors)) {
        // One transaction: bookings + booking_items + payments + seats set to 'sold'.
        // If any step fails everything is rolled back (see createBooking in includes/model.php).
        try {
            $ref = createBooking($userId, $event['event_id'], $hold['seat_ids'], substr($cardNum, -4));
            header('Location: confirmation.php?ref=' . $ref);
            exit;
        } catch (SeatException $e) {
            $_SESSION['flash'] = $e->getMessage();
            header('Location: seats.php?event_id=' . $event['event_id']);
            exit;
        } catch (PDOException $e) {
            $errors[] = 'The payment could not be completed. Nothing was charged, please try again.';
        }
    }
}

$pageTitle = 'Checkout';
require 'includes/header.php';
?>

<h1 class="h3 mb-3">Checkout</h1>

<div class="alert alert-light border d-flex justify-content-between align-items-center">
    <span>Your seats are held for</span>
    <span id="holdTimer" class="timer" data-seconds="<?= $hold['expires'] - time() ?>">--:--</span>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-5 order-lg-2 mb-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5"><?= e($event['title']) ?></h2>
                <p class="small text-muted"><?= formatDate($event['event_date'], $event['event_time']) ?><br><?= e($venue['name']) ?></p>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($heldSeats as $s): ?>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span>Seat <?= seatLabel($s) ?> <span class="text-muted small"><?= $s['row_label'] <= 'B' ? '(premium)' : '' ?></span></span>
                            <span><?= money($s['price']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex justify-content-between fw-bold">
                    <span>Total</span><span><?= money($total) ?></span>
                </div>

                <form method="POST" class="mt-3">
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="release">
                    <button class="btn btn-link btn-sm p-0 text-muted">Release these seats</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7 order-lg-1">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Payment</h2>
                <p class="small text-muted">This is a simulated payment. No real card is charged. Try 4242 4242 4242 4242.</p>

                <form method="POST" class="validate" novalidate>
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

                    <div class="mb-3">
                        <label class="form-label" for="card_name">Name on card</label>
                        <input type="text" id="card_name" name="card_name" class="form-control" data-rule="name" required
                               value="<?= e($_POST['card_name'] ?? $_SESSION['user']['full_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="card_number">Card number</label>
                        <input type="text" id="card_number" name="card_number" class="form-control" data-rule="card" required
                               inputmode="numeric" maxlength="19" placeholder="1234 5678 9012 3456" autocomplete="cc-number">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label" for="expiry">Expiry</label>
                            <input type="text" id="expiry" name="expiry" class="form-control" data-rule="expiry" required placeholder="MM/YY" maxlength="5">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label" for="cvv">CVV</label>
                            <input type="password" id="cvv" name="cvv" class="form-control" data-rule="cvv" required maxlength="3" inputmode="numeric">
                        </div>
                    </div>
                    <button class="btn btn-dark w-100">Pay <?= money($total) ?></button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php $extraScript = 'checkout.js'; require 'includes/footer.php'; ?>
