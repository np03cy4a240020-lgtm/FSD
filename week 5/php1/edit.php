<?php
require_once __DIR__ . '/connect.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit('Invalid product ID.'); }

$stmt = $pdo->prepare('SELECT ProductID, ProductName, Price FROM Products WHERE ProductID = :id');
$stmt->execute([':id'=>$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) { http_response_code(404); exit('Product not found.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name'] ?? '');
    $price = trim($_POST['price'] ?? '');
    if ($name === '') $error = 'Product name is required.';
    elseif ($price === '' || !is_numeric($price) || (float)$price < 0) $error = 'Enter a valid price.';
    else {
        $update = $pdo->prepare('UPDATE Products SET ProductName = :name, Price = :price WHERE ProductID = :id');
        $update->execute([':name'=>$name, ':price'=>(float)$price, ':id'=>$id]);
        header('Location: products.php'); exit;
    }
    $product['ProductName'] = $name;
    $product['Price'] = $price;
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Edit product</title></head><body>
<h1>Edit product</h1>
<?php if ($error): ?><p style="color:red"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post">
<p><label>Product name <input name="product_name" required value="<?= htmlspecialchars($product['ProductName'], ENT_QUOTES, 'UTF-8') ?>"></label></p>
<p><label>Price <input type="number" name="price" min="0" step="0.01" required value="<?= htmlspecialchars((string)$product['Price'], ENT_QUOTES, 'UTF-8') ?>"></label></p>
<button type="submit">Update product</button> <a href="products.php">Cancel</a>
</form></body></html>
