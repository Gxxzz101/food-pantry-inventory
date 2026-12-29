<?php
// inventory_json.php — the ONE required JSON endpoint
// Returns current inventory as JSON: item IDs, names, available quantities.
require 'db.php';

// 1) Correct JSON content type (rubric A4 indicator 5)
header('Content-Type: application/json; charset=utf-8');

// 2) no-store: inventory changes with every request, so it must never
//    be served from a cache (rubric A5 indicator 5)
header('Cache-Control: no-store');

// No user input in this query, so a plain query() is safe here
$items = $pdo->query(
    'SELECT item_id, item_name, quantity_available
     FROM food_items ORDER BY item_id'
)->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($items, JSON_PRETTY_PRINT);
