<?php
// Page 12 - User profile (edit details + change password)
require_once 'includes/model.php';
requireLogin();

$user = getUserById($_SESSION['user']['user_id']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'details') {
        $name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!preg_match("/^[A-Za-z][A-Za-z .'-]{1,49}$/", $name)) $errors[] = 'Please enter your full name.';
        if ($phone !== '' && !preg_match('/^\d{3}-?\d{3}-?\d{4}$/', $phone)) $errors[] = 'Phone number must be 10 digits.';

        if (!$errors) {
            updateUser($user['user_id'], ['full_name' => $name, 'phone' => $phone]);
            $_SESSION['user']['full_name'] = $name; // so the navbar shows the new name
            $_SESSION['flash'] = 'Profile updated.';
            header('Location: profile.php');
            exit;
        }
    }

    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        // Ask for the old password first, in case someone else is using an unlocked computer
        if (!password_verify($current, $user['password_hash'])) $errors[] = 'Your current password is wrong.';
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $new)) {
            $errors[] = 'New password needs 8+ characters with upper case, lower case, a number and a symbol.';
        }
        if ($new !== $confirm) $errors[] = 'New passwords do not match.';

        if (!$errors) {
            updateUser($user['user_id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
            $_SESSION['flash'] = 'Password changed.';
            header('Location: profile.php');
            exit;
        }
    }
}

$bookingCount = count(getBookingsForUser($user['user_id']));

$pageTitle = 'My profile';
require 'includes/header.php';
?>

<h1 class="h3 mb-3">My profile</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <!-- First letter of the name as a simple avatar -->
                <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center mb-2"
                     style="width:72px;height:72px;font-size:28px"><?= e(strtoupper($user['full_name'][0])) ?></div>
                <h2 class="h5 mb-0"><?= e($user['full_name']) ?></h2>
                <p class="text-muted small"><?= e($user['email']) ?></p>
                <p class="small mb-1">Account type: <strong><?= e(ucfirst($user['role'])) ?></strong></p>
                <p class="small mb-1">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
                <p class="small mb-0"><a href="my-bookings.php"><?= $bookingCount ?> booking(s)</a></p>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h5">Personal details</h2>
                <form method="POST" class="validate" novalidate>
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="details">
                    <div class="mb-3">
                        <label class="form-label" for="full_name">Full name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" data-rule="name" required value="<?= e($user['full_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" id="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                        <div class="form-text">Email is used to log in and can't be changed here.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" class="form-control" data-rule="phone" value="<?= e($user['phone']) ?>">
                    </div>
                    <button class="btn btn-dark">Save changes</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h5">Change password</h2>
                <form method="POST" class="validate" novalidate>
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="password">
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">New password</label>
                        <input type="password" id="password" name="password" class="form-control" data-rule="password" required autocomplete="new-password">
                        <div id="strength" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm_password">Confirm new password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" data-match="#password" required autocomplete="new-password">
                    </div>
                    <button class="btn btn-outline-dark">Change password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
