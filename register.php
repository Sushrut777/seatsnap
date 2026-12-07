<?php
// Page 9 - Register
require_once 'includes/model.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $name     = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Server side checks (same regex as main.js)
    if (!preg_match("/^[A-Za-z][A-Za-z .'-]{1,49}$/", $name)) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if ($phone !== '' && !preg_match('/^\d{3}-?\d{3}-?\d{4}$/', $phone)) $errors[] = 'Phone number must be 10 digits.';
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
        $errors[] = 'Password needs 8+ characters with upper case, lower case, a number and a symbol.';
    }
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (empty($_POST['terms'])) $errors[] = 'Please accept the terms.';

    // Email must be unique (UNIQUE key on users.email in the database)
    if (!$errors && getUserByEmail($email)) $errors[] = 'An account with that email already exists.';

    if (!$errors) {
        // createUser() returns false if the UNIQUE email key says someone just took it
        if (createUser($name, $email, $phone, $password) === false) {
            $errors[] = 'An account with that email already exists.';
        } else {
            $_SESSION['flash'] = 'Account created! You can log in now.';
            header('Location: login.php');
            exit;
        }
    }
}

$pageTitle = 'Sign up';
require 'includes/header.php';
?>

<div class="form-box" style="max-width:480px">
    <div class="card">
        <div class="card-body p-4">
            <div class="auth-icon"><i class="bi bi-person-plus-fill"></i></div>
            <h1 class="h4 mb-3 text-center">Create an account</h1>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="validate" novalidate>
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

                <div class="mb-3">
                    <label class="form-label" for="full_name">Full name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" data-rule="name" required value="<?= e($_POST['full_name'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" data-rule="email" required value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Phone <span class="text-muted small">(optional)</span></label>
                    <input type="tel" id="phone" name="phone" class="form-control" data-rule="phone" placeholder="250-555-0100" value="<?= e($_POST['phone'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" data-rule="password" required autocomplete="new-password">
                    <div id="strength" class="form-text"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="confirm_password">Confirm password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" data-match="#password" required autocomplete="new-password">
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="terms" id="terms" required>
                    <label class="form-check-label" for="terms">I agree to the terms and the refund policy</label>
                </div>
                <button class="btn btn-dark w-100">Sign up</button>
            </form>

            <p class="text-center small mt-3 mb-0">Already have an account? <a href="login.php">Log in</a></p>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
