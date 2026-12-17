<?php
require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user = $stmt->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: index.php');
        exit;
    }
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | StudySpace</title><link rel="stylesheet" href="style.css"></head>
<body>
<header><h1>StudySpace</h1><p>Your Gateway to Knowledge and Learning</p></header>
<nav><a href="index.php#home">Home</a><a href="index.php#courses">Courses</a><a href="index.php#resources">Resources</a><a href="index.php#media">Media</a><a href="index.php#about">About</a><a href="register.php">Register</a></nav>
<div class="container form-layout"><main><section><h2>Login</h2>
<?php if ($error): ?><p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form class="course-form" method="post">
<input type="text" name="username" placeholder="Username" required>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Login</button>
</form>
</section></main></div>
<footer><p>&copy; 2026 StudySpace. All Rights Reserved.</p><p>Student Learning Resource Platform</p></footer>
</body></html>
