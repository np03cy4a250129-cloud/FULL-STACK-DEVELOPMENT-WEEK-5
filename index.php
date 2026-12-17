<?php
require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$where = [];
$params = [];
if ($search !== '') { $where[] = 'm.Title LIKE :search'; $params['search'] = '%' . $search . '%'; }
if ($filter !== '') { $where[] = 'l.LevelName = :filter'; $params['filter'] = $filter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM courses m JOIN levels l ON l.LevelID = m.LevelID';
$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$sql = 'SELECT m.CourseID, m.Title AS CourseTitle, m.Description AS CourseDescription, m.ImageURL AS CourseImage, m.ImageAlt, l.LevelName AS CourseLevel, m.DurationWeeks AS CourseWeeks'
    . $fromSql . $whereSql . ' ORDER BY m.CourseID ASC LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();
$all = $pdo->prepare(
    'SELECT m.CourseID, m.Title AS CourseTitle, m.Description AS CourseDescription, m.ImageURL AS CourseImage, m.ImageAlt, l.LevelName AS CourseLevel, m.DurationWeeks AS CourseWeeks
     FROM courses m JOIN levels l ON l.LevelID = m.LevelID ORDER BY m.CourseID ASC'
);
$all->execute();
$allCourses = $all->fetchAll();
$beginnerCourses = getCoursesByLevel($allCourses, 'Beginner');
$courseSummaries = getCourseSummaries($allCourses);
$totalWeeks = getTotalWeeks($allCourses);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StudySpace | Student Learning Platform</title><link rel="stylesheet" href="style.css"></head>
<body>
<header><h1>StudySpace</h1><p>Your Gateway to Knowledge and Learning</p></header>
<nav>
<a href="index.php#home">Home</a><a href="index.php#courses">Courses</a><a href="index.php#resources">Resources</a><a href="index.php#media">Media</a><a href="index.php#about">About</a>
<?php if (isset($_SESSION['user_id'])): ?><a href="add.php">Add Course</a><a href="logout.php">Logout</a><?php else: ?><a href="login.php">Login</a><a href="register.php">Register</a><?php endif; ?>
</nav>
<div class="container">
<main id="home">
<section class="welcome"><h2>Welcome to StudySpace</h2><p>StudySpace is an online learning platform where students can explore educational resources, improve their skills and discover new knowledge.</p>
<figure><img src="images/study.jpg" alt="Students studying together"><figcaption>Learn, Explore and Grow Together.</figcaption></figure></section>
<section id="courses"><h2>Popular Courses</h2>
<form class="search-form" method="get" action="index.php#courses"><input type="search" name="q" placeholder="Search" aria-label="Search courses" value="<?= e($search) ?>">
<select name="filter" aria-label="Filter by level"><option value="">All</option><?php foreach (LEVELS as $level): ?><option value="<?= e($level) ?>" <?= $filter === $level ? 'selected' : '' ?>><?= e($level) ?></option><?php endforeach; ?></select>
<button type="submit">Search</button><a href="index.php#courses">Reset</a></form>
<?php if (!$rows): ?><p>No records found.</p><?php endif; ?>
<div class="course-grid"><?php foreach ($rows as $course): ?><article class="course-card">
<?php if (!empty($course['CourseImage'])): ?><img src="<?= e(imageSrc($course['CourseImage'])) ?>" alt="<?= e($course['ImageAlt'] ?: $course['CourseTitle']) ?>"><?php endif; ?>
<h3><?= e($course['CourseTitle']) ?></h3><p><?= e($course['CourseDescription']) ?></p><p>Category: <?= e($course['CourseLevel']) ?></p><p>Duration: <?= formatDuration((int) $course['CourseWeeks']) ?></p><a href="#resources">Explore Course</a>
<?php if (isset($_SESSION['user_id'])): ?><p class="card-actions"><a href="edit.php?id=<?= (int) $course['CourseID'] ?>">Edit</a><a href="delete.php?id=<?= (int) $course['CourseID'] ?>">Delete</a></p><?php endif; ?>
</article><?php endforeach; ?></div>
<?php if ($totalPages > 1): ?><div class="pagination"><?php for ($i = 1; $i <= $totalPages; $i++): $linkParams = ['page' => $i]; if ($search !== '') $linkParams['q'] = $search; if ($filter !== '') $linkParams['filter'] = $filter; $url = 'index.php?' . http_build_query($linkParams) . '#courses'; $current = $i === $page ? ' class="current"' : ''; echo '<a href="' . e($url) . '"' . $current . '>' . $i . '</a> '; endfor; ?></div><?php endif; ?>
</section>
<section><h2>Beginner Courses</h2><?php if (!$beginnerCourses): ?><p>No records found.</p><?php endif; ?><div class="course-grid"><?php foreach ($beginnerCourses as $course): ?><article class="course-card">
<?php if (!empty($course['CourseImage'])): ?><img src="<?= e(imageSrc($course['CourseImage'])) ?>" alt="<?= e($course['ImageAlt'] ?: $course['CourseTitle']) ?>"><?php endif; ?>
<h3><?= e($course['CourseTitle']) ?></h3><p><?= e($course['CourseDescription']) ?></p><p>Category: <?= e($course['CourseLevel']) ?></p><p>Duration: <?= formatDuration((int) $course['CourseWeeks']) ?></p><a href="#resources">Explore Course</a></article><?php endforeach; ?></div></section>
<section><h2>Course at a Glance</h2><ul><?php foreach ($courseSummaries as $summary): ?><li><?= e($summary) ?></li><?php endforeach; ?></ul><p>Total study time: <?= $totalWeeks ?> weeks</p></section>
<section id="resources"><h2>Learning Resources</h2><article><h3>Study Materials</h3><p>Access useful notes, books and learning materials.</p><ul><li>Class Notes</li><li>PDF Study Guides</li><li>Practice Questions</li><li>Online Tutorials</li></ul></article>
<article><h3>Useful Learning Websites</h3><ul><li><a href="https://www.w3schools.com/" target="_blank">W3Schools</a></li><li><a href="https://www.khanacademy.org/" target="_blank">Khan Academy</a></li><li><a href="https://www.coursera.org/" target="_blank">Coursera</a></li></ul></article></section>
<section id="media"><h2>Multimedia Learning</h2><article><h3>Video Lesson</h3><p>Watch an educational lesson below.</p><video controls width="100%"><source src="media/lesson.mp4" type="video/mp4">Your browser does not support video.</video></article>
<article><h3>Audio Learning</h3><p>Listen to an educational audio lesson.</p><audio controls><source src="media/audio.mp3" type="audio/mpeg">Your browser does not support audio.</audio></article></section>
<section id="about"><h2>About StudySpace</h2><p>Our goal is to make learning simple, accessible and enjoyable for every student. We provide educational resources to support academic growth.</p></section>
</main>
<aside><h2>Quick Information</h2><h3>Study Tips</h3><ul><li>Make a daily study plan.</li><li>Take regular breaks.</li><li>Practice what you learn.</li><li>Stay organized.</li></ul><h3>Announcements</h3><p>Welcome to our Student Learning Resource Platform!</p><h3>Daily Motivation</h3><p>"Learning never exhausts the mind."</p><figure><img src="images/library.jpg" alt="A peaceful library"><figcaption>Make time for learning.</figcaption></figure></aside>
</div>
<footer><p>&copy; 2026 StudySpace. All Rights Reserved.</p><p>Student Learning Resource Platform</p></footer>
</body></html>
