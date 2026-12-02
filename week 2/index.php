```php
<?php

require_once 'functions.php';
require_once 'functions.php';

// Course data
$featuredCourses = [
    [
        "title" => "Web Development Basics",
        "description" => "Learn the basics of HTML, CSS and web development.",
        "image" => "images/web.jpg",
        "alt" => "Web development code on a computer screen",
        "category" => [
            "Type" => "Development",
            "Level" => "Beginner",
            "Length" => "6 weeks"
        ]
    ],

    [
        "title" => "JavaScript Fundamentals",
        "description" => "Learn JavaScript programming and interactive web pages.",
        "image" => "images/javascript.jpg",
        "alt" => "JavaScript code on a computer screen",
        "category" => [
            "Type" => "Programming",
            "Level" => "Intermediate",
            "Length" => "5 weeks"
        ]
    ],

    [
        "title" => "PHP Programming",
        "description" => "Learn PHP and build dynamic web applications.",
        "image" => "images/php.jpg",
        "alt" => "PHP programming code on a screen",
        "category" => [
            "Type" => "Programming",
            "Level" => "Beginner",
            "Length" => "4 weeks"
        ]
    ]
];

$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");

$courseSummaries = getCourseSummaries($featuredCourses);

$totalWeeks = getTotalWeeks($featuredCourses);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Learning Resource Platform</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background-color: #f4f6f8;
            color: #333;
        }

        header {
            background-color: #1f2937;
            color: white;
            padding: 30px;
            text-align: center;
        }

        header h1 {
            margin: 0;
        }

        header p {
            margin-top: 10px;
        }

        main {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        section {
            background: white;
            padding: 25px;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        section h2 {
            color: #1f2937;
        }

        .courses {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .course-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
            background-color: white;
        }

        .course-card img {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }

        .course-content {
            padding: 18px;
        }

        .course-content h3 {
            margin-top: 0;
        }

        .course-content p {
            line-height: 1.5;
        }

        .category {
            display: inline-block;
            background-color: #e5e7eb;
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 14px;
            margin-right: 5px;
        }

        ul {
            line-height: 2;
        }

        .total {
            font-size: 18px;
            font-weight: bold;
            color: #2563eb;
        }

        footer {
            background-color: #1f2937;
            color: white;
            text-align: center;
            padding: 20px;
        }
    </style>
</head>

<body>

<header>
    <h1>Student Learning Resource Platform</h1>
    <p>Explore courses and learning resources</p>
</header>

<main>

    <!-- All Courses -->
    <section>
        <h2>Featured Courses</h2>

        <div class="courses">

            <?php foreach ($featuredCourses as $course): ?>

                <article class="course-card">

                    <img
                        src="<?= $course["image"] ?>"
                        alt="<?= $course["alt"] ?>"
                    >

                    <div class="course-content">

                        <h3><?= $course["title"] ?></h3>

                        <p>
                            <?= $course["description"] ?>
                        </p>

                        <span class="category">
                            <?= $course["category"]["Type"] ?>
                        </span>

                        <span class="category">
                            <?= $course["category"]["Level"] ?>
                        </span>

                        <span class="category">
                            <?= formatDuration((int) $course["category"]["Length"]) ?>
                        </span>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>
    </section>


    <!-- Beginner Courses -->
    <section>

        <h2>Beginner Courses</h2>

        <div class="courses">

            <?php foreach ($beginnerCourses as $course): ?>

                <article class="course-card">

                    <img
                        src="<?= $course["image"] ?>"
                        alt="<?= $course["alt"] ?>"
                    >

                    <div class="course-content">

                        <h3><?= $course["title"] ?></h3>

                        <p>
                            <?= $course["description"] ?>
                        </p>

                        <span class="category">
                            <?= $course["category"]["Level"] ?>
                        </span>

                        <span class="category">
                            <?= formatDuration((int) $course["category"]["Length"]) ?>
                        </span>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- Course at a glance -->
    <section>

        <h2>Course at a Glance</h2>

        <ul>

            <?php foreach ($courseSummaries as $summary): ?>

                <li>
                    <?= $summary ?>
                </li>

            <?php endforeach; ?>

        </ul>

    </section>


    <!-- Total Study Time -->
    <section>

        <h2>Total Study Time</h2>

        <p class="total">
            Total study time: <?= $totalWeeks ?> weeks
        </p>

    </section>

</main>

<footer>
    <p>&copy; 2026 Student Learning Resource Platform</p>
</footer>

</body>
</html>
```