<?php
// Page 1 - Home
$pageTitle = 'Home';
require 'includes/header.php';

$upcoming = array_slice(searchEvents(), 0, 3);
?>

<section class="hero mb-5">
    <span class="hero-badge"><i class="bi bi-lightning-charge-fill"></i> Seats held for <?= HOLD_MINUTES ?> minutes while you pay</span>
    <h1 class="fw-bold">Pick your seat.<br><span class="grad-text">Skip the stress.</span></h1>
    <p class="lead text-muted">Concerts, games and campus events in Kamloops. Choose the exact seat you want and we hold it while you pay.</p>

    <!-- Quick search sends the user to events.php with ?search= -->
    <form action="events.php" method="GET" class="hero-search">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control" placeholder="Search concerts, games, shows...">
        <button class="btn btn-dark">Search</button>
    </form>
    <div class="hero-chips">
        <?php foreach ($categories as $c): ?>
            <a href="events.php?category=<?= urlencode($c) ?>" class="chip"><?= e($c) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0 section-title">Coming up next</h2>
    <a href="events.php">See all events &rarr;</a>
</div>

<div class="row">
    <?php foreach ($upcoming as $ev) include 'includes/event_card.php'; ?>
</div>

<h2 class="h4 mt-5 mb-3 section-title">How it works</h2>
<div class="row text-center">
    <div class="col-md-4 mb-3">
        <div class="stat-box h-100">
            <div class="number"><i class="bi bi-search"></i></div><div class="step-no">Step 1</div>
            <p class="mb-0">Find an event and open the seat map.</p>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="stat-box h-100">
            <div class="number"><i class="bi bi-grid-3x3-gap-fill"></i></div><div class="step-no">Step 2</div>
            <p class="mb-0">Pick your seats. Nobody else can take them for <?= HOLD_MINUTES ?> minutes.</p>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="stat-box h-100">
            <div class="number"><i class="bi bi-credit-card-2-front-fill"></i></div><div class="step-no">Step 3</div>
            <p class="mb-0">Pay and get your booking reference right away.</p>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
