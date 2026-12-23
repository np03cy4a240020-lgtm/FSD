<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT MainID, MainTitle, MainImage FROM resources WHERE MainID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM resources WHERE MainID = :id');
        $del->execute(['id' => $id]);

        // Remove image file if present
        if (!empty($record['MainImage'])) {
            $path = __DIR__ . '/uploads/' . $record['MainImage'];
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Resource</title>
</head>
<body>

<nav>
    <a href="index.php">Home</a> |
    <a href="add.php">Add Resource</a>
</nav>

<h1>Delete Resource</h1>

<?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<p>Are you sure you want to delete
    <strong><?= htmlspecialchars($record['MainTitle']) ?></strong>?</p>

<form method="post">
    <button type="submit">Yes, delete</button>
    <a href="index.php">Cancel</a>
</form>

</body>
</html>