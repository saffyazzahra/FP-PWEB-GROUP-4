<?php
require_once __DIR__ . '/auth.php';

// send authenticated users straight to the items listing page
if (is_logged_in()) {
    header('Location: items.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Lost &amp; Found</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f4f6f9;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #1f2937;
        }
        .card {
            background: #fff;
            max-width: 460px;
            width: 100%;
            padding: 32px;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0,0,0,.07);
            text-align: center;
        }
        h1 { margin: 0 0 10px; font-size: 24px; }
        p { margin: 0 0 24px; color: #4b5563; font-size: 15px; line-height: 1.5; }
        .actions { display: flex; flex-direction: column; gap: 10px; }
        .btn {
            display: block;
            padding: 11px 16px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 500;
            font-size: 15px;
        }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary { background: #eef2ff; color: #1e40af; }
        .btn-secondary:hover { background: #e0e7ff; }
        .btn-ghost { border: 1px solid #d1d5db; color: #374151; }
        .btn-ghost:hover { background: #f9fafb; }
    </style>
</head>
<body>
<div class="card">
    <h1>Campus Lost &amp; Found</h1>
    <p>Report lost belongings, post found items on campus, and verify ownership claims securely.</p>
    <div class="actions">
        <a href="items.php" class="btn btn-primary">Browse Lost &amp; Found Items</a>
        <a href="login.php" class="btn btn-secondary">Sign In</a>
        <a href="register.php" class="btn btn-ghost">Create Account</a>
    </div>
</div>
</body>
</html>