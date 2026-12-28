<?php
session_start();
require_once __DIR__ . '/config/db.php';

$q           = trim($_GET['q'] ?? '');
$report_type = $_GET['type'] ?? '';
$item_status = $_GET['status'] ?? '';

$allowed_types    = ['lost', 'found'];
$allowed_statuses = ['lost', 'found', 'claimed', 'returned'];

$sql = "SELECT i.item_id,
               i.report_type,
               i.description,
               i.location_description,
               i.incident_datetime,
               i.image,
               i.item_status,
               i.created_at,
               u.full_name
        FROM items i
        INNER JOIN users u ON i.user_id = u.user_id
        WHERE i.review_status = 'approved'
          AND u.account_status = 'active'";

$params = [];

if ($q !== '') {
    $sql .= " AND (i.description LIKE :q OR i.location_description LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

if (in_array($report_type, $allowed_types, true)) {
    $sql .= " AND i.report_type = :report_type";
    $params[':report_type'] = $report_type;
}

if (in_array($item_status, $allowed_statuses, true)) {
    $sql .= " AND i.item_status = :item_status";
    $params[':item_status'] = $item_status;
}

$sql .= " ORDER BY i.created_at DESC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$is_logged_in = isset($_SESSION['user_id']);
$is_admin     = ($is_logged_in && ($_SESSION['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Items - WKU Lost &amp; Found</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f6f8; color: #222; line-height: 1.5; }
        header { background: #0b4f2b; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header .brand { font-size: 1.1rem; font-weight: bold; }
        nav a { color: #fff; text-decoration: none; margin-left: 16px; font-size: 0.95rem; }
        nav a:hover { text-decoration: underline; }
        .container { max-width: 1060px; margin: 28px auto; padding: 0 20px; }
        h1 { color: #0b4f2b; margin-bottom: 14px; }
        .filter-card { background: #fff; padding: 18px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 22px; }
        .filters { display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 10px; align-items: end; }
        label { display: block; font-size: 0.85rem; font-weight: bold; margin-bottom: 4px; color: #333; }
        input, select { width: 100%; padding: 9px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.95rem; }
        button { padding: 10px 18px; background: #0b4f2b; color: #fff; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        button:hover { background: #146c3e; }
        .reset-link { display: inline-block; margin-top: 10px; font-size: 0.88rem; color: #0b4f2b; text-decoration: none; }
        .reset-link:hover { text-decoration: underline; }
        .count { margin-bottom: 14px; font-size: 0.95rem; color: #444; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 16px; }
        .card { background: #fff; border-radius: 6px; padding: 14px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); display: flex; flex-direction: column; justify-content: space-between; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 0.78rem; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
        .badge.lost { background: #fde8e8; color: #9b1c1c; }
        .badge.found { background: #def7ec; color: #03543f; }
        .card img { width: 100%; height: 150px; object-fit: cover; border-radius: 4px; margin-bottom: 8px; }
        .card p { font-size: 0.9rem; margin-bottom: 6px; }
        .meta { color: #555; font-size: 0.82rem; }
        .action-btn { display: inline-block; margin-top: 10px; padding: 7px 12px; background: #146c3e; color: #fff; text-decoration: none; border-radius: 4px; font-size: 0.85rem; font-weight: bold; text-align: center; }
        .empty { background: #fff; padding: 24px; border-radius: 6px; text-align: center; color: #555; }
        @media (max-width: 760px) {
            .filters { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<header>
    <div class="brand">WKU Lost &amp; Found</div>
    <nav>
        <a href="index.php">Home</a>
        <a href="search.php">Search Items</a>
        <?php if (!$is_logged_in): ?>
            <a href="register.php">Register</a>
            <a href="login.php">Login</a>
        <?php elseif ($is_admin): ?>
            <a href="admin_dashboard.php">Admin Dashboard</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        <?php endif; ?>
    </nav>
</header>

<div class="container">
    <h1>Search Approved Reports</h1>

    <div class="filter-card">
        <form method="GET" action="search.php">
            <div class="filters">
                <div>
                    <label for="q">Keyword (Description or Location)</label>
                    <input type="text" id="q" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="e.g. laptop, ID card, Library...">
                </div>
                <div>
                    <label for="type">Report Type</label>
                    <select id="type" name="type">
                        <option value="">All</option>
                        <option value="lost" <?= $report_type === 'lost' ? 'selected' : '' ?>>Lost</option>
                        <option value="found" <?= $report_type === 'found' ? 'selected' : '' ?>>Found</option>
                    </select>
                </div>
                <div>
                    <label for="status">Item Status</label>
                    <select id="status" name="status">
                        <option value="">All</option>
                        <option value="lost" <?= $item_status === 'lost' ? 'selected' : '' ?>>Lost</option>
                        <option value="found" <?= $item_status === 'found' ? 'selected' : '' ?>>Found</option>
                        <option value="claimed" <?= $item_status === 'claimed' ? 'selected' : '' ?>>Claimed</option>
                        <option value="returned" <?= $item_status === 'returned' ? 'selected' : '' ?>>Returned</option>
                    </select>
                </div>
                <div>
                    <button type="submit">Search</button>
                </div>
            </div>
            <?php if ($q !== '' || $report_type !== '' || $item_status !== ''): ?>
                <a class="reset-link" href="search.php">Clear filters</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="count">Showing <strong><?= count($items) ?></strong> approved item(s).</div>

    <?php if (empty($items)): ?>
        <div class="empty">
            No matching approved reports found.
        </div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($items as $item): ?>
                <div class="card">
                    <div>
                        <span class="badge <?= htmlspecialchars($item['report_type']) ?>">
                            <?= htmlspecialchars($item['report_type']) ?>
                        </span>
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?= htmlspecialchars($item['image']) ?>" alt="Item photo">
                        <?php endif; ?>
                        <p><?= htmlspecialchars($item['description']) ?></p>
                        <p class="meta"><strong>Location:</strong> <?= htmlspecialchars($item['location_description']) ?></p>
                        <p class="meta"><strong>Date/Time:</strong> <?= htmlspecialchars($item['incident_datetime']) ?></p>
                        <p class="meta"><strong>Status:</strong> <?= htmlspecialchars($item['item_status']) ?></p>
                    </div>
                    <?php if ($is_logged_in && !$is_admin && $item['report_type'] === 'found' && $item['item_status'] === 'found'): ?>
                        <a class="action-btn" href="claim.php?item_id=<?= (int) $item['item_id'] ?>">Submit Claim</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>