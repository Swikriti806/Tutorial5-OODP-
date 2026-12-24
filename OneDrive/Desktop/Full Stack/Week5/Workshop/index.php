
<?php
require_once 'functions.php';
require_once 'connect.php';
require_once 'session_config.php';

// Search, filter and pagination values
$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

if ($filter !== '' && !ctype_digit($filter)) {
    $filter = '';
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

// Build WHERE conditions
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'm.SubjectID = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$fromSql = ' FROM Courses m';

// Count total matching courses
$count = $pdo->prepare(
    'SELECT COUNT(*)' . $fromSql . $whereSql
);

$count->execute($params);

$totalRecords = (int)$count->fetchColumn();

$totalPages = max(1, (int)ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Fetch courses for the current page
$sql = 'SELECT
            m.CourseID,
            m.Title AS title,
            m.Description AS description,
            m.Image AS image,
            m.AltText AS altText,
            m.Level,
            CONCAT(m.LengthWeeks, " weeks") AS Length
        ' . $fromSql . $whereSql . '
        ORDER BY m.CourseID DESC
        LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$featuredCourses = $stmt->fetchAll();

// Fetch all matching courses for the existing summaries
$allSql = 'SELECT
                m.CourseID,
                m.Title AS title,
                m.Description AS description,
                m.Image AS image,
                m.AltText AS altText,
                m.Level,
                CONCAT(m.LengthWeeks, " weeks") AS Length
            ' . $fromSql . $whereSql . '
            ORDER BY m.CourseID DESC';

$allStmt = $pdo->prepare($allSql);
$allStmt->execute($params);

$allFilteredCourses = $allStmt->fetchAll();

// Fetch subjects for the filter dropdown
$subjectStmt = $pdo->query(
    'SELECT SubjectID, SubjectName
     FROM Subjects
     ORDER BY SubjectName'
);

$subjects = $subjectStmt->fetchAll();

// Existing functions
$beginnerCourses = getCoursesByLevel($allFilteredCourses, "Beginner");
$courseSummaries = getCourseSummaries($allFilteredCourses);
$totalWeeks = getTotalWeeks($allFilteredCourses);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SP Learning Platform</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <a class="logo" href="#home">SP Learning Platform</a>

        <nav>
            <ul class="nav-bar">
                <li class="nav-item"><a href="#home">Home</a></li>
                <li class="nav-item"><a href="#courses">Courses</a></li>
                <li class="nav-item"><a href="#videos">Videos</a></li>
                <li class="nav-item"><a href="#audio">Audio</a></li>
                <li class="nav-item"><a href="#resources">Resources</a></li>
                <li class="nav-item"><a href="#contact">Contact</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="layout">

        <main>

            <section id="home" class="hero">
                <p class="hero-label">Free resources for students</p>
                <h2>Study smarter, not <span>harder.</span></h2>
                <p>Notes, videos and podcasts for your modules, all in one place.</p>
                <div class="hero-buttons">
                    <a href="#courses" class="btn-main">Browse courses</a>
                    <a href="#videos" class="btn-line">Watch a lesson</a>
                </div>
            </section>

            <section id="subjects">
                <h2>Popular Subjects</h2>
                <ul class="subjects">
                    <li><a href="#courses">HTML</a></li>
                    <li><a href="#courses">CSS</a></li>
                    <li><a href="#courses">PHP</a></li>
                    <li><a href="#courses">JavaScript</a></li>
                    <li><a href="#courses">Python</a></li>
                    <li><a href="#courses">SQL</a></li>
                    <li><a href="#courses">Maths</a></li>
                    <li><a href="#courses">English</a></li>
                </ul>
            </section>

            <section id="courses">

                <h2>Courses to Browse</h2>
                <p class="intro">Start with one of these courses. Each one has notes and exercises.</p>

                <p>
                    <a href="add.php">Add New Course</a>
                </p>

                <!-- Search and Subject Filter -->
                <form method="GET" action="index.php">

                    <input
                        type="search"
                        name="q"
                        placeholder="Search courses..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                    <select name="filter">
                        <option value="">All Subjects</option>

                        <?php foreach ($subjects as $subject): ?>
                            <option
                                value="<?= (int)$subject['SubjectID'] ?>"
                                <?= ($filter == $subject['SubjectID']) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($subject['SubjectName']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <button type="submit">Search</button>

                    <a href="index.php">Reset</a>

                </form>

                <?php if (!$featuredCourses): ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <?php foreach ($featuredCourses as $course): ?>

                    <article>

                        <img
                            src="<?= htmlspecialchars($course['image']) ?>"
                            alt="<?= htmlspecialchars($course['altText']) ?>"
                        >

                        <h3><?= htmlspecialchars($course['title']) ?></h3>

                        <p><?= htmlspecialchars($course['description']) ?></p>

                        <p class="meta">
                            <span>Level: <?= htmlspecialchars($course['Level']) ?></span>
                            <span>Length: <?= htmlspecialchars($course['Length']) ?></span>
                        </p>

                        <a class="card-link" href="#">View course</a>

                        <p>
                            <a href="edit.php?id=<?= (int)$course['CourseID'] ?>">Edit</a>

                            <a href="delete.php?id=<?= (int)$course['CourseID'] ?>">Delete</a>
                        </p>

                    </article>

                <?php endforeach; ?>

                <!-- Pagination -->
                <div class="pagination">

                    <?php
                    for ($i = 1; $i <= $totalPages; $i++) {

                        $linkParams = ['page' => $i];

                        if ($search !== '') {
                            $linkParams['q'] = $search;
                        }

                        if ($filter !== '') {
                            $linkParams['filter'] = $filter;
                        }

                        $url = 'index.php?' . http_build_query($linkParams);

                        if ($i == $page) {
                            echo '<strong>' . $i . '</strong> ';
                        } else {
                            echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
                        }
                    }
                    ?>

                </div>

            </section>

            <section id="beginner">

                <h2>Beginner Courses</h2>

                <?php if (!$beginnerCourses): ?>
                    <p>No records found.</p>
                <?php endif; ?>

                <?php foreach ($beginnerCourses as $course): ?>

                    <article>

                        <img
                            src="<?= htmlspecialchars($course['image']) ?>"
                            alt="<?= htmlspecialchars($course['altText']) ?>"
                        >

                        <h3><?= htmlspecialchars($course['title']) ?></h3>

                        <p><?= htmlspecialchars($course['description']) ?></p>

                        <p class="meta">
                            <span>Level: <?= htmlspecialchars($course['Level']) ?></span>
                            <span>Length: <?= htmlspecialchars($course['Length']) ?></span>
                        </p>

                        <a class="card-link" href="#">View course</a>

                    </article>

                <?php endforeach; ?>

            </section>

            <section id="glance">

                <h2>Course at a glance</h2>

                <?php if (!$courseSummaries): ?>
                    <p>No records found.</p>
                <?php else: ?>

                    <ul>
                        <?php foreach ($courseSummaries as $summary): ?>
                            <li><?= htmlspecialchars($summary) ?></li>
                        <?php endforeach; ?>
                    </ul>

                    <p>Total study time:
                        <?= htmlspecialchars(formatDuration($totalWeeks)) ?>
                    </p>

                <?php endif; ?>

            </section>

            <section id="videos">
                <h2>Video Lesson</h2>
                <p>Watch this short lesson to get started.</p>
                <video controls poster="images/php.jpg">
                    <source src="videos/PHPlesson.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </section>

            <section id="audio">
                <h2>Study Tips Podcast</h2>
                <p>Listen to quick tips to help you study better.</p>
                <audio controls>
                    <source src="audios/PHPtips.mp3" type="audio/mpeg">
                    Your browser does not support the audio tag.
                </audio>
            </section>

            <section id="resources">
                <h2>Study Materials</h2>

                <div class="resource-box">
                    <figure>
                        <img src="images/study.jpg" alt="Student studying at a desk with a laptop and notebook">
                        <figcaption>A tidy desk helps you focus before each study session.</figcaption>
                    </figure>

                    <ul class="resource-list">
                        <li><a href="#">Notes library</a></li>
                        <li><a href="#">Past papers</a></li>
                        <li><a href="#">Cheat sheets</a></li>
                        <li><a href="#">Study planner</a></li>
                    </ul>
                </div>
            </section>

        </main>

        <aside>
            <h2>Study Corner</h2>

            <h3>Study tips</h3>
            <ol>
                <li>Study in short sessions of 25 minutes.</li>
                <li>Rewrite notes in your own words.</li>
                <li>Test yourself before you reread.</li>
            </ol>

            <h3>Upcoming deadlines</h3>
            <ul>
                <li>Week 2: HTML quiz</li>
                <li>Week 4: CSS layout exercise</li>
                <li>Week 8: Mid-term project</li>
            </ul>

            <h3>Useful links</h3>
            <ul>
                <li><a href="https://www.w3schools.com/css">W3Schools CSS</a></li>
                <li><a href="https://flexboxfroggy.com/">Flexbox Froggy</a></li>
                <li><a href="https://cssgridgarden.com/">CSS Grid Garden</a></li>
            </ul>
        </aside>

    </div>

    <footer id="contact">
        <div>
            <h3>SP Learning Platform</h3>
            <p>Free learning resources for students.</p>
        </div>

        <div>
            <h3>Contact</h3>
            <p>Herald College Kathmandu</p>
            <p>learningplatform@gmail.com</p>
        </div>

        <div>
            <h3>Explore</h3>
            <ul>
                <li><a href="#courses">Courses</a></li>
                <li><a href="#resources">Resources</a></li>
                <li><a href="#videos">Videos</a></li>
            </ul>
        </div>

        <p class="copyright">2026 SP Learning Platform.</p>
    </footer>

</body>
</html>
