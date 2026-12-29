<?php
// login.php — Page 3: administrator login (establishes a PHP session)
session_start();   // must run before any output

// Already logged in? Skip the form.
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $admin = getenv('PANTRY_ADMIN_USER');
    $secret = getenv('PANTRY_ADMIN_PASSWORD');
    if ($admin && $secret && $username === $admin && is_string($password)
        && hash_equals($secret, $password)) {
        // Prevent session fixation: issue a fresh session ID on login
        session_regenerate_id(true);
        // Login OK: store a flag in the server-side session.
        // Only the session ID goes to the browser (as a cookie).
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username']  = $username;
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Invalid username or password. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Community Food Pantry</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- Dark green slim header, matching the Figma login design -->
<nav class="topnav green">
    <span class="logo">🥫 Community Food Pantry</span>
</nav>

<main class="form-wrap">
    <div class="card form-card login-card">
        <h1>🔒 Administrator Login</h1>

        <?php if ($error): ?>
            <p class="msg error">✖ <?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post" action="login.php">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required
                   placeholder="Username" autocomplete="username">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required
                   autocomplete="current-password">

            <button type="submit" class="btn btn-block">Login</button>
        </form>

        <p class="muted center"><a href="index.php">← Back to Food Items</a></p>
    </div>
</main>

<footer>© 2026 Community Food Pantry — Non-profit demo</footer>

</body>
</html>
