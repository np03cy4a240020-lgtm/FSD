<?php
require_once __DIR__ . '/connect.php';

$errors = [];
$name = '';
$price = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name'] ?? '');
    $price = trim($_POST['price'] ?? '');

    if ($name === '') $errors[] = 'Product name is required.';
    if ($price === '' || !is_numeric($price) || (float)$price < 0) {
        $errors[] = 'Enter a valid price of zero or more.';
    }

    $imageName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be 2 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['image']['tmp_name']);
            $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG, and WEBP images are allowed.';
            } else {
                $imageName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $uploadDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName)) {
                    $errors[] = 'Could not save the uploaded image.';
                    $imageName = null;
                }
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO Products (ProductName, Price, ProductImage) VALUES (:name, :price, :image)');
        $stmt->execute([':name'=>$name, ':price'=>(float)$price, ':image'=>$imageName]);
        header('Location: products.php');
        exit;
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Add product</title></head><body>
<h1>Add product</h1>
<?php foreach ($errors as $error): ?><p style="color:red"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
<form method="post" enctype="multipart/form-data">
<p><label>Product name <input name="product_name" required value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"></label></p>
<p><label>Price <input type="number" name="price" min="0" step="0.01" required value="<?= htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?>"></label></p>
<p><label>Image (optional, JPG/PNG/WEBP, max 2 MB) <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label></p>
<button type="submit">Save product</button> <a href="products.php">Cancel</a>
</form></body></html>
