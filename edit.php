<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT MainID, MainTitle, MainDescription, MainImage
     FROM resources WHERE MainID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$errors = [];
$title  = $record['MainTitle'];
$desc   = $record['MainDescription'] ?? '';
$currentImage = $record['MainImage'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required.';
    }
    if (mb_strlen($desc) > 1000) {
        $errors[] = 'Description is too long.';
    }

    // --- Secure image upload (optional on edit) ---
    $maxSize = 2 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $newImageFile = null;
    $mime         = null;
    $file         = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors) {
        if ($mime !== null) {
            $newImageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $path = __DIR__ . '/uploads/' . $newImageFile;
            if (!move_uploaded_file($file['tmp_name'], $path)) {
                $errors[] = 'Could not save the uploaded image.';
                $newImageFile = null;
            }
        }

        if (!$errors) {
            $finalImage = $newImageFile ?? $currentImage;

            $stmt = $pdo->prepare(
                'UPDATE resources
                 SET MainTitle = :title,
                     MainDescription = :description,
                     MainImage = :image
                 WHERE MainID = :id'
            );
            $stmt->execute([
                'title'       => $title,
                'description' => $desc,
                'image'       => $finalImage,
                'id'          => $id,
            ]);

            // Remove old image if replaced
            if ($newImageFile !== null && !empty($currentImage)) {
                $oldPath = __DIR__ . '/uploads/' . $currentImage;
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Resource</title>
</head>
<body>

<nav>
    <a href="index.php">Home</a> |
    <a href="add.php">Add Resource</a>
</nav>

<h1>Edit Resource</h1>

<?php if ($errors): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
    <label for="title">Title</label>
    <input type="text" id="title" name="title"
           value="<?= htmlspecialchars($title) ?>">

    <label for="description">Description</label>
    <textarea id="description" name="description"><?= htmlspecialchars($desc) ?></textarea>

    <?php if (!empty($currentImage)): ?>
        <p>Current image:</p>
        <img src="uploads/<?= rawurlencode($currentImage) ?>" alt="" width="120">
    <?php endif; ?>

    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
    <input type="file" id="file" name="file"
           accept="image/jpeg,image/png,image/webp">

    <button type="submit">Save changes</button>
</form>

</body>
</html>