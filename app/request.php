<?php
// request.php — Page 2: food request form + ALL server-side processing
require 'db.php';

$errors  = [];   // validation / business-rule errors
$success = '';   // confirmation message

// Load items for the dropdown (no user input -> plain query)
function loadItems($pdo) {
    return $pdo->query(
        'SELECT item_id, item_name, quantity_available
         FROM food_items ORDER BY item_name'
    )->fetchAll(PDO::FETCH_ASSOC);
}
$items = loadItems($pdo);

// Pre-select an item: URL parameter wins, otherwise the preference cookie.
$selectedItem = 0;
if (isset($_GET['item'])) {
    $selectedItem = (int)$_GET['item'];
} elseif (isset($_COOKIE['last_item_id'])) {
    $selectedItem = (int)$_COOKIE['last_item_id'];   // cookie applied here
}

// Sticky form values (re-shown after an error so the user can fix them)
$name = $contact = $quantity = $pickup = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = trim($_POST['client_name']   ?? '');
    $contact      = trim($_POST['contact_number']?? '');
    $selectedItem = (int)($_POST['item_id']      ?? 0);
    $quantity     = trim($_POST['quantity']      ?? '');
    $pickup       = trim($_POST['pickup_date']   ?? '');

    // ---- 1) Required text fields --------------------------------------
    if ($name === '') {
        $errors[] = 'Client name is required.';
    }
    // Contact number: required, 10–11 digits, stored as text
    if (!preg_match('/^\d{10,11}$/', $contact)) {
        $errors[] = 'Contact number must be 10–11 digits.';
    }

    // ---- 2) Selected item must EXIST in the database ------------------
    //    Prepared statement: item_id is user-controlled.
    $stmt = $pdo->prepare(
        'SELECT item_id, item_name, quantity_available
         FROM food_items WHERE item_id = ?'
    );
    $stmt->execute([$selectedItem]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$item) {
        $errors[] = 'Please select a valid food item.';
    }

    // ---- 3) Quantity: positive whole number ---------------------------
    $qty = filter_var($quantity, FILTER_VALIDATE_INT);
    if ($qty === false || $qty < 1) {
        $errors[] = 'Quantity must be a positive whole number.';
    }

    // ---- 4) Pickup date: valid date, strictly after today -------------
    $d = DateTime::createFromFormat('Y-m-d', $pickup);
    if (!$d || $d->format('Y-m-d') !== $pickup) {
        $errors[] = 'Please enter a valid pickup date.';
    } elseif ($pickup <= date('Y-m-d')) {
        $errors[] = 'Pickup date must be after today.';
    }

    // ---- 5) Business rules: RE-CHECK current stock on the server ------
    if (!$errors) {
        $stock = (int)$item['quantity_available'];
        if ($stock === 0) {
            $errors[] = 'Sorry, "' . $item['item_name'] . '" is currently out of stock.';
        } elseif ($qty > $stock) {
            $errors[] = 'Requested quantity exceeds current stock ('
                      . $stock . ' available).';
        }
    }

    // ---- 6) Valid request: record it, reduce stock, set cookie --------
    if (!$errors) {
        // INSERT with prepared statement (all values user-controlled)
        $insert = $pdo->prepare(
            'INSERT INTO client_requests
             (client_name, contact_number, item_id, requested_quantity, pickup_date)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$name, $contact, $selectedItem, $qty, $pickup]);

        // UPDATE stock — also a prepared statement
        $update = $pdo->prepare(
            'UPDATE food_items
             SET quantity_available = quantity_available - ?
             WHERE item_id = ?'
        );
        $update->execute([$qty, $selectedItem]);

        // Preference cookie (non-sensitive): remember the last requested
        // item for 30 days. HttpOnly = true: only PHP reads it.
        setcookie('last_item_id', (string)$selectedItem,
                  time() + 30*24*60*60, '/', '', false, true);

        $success = 'Request submitted successfully! ' . $qty . ' × "'
                 . $item['item_name'] . '" reserved for pickup on '
                 . $pickup . '. Stock updated.';

        // Refresh dropdown quantities and clear the sticky fields
        $items = loadItems($pdo);
        $name = $contact = $quantity = $pickup = '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Food — Community Food Pantry</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav class="topnav">
    <span class="logo">🥫 Community Food Pantry</span>
    <span class="navlinks">
        <a href="index.php">Food Items</a>
        <a href="request.php" class="active">Request Food</a>
        <a href="login.php">Admin Login</a>
    </span>
</nav>

<main class="form-wrap">
    <div class="card form-card">
        <h1>Request Food Collection</h1>
        <p class="muted">One food item per submission.</p>

        <?php if ($success): ?>
            <!-- htmlspecialchars(): escape before output -->
            <p class="msg success">✔ <?= htmlspecialchars($success) ?></p>
        <?php endif; ?>
        <?php foreach ($errors as $e): ?>
            <p class="msg error">✖ <?= htmlspecialchars($e) ?></p>
        <?php endforeach; ?>

        <!-- method="post": data goes in the request body, not the URL -->
        <form method="post" action="request.php">
            <label for="client_name">Client Name *</label>
            <input type="text" id="client_name" name="client_name" required
                   value="<?= htmlspecialchars($name) ?>"
                   placeholder="Your full name">

            <label for="contact_number">Contact Number *</label>
            <input type="tel" id="contact_number" name="contact_number" required
                   pattern="\d{10,11}" title="10–11 digits"
                   value="<?= htmlspecialchars($contact) ?>"
                   placeholder="e.g. 0000000000 (10–11 digits)">

            <label for="item_id">Food Item *</label>
            <select id="item_id" name="item_id" required>
                <option value="">— Select a food item —</option>
                <?php foreach ($items as $it): ?>
                    <?php if ((int)$it['quantity_available'] === 0) continue; // hide out-of-stock ?>
                    <option value="<?= $it['item_id'] ?>"
                        <?= $it['item_id'] == $selectedItem ? 'selected' : '' ?>>
                        <?= htmlspecialchars($it['item_name']) ?>
                        (<?= $it['quantity_available'] ?> available)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="quantity">Requested Quantity *</label>
            <input type="number" id="quantity" name="quantity" required
                   min="1" step="1"
                   value="<?= htmlspecialchars($quantity) ?>"
                   placeholder="Whole number, e.g. 2">

            <label for="pickup_date">Pickup Date *</label>
            <!-- HTML5 "min" = tomorrow: date must be after today -->
            <input type="date" id="pickup_date" name="pickup_date" required
                   min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                   value="<?= htmlspecialchars($pickup) ?>">

            <button type="submit" class="btn btn-block">Submit Request</button>
        </form>
    </div>
</main>

<footer>© 2026 Community Food Pantry — Non-profit demo</footer>

</body>
</html>
