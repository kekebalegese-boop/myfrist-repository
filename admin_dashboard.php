<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_id = (int) $_SESSION['user_id'];
$message  = '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'user_status') {
        $target_user_id = (int) ($_POST['user_id'] ?? 0);
        $new_status     = $_POST['account_status'] ?? '';

        if (in_array($new_status, ['active', 'rejected', 'suspended'], true) && $target_user_id > 0) {
            $email_verified = ($new_status === 'active') ? 1 : 0;
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET account_status = ?, email_verified = ?, reviewer_id = ?, reviewed_at = NOW()
                 WHERE user_id = ?'
            );
            $stmt->execute([$new_status, $email_verified, $admin_id, $target_user_id]);
            $message = 'User account status updated.';
        } else {
            $error = 'Invalid user status action.';
        }
    } elseif ($action === 'item_review') {
        $item_id       = (int) ($_POST['item_id'] ?? 0);
        $review_status = $_POST['review_status'] ?? '';
        $review_notes  = trim($_POST['review_notes'] ?? '');

        if (in_array($review_status, ['approved', 'rejected'], true) && $item_id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE items
                 SET review_status = ?, reviewer_id = ?, reviewed_at = NOW()
                 WHERE item_id = ?'
            );
            $stmt->execute([$review_status, $admin_id, $item_id]);
            $message = 'Item report review updated.';
        } else {
            $error = 'Invalid item review action.';
        }
    }
}

$pending_users = $pdo->query(
    "SELECT user_id, full_name, email, role, account_status, created_at
     FROM users
     WHERE account_status = 'pending'
     ORDER BY created_at ASC"
)->fetchAll();

$pending_items = $pdo->query(
    "SELECT i.item_id, i.report_type, i.description, i.location_description, i.incident_datetime, i.created_at, u.full_name
     FROM items i
     INNER JOIN users u ON i.user_id = u.user_id
     WHERE i.review_status = 'pending'
     ORDER BY i.created_at ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - WKU Lost &amp; Found</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f6f8; color: #222; }
        header { background: #0b4f2b; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header .brand { font-weight: bold; }
        nav a { color: #fff; text-decoration: none; margin-left: 16px; font-size: 0.95rem; }
        .container { max-width: 1080px; margin: 28px auto; padding: 0 20px; }
        h1, h2 { color: #0b4f2b; margin-bottom: 12px; }
        .msg { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; background: #def7ec; color: #03543f; }
        .err { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; background: #fde8e8; color: #9b1c1c; }
        .card { background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 10px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f9fafb; }
        button { padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.82rem; }
        .approve { background: #146c3e; color: #fff; }
        .reject { background: #9b1c1c; color: #fff; }
        .suspend { background: #b45309; color: #fff; }
        form.inline { display: inline; }
    </style>
</head>
<body>

<header>
    <div class="brand">WKU Lost &amp; Found &mdash; Admin</div>
    <nav>
        <a href="index.php">Home</a>
        <a href="admin_dashboard.php">Admin Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">
    <h1>Admin Dashboard</h1>
    <p style="margin-bottom: 20px;">Logged in as <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong></p>

    <?php if ($message): ?><div class="msg"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card">
        <h2>Pending User Accounts (<?= count($pending_users) ?>)</h2>
        <?php if (empty($pending_users)): ?>
            <p>No pending user accounts.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_users as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['full_name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['role']) ?></td>
                            <td><?= htmlspecialchars($u['created_at']) ?></td>
                            <td>
                                <form class="inline" method="POST">
                                    <input type="hidden" name="action" value="user_status">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                                    <button class="approve" name="account_status" value="active">Approve</button>
                                    <button class="reject" name="account_status" value="rejected">Reject</button>
                                    <button class="suspend" name="account_status" value="suspended">Suspend</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Pending Item Reports (<?= count($pending_items) ?>)</h2>
        <?php if (empty($pending_items)): ?>
            <p>No pending item reports.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Reporter</th>
                        <th>Description</th>
                        <th>Location</th>
                        <th>Incident Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['report_type']) ?></td>
                            <td><?= htmlspecialchars($item['full_name']) ?></td>
                            <td><?= htmlspecialchars($item['description']) ?></td>
                            <td><?= htmlspecialchars($item['location_description']) ?></td>
                            <td><?= htmlspecialchars($item['incident_datetime']) ?></td>
                            <td>
                                <form class="inline" method="POST">
                                    <input type="hidden" name="action" value="item_review">
                                    <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                                    <button class="approve" name="review_status" value="approved">Approve</button>
                                    <button class="reject" name="review_status" value="rejected">Reject</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>