
<?php
require 'auth_check.php';
require 'connect.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid course ID.");
}

// Get the course and its image filename.
$stmt = $pdo->prepare(
    "SELECT CourseID, Image FROM Courses WHERE CourseID = :id"
);
$stmt->execute([':id' => $id]);

$course = $stmt->fetch();

if (!$course) {
    die("Course not found.");
}

// Delete the course from the database.
$stmt = $pdo->prepare(
    "DELETE FROM Courses WHERE CourseID = :id"
);
$stmt->execute([':id' => $id]);

// Delete the image only if it is inside the uploads folder.
$imageName = $course['Image'] ?? '';

if (
    $imageName !== '' &&
    basename($imageName) === $imageName
) {
    $imagePath = __DIR__ . '/uploads/' . $imageName;

    if (is_file($imagePath)) {
        unlink($imagePath);
    }
}

header('Location: index.php');
exit;
?>
