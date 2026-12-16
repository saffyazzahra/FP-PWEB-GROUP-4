<?php
require_once __DIR__ . '/auth.php';

// destroy session and expire session cookie only on verified POST logout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Out — Campus Lost &amp; Found</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 2rem; color: #1f2937; }
        .card { max-width: 380px; margin: 3rem auto; background: #fff; padding: 1.75rem; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); text-align: center; }
        h1 { margin-top: 0; font-size: 1.35rem; }
        p { color: #4b5563; font-size: 0.95rem; }
        button { padding: 0.65rem 1.2rem; background: #dc2626; color: #fff; border: 0; border-radius: 6px; font-weight: 600; cursor: pointer; }
        button:hover { background: #b91c1c; }
        a.cancel { display: inline-block; margin-left: 0.75rem; color: #374151; text-decoration: none; font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="card">
    <h1>Log Out</h1>
    <p>Are you sure you want to end your current session?</p>
    <form method="POST" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit">Confirm Log Out</button>
        <a class="cancel" href="items.php">Cancel</a>
    </form>
</div>
</body>
</html>