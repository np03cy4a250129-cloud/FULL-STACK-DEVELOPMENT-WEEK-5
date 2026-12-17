<?php
require __DIR__ . '/connect.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'That username is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
            $stmt->execute([$username, $hash]);
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register | StudySpace</title><link rel="stylesheet" href="style.css"></head>
<body>
<header><h1>StudySpace</h1><p>Your Gateway to Knowledge and Learning</p></header>
<nav><a href="index.php#home">Home</a><a href="index.php#courses">Courses</a><a href="index.php#resources">Resources</a><a href="index.php#media">Media</a><a href="index.php#about">About</a><a href="login.php">Login</a></nav>
<div class="container form-layout"><main><section><h2>Register</h2>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form class="course-form" method="post">
<input type="text" name="username" placeholder="Username" maxlength="50" required>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Register</button>
</form>
</section></main></div>
<footer><p>&copy; 2026 StudySpace. All Rights Reserved.</p><p>Student Learning Resource Platform</p></footer>
</body></html>
