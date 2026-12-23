<?php
require 'auth_check.php';
require 'connect.php';

$errors = [];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('Invalid course ID.');
}

$stmt = $pdo->prepare('SELECT * FROM Courses WHERE CourseID = :id');
$stmt->execute([':id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}

$categories = $pdo->query(
    'SELECT CategoryID, CategoryName FROM Categories ORDER BY CategoryName'
)->fetchAll();

const ALLOWED_TAGS    = ['tag-blue', 'tag-purple', 'tag-green'];
const ALLOWED_LEVELS  = ['Beginner', 'Intermediate', 'Advanced'];
const ALLOWED_IMAGES  = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title         = trim($_POST['title']         ?? '');
    $description   = trim($_POST['description']   ?? '');
    $altText       = trim($_POST['altText']       ?? '');
    $link          = trim($_POST['link']          ?? '');
    $tagClass      = trim($_POST['tagClass']      ?? '');
    $level         = trim($_POST['level']         ?? '');
    $durationWeeks = trim($_POST['durationWeeks'] ?? '');
    $categoryID    = trim($_POST['categoryID']    ?? '');

    if ($title === '')                            $errors[] = 'Course title is required.';
    if ($description === '')                      $errors[] = 'Description is required.';
    if (!filter_var($link, FILTER_VALIDATE_URL))  $errors[] = 'Enter a valid course URL.';

    if (!ctype_digit($durationWeeks) || (int) $durationWeeks < 1) {
        $errors[] = 'Duration must be a positive number.';
    }
    if (!in_array($level, ALLOWED_LEVELS, true))  $errors[] = 'Select a valid level.';
    if (!in_array($tagClass, ALLOWED_TAGS, true)) $errors[] = 'Select a valid tag colour.';

    if (!ctype_digit($categoryID) || (int) $categoryID < 1) {
        $errors[] = 'Select a valid category.';
    }

    $imageName = $course['Image'] ?? '';
    $savedPath = null;
    $newUpload = isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE;

    if ($newUpload) {

        if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';
        } elseif ($_FILES['file']['size'] > MAX_IMAGE_BYTES) {
            $errors[] = 'Image must be smaller than 2MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['file']['tmp_name']);

            if (!isset(ALLOWED_IMAGES[$mime])) {
                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
            } else {
                $imageName = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGES[$mime];
            }
        }
    }

    if (empty($errors)) {

        try {

            if ($newUpload && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $dir = __DIR__ . '/uploads/';

                if (!is_dir($dir)) {
                    throw new RuntimeException('Upload folder does not exist.');
                }

                $savedPath = $dir . $imageName;

                if (!move_uploaded_file($_FILES['file']['tmp_name'], $savedPath)) {
                    throw new RuntimeException('Unable to save uploaded image.');
                }
            }

            $sql = 'UPDATE Courses SET
                        Title         = :title,
                        Description   = :description,
                        Image         = :image,
                        AltText       = :altText,
                        Link          = :link,
                        TagClass      = :tagClass,
                        Level         = :level,
                        DurationWeeks = :durationWeeks,
                        CategoryID    = :categoryID
                    WHERE CourseID = :id';

            $pdo->prepare($sql)->execute([
                ':title'         => $title,
                ':description'   => $description,
                ':image'         => $imageName,
                ':altText'       => $altText,
                ':link'          => $link,
                ':tagClass'      => $tagClass,
                ':level'         => $level,
                ':durationWeeks' => (int) $durationWeeks,
                ':categoryID'    => (int) $categoryID,
                ':id'            => $id,
            ]);

            if ($savedPath !== null
                && !empty($course['Image'])
                && basename($course['Image']) === $course['Image']) {

                $old = __DIR__ . '/uploads/' . $course['Image'];

                if (is_file($old)) {
                    unlink($old);
                }
            }

            header('Location: index.php');
            exit;

        } catch (Throwable $e) {

            if ($savedPath !== null && is_file($savedPath)) {
                unlink($savedPath);
            }

            error_log($e->getMessage());
            $errors[] = 'Unable to update course. Please try again.';
        }
    }

    $course = array_merge($course, [
        'Title'         => $title,
        'Description'   => $description,
        'AltText'       => $altText,
        'Link'          => $link,
        'TagClass'      => $tagClass,
        'Level'         => $level,
        'DurationWeeks' => $durationWeeks,
        'CategoryID'    => $categoryID,
    ]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course - StudyHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Edit Course</h1>

    <?php if ($errors): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= $id ?>" enctype="multipart/form-data">

        <label>Course Title</label><br>
        <input type="text" name="title" value="<?= htmlspecialchars($course['Title']) ?>" required><br><br>

        <label>Description</label><br>
        <textarea name="description" required><?= htmlspecialchars($course['Description']) ?></textarea><br><br>

        <label>Current Image</label><br>
        <p><?= $course['Image'] ? htmlspecialchars($course['Image']) : 'No image uploaded.' ?></p>

        <label>Choose New Image (optional)</label><br>
        <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp"><br>
        <small>JPG, PNG or WEBP. Maximum size: 2MB.</small><br><br>

        <label>Image Alt Text</label><br>
        <input type="text" name="altText" value="<?= htmlspecialchars($course['AltText'] ?? '') ?>"><br><br>

        <label>Course URL</label><br>
        <input type="url" name="link" value="<?= htmlspecialchars($course['Link']) ?>" required><br><br>

        <label>Tag Colour</label><br>
        <select name="tagClass">
            <?php foreach (ALLOWED_TAGS as $tag): ?>
                <option value="<?= $tag ?>" <?= $course['TagClass'] === $tag ? 'selected' : '' ?>>
                    <?= ucfirst(str_replace('tag-', '', $tag)) ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>Level</label><br>
        <select name="level">
            <?php foreach (ALLOWED_LEVELS as $level): ?>
                <option value="<?= $level ?>" <?= $course['Level'] === $level ? 'selected' : '' ?>>
                    <?= $level ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>Duration (weeks)</label><br>
        <input type="number" name="durationWeeks" min="1" value="<?= htmlspecialchars((string) $course['DurationWeeks']) ?>" required><br><br>

        <label>Category</label><br>
        <select name="categoryID" required>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['CategoryID'] ?>"
                    <?= $course['CategoryID'] == $c['CategoryID'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['CategoryName']) ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <button type="submit">Update Course</button>
    </form>

    <p>
        <a href="index.php">Back to Courses</a> |
        <a href="logout.php">Logout</a>
    </p>

</body>
</html>