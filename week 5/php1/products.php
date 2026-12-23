<?php
require_once __DIR__ . '/connect.php';

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
if ($search !== '') {
    $where = ' WHERE ProductName LIKE :search';
    $params[':search'] = '%' . $search . '%';
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM Products" . $where);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$sql = "SELECT ProductID, ProductName, Price, ProductImage FROM Products"
     . $where . " ORDER BY ProductID DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Products</title>
<style>
body{font-family:Arial,sans-serif;max-width:1000px;margin:35px auto;padding:0 16px}
table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{border:1px solid #ccc;padding:10px;text-align:left}
th{background:#f2f2f2} img{max-width:90px;max-height:70px}
form.search{margin:18px 0} a{margin-right:10px}
</style>
</head>
<body>
<h1>Products</h1>
<p><a href="add.php">Add a product</a></p>

<form class="search" method="get">
    <input type="text" name="search" placeholder="Search product name" value="<?= e($search) ?>">
    <button type="submit">Search</button>
    <a href="products.php">Clear</a>
</form>

<table>
<thead><tr><th>ID</th><th>Image</th><th>Product name</th><th>Price</th><th>Actions</th></tr></thead>
<tbody>
<?php if (!$products): ?>
<tr><td colspan="5">No products found.</td></tr>
<?php else: foreach ($products as $product): ?>
<tr>
<td><?= e($product['ProductID']) ?></td>
<td>
<?php if (!empty($product['ProductImage'])): ?>
<img src="uploads/<?= e($product['ProductImage']) ?>" alt="<?= e($product['ProductName']) ?>">
<?php else: ?>No image<?php endif; ?>
</td>
<td><?= e($product['ProductName']) ?></td>
<td><?= e(number_format((float)$product['Price'], 2)) ?></td>
<td>
<a href="edit.php?id=<?= (int)$product['ProductID'] ?>">Edit</a>
<a href="delete.php?id=<?= (int)$product['ProductID'] ?>">Delete</a>
</td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>

<p>Page <?= $page ?> of <?= $totalPages ?> (<?= $total ?> products)</p>
<?php if ($page > 1): ?>
<a href="?<?= http_build_query(['search'=>$search,'page'=>$page-1]) ?>">Previous</a>
<?php endif; ?>
<?php if ($page < $totalPages): ?>
<a href="?<?= http_build_query(['search'=>$search,'page'=>$page+1]) ?>">Next</a>
<?php endif; ?>
</body>
</html>
