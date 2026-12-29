<?php
// dashboard.php — Page 4: administrator dashboard (RESTRICTED page)
session_start();

// Access control: only authenticated administrators.
// Anyone without the session flag is redirected to the login page.
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Cache control: this protected page must never be stored by any cache,
// so logging out + pressing "Back" cannot show stale private data.
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

require 'db.php';

// All client requests, joined with food item names.
// JOIN + ORDER BY newest first. No user input -> plain query is safe.
$requests = $pdo->query(
    'SELECT r.client_name, r.contact_number, f.item_name,
            r.requested_quantity, r.pickup_date
     FROM client_requests r
     JOIN food_items f ON r.item_id = f.item_id
     ORDER BY r.request_id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

// Low-stock rule: FEWER THAN 5 units, including zero
$lowStock = $pdo->query(
    'SELECT item_name, quantity_available
     FROM food_items WHERE quantity_available < 5
     ORDER BY quantity_available'
)->fetchAll(PDO::FETCH_ASSOC);

// Stat cards
$totalRequests = $pdo->query('SELECT COUNT(*) FROM client_requests')->fetchColumn();
$lowCount      = $pdo->query('SELECT COUNT(*) FROM food_items WHERE quantity_available < 5 AND quantity_available > 0')->fetchColumn();
$outCount      = $pdo->query('SELECT COUNT(*) FROM food_items WHERE quantity_available = 0')->fetchColumn();

// "Showing X of Y requests" label (page shows up to 5 newest rows)
$shown = min(5, count($requests));
$displayRequests = array_slice($requests, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Community Food Pantry</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="topnav">
    <span class="logo">🥫 Admin Dashboard</span>
    <span class="navlinks">
        <!-- htmlspecialchars() even for the session value -->
        <span class="muted">Hi, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </span>
</nav>

<main class="dashboard">

    <div class="dash-head">
        <p class="eyebrow">Community Food Pantry</p>
        <h1>Administrator Dashboard</h1>
        <p>Review client pickup requests and monitor pantry stock.</p>
    </div>

    <div class="stats">
        <div class="card stat filled"><strong><?= $totalRequests ?></strong><span>Total Requests</span></div>
        <div class="card stat"><strong><?= $lowCount ?></strong><span>Low-Stock Items</span></div>
        <div class="card stat"><strong><?= $outCount ?></strong><span>Out of Stock</span></div>
    </div>

    <section class="card">
        <div class="section-head" style="margin:0; width:100%; padding:0;">
            <h2>Client Requests</h2>
            <span class="muted">Showing <?= $shown ?> of <?= count($requests) ?> requests</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Client Name</th><th>Contact Number</th><th>Food Item</th>
                    <th>Quantity</th><th>Pickup Date</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$displayRequests): ?>
                <tr><td colspan="5" class="muted">No requests yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($displayRequests as $r): ?>
                <tr>
                    <!-- All user-submitted data is escaped before output -->
                    <td><?= htmlspecialchars($r['client_name']) ?></td>
                    <td><?= htmlspecialchars($r['contact_number']) ?></td>
                    <td><?= htmlspecialchars($r['item_name']) ?></td>
                    <td><?= $r['requested_quantity'] ?></td>
                    <td><?= htmlspecialchars($r['pickup_date']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="card">
        <h2>Low Stock Alerts <span class="muted" style="font-size:.85rem;">(fewer than 5 units)</span></h2>
        <?php if (!$lowStock): ?>
            <p class="muted" style="margin-top:10px;">All items are sufficiently stocked. 🎉</p>
        <?php endif; ?>
        <ul class="lowlist">
        <?php foreach ($lowStock as $l): ?>
            <li>
                <span><?= htmlspecialchars($l['item_name']) ?></span>
                <span>
                    <?= $l['quantity_available'] ?> left
                    <?php if ((int)$l['quantity_available'] === 0): ?>
                        <span class="badge out">Out of Stock</span>
                    <?php else: ?>
                        <span class="badge low">Low Stock</span>
                    <?php endif; ?>
                </span>
            </li>
        <?php endforeach; ?>
        </ul>
    </section>

</main>

<footer>© 2026 Community Food Pantry — Non-profit demo</footer>

</body>
</html>
