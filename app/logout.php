<?php
// logout.php — end the authenticated session
session_start();

// 1) Clear all session variables
$_SESSION = [];

// 2) Delete the session cookie from the browser
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// 3) Destroy the session data on the server
session_destroy();

header('Location: login.php');
exit;
