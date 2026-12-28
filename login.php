<?php
session_start();
require_once __DIR__ . '/config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT user_id, full_name, email, password_hash, role, email_verified, account_status
             FROM users
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['account_status'] !== 'active') {
            $error = 'Your account status is "' . $user['account_status'] . '". Please wait for administrator approval.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']        = $user['user_id'];
            $_SESSION['full_name']      = $user['full_name'];
            $_SESSION['role']           = $user['role'];
            $_SESSION['account_status'] = $user['account_status'];

            if ($user['role'] === 'admin') {
                header('Location: admin_dashboard.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - WKU Lost &amp; Found</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f6f8; color: #222; line-height: 1.5; }
        header { background: #0b4f2b; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header .brand { font-size: 1.1rem; font-weight: bold; }
        nav a { color: #fff; text-decoration: none; margin-left: 16px; font-size: 0.95rem; }
        nav a:hover { text-decoration: underline; }
        .container { max-width: 420px; margin: 44px auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        h1 { font-size: 1.4rem; color: #0b4f2b; margin-bottom: 6px; }
        p.sub { color: #555; font-size: 0.9rem; margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 0.9rem; }
        input { width: 100%; padding: 10px; margin-bottom: 14px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.95rem; }
        button { width: 100%; padding: 11px; background: #0b4f2b; color: #fff; border: none; border-radius: 4px; font-size: 1rem; font-weight: bold; cursor: pointer; }
        button:hover { background: #146c3e; }
        .error { background: #fde8e8; color: #9b1c1c; border: 1px solid #f8b4b4; padding: 10px 12px; border-radius: 4px; margin-bottom: 14px; font-size: 0.9rem; }
        .register-link { text-align: center; margin-top: 14px; font-size: 0.9rem; }
        .register-link a { color: #0b4f2b; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<header>
    <div class="brand">WKU Lost &amp; Found</div>
    <nav>
        <a href="index.php">Home</a>
        <a href="search.php">Search Items</a>
        <a href="register.php">Register</a>
        <a href="login.php">Login</a>
    </nav>
</header>

<div class="container">
    <h1>Login</h1>
    <p class="sub">Every Lost Item Deserves To Be Found!!.</p>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label for="email">Official WKU Email</label>
        <input type="email" id="email" name="email" placeholder="e.g. name@wku.edu.et" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Login</button>
    </form>

    <div class="register-link">
        Don't have an account? <a href="register.php">Register here</a>
    </div>
</div>

</body>
</html>