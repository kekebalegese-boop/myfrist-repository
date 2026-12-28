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
$item_id = (int) ($_GET['item_id'] ?? $_POST['item_id'] ?? 0);

$error   = '';
$success = '';

if ($item_id <= 0) {
    $error = 'Invalid item selected.';
}

$item = null;
if ($error === '') {
    $stmt = $pdo->prepare(
        "SELECT item_id, report_type, description, location_description, incident_datetime, item_status, review_status
         FROM items
         WHERE item_id = ? AND review_status = 'approved'
         LIMIT 1"
    );
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();

    if (!$item) {
        $error = 'Approved item not found.';
    } elseif ($item['report_type'] !== 'found' || $item['item_status'] !== 'found') {
        $error = 'Claims can only be submitted for approved found items.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $claim_details = trim($_POST['claim_details'] ?? '');
    $evidence_note = trim($_POST['evidence_note'] ?? '');

    if ($claim_details === '') {
        $error = 'Please describe why you are the rightful owner.';
    } else {
        // Check if this user already has a claim for this item
        $check = $pdo->prepare('SELECT claim_id FROM claims WHERE item_id = ? AND claimant_id = ? LIMIT 1');
        $check->execute([$item_id, $user_id]);

        if ($check->fetch()) {
            $error = 'You have already submitted a claim for this item.';
        } else {
            $uploaded_path = null;

            if (isset($_FILES['evidence_file']) && $_FILES['evidence_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['evidence_file']['error'] !== UPLOAD_ERR_OK) {
                    $error = 'Failed to upload evidence file.';
                } else {
                    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
                    $ext = strtolower(pathinfo($_FILES['evidence_file']['name'], PATHINFO_EXTENSION));

                    if (!in_array($ext, $allowed_ext, true)) {
                        $error = 'Only JPG, JPEG, PNG, and PDF files are allowed.';
                    } elseif ($_FILES['evidence_file']['size'] > 5 * 1024 * 1024) {
                        $error = 'Evidence file must be 5 MB or smaller.';
                    } else {
                        $upload_dir = __DIR__ . '/uploads/claims';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }

                        $filename = 'claim_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        $dest = $upload_dir . '/' . $filename;

                        if (move_uploaded_file($_FILES['evidence_file']['tmp_name'], $dest)) {
                            $uploaded_path = 'uploads/claims/' . $filename;
                        } else {
                            $error = 'Could not save uploaded evidence file.';
                        }
                    }
                }
            }

            if ($error === '') {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare(
                        "INSERT INTO claims (item_id, claimant_id, claim_details, claim_status)
                         VALUES (?, ?, ?, 'pending')"
                    );
                    $stmt->execute([$item_id, $user_id, $claim_details]);
                    $claim_id = (int) $pdo->lastInsertId();

                    if ($uploaded_path !== null || $evidence_note !== '') {
                        $ev = $pdo->prepare(
                            'INSERT INTO claim_evidence (claim_id, file_path, note)
                             VALUES (?, ?, ?)'
                        );
                        $ev->execute([
                            $claim_id,
                            $uploaded_path ?? '',
                            $evidence_note !== '' ? $evidence_note : null,
                        ]);
                    }

                    $pdo->commit();
                    $success = 'Your claim has been submitted and is pending administrator review.';
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $error = 'Could not submit claim. Please verify your database tables (claims, claim_evidence).';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Claim - WKU Lost &amp; Found</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background: #f4f6f8; color: #222; line-height: 1.5; }
        header { background: #0b4f2b; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header .brand { font-size: 1.1rem; font-weight: bold; }
        nav a { color: #fff; text-decoration: none; margin-left: 16px; font-size: 0.95rem; }
        nav a:hover { text-decoration: underline; }
        .container { max-width: 720px; margin: 28px auto; padding: 0 20px; }
        h1, h2 { color: #0b4f2b; margin-bottom: 12px; }
        .card { background: #fff; padding: 22px; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .meta { font-size: 0.92rem; color: #444; margin-bottom: 6px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 0.9rem; }
        input[type="text"], input[type="file"], textarea { width: 100%; padding: 10px; margin-bottom: 14px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.95rem; }
        button { padding: 10px 18px; background: #0b4f2b; color: #fff; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        button:hover { background: #146c3e; }
        .msg { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; background: #def7ec; color: #03543f; }
        .err { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; background: #fde8e8; color: #9b1c1c; }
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
    <h1>Submit Ownership Claim</h1>

    <?php if ($error): ?>
        <div class="err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="msg"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($item): ?>
        <div class="card">
            <h2>Item Details</h2>
            <p class="meta"><strong>Description:</strong> <?= htmlspecialchars($item['description']) ?></p>
            <p class="meta"><strong>Location:</strong> <?= htmlspecialchars($item['location_description']) ?></p>
            <p class="meta"><strong>Date/Time:</strong> <?= htmlspecialchars($item['incident_datetime']) ?></p>
        </div>

        <?php if ($success === ''): ?>
            <div class="card">
                <h2>Claim &amp; Evidence Form</h2>
                <form method="POST" action="claim.php?item_id=<?= (int) $item['item_id'] ?>" enctype="multipart/form-data">
                    <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">

                    <label for="claim_details">Ownership Details</label>
                    <textarea id="claim_details" name="claim_details" rows="4" placeholder="Provide specific details only the real owner would know (serial number, wallpaper, ID number, markings)..." required></textarea>

                    <label for="evidence_file">Evidence File (JPG, PNG, or PDF, max 5 MB - optional)</label>
                    <input type="file" id="evidence_file" name="evidence_file" accept=".jpg,.jpeg,.png,.pdf">

                    <label for="evidence_note">Evidence Note (optional)</label>
                    <input type="text" id="evidence_note" name="evidence_note" placeholder="e.g. Receipt photo or student ID copy">

                    <button type="submit">Submit Claim</button>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>