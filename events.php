<?php
// Page 2 - Browse events (search + filter)
$pageTitle = 'Events';
require 'includes/header.php';

// Filters come from the URL (GET) so a filtered list can be bookmarked or shared
$search   = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$date     = $_GET['date'] ?? '';

$list = searchEvents($search, $category, $date);
?>

<div class="page-head"><h1 class="h2 mb-1">Upcoming events</h1><p class="text-muted mb-0">Find something worth leaving the couch for.</p></div>

<form method="GET" class="row g-2 mb-4 filter-bar">
    <div class="col-md-5">
        <input type="text" name="search" class="form-control" placeholder="Event name" value="<?= e($search) ?>">
    </div>
    <div class="col-6 col-md-3">
        <select name="category" class="form-select">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option <?= $category === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-md-2">
        <input type="date" name="date" class="form-control" value="<?= e($date) ?>" title="On or after this date">
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-dark">Filter</button>
    </div>
</form>

<?php if ($search || $category || $date): ?>
    <p class="text-muted"><?= count($list) ?> result(s). <a href="events.php">Clear filters</a></p>
<?php endif; ?>

<div class="row">
    <?php foreach ($list as $ev) include 'includes/event_card.php'; ?>
</div>

<?php if (count($list) === 0): ?>
    <div class="text-center text-muted py-5">No events match your search. Try another name or category.</div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
