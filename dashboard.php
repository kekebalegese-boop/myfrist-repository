<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_type          = $_POST['report_type'] ?? 'lost';
    $description          = trim($_POST['description'] ?? '');
    $location_description = trim($_POST['location_description'] ?? '');
    $incident_datetime    = trim($_POST['incident_datetime'] ?? '');

    if (!in_array($report_type, ['lost', 'found'], true)) {
        $error = 'Invalid report type.';
    } elseif ($description === '' || $location_description === '' || $incident_datetime === '') {
        $error = 'Please fill in description, location, and date/time.';
    } else {
        $dt = str_replace('T', ' ', $incident_datetime);
        if (strlen($dt) === 16) {
            $dt .= ':00';
        }

        $item_status = ($report_type === 'lost') ? 'lost' : 'found';

        $stmt = $pdo->prepare(
            "INSERT INTO items (user_id, report_type, description, location_description, incident_datetime, item_status, review_status)
             VALUES (?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([$user_id, $report_type, $description, $location_description, $dt, $item_status]);
        $message = 'Report submitted! It is pending administrator approval before appearing publicly.';
    }
}

$stmt = $pdo->prepare(
    'SELECT item_id, report_type, description, location_description, incident_datetime, item_status, review_status, created_at
     FROM items
     WHERE user_id = ?
     ORDER BY created_at DESC'
);
$stmt->execute([$user_id]);
$my_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - WKU Lost &amp; Found</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f6f8; color: #222; }
        header { background: #0b4f2b; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header .brand { font-weight: bold; }
        nav a { color: #fff; text-decoration: none; margin-left: 16px; font-size: 0.95rem; }
        .container { max-width: 1000px; margin: 28px auto; padding: 0 20px; }
        h1, h2 { color: #0b4f2b; margin-bottom: 12px; }
        .card { background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 24px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 0.9rem; }
        input, select, textarea { width: 100%; padding: 10px; margin-bottom: 14px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.95rem; }
        button { padding: 10px 18px; background: #0b4f2b; color: #fff; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .msg { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; background: #def7ec; color: #03543f; }
        .err { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; background: #fde8e8; color: #9b1c1c; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 10px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f9fafb; }
    </style>
</head>
<body>

<header>
    <div class="brand">WKU Lost &amp; Found</div>
    <nav>
        <a href="index.php">Home</a>
        <a href="search.php">Search Items</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">
    <h1>User Dashboard</h1>
    <p style="margin-bottom: 20px;">Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)</p>

    <?php if ($message): ?><div class="msg"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card">
        <h2>Report a Lost or Found Item</h2>
        <form method="POST" action="dashboard.php">
            <label for="report_type">Report Type</label>
            <select id="report_type" name="report_type" required>
                <option value="lost">Lost Item</option>
                <option value="found">Found Item</option>
            </select>

            <label for="description">Item Description</label>
            <textarea id="description" name="description" rows="3" placeholder="Describe the item clearly (brand, color, distinguishing marks)..." required></textarea>

            <label for="location_description">Location Description</label>
            <input type="text" id="location_description" name="location_description" placeholder="e.g. Main Library 2nd floor, Block 12" required>

            <label for="incident_datetime">Date &amp; Time</label>
            <input type="datetime-local" id="incident_datetime" name="incident_datetime" required>

            <button type="submit">Submit Report</button>
        </form>
    </div>

    <div class="card">
        <h2>My Submitted Reports (<?= count($my_items) ?>)</h2>
        <?php if (empty($my_items)): ?>
            <p>You have not submitted any reports yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Location</th>
                        <th>Date/Time</th>
                        <th>Review Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_items as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['report_type']) ?></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td><?= htmlspecialchars($row['location_description']) ?></td>
                            <td><?= htmlspecialchars($row['incident_datetime']) ?></td>
                            <td><?= htmlspecialchars($row['review_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>