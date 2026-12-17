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

$title = $record['CourseTitle'];
$description = $record['CourseDescription'];
$level = $record['CourseLevel'];
$weeks = $record['CourseWeeks'];
$errors = [];

$levelQuery = $pdo->prepare('SELECT LevelID, LevelName FROM levels ORDER BY LevelID');
$levelQuery->execute();
$levelIds = array_column($levelQuery->fetchAll(), 'LevelID', 'LevelName');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = $_POST['level'] ?? '';
    $weeks = trim($_POST['weeks'] ?? '');
    if ($title === '' || mb_strlen($title) > 150) $errors[] = 'Title is required (maximum 150 characters).';
    if ($description === '' || mb_strlen($description) > 500) $errors[] = 'Description is required (maximum 500 characters).';
    if (!is_string($level) || !isset($levelIds[$level])) $errors[] = 'Please choose a level.';
    $weeksNumber = filter_var($weeks, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 52]]);
    if ($weeksNumber === false) $errors[] = 'Length must be a whole number from 1 to 52.';

    $maxSize = 2 * 1024 * 1024;
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $imageFile = null;
    $imagePath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) $errors[] = 'File is too large (maximum 2 MB).';
        elseif ($file['error'] !== UPLOAD_ERR_OK) $errors[] = 'The upload failed. Please try again.';
        elseif ($file['size'] > $maxSize) $errors[] = 'File is too large (maximum 2 MB).';
        else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) { $errors[] = 'Only JPG, PNG or WEBP images are allowed.'; $mime = null; }
        }
    }
    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) { $errors[] = 'The image could not be saved.'; $imageFile = null; $imagePath = null; }
    }
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE courses SET Title = :title, Description = :description,
                 ImageURL = COALESCE(:image, ImageURL), ImageAlt = COALESCE(:alt, ImageAlt),
                 LevelID = :level, DurationWeeks = :weeks WHERE CourseID = :id'
            );
            $stmt->execute([
                'title' => $title, 'description' => $description, 'image' => $imageFile,
                'alt' => $imageFile !== null ? $title : null, 'level' => $levelIds[$level],
                'weeks' => $weeksNumber, 'id' => $id,
            ]);
            if ($imageFile !== null && !empty($record['CourseImage'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($record['CourseImage']);
                if (is_file($oldPath)) unlink($oldPath);
            }
            header('Location: index.php'); exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) unlink($imagePath);
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course | StudySpace</title><link rel="stylesheet" href="style.css">
</head>
<body>
<header><h1>StudySpace</h1><p>Your Gateway to Knowledge and Learning</p></header>
<nav>
    <a href="index.php#home">Home</a><a href="index.php#courses">Courses</a>
    <a href="index.php#resources">Resources</a><a href="index.php#media">Media</a>
    <a href="index.php#about">About</a><a href="add.php">Add Course</a><a href="logout.php">Logout</a>
</nav>
<div class="container form-layout"><main><section>
    <h2>Edit Course</h2>
    <?php if ($errors): ?><ul class="errors"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form class="course-form" method="post" enctype="multipart/form-data">
        <label for="title">Title</label><input type="text" id="title" name="title" maxlength="150" value="<?= e($title) ?>">
        <label for="description">Description</label><textarea id="description" name="description" rows="4" maxlength="500"><?= e($description) ?></textarea>
        <label for="level">Level</label><select id="level" name="level"><option value="">Choose a level</option>
        <?php foreach (array_keys($levelIds) as $option): ?><option value="<?= e($option) ?>" <?= $level === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
        </select>
        <label for="weeks">Length (weeks)</label><input type="number" id="weeks" name="weeks" min="1" max="52" value="<?= e($weeks) ?>">
        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label><input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">
        <button type="submit">Save changes</button><a href="index.php">Cancel</a>
    </form>
</section></main></div>
<footer><p>&copy; 2026 StudySpace. All Rights Reserved.</p><p>Student Learning Resource Platform</p></footer>
</body></html>
