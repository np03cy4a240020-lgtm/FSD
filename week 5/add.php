<?php
require 'auth_check.php';
require 'connect.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$errors = [];

$form = [
    'title'         => '',
    'description'   => '',
    'altText'       => '',
    'link'          => '',
    'tagClass'      => 'tag-blue',
    'level'         => 'Beginner',
    'durationWeeks' => '',
    'categoryID'    => '',
];

const ALLOWED_TAGS    = ['tag-blue', 'tag-purple', 'tag-green'];
const ALLOWED_LEVELS  = ['Beginner', 'Intermediate', 'Advanced'];
const ALLOWED_IMAGES  = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($form as $key => $default) {
        $form[$key] = trim($_POST[$key] ?? $default);
    }

    if ($form['title'] === '')       $errors[] = 'Course title is required.';
    if ($form['description'] === '') $errors[] = 'Description is required.';

    if (!filter_var($form['link'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Enter a valid course URL.';
    }

    if (!ctype_digit($form['durationWeeks']) || (int) $form['durationWeeks'] < 1) {
        $errors[] = 'Duration must be a positive number.';
    }

    if (!in_array($form['level'], ALLOWED_LEVELS, true)) {
        $errors[] = 'Select a valid level.';
    }

    if (!in_array($form['tagClass'], ALLOWED_TAGS, true)) {
        $errors[] = 'Select a valid tag colour.';
    }

    if (!ctype_digit($form['categoryID']) || (int) $form['categoryID'] < 1) {
        $errors[] = 'Select a valid category.';
    }

    $imageName = '';

    if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';
        } elseif ($_FILES['file']['size'] > MAX_IMAGE_BYTES) {
            $errors[] = 'Image must not exceed 2MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['file']['tmp_name']);

            if (!isset(ALLOWED_IMAGES[$mime])) {
                $errors[] = 'Only JPEG, PNG and WEBP images are allowed.';
            } else {
                $imageName = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGES[$mime];
            }
        }
    }

    if (empty($errors)) {

        $savedPath = null;

        try {

            if ($imageName !== '') {
                $dir = __DIR__ . '/uploads/';

                if (!is_dir($dir)) {
                    throw new RuntimeException('Upload folder does not exist.');
                }

                $savedPath = $dir . $imageName;

                if (!move_uploaded_file($_FILES['file']['tmp_name'], $savedPath)) {
                    throw new RuntimeException('Unable to save uploaded image.');
                }
            }

            $sql = 'INSERT INTO Courses
                        (Title, Description, Image, AltText, Link,
                         TagClass, Level, DurationWeeks, CategoryID)
                    VALUES
                        (:title, :description, :image, :altText, :link,
                         :tagClass, :level, :durationWeeks, :categoryID)';

            $pdo->prepare($sql)->execute([
                ':title'         => $form['title'],
                ':description'   => $form['description'],
                ':image'         => $imageName,
                ':altText'       => $form['altText'],
                ':link'          => $form['link'],
                ':tagClass'      => $form['tagClass'],
                ':level'         => $form['level'],
                ':durationWeeks' => (int) $form['durationWeeks'],
                ':categoryID'    => (int) $form['categoryID'],
            ]);

            header('Location: index.php');
            exit;

        } catch (Throwable $e) {

            if ($savedPath !== null && is_file($savedPath)) {
                unlink($savedPath);
            }

            error_log($e->getMessage());
            $errors[] = 'Unable to add course. Please try again.';
        }
    }
}

$categories = $pdo->query(
    'SELECT CategoryID, CategoryName FROM Categories ORDER BY CategoryName'
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - StudyHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Add a New Course</h1>

    <?php if ($errors): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="add.php" enctype="multipart/form-data">

        <label>Course Title</label><br>
        <input type="text" name="title" value="<?= htmlspecialchars($form['title']) ?>" required><br><br>

        <label>Description</label><br>
        <textarea name="description" required><?= htmlspecialchars($form['description']) ?></textarea><br><br>

        <label>Image Alt Text</label><br>
        <input type="text" name="altText" value="<?= htmlspecialchars($form['altText']) ?>"><br><br>

        <label>Course Image</label><br>
        <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp"><br><br>

        <label>Course URL</label><br>
        <input type="url" name="link" value="<?= htmlspecialchars($form['link']) ?>" required><br><br>

        <label>Tag Colour</label><br>
        <select name="tagClass">
            <?php foreach (ALLOWED_TAGS as $tag): ?>
                <option value="<?= $tag ?>" <?= $form['tagClass'] === $tag ? 'selected' : '' ?>>
                    <?= ucfirst(str_replace('tag-', '', $tag)) ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>Level</label><br>
        <select name="level">
            <?php foreach (ALLOWED_LEVELS as $level): ?>
                <option value="<?= $level ?>" <?= $form['level'] === $level ? 'selected' : '' ?>>
                    <?= $level ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>Duration (weeks)</label><br>
        <input type="number" name="durationWeeks" min="1" value="<?= htmlspecialchars($form['durationWeeks']) ?>" required><br><br>

        <label>Category</label><br>
        <select name="categoryID" required>
            <option value="">Select a category</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['CategoryID'] ?>"
                    <?= $form['categoryID'] == $c['CategoryID'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['CategoryName']) ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <button type="submit">Add Course</button>
    </form>

    <p>
        <a href="index.php">Back to Courses</a> |
        <a href="logout.php">Logout</a>
    </p>

</body>
</html>