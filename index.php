<?php
require_once __DIR__ . '/config/db.php';

// Approved reports submitted by active users only (no categories, no precise GPS)
$sql = "SELECT i.item_id, i.report_type, i.description, i.location_description, i.incident_datetime, i.image, i.item_status, u.full_name
        FROM items i
        INNER JOIN users u ON i.user_id = u.user_id
        WHERE i.review_status = 'approved'
          AND u.account_status = 'active'
        ORDER BY i.created_at DESC
        LIMIT 12";

$stmt = $pdo->query($sql);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WKU Material Lost and Found Management System</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f6f8; color: #222; line-height: 1.5; }
        header { background: #0b4f2b; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header .brand { font-size: 1.1rem; font-weight: bold; }
        nav a { color: #fff; text-decoration: none; margin-left: 16px; font-size: 0.95rem; }
        nav a:hover { text-decoration: underline; }
        .hero { background: #146c3e; color: #fff; text-align: center; padding: 48px 20px; }
        .hero h1 { font-size: 2rem; margin-bottom: 10px; }
        .hero p { font-size: 1.05rem; margin-bottom: 20px; opacity: 0.95; }
        .search-box { max-width: 520px; margin: 0 auto; display: flex; gap: 8px; }
        .search-box input { flex: 1; padding: 10px 12px; border: none; border-radius: 4px; font-size: 0.95rem; }
        .search-box button { padding: 10px 18px; border: none; border-radius: 4px; background: #f4c430; color: #111; font-weight: bold; cursor: pointer; }
        .container { max-width: 1040px; margin: 28px auto; padding: 0 20px; }
        .section-title { margin-bottom: 16px; font-size: 1.3rem; color: #0b4f2b; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
        .card { background: #fff; border-radius: 6px; padding: 14px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 0.78rem; font-weight: bold; text-transform: uppercase; margin-bottom: 8px; }
        .badge.lost { background: #fde8e8; color: #9b1c1c; }
        .badge.found { background: #def7ec; color: #03543f; }
        .card img { width: 100%; height: 150px; object-fit: cover; border-radius: 4px; margin-bottom: 8px; }
        .card p { font-size: 0.9rem; margin-bottom: 6px; }
        .meta { color: #555; font-size: 0.82rem; }
        .empty { background: #fff; padding: 24px; border-radius: 6px; text-align: center; color: #555; }
        footer { text-align: center; padding: 18px; margin-top: 32px; color: #666; font-size: 0.85rem; }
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

<section class="hero">
    <h1>WKU Material Lost and Found</h1>
    <p>Every Lost Item Deserves To Be Found!!.</p>
    <form class="search-box" action="search.php" method="GET">
        <input type="text" name="q" placeholder="Search lost or found items..." required>
        <button type="submit">Search</button>
    </form>
</section>

<main class="container">
    <h2 class="section-title">Recent Approved Reports</h2>

    <?php if (count($items) === 0): ?>
        <div class="empty">
            No approved reports yet. Once accounts and reports are approved by an administrator, they will appear here.
        </div>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($items as $item): ?>
                <div class="card">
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
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<footer>
    &copy; <?= date('Y') ?> Wolkite University &mdash; Material Lost and Found Management System
</footer>

</body>
</html>