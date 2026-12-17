<?php
require __DIR__ . '/auth_check.php';
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) { header('Location: index.php'); exit; }

$stmt = $pdo->prepare(
    'SELECT m.CourseID, m.Title AS CourseTitle, m.Description AS CourseDescription, m.ImageURL AS CourseImage, m.ImageAlt, l.LevelName AS CourseLevel, m.DurationWeeks AS CourseWeeks
     FROM courses m JOIN levels l ON l.LevelID = m.LevelID WHERE m.CourseID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) exit('Record not found.');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM courses WHERE CourseID = :id');
        $del->execute(['id' => $id]);
        if (!empty($record['CourseImage'])) {
            $path = __DIR__ . '/uploads/' . basename($record['CourseImage']);
            if (is_file($path)) unlink($path);
        }
        header('Location: index.php'); exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This course could not be deleted. It may still have resources linked to it.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Delete Course | StudySpace</title><link rel="stylesheet" href="style.css"></head>
<body>
<header><h1>StudySpace</h1><p>Your Gateway to Knowledge and Learning</p></header>
<nav><a href="index.php#home">Home</a><a href="index.php#courses">Courses</a><a href="index.php#resources">Resources</a><a href="index.php#media">Media</a><a href="index.php#about">About</a><a href="add.php">Add Course</a><a href="logout.php">Logout</a></nav>
<div class="container form-layout"><main><section><h2>Delete Course</h2>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<p>Are you sure you want to delete <strong><?= e($record['CourseTitle']) ?></strong>?</p>
<form class="course-form" method="post"><button type="submit">Yes, delete</button><a href="index.php">Cancel</a></form>
</section></main></div>
<footer><p>&copy; 2026 StudySpace. All Rights Reserved.</p><p>Student Learning Resource Platform</p></footer>
</body></html>
