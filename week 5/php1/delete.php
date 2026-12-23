<?php
require_once __DIR__ . '/connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!$id) { http_response_code(400); exit('Invalid product ID.'); }
    $stmt = $pdo->prepare('DELETE FROM Products WHERE ProductID = :id');
    $stmt->execute([':id'=>$id]);
    header('Location: products.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit('Invalid product ID.'); }
$stmt = $pdo->prepare('SELECT ProductID, ProductName FROM Products WHERE ProductID = :id');
$stmt->execute([':id'=>$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) { http_response_code(404); exit('Product not found.'); }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Delete product</title></head><body>
<h1>Delete product</h1>
<p>Are you sure you want to delete <strong><?= htmlspecialchars($product['ProductName'], ENT_QUOTES, 'UTF-8') ?></strong>?</p>
<form method="post">
<input type="hidden" name="id" value="<?= (int)$product['ProductID'] ?>">
<button type="submit">Yes, delete</button>
<a href="products.php">Cancel</a>
</form></body></html>
