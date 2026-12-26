<?php

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/helpers.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php#courses');
    exit;
}

$stmt = $pdo->prepare('SELECT CourseTitle, CourseImage FROM Courses WHERE CourseID = ?');
$stmt->execute([$id]);
$course = $stmt->fetch();
if (!$course) {
    http_response_code(404);
    exit('Course not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare('DELETE FROM Courses WHERE CourseID = ?');
        $stmt->execute([$id]);
        remove_course_image($course['CourseImage']);
        header('Location: index.php#courses');
        exit;
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'This course could not be deleted. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete a course | EduSphere</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php"><span class="brand-mark">E</span><span>Edu<span class="brand-accent">Sphere</span><small>STUDENT LEARNING HUB</small></span></a>
        <nav class="main-nav" aria-label="Main navigation"><a href="index.php#courses">Courses</a><a href="index.php#resources">Resources</a></nav>
        <a class="header-cta" href="index.php">Back to home <span>↗</span></a>
    </div>
</header>
<main class="container form-page">
    <p class="eyebrow">COURSE MANAGEMENT</p>
    <h1>Delete course</h1>
    <section class="form-panel confirmation-panel">
        <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <p>Are you sure you want to delete <strong><?= h($course['CourseTitle']) ?></strong>?</p>
        <form class="form-actions" method="post">
            <button class="button button-danger" type="submit">Yes, delete</button>
            <a class="text-link" href="index.php#courses">Cancel</a>
        </form>
    </section>
</main>
</body>
</html>
