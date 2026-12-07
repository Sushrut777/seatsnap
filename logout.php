<?php
// Logs the user out and goes back to the home page (not one of the pages, just an action)
require_once 'includes/model.php';

// Give back any seats the user was still holding
if (isLoggedIn()) {
    releaseHold($_SESSION['user']['user_id']);
}

// Everything is saved in MySQL now, so the whole session can be destroyed
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
}
session_destroy();

// Start a fresh session just to show the "logged out" message
session_start();
session_regenerate_id(true);
$_SESSION['flash'] = 'You have been logged out.';
header('Location: index.php');
exit;
