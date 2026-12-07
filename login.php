<?php
// Page 8 - Login
require_once 'includes/model.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
// "Remember me" cookie only keeps the email, never the password
$email = $_COOKIE['remember_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $user = getUserByEmail($email);

    // Same message for wrong email or wrong password, so nobody can guess which emails exist
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Wrong email or password.';
    } elseif ($user['status'] === 'blocked') {
        $error = 'This account has been blocked. Please contact support.';
    } else {
        session_regenerate_id(true); // new session id after login (stops session fixation)
        unset($user['password_hash']);
        $_SESSION['user'] = $user;

        if (!empty($_POST['remember'])) {
            setcookie('remember_email', $email, time() + REMEMBER_DAYS * 24 * 3600, BASE_URL, '', !empty($_SERVER['HTTPS']), true);
        } else {
            setcookie('remember_email', '', time() - 3600, BASE_URL);
        }

        // Go back to the page they came from (only our own pages)
        $next = $_POST['next'] ?? '';
        if ($next !== '' && strpos($next, BASE_URL) === 0) {
            header('Location: ' . $next);
        } else {
            header('Location: ' . ($user['role'] === 'admin' ? 'admin/index.php' : 'index.php'));
        }
        exit;
    }
}

$pageTitle = 'Log in';
require 'includes/header.php';
?>

<div class="form-box">
    <div class="card">
        <div class="card-body p-4">
            <div class="auth-icon"><i class="bi bi-box-arrow-in-right"></i></div>
            <h1 class="h4 mb-3 text-center">Log in</h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="validate" novalidate>
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <input type="hidden" name="next" value="<?= e($_GET['next'] ?? $_POST['next'] ?? '') ?>">

                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" data-rule="email" required
                           value="<?= e($email) ?>" autocomplete="email">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="loginPassword" name="password" class="form-control" required autocomplete="current-password">
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" <?= $email ? 'checked' : '' ?>>
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <a href="forgot-password.php" class="small">Forgot password?</a>
                </div>
                <button class="btn btn-dark w-100">Log in</button>
            </form>

            <p class="text-center small mt-3 mb-0">New here? <a href="register.php">Create an account</a></p>
        </div>
    </div>

    
</div>

<?php require 'includes/footer.php'; ?>
