<?php
require_once __DIR__ . '/session_config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/connect.php';

$isLoggedIn = isset($_SESSION['user_id']);

// --- Search, filter and page values ---
$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? '';
$page   = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];
if (!in_array($filter, $allowedLevels, true)) {
    $filter = '';
}

// --- Pagination ---
$perPage = 9;

// --- Build prepared conditions ---
$conditions = [];
$params     = [];

if ($search !== '') {
    $conditions[]      = 'Courses.Title LIKE :search';
    $params[':search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $conditions[]      = 'Courses.Level = :filter';
    $params[':filter'] = $filter;
}

$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

try {
    // Count matching rows
    $countSql  = "SELECT COUNT(*) FROM Courses $whereSql";
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalCourses = (int) $countStmt->fetchColumn();

    // Calculate pagination
    $totalPages = max(1, (int) ceil($totalCourses / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;

    // Fetch rows for current page
    $sql = "
        SELECT
            Courses.CourseID,
            Courses.Title         AS Title,
            Courses.Description   AS Description,
            Courses.Image         AS Image,
            Courses.AltText       AS AltText,
            Courses.Link          AS Link,
            Courses.TagClass      AS TagClass,
            Courses.Level         AS Level,
            Courses.DurationWeeks AS DurationWeeks,
            Courses.CategoryID    AS CategoryID,
            Categories.CategoryName AS CategoryName
        FROM Courses
        LEFT JOIN Categories ON Courses.CategoryID = Categories.CategoryID
        $whereSql
        ORDER BY Courses.CourseID DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Something went wrong. Please try again.');
}

// --- Adapt DB rows to the shape functions.php expects ---
$featuredCourses = array_map(function ($row) {
    $image = '';

    if (!empty($row['Image'])) {
        if (strpos($row['Image'], 'images/') === 0) {
            $image = $row['Image'];
        } else {
            $image = 'uploads/' . basename($row['Image']);
        }
    }

    $tagClass = $row['TagClass'] ?? 'tag-blue';
    if (!in_array($tagClass, ['tag-blue', 'tag-purple', 'tag-green'], true)) {
        $tagClass = 'tag-blue';
    }

    return [
        'title'       => $row['Title'] ?? '',
        'description' => $row['Description'] ?? '',
        'image'       => $image,
        'alt'         => $row['AltText'] ?? '',
        'link'        => $row['Link'] ?? '#',
        'tagClass'    => $tagClass,
        'category'    => [
            'Level'        => $row['Level'] ?? 'Beginner',
            'Length'       => (string) ($row['DurationWeeks'] ?? 0),
            'CategoryName' => $row['CategoryName'] ?? 'Uncategorized',
        ],
        'CourseID'    => (int) ($row['CourseID'] ?? 0),
    ];
}, $rows);

// Helpers from functions.php
$beginnerCourses = getCoursesByLevel($featuredCourses, 'Beginner');
$courseSummaries = getCourseSummaries($featuredCourses);
$totalWeeks      = getTotalWeeks($featuredCourses);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Learning Resource Platform</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <h1>Student Learning Resource Platform</h1>
        <p>Explore courses and improve your learning skills.</p>

        <nav class="main-nav" aria-label="Main navigation">
            <a href="index.php">Home</a>
            <a href="#featured">Courses</a>

            <?php if ($isLoggedIn): ?>
                <a href="add.php">Add Course</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>

        <section class="container" id="featured">

            <h2>Featured Courses</h2>

            <!-- Search + filter form -->
            <form method="GET" action="index.php" class="course-search">
                <input
                    type="text"
                    name="q"
                    placeholder="Search courses by title..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <select name="filter">
                    <option value="">All Levels</option>
                    <option value="Beginner"     <?= $filter === 'Beginner'     ? 'selected' : '' ?>>Beginner</option>
                    <option value="Intermediate" <?= $filter === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                    <option value="Advanced"     <?= $filter === 'Advanced'     ? 'selected' : '' ?>>Advanced</option>
                </select>

                <button type="submit">Search</button>
                <a href="index.php">Clear</a>
                <a href="add.php">+ Add Course</a>
            </form>

            <div class="course-container">

                <?php if (empty($featuredCourses)): ?>
                    <p>No records found.</p>
                <?php else: ?>

                    <?php foreach ($featuredCourses as $course): ?>

                        <article class="course-card">

                            <?php if (!empty($course["image"])): ?>
                                <img
                                    src="<?= htmlspecialchars($course["image"]) ?>"
                                    alt="<?= htmlspecialchars($course["alt"]) ?>"
                                >
                            <?php endif; ?>

                            <div class="card-content">

                                <span class="tag <?= htmlspecialchars($course["tagClass"]) ?>">
                                    <?= htmlspecialchars($course["category"]["CategoryName"]) ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($course["title"]) ?>
                                </h3>

                                <p>
                                    <?= htmlspecialchars($course["description"]) ?>
                                </p>

                                <p>
                                    <strong>Level:</strong>
                                    <?= htmlspecialchars($course["category"]["Level"]) ?>
                                </p>

                                <p>
                                    <strong>Duration:</strong>
                                    <?= htmlspecialchars(formatDuration((int) $course["category"]["Length"])) ?>
                                </p>

                                <?php if (!empty($course["link"])): ?>
                                    <p>
                                        <a href="<?= htmlspecialchars($course["link"]) ?>"
                                           target="_blank" rel="noopener noreferrer">
                                            Explore course →
                                        </a>
                                    </p>
                                <?php endif; ?>

                                <?php if ($isLoggedIn): ?>
                                    <div class="course-actions">
                                        <a href="edit.php?id=<?= (int) $course["CourseID"] ?>">Edit</a>
                                        <a href="delete.php?id=<?= (int) $course["CourseID"] ?>"
                                           onclick="return confirm('Are you sure you want to delete this course?');">
                                            Delete
                                        </a>
                                    </div>
                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="index.php?q=<?= urlencode($search) ?>&filter=<?= urlencode($filter) ?>&page=<?= $page - 1 ?>#featured">Previous</a>
                    <?php endif; ?>

                    <span>Page <?= $page ?> of <?= $totalPages ?></span>

                    <?php if ($page < $totalPages): ?>
                        <a href="index.php?q=<?= urlencode($search) ?>&filter=<?= urlencode($filter) ?>&page=<?= $page + 1 ?>#featured">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </section>

        <section class="container">

            <h2>Beginner Courses</h2>

            <div class="course-container">

                <?php if (empty($beginnerCourses)): ?>
                    <p>No records found.</p>
                <?php else: ?>

                    <?php foreach ($beginnerCourses as $course): ?>

                        <article class="course-card">

                            <?php if (!empty($course["image"])): ?>
                                <img
                                    src="<?= htmlspecialchars($course["image"]) ?>"
                                    alt="<?= htmlspecialchars($course["alt"]) ?>"
                                >
                            <?php endif; ?>

                            <div class="card-content">

                                <h3>
                                    <?= htmlspecialchars($course["title"]) ?>
                                </h3>

                                <p>
                                    <?= htmlspecialchars($course["description"]) ?>
                                </p>

                                <span class="tag <?= htmlspecialchars($course["tagClass"]) ?>">
                                    <?= htmlspecialchars($course["category"]["Level"]) ?>
                                </span>

                                <p>
                                    <strong>Duration:</strong>
                                    <?= htmlspecialchars(formatDuration((int) $course["category"]["Length"])) ?>
                                </p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </section>

        <section class="container">

            <h2>Course at a Glance</h2>

            <?php if (empty($courseSummaries)): ?>
                <p>No records found.</p>
            <?php else: ?>
                <ul class="summary-list">
                    <?php foreach ($courseSummaries as $summary): ?>
                        <li><?= htmlspecialchars($summary) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

        </section>

        <section class="container total-section">

            <h2>Total Study Time</h2>

            <p>
                Total study time:
                <strong><?= (int) $totalWeeks ?> weeks</strong>
            </p>

        </section>

    </main>

    <footer>
        <p>&copy; 2026 Student Learning Resource Platform</p>
    </footer>

</body>
</html>