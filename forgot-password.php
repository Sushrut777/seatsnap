<?php
// Page 10 - Forgot password (step 1 of the password reset)
require_once 'includes/model.php';

$sent = false;
$demoLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $email = trim($_POST['email'] ?? '');
    $user = getUserByEmail($email);

    if ($user) {
        // Random token that only works for 30 minutes. Only a hash of it is saved in
        // the password_resets table (like a password), so a leaked database can't be used to reset accounts.
        $token = createPasswordReset($user['user_id']);

        // A real site would email this link. XAMPP has no mail server, so for the demo we show it on the page.
        $demoLink = 'reset-password.php?token=' . $token;
    }

    // Same message either way so people can't check which emails have accounts
    $sent = true;
}

$pageTitle = 'Forgot password';
require 'includes/header.php';
?>

<div class="form-box">
    <div class="card">
        <div class="card-body p-4">
            <div class="auth-icon"><i class="bi bi-key-fill"></i></div>
            <h1 class="h4 mb-3 text-center">Forgot your password?</h1>

            <?php if ($sent): ?>
                <div class="alert alert-secondary">
                    If that email has an account, we sent a reset link to it. The link works for 30 minutes.
                </div>
                <?php if ($demoLink): ?>
                    <!-- We can't send emails yet, so the link is shown here for testing -->
                    <div class="small border p-2 bg-light">
                        Email not set up yet. Test link:<br>
                        <a href="<?= e($demoLink) ?>">Reset my password</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-muted">Enter the email you signed up with and we'll send you a link to set a new password.</p>
                <form method="POST" class="validate" novalidate>
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" data-rule="email" required>
                    </div>
                    <button class="btn btn-dark w-100">Send reset link</button>
                </form>
            <?php endif; ?>

            <p class="text-center small mt-3 mb-0"><a href="login.php">Back to log in</a></p>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
