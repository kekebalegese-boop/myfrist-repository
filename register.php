<?php
require_once __DIR__ . '/config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $role      = $_POST['role'] ?? 'student';
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $email === '' || $password === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($role, ['student', 'staff'], true)) {
        $error = 'Invalid role selected.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if the email is already registered
        $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'This email address is already registered.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, password_hash, role, email_verified, account_status)
                 VALUES (?, ?, ?, ?, 0, 'pending')"
            );
            $stmt->execute([$full_name, $email, $password_hash, $role]);

            $success = 'Registration successful! Your account is currently pending administrator approval.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - WKU Lost &amp; Found</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f6f8; color: #222; line-height: 1.5; }
        header { background: #0b4f2b; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header .brand { font-size: 1.1rem; font-weight: bold; }
        nav a { color: #fff; text-decoration: none; margin-left: 16px; font-size: 0.95rem; }
        nav a:hover { text-decoration: underline; }
        .container { max-width: 460px; margin: 40px auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        h1 { font-size: 1.4rem; color: #0b4f2b; margin-bottom: 6px; }
        p.sub { color: #555; font-size: 0.9rem; margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 0.9rem; }
        input, select { width: 100%; padding: 10px; margin-bottom: 14px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.95rem; }
        button { width: 100%; padding: 11px; background: #0b4f2b; color: #fff; border: none; border-radius: 4px; font-size: 1rem; font-weight: bold; cursor: pointer; }
        button:hover { background: #146c3e; }
        .msg { padding: 10px 12px; border-radius: 4px; margin-bottom: 14px; font-size: 0.9rem; }
        .error { background: #fde8e8; color: #9b1c1c; border: 1px solid #f8b4b4; }
        .success { background: #def7ec; color: #03543f; border: 1px solid #84e1bc; }
        .login-link { text-align: center; margin-top: 14px; font-size: 0.9rem; }
        .login-link a { color: #0b4f2b; text-decoration: none; font-weight: bold; }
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
    <h1>Create Account</h1>
    <p class="sub">Every Lost Item Deserves To Be Found!!.</p>

    <?php if ($error): ?>
        <div class="msg error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="msg success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" placeholder="e.g. Kekeba Damuma" required>

        <label for="email">Official WKU Email</label>
        <input type="email" id="email" name="email" placeholder="e.g. name@wku.edu.et" required>

        <label for="role">Role</label>
        <select id="role" name="role" required>
            <option value="student">Student</option>
            <option value="staff">University Staff</option>
        </select>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Minimum 6 characters" required>

        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" required>

        <button type="submit">Register</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Login here</a>
    </div>
</div>

</body>
</html>