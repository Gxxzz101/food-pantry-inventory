<?php
// index.php — Page 1: public food items listing
require 'db.php';

// Retrieve the preference cookie (last requested item) if the user returns.
// APPLY it below: we highlight that item as "You last requested this".
$lastItemId = isset($_COOKIE['last_item_id']) ? (int)$_COOKIE['last_item_id'] : 0;

// No user input in this query -> plain query() is safe
$items = $pdo->query(
    'SELECT item_id, item_name, quantity_available
     FROM food_items ORDER BY item_name'
)->fetchAll(PDO::FETCH_ASSOC);

// Counts for the "Stock at a glance" panel in the hero
$nAvailable = $nLow = $nOut = 0;
foreach ($items as $it) {
    $q = (int)$it['quantity_available'];
    if ($q === 0)     $nOut++;
    elseif ($q < 5)   $nLow++;
    else              $nAvailable++;
}

// Simple emoji per item, matching the Figma cards
function itemEmoji(string $name): string {
    $map = [
        'Rice'            => '🍚',
        'Cooking Oil'     => '🫗',
        'Canned Sardines' => '🥫',
        'Instant Noodles' => '🍜',
        'Milk Powder'     => '🥛',
    ];
    return $map[$name] ?? '🥫';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Items — Community Food Pantry</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="topnav">
    <span class="logo">🥫 Community Food Pantry</span>
    <span class="navlinks">
        <a href="index.php" class="active">Food Items</a>
        <a href="request.php">Request Food</a>
        <a href="login.php">Admin Login</a>
    </span>
</nav>

<header class="hero">
    <div>
        <p class="eyebrow">Pantry Inventory</p>
        <h1>Available Food Items</h1>
        <p>Browse current stock and submit a collection request. One item per request.</p>
    </div>
    <div class="glance">
        <h3>Stock at a Glance</h3>
        <ul>
            <li>Available <strong><?= $nAvailable ?></strong></li>
            <li>Low stock <strong><?= $nLow ?></strong></li>
            <li>Out of stock <strong><?= $nOut ?></strong></li>
        </ul>
    </div>
</header>

<div class="section-head">
    <h2>Pantry stock</h2>
    <span class="muted"><?= count($items) ?> food items</span>
</div>

<main class="grid">
    <?php foreach ($items as $it): ?>
        <?php
        // Status badge logic: 0 = Out of Stock, <5 = Low Stock, else Available
        $qty = (int)$it['quantity_available'];
        if ($qty === 0)      { $badge = 'out';  $label = 'Out of Stock'; }
        elseif ($qty < 5)    { $badge = 'low';  $label = 'Low Stock'; }
        else                 { $badge = 'ok';   $label = 'Available'; }
        ?>
        <div class="card item-card">
            <div class="card-top">
                <span class="icon"><?= itemEmoji($it['item_name']) ?></span>
                <span class="badge <?= $badge ?>"><?= $label ?></span>
            </div>
            <?php if ($it['item_id'] == $lastItemId): ?>
                <p class="cookie-note">★ You last requested this item</p>
            <?php endif; ?>
            <!-- htmlspecialchars(): escape DB content before output (XSS defence) -->
            <h2><?= htmlspecialchars($it['item_name']) ?></h2>
            <p class="qty">Quantity: <?= $qty ?></p>
            <?php if ($qty > 0): ?>
                <a class="btn" href="request.php?item=<?= $it['item_id'] ?>">Request This Item</a>
            <?php else: ?>
                <span class="btn disabled">Request This Item</span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</main>

<footer>© 2026 Community Food Pantry — Non-profit demo</footer>

</body>
</html>
