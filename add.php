<?php
require __DIR__ . '/connect.php';

$errors  = [];
$title   = '';
$desc    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');

    // Validate text fields
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must fit the title column.';
    }
    if (mb_strlen($desc) > 1000) {
        $errors[] = 'Description is too long.';
    }

    // --- Secure image upload ---
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime      = null;
    $file      = $_FILES['file'] ?? null;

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

    // Move file & insert if no errors
    if (!$errors) {
        if ($mime !== null) {
            $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $imagePath = __DIR__ . '/uploads/' . $imageFile;

            if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
                $errors[] = 'Could not save the uploaded image.';
            }
        }

        if (!$errors) {
            $stmt = $pdo->prepare(
                'INSERT INTO resources (MainTitle, MainDescription, MainImage)
                 VALUES (:title, :description, :image)'
            );
            $stmt->execute([
                'title'       => $title,
                'description' => $desc,
                'image'       => $imageFile,
            ]);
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
    <title>Add Resource</title>
</head>
<body>

<nav>
    <a href="index.php">Home</a> |
    <a href="add.php">Add Resource</a>
</nav>

<h1>Add Resource</h1>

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

    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
    <input type="file" id="file" name="file"
           accept="image/jpeg,image/png,image/webp">

    <button type="submit">Add</button>
</form>

</body>
</html>