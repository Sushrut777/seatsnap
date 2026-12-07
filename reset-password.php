<?php
// Page 11 - Reset password (step 2, opened from the link in the email)
require_once 'includes/model.php';

$token = $_GET['token'] ?? '';

// The link is valid only if this token is in the password_resets table, not used yet and not expired
$reset = $token !== '' ? findValidReset($token) : null;
$valid = $reset !== null;

$errors = [];

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
        $errors[] = 'Password needs 8+ characters with upper case, lower case, a number and a symbol.';
    }
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        updateUser($reset['user_id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        markResetUsed($reset['reset_id']); // a reset link can only be used once
        $_SESSION['flash'] = 'Your password was changed. Please log in with the new one.';
        header('Location: login.php');
        exit;
    }
}

$pageTitle = 'Reset password';
require 'includes/header.php';
?>

<div class="form-box">
    <div class="card">
        <div class="card-body p-4">
            <div class="auth-icon"><i class="bi bi-shield-lock-fill"></i></div>
            <h1 class="h4 mb-3 text-center">Set a new password</h1>

            <?php if (!$valid): ?>
                <div class="alert alert-secondary">This reset link is invalid or has expired.</div>
                <a href="forgot-password.php" class="btn btn-dark w-100">Get a new link</a>
            <?php else: ?>
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="validate" novalidate>
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <div class="mb-3">
                        <label class="form-label" for="password">New password</label>
                        <input type="password" id="password" name="password" class="form-control" data-rule="password" required autocomplete="new-password">
                        <div id="strength" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="confirm_password">Confirm new password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" data-match="#password" required autocomplete="new-password">
                    </div>
                    <button class="btn btn-dark w-100">Save new password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
